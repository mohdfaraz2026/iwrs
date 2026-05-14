<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AdminLogin extends Controller
{
    public function index(): View
    {
        return view('admin.auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'username' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::query()->where('email', $data['username'])->first();

        if (! $user) {
            return back()->withInput()->with('emsg', 'Email address does not exist.');
        }

        if ($user->locked_until && now()->lessThan($user->locked_until)) {
            return back()->withInput()->with('emsg', 'Account is temporarily locked after failed login attempts. Please try again later or contact admin.');
        }

        if (! Hash::check($data['password'], $user->password)) {
            $user->forceFill([
                'failed_login_attempts' => ((int) ($user->failed_login_attempts ?? 0)) + 1,
                'locked_until' => ((int) ($user->failed_login_attempts ?? 0)) + 1 >= 5 ? now()->addMinutes(30) : $user->locked_until,
            ])->save();

            return back()->withInput()->with('emsg', 'Incorrect password entered.');
        }

        if ((int) ($user->status ?? 1) !== 1) {
            return back()->with('emsg', 'You do not have permission to login. Please contact admin.');
        }

        $user->forceFill([
            'login_count' => ((int) ($user->login_count ?? 0)) + 1,
            'failed_login_attempts' => 0,
            'locked_until' => null,
            'last_login' => now(),
        ])->save();

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('adminLoggedIn', [
            'user_id' => $user->id,
            'user_name' => $user->name,
            'username' => $data['username'],
        ]);

        return redirect($user->redirectPath())->with('smsg', 'Successfully logged in.');
    }

    public function viewForgetPassword(): View
    {
        return view('admin.auth.forget-password');
    }

    public function emailSent(): View
    {
        return view('admin.auth.email-sent');
    }

    public function invalidLink(): View
    {
        return view('admin.auth.invalid-link');
    }

    public function viewResetPassword(): View
    {
        return view('admin.auth.reset-password');
    }
}
