@push('imports')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@endpush

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const form = document.getElementById('userEditForm');

        form.addEventListener('submit', (e) => {
            const errors = [];

            const name = document.getElementById('name').value.trim();
            if (!name) errors.push('Nama lengkap harus diisi.');

            const email = document.getElementById('email').value.trim();
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!email) {
                errors.push('Email harus diisi.');
            } else if (!emailRegex.test(email)) {
                errors.push('Format email tidak valid.');
            }

            const phone = document.getElementById('phone').value.trim();
            if (phone && !/^[0-9]+$/.test(phone)) {
                errors.push('Nomor telepon hanya boleh berisi angka.');
            }

            if (errors.length > 0) {
                e.preventDefault();
                Swal.fire({
                    icon: 'error',
                    title: 'Periksa kembali data Anda',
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
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="bi bi-pencil-square"></i> Edit User</h5>
                </div>
                <div class="card-body">
                    @if(session('error'))
                        <div class="alert alert-danger">{{ session('error') }}</div>
                    @endif

                    @if($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form id="userEditForm" action="{{ route('admin.user.update', $user['id']) }}" method="POST">
                        @csrf
                        @method('POST')

                        <div class="mb-3">
                            <label for="name" class="form-label fw-semibold">Nama Lengkap</label>
                            <input type="text" id="name" name="name" value="{{ $user['name'] }}" 
                                   class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label fw-semibold">Email</label>
                            <input type="email" id="email" name="email" value="{{ $user['email'] }}" 
                                   class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label for="phone" class="form-label fw-semibold">Nomor Telepon</label>
                            <input type="text" id="phone" name="phone" value="{{ $user['phone'] ?? '' }}" 
                                   class="form-control">
                        </div>

                        <div class="mb-3">
                            <label for="address" class="form-label fw-semibold">Alamat</label>
                            <textarea id="address" name="address" class="form-control" rows="3">{{ $user['address'] ?? '' }}</textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Role</label>
                            <input type="text" value="{{ ucfirst($user['role']) }}" class="form-control" readonly>
                            <small class="text-muted">Role tidak dapat diubah</small>
                        </div>

                        <div class="d-flex gap-2 justify-content-end">
                            <a href="{{ route('admin.user') }}" class="btn btn-secondary">
                                <i class="bi bi-arrow-left"></i> Kembali
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-save"></i> Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
</x-admin-layout>