<!DOCTYPE html>
<html lang="id" translate="no">

<head>
  <meta name="google" content="notranslate">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta http-equiv="X-UA-Compatible" content="ie=edge">
  <title>Register - Blatik Sae Jogja</title>
  @vite(['resources/sass/app.scss', 'resources/css/app.css', 'resources/js/app.js'])

  <!-- Google Font & Icons -->
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

  <style>
    body {
      background:
        linear-gradient(rgba(0, 0, 0, 0.7), rgba(0, 0, 0, 0.7)),
        url('/images/bluebatikbg.jpg') center/cover no-repeat;
      min-height: 100vh;
      font-family: 'Poppins', sans-serif;
      color: #fff;
    }

    .register-card {
      background: rgba(255, 255, 255, 0.9);
      backdrop-filter: blur(8px);
      border: none;
      border-radius: 16px;
      color: #2b2b2b;
      transition: all 0.3s ease;
    }

    .register-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
    }

    .register-card h3 {
      font-weight: 600;
      color: #4b3b2a;
    }

    .form-control {
      border-radius: 10px;
      border: 1px solid #ccc;
      transition: all 0.2s ease;
    }

    .form-control:focus {
      border-color: #4b3b2a;
      box-shadow: 0 0 0 0.2rem rgba(75, 59, 42, 0.25);
    }

    .btn-primary {
      background-color: #4b3b2a;
      border-color: #4b3b2a;
      border-radius: 30px;
      transition: all 0.2s ease;
    }

    .btn-primary:hover {
      background-color: #3a2d1f;
      border-color: #3a2d1f;
    }

    .login-link a {
      color: #4b3b2a;
      font-weight: 600;
      text-decoration: none;
    }

    .login-link a:hover {
      text-decoration: underline;
    }

    textarea {
      resize: none;
    }

    label.form-label {
      font-weight: 500;
      color: #4b3b2a;
    }
  </style>
</head>

<body class="d-flex flex-column justify-content-center align-items-center py-5">

  <!-- Logo -->
  <a href="{{ route('user.home') }}" class="mb-3">
    <img src="{{ asset('images/logo-blatik-sae.png') }}" alt="Blatik Sae Logo" class="img-fluid" style="width: 180px;">
  </a>

  <!-- Register Card -->
  <div class="card register-card col-md-5 col-11 px-4 pt-4 pb-3 shadow-lg mb-5">
    <h3 class="mb-4 text-center">
      <i class="bi bi-person-plus me-2"></i> Register Akun Baru
    </h3>

    @if (session('success'))
      <div class="alert alert-success small py-2">{{ session('success') }}</div>
    @endif
    @if (session('error'))
      <div class="alert alert-warning small py-2">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
      <div class="alert alert-danger small py-2">
        <ul class="mb-0 ps-3">
          @foreach ($errors->all() as $err)
            <li>{{ $err }}</li>
          @endforeach
        </ul>
      </div>
    @endif

    <form method="POST" action="{{ route('register.submit') }}" id="registerForm">
      @csrf

      <div class="mb-3 text-start">
        <label for="name" class="form-label">Nama</label>
        <input name="name" type="text" class="form-control" id="name" value="{{ old('name') }}" placeholder="Masukkan nama anda" required>
      </div>

      <div class="mb-3 text-start">
        <label for="email" class="form-label">Email</label>
        <input name="email" type="email" class="form-control" id="email" value="{{ old('email') }}" placeholder="Masukkan email anda" required>
      </div>

      <div class="mb-3 text-start position-relative">
        <label for="password" class="form-label">Password</label>
        <input name="password" type="password" class="form-control pe-5" id="password"
               placeholder="Masukkan password anda" minlength="8" required>
        <i class="bi bi-eye-slash position-absolute end-0 translate-middle-y me-3 text-muted" id="togglePassword" style="cursor: pointer; top:73%;"></i>
      </div>

      <div class="mb-3 text-start position-relative">
        <label for="password_confirmation" class="form-label">Konfirmasi Password</label>
        <input name="password_confirmation" type="password" class="form-control pe-5" id="password_confirmation"
               placeholder="Masukkan kembali password anda" minlength="8" required>
        <i class="bi bi-eye-slash position-absolute end-0 translate-middle-y me-3 text-muted" id="toggleConfirm" style="cursor: pointer; top:73%;"></i>
      </div>

      <div class="mb-3 text-start">
        <label for="phone" class="form-label">Nomor Telepon</label>
        <input name="phone" type="tel" class="form-control" id="phone" value="{{ old('phone') }}" placeholder="Masukkan nomor telepon anda" required>
      </div>

      <div class="mb-4 text-start">
        <label for="address" class="form-label">Alamat</label>
        <textarea name="address" class="form-control" id="address" rows="2" placeholder="Masukkan alamat anda">{{ old('address') }}</textarea>
      </div>

      <div class="d-grid">
        <button type="submit" class="btn btn-primary py-2 fs-6">Register</button>
      </div>
    </form>

    <div class="login-link text-center mt-4">
      <p class="mb-0">Sudah punya akun? <a href="/login">Login di sini</a></p>
    </div>
  </div>

  <!-- Toggle Password Script -->
  <script>
    const togglePassword = document.querySelector("#togglePassword");
    const passwordField = document.querySelector("#password");
    const toggleConfirm = document.querySelector("#toggleConfirm");
    const confirmField = document.querySelector("#password_confirmation");

    togglePassword.addEventListener("click", function () {
      const type = passwordField.getAttribute("type") === "password" ? "text" : "password";
      passwordField.setAttribute("type", type);
      this.classList.toggle("bi-eye");
      this.classList.toggle("bi-eye-slash");
    });

    toggleConfirm.addEventListener("click", function () {
      const type = confirmField.getAttribute("type") === "password" ? "text" : "password";
      confirmField.setAttribute("type", type);
      this.classList.toggle("bi-eye");
      this.classList.toggle("bi-eye-slash");
    });

    // ================= VALIDASI SAAT SUBMIT =================
    const registerForm = document.getElementById('registerForm');

    registerForm.addEventListener('submit', (e) => {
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

        const password = passwordField.value;
        if (!password) {
            errors.push('Password harus diisi.');
        } else if (password.length < 8) {
            errors.push('Password minimal 8 karakter.');
        }

        const passwordConfirmation = confirmField.value;
        if (!passwordConfirmation) {
            errors.push('Konfirmasi password harus diisi.');
        } else if (password !== passwordConfirmation) {
            errors.push('Konfirmasi password tidak cocok dengan password.');
        }

        const phone = document.getElementById('phone').value.trim();
        if (!phone) {
            errors.push('Nomor telepon harus diisi.');
        } else if (!/^[0-9]+$/.test(phone)) {
            errors.push('Nomor telepon hanya boleh berisi angka.');
        }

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
  </script>
</body>
</html>