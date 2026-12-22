<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Socialite;
use App\Services\SeoService;
use Illuminate\Http\Request;
use App\User;
use App\Services\ProfileService;
use Illuminate\Support\Facades\DB;
use App\ModerationLog;
use App\Services\SettingsService;
use Illuminate\Validation\ValidationException;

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

    use AuthenticatesUsers {
        sendLoginResponse as protected sendLoginResponseTrait;
    }

    protected $seoService;

    /**
     * Where to redirect users after login.
     *
     * @var string
     */
    protected $redirectTo = '/';

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct(SeoService $seoService, private ProfileService $profileService)
    {
        $this->middleware('guest')->except('logout');
        $this->middleware('captcha:suspicious')->only('login');
        $this->seoService = $seoService;
    }

    public function username()
    {
        return 'username';
    }

    public function maxAttempts(): int
    {
        return max(1, (int) app(SettingsService::class)->get('security.failed_attempts', 5));
    }

    public function decayMinutes(): int
    {
        return max(1, (int) app(SettingsService::class)->get('security.lockout_time', 15));
    }

    protected function hasTooManyLoginAttempts(Request $request)
    {
        if (! app(SettingsService::class)->get('security.limit_logins', true)) {
            return false;
        }

        return $this->limiter()->tooManyAttempts($this->throttleKey($request), $this->maxAttempts());
    }

    protected function sendFailedLoginResponse(Request $request)
    {
        if ($request->hasSession()) {
            $request->session()->put('auth.suspicious', true);
        }

        if (app(SettingsService::class)->get('security.log_failed', true)) {
            try {
                ModerationLog::create([
                    'action' => 'auth.failed',
                    'details' => [
                        'username' => (string) $request->input($this->username()),
                        'ip' => $request->ip(),
                    ],
                ]);
            } catch (\Throwable) {
                // Таблицы журнала может ещё не быть до миграций.
            }
        }

        throw ValidationException::withMessages([
            $this->username() => [trans('auth.failed')],
        ]);
    }

    public function redirectToProviderFacebook()
    {
        return Socialite::driver('facebook')->redirect();
    }

    public function redirectToProviderGoogle()
    {
        return Socialite::driver('google')->redirect();
    }

    public function handleProviderCallbackFacebook()
    {
        $user = Socialite::driver('facebook')->user();

        $authUser = $this->findOrCreateUser($user, 'facebook');

        Auth::login($authUser, true);

        return redirect()->route('user.profile', ['username' => $authUser->username]);
    }

    public function handleProviderCallbackGoogle()
    {
        $user = Socialite::driver('google')->user();

        $authUser = $this->findOrCreateUser($user, 'google');

        Auth::login($authUser, true);

        return redirect()->route('user.profile', ['username' => $authUser->username]);
    }

    protected function sendLoginResponse(Request $request)
    {
        $user = Auth::user();
        if ($user !== null && app(\App\Services\TwoFactorService::class)->isEnabled($user)) {
            Auth::logout();
            $request->session()->put('two_factor.user_id', $user->id);
            $request->session()->put('two_factor.remember', $request->boolean('remember'));

            return redirect()->route('two-factor.challenge');
        }

        return $this->sendLoginResponseTrait($request);
    }

    public function showLoginForm(Request $request)
    {
        $seo = $this->seoService->getSeoData($request);
        return view('auth.login', compact('seo'));
    }

    public function findOrCreateUser($user, $provider)
    {
        $authUser = User::where('provider_id', $user->id)->first();

        if ($authUser) {
            $this->profileService->initialize($authUser, $user->avatar ?? null);

            return $authUser;
        }

        return DB::transaction(function () use ($user, $provider): User {
            $authUser = User::create([
                'username' => $user->id,
                'email' => $user->email,
                'provider' => $provider,
                'provider_id' => $user->id,
            ]);
            $this->profileService->initialize($authUser, $user->avatar ?? null);

            return $authUser;
        });
    }

    public function logout(Request $request)
    {
        $user_id = Auth::id();

        Cache::forget('user_with_profile_'.$user_id);

        $this->guard()->logout();

        $request->session()->invalidate();

        return $this->loggedOut($request) ?: redirect('/');
    }
}
