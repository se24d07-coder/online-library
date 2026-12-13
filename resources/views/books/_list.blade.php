@php $colors = ['#4e73df', '#1cc88a', '#36b9cc', '#f6c23e', '#e74a3b', '#6f42c1']; @endphp
<div class="row g-3">
    @forelse ($books as $book)
        <div class="col-sm-6 col-lg-4">
            <div class="card h-100 border-0 shadow-sm book-card">
                <div class="book-cover" style="background: {{ $colors[$book->id % count($colors)] }}"><i class="bi bi-book"></i></div>
                <div class="card-body">
                    <span class="badge bg-light text-dark mb-1">{{ $book->category->name }}</span>
                    <h5 class="card-title mb-1">{{ $book->title }}</h5>
                    <div class="text-muted small mb-2">{{ $book->authorNames() }}</div>
                    <p class="card-text small">{{ \Illuminate\Support\Str::limit($book->description, 90) }}</p>
                </div>
                <div class="card-footer bg-white border-0 d-flex justify-content-between align-items-center">
                    @if ($book->available_count > 0)
                        <span class="badge bg-success">Чөлөөтэй {{ $book->available_count }}/{{ $book->copies_count }}</span>
                    @else
                        <span class="badge bg-secondary">Одоогоор байхгүй</span>
                    @endif
                    <a href="{{ route('books.show', $book) }}" class="btn btn-sm btn-outline-primary">Дэлгэрэнгүй</a>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12"><div class="alert alert-light text-center">Хайлтад тохирох ном олдсонгүй.</div></div>
    @endforelse
</div>
<div class="mt-3 ajax-pagination">{{ $books->links() }}</div>
