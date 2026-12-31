@props([
    'eyebrow',
    'title',
    'description',
    'backUrl',
    'backLabel',
    'action',
    'method' => 'POST',
    'sectionTitle' => 'Información general',
    'sectionDescription' => 'Completa los datos solicitados.',
    'icon' => 'solar:document-add-outline',
    'submitLabel' => 'Guardar',
    'wide' => false,
])

<div class="dashboard-main-body">
    @include('mensajes.MsjExitoso')
    @include('mensajes.MsjError')
    @include('mensajes.MsjAlerta')
    @include('mensajes.MsjValidacion')

    <header class="rocco-page-heading">
        <div>
            <span class="rocco-page-heading__eyebrow">{{ $eyebrow }}</span>
            <h1>{{ $title }}</h1>
            <p>{{ $description }}</p>
        </div>
        <a href="{{ $backUrl }}" class="btn rocco-btn-secondary">
            <iconify-icon icon="solar:arrow-left-outline" aria-hidden="true"></iconify-icon>
            {{ $backLabel }}
        </a>
    </header>

    <form method="POST" action="{{ $action }}" {{ $attributes->class(['rocco-simple-form', 'rocco-compact-form' => !$wide]) }}>
        @csrf
        @if(strtoupper($method) !== 'POST')
            @method($method)
        @endif

        <div class="rocco-simple-form__body">
            <div class="rocco-simple-form__heading">
                <span class="rocco-simple-form__step"><iconify-icon icon="{{ $icon }}" aria-hidden="true"></iconify-icon></span>
                <div>
                    <h2>{{ $sectionTitle }}</h2>
                    <p>{{ $sectionDescription }}</p>
                </div>
            </div>
            {{ $slot }}
        </div>

        <footer class="rocco-simple-form__footer">
            <a href="{{ $backUrl }}" class="btn rocco-btn-secondary">Cancelar</a>
            <button type="submit" class="btn btn-primary">
                <iconify-icon icon="solar:diskette-outline" aria-hidden="true"></iconify-icon>
                {{ $submitLabel }}
            </button>
        </footer>
    </form>
</div>
