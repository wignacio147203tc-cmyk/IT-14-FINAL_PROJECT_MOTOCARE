@props(['route', 'match' => null, 'icon' => ''])
<a href="{{ route($route) }}" @class(['nav-link', 'active' => request()->routeIs($match ?? $route)])>
    <span class="w-5 text-center">{{ $icon }}</span><span>{{ $slot }}</span>
</a>
