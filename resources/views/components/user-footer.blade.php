@push('styles')
<style>
    footer {
      background: linear-gradient(180deg, #2f2c2a, #1c1b1a);
    }
</style>
@endpush

<footer class="bg-dark text-white py-5 mt-auto">
  <div class="container">
    <div class="row gy-4 justify-content-between">

      <!-- Kolom 1: Brand dan Deskripsi -->
      <div class="col-md-6 text-center text-md-start">
        <img src="{{ asset('images/logo-blatik-sae.png') }}" alt="Blatik Sae" height="80" class="mb-3">
        <p class="small text-light-emphasis mb-0">
          Blatik Sae adalah usaha batik asal Yogyakarta yang menghadirkan batik tulis dan cap berkualitas tinggi dengan desain modern.  
          Kami berkomitmen menjaga keindahan budaya Indonesia melalui karya yang bermakna.
        </p>
      </div>

      <!-- Kolom 2: Kontak -->
      <div class="col-md-5 text-center text-md-end">
        <h6 class="fw-bold mb-3">Hubungi Kami</h6>
        <p class="small mb-1">
          <i class="bi bi-geo-alt-fill me-1"></i>
          Jl. Batik Indah No. 88, Yogyakarta
        </p>
        <p class="small mb-1">
          <i class="bi bi-telephone-fill me-1"></i>
          +62 812-3456-7890
        </p>
        <p class="small mb-1">
          <i class="bi bi-envelope-fill me-1"></i>
          info@blatiksae.com
        </p>

        <div class="d-flex justify-content-center justify-content-md-end gap-3 mt-3">
          <a href="https://wa.me/6281234567890" target="_blank" class="text-white fs-5"><i class="bi bi-whatsapp"></i></a>
          <a href="https://instagram.com/blatiksae" target="_blank" class="text-white fs-5"><i class="bi bi-instagram"></i></a>
          <a href="https://facebook.com/blatiksae" target="_blank" class="text-white fs-5"><i class="bi bi-facebook"></i></a>
        </div>
      </div>

    </div>

    <hr class="border-secondary my-4">

    <!-- Footer bawah -->
    <div class="text-center small text-light-emphasis">
      © 2025 Blatik Sae Jogja — All Rights Reserved
    </div>
  </div>
</footer>
