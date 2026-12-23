@push('imports')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@endpush

{{-- Script Preview --}}
@push('scripts')
<script>
document.querySelector('input[name="image"]').addEventListener('change', function(e) {
    const previewContainer = document.getElementById('previewContainer');
    const previewImage = document.getElementById('previewImage');

    if (this.files && this.files[0]) {
        previewContainer.classList.remove('d-none');
        previewImage.src = URL.createObjectURL(this.files[0]);
    } else {
        previewContainer.classList.add('d-none');
    }
});

document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('categoryAddForm');

    form.addEventListener('submit', (e) => {
        const errors = [];

        const name = form.querySelector('[name="name"]').value.trim();
        if (!name) errors.push('Nama kategori harus diisi.');

        const desc = form.querySelector('[name="desc"]').value.trim();
        if (!desc) errors.push('Deskripsi kategori harus diisi.');

        // Gambar bersifat opsional, tidak divalidasi

        if (errors.length > 0) {
            e.preventDefault();
            Swal.fire({
                icon: 'error',
                title: 'Data belum lengkap',
                html: errors.map(err => `• ${err}`).join('<br>'),
                confirmButtonText: 'OK'
            });
        }
    });
});
</script>
@endpush
<x-admin-layout>
    <div class="container py-4">

        <h3 class="fw-bold mb-4">
            <i class="bi bi-plus-circle"></i> Tambah Kategori Produk
        </h3>

        <div class="card shadow-sm border-0 rounded-3">
            <div class="card-body p-4">

                @if(session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
                @endif

                <form id="categoryAddForm" action="{{ route('admin.product.category.store') }}"
                    method="POST" enctype="multipart/form-data">
                    @csrf

                    {{-- Nama Kategori --}}
                    <div class="mb-4">
                        <label class="form-label fw-semibold fs-5">Nama Kategori</label>
                        <input type="text" name="name"
                            class="form-control form-control-lg" required
                            placeholder="Misal: Batik Pria, Outer Batik, Dress, dll">
                    </div>

                    {{-- Deskripsi --}}
                    <div class="mb-4">
                        <label class="form-label fw-semibold fs-5">Deskripsi</label>
                        <textarea name="desc" class="form-control form-control-lg"
                                rows="4" placeholder="Jelaskan kategori ini..."></textarea>
                    </div>

                    {{-- Upload Gambar --}}
                    <div class="mb-4">
                        <label class="form-label fw-semibold fs-5">Upload Gambar (Opsional)</label>
                        <input type="file" name="image" class="form-control form-control-lg"
                            accept="image/*">
                        <small class="text-muted">Kosongkan jika tidak ingin menambahkan gambar.</small>
                    </div>

                    {{-- Preview Image --}}
                    <div id="previewContainer" class="text-center d-none mb-4">
                        <p class="fw-semibold">Preview Gambar:</p>
                        <img id="previewImage" class="img-fluid rounded shadow-sm"
                            style="max-height: 180px; object-fit:contain;">
                    </div>

                    {{-- Tombol Simpan --}}
                    <button class="btn btn-primary btn-lg w-100 mt-3">
                        <i class="bi bi-check-circle"></i> Simpan Kategori
                    </button>

                </form>
            </div>
        </div>

    </div>
</x-admin-layout>