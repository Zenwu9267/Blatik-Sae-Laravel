@push('styles')
<style>
  #blatikCarousel img {
    filter: brightness(90%);
  }

  #blatikCarousel .carousel-caption {
    backdrop-filter: blur(6px);
  }

  #blatikCarousel h2, 
  #blatikCarousel p {
    text-shadow: 0 1px 3px rgba(0,0,0,0.6);
  }
</style>
@endpush

<div id="blatikCarousel" class="carousel slide" data-bs-ride="carousel">
  <!-- Indicator (titik navigasi di bawah gambar) -->
  <div class="carousel-indicators">
    <button type="button" data-bs-target="#blatikCarousel" data-bs-slide-to="0" class="active" aria-current="true" aria-label="Slide 1"></button>
    <button type="button" data-bs-target="#blatikCarousel" data-bs-slide-to="1" aria-label="Slide 2"></button>
    <button type="button" data-bs-target="#blatikCarousel" data-bs-slide-to="2" aria-label="Slide 3"></button>
  </div>

  <!-- Carousel Items -->
  <div class="carousel-inner">

    <!-- Slide 1 -->
    <div class="carousel-item active">
      <img src="{{ asset('images/banner5.jpg') }}" class="d-block w-100" alt="Batik Blatik Sae 1" style="object-fit: cover; height: 70vh;">
      <div class="carousel-caption d-none d-md-block bg-dark bg-opacity-50 rounded p-3">
        <h2 class="fw-bold">Batik Asli Yogyakarta</h2>
        <p>Perpaduan tradisi dan gaya modern untuk setiap momen berharga Anda.</p>
      </div>
    </div>

    <!-- Slide 2 -->
    <div class="carousel-item">
      <img src="{{ asset('images/banner2.jpg') }}" class="d-block w-100" alt="Batik Blatik Sae 2" style="object-fit: cover; height: 70vh;">
      <div class="carousel-caption d-none d-md-block bg-dark bg-opacity-50 rounded p-3">
        <h2 class="fw-bold">Koleksi Batik Tulis Eksklusif</h2>
        <p>Setiap motif memiliki cerita — temukan yang menggambarkan dirimu.</p>
      </div>
    </div>

    <!-- Slide 3 -->
    <div class="carousel-item">
      <img src="{{ asset('images/banner3.jpg') }}" class="d-block w-100" alt="Batik Blatik Sae 3" style="object-fit: cover; height: 70vh;">
      <div class="carousel-caption d-none d-md-block bg-dark bg-opacity-50 rounded p-3">
        <h2 class="fw-bold">Pesona Warna dan Motif Nusantara</h2>
        <p>Blatik Sae — elegan, berkarakter, dan mencintai budaya Indonesia.</p>
      </div>
    </div>

  </div>

  <!-- Control Button -->
  <button class="carousel-control-prev" type="button" data-bs-target="#blatikCarousel" data-bs-slide="prev">
    <span class="carousel-control-prev-icon" aria-hidden="true"></span>
    <span class="visually-hidden">Sebelumnya</span>
  </button>
  <button class="carousel-control-next" type="button" data-bs-target="#blatikCarousel" data-bs-slide="next">
    <span class="carousel-control-next-icon" aria-hidden="true"></span>
    <span class="visually-hidden">Selanjutnya</span>
  </button>
</div>
