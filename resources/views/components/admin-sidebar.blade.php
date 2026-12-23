<div class="offcanvas offcanvas-start bg-dark text-white" tabindex="-1" id="sidebarOffcanvas">
    <div class="offcanvas-header border-bottom">
        <h5 class="offcanvas-title">Admin Blatik Sae</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
    </div>

     <div class="offcanvas-body d-flex flex-column">

        <a href="{{ route('admin.dashboard') }}" class="nav-link mb-2 fs-5 {{ request()->routeIs('admin.dashboard') ? 'active text-warning' : '' }}"><i class="bi bi-house"></i> Beranda</a>
        <a href="{{ route('admin.product') }}" class="nav-link mb-2 fs-5 {{ request()->routeIs('admin.product*') ? 'active text-warning' : '' }}"><i class="bi bi-box"></i> Produk</a>
        <a href="{{ route('admin.user') }}" class="nav-link mb-2 fs-5 {{ request()->routeIs('admin.user*') ? 'active text-warning' : '' }}"><i class="bi bi-people-fill"></i> Pelanggan</a>
        <a href="{{ route('admin.order') }}" class="nav-link mb-2 fs-5 {{ request()->routeIs('admin.order*') ? 'active text-warning' : '' }}"><i class="bi bi-stack"></i> Pesanan</a>
        <a href="{{ route('admin.report') }}" class="nav-link mb-2 fs-5 {{ request()->routeIs('admin.report*') ? 'active text-warning' : '' }}"><i class="bi bi-printer"></i> Laporan Penjualan</a>

        <hr>

        <!-- Tombol Logout -->
        <form action="{{ route('logout') }}" method="POST" class="mt-auto">
            @csrf
            <button type="submit" class="btn btn-dark w-100">
                <i class="bi bi-box-arrow-right"></i>
                Logout
            </button>
        </form>

    </div>
</div>