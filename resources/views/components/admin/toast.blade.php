{{-- Flash toast in the admin shell: 360px card, 16px status icon, auto-dismiss after 5s with a thin progress bar.
     @see docs/decisions/2026-12-07-saas-design-tokens.md --}}
@props(['tone' => 'success', 'icon' => 'check-circle'])

@php
    $tones = [
        'success' => ['icon' => 'bg-success/15 text-success', 'bar' => 'bg-success'],
        'info' => ['icon' => 'bg-info/15 text-info', 'bar' => 'bg-info'],
        'danger' => ['icon' => 'bg-danger/15 text-danger', 'bar' => 'bg-danger'],
    ];
    $t = $tones[$tone] ?? $tones['success'];
@endphp

<div {{ $attributes->class('toast-notification bg-surface-raised border border-line rounded-xl shadow-xl overflow-hidden') }}
     x-data="{ show: true }"
     x-show="show"
     x-init="setTimeout(() => show = false, 5000)"
     x-transition:leave="transition ease-in duration-150"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0">
    <div class="flex items-start gap-3 p-3">
        <span class="size-7 rounded-lg flex items-center justify-center flex-shrink-0 {{ $t['icon'] }}">
            <x-dynamic-component :component="'heroicon-o-' . $icon" class="size-4" />
        </span>
        <div class="flex-1 min-w-0 text-sm text-fg pt-1">
            {{ $slot }}
        </div>
        <button type="button" @click="show = false" aria-label="Dismiss" class="p-1 rounded text-fg-subtle hover:text-fg hover:bg-accent/10">
            <x-heroicon-o-x-mark class="size-4" />
        </button>
    </div>
    <div class="h-0.5 {{ $t['bar'] }} opacity-60 toast-progress"></div>
</div>
