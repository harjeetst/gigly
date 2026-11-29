<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Domain\Identity\Models\User;
use App\Domain\Identity\Services\TwoFactor;
use App\Domain\Shared\Services\Audit;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        $key = 'login:'.Str::lower($data['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($key)])]);
        }

        $user = User::query()->where('email', Str::lower($data['email']))->first();

        if (! $user || ! Hash::check($data['password'], $user->password) || $user->isSuspended()) {
            RateLimiter::hit($key);
            Audit::log('auth.failed', $user, ['email' => $data['email']]);

            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        RateLimiter::clear($key);

        if ($user->hasTwoFactorEnabled()) {
            // Not authenticated yet: only remember who has to pass the second factor.
            $request->session()->put('2fa', ['id' => $user->id, 'remember' => $request->boolean('remember'), 'at' => time()]);

            return redirect()->route('two-factor.challenge');
        }

        return $this->completeLogin($request, $user, $request->boolean('remember'));
    }

    public function challenge(Request $request): View|RedirectResponse
    {
        return $request->session()->has('2fa') ? view('auth.two-factor') : redirect()->route('login');
    }

    public function verifyChallenge(Request $request, TwoFactor $twoFactor): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string', 'max:20']]);
        $pending = $request->session()->get('2fa');

        if (! is_array($pending) || time() - $pending['at'] > 600) {
            return redirect()->route('login');
        }

        $key = '2fa-attempts:'.$pending['id'];

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['code' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($key)])]);
        }

        $user = User::query()->whereKey((int) $pending['id'])->firstOrFail();

        if (! $twoFactor->challenge($user, $request->string('code')->toString())) {
            RateLimiter::hit($key);

            throw ValidationException::withMessages(['code' => __('The code is not valid.')]);
        }

        RateLimiter::clear($key);
        $request->session()->forget('2fa');

        return $this->completeLogin($request, $user, (bool) $pending['remember']);
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    private function completeLogin(Request $request, User $user, bool $remember): RedirectResponse
    {
        Auth::login($user, $remember);
        $request->session()->regenerate();
        Audit::log('auth.login', $user, userId: $user->id);

        return redirect()->intended(route('dashboard'));
    }
}
