<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RegisterController extends Controller
{
    public function create()
    {
        return view('auth.register');
    }

    public function store(RegisterRequest $request)
    {
        $data = $request->validated();

        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'], // 'hashed' cast — bcrypt-ээр хадгална
                'role' => User::MEMBER,
            ]);
            $user->profile()->create([
                'last_name' => $data['last_name'],
                'register_no' => $data['register_no'],
                'phone' => $data['phone'],
                'address' => $data['address'],
            ]);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        try {
            $user->sendEmailVerificationNotification(); // Gmail SMTP-ээр холбоос илгээнэ
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('verification.notice')
                ->with('warning', 'Бүртгэл үүслээ, гэхдээ имэйл илгээхэд алдаа гарлаа. «Дахин илгээх» товчийг дарна уу.');
        }

        return redirect()->route('verification.notice')
            ->with('success', 'Бүртгэл амжилттай! Имэйлээ шалгаж баталгаажуулна уу.');
    }
}
