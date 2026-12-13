@extends('layouts.app')
@section('title', 'Гишүүнээр бүртгүүлэх')

@php
    $fields = [
        ['last_name', 'Овог', 'text', 'maxlength=50 pattern="[^0-9]+"', 'Зөвхөн үсэг'],
        ['name', 'Нэр', 'text', 'maxlength=50 pattern="[^0-9]+"', 'Зөвхөн үсэг'],
        ['register_no', 'Регистрийн дугаар', 'text', 'maxlength=10 pattern="[А-ЯЁӨҮа-яёөү]{2}[0-9]{8}" placeholder="УБ99112233"', '2 кирилл үсэг + 8 тоо'],
        ['phone', 'Утасны дугаар', 'tel', 'maxlength=8 pattern="[6-9][0-9]{7}" placeholder="99112233"', '8 оронтой дугаар'],
        ['email', 'Имэйл', 'email', 'maxlength=255', 'Зөв имэйл хаяг оруулна уу'],
    ];
@endphp

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h1 class="h4">Гишүүнээр бүртгүүлэх</h1>
                <p class="text-muted small">Бүртгэлээ имэйлээр баталгаажуулахад таны виртуал дансанд <strong>50,000₮</strong> орно.</p>

                <form method="POST" action="{{ route('register') }}" novalidate class="needs-validation row g-3">
                    @csrf
                    @foreach ($fields as [$name, $label, $type, $attrs, $hint])
                        <div class="col-md-6">
                            <label class="form-label">{{ $label }} <span class="text-danger">*</span></label>
                            <input type="{{ $type }}" name="{{ $name }}" value="{{ old($name) }}" required {!! $attrs !!}
                                   class="form-control @error($name) is-invalid @enderror">
                            <div class="invalid-feedback">@error($name){{ $message }}@else{{ $hint }}@enderror</div>
                        </div>
                    @endforeach
                    <div class="col-md-6"></div>
                    <div class="col-12">
                        <label class="form-label">Гэрийн хаяг <span class="text-danger">*</span></label>
                        <textarea name="address" rows="2" required minlength="5" maxlength="255"
                                  class="form-control @error('address') is-invalid @enderror">{{ old('address') }}</textarea>
                        <div class="invalid-feedback">@error('address'){{ $message }}@else Хаягаа дэлгэрэнгүй бичнэ үү.@enderror</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Нууц үг <span class="text-danger">*</span></label>
                        <input type="password" name="password" required minlength="8" pattern="(?=.*[A-Za-z])(?=.*\d).{8,}"
                               class="form-control @error('password') is-invalid @enderror">
                        <div class="invalid-feedback">@error('password'){{ $message }}@else Дор хаяж 8 тэмдэгт, үсэг ба тоо агуулна.@enderror</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Нууц үг давтах <span class="text-danger">*</span></label>
                        <input type="password" name="password_confirmation" required minlength="8" class="form-control" data-match="password">
                        <div class="invalid-feedback">Нууц үг таарахгүй байна.</div>
                    </div>
                    <div class="col-12">
                        <button class="btn btn-primary w-100">Бүртгүүлэх</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
