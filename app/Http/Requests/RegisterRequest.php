<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'register_no' => mb_strtoupper(trim((string) $this->register_no)),
            'email' => mb_strtolower(trim((string) $this->email)),
            'phone' => preg_replace('/\s+/', '', (string) $this->phone),
        ]);
    }

    public function rules(): array
    {
        return [
            'last_name' => ['required', 'string', 'max:50', 'regex:/^[\p{L}\s\-]+$/u'],
            'name' => ['required', 'string', 'max:50', 'regex:/^[\p{L}\s\-]+$/u'],
            // РД: 2 кирилл үсэг + 8 оронтой тоо (жишээ: УБ99112233)
            'register_no' => ['required', 'regex:/^[А-ЯЁӨҮ]{2}[0-9]{8}$/u', 'unique:member_profiles,register_no'],
            'phone' => ['required', 'regex:/^[6-9][0-9]{7}$/', 'unique:member_profiles,phone'],
            'email' => ['required', 'email:filter', 'max:255', 'unique:users,email'],
            'address' => ['required', 'string', 'min:5', 'max:255'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ];
    }

    public function attributes(): array
    {
        return [
            'last_name' => 'Овог', 'name' => 'Нэр', 'register_no' => 'Регистрийн дугаар',
            'phone' => 'Утасны дугаар', 'email' => 'Имэйл', 'address' => 'Гэрийн хаяг', 'password' => 'Нууц үг',
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute заавал бөглөнө.',
            'unique' => 'Энэ :attribute бүртгэлтэй байна.',
            'email' => 'Имэйл хаяг буруу байна.',
            'register_no.regex' => 'РД 2 кирилл үсэг, 8 тоо байна (жишээ: УБ99112233).',
            'phone.regex' => 'Утасны дугаар 8 оронтой байна.',
            'last_name.regex' => 'Овогт зөвхөн үсэг ашиглана.',
            'name.regex' => 'Нэрэнд зөвхөн үсэг ашиглана.',
            'confirmed' => 'Нууц үг таарахгүй байна.',
            'min' => ':attribute хэт богино байна.',
            'max' => ':attribute хэт урт байна.',
        ];
    }
}
