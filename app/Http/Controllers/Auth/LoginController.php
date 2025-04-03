<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\LdapUser;
use App\Models\PhrisUserDetails;
use App\Providers\RouteServiceProvider;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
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

    protected function credentials(Request $request)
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

}
