{{-- Sidebar link in the admin shell: 32px row, 16px Heroicon, tinted background and accent bar when active.
     @see docs/decisions/2026-12-07-saas-design-tokens.md --}}
@props(['href', 'icon', 'active' => false])

<a href="{{ $href }}"
   @if($active) aria-current="page" @endif
   {{ $attributes->class([
       'flex items-center gap-2.5 h-8 px-2.5 rounded-lg text-sm font-medium transition-colors',
       'bg-accent/15 text-fg shadow-[inset_2px_0_0_rgb(var(--accent))]' => $active,
       'text-fg-muted hover:bg-accent/10 hover:text-fg' => ! $active,
   ]) }}>
    <x-dynamic-component :component="'heroicon-o-' . $icon" class="size-4 {{ $active ? 'text-accent' : 'text-fg-subtle' }}" />
    <span class="truncate">{{ $slot }}</span>
</a>
