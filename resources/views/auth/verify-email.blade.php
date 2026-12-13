@extends('layouts.app')
@section('title', 'Имэйл баталгаажуулах')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card border-0 shadow-sm text-center">
            <div class="card-body p-5">
                <i class="bi bi-envelope-check display-4 text-primary"></i>
                <h1 class="h4 mt-3">Имэйлээ шалгана уу</h1>
                <p class="text-muted">
                    <strong>{{ auth()->user()->email }}</strong> хаяг руу баталгаажуулах холбоос илгээлээ.
                    Холбоос дээр дарснаар бүртгэл идэвхжиж, дансанд <strong>50,000₮</strong> орно.
                </p>
                <form method="POST" action="{{ route('verification.send') }}">
                    @csrf
                    <button class="btn btn-outline-primary">Холбоосыг дахин илгээх</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
