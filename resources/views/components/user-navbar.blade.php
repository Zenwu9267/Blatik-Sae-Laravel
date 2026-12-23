@push('styles')
<style>
  .offcanvas {
    transition: transform 0.3s ease-in-out;
    backdrop-filter: blur(6px);
  }
  .navbar-brand {
    font-weight: bold;
    letter-spacing: 0.5px;
  }
</style>
@endpush

<div>
<nav class="navbar navbar-dark bg-dark fixed-top">
  <div class="container-fluid">
    <!-- Logo -->
    <a class="navbar-brand" href="{{ route('user.home') }}">
        <img src="{{ asset('images/logo-blatik-sae.png') }}" class="pl-3" alt="logo-blatik-sae" style="height: 50px;padding-left: 20px;">
    </a>
    <button class="navbar-toggler d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu" aria-controls="sidebarMenu">
    <span class="navbar-toggler-icon"></span>
    </button>

    <!-- Menu horizontal (muncul hanya di layar besar) -->
    <div class="d-none d-lg-flex gap-5 px-5">
        <x-user-navlink :routeName="'user.home'" :href="route('user.home')" >Beranda</x-user-navlink>
        <x-user-navlink :routeName="'user.product'" :href="route('user.product')" >Produk</x-user-navlink>
        @if (session('access_token') !== null)
        <x-user-navlink :routeName="'user.cart'" :href="route('user.cart')" >Keranjang Belanja</x-user-navlink>
        <x-user-navlink :routeName="'user.profile'" :href="route('user.profile')" >Profil</x-user-navlink>
        @else
        <x-user-navlink :routeName="'landing.page'" :href="route('landing.page')" ><i class="bi bi-box-arrow-in-right"></i>&nbsp;Login</x-user-navlink>
        @endif
    </div>
  </div>
</nav>

<!-- Sidebar Offcanvas -->
<div class="offcanvas offcanvas-end text-bg-dark" tabindex="-1" id="sidebarMenu" aria-labelledby="sidebarMenuLabel">
  <div class="offcanvas-header">
    {{-- <h5 class="offcanvas-title" id="sidebarMenuLabel">Menu</h5> --}}
        <a class="navbar-brand" href="{{ route('user.home') }}">
            <img src="{{ asset('images/logo-blatik-sae.png') }}" class="pl-3" alt="logo-blatik-sae" style="height: 80px;">
        </a>
    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
  </div>
  <div class="offcanvas-body">
    <ul class="navbar-nav">
      {{-- <li class="nav-item"><a class="nav-link text-white" href="#">Home</a></li> --}}
      <li class="nav-item mb-3"><x-user-navlink :routeName="'user.home'" :href="route('user.home')" >Beranda</x-user-navlink></li>
      <li class="nav-item mb-3"><x-user-navlink :routeName="'user.product'" :href="route('user.product')" >Produk</x-user-navlink></li>
      @if (session('access_token') !== null)
      <li class="nav-item mb-3"><x-user-navlink :routeName="'user.cart'" :href="route('user.cart')" >Keranjang Belanja</x-user-navlink></li>
      <li class="nav-item mb-3"><x-user-navlink :routeName="'user.profile'" :href="route('user.profile')" >Profil</x-user-navlink></li>
      @else
      <x-user-navlink :routeName="'landing.page'" :href="route('landing.page')" ><i class="bi bi-box-arrow-in-right"></i>&nbsp;Login</x-user-navlink>
      @endif
    </ul>
  </div>
</div>
</div>