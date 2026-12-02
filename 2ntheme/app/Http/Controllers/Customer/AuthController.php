<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Setting;
use App\Services\TransferBookingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLoginForm()
    {
        if (Auth::guard('customer')->check()) {
            return redirect()->route('user.bookings');
        }

        return view('frontend.user.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::guard('customer')->attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            return redirect()->intended(route('user.bookings'));
        }

        throw ValidationException::withMessages([
            'email' => __('The provided credentials do not match our records.'),
        ]);
    }

    public function showRegisterForm()
    {
        if (Auth::guard('customer')->check()) {
            return redirect()->route('user.bookings');
        }

        return view('frontend.user.register');
    }

    public function register(Request $request)
    {
        $identityDocRules = ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'];

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:customers,email'],
            'phone' => ['nullable', 'string', 'max:50'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'passport_front' => $identityDocRules,
            'passport_back' => $identityDocRules,
            'pan_card_registration' => $identityDocRules,
        ]);

        $signupBonus = 0;
        if (Setting::get('points_enabled', true)) {
            $signupBonus = intval(Setting::get('points_signup_bonus', 100));
        }

        $customer = Customer::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => $data['password'],
            'points' => $signupBonus,
            'passport_front' => TransferBookingService::storeCustomerDocument($request->file('passport_front')),
            'passport_back' => TransferBookingService::storeCustomerDocument($request->file('passport_back')),
            'pan_card_registration' => TransferBookingService::storeCustomerDocument($request->file('pan_card_registration')),
        ]);

        Auth::guard('customer')->login($customer);
        $request->session()->regenerate();

        $successMsg = 'Welcome! Your account has been created.';
        if ($signupBonus > 0) {
            $successMsg .= " You earned {$signupBonus} loyalty points!";
        }

        return redirect()->route('user.bookings')
            ->with('success', $successMsg);
    }

    public function logout(Request $request)
    {
        Auth::guard('customer')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('user.login');
    }
}
