@props(['routeName', 'href'])

@if (request()->routeIs($routeName))
    <a href="{{ $href }}" class="nav-link text-warning fs-5">{{ $slot }}</a>
@else
    <a href="{{ $href }}" class="nav-link text-white fs-5">{{ $slot }}</a>
@endif