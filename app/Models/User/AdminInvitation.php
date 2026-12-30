<?php

namespace App\Models\User;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AdminInvitation extends Model
{
    public const INVALID_CODE = '邀请码无效、已使用、已过期，或与注册邮箱不匹配。';

    protected $hidden = ['token_hash'];
    protected $casts = ['expires_at' => 'datetime', 'used_at' => 'datetime'];

    /** Return the plaintext once, directly to the issuing administrator. */
    public static function issueFor(User $issuer, string $email): string
    {
        if (!$issuer->exists || $issuer->role !== 'admin' || !$issuer->hasVerifiedEmail()) {
            throw new AuthorizationException();
        }

        $email = Str::lower(trim($email));
        if (User::whereRaw('LOWER(email) = ?', [$email])->exists()) {
            throw ValidationException::withMessages(['email' => '该邮箱已注册，无需创建邀请。']);
        }

        $code = bin2hex(random_bytes(32));
        $invitation = new self();
        $invitation->email = $email;
        $invitation->token_hash = hash('sha256', $code);
        $invitation->created_by = $issuer->getKey();
        $invitation->expires_at = now()->addDay();
        $invitation->save();
        return $code;
    }

    /** Within the sign-up transaction, claim exactly one still-valid invitation. */
    public static function consumeFor(User $recipient, string $code): void
    {
        $now = now();
        $claimed = static::where('token_hash', hash('sha256', $code))
            ->where('email', $recipient->email)
            ->whereNull('used_at')
            ->where('expires_at', '>', $now)
            ->whereIn('created_by', User::select('id')->where('role', 'admin')->whereNotNull('email_verified_at'))
            ->update(['used_at' => $now, 'used_by' => $recipient->getKey()]);

        if ($claimed !== 1) {
            throw ValidationException::withMessages(['invitation_code' => self::INVALID_CODE]);
        }
    }
}
