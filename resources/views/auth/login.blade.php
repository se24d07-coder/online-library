@extends('layouts.app')
@section('title', $portal === 'staff' ? 'Ажилтны нэвтрэлт' : 'Гишүүний нэвтрэлт')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-5">
        <ul class="nav nav-tabs">
            <li class="nav-item"><a class="nav-link {{ $portal === 'member' ? 'active' : '' }}" href="{{ route('login') }}"><i class="bi bi-person"></i> Гишүүн</a></li>
            <li class="nav-item"><a class="nav-link {{ $portal === 'staff' ? 'active' : '' }}" href="{{ route('staff.login') }}"><i class="bi bi-person-badge"></i> Ажилтан / Менежер</a></li>
        </ul>
        <div class="card border-0 border-top-0 shadow-sm rounded-top-0">
            <div class="card-body p-4">
                <h1 class="h4 mb-3">{{ $portal === 'staff' ? 'Номын сангийн ажилтны нэвтрэлт' : 'Гишүүний нэвтрэлт' }}</h1>
                <form method="POST" action="{{ $portal === 'staff' ? route('staff.login') : route('login') }}" novalidate class="needs-validation">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Имэйл</label>
                        <input type="email" name="email" value="{{ old('email') }}" required maxlength="255"
                               class="form-control @error('email') is-invalid @enderror" autofocus>
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@else<div class="invalid-feedback">Зөв имэйл оруулна уу.</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Нууц үг</label>
                        <input type="password" name="password" required class="form-control @error('password') is-invalid @enderror">
                        <div class="invalid-feedback">@error('password'){{ $message }}@else Нууц үгээ оруулна уу.@enderror</div>
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="remember" id="remember">
                        <label class="form-check-label" for="remember">Намайг сана</label>
                    </div>
                    <button class="btn btn-primary w-100">Нэвтрэх</button>
                </form>
                @if ($portal === 'member')
                    <p class="text-center small mt-3 mb-0">Бүртгэлгүй юу? <a href="{{ route('register') }}">Гишүүн болох</a></p>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
