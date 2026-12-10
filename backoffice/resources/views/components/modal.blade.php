@props([
    'name',
    'show' => false,
])

{{-- Fenêtre de confirmation (Alpine.js) : s'ouvre avec $dispatch('open-modal', name),
     se ferme avec Échap, un clic sur le fond ou $dispatch('close').
     Tab et Maj+Tab restent dans la fenêtre (accessibilité clavier). --}}
<div
    x-data="{
        show: @js($show),
        focusables() {
            let selector = 'a, button, input:not([type=\'hidden\']), textarea, select, details, [tabindex]:not([tabindex=\'-1\'])'
            return [...$el.querySelectorAll(selector)].filter(el => ! el.hasAttribute('disabled'))
        },
        firstFocusable() { return this.focusables()[0] },
        lastFocusable() { return this.focusables().slice(-1)[0] },
        nextFocusable() { return this.focusables()[this.nextFocusableIndex()] || this.firstFocusable() },
        prevFocusable() { return this.focusables()[this.prevFocusableIndex()] || this.lastFocusable() },
        nextFocusableIndex() { return (this.focusables().indexOf(document.activeElement) + 1) % (this.focusables().length + 1) },
        prevFocusableIndex() { return Math.max(0, this.focusables().indexOf(document.activeElement)) -1 },
    }"
    x-init="$watch('show', value => {
        document.body.classList.toggle('has-modal', value);
        {{ $attributes->has('focusable') ? 'if (value) setTimeout(() => firstFocusable().focus(), 100)' : '' }}
    })"
    x-on:open-modal.window="$event.detail == '{{ $name }}' ? show = true : null"
    x-on:close-modal.window="$event.detail == '{{ $name }}' ? show = false : null"
    x-on:close.stop="show = false"
    x-on:keydown.escape.window="show = false"
    x-on:keydown.tab.prevent="$event.shiftKey || nextFocusable().focus()"
    x-on:keydown.shift.tab.prevent="prevFocusable().focus()"
    x-show="show"
    x-transition.opacity
    class="modal"
    role="dialog"
    aria-modal="true"
    style="display: {{ $show ? 'flex' : 'none' }};"
>
    <div class="modal__backdrop" x-on:click="show = false"></div>

    <div class="modal__panel">
        {{ $slot }}
    </div>
</div>
