@push('styles')
<style>
  #profile-section {
    background: linear-gradient(180deg, #f9f7f5 0%, #f2f0ee 100%);
    min-height: 100vh;
  }

  #profile-section .card {
    border-radius: 16px;
    background: #fff;
  }

  #profile-section .form-label {
    color: #4b3b2a;
  }

  #profile-section .btn-dark {
    background-color: #4b3b2a;
    border: none;
  }

  #profile-section .btn-dark:hover {
    background-color: #3a2d1f;
  }

  #profile-section .btn-outline-danger {
    border-width: 1.5px;
  }
</style>
@endpush

<x-user-layout :title='$title' >
<section id="profile-section" class="py-5 bg-light">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-md-6">

        <div class="card border-0 shadow-sm">
          <div class="card-body p-4">

            <!-- Judul -->
            <h4 class="fw-bold text-center mb-4">Profil Pengguna</h4>

            <!-- Ringkasan error validasi -->
            @if ($errors->any())
              <div class="alert alert-danger small py-2">
                <ul class="mb-0 ps-3">
                  @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                  @endforeach
                </ul>
              </div>
            @endif

            <!-- Informasi Pengguna -->
            <form action="{{ route('user.profile.update') }}" method="POST" id="profileForm" novalidate>
              @csrf
              @method('PUT')

              <!-- Nama -->
              <div class="mb-3">
                <label for="name" class="form-label fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                <input
                  type="text"
                  id="name"
                  name="name"
                  value="{{ old('name', session('user_name') ?? session('user')['name'] ?? '') }}"
                  class="form-control rounded-3 @error('name') is-invalid @enderror"
                  maxlength="255"
                  required
                >
                @error('name')
                  <div class="invalid-feedback">{{ $message }}</div>
                @enderror
              </div>

              <!-- Email -->
              <div class="mb-3">
                <label for="email" class="form-label fw-semibold">Email <span class="text-danger">*</span></label>
                <input
                  type="email"
                  id="email"
                  name="email"
                  value="{{ old('email', session('user_email') ?? session('user')['email'] ?? '') }}"
                  class="form-control rounded-3 @error('email') is-invalid @enderror"
                  maxlength="255"
                  required
                >
                @error('email')
                  <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                <small class="text-muted">Email dipakai untuk login dan tidak boleh sama dengan akun lain.</small>
              </div>

              <!-- Phone -->
              <div class="mb-3">
                <label for="phone" class="form-label fw-semibold">Nomor Telepon</label>
                <input
                  type="text"
                  id="phone"
                  name="phone"
                  inputmode="numeric"
                  value="{{ old('phone', session('user')['phone'] ?? '') }}"
                  class="form-control rounded-3 @error('phone') is-invalid @enderror"
                  placeholder="08xxxxxxxxxx"
                  maxlength="20"
                >
                @error('phone')
                  <div class="invalid-feedback">{{ $message }}</div>
                @enderror
              </div>

              <!-- Address -->
              <div class="mb-3">
                <label for="address" class="form-label fw-semibold">Alamat</label>
                <textarea
                  id="address"
                  name="address"
                  class="form-control rounded-3 @error('address') is-invalid @enderror"
                  rows="3"
                  maxlength="500"
                  placeholder="Alamat lengkap Anda"
                >{{ old('address', session('user')['address'] ?? '') }}</textarea>
                @error('address')
                  <div class="invalid-feedback">{{ $message }}</div>
                @enderror
              </div>

              <hr>

              <!-- Ganti Password -->
              <h6 class="fw-bold mt-4 mb-3">Ganti Password</h6>
              <small class="text-muted d-block mb-3">Kosongkan jika tidak ingin mengubah password. Password baru minimal 8 karakter.</small>

              <div class="mb-3">
                <label for="current_password" class="form-label fw-semibold">Password Saat Ini</label>
                <input
                  type="password"
                  id="current_password"
                  name="current_password"
                  autocomplete="current-password"
                  class="form-control rounded-3 @error('current_password') is-invalid @enderror"
                  placeholder="Masukkan password saat ini"
                >
                @error('current_password')
                  <div class="invalid-feedback">{{ $message }}</div>
                @enderror
              </div>

              <div class="mb-3">
                <label for="password" class="form-label fw-semibold">Password Baru</label>
                <input
                  type="password"
                  id="password"
                  name="password"
                  autocomplete="new-password"
                  class="form-control rounded-3 @error('password') is-invalid @enderror"
                  placeholder="Minimal 8 karakter"
                >
                @error('password')
                  <div class="invalid-feedback">{{ $message }}</div>
                @enderror
              </div>

              <div class="mb-3">
                <label for="password_confirmation" class="form-label fw-semibold">Konfirmasi Password Baru</label>
                <input
                  type="password"
                  id="password_confirmation"
                  name="password_confirmation"
                  autocomplete="new-password"
                  class="form-control rounded-3"
                  placeholder="Ulangi password baru"
                >
              </div>

              <!-- Tombol Simpan -->
              <div class="d-grid mt-4">
                <button type="submit" class="btn btn-dark rounded-pill py-2">Simpan Perubahan</button>
              </div>
            </form>

            <hr class="my-4">

            <!-- Tombol Logout -->
            <form action="{{ route('logout') }}" method="POST">
              @csrf
              <button type="submit" class="btn btn-outline-danger w-100 rounded-pill py-2">
                <i class="bi bi-box-arrow-right me-1"></i> Keluar
              </button>
            </form>

          </div>
        </div>
      </div>
    </div>
  </div>
</section>

@push('scripts')
<script>
    @if(session('success'))
        Swal.fire({
            icon: 'success',
            title: 'Berhasil!',
            text: @json(session('success')),
            confirmButtonText: 'OK'
        });
    @endif

    @if(session('error'))
        Swal.fire({
            icon: 'error',
            title: 'Gagal!',
            text: @json(session('error')),
            confirmButtonText: 'OK'
        });
    @endif

    // ================= VALIDASI SAAT SUBMIT (sama gaya dengan halaman register) =================
    document.getElementById('profileForm').addEventListener('submit', function (e) {
        const errors = [];

        const name = document.getElementById('name').value.trim();
        if (!name) errors.push('Nama harus diisi.');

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

        // Validasi password hanya jika kolom password baru diisi
        const currentPassword = document.getElementById('current_password').value;
        const newPassword = document.getElementById('password').value;
        const confirmPassword = document.getElementById('password_confirmation').value;

        if (newPassword || confirmPassword) {
            if (!currentPassword) {
                errors.push('Password saat ini harus diisi untuk mengganti password.');
            }
            if (!newPassword) {
                errors.push('Password baru harus diisi.');
            } else if (newPassword.length < 8) {
                errors.push('Password baru minimal 8 karakter.');
            } else if (currentPassword && newPassword === currentPassword) {
                errors.push('Password baru tidak boleh sama dengan password saat ini.');
            }
            if (!confirmPassword) {
                errors.push('Konfirmasi password harus diisi.');
            } else if (newPassword !== confirmPassword) {
                errors.push('Konfirmasi password tidak cocok dengan password baru.');
            }
        }

        if (errors.length > 0) {
            e.preventDefault();
            Swal.fire({
                icon: 'error',
                title: 'Data belum sesuai',
                html: errors.map(err => `• ${err}`).join('<br>'),
                confirmButtonText: 'OK'
            });
        }
    });
</script>
@endpush
</x-user-layout>