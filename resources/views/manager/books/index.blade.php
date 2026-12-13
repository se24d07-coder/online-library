@extends('layouts.app')
@section('title', 'Ном удирдах')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h4 mb-0"><i class="bi bi-collection"></i> Номын мэдээлэл удирдах</h1>
    <div class="d-flex gap-2">
        <form method="GET" class="d-flex gap-1">
            <input type="search" name="q" value="{{ $q }}" maxlength="100" class="form-control form-control-sm" placeholder="Хайх…">
            <button class="btn btn-sm btn-outline-secondary"><i class="bi bi-search"></i></button>
        </form>
        <a href="{{ route('manager.books.create') }}" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg"></i> Ном нэмэх</a>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Нэр</th><th>Зохиогч</th><th>ISBN</th><th>Ангилал</th><th>Хувь (чөлөөтэй/нийт)</th><th></th></tr></thead>
            <tbody>
            @forelse ($books as $book)
                <tr>
                    <td><a href="{{ route('books.show', $book) }}">{{ $book->title }}</a></td>
                    <td class="small">{{ $book->authorNames() }}</td>
                    <td class="small">{{ $book->isbn }}</td>
                    <td><span class="badge bg-light text-dark">{{ $book->category->name }}</span></td>
                    <td>{{ $book->available_count }} / {{ $book->copies_count }}</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('manager.books.edit', $book) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                        <form method="POST" action="{{ route('manager.books.destroy', $book) }}" class="d-inline" data-confirm="«{{ $book->title }}» номыг устгах уу?">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted">Ном алга.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-body py-2">{{ $books->links() }}</div>
</div>
@endsection
