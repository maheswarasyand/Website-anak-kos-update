@props(['title', 'subtitle' => null, 'breadcrumb' => null, 'icon' => null])
<header class="sk-page-header">
    <div class="sk-page-header-copy">
        @if ($breadcrumb)<p class="sk-page-kicker">{{ $breadcrumb }}</p>@endif
        <h2>{{ $title }}</h2>
        @if ($subtitle)<p class="sk-page-description">{{ $subtitle }}</p>@endif
    </div>
    @if (!$slot->isEmpty())<div class="sk-page-actions">{{ $slot }}</div>@endif
</header>
