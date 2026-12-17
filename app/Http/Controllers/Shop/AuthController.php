<?php

namespace App\Http\Controllers\Shop;

use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\CartService;
use App\Services\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use RuntimeException;

/**
 * Customer sign-up (with an email code), login, logout and password reset (ARCHITECTURE.md §7.1).
 * The account is only created once the email code is confirmed, so nobody can hold an email they don't own.
 * Login never loses the cart: the guest cart (with photos) moves into the account.
 */
class AuthController extends Controller
{
    public function __construct(private OtpService $otp, private CartService $carts) {}

    // ── Login ───────────────────────────────────────────────────────

    public function showLogin(Request $request): View
    {
        $this->rememberNext($request);

        return view('shop.auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:120'],
            'password' => ['required', 'string', 'max:200'],
        ], [], ['login' => 'email or mobile']);

        $key = 'login:'.Str::lower(trim($data['login'])).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);

            return back()->withInput($request->only('login'))
                ->withErrors(['login' => "Too many tries. Please wait {$minutes} ".str('minute')->plural($minutes).' and try again.']);
        }

        $user = $this->findByLogin($data['login']);

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            RateLimiter::hit($key, 300);

            return back()->withInput($request->only('login'))
                ->withErrors(['login' => 'That email/mobile and password don’t match.']);
        }

        if ($user->status === UserStatus::Blocked) {
            return back()->withInput($request->only('login'))
                ->withErrors(['login' => 'This account is paused. Please contact us and we’ll help.']);
        }

        RateLimiter::clear($key);

        return $this->signIn($request, $user, $request->boolean('remember'), 'Welcome back, '.Str::of($user->name)->before(' ').' 💛');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', 'You’re logged out. See you soon!');
    }

    // ── Sign-up ─────────────────────────────────────────────────────

    public function showRegister(Request $request): View
    {
        $this->rememberNext($request);

        return view('shop.auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email'))),
            'phone' => $this->tenDigits((string) $request->input('phone')),
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'email' => ['required', 'email', 'max:120', Rule::unique('users', 'email')],
            'phone' => ['required', 'regex:/^[6-9]\d{9}$/', Rule::unique('users', 'phone')],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'terms' => ['accepted'],
        ], [
            'email.unique' => 'An account with this email already exists. Log in instead?',
            'phone.unique' => 'This mobile number is already registered. Log in instead?',
            'phone.regex' => 'Enter a 10-digit Indian mobile number.',
            'terms.accepted' => 'Please accept the terms to continue.',
        ]);

        // Nothing is saved until the code is confirmed. The password is kept only as a hash.
        $request->session()->put('signup', [
            'name' => trim($data['name']),
            'email' => $data['email'],
            'phone' => $data['phone'],
            'password' => Hash::make($data['password']),
            'birthday_wishes' => $request->boolean('birthday_wishes'),
        ]);

        return $this->sendCode($request, $data['email'], 'signup', $data['name'], 'verify');
    }

    public function showVerify(Request $request): View|RedirectResponse
    {
        $signup = $request->session()->get('signup');

        if (! $signup) {
            return redirect()->route('register');
        }

        return view('shop.auth.verify', [
            'email' => $signup['email'],
            'wait' => $this->otp->secondsUntilResend($signup['email'], 'signup'),
            'devCode' => $request->session()->get('otp_dev_code'),
        ]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $signup = $request->session()->get('signup');

        if (! $signup) {
            return redirect()->route('register');
        }

        $request->validate(['code' => ['required', 'string']], ['code.required' => 'Enter the 6-digit code.']);

        try {
            $this->otp->verify($signup['email'], 'signup', $request->input('code'));
        } catch (RuntimeException $e) {
            return back()->withErrors(['code' => $e->getMessage()]);
        }

        // Someone may have taken the email or number in the last few minutes.
        if (User::where('email', $signup['email'])->orWhere('phone', $signup['phone'])->exists()) {
            $request->session()->forget('signup');

            return redirect()->route('login')->withErrors(['login' => 'This email or mobile is already registered. Please log in.']);
        }

        // The "hashed" cast keeps a value that is already a hash as it is.
        $user = User::create([
            'name' => $signup['name'],
            'email' => $signup['email'],
            'phone' => $signup['phone'],
            'password' => $signup['password'],
            'birthday_wishes' => $signup['birthday_wishes'],
            'status' => UserStatus::Active,
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();

        $request->session()->forget(['signup', 'otp_dev_code']);

        return $this->signIn($request, $user, true, 'Welcome to the family, '.Str::of($user->name)->before(' ').' 🎁');
    }

    public function resend(Request $request): RedirectResponse
    {
        $purpose = $request->input('purpose') === 'reset' ? 'reset' : 'signup';
        $email = $purpose === 'reset' ? $request->session()->get('reset_email') : $request->session()->get('signup.email');

        if (! $email) {
            return redirect()->route($purpose === 'reset' ? 'password.request' : 'register');
        }

        $name = $purpose === 'reset' ? User::where('email', $email)->value('name') : $request->session()->get('signup.name');

        // A reset code only goes to a real account; the screen looks the same either way.
        if ($purpose === 'reset' && ! $name) {
            return back()->with('status', 'A new code is on its way.');
        }

        return $this->sendCode($request, $email, $purpose, $name, $purpose === 'reset' ? 'password.reset' : 'verify');
    }

    // ── Forgot password ─────────────────────────────────────────────

    public function showForgot(): View
    {
        return view('shop.auth.forgot');
    }

    public function forgot(Request $request): RedirectResponse
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        $data = $request->validate(['email' => ['required', 'email', 'max:120']]);

        $key = 'forgot:'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 6)) {
            return back()->withErrors(['email' => 'Too many requests. Please try again in a few minutes.']);
        }
        RateLimiter::hit($key, 600);

        $request->session()->put('reset_email', $data['email']);
        $user = User::where('email', $data['email'])->first();

        // Same answer whether or not the account exists, so emails can't be fished for.
        if (! $user) {
            return redirect()->route('password.reset')->with('status', 'If that email has an account, a code is on its way.');
        }

        return $this->sendCode($request, $data['email'], 'reset', $user->name, 'password.reset');
    }

    public function showReset(Request $request): View|RedirectResponse
    {
        $email = $request->session()->get('reset_email');

        if (! $email) {
            return redirect()->route('password.request');
        }

        return view('shop.auth.reset', [
            'email' => $email,
            'wait' => $this->otp->secondsUntilResend($email, 'reset'),
            'devCode' => $request->session()->get('otp_dev_code'),
        ]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $email = $request->session()->get('reset_email');

        if (! $email) {
            return redirect()->route('password.request');
        }

        $request->validate([
            'code' => ['required', 'string'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], ['code.required' => 'Enter the 6-digit code.']);

        $user = User::where('email', $email)->first();

        try {
            if (! $user) {
                throw new RuntimeException('That code isn’t right.');
            }

            $this->otp->verify($email, 'reset', $request->input('code'));
        } catch (RuntimeException $e) {
            return back()->withErrors(['code' => $e->getMessage()]);
        }

        $user->forceFill(['password' => $request->input('password'), 'remember_token' => Str::random(60)])->save();
        $request->session()->forget(['reset_email', 'otp_dev_code']);

        if ($user->status === UserStatus::Blocked) {
            return redirect()->route('login')->with('status', 'Password updated.');
        }

        return $this->signIn($request, $user, false, 'Password updated. You’re logged in 🔐');
    }

    // ── Helpers ─────────────────────────────────────────────────────

    private function signIn(Request $request, User $user, bool $remember, string $message): RedirectResponse
    {
        $guestToken = $request->cookie(CartService::COOKIE);

        Auth::guard('web')->login($user, $remember);
        $request->session()->regenerate();

        $this->carts->mergeGuestCart($user, $guestToken);

        return redirect()->intended(route('home'))->with('status', $message);
    }

    private function sendCode(Request $request, string $email, string $purpose, ?string $name, string $route): RedirectResponse
    {
        try {
            $code = $this->otp->send($email, $purpose, $name);
        } catch (RuntimeException $e) {
            return redirect()->route($route)->withErrors(['code' => $e->getMessage()]);
        }

        // On this computer emails only go to the log file, so show the code to whoever is testing.
        if (app()->isLocal() && in_array(config('mail.default'), ['log', 'array'], true)) {
            $request->session()->put('otp_dev_code', $code);
        }

        return redirect()->route($route)->with('status', 'We’ve sent a 6-digit code to '.$email);
    }

    /** "next" must be a page on this site. */
    private function rememberNext(Request $request): void
    {
        $next = (string) $request->query('next', '');

        if ($next !== '' && (Str::startsWith($next, '/') && ! Str::startsWith($next, '//') || Str::startsWith($next, url('/').'/'))) {
            $request->session()->put('url.intended', $next);
        }
    }

    private function findByLogin(string $login): ?User
    {
        $login = trim($login);

        if (str_contains($login, '@')) {
            return User::where('email', Str::lower($login))->first();
        }

        $phone = $this->tenDigits($login);

        return $phone ? User::where('phone', $phone)->first() : null;
    }

    /** "+91 98765-43210" → "9876543210" */
    private function tenDigits(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone);

        if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
            $digits = substr($digits, 2);
        } elseif (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }

        return $digits;
    }
}
