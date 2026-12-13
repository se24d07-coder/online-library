@extends('layouts.app')
@section('title', $book->title)

@section('content')
<nav class="mb-3"><a href="{{ route('home') }}"><i class="bi bi-arrow-left"></i> Хайлт руу буцах</a></nav>
<div class="card border-0 shadow-sm">
    <div class="card-body p-4">
        <div class="row">
            <div class="col-md-8">
                <span class="badge bg-light text-dark">{{ $book->category->name }}</span>
                <h1 class="h3 mt-2">{{ $book->title }}</h1>
                <p class="text-muted">{{ $book->authorNames() }}</p>
                <h6 class="mt-4">Агуулга</h6>
                <p style="white-space: pre-line">{{ $book->description }}</p>
            </div>
            <div class="col-md-4">
                <table class="table table-sm">
                    <tr><th>ISBN</th><td>{{ $book->isbn }}</td></tr>
                    <tr><th>Хэвлэлийн газар</th><td>{{ $book->publisher ?? '—' }}</td></tr>
                    <tr><th>Он</th><td>{{ $book->published_year ?? '—' }}</td></tr>
                    <tr><th>Нийт хувь</th><td>{{ $book->copies_count }}</td></tr>
                    <tr><th>Чөлөөтэй</th><td><strong class="{{ $book->available_count ? 'text-success' : 'text-danger' }}">{{ $book->available_count }}</strong></td></tr>
                </table>

                <div class="alert alert-info small">
                    Захиалгын хугацаа <strong>1 өдөр</strong>. Номын сангаас авахад данснаас <strong>3,500₮</strong> хасагдаж,
                    <strong>7 хоног</strong> түрээслэнэ. Хоцорвол өдөрт <strong>4,000₮</strong> торгууль.
                </div>

                @auth
                    @if (auth()->user()->isMember())
                        @if (! auth()->user()->hasVerifiedEmail())
                            <a href="{{ route('verification.notice') }}" class="btn btn-warning w-100">Эхлээд имэйлээ баталгаажуулна уу</a>
                        @elseif ($book->available_count > 0)
                            <form method="POST" action="{{ route('member.reserve', $book) }}" data-confirm="«{{ $book->title }}» номыг захиалах уу?">
                                @csrf
                                <button class="btn btn-primary w-100"><i class="bi bi-bookmark-plus"></i> Захиалах</button>
                            </form>
                        @else
                            <button class="btn btn-secondary w-100" disabled>Чөлөөтэй хувь алга</button>
                        @endif
                    @endif
                @else
                    <a href="{{ route('login') }}" class="btn btn-primary w-100">Захиалахын тулд нэвтэрнэ үү</a>
                    <div class="text-center small mt-2">Гишүүн биш үү? <a href="{{ route('register') }}">Бүртгүүлэх</a></div>
                @endauth
            </div>
        </div>
    </div>
</div>
@endsection
