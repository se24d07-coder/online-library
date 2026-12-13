@extends('layouts.app')
@section('title', 'Ажилтны ширээ')

@section('content')
@if ($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <h1 class="h4"><i class="bi bi-upc-scan"></i> Гишүүн хайх</h1>
        <form id="lookupForm" method="GET" action="{{ route('staff.desk') }}" data-ajax="{{ route('staff.lookup') }}" class="row g-2">
            <div class="col-md-8">
                <input type="text" name="q" value="{{ $q }}" required maxlength="20" class="form-control form-control-lg"
                       placeholder="Захиалгын дугаар (R…) эсвэл утасны дугаар (8 орон)" autofocus>
            </div>
            <div class="col-md-4 d-grid"><button class="btn btn-primary btn-lg">Хайх</button></div>
        </form>
    </div>
</div>

<div id="lookupResult" class="mb-4">
    @if ($q !== '')
        @include('staff._lookup', ['result' => $result, 'q' => $q])
    @endif
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white"><strong>Хүлээгдэж буй захиалга</strong></div>
            <ul class="list-group list-group-flush">
                @forelse ($todayPending as $r)
                    <li class="list-group-item d-flex justify-content-between align-items-center small">
                        <span><a href="{{ route('staff.desk', ['q' => $r->code]) }}" class="fw-bold">{{ $r->code }}</a> — {{ $r->copy->book->title }}<br>
                            <span class="text-muted">{{ $r->user->name }} · {{ $r->user->profile?->phone }}</span></span>
                        <span class="text-muted">{{ $r->expires_at->diffForHumans() }}</span>
                    </li>
                @empty
                    <li class="list-group-item text-muted small">Алга.</li>
                @endforelse
            </ul>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white"><strong class="text-danger">Хугацаа хэтэрсэн түрээс</strong></div>
            <ul class="list-group list-group-flush">
                @forelse ($overdue as $rental)
                    <li class="list-group-item d-flex justify-content-between small">
                        <span>{{ $rental->reservation->copy->book->title }}<br>
                            <a href="{{ route('staff.desk', ['q' => $rental->reservation->user->profile?->phone]) }}">{{ $rental->reservation->user->name }} · {{ $rental->reservation->user->profile?->phone }}</a></span>
                        <span class="text-danger">{{ $rental->lateDays() }} өдөр · {{ number_format($rental->estimatedFine()) }}₮</span>
                    </li>
                @empty
                    <li class="list-group-item text-muted small">Алга.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection
