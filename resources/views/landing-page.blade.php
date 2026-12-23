<!DOCTYPE html>
<html lang="id" translate="no">

<head>
  <meta name="google" content="notranslate">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta http-equiv="X-UA-Compatible" content="ie=edge">
  <title>Blatik Sae Jogja</title>
  @vite(['resources/sass/app.scss', 'resources/js/app.js'])

  <!-- Font & Icon -->
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600&family=Poppins:wght@400;500&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

  <style>
    /* 🌸 Background pakai gaya lama (radial gradient) */
    body {
      background: radial-gradient(rgba(0, 0, 0, 0.8) 30%, rgba(0, 0, 0, 0.6)) 70%,
        url('/images/bluebatikbg.jpg') center/cover no-repeat;
      height: 100vh;
      margin: 0;
      overflow: hidden;
      font-family: 'Poppins', sans-serif;
      color: #fff;
    }

    /* ✨ Container utama */
    .hero-container {
      height: 100vh;
      display: flex;
      flex-direction: column;
      justify-content: center;
      align-items: center;
      text-align: center;
      animation: fadeIn 1.2s ease-in-out;
    }

    /* 🌾 Animasi lembut */
    @keyframes fadeIn {
      from {
        opacity: 0;
        transform: translateY(10px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    /* 🪶 Logo */
    .hero-logo {
      width: 280px;
      filter: drop-shadow(0 4px 10px rgba(0, 0, 0, 0.6));
      animation: fadeIn 1.5s ease-in-out;
    }

    /* 🧵 Text styling */
    .hero-title {
      font-family: 'Playfair Display', serif;
      font-size: 2.2rem;
      letter-spacing: 0.5px;
      margin-top: 0.5rem;
      color: #f9f7f5;
      text-shadow: 0 2px 5px rgba(0, 0, 0, 0.6);
    }

    .hero-subtitle {
      font-family: 'Playfair Display', serif;
      font-size: 2.2rem;
      color: #f0e6dc;
      margin-bottom: 1.8rem;
      text-shadow: 0 2px 5px rgba(0, 0, 0, 0.6);
    }

    /* 🌟 Tombol baru dengan nuansa batik klasik */
    .btn-hero {
      width: 140px;
      padding: 0.6rem 0;
      border-radius: 40px;
      border: none;
      color: #fff;
      font-size: 1.1rem;
      font-weight: 500;
      letter-spacing: 0.3px;
      background: linear-gradient(135deg, #7a5632, #c19a6b);
      box-shadow: 0 3px 10px rgba(193, 154, 107, 0.3);
      transition: all 0.3s ease-in-out;
    }

    .btn-hero:hover {
      background: linear-gradient(135deg, #c19a6b, #7a5632);
      color: #fff;
      box-shadow: 0 5px 18px rgba(193, 154, 107, 0.45);
      transform: translateY(-2px);
    }

    /* 🧭 Responsif */
    @media (max-width: 576px) {
      .hero-title,
      .hero-subtitle {
        font-size: 1.6rem;
      }

      .hero-logo {
        width: 200px;
      }

      .btn-hero {
        width: 120px;
        font-size: 1rem;
      }
    }
  </style>
</head>

<body>
  <div class="hero-container">
    <img src="{{ asset('images/logo-blatik-sae.png') }}" alt="blatik sae logo" class="hero-logo mb-3">

    <h2 class="hero-title">Warisan Nusantara,</h2>
    <h2 class="hero-subtitle">Gaya Sepanjang Masa</h2>

    <div class="d-flex flex-wrap justify-content-center gap-3">
      <a class="btn btn-hero" href="/login"><i class="bi bi-box-arrow-in-right me-1"></i> Login</a>
      <a class="btn btn-hero" href="/register"><i class="bi bi-person-plus me-1"></i> Register</a>
    </div>
  </div>
</body>

</html>