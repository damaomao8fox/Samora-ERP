<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User\User;
use App\Providers\RouteServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Foundation\Auth\AuthenticatesUsers;

class LoginController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Login Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles authenticating users for the application and
    | redirecting them to your home screen. The controller uses a trait
    | to conveniently provide its functionality to your applications.
    |
    */

    use AuthenticatesUsers;

    /**
     * Where to redirect users after login.
     *
     * @var string
     */
    protected $redirectTo = RouteServiceProvider::HOME;

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest')->except('logout');
    }


    // New registrations store normalized email. Preserve exact spelling for older
    // mixed-case accounts while accepting the spelling a new user registered with.
    protected function credentials(Request $request): array
    {
        $email = $request->input('email');
        $lower = Str::lower($email);
        if ($email !== $lower && !User::where('email', $email)->exists()) {
            $email = $lower;
        }

        return ['email' => $email, 'password' => $request->input('password')];
    }

    /**
     * Where to redirect users after login.
     *
     * This is a function with the same name as the property. 
     * Todo: Is this security safe?
     *
     */
    protected function redirectTo()
    {
        if (\Auth::user()->role == 'admin') {
            return '/dashboard';
        } else if (\Auth::user()->role == 'standard') {
            if (count(\App\Http\Controllers\StaffWorkspaceController::accessibleMenu(
                auth()->user(), app(\App\Services\Authorization\PositionAccess::class))) > 0) {
                return route('staff.index');
            }
            return '/user/profile';
        }   
    }
}
