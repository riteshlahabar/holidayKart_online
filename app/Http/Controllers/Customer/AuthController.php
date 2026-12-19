<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Setting;
use App\Services\CustomPackageDraftService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLoginForm(Request $request)
    {
        if (Auth::guard('customer')->check()) {
            return redirect()->route('user.bookings');
        }

        $this->rememberRedirect($request);

        return view('frontend.user.login', [
            'redirect' => $this->safeRedirect($request),
        ]);
    }

    public function login(Request $request, CustomPackageDraftService $drafts)
    {
        $this->rememberRedirect($request);

        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::guard('customer')->attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            // Pick up an unfinished customise booking unless the customer was heading elsewhere.
            $default = $drafts->activeFor(Auth::guard('customer')->user())
                ? route('packages', ['tab' => 'customize'])
                : route('user.bookings');

            return redirect()->intended($default);
        }

        throw ValidationException::withMessages([
            'email' => __('The provided credentials do not match our records.'),
        ]);
    }

    public function showRegisterForm(Request $request)
    {
        if (Auth::guard('customer')->check()) {
            return redirect()->route('user.bookings');
        }

        $this->rememberRedirect($request);

        return view('frontend.user.register', [
            'redirect' => $this->safeRedirect($request),
        ]);
    }

    public function register(Request $request)
    {
        $this->rememberRedirect($request);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:customers,email'],
            'phone' => ['required', 'string', 'max:50'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $signupBonus = 0;
        if (Setting::get('points_enabled', true)) {
            $signupBonus = intval(Setting::get('points_signup_bonus', 100));
        }

        $customer = Customer::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'password' => $data['password'],
            'points' => $signupBonus,
        ]);

        Auth::guard('customer')->login($customer);
        $request->session()->regenerate();

        $successMsg = 'Welcome! Your account has been created.';
        if ($signupBonus > 0) {
            $successMsg .= " You earned {$signupBonus} loyalty points!";
        }

        return redirect()->intended(route('user.bookings'))
            ->with('success', $successMsg);
    }

    public function logout(Request $request)
    {
        Auth::guard('customer')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('user.login');
    }

    private function rememberRedirect(Request $request): void
    {
        $redirect = $this->safeRedirect($request);
        if ($redirect) {
            $request->session()->put('url.intended', url($redirect));
        }
    }

    private function safeRedirect(Request $request): ?string
    {
        $redirect = $request->input('redirect', $request->query('redirect'));
        if (! is_string($redirect)) {
            return null;
        }

        $redirect = trim($redirect);
        if ($redirect === '' || ! str_starts_with($redirect, '/') || str_starts_with($redirect, '//') || str_contains($redirect, '\\')) {
            return null;
        }

        return $redirect;
    }
}
