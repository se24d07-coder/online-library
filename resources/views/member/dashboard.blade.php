@extends('layouts.app')
@section('title', 'Миний самбар')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Дансны үлдэгдэл</div>
                <div class="display-6 fw-bold {{ $balance < 0 ? 'text-danger' : 'text-success' }}">{{ number_format($balance) }}₮</div>
                @if ($balance < 3500)
                    <div class="small text-danger">Үлдэгдэл хүрэлцэхгүй — номын санд очиж цэнэглэнэ үү.</div>
                @endif
            </div>
        </div>
    </div>
    <div class="col-md-8">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body small">
                <div class="fw-bold mb-1">{{ $user->profile?->last_name }} {{ $user->name }}</div>
                <div><i class="bi bi-envelope"></i> {{ $user->email }} · <i class="bi bi-telephone"></i> {{ $user->profile?->phone }} · РД: {{ $user->profile?->register_no }}</div>
                <div><i class="bi bi-house"></i> {{ $user->profile?->address }}</div>
                <div class="text-muted mt-2">Ном авахдаа ажилтанд <strong>захиалгын дугаар</strong> эсвэл <strong>утасны дугаараа</strong> хэлнэ үү.</div>
            </div>
        </div>
    </div>
</div>

{{-- Хүлээгдэж буй захиалга --}}
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white"><strong><i class="bi bi-bookmark"></i> Хүлээгдэж буй захиалга</strong> <span class="text-muted small">(1 өдрийн дотор авна)</span></div>
    <div class="table-responsive">
        <table class="table mb-0 align-middle">
            <thead><tr><th>Дугаар</th><th>Ном</th><th>Авах хугацаа</th><th></th></tr></thead>
            <tbody>
            @forelse ($pending as $r)
                <tr>
                    <td><span class="badge bg-primary fs-6">{{ $r->code }}</span></td>
                    <td>{{ $r->copy->book->title }}</td>
                    <td>{{ $r->expires_at->format('Y-m-d H:i') }} <span class="text-muted small">({{ $r->expires_at->diffForHumans() }})</span></td>
                    <td class="text-end">
                        <form method="POST" action="{{ route('member.cancel', $r) }}" data-confirm="Захиалгыг цуцлах уу?">@csrf
                            <button class="btn btn-sm btn-outline-danger">Цуцлах</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-muted text-center">Хүлээгдэж буй захиалга алга. <a href="{{ route('home') }}">Ном хайх</a></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Түрээсэлж буй ном --}}
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white"><strong><i class="bi bi-journal-bookmark"></i> Түрээсэлж буй ном</strong></div>
    <div class="table-responsive">
        <table class="table mb-0 align-middle">
            <thead><tr><th>Ном</th><th>Авсан</th><th>Буцаах хугацаа</th><th>Сунгалт</th></tr></thead>
            <tbody>
            @forelse ($active as $rental)
                @php $ext = $rental->extensionRequest; @endphp
                <tr class="{{ $rental->isOverdue() ? 'table-danger' : '' }}">
                    <td>{{ $rental->reservation->copy->book->title }}</td>
                    <td>{{ $rental->issued_at->format('Y-m-d') }}</td>
                    <td>
                        {{ $rental->due_at->format('Y-m-d H:i') }}
                        @if ($rental->isOverdue())
                            <div class="small text-danger">{{ $rental->lateDays() }} өдөр хоцорсон · торгууль {{ number_format($rental->estimatedFine()) }}₮</div>
                        @endif
                    </td>
                    <td>
                        @if ($ext)
                            @php $cls = ['pending' => 'warning', 'approved' => 'success', 'rejected' => 'danger'][$ext->status]; @endphp
                            <span class="badge bg-{{ $cls }}">{{ $ext->statusLabel() }}</span>
                            @if ($ext->note)<div class="small text-muted">{{ $ext->note }}</div>@endif
                        @elseif (! $rental->isOverdue())
                            <form method="POST" action="{{ route('member.extend', $rental) }}" data-confirm="7 хоногоор сунгах хүсэлт илгээх үү? (Зөвхөн 1 удаа)">@csrf
                                <button class="btn btn-sm btn-outline-primary">Сунгах хүсэлт</button>
                            </form>
                        @else
                            <span class="text-muted small">Боломжгүй</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-muted text-center">Түрээсэлж буй ном алга.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="row g-4">
    {{-- Захиалгын түүх --}}
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white"><strong><i class="bi bi-clock-history"></i> Захиалгын түүх</strong></div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Дугаар</th><th>Ном</th><th>Огноо</th><th>Төлөв</th><th>Торгууль</th></tr></thead>
                    <tbody>
                    @forelse ($history as $r)
                        <tr>
                            <td>{{ $r->code }}</td>
                            <td>{{ $r->copy->book->title }}</td>
                            <td>{{ $r->created_at->format('Y-m-d') }}</td>
                            <td>
                                @if ($r->rental?->returned_at) Буцаасан {{ $r->rental->returned_at->format('m-d') }}
                                @elseif ($r->rental) Түрээсэлж буй
                                @else {{ $r->statusLabel() }} @endif
                            </td>
                            <td>{{ $r->rental?->fine_amount ? number_format($r->rental->fine_amount) . '₮' : '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-muted text-center">Түүх хоосон.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-body py-2">{{ $history->links() }}</div>
        </div>
    </div>
    {{-- Дансны гүйлгээ --}}
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white"><strong><i class="bi bi-wallet2"></i> Сүүлийн гүйлгээ</strong></div>
            <ul class="list-group list-group-flush">
                @forelse ($transactions as $t)
                    <li class="list-group-item d-flex justify-content-between small">
                        <span>{{ $t->typeLabel() }}<br><span class="text-muted">{{ $t->description }} · {{ $t->created_at->format('Y-m-d H:i') }}</span></span>
                        <strong class="{{ $t->amount < 0 ? 'text-danger' : 'text-success' }}">{{ $t->amount > 0 ? '+' : '' }}{{ number_format($t->amount) }}₮</strong>
                    </li>
                @empty
                    <li class="list-group-item text-muted small">Гүйлгээ алга.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection
