{{-- Heroicon (outline) sized like a font glyph: 1em square, inline, inherits text color.
     Classes on the tag (text-4xl, mr-2, text-success, size-4) still apply.
     @see docs/decisions/2026-12-07-heroicons-sweep.md --}}
@props(['name'])
<x-dynamic-component :component="'heroicon-o-' . $name" aria-hidden="true" {{ $attributes->class('hi') }} />
