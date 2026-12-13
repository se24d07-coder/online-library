@extends('layouts.app')
@section('title', 'Сунгалтын хүсэлт')

@section('content')
@if ($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif
<h1 class="h4 mb-3"><i class="bi bi-calendar-plus"></i> Хугацаа сунгах хүсэлтүүд
    <span class="badge bg-warning text-dark" id="pendingCount">{{ $pending->count() }}</span></h1>
<p class="text-muted small">Шинэ хүсэлт ирэхэд баруун доод буланд мэдэгдэл гарч, хонх дээр тоо нэмэгдэнэ.</p>

<div class="card border-0 shadow-sm mb-4">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Гишүүн</th><th>Ном</th><th>Одоогийн хугацаа</th><th>Илгээсэн</th><th style="width:330px">Шийдвэр</th></tr></thead>
            <tbody>
            @forelse ($pending as $req)
                @php $rental = $req->rental; $u = $rental->reservation->user; @endphp
                <tr>
                    <td>{{ $u->name }}<br><span class="small text-muted">{{ $u->profile?->phone }}</span></td>
                    <td>{{ $rental->reservation->copy->book->title }}</td>
                    <td>{{ $rental->due_at->format('Y-m-d H:i') }}<br><span class="small text-muted">→ {{ $rental->due_at->copy()->addDays(7)->format('Y-m-d') }}</span></td>
                    <td class="small">{{ $req->created_at->diffForHumans() }}</td>
                    <td>
                        <form method="POST" action="{{ route('staff.extensions.decide', $req) }}" class="d-flex gap-1">@csrf
                            <input type="text" name="note" maxlength="255" class="form-control form-control-sm" placeholder="Тайлбар (заавал биш)">
                            <button name="decision" value="approve" class="btn btn-sm btn-success" title="Зөвшөөрөх"><i class="bi bi-check-lg"></i></button>
                            <button name="decision" value="reject" class="btn btn-sm btn-danger" title="Татгалзах"><i class="bi bi-x-lg"></i></button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted">Шийдвэрлэх хүсэлт алга.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<h2 class="h6">Сүүлд шийдвэрлэсэн</h2>
<div class="card border-0 shadow-sm">
    <ul class="list-group list-group-flush">
        @forelse ($decided as $req)
            <li class="list-group-item small d-flex justify-content-between">
                <span>{{ $req->rental->reservation->user->name }} — {{ $req->rental->reservation->copy->book->title }}
                    @if ($req->note)<span class="text-muted">({{ $req->note }})</span>@endif</span>
                <span><span class="badge bg-{{ $req->status === 'approved' ? 'success' : 'danger' }}">{{ $req->statusLabel() }}</span>
                    {{ $req->decider?->name }} · {{ $req->decided_at?->format('m-d H:i') }}</span>
            </li>
        @empty
            <li class="list-group-item small text-muted">Алга.</li>
        @endforelse
    </ul>
</div>
@endsection
