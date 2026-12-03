<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\ExamSubmission;
use App\Models\LearningSession;
use App\Models\StudentGrade;
use App\Models\User;
use App\Services\NimGeneratorService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class StudentLearningController extends Controller
{
    private const SCANNER_ALLOWED_ROLES = [
        'super_admin',
        'admin_internal',
        'ketua_protokoler',
        'protokoler',
        'mentor',
    ];

    /**
     * Handle student self-attendance check-in using a 6-character token from Protokoler.
     */
    public function checkIn(Request $request, LearningSession $session): RedirectResponse
    {
        $validated = $request->validate([
            'attendance_token' => ['required', 'string', 'max:16'],
        ]);

        $user = Auth::user();
        abort_unless($user !== null, 403);

        $enrollment = $this->findActiveEnrollmentForSession($user, $session);

        if (! $enrollment) {
            throw ValidationException::withMessages([
                'attendance_token' => 'Anda tidak terdaftar pada kelas/batch sesi pembelajaran ini.',
            ]);
        }

        if (! $session->is_attendance_open) {
            throw ValidationException::withMessages([
                'attendance_token' => 'Sesi absensi belum dibuka atau sudah ditutup oleh Protokoler.',
            ]);
        }

        $inputToken = strtoupper(trim($validated['attendance_token']));
        $expectedToken = strtoupper(trim((string) $session->attendance_token));

        if (blank($expectedToken) || $inputToken !== $expectedToken) {
            throw ValidationException::withMessages([
                'attendance_token' => 'Kode token absensi tidak valid.',
            ]);
        }

        Attendance::updateOrCreate(
            [
                'learning_session_id' => $session->id,
                'user_id' => $user->id,
            ],
            [
                'status' => 'hadir',
                'recorded_by' => $user->id,
                'checked_in_at' => now(),
            ]
        );

        return redirect()
            ->back()
            ->with('success', "Kehadiran Anda pada sesi '{$session->title}' berhasil tercatat HADIR.");
    }

    /**
     * Mode 1 (Protokoler Scanner UI): Display the camera QR scanner + manual NIM/QR input page for a learning session.
     */
    public function showScanner(LearningSession $session): View
    {
        /** @var User|null $actor */
        $actor = Auth::user();
        abort_unless($actor !== null && $actor->hasAnyRole(self::SCANNER_ALLOWED_ROLES), 403);

        $session->load(['batch', 'product', 'mentor']);

        $recentAttendances = Attendance::with('user')
            ->where('learning_session_id', $session->id)
            ->where('status', 'hadir')
            ->latest('checked_in_at')
            ->take(25)
            ->get();

        return view('admin.learning-sessions.scanner', [
            'session' => $session,
            'recentAttendances' => $recentAttendances,
        ]);
    }

    /**
     * Mode 1 (Protokoler Scan Endpoint): Process scanned member_qr_token or manual NIM input.
     */
    public function scanCheckIn(Request $request, LearningSession $session): JsonResponse|RedirectResponse
    {
        /** @var User|null $actor */
        $actor = Auth::user();
        abort_unless($actor !== null && $actor->hasAnyRole(self::SCANNER_ALLOWED_ROLES), 403);

        $validated = $request->validate([
            'identifier' => ['nullable', 'string', 'max:128'],
            'qr_token' => ['nullable', 'string', 'max:128'],
            'nim' => ['nullable', 'string', 'max:64'],
        ]);

        $rawIdentifier = trim((string) ($validated['identifier'] ?? $validated['qr_token'] ?? $validated['nim'] ?? ''));

        if ($rawIdentifier === '') {
            return $this->scanResponse($request, false, 'Kode QR atau NIM tidak boleh kosong.', 422);
        }

        $normalized = strtoupper($rawIdentifier);

        $student = User::query()
            ->where('member_qr_token', $rawIdentifier)
            ->orWhere('member_qr_token', $normalized)
            ->orWhere('nim', $rawIdentifier)
            ->orWhere('nim', $normalized)
            ->first();

        if (! $student) {
            return $this->scanResponse($request, false, "Peserta dengan kode QR / NIM '{$rawIdentifier}' tidak ditemukan.", 404);
        }

        $enrollment = $this->findActiveEnrollmentForSession($student, $session);

        if (! $enrollment) {
            return $this->scanResponse(
                $request,
                false,
                "Peserta {$student->name} ({$student->nim}) tidak terdaftar aktif pada batch/program sesi ini.",
                422
            );
        }

        $existing = Attendance::where('learning_session_id', $session->id)
            ->where('user_id', $student->id)
            ->first();

        if ($existing && $existing->status === 'hadir') {
            $timeFormatted = ($existing->checked_in_at ?? $existing->updated_at ?? now())->format('H:i');

            return $this->scanResponse(
                $request,
                true,
                "Sudah tercatat hadir pada {$timeFormatted}",
                200,
                [
                    'duplicate' => true,
                    'student' => [
                        'id' => $student->id,
                        'name' => $student->name,
                        'nim' => $student->nim,
                        'checked_in_at' => $timeFormatted,
                    ],
                ]
            );
        }

        $now = now();
        $attendance = Attendance::updateOrCreate(
            [
                'learning_session_id' => $session->id,
                'user_id' => $student->id,
            ],
            [
                'status' => 'hadir',
                'recorded_by' => $actor->id,
                'checked_in_at' => $now,
            ]
        );

        return $this->scanResponse(
            $request,
            true,
            "Berhasil! {$student->name} ({$student->nim}) tercatat HADIR pada {$now->format('H:i')}.",
            200,
            [
                'duplicate' => false,
                'student' => [
                    'id' => $student->id,
                    'name' => $student->name,
                    'nim' => $student->nim,
                    'checked_in_at' => $attendance->checked_in_at->format('H:i'),
                ],
            ]
        );
    }

    /**
     * Mode 2 (Student QR Session Check-In via GET /miqans/attendance/checkin/{token}).
     */
    public function checkInByQrToken(Request $request, string $token, NimGeneratorService $nimService): View|Response|RedirectResponse
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user !== null, 403);

        $normalizedToken = strtoupper(trim($token));

        $session = LearningSession::with(['batch', 'product'])
            ->whereRaw('UPPER(attendance_token) = ?', [$normalizedToken])
            ->first();

        if (! $session) {
            return response()->view('miqans.attendance-checkin-result', [
                'success' => false,
                'title' => 'Kode QR Sesi Tidak Ditemukan',
                'message' => 'Token absensi tidak valid atau sesi pembelajaran tidak ditemukan.',
                'session' => null,
                'user' => $user,
            ], 404);
        }

        if (! $session->is_attendance_open) {
            return response()->view('miqans.attendance-checkin-result', [
                'success' => false,
                'title' => 'Sesi Absensi Telah Ditutup',
                'message' => "Mohon maaf, sesi absensi untuk '{$session->title}' saat ini sedang ditutup oleh Protokoler.",
                'session' => $session,
                'user' => $user,
            ], 422);
        }

        $enrollment = $this->findActiveEnrollmentForSession($user, $session);

        if (! $enrollment) {
            return response()->view('miqans.attendance-checkin-result', [
                'success' => false,
                'title' => 'Tidak Terdaftar pada Sesi Ini',
                'message' => "Akun Anda ({$user->name}) tidak terdaftar pada batch atau program untuk sesi '{$session->title}'.",
                'session' => $session,
                'user' => $user,
            ], 403);
        }

        $nimService->ensureAssigned($user);

        $existing = Attendance::where('learning_session_id', $session->id)
            ->where('user_id', $user->id)
            ->first();

        if ($existing && $existing->status === 'hadir') {
            $attendance = $existing;
            $alreadyCheckedIn = true;
        } else {
            $attendance = Attendance::updateOrCreate(
                [
                    'learning_session_id' => $session->id,
                    'user_id' => $user->id,
                ],
                [
                    'status' => 'hadir',
                    'recorded_by' => $user->id,
                    'checked_in_at' => now(),
                ]
            );
            $alreadyCheckedIn = false;
        }

        return view('miqans.attendance-checkin-result', [
            'success' => true,
            'alreadyCheckedIn' => $alreadyCheckedIn,
            'title' => 'Absensi Berhasil Tercatat!',
            'message' => $alreadyCheckedIn
                ? "Kehadiran Anda sudah tercatat sebelumnya pada pukul " . ($attendance->checked_in_at?->format('H:i') ?? now()->format('H:i')) . ' WIB.'
                : "Alhamdulillah, kehadiran Anda pada sesi '{$session->title}' berhasil tercatat HADIR.",
            'session' => $session,
            'attendance' => $attendance,
            'user' => $user,
        ]);
    }

    /**
     * Find an active/graduated enrollment matching the session's batch or product.
     */
    protected function findActiveEnrollmentForSession(User $user, LearningSession $session): ?Enrollment
    {
        return Enrollment::where('user_id', $user->id)
            ->whereIn('status', ['active', 'graduated'])
            ->when(
                $session->batch_id,
                fn ($q) => $q->where('batch_id', $session->batch_id),
                fn ($q) => $q->where('product_id', $session->product_id)
            )
            ->first();
    }

    /**
     * Find an active/graduated enrollment matching an exam's batch or product.
     */
    protected function findActiveEnrollmentForExam(User $user, Exam $exam): ?Enrollment
    {
        return Enrollment::where('user_id', $user->id)
            ->whereIn('status', ['active', 'graduated'])
            ->when(
                $exam->batch_id,
                fn ($q) => $q->where('batch_id', $exam->batch_id),
                fn ($q) => $q->where('product_id', $exam->product_id)
            )
            ->first();
    }

    /**
     * Handle online assignment submission (text, URL, or file upload) by a student.
     */
    public function submitAssignment(Request $request, Exam $exam): RedirectResponse
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user !== null, 403);
        abort_unless($exam->type === 'assignment', 422);

        $enrollment = $this->findActiveEnrollmentForExam($user, $exam);
        abort_unless($enrollment !== null, 403);

        $validated = $request->validate([
            'submission_text' => ['nullable', 'string', 'max:20000'],
            'submission_url' => ['nullable', 'string', 'max:1000'],
            'attachment' => ['nullable', 'file', 'max:10240', 'mimes:pdf,doc,docx,jpg,jpeg,png,webp,zip'],
        ]);

        if (
            blank($validated['submission_text'] ?? null)
            && blank($validated['submission_url'] ?? null)
            && ! $request->hasFile('attachment')
        ) {
            throw ValidationException::withMessages([
                'submission_text' => 'Harap isi jawaban teks, link video/drive, atau unggah file lampiran tugas.',
            ]);
        }

        $existing = ExamSubmission::where('exam_id', $exam->id)
            ->where('user_id', $user->id)
            ->first();

        $attachmentPath = $existing?->attachment_path;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('exam-submissions', 'public');
        }

        ExamSubmission::updateOrCreate(
            [
                'exam_id' => $exam->id,
                'user_id' => $user->id,
            ],
            [
                'enrollment_id' => $enrollment->id,
                'submission_text' => $validated['submission_text'] ?? null,
                'submission_url' => $validated['submission_url'] ?? null,
                'attachment_path' => $attachmentPath,
                'status' => $existing && $existing->status === 'graded' ? 'graded' : 'submitted',
                'submitted_at' => now(),
            ]
        );

        return redirect()
            ->back()
            ->with('success', "Tugas '{$exam->title}' berhasil dikumpulkan! Menunggu penilaian dari Mentor.");
    }

    /**
     * Show interactive multiple-choice quiz page (or quiz result if already submitted).
     */
    public function showQuiz(Exam $exam): View
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user !== null, 403);
        abort_unless($exam->type === 'quiz', 404);

        $enrollment = $this->findActiveEnrollmentForExam($user, $exam);
        abort_unless($enrollment !== null, 403);

        $exam->load(['questions', 'batch', 'product', 'creator']);

        $submission = ExamSubmission::where('exam_id', $exam->id)
            ->where('user_id', $user->id)
            ->first();

        $grade = StudentGrade::where('exam_id', $exam->id)
            ->where('user_id', $user->id)
            ->first();

        return view('miqans.quiz', [
            'exam' => $exam,
            'enrollment' => $enrollment,
            'questions' => $exam->questions,
            'submission' => $submission,
            'grade' => $grade,
            'user' => $user,
        ]);
    }

    /**
     * Submit interactive quiz answers, auto-grade against correct_option, and sync to student_grades.
     */
    public function submitQuiz(Request $request, Exam $exam): RedirectResponse
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user !== null, 403);
        abort_unless($exam->type === 'quiz', 422);

        $enrollment = $this->findActiveEnrollmentForExam($user, $exam);
        abort_unless($enrollment !== null, 403);

        // Prevent duplicate quiz submission
        $existing = ExamSubmission::where('exam_id', $exam->id)
            ->where('user_id', $user->id)
            ->first();

        if ($existing) {
            return redirect()
                ->route('miqans.exams.quiz.show', $exam)
                ->with('error', 'Anda sudah pernah mengumpulkan kuis ini.');
        }

        $exam->load('questions');
        $answersInput = $request->input('answers', []);
        if (! is_array($answersInput)) {
            $answersInput = [];
        }

        $totalPoints = 0;
        $earnedPoints = 0;
        $correctCount = 0;
        $wrongCount = 0;
        $normalizedAnswers = [];

        foreach ($exam->questions as $question) {
            $points = max(1, (int) $question->points);
            $totalPoints += $points;

            $selected = strtolower(trim((string) ($answersInput[$question->id] ?? '')));
            $correct = strtolower(trim((string) $question->correct_option));

            $isCorrect = ($selected !== '' && $selected === $correct);
            if ($isCorrect) {
                $earnedPoints += $points;
                $correctCount++;
            } else {
                $wrongCount++;
            }

            $normalizedAnswers[$question->id] = [
                'selected' => $selected,
                'correct' => $correct,
                'is_correct' => $isCorrect,
                'points' => $points,
            ];
        }

        $maxScore = (float) ($exam->max_score > 0 ? $exam->max_score : 100);
        $autoScore = $totalPoints > 0
            ? round(($earnedPoints / $totalPoints) * $maxScore, 2)
            : 0.0;

        $passingScore = (float) ($exam->passing_score ?? 70);
        $passed = $autoScore >= $passingScore;

        ExamSubmission::create([
            'exam_id' => $exam->id,
            'enrollment_id' => $enrollment->id,
            'user_id' => $user->id,
            'answers_json' => [
                'items' => $normalizedAnswers,
                'correct_count' => $correctCount,
                'wrong_count' => $wrongCount,
                'earned_points' => $earnedPoints,
                'total_points' => $totalPoints,
                'passed' => $passed,
            ],
            'auto_score' => $autoScore,
            'status' => 'graded',
            'submitted_at' => now(),
        ]);

        StudentGrade::updateOrCreate(
            [
                'exam_id' => $exam->id,
                'user_id' => $user->id,
            ],
            [
                'enrollment_id' => $enrollment->id,
                'graded_by' => $exam->created_by ?? $user->id,
                'score' => $autoScore,
                'feedback' => $passed
                    ? "Auto-Grading Kuis: LULUS KKM ({$correctCount}/" . ($correctCount + $wrongCount) . " soal benar)."
                    : "Auto-Grading Kuis: Belum mencapai KKM ({$correctCount}/" . ($correctCount + $wrongCount) . " soal benar).",
                'graded_at' => now(),
            ]
        );

        return redirect()
            ->route('miqans.exams.quiz.show', $exam)
            ->with('success', "Kuis berhasil diselesaikan! Skor Anda: {$autoScore} / {$maxScore}.");
    }

    /**
     * Build JSON or Redirect response for scanner submissions.
     *
     * @param  array<string, mixed>  $extra
     */
    protected function scanResponse(
        Request $request,
        bool $ok,
        string $message,
        int $status = 200,
        array $extra = []
    ): JsonResponse|RedirectResponse {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(array_merge([
                'ok' => $ok,
                'message' => $message,
            ], $extra), $status);
        }

        return redirect()
            ->back()
            ->with($ok ? 'success' : 'error', $message);
    }

    /**
     * Authorized download for a purchased digital product (E-Book PDF/ZIP) in MIQANS Portal.
     */
    public function downloadDigitalProduct(Enrollment $enrollment)
    {
        /** @var User $user */
        $user = Auth::user();

        $isOwner = (int) $enrollment->user_id === (int) $user->id;
        $isInternalAdmin = $user->hasAnyRole(['super_admin', 'admin_internal']);

        if (! $isOwner && ! $isInternalAdmin) {
            abort(403, 'Anda tidak memiliki izin untuk mengunduh produk digital ini.');
        }

        $enrollment->loadMissing(['product', 'order']);
        $product = $enrollment->product;

        if (! $product || $product->type !== 'digital_product' || $enrollment->status !== 'active') {
            abort(403, 'Akses produk digital tidak aktif.');
        }

        if ($enrollment->order && $enrollment->order->payment_status !== 'paid') {
            abort(403, 'Pembayaran produk digital belum berstatus lunas.');
        }

        $filePath = $product->digital_file_path;
        if (blank($filePath) || ! \Illuminate\Support\Facades\Storage::disk('public')->exists($filePath)) {
            if (filled($product->digital_access_url)) {
                return redirect()->away((string) $product->digital_access_url);
            }

            abort(404, 'File produk digital belum tersedia.');
        }

        return \Illuminate\Support\Facades\Storage::disk('public')->download(
            $filePath,
            basename($filePath)
        );
    }
}
