<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'account_type' => ['nullable', Rule::in(['user', 'admin'])],
            'admin_code' => ['nullable', 'string'],
        ]);

        $isAdmin = $request->input('account_type', 'user') === 'admin';

        if ($isAdmin && User::where('is_admin', true)->exists()) {
            $expectedCode = config('services.admin_registration_code');

            if (blank($expectedCode) || ! hash_equals((string) $expectedCode, (string) $request->input('admin_code'))) {
                throw ValidationException::withMessages([
                    'admin_code' => 'Enter the correct admin access code to create another admin account.',
                ]);
            }
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'is_admin' => $isAdmin,
        ]);

        event(new Registered($user));

        Auth::login($user);

        return redirect($isAdmin
            ? route('filament.admin.pages.dashboard', absolute: false)
            : route('dashboard', absolute: false));
    }
}
