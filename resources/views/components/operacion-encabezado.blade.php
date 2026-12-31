@props(['area', 'titulo', 'descripcion'])

<header class="rocco-operation-header">
    <div>
        <span class="rocco-page-heading__eyebrow">{{ $area }}</span>
        <h1>{{ $titulo }}</h1>
        <p>{{ $descripcion }}</p>
    </div>
    @if ($slot->isNotEmpty())
        <div class="rocco-operation-header__actions">{{ $slot }}</div>
    @endif
</header>
