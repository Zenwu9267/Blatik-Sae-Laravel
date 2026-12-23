@push('imports')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('categoryEditForm');

    form.addEventListener('submit', (e) => {
        const errors = [];

        const name = form.querySelector('[name="name"]').value.trim();
        if (!name) errors.push('Nama kategori harus diisi.');

        const desc = form.querySelector('[name="desc"]').value.trim();
        if (!desc) errors.push('Deskripsi kategori harus diisi.');

        // Gambar bersifat opsional saat edit, tidak divalidasi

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
        <i class="bi bi-pencil-square"></i> Edit Kategori Produk
    </h3>

    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-4">

            <form id="categoryEditForm" action="{{ route('admin.product.category.update', $category['id']) }}"
                  method="POST" enctype="multipart/form-data">
                @csrf

                {{-- Nama Kategori --}}
                <div class="mb-4">
                    <label class="form-label fw-semibold fs-5">Nama Kategori</label>
                    <input type="text" name="name" class="form-control form-control-lg"
                           value="{{ $category['name'] }}" required>
                </div>

                {{-- Deskripsi --}}
                <div class="mb-4">
                    <label class="form-label fw-semibold fs-5">Deskripsi</label>
                    <textarea name="desc" class="form-control form-control-lg" rows="4">{{ $category['description'] }}</textarea>
                </div>

                {{-- Gambar Saat Ini --}}
                <div class="mb-3">
                    <label class="form-label fw-semibold fs-5">Gambar Saat Ini</label>
                    <div class="border rounded p-3 bg-light text-center">
                        @if ($category['image_url'])
                            <img src="{{ env('UPLOAD_URL') . $category['image_url'] }}"
                                 class="img-fluid rounded"
                                 style="max-height: 180px; object-fit: contain;">
                        @else
                            <p class="text-muted">Tidak ada gambar</p>
                        @endif
                    </div>
                </div>

                {{-- Upload Gambar Baru --}}
                <div class="mb-4">
                    <label class="form-label fw-semibold fs-5">Upload Gambar Baru (Opsional)</label>
                    <input type="file" name="image" class="form-control form-control-lg"
                           accept="image/*">
                    <small class="text-muted">Biarkan kosong jika tidak ingin mengganti gambar.</small>
                </div>

                {{-- Tombol Update --}}
                <button class="btn btn-primary btn-lg w-100 mt-3">
                    <i class="bi bi-check-circle"></i> Update Kategori
                </button>

            </form>
        </div>
    </div>

</div>
</x-admin-layout>