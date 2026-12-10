<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Belonging;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function showSignup(): View
    {
        return view('auth.signup');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Those details did not match an account.'])->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function signup(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => strtolower($data['email']),
                'password' => Hash::make($data['password']),
            ]);

            // Keep existing local demo data when the first account is created.
            Belonging::withoutGlobalScopes()->whereNull('user_id')->update(['user_id' => $user->id]);
            Activity::withoutGlobalScopes()->whereNull('user_id')->update(['user_id' => $user->id]);
            Setting::withoutGlobalScopes()->whereNull('user_id')->update(['user_id' => $user->id]);

            app(DatabaseSeeder::class)->run($user->id);

            $now = now();
            $rows = [];
            foreach (['display_name' => $user->name, 'workspace_mode' => 'household', 'storage_name' => 'Main entrance storage', 'reminders_enabled' => '1'] as $key => $value) {
                $rows[] = [
                    'user_id' => $user->id,
                    'key' => $key,
                    'value' => $value,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            Setting::withoutGlobalScopes()->insertOrIgnore($rows);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
