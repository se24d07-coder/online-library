<!DOCTYPE html>
<html lang="mn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Онлайн номын сан')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background: #f6f7fb; }
        .book-card { transition: transform .15s; }
        .book-card:hover { transform: translateY(-3px); }
        .book-cover { height: 140px; display:flex; align-items:center; justify-content:center; font-size: 3rem; color:#fff; border-radius: .5rem .5rem 0 0; }
        .notif-item.unread { background: #eef4ff; }
        #notifMenu { width: 340px; max-height: 420px; overflow-y: auto; }
    </style>
</head>
<body>
@include('partials.nav')

<main class="container py-4">
    @foreach (['success' => 'success', 'error' => 'danger', 'warning' => 'warning'] as $key => $cls)
        @if (session($key))
            <div class="alert alert-{{ $cls }} alert-dismissible fade show">
                {{ session($key) }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
    @endforeach

    @yield('content')
</main>

<footer class="text-center text-muted small py-4">© {{ date('Y') }} Онлайн номын сан · Бие даалт 2</footer>

{{-- Real-time мэдэгдлийн toast-ууд энд гарна --}}
<div class="toast-container position-fixed bottom-0 end-0 p-3" id="toastBox"></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('js/app.js') }}"></script>
@stack('scripts')
</body>
</html>
