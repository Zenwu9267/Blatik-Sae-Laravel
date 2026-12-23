@push('styles')
<style>
  section.bg-light {
    background: linear-gradient(180deg, #faf9f7 0%, #f3f0ec 100%);
  }
  h1.display-4 {
    font-family: 'Playfair Display', serif;
    letter-spacing: 1px;
  }
  p.lead {
    font-family: 'Nunito', sans-serif;
    font-size: 1.2rem;
  }
  #product-types {
    background: #faf9f7;
  }
  #product-types h3 {
    font-family: 'Playfair Display', serif;
    color: #2b2b2b;
  }
  #product-types .card {
    transition: transform 0.2s ease, box-shadow 0.2s ease;
    border-radius: 12px;
  }
  #product-types .card:hover {
    transform: translateY(-5px);
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
  }
  #product-types .card-body h6 {
    color: #4b3b2a;
  }
    #featured-products h3 {
    font-family: 'Playfair Display', serif;
    color: #2b2b2b;
  }
  #featured-products .card {
    border-radius: 12px;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
  }
  #featured-products .card:hover {
    transform: translateY(-5px);
    box-shadow: 0 6px 20px rgba(0, 0, 0, 0.1);
  }
  #featured-products .card-body h6 {
    color: #4b3b2a;
  }
</style>
@endpush
<x-user-layout :title='$title' >
    <div>
        <x-user-carousel></x-user-carousel>
        <section class="py-5 text-center bg-light">
            <div class="container">
                <h1 class="display-4 fw-bold text-dark mb-3">Blatik Sae Jogja</h1>
                <p class="lead text-muted mx-auto" style="max-width: 700px;">
                Batik Asli Yogyakarta — Perpaduan Tradisi dan Gaya Modern.
                </p>
            </div>
        </section>

        <!-- Jenis Produk Section -->
        <section id="product-types" class="py-5">
            <div class="container">
                <h3 class="fw-bold text-center mb-5">Jenis Produk Kami</h3>

                <div class="row justify-content-center g-4">

                @foreach ($categories as $c)
                    <!-- Produk -->
                    <div class="col-6 col-md-4 col-lg-2">
                        <div class="card border-0 shadow-sm h-100 text-center">
                        <img src="{{ env('UPLOAD_URL') . $c['image_url'] }}" class="card-img-top" alt="Batik Pria" style="height:160px; object-fit:cover;">
                        <div class="card-body">
                            <h6 class="fw-semibold mb-0">{{ $c['name'] }}</h6>
                        </div>
                        </div>
                    </div>
                @endforeach

                </div>
            </div>
        </section>

        <!-- Produk Unggulan Section -->
        <section id="featured-products" class="py-5 bg-light">
            <div class="container">
                <h3 class="fw-bold text-center mb-5">Produk Unggulan</h3>

                <div class="row g-4 justify-content-center">
                {{-- Dummy produk (4-8 item sementara) --}}
                @foreach ($featured as $p)
                <div class="col-6 col-md-3 col-lg-3">
                    <a href="{{ route('user.product.detail', $p['id']) }}" class="text-decoration-none text-dark">
                    <div class="card h-100 border-0 shadow-sm">
                    <img src="{{ env('UPLOAD_URL') . $p['image_url'] }}" class="card-img-top" alt="Produk {{ $p['name'] }}" style="height:220px; object-fit:cover; border-top-left-radius:10px; border-top-right-radius:10px;">
                    <div class="card-body d-flex flex-column justify-content-between">
                        <div>
                        <h6 class="fw-semibold mb-1">{{ $p['name'] }}</h6>
                        <p class="text-muted small mb-2">Rp {{ number_format($p['price'], 0, ',', '.') }}</p>
                        </div>
                        <div class="d-flex justify-content-between small text-secondary mt-auto">
                        @php $avail = (int) ($p['available'] ?? $p['stock']); @endphp
                        @if($avail > 0)
                            <span>Stok: {{ $avail }}</span>
                        @elseif(($p['stock'] ?? 0) > 0)
                            <span class="text-warning">Sedang ditahan pembeli lain</span>
                        @else
                            <span>Stok: 0</span>
                        @endif
                        {{-- <span>Terjual: {{ $p['terjual'] }}</span> --}}
                        </div>
                    </div>
                    </div>
                    </a>
                </div>
                @endforeach
                </div>

                <!-- Tombol lihat semua -->
                <div class="text-center mt-5">
                <a href="{{ route('user.product') }}" class="btn btn-outline-dark btn-sm px-4">Lihat Semua Produk</a>
                </div>
            </div>
        </section>


    </div>
</x-user-layout>