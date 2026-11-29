<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Enrollment;
use App\Models\LearningSession;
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
}
