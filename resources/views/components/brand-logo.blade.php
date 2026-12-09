@props([
    'variant' => 'solid', // solid (hijau-emas transparan untuk latar terang) | light (krem-emas transparan untuk latar gelap)
    'size' => 'md',       // sm | md | lg | xl
])

@php
    $sizeClasses = match ($size) {
        'sm' => 'h-9',
        'lg' => 'h-14',
        'xl' => 'h-16',
        default => 'h-11 sm:h-12',
    };

    $src = $variant === 'light'
        ? ($site['logo_light_url'] ?? asset('images/brand/logo-villa-dieng-light.webp'))
        : ($site['logo_dark_url'] ?? asset('images/brand/logo-villa-dieng-dark.webp'));
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center justify-center shrink-0']) }}>
    <img
        src="{{ $src }}"
        alt="Logo {{ $site['name'] ?? 'Villa Dieng Pilihan' }}"
        width="128"
        height="100"
        class="{{ $sizeClasses }} w-auto object-contain select-none"
    >
</span>
