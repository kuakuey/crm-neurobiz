@php
    $faviconSvg = public_path('favicon.svg');
    $faviconIco = public_path('favicon.ico');
    $faviconPng = public_path('favicon.png');
    $markSvg = public_path('brand/mark.svg');
    $vSvg = is_file($faviconSvg) ? filemtime($faviconSvg) : time();
    $vIco = is_file($faviconIco) ? filemtime($faviconIco) : time();
    $vPng = is_file($faviconPng) ? filemtime($faviconPng) : time();
    $vMark = is_file($markSvg) ? filemtime($markSvg) : time();
@endphp
{{-- Icono de pestaña: reemplaza public/favicon.svg, public/favicon.ico y public/favicon.png --}}
<link rel="icon" href="{{ asset('favicon.svg') }}?v={{ $vSvg }}" type="image/svg+xml">
<link rel="icon" href="{{ asset('favicon.png') }}?v={{ $vPng }}" type="image/png" sizes="32x32">
<link rel="icon" href="{{ asset('favicon.ico') }}?v={{ $vIco }}" sizes="any">
<link rel="apple-touch-icon" href="{{ asset('brand/mark.svg') }}?v={{ $vMark }}">
