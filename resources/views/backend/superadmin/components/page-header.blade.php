@php
    $pageTitle = $title ?? '';
    $pageSubtitle = $subtitle ?? '';
    $pageIcon = $icon ?? null;
    $pageActionUrl = $actionUrl ?? null;
    $pageActionLabel = $actionLabel ?? null;
    $pageActionIcon = $actionIcon ?? 'fa-plus';
    $pageActionClass = $actionClass ?? 'btn-jigate-primary';
@endphp

<div class="page-head d-flex flex-wrap justify-content-between align-items-center mb-4 pt-1" data-reveal style="--d: 0ms;">
    <div>
        <h2 class="sa-page-title mb-1">
            {{ $pageTitle }}
        </h2>
        @if ($pageSubtitle)
            <p class="sa-page-subtitle mb-0">{{ $pageSubtitle }}</p>
        @endif
    </div>

    @if ($pageActionUrl && $pageActionLabel)
        <div class="mt-3 mt-md-0">
            <a href="{{ $pageActionUrl }}" wire:navigate class="btn {{ $pageActionClass }}">
                <i class="fa {{ $pageActionIcon }} me-1" style="font-size: 0.82rem;"></i> {{ $pageActionLabel }}
            </a>
        </div>
    @endif
</div>
