{{-- Miniature dans les listes ; zone grise quand il n'y a pas d'image (comme dans l'app) --}}
@props(['path' => null])

@if ($path)
    <img class="thumb" src="{{ asset('storage/'.$path) }}" alt="">
@else
    <span class="thumb thumb--empty" aria-hidden="true"></span>
@endif
