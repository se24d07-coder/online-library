<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="{{ route('home') }}"><i class="bi bi-book-half"></i> Номын сан</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="nav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('home', 'books.*') ? 'active' : '' }}" href="{{ route('home') }}">Ном хайх</a></li>
                @auth
                    @if (auth()->user()->isMember())
                        <li class="nav-item"><a class="nav-link {{ request()->routeIs('member.*') ? 'active' : '' }}" href="{{ route('member.dashboard') }}">Миний самбар</a></li>
                    @endif
                    @if (auth()->user()->isStaff())
                        <li class="nav-item"><a class="nav-link {{ request()->routeIs('staff.desk') ? 'active' : '' }}" href="{{ route('staff.desk') }}">Ажилтны ширээ</a></li>
                        <li class="nav-item"><a class="nav-link {{ request()->routeIs('staff.extensions') ? 'active' : '' }}" href="{{ route('staff.extensions') }}">Сунгалтын хүсэлт</a></li>
                    @endif
                    @if (auth()->user()->isManager())
                        <li class="nav-item"><a class="nav-link {{ request()->routeIs('manager.*') ? 'active' : '' }}" href="{{ route('manager.books.index') }}">Ном удирдах</a></li>
                    @endif
                @endauth
            </ul>
            <ul class="navbar-nav align-items-lg-center">
                @auth
                    <li class="nav-item dropdown me-2">
                        <a class="nav-link position-relative" href="#" id="notifBell" data-bs-toggle="dropdown" data-bs-auto-close="outside"
                           data-poll="{{ route('notifications.poll') }}" data-list="{{ route('notifications.index') }}" data-readall="{{ route('notifications.readAll') }}">
                            <i class="bi bi-bell fs-5"></i>
                            <span id="notifBadge" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger d-none">0</span>
                        </a>
                        <div class="dropdown-menu dropdown-menu-end p-0" id="notifMenu">
                            <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
                                <strong>Мэдэгдэл</strong>
                                <button class="btn btn-link btn-sm p-0" id="notifReadAll">Бүгдийг уншсан</button>
                            </div>
                            <div id="notifList"><div class="p-3 text-muted small">Ачаалж байна…</div></div>
                        </div>
                    </li>
                    <li class="nav-item"><span class="navbar-text me-3"><i class="bi bi-person-circle"></i> {{ auth()->user()->name }}
                        <span class="badge bg-secondary">{{ ['member' => 'Гишүүн', 'staff' => 'Ажилтан', 'manager' => 'Менежер'][auth()->user()->role] }}</span></span></li>
                    <li class="nav-item">
                        <form method="POST" action="{{ route('logout') }}">@csrf
                            <button class="btn btn-outline-light btn-sm">Гарах</button>
                        </form>
                    </li>
                @else
                    <li class="nav-item"><a class="nav-link" href="{{ route('login') }}">Нэвтрэх</a></li>
                    <li class="nav-item"><a class="btn btn-warning btn-sm ms-lg-2" href="{{ route('register') }}">Гишүүн болох</a></li>
                    <li class="nav-item"><a class="nav-link small text-secondary" href="{{ route('staff.login') }}">Ажилтан</a></li>
                @endauth
            </ul>
        </div>
    </div>
</nav>
