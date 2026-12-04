<?php

namespace App\Services;

use App\Models\User;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class NimGeneratorService
{
    /**
     * Ensure the given user has a unique NIM (MQ-YYYY-XXXX) and member_qr_token.
     */
    public function ensureAssigned(User $user): User
    {
        if (! Schema::hasColumn('users', 'nim') || ! Schema::hasColumn('users', 'member_qr_token')) {
            return $user;
        }

        $dirty = false;

        if (blank($user->nim)) {
            $user->nim = $this->generateNextNim($user);
            $dirty = true;
        }

        if (blank($user->member_qr_token)) {
            $user->member_qr_token = $this->generateUniqueQrToken();
            $dirty = true;
        }

        if (Schema::hasColumn('users', 'affiliate_code') && blank($user->affiliate_code)) {
            $user->affiliate_code = $this->generateUniqueAffiliateCode();
            $dirty = true;
        }

        if ($dirty && $user->exists) {
            $user->saveQuietly();
        }

        return $user;
    }

    /**
     * Generate a sequential unique NIM formatted as MQ-YYYY-0001.
     */
    public function generateNextNim(?User $user = null): string
    {
        $year = ($user?->created_at ?? now())->format('Y');
        $prefix = "MQ-{$year}-";

        $latestNim = User::query()
            ->where('nim', 'like', "{$prefix}%")
            ->orderByDesc('nim')
            ->value('nim');

        $nextNumber = 1;
        if (is_string($latestNim) && preg_match('/^MQ-\d{4}-(\d+)$/', $latestNim, $matches)) {
            $nextNumber = ((int) $matches[1]) + 1;
        }

        do {
            $candidate = sprintf('%s%04d', $prefix, $nextNumber);
            $exists = User::where('nim', $candidate)->exists();
            $nextNumber++;
        } while ($exists);

        return $candidate;
    }

    /**
     * Generate a unique cryptographically random QR token for the member card.
     */
    public function generateUniqueQrToken(): string
    {
        do {
            $token = 'MIQANS-' . strtoupper(Str::random(20));
        } while (User::where('member_qr_token', $token)->exists());

        return $token;
    }

    /**
     * Generate a unique affiliate referral code formatted as AFF-MIQA-XXXX.
     */
    public function generateUniqueAffiliateCode(): string
    {
        do {
            $code = 'AFF-MIQA-' . strtoupper(Str::random(4));
        } while (User::where('affiliate_code', $code)->exists());

        return $code;
    }

    /**
     * Backfill all users holding the 'miqans' role (or having enrollments) who don't yet have a NIM or QR token.
     */
    public function backfillMiqansUsers(): int
    {
        if (! Schema::hasColumn('users', 'nim')) {
            return 0;
        }

        $users = User::query()
            ->where(function ($q) {
                $q->whereHas('roles', fn ($rq) => $rq->where('name', 'miqans'))
                    ->orWhereHas('enrollments');
            })
            ->where(function ($q) {
                $q->whereNull('nim')
                    ->orWhereNull('member_qr_token');

                if (Schema::hasColumn('users', 'affiliate_code')) {
                    $q->orWhereNull('affiliate_code');
                }
            })
            ->orderBy('id')
            ->get();

        $count = 0;
        foreach ($users as $user) {
            $this->ensureAssigned($user);
            $count++;
        }

        return $count;
    }

    /**
     * Render any payload string as an inline SVG QR Code (no imagick required).
     */
    public function renderSvgQr(string $payload): string
    {
        $options = new QROptions([
            'outputType' => QROutputInterface::MARKUP_SVG,
            'imageBase64' => false,
            'svgAddXmlHeader' => false,
            'addQuietzone' => true,
            'quietzoneSize' => 2,
            'connectPaths' => true,
        ]);

        return (new QRCode($options))->render($payload);
    }
}
