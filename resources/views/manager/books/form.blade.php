@extends('layouts.app')
@section('title', $book->exists ? 'Ном засах' : 'Ном нэмэх')

@section('content')
<nav class="mb-3"><a href="{{ route('manager.books.index') }}"><i class="bi bi-arrow-left"></i> Жагсаалт</a></nav>
<div class="row g-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h1 class="h4">{{ $book->exists ? 'Ном засах' : 'Шинэ ном нэмэх' }}</h1>
                <form method="POST" novalidate class="needs-validation row g-3"
                      action="{{ $book->exists ? route('manager.books.update', $book) : route('manager.books.store') }}">
                    @csrf
                    @if ($book->exists) @method('PUT') @endif

                    <div class="col-md-8">
                        <label class="form-label">Номын нэр *</label>
                        <input name="title" value="{{ old('title', $book->title) }}" required maxlength="255" class="form-control @error('title') is-invalid @enderror">
                        <div class="invalid-feedback">@error('title'){{ $message }}@else Номын нэр оруулна уу.@enderror</div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">ISBN *</label>
                        <input name="isbn" value="{{ old('isbn', $book->isbn) }}" required pattern="[0-9\-]{10,17}X?" class="form-control @error('isbn') is-invalid @enderror">
                        <div class="invalid-feedback">@error('isbn'){{ $message }}@else 10 эсвэл 13 оронтой.@enderror</div>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label">Зохиогч * <span class="small text-muted">(олон бол таслалаар)</span></label>
                        <input name="authors" value="{{ old('authors', $book->exists ? $book->authorNames() : '') }}" required maxlength="255" class="form-control @error('authors') is-invalid @enderror">
                        <div class="invalid-feedback">@error('authors'){{ $message }}@else Зохиогч оруулна уу.@enderror</div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Ангилал *</label>
                        <select name="category_id" required class="form-select @error('category_id') is-invalid @enderror">
                            <option value="">Сонгох…</option>
                            @foreach ($categories as $c)
                                <option value="{{ $c->id }}" @selected((string) old('category_id', $book->category_id) === (string) $c->id)>{{ $c->name }}</option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback">@error('category_id'){{ $message }}@else Ангилал сонгоно уу.@enderror</div>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label">Хэвлэлийн газар</label>
                        <input name="publisher" value="{{ old('publisher', $book->publisher) }}" maxlength="255" class="form-control @error('publisher') is-invalid @enderror">
                        @error('publisher')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Хэвлэсэн он</label>
                        <input type="number" name="published_year" value="{{ old('published_year', $book->published_year) }}" min="1000" max="{{ date('Y') + 1 }}" class="form-control @error('published_year') is-invalid @enderror">
                        <div class="invalid-feedback">@error('published_year'){{ $message }}@else Он буруу.@enderror</div>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Агуулга *</label>
                        <textarea name="description" rows="5" required minlength="10" maxlength="5000" class="form-control @error('description') is-invalid @enderror">{{ old('description', $book->description) }}</textarea>
                        <div class="invalid-feedback">@error('description'){{ $message }}@else Дор хаяж 10 тэмдэгт.@enderror</div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">{{ $book->exists ? 'Нэмэх хувийн тоо' : 'Хувийн тоо *' }}</label>
                        <input type="number" name="add_copies" value="{{ old('add_copies', $book->exists ? 0 : 1) }}" min="{{ $book->exists ? 0 : 1 }}" max="50" {{ $book->exists ? '' : 'required' }} class="form-control @error('add_copies') is-invalid @enderror">
                        <div class="invalid-feedback">@error('add_copies'){{ $message }}@else 1-50 хооронд.@enderror</div>
                    </div>
                    <div class="col-12"><button class="btn btn-primary">Хадгалах</button></div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <h6>Шинэ ангилал</h6>
                <form method="POST" action="{{ route('manager.categories.store') }}" class="d-flex gap-1">@csrf
                    <input name="name" required maxlength="100" class="form-control form-control-sm" placeholder="Ангиллын нэр">
                    <button class="btn btn-sm btn-outline-primary">Нэмэх</button>
                </form>
                @error('name')<div class="small text-danger mt-1">{{ $message }}</div>@enderror
            </div>
        </div>

        @if ($book->exists)
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white"><strong>Хувиуд</strong></div>
                <ul class="list-group list-group-flush">
                    @foreach ($book->copies as $copy)
                        @php $st = ['available' => ['success', 'Чөлөөтэй'], 'reserved' => ['primary', 'Захиалсан'], 'rented' => ['warning', 'Түрээсэнд'], 'lost' => ['dark', 'Гээгдсэн']][$copy->status]; @endphp
                        <li class="list-group-item d-flex justify-content-between align-items-center small">
                            <span>{{ $copy->barcode }} <span class="badge bg-{{ $st[0] }}">{{ $st[1] }}</span></span>
                            @if (in_array($copy->status, ['available', 'lost']))
                                <form method="POST" action="{{ route('manager.copies.status', $copy) }}">@csrf
                                    <input type="hidden" name="status" value="{{ $copy->status === 'lost' ? 'available' : 'lost' }}">
                                    <button class="btn btn-link btn-sm p-0">{{ $copy->status === 'lost' ? 'Олдсон' : 'Гээгдсэн' }}</button>
                                </form>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
</div>
@endsection
