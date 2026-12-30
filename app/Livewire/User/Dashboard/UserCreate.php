<?php

namespace App\Livewire\User\Dashboard;

use App\Models\User\User;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Component;

class UserCreate extends Component
{
    public string | null $name = null;
    public string | null $email = null;
    public string | null $role = null;
    public string | null $password = null;
    public string | null $password_confirm = null;

    public function render(): View
    {
        return view('livewire.user.dashboard.user-create');
    }

    public function store(): void
    {
        // A Livewire action is a server endpoint, not merely a button on an admin page.
        Gate::authorize('is-verified-admin');

        $this->name = trim($this->name ?? '');
        $this->email = Str::lower(trim($this->email ?? ''));
        $validatedData = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['bail', 'required', 'string', 'email', 'max:255', 'unique:users,email', function ($attribute, $value, $fail) {
                if (User::whereRaw('LOWER(email) = ?', [$value])->exists()) {
                    $fail(__('validation.unique', ['attribute' => __('Email')]));
                }
            }],
            'role' => ['required', Rule::in(['admin', 'standard'])],
            'password' => ['bail', 'required', 'string', 'min:8', function ($attribute, $value, $fail) {
                if (strlen($value) > 72 || str_contains($value, "\0")) {
                    $fail(__('admin_invites.password_invalid'));
                }
            }],
            'password_confirm' => ['required', 'string', 'same:password'],
        ]);

        $user = new User([
            'name' => $validatedData['name'],
            'email' => $validatedData['email'],
            'role' => $validatedData['role'],
            'password' => Hash::make($validatedData['password']),
            'last_login_at' => Carbon::now(),
        ]);
        if (config('app.desktop_mode') && in_array(request()->server('REMOTE_ADDR'), ['127.0.0.1', '::1', '::ffff:127.0.0.1'], true)) {
            $user->email_verified_at = now();
        }

        try {
            $user->save();
        } catch (UniqueConstraintViolationException $e) {
            throw ValidationException::withMessages(['email' => __('validation.unique', ['attribute' => __('Email')])]);
        }

        $this->reset('password', 'password_confirm');
        $this->dispatch('userCreated');
    }
}
