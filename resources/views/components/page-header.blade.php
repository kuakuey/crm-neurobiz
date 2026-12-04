@props([
    'title',
    'subtitle' => null,
    'subtitleClass' => '',
    // URL para mostrar un enlace «← Volver» sobre el título.
    'back' => null,
    'backLabel' => '← Volver',
])
{{--
    Cabecera de página unificada: título + subtítulo a la izquierda y
    acciones (slot `actions`) a la derecha. En móvil las acciones pasan debajo.
--}}
<div {{ $attributes->class(['page-header']) }}>
    <div class="min-w-0">
        @if ($back)
            <a href="{{ $back }}" wire:navigate class="text-sm text-teal-700 hover:underline">{{ $backLabel }}</a>
        @endif
        <h1 class="page-title">{{ $title }}</h1>
        @if ($subtitle)
            <p class="page-subtitle {{ $subtitleClass }}">{{ $subtitle }}</p>
        @endif
        {{ $slot }}
    </div>
    @isset($actions)
        <div class="page-actions">
            {{ $actions }}
        </div>
    @endisset
</div>
