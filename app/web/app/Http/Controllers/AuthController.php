<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function show()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ], [], ['email' => 'email or student ID']);

        // Students can sign in with their student ID instead of their email.
        $email = $data['email'];
        if (! str_contains($email, '@')) {
            $email = Student::where('student_code', $email)->first()?->user?->email ?? $email;
        }

        if (! Auth::attempt(['email' => $email, 'password' => $data['password'], 'is_active' => true], $request->boolean('remember'))) {
            AuditLog::record('auth.failed', null, ['login' => $data['email']]);

            return back()->withErrors(['email' => 'The email, student ID or password is not correct.'])->onlyInput('email');
        }

        $request->session()->regenerate();
        $request->user()->forceFill(['last_login_at' => now()])->save();
        AuditLog::record('auth.login');

        return redirect()->intended(route('home'));
    }

    public function logout(Request $request)
    {
        AuditLog::record('auth.logout');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
