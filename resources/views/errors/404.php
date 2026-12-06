<?php
/**
 * Página 404 — Green Air v4.0
 */
?>
<section class="mx-auto flex min-h-[65vh] max-w-xl flex-col items-center justify-center px-4 py-16 text-center">
    <span class="font-mono text-xs font-semibold uppercase tracking-[0.2em] text-terracotta-600">
        Erro 404 · Coordenada fora do atlas
    </span>
    <h1 class="mt-3 font-display text-4xl font-semibold text-ink-950 sm:text-5xl">
        Página não encontrada
    </h1>
    <p class="mt-3 text-sm leading-relaxed text-ink-600">
        O endereço acessado não existe ou foi movido durante a reorganização do inventário botânico.
    </p>
    <div class="mt-8 flex flex-wrap justify-center gap-3">
        <a href="<?= url('/') ?>"
           class="inline-flex items-center gap-2 rounded-xl bg-canopy-900 px-5 py-2.5 text-sm font-semibold text-canvas hover:bg-canopy-800">
            <?= icon('home', 'w-4 h-4') ?> Voltar ao Início
        </a>
        <a href="<?= url('mapa') ?>"
           class="inline-flex items-center gap-2 rounded-xl border border-stone-line bg-surface px-5 py-2.5 text-sm font-semibold text-ink-800 hover:bg-linen">
            <?= icon('map', 'w-4 h-4 text-canopy-700') ?> Abrir Mapa
        </a>
    </div>
</section>
