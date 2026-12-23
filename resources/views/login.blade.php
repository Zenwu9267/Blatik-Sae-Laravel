<!DOCTYPE html>
<html lang="id" translate="no">

<head>
  <meta name="google" content="notranslate">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta http-equiv="X-UA-Compatible" content="ie=edge">
  <title>Login - Blatik Sae Jogja</title>
  @vite(['resources/sass/app.scss', 'resources/js/app.js'])

  <style>
    body {
      background:
        linear-gradient(rgba(0, 0, 0, 0.7), rgba(0, 0, 0, 0.7)),
        url('/images/bluebatikbg.jpg') center/cover no-repeat;
      height: 100vh;
      font-family: 'Poppins', sans-serif;
      color: #fff;
    }

    .login-card {
      background: rgba(255, 255, 255, 0.9);
      backdrop-filter: blur(6px);
      border: none;
      border-radius: 16px;
      color: #2b2b2b;
      transition: all 0.3s ease;
    }

    .login-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
    }

    .login-card h3 {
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

    .register-link a {
      color: #4b3b2a;
      font-weight: 600;
      text-decoration: none;
    }

    .register-link a:hover {
      text-decoration: underline;
    }

    /* Tambahkan ke style di head */
    .password-wrapper {
      position: relative;
    }

    .password-wrapper .toggle-eye {
      position: absolute;
      top: 50%;
      right: 12px;
      transform: translateY(-50%);
      color: #999;
      font-size: 1.1rem;
      cursor: pointer;
      transition: color 0.2s ease;
    }

    .password-wrapper .toggle-eye:hover {
      color: #4b3b2a;
    }
  </style>

  <!-- Tambah font agar lebih modern -->
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
</head>

<body class="d-flex flex-column justify-content-center align-items-center vh-100">

  <!-- Logo -->
  <a href="{{ route('user.home') }}" class="mb-4">
    <img src="{{ asset('images/logo-blatik-sae.png') }}" alt="Blatik Sae Logo" class="img-fluid" style="width: 180px;">
  </a>

  <!-- Card Login -->
  <div class="card login-card col-md-4 col-10 px-4 pt-4 pb-3 shadow-lg">
    <h3 class="mb-4 text-center">
      <i class="bi bi-box-arrow-in-right me-2"></i> Login ke Akun Anda
    </h3>

    @if (session('success'))
    <div class="alert alert-success small py-2">{{ session('success') }}</div>
    @endif

    @if (session('error'))
    <div class="alert alert-warning small py-2">{{ session('error') }}</div>
    @endif

    <form method="POST" action="{{ route('login.submit') }}"
      autocomplete="off">
      @csrf

      <!-- Email -->
      <div class="mb-3 text-start">
        <label for="email" class="form-label fw-semibold">Email</label>
        <input
          name="email"
          type="email"
          class="form-control @error('email') is-invalid @enderror"
          id="email"
          placeholder="Masukkan email anda"
          autocomplete="off">
        @error('email')
        <div class="text-danger mt-1">
          {{ $message }}
        </div>
        @enderror
      </div>

      <!-- Password -->
      <div class="mb-4 text-start position-relative">
        <label for="password" class="form-label fw-semibold">Password</label>
        <input
          name="password"
          type="password"
          class="form-control pe-5 @error('password') is-invalid @enderror"
          id="password"
          placeholder="Masukkan password anda">
        <i class="bi bi-eye-slash position-absolute end-0 translate-middle-y me-3 text-muted" id="togglePassword" style="cursor: pointer; top:73%;"></i>
        @error('password')
        <div class="invalid-feedback d-block">
          {{ $message }}
        </div>
        @enderror
      </div>

      <!-- Tombol Login -->
      <div class="d-grid">
        <button type="submit" class="btn btn-primary py-2 fs-6">Login</button>
      </div>
    </form>

    <!-- Link Register -->
    <div class="register-link text-center mt-4">
      <p class="mb-0">Belum memiliki akun? <a href="/register">Daftar di sini</a></p>
    </div>
  </div>

  <script>
    // 👁️ Toggle Show/Hide Password
    const togglePassword = document.querySelector("#togglePassword");
    const passwordField = document.querySelector("#password");

    togglePassword.addEventListener("click", function() {
      const type = passwordField.getAttribute("type") === "password" ? "text" : "password";
      passwordField.setAttribute("type", type);
      this.classList.toggle("bi-eye");
      this.classList.toggle("bi-eye-slash");
    });
  </script>

</body>

</html>