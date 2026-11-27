<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Enrollment;
use App\Models\LearningSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class StudentLearningController extends Controller
{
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

        // Verify the student has an active enrollment in this session's batch or product
        $enrollment = Enrollment::where('user_id', $user->id)
            ->whereIn('status', ['active', 'graduated'])
            ->when(
                $session->batch_id,
                fn ($q) => $q->where('batch_id', $session->batch_id),
                fn ($q) => $q->where('product_id', $session->product_id)
            )
            ->first();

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
}
