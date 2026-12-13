<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Хоёр тусдаа нэвтрэх хэсэг:
 *   /login        — гишүүн (үйлчлүүлэгч)
 *   /staff/login  — номын сангийн ажилтан, менежер
 */
class LoginController extends Controller
{
    public function showMember()
    {
        return view('auth.login', ['portal' => 'member']);
    }

    public function showStaff()
    {
        return view('auth.login', ['portal' => 'staff']);
    }

    public function member(Request $request)
    {
        return $this->attempt($request, 'member');
    }

    public function staff(Request $request)
    {
        return $this->attempt($request, 'staff');
    }

    private function attempt(Request $request, string $portal)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'required' => 'Энэ талбарыг бөглөнө үү.',
            'email' => 'Имэйл хаяг буруу байна.',
        ]);

        // Brute-force халдлагаас хамгаалах: 1 минутад 5 оролдлого
        $key = Str::lower($request->input('email')) . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Хэт олон оролдлого. ' . RateLimiter::availableIn($key) . ' секундын дараа дахин оролдоно уу.',
            ]);
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['email' => 'Имэйл эсвэл нууц үг буруу байна.']);
        }

        $user = Auth::user();
        $allowed = $portal === 'staff' ? $user->isStaff() : $user->isMember();
        if (! $allowed) {
            Auth::logout();
            throw ValidationException::withMessages([
                'email' => $portal === 'staff'
                    ? 'Энэ хэсэгт зөвхөн номын сангийн ажилтан нэвтэрнэ.'
                    : 'Ажилтан та «Ажилтны нэвтрэлт» хэсгийг ашиглана уу.',
            ]);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate(); // Session fixation-оос хамгаална

        $home = $user->isStaff() ? route('staff.desk') : route('member.dashboard');

        return redirect()->intended($home);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
