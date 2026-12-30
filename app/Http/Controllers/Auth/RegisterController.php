<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User\AdminInvitation;
use App\Models\User\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function __construct()
    {
        $this->middleware('guest');
    }

    private function isLocalDesktop(Request $request): bool
    {
        return config('app.desktop_mode') && in_array($request->server('REMOTE_ADDR'), ['127.0.0.1', '::1', '::ffff:127.0.0.1'], true);
    }

    public function showRegistrationForm(Request $request): View
    {
        return view('auth.register', ['localDesktop' => $this->isLocalDesktop($request)]);
    }

    public function register(Request $request): RedirectResponse
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower(trim($request->input('email')))]);
        }

        $data = $request->validate([
            'name' => ['bail', 'required', 'string', 'max:255'],
            'email' => ['bail', 'required', 'string', 'email', 'max:255', function ($attribute, $value, $fail) {
                if (User::whereRaw('LOWER(email) = ?', [$value])->exists()) {
                    $fail('该邮箱已注册，请直接登录。');
                }
            }],
            'password' => ['bail', 'required', 'string', 'min:8', 'confirmed', function ($attribute, $value, $fail) {
                if (strlen($value) > 72 || str_contains($value, "\0")) {
                    $fail('密码不能超过 72 个字节，也不能包含空字符。');
                }
            }],
            'account_type' => ['required', Rule::in(['standard', 'admin'])],
            'role' => ['prohibited'],
            'invitation_code' => ['exclude_unless:account_type,admin', 'bail', 'required', 'string', 'regex:/\A[0-9a-f]{64}\z/'],
        ], [
            'name.required' => '请输入姓名。', 'name.string' => '请输入有效的姓名。', 'name.max' => '姓名不能超过 255 个字符。',
            'email.required' => '请输入邮箱。', 'email.string' => '请输入有效的邮箱地址。', 'email.email' => '请输入有效的邮箱地址。', 'email.max' => '邮箱地址过长。',
            'password.required' => '请输入密码。', 'password.string' => '请输入有效的密码。', 'password.min' => '密码至少需要 8 个字符。', 'password.confirmed' => '两次输入的密码不一致。',
            'account_type.required' => '请选择账户类型。', 'account_type.in' => '请选择有效的账户类型。', 'role.prohibited' => '不能自行指定账户权限。',
            'invitation_code.required' => '注册管理员需要邀请码。', 'invitation_code.string' => AdminInvitation::INVALID_CODE, 'invitation_code.regex' => AdminInvitation::INVALID_CODE,
        ]);

        $passwordHash = Hash::make($data['password']);
        $localDesktop = $this->isLocalDesktop($request);
        try {
            $user = DB::transaction(function () use ($data, $passwordHash, $localDesktop) {
                $user = new User([
                    'name' => $data['name'], 'email' => $data['email'],
                    'password' => $passwordHash, 'role' => 'standard',
                ]);
                // In the loopback-only desktop deployment this is a local account
                // identifier, not a claim of externally verified mailbox ownership.
                if ($localDesktop) {
                    $user->email_verified_at = now();
                }
                $user->save();

                if ($data['account_type'] === 'admin') {
                    AdminInvitation::consumeFor($user, $data['invitation_code']);
                    $user->role = 'admin';
                    $user->save();
                }
                return $user;
            }, 3);
        } catch (UniqueConstraintViolationException $e) {
            // The DB also protects against simultaneous requests for the same email.
            throw ValidationException::withMessages(['email' => '该邮箱已注册，请直接登录。']);
        }

        Auth::login($user);
        $request->session()->regenerate();
        event(new Registered($user)); // Laravel sends mail only to unverified users.

        if (!$user->hasVerifiedEmail()) {
            return redirect()->route('verification.notice');
        }
        return redirect()->route($user->role === 'admin' ? 'dashboard' : 'website-user-profile');
    }
}
