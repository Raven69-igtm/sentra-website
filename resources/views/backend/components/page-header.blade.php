@php
    // Default string (bukan null) agar variabel selalu terdefinisi saat
    // dipakai di kondisi @if — sekaligus lolos analisis statis Blade.
    $pageTitle = $title ?? '';
    $pageSubtitle = $subtitle ?? '';
    $pageIcon = $icon ?? 'fa-circle';
    $pageActions = $actions ?? [];
    $pageActionUrl = $actionUrl ?? '';
    $pageActionLabel = $actionLabel ?? '';
    $pageActionIcon = $actionIcon ?? 'fa-plus';
    $pageActionClass = $actionClass ?? 'btn-instansi-primary';
@endphp

{{-- Header halaman instansi (Civic Command editorial header) --}}
<div class="page-head d-flex flex-wrap justify-content-between align-items-end">
    <div class="page-head-main d-flex align-items-start">
        <div class="page-head-icon" aria-hidden="true">
            <i class="fa {{ $pageIcon }}"></i>
        </div>
        <div class="min-w-0">
            <h2 class="page-head-title">{{ $pageTitle }}</h2>
            @if ($pageSubtitle)
                <p class="page-head-subtitle">{{ $pageSubtitle }}</p>
            @endif
        </div>
    </div>

    @if (($pageActionUrl && $pageActionLabel) || !empty($pageActions) || !empty($slot))
        <div class="page-head-actions d-flex flex-wrap align-items-center">
            @if ($pageActionUrl && $pageActionLabel)
                <a href="{{ $pageActionUrl }}" wire:navigate class="btn {{ $pageActionClass }} btn-pill">
                    <i class="fa {{ $pageActionIcon }} me-2"></i> {{ $pageActionLabel }}
                </a>
            @endif

            @foreach ($pageActions as $action)
                <a href="{{ $action['url'] ?? '#' }}" @if (!empty($action['url'])) wire:navigate @endif
                    class="btn {{ $action['class'] ?? 'btn-instansi-soft' }} btn-pill">
                    @if (!empty($action['icon']))
                        <i class="fa {{ $action['icon'] }} me-2"></i>
                    @endif
                    {{ $action['label'] ?? '' }}
                </a>
            @endforeach

            @if (!empty($slot))
                {{ $slot }}
            @endif
        </div>
    @endif
</div>
