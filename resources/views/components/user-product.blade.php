@push('styles')
<style>
  #search-section {
    position: sticky;
    top: 70px;
    z-index: 1020;
    backdrop-filter: blur(8px);
  }

  #search-section input {
    box-shadow: 0 2px 6px rgba(0,0,0,0.05);
    border: 1px solid #ddd;
    transition: all 0.2s ease;
  }

  #search-section input:focus {
    border-color: #4b3b2a;
    box-shadow: 0 0 0 0.2rem rgba(75,59,42,0.25);
  }

  #search-section button {
    background-color: #4b3b2a;
    border-color: #4b3b2a;
  }

  #search-section button:hover {
    background-color: #3c2f21;
    border-color: #3c2f21;
  }

  /* 🌾 Pagination Theme - Blatik Sae Style (Kotak) */
  .pagination {
    --bs-pagination-color: #4b3b2a;
    --bs-pagination-bg: #ffffff;
    --bs-pagination-border-color: #d8d5d0;
    --bs-pagination-hover-color: #fff;
    --bs-pagination-hover-bg: #6b5337;
    --bs-pagination-hover-border-color: #6b5337;
    --bs-pagination-active-color: #fff;
    --bs-pagination-active-bg: #4b3b2a;
    --bs-pagination-active-border-color: #4b3b2a;
    --bs-pagination-disabled-color: #aaa;
    --bs-pagination-disabled-bg: #f2f2f2;
    --bs-pagination-disabled-border-color: #e0e0e0;
  }

  .pagination .page-link {
    border-radius: 6px; /* bentuk kotak halus */
    margin: 0 4px;
    padding: 8px 14px;
    font-weight: 500;
    border: 1px solid var(--bs-pagination-border-color);
    transition: all 0.25s ease;
  }

  .pagination .page-item.active .page-link {
    color: var(--bs-pagination-active-color);
    background-color: var(--bs-pagination-active-bg);
    border-color: var(--bs-pagination-active-border-color);
    box-shadow: 0 2px 6px rgba(75, 59, 42, 0.25);
  }

  .pagination .page-link:hover {
    color: var(--bs-pagination-hover-color);
    background-color: var(--bs-pagination-hover-bg);
    border-color: var(--bs-pagination-hover-border-color);
    box-shadow: 0 2px 5px rgba(75, 59, 42, 0.25);
    transform: translateY(-1px);
  }

  .pagination .page-item.disabled .page-link {
    color: var(--bs-pagination-disabled-color);
    background-color: var(--bs-pagination-disabled-bg);
    border-color: var(--bs-pagination-disabled-border-color);
    pointer-events: none;
    opacity: 0.8;
  }

  /* efek lembut pada container */
  .pagination {
    justify-content: center;
  }
</style>
@endpush
<x-user-layout :title="$title">
    <section id="search-section" class="bg-light py-3 border-bottom">
        <div class="container">
            {{-- gunakan route produk --}}
            <form action="{{ route('user.product') }}" method="GET" class="d-flex justify-content-center align-items-center gap-2">
                <input 
                    type="text" 
                    name="search" 
                    class="form-control rounded-pill" 
                    placeholder="Cari batik, kain, atau sarimbit..." 
                    value="{{ $search ?? '' }}" 
                    style="max-width: 600px;"
                >
                <button type="submit" class="btn btn-dark rounded-pill px-4">
                    <i class="bi bi-search"></i> Cari
                </button>
            </form>
        </div>
    </section>

    <section class="py-5">
        <div class="container">
            @if(isset($error) && $error)
                <div class="alert alert-danger text-center">{{ $error }}</div>
            @endif

            <div class="row g-4">
                @forelse ($products as $product)
                    <div class="col-6 col-md-3">
                        <a href="{{ route('user.product.detail', $product['id']) }}" class="text-decoration-none text-dark">
                        <div class="card h-100 border-0 shadow-sm">
                            <img src="{{ env('UPLOAD_URL') . $product['image_url'] }}" 
                                class="card-img-top" 
                                style="height:220px; object-fit:cover;">
                            <div class="card-body d-flex flex-column justify-content-between">
                                <div>
                                    <h6 class="fw-semibold mb-1">{{ $product['name'] ?? 'Produk Tanpa Nama' }}</h6>
                                    <p class="text-muted small mb-2">
                                        Rp {{ number_format($product['price'] ?? 0, 0, ',', '.') }}
                                    </p>
                                </div>
                                <div class="d-flex justify-content-between small text-secondary mt-auto">
                                    @php $avail = (int) ($product['available'] ?? ($product['stock'] ?? 0)); @endphp
                                    @if($avail > 0)
                                        <span>Stok: {{ $avail }}</span>
                                    @elseif(($product['stock'] ?? 0) > 0)
                                        <span class="text-warning">Sedang ditahan pembeli lain</span>
                                    @else
                                        <span>Stok: 0</span>
                                    @endif
                                    <!-- <span>Terjual: {{ $product['sold'] ?? 0 }}</span> -->
                                </div>
                            </div>
                        </div>
                        </a>
                    </div>
                @empty
                    <div class="text-center text-muted mt-5">
                        <p>Produk tidak ditemukan.</p>
                    </div>
                @endforelse
            </div>

            {{-- Pagination --}}
            @if(isset($pagination) && $pagination['total_pages'] > 1)
                <div class="d-flex justify-content-center mt-5">
                    <nav>
                        <ul class="pagination">
                            {{-- Tombol Sebelumnya --}}
                            <li class="page-item {{ $pagination['current_page'] == 1 ? 'disabled' : '' }}">
                                <a class="page-link" href="?page={{ $pagination['current_page'] - 1 }}&search={{ $search }}">&laquo;</a>
                            </li>

                            {{-- Nomor halaman --}}
                            @for ($i = 1; $i <= $pagination['total_pages']; $i++)
                                <li class="page-item {{ $pagination['current_page'] == $i ? 'active' : '' }}">
                                    <a class="page-link" href="?page={{ $i }}&search={{ $search }}">{{ $i }}</a>
                                </li>
                            @endfor

                            {{-- Tombol Berikutnya --}}
                            <li class="page-item {{ $pagination['current_page'] == $pagination['total_pages'] ? 'disabled' : '' }}">
                                <a class="page-link" href="?page={{ $pagination['current_page'] + 1 }}&search={{ $search }}">&raquo;</a>
                            </li>
                        </ul>
                    </nav>
                </div>
            @endif
        </div>
    </section>
</x-user-layout>