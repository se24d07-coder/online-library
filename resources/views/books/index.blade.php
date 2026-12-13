@extends('layouts.app')
@section('title', 'Ном хайх — Онлайн номын сан')

@section('content')
<div class="p-4 mb-4 bg-white rounded-3 shadow-sm">
    <h1 class="h3 mb-3"><i class="bi bi-search"></i> Ном хайх</h1>
    {{-- JS идэвхгүй үед ч энгийн GET форм ажиллана; JS байвал AJAX-аар шууд шинэчлэгдэнэ --}}
    <form id="searchForm" action="{{ route('home') }}" method="GET" data-ajax="{{ route('books.search') }}" class="row g-2">
        <div class="col-md-5">
            <input type="search" name="q" value="{{ request('q') }}" maxlength="100" class="form-control" placeholder="Номын нэр, агуулга, зохиогч, ISBN…" autocomplete="off">
        </div>
        <div class="col-md-3">
            <select name="field" class="form-select">
                @foreach ($fields as $k => $label)
                    <option value="{{ $k }}" @selected(request('field', 'all') === $k)>{{ $label }}-аар</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <select name="category" class="form-select">
                <option value="">Бүх ангилал</option>
                @foreach ($categories as $c)
                    <option value="{{ $c->id }}" @selected((string) request('category') === (string) $c->id)>{{ $c->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-1 d-grid"><button class="btn btn-primary"><i class="bi bi-search"></i></button></div>
    </form>
    @if ($errors->any())<div class="text-danger small mt-2">{{ $errors->first() }}</div>@endif
</div>

<div class="d-flex justify-content-between align-items-center mb-2">
    <span class="text-muted">Олдсон: <strong id="resultTotal">{{ $books->total() }}</strong> ном</span>
    <span id="searchSpinner" class="spinner-border spinner-border-sm text-primary d-none"></span>
</div>

<div id="results">
    @include('books._list', ['books' => $books])
</div>
@endsection
