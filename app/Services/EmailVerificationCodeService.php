<?php

namespace App\Services;

use App\Models\EmailVerificationCode;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class EmailVerificationCodeService
{
    public int $expiresInMinutes = 10;
    public int $maxAttempts = 5;

    /**
     * @return array{code: string, expires_at: \Illuminate\Support\Carbon}
     */
    public function createForUser(User $user): array
    {
        EmailVerificationCode::where('user_id', $user->id)->delete();

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $record = EmailVerificationCode::create([
            'user_id' => $user->id,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes($this->expiresInMinutes),
            'attempts' => 0,
        ]);

        return [
            'code' => $code,
            'expires_at' => $record->expires_at,
        ];
    }

    public function verifyForUser(User $user, string $code): bool
    {
        $normalized = preg_replace('/\D+/', '', $code) ?? '';

        if ($normalized === '' || strlen($normalized) !== 6) {
            return false;
        }

        $record = EmailVerificationCode::where('user_id', $user->id)
            ->orderByDesc('id')
            ->first();

        if (! $record) {
            return false;
        }

        if ($record->expires_at->isPast()) {
            $record->delete();
            return false;
        }

        if ($record->attempts >= $this->maxAttempts) {
            return false;
        }

        if (Hash::check($normalized, $record->code_hash)) {
            EmailVerificationCode::where('user_id', $user->id)->delete();
            return true;
        }

        $record->increment('attempts');
        return false;
    }
}

