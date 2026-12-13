<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\LibraryService;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;

class VerificationController extends Controller
{
    public function notice(Request $request)
    {
        return $request->user()->hasVerifiedEmail()
            ? redirect()->route('member.dashboard')
            : view('auth.verify-email');
    }

    /** Имэйлээр ирсэн гарын үсэгтэй (signed) холбоосоор баталгаажуулна. */
    public function verify(EmailVerificationRequest $request, LibraryService $library)
    {
        $user = $request->user();

        if (! $user->hasVerifiedEmail()) {
            $request->fulfill();
            $library->creditWelcomeBonus($user); // Данс 50,000₮ болно
        }

        return redirect()->route('member.dashboard')
            ->with('success', 'Бүртгэл баталгаажлаа! Таны дансанд ' . number_format(LibraryService::WELCOME_BONUS) . '₮ орлоо.');
    }

    public function resend(Request $request)
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('member.dashboard');
        }

        try {
            $request->user()->sendEmailVerificationNotification();
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Имэйл илгээж чадсангүй. .env доторх MAIL_* тохиргоог шалгана уу.');
        }

        return back()->with('success', 'Баталгаажуулах холбоосыг дахин илгээлээ.');
    }
}
