<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\LdapUser;
use App\Models\PhrisUserDetails;
use App\Providers\RouteServiceProvider;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use LdapRecord\Laravel\Auth\ListensForLdapBindFailure;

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

    use AuthenticatesUsers, ListensForLdapBindFailure;

    /**
     * Where to redirect users after login.
     *
     * @var string
     */
//    protected $redirectTo = '/home';
    protected $redirectTo = RouteServiceProvider::HOME;

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest')->except('logout');
        $this->middleware('auth')->only('logout');
    }

    public function username()
    {
        return 'username';
    }

    protected function credentials(Request $request): array
    {
        return [
            'samaccountname' => $request->username,
            'password' => $request->password,
            'fallback' => [
                'username' => $request->username,
                'password' => $request->password,
            ],
        ];
    }


    public function customValidate($request)
    {
        $request->validate([
            'username' => ['required', 'string', 'max:255',],
            'password' => ['required', 'string', 'max:255',],
        ]);

        $ldapUser = LdapUser::findBy('samaccountname', trim($request->username));


        $request['email'] = $ldapUser?->getFirstAttribute('mail');

        $request->validate([
            'email' => ['required', 'string', 'email', 'max:255',
                Rule::exists(PhrisUserDetails::class, 'staff_email')
                    ->where('con_st_code', 'ACT'),
            ],
        ], [
            'email.exists' => 'Your current email does not exist in PHCMS. Please check if your current email matches what is in PHCMS',
            'email.required' => 'Your current email does not exist in PHCMS. Please check if your current email matches what is in PHCMS',
        ]);

    }

    public function login(Request $request)
    {
        $this->customValidate($request);

        // If the class is using the ThrottlesLogins trait, we can automatically throttle
        // the login attempts for this application. We'll key this by the username and
        // the IP address of the client making these requests into this application.

        if (method_exists($this, 'hasTooManyLoginAttempts') &&
            $this->hasTooManyLoginAttempts($request)) {
            $this->fireLockoutEvent($request);
            return $this->sendLockoutResponse($request);
        }



        $credentials = $this->credentials($request);

        if (Auth::attempt($credentials)) {

            if ($request->hasSession()) {
                $request->session()->put('auth.password_confirmed_at', time());
            }

            Auth::logoutOtherDevices($request->password);

            return $this->sendLoginResponse($request);
        }


        // If the login attempt was unsuccessful we will increment the number of attempts
        // to login and redirect the user back to the login form. Of course, when this
        // user surpasses their maximum number of attempts they will get locked out.
        $this->incrementLoginAttempts($request);

        return $this->sendFailedLoginResponse($request);
    }

}
