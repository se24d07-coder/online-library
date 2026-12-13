@if (! $result)
    <div class="alert alert-warning">«{{ $q }}» — тохирох захиалга эсвэл гишүүн олдсонгүй.</div>
@else
    @php $m = $result['member']; @endphp
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <strong>{{ $m->profile?->last_name }} {{ $m->name }}</strong>
                <span class="text-muted small">· {{ $m->profile?->phone }} · РД {{ $m->profile?->register_no }} · {{ $m->email }}</span>
                @unless ($m->hasVerifiedEmail())<span class="badge bg-warning text-dark">Баталгаажаагүй</span>@endunless
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="fw-bold {{ $result['balance'] < 0 ? 'text-danger' : 'text-success' }}">Үлдэгдэл: {{ number_format($result['balance']) }}₮</span>
                <form method="POST" action="{{ route('staff.deposit', $m) }}" class="d-flex gap-1">@csrf
                    <input type="number" name="amount" min="500" max="1000000" step="500" required class="form-control form-control-sm" style="width:110px" placeholder="Дүн">
                    <button class="btn btn-sm btn-outline-success">Цэнэглэх</button>
                </form>
            </div>
        </div>
        <div class="card-body">
            <h6>Авах ном (захиалга)</h6>
            <table class="table table-sm align-middle">
                @forelse ($result['pending'] as $r)
                    <tr class="{{ strtoupper($q) === $r->code ? 'table-primary' : '' }}">
                        <td><span class="badge bg-primary">{{ $r->code }}</span></td>
                        <td>{{ $r->copy->book->title }} <span class="text-muted small">({{ $r->copy->barcode }})</span></td>
                        <td class="small">хүртэл {{ $r->expires_at->format('m-d H:i') }}</td>
                        <td class="text-end">
                            <form method="POST" action="{{ route('staff.issue', $r) }}" data-confirm="«{{ $r->copy->book->title }}» номыг олгож, 3,500₮ хасах уу?">@csrf
                                <button class="btn btn-sm btn-success"><i class="bi bi-box-arrow-right"></i> Олгох</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td class="text-muted small">Хүлээгдэж буй захиалга алга.</td></tr>
                @endforelse
            </table>

            <h6 class="mt-3">Түрээсэлж буй ном (буцаах)</h6>
            <table class="table table-sm align-middle mb-0">
                @forelse ($result['active'] as $rental)
                    <tr class="{{ $rental->isOverdue() ? 'table-danger' : '' }}">
                        <td>{{ $rental->reservation->copy->book->title }} <span class="text-muted small">({{ $rental->reservation->copy->barcode }})</span></td>
                        <td class="small">хугацаа {{ $rental->due_at->format('Y-m-d H:i') }}
                            @if ($rental->isOverdue())<br><span class="text-danger">{{ $rental->lateDays() }} өдөр хоцорсон → {{ number_format($rental->estimatedFine()) }}₮</span>@endif
                            @if ($rental->extensionRequest)<br><span class="text-muted">Сунгалт: {{ $rental->extensionRequest->statusLabel() }}</span>@endif
                        </td>
                        <td class="text-end">
                            <form method="POST" action="{{ route('staff.receive', $rental) }}" data-confirm="Ном буцаан авах уу?">@csrf
                                <button class="btn btn-sm btn-warning"><i class="bi bi-box-arrow-in-left"></i> Буцаан авах</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td class="text-muted small">Түрээсэлж буй ном алга.</td></tr>
                @endforelse
            </table>
        </div>
    </div>
@endif
