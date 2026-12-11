@extends('layouts.app')

@section('title', 'Tablero de vehículos')

@section('content')
<div class="space-y-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Tablero de vehículos</h1>
        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">Qué vehículos están operando y cuáles están en el taller. Se actualiza solo cada 30 segundos.</p>
    </div>

    @livewire('tablero.fleet-board')
</div>

<style>
    .fleet-board { display: flex; flex-direction: column; gap: 1rem; }
    .fleet-legend { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem 1.25rem; font-size: .875rem; color: #374151; }
    .fleet-legend-item { display: inline-flex; align-items: center; gap: .4rem; }
    .fleet-legend-hint { color: #6b7280; margin-left: auto; }
    .fleet-dot { width: .85rem; height: .85rem; border-radius: 9999px; display: inline-block; }
    .fleet-dot--verde { background: #16a34a; }
    .fleet-dot--amarillo { background: #eab308; }
    .fleet-dot--rojo { background: #dc2626; }

    .fleet-workshop, .fleet-operating { border-radius: .75rem; padding: .9rem; }
    .fleet-workshop { border: 3px dashed #6366f1; background: #eef2ff; transition: background-color .15s, border-color .15s; }
    .fleet-operating { border: 1px solid #e5e7eb; background: #fff; }
    .fleet-zone-head { display: flex; align-items: baseline; justify-content: space-between; margin-bottom: .6rem; }
    .fleet-zone-head h2 { font-size: 1.25rem; font-weight: 700; color: #111827; }
    .fleet-zone-head span { font-size: .875rem; color: #6b7280; }
    .fleet-columns { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: .6rem; }
    .fleet-column { background: rgba(255,255,255,.7); border-radius: .6rem; padding: .5rem; min-height: 7rem; }
    .fleet-column h3, .fleet-group-title { font-size: .8rem; font-weight: 700; text-transform: uppercase; letter-spacing: .03em; color: #4b5563; margin-bottom: .4rem; }
    .fleet-column h3 span, .fleet-group-title span { font-weight: 500; color: #9ca3af; }
    .fleet-column-body { display: grid; grid-template-columns: repeat(auto-fill, minmax(130px, 1fr)); gap: .5rem; }
    .fleet-group-title { margin-top: .5rem; }
    .fleet-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: .6rem; margin-bottom: .4rem; }
    .fleet-drop-hint { margin-top: .6rem; text-align: center; font-size: .875rem; font-weight: 600; color: #4338ca; }
    .fleet-empty { font-size: .875rem; color: #9ca3af; }

    .fleet-card { display: flex; flex-direction: column; align-items: center; gap: .1rem; padding: .45rem .4rem .55rem; border-radius: .6rem; border: 2px solid transparent; background: #fff; text-align: center; text-decoration: none; box-shadow: 0 1px 2px rgba(0,0,0,.06); user-select: none; -webkit-user-select: none; }
    .fleet-card:hover { box-shadow: 0 4px 10px rgba(0,0,0,.12); }
    .fleet-card--verde { border-color: #16a34a; background: #f0fdf4; }
    .fleet-card--amarillo { border-color: #eab308; background: #fefce8; }
    .fleet-card--rojo { border-color: #dc2626; background: #fef2f2; }
    .fleet-card.is-draggable { cursor: grab; touch-action: none; }
    .fleet-icon { width: 100%; max-width: 120px; height: auto; }
    .fleet-plate { font-size: 1.05rem; font-weight: 800; letter-spacing: .04em; color: #111827; }
    .fleet-meta { font-size: .75rem; color: #4b5563; line-height: 1.2; }
    .fleet-reason { color: #92400e; }
    .fleet-card--rojo .fleet-reason { color: #b91c1c; }

    .fleet-drag-source { opacity: .35; }
    .fleet-drag-ghost { box-shadow: 0 12px 28px rgba(0,0,0,.25); cursor: grabbing; }
    .fleet-workshop.fleet-drop-over { background: #c7d2fe; border-color: #4338ca; }

    .fleet-modal { position: fixed; inset: 0; z-index: 60; display: flex; align-items: flex-start; justify-content: center; padding: 4vh 1rem; overflow-y: auto; }
    .fleet-modal-backdrop { position: fixed; inset: 0; background: rgba(17,24,39,.55); }
    .fleet-modal-panel { position: relative; width: min(720px, 100%); border-radius: .75rem; padding: 1.25rem; box-shadow: 0 20px 40px rgba(0,0,0,.3); }

    @media (max-width: 900px) {
        .fleet-columns { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .fleet-legend-hint { margin-left: 0; width: 100%; }
    }
    @media (max-width: 520px) {
        .fleet-columns { grid-template-columns: 1fr; }
        .fleet-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }

    html.dark .fleet-workshop { background: #1e1b4b; border-color: #818cf8; }
    html.dark .fleet-workshop.fleet-drop-over { background: #312e81; }
    html.dark .fleet-operating { background: #1f2937; border-color: #374151; }
    html.dark .fleet-column { background: rgba(17,24,39,.6); }
    html.dark .fleet-card--verde { background: #052e16; }
    html.dark .fleet-card--amarillo { background: #422006; }
    html.dark .fleet-card--rojo { background: #450a0a; }
    html.dark .fleet-card .fleet-reason { color: #fde68a !important; }
    html.dark .fleet-card--rojo .fleet-reason { color: #fecaca !important; }
</style>
@endsection

@push('scripts')
<script>
(function () {
    if (window.__fleetDragInstalled) return;
    window.__fleetDragInstalled = true;

    var drag = null;

    function board() { return document.querySelector('[data-fleet-board]'); }

    function component() {
        var el = board();
        return el && window.Livewire ? window.Livewire.find(el.closest('[wire\\:id]').getAttribute('wire:id')) : null;
    }

    function workshopAt(x, y) {
        var under = document.elementFromPoint(x, y);
        return under ? under.closest('[data-drop-workshop]') : null;
    }

    function paint(x, y) {
        var zone = document.querySelector('[data-drop-workshop]');
        if (zone) zone.classList.toggle('fleet-drop-over', !!workshopAt(x, y));
    }

    function edgeScroll(y) {
        var edge = 80;
        if (y > window.innerHeight - edge) window.scrollBy(0, 14);
        else if (y < edge) window.scrollBy(0, -14);
        var main = document.querySelector('main.main-content');
        if (main) {
            if (y > window.innerHeight - edge) main.scrollTop += 14;
            else if (y < edge + 64) main.scrollTop -= 14;
        }
    }

    function stop(evt) {
        if (!drag) return;
        if (evt && evt.pointerId != null && evt.pointerId !== drag.pointerId) return;
        var state = drag;
        drag = null;
        if (state.clone) state.clone.remove();
        state.card.classList.remove('fleet-drag-source');
        var zone = document.querySelector('[data-drop-workshop]');
        if (zone) zone.classList.remove('fleet-drop-over');
        try { state.card.releasePointerCapture(state.pointerId); } catch (err) {}
        if (!evt) return;
        if (!state.moved) {
            window.location.href = state.card.getAttribute('href');
            return;
        }
        if (!workshopAt(evt.clientX, evt.clientY)) return;
        var livewire = component();
        if (livewire) livewire.call('openRequest', Number(state.card.dataset.vehicle));
    }

    document.addEventListener('pointerdown', function (evt) {
        if (drag || evt.button !== 0) return;
        var el = board();
        if (!el || el.dataset.editable !== '1') return;
        var card = evt.target.closest('.fleet-card.is-draggable');
        if (!card || !el.contains(card)) return;
        drag = { card: card, pointerId: evt.pointerId, startX: evt.clientX, startY: evt.clientY, moved: false, clone: null };
        try { card.setPointerCapture(evt.pointerId); } catch (err) {}
        evt.preventDefault();
    });

    document.addEventListener('pointermove', function (evt) {
        if (!drag || evt.pointerId !== drag.pointerId) return;
        if (!drag.moved) {
            if (Math.abs(evt.clientX - drag.startX) + Math.abs(evt.clientY - drag.startY) < 6) return;
            var rect = drag.card.getBoundingClientRect();
            var clone = drag.card.cloneNode(true);
            clone.classList.add('fleet-drag-ghost');
            clone.removeAttribute('wire:key');
            Object.assign(clone.style, {
                position: 'fixed', left: rect.left + 'px', top: rect.top + 'px', width: rect.width + 'px',
                margin: '0', pointerEvents: 'none', zIndex: '100000', opacity: '0.95'
            });
            document.body.appendChild(clone);
            drag.clone = clone;
            drag.offsetX = evt.clientX - rect.left;
            drag.offsetY = evt.clientY - rect.top;
            drag.card.classList.add('fleet-drag-source');
            drag.moved = true;
        }
        drag.clone.style.left = (evt.clientX - drag.offsetX) + 'px';
        drag.clone.style.top = (evt.clientY - drag.offsetY) + 'px';
        paint(evt.clientX, evt.clientY);
        edgeScroll(evt.clientY);
    });

    document.addEventListener('pointerup', stop);
    document.addEventListener('pointercancel', function () { stop(null); });
    document.addEventListener('click', function (evt) {
        var card = evt.target.closest('[data-fleet-board] .fleet-card.is-draggable');
        if (card && evt.detail !== 0) evt.preventDefault();
    }, true);
    window.addEventListener('blur', function () { stop(null); });
})();
</script>
@endpush
