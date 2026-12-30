<?php

namespace App\Http\Controllers;

use App\Models\User\AdminInvitation;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class AdminInvitationController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'verified', 'isAdmin']);
    }

    public function index(): Response
    {
        return $this->page();
    }

    public function store(Request $request): Response
    {
        $input = $request->input('email');
        $request->merge(['email' => is_string($input) ? Str::lower(trim($input)) : null]);

        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
        ], [
            'email.required' => __('admin_invites.email_required'),
            'email.email' => __('admin_invites.email_invalid'),
            'email.max' => __('admin_invites.email_invalid'),
            'email.unique' => __('admin_invites.already_registered'),
        ]);

        $email = $validated['email'];
        $code = AdminInvitation::issueFor($request->user(), $email);

        // Never put this bearer secret in a URL, session, log, or Livewire state.
        return $this->page(['code' => $code, 'email' => $email]);
    }

    private function page(array $data = []): Response
    {
        return response()->view('dashboard.admin-invitations', $data, 200, [
            'Cache-Control' => 'no-store, private',
            'Referrer-Policy' => 'no-referrer',
            'Content-Security-Policy' => "default-src 'none'; style-src 'self'; img-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'",
        ]);
    }
}
