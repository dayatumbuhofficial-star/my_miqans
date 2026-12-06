<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\ExamSubmission;
use App\Models\LearningMaterial;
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
            'learning_material_id' => ['nullable', 'integer', 'exists:learning_materials,id'],
        ]);

        $user = Auth::user();
        abort_unless($user !== null, 403);

        $enrollment = $this->findActiveEnrollmentForSession($user, $session);

        if (! $enrollment) {
            throw ValidationException::withMessages([
                'attendance_token' => 'Anda tidak terdaftar pada kelas/batch sesi pembelajaran ini.',
            ]);
        }

        $inputToken = strtoupper(trim($validated['attendance_token']));

        // Dual Mode: Per Material vs Per Meeting
        if (($session->attendance_mode ?? 'per_meeting') === 'per_material' && ! empty($validated['learning_material_id'])) {
            $material = LearningMaterial::where('learning_session_id', $session->id)
                ->findOrFail((int) $validated['learning_material_id']);

            if (! $material->is_attendance_open) {
                throw ValidationException::withMessages([
                    'attendance_token' => "Absensi untuk materi '{$material->title}' belum dibuka atau sudah ditutup.",
                ]);
            }

            $expectedToken = strtoupper(trim((string) $material->attendance_token));
            if (blank($expectedToken) || $inputToken !== $expectedToken) {
                throw ValidationException::withMessages([
                    'attendance_token' => 'Kode token absensi materi tidak valid.',
                ]);
            }

            Attendance::updateOrCreate(
                [
                    'learning_session_id' => $session->id,
                    'learning_material_id' => $material->id,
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
                ->with('success', "Kehadiran Anda pada materi '{$material->title}' berhasil tercatat HADIR.");
        }

        if (! $session->is_attendance_open) {
            throw ValidationException::withMessages([
                'attendance_token' => 'Sesi absensi belum dibuka atau sudah ditutup oleh Protokoler.',
            ]);
        }

        $expectedToken = strtoupper(trim((string) $session->attendance_token));

        if (blank($expectedToken) || $inputToken !== $expectedToken) {
            throw ValidationException::withMessages([
                'attendance_token' => 'Kode token absensi tidak valid.',
            ]);
        }

        Attendance::updateOrCreate(
            [
                'learning_session_id' => $session->id,
                'learning_material_id' => null,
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
    public function showScanner(Request $request, LearningSession $session): View
    {
        /** @var User|null $actor */
        $actor = Auth::user();
        abort_unless($actor !== null && $actor->hasAnyRole(self::SCANNER_ALLOWED_ROLES), 403);

        $session->load(['batch', 'product', 'mentor', 'materials.mentor']);

        $selectedMaterialId = $request->filled('material')
            ? (int) $request->query('material')
            : ($session->attendance_mode === 'per_material' ? $session->materials->first()?->id : null);

        $recentAttendances = Attendance::with(['user', 'learningMaterial'])
            ->where('learning_session_id', $session->id)
            ->when($session->attendance_mode === 'per_material' && $selectedMaterialId, fn ($q) => $q->where('learning_material_id', $selectedMaterialId))
            ->where('status', 'hadir')
            ->latest('checked_in_at')
            ->take(25)
            ->get();

        return view('admin.learning-sessions.scanner', [
            'session' => $session,
            'selectedMaterialId' => $selectedMaterialId,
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
            'learning_material_id' => ['nullable', 'integer', 'exists:learning_materials,id'],
        ]);

        $rawIdentifier = trim((string) ($validated['identifier'] ?? $validated['qr_token'] ?? $validated['nim'] ?? ''));

        if ($rawIdentifier === '') {
            return $this->scanResponse($request, false, 'Kode QR atau NIM tidak boleh kosong.', 422);
        }

        $materialId = null;
        if (($session->attendance_mode ?? 'per_meeting') === 'per_material' && ! empty($validated['learning_material_id'])) {
            $material = LearningMaterial::where('learning_session_id', $session->id)
                ->find((int) $validated['learning_material_id']);
            if (! $material) {
                return $this->scanResponse($request, false, 'Materi yang dipilih tidak terdaftar pada sesi ini.', 422);
            }
            $materialId = $material->id;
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
            ->where('learning_material_id', $materialId)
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
                'learning_material_id' => $materialId,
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
     * Mode 2 (Student QR Session/Material Check-In via GET /miqans/attendance/checkin/{token}).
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

        $material = null;
        if (! $session) {
            $material = LearningMaterial::with(['learningSession.batch', 'learningSession.product'])
                ->whereRaw('UPPER(attendance_token) = ?', [$normalizedToken])
                ->first();
            $session = $material?->learningSession;
        }

        if (! $session) {
            return response()->view('miqans.attendance-checkin-result', [
                'success' => false,
                'title' => 'Kode QR Sesi Tidak Ditemukan',
                'message' => 'Token absensi tidak valid atau sesi pembelajaran tidak ditemukan.',
                'session' => null,
                'user' => $user,
            ], 404);
        }

        $isOpen = $material ? (bool) $material->is_attendance_open : (bool) $session->is_attendance_open;
        if (! $isOpen) {
            return response()->view('miqans.attendance-checkin-result', [
                'success' => false,
                'title' => 'Sesi Absensi Telah Ditutup',
                'message' => "Mohon maaf, sesi absensi untuk '" . ($material?->title ?? $session->title) . "' saat ini sedang ditutup oleh Protokoler.",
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

        $materialId = $material?->id;
        $existing = Attendance::where('learning_session_id', $session->id)
            ->where('learning_material_id', $materialId)
            ->where('user_id', $user->id)
            ->first();

        if ($existing && $existing->status === 'hadir') {
            $attendance = $existing;
            $alreadyCheckedIn = true;
        } else {
            $attendance = Attendance::updateOrCreate(
                [
                    'learning_session_id' => $session->id,
                    'learning_material_id' => $materialId,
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

        $targetLabel = $material ? $material->title : $session->title;

        return view('miqans.attendance-checkin-result', [
            'success' => true,
            'alreadyCheckedIn' => $alreadyCheckedIn,
            'title' => 'Absensi Berhasil Tercatat!',
            'message' => $alreadyCheckedIn
                ? 'Kehadiran Anda sudah tercatat sebelumnya pada pukul ' . ($attendance->checked_in_at?->format('H:i') ?? now()->format('H:i')) . ' WIB.'
                : "Alhamdulillah, kehadiran Anda pada '{$targetLabel}' berhasil tercatat HADIR.",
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

        if ($exam->due_at && $exam->due_at->isPast()) {
            return back()->with('error', 'Batas waktu pengumpulan tugas ini telah berakhir.');
        }

        $validated = $request->validate([
            'submission_text' => ['nullable', 'string', 'max:20000'],
            'submission_url' => ['nullable', 'string', 'max:1000'],
            'attachment' => ['nullable', 'file', 'max:25600', 'mimes:pdf,doc,docx,jpg,jpeg,png,webp,zip,mp4,webm,mov'],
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

        $issuedCert = app(\App\Services\CertificateIssuanceService::class)->issueIfEligibleForElearning($enrollment->fresh());

        $successMsg = "Kuis berhasil diselesaikan! Skor Anda: {$autoScore} / {$maxScore}.";
        if ($issuedCert) {
            $successMsg .= ' Selamat! E-Sertifikat E-Learning Anda telah otomatis diterbitkan dan siap diunduh.';
        }

        return redirect()
            ->route('miqans.exams.quiz.show', $exam)
            ->with('success', $successMsg);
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

        if (! $product || $product->type !== 'digital_product' || ! in_array($enrollment->status, ['active', 'graduated'], true)) {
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

    /**
     * Export Attendance Quality report as CSV (scoped automatically if viewer is a Mentor).
     */
    public function exportAttendanceQualityCsv(Request $request, \App\Services\AttendanceQualityService $service)
    {
        /** @var User|null $actor */
        $actor = Auth::user();
        abort_unless($actor !== null && $actor->hasAnyRole(self::SCANNER_ALLOWED_ROLES), 403);

        $report = $service->buildReport(
            viewer: $actor,
            batchId: $request->filled('batch_id') ? (int) $request->query('batch_id') : null,
            mentorId: $request->filled('mentor_id') ? (int) $request->query('mentor_id') : null,
            monthNumber: $request->filled('month_number') ? (int) $request->query('month_number') : null,
            attendanceMode: $request->filled('attendance_mode') ? (string) $request->query('attendance_mode') : 'all',
        );

        $filename = 'Kualitas-Absensi-MIQANS-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($report): void {
            $out = fopen('php://output', 'w');
            if (! $out) {
                return;
            }

            fputcsv($out, ['LAPORAN KUALITAS ABSENSI MIQANS']);
            fputcsv($out, ['Rata-rata Kehadiran (%)', $report['kpi']['average_rate'] . '%']);
            fputcsv($out, []);
            fputcsv($out, ['PER PERTEMUAN']);
            fputcsv($out, ['Pertemuan', 'Bulan', 'Program', 'Batch', 'Mode', 'Hadir', 'Izin', 'Sakit', 'Alpha', 'Persentase (%)', 'Kualitas']);
            foreach ($report['by_meeting'] as $row) {
                fputcsv($out, [
                    $row['title'],
                    $row['month_number'] ?? '-',
                    $row['program_name'],
                    $row['batch_name'],
                    $row['attendance_mode'],
                    $row['hadir'],
                    $row['izin'],
                    $row['sakit'],
                    $row['alpha'],
                    $row['rate'] . '%',
                    $row['quality_label'],
                ]);
            }

            fputcsv($out, []);
            fputcsv($out, ['PER MATERI / PELAJARAN']);
            fputcsv($out, ['Materi', 'Mentor', 'Pertemuan', 'Batch', 'Hadir', 'Izin', 'Sakit', 'Alpha', 'Persentase (%)', 'Kualitas']);
            foreach ($report['by_material'] as $row) {
                fputcsv($out, [
                    $row['title'],
                    $row['mentor_name'],
                    $row['session_title'],
                    $row['batch_name'],
                    $row['hadir'],
                    $row['izin'],
                    $row['sakit'],
                    $row['alpha'],
                    $row['rate'] . '%',
                    $row['quality_label'],
                ]);
            }

            fputcsv($out, []);
            fputcsv($out, ['DETAIL PER MIQANS']);
            fputcsv($out, ['Nama MIQANS', 'NIM', 'Email', 'HP/WA', 'Hadir', 'Izin', 'Sakit', 'Alpha', 'Persentase (%)', 'Kualitas']);
            foreach ($report['by_miqans'] as $row) {
                fputcsv($out, [
                    $row['name'],
                    $row['nim'],
                    $row['email'],
                    $row['phone'],
                    $row['hadir'],
                    $row['izin'],
                    $row['sakit'],
                    $row['alpha'],
                    $row['rate'] . '%',
                    $row['quality_label'],
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
