<nav class="navbar navbar-dark bg-dark px-3">
    <button class="btn btn-outline-light d-lg-none" type="button" data-bs-toggle="offcanvas"
        data-bs-target="#sidebarOffcanvas">
        <i class="bi bi-list"></i>
    </button>

    <a class="navbar-brand ms-2" href="#">Blatik Sae Admin</a>

    
    <!-- MENU NAVBAR VERSI DESKTOP -->
    <ul class="navbar-nav d-none d-lg-flex flex-row gap-3 ms-4">

        <li class="nav-item">
            <a href="{{ route('admin.dashboard') }}" class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active text-warning' : 'text-white' }}"><i class="bi bi-house"></i> Dashboard</a>
        </li>
        <li class="nav-item">
            <a href="{{ route('admin.product') }}" class="nav-link {{ request()->routeIs('admin.product*') ? 'active text-warning' : 'text-white' }}"><i class="bi bi-box"></i> Produk</a>
        </li>
        <li class="nav-item">
            <a href="{{ route('admin.user') }}" class="nav-link {{ request()->routeIs('admin.user*') ? 'active text-warning' : 'text-white' }}"><i class="bi bi-people-fill"></i> Pelanggan</a>
        </li>
        <li class="nav-item">
            <a href="{{ route('admin.order') }}" class="nav-link {{ request()->routeIs('admin.order*') ? 'active text-warning' : 'text-white' }}"><i class="bi bi-stack"></i> Pesanan</a>
        </li>

    </ul>

   <div class="d-none d-lg-flex ms-auto">
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-dark btn-outline-light">
                <i class="bi bi-box-arrow-right"></i>
                Logout
            </button>
        </form>
    </div>

</nav>
