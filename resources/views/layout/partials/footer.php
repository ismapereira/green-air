<!-- Rodapé Editorial — Green Air v4.0 -->
<footer class="mt-20 border-t border-line bg-canopy-950 text-canopy-100">
    <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 gap-10 md:grid-cols-12">
            <!-- Identidade e Missão -->
            <div class="space-y-4 md:col-span-5">
                <a href="<?= url('/') ?>" class="inline-flex items-center gap-2.5">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-canopy-800 text-canopy-100 border border-canopy-700/60">
                        <?= icon('tree', 'w-5 h-5') ?>
                    </span>
                    <div class="leading-none">
                        <span class="font-display text-lg font-semibold text-white">Green Air</span>
                        <span class="block font-mono text-[9px] uppercase tracking-[0.2em] text-canopy-300">Atlas Urbano</span>
                    </div>
                </a>
                <p class="max-w-md text-sm leading-relaxed text-canopy-200/80">
                    Plataforma colaborativa e open-source dedicada ao inventário georreferenciado da arborização urbana. Dados abertos para ciência cidadã, educação ambiental e gestão pública.
                </p>
            </div>

            <!-- Explorar -->
            <div class="md:col-span-2">
                <h3 class="font-mono text-[11px] font-semibold uppercase tracking-[0.16em] text-canopy-300">
                    Explorar
                </h3>
                <ul class="mt-4 space-y-2.5 text-sm">
                    <li><a href="<?= url('mapa') ?>" class="text-canopy-100/80 transition-colors hover:text-white">Mapa Interativo</a></li>
                    <li><a href="<?= url('arvores') ?>" class="text-canopy-100/80 transition-colors hover:text-white">Catálogo Botânico</a></li>
                    <li><a href="<?= url('estatisticas') ?>" class="text-canopy-100/80 transition-colors hover:text-white">Estatísticas</a></li>
                    <li><a href="<?= url('ranking') ?>" class="text-canopy-100/80 transition-colors hover:text-white">Ranking</a></li>
                </ul>
            </div>

            <!-- Dados Abertos -->
            <div class="md:col-span-2">
                <h3 class="font-mono text-[11px] font-semibold uppercase tracking-[0.16em] text-canopy-300">
                    Dados Abertos
                </h3>
                <ul class="mt-4 space-y-2.5 text-sm">
                    <li><a href="<?= url('api/arvores/export?format=geojson') ?>" class="text-canopy-100/80 transition-colors hover:text-white">Exportar GeoJSON</a></li>
                    <li><a href="<?= url('api/arvores/export?format=csv') ?>" class="text-canopy-100/80 transition-colors hover:text-white">Exportar CSV</a></li>
                    <li><a href="<?= url('api/mapa/arvores') ?>" target="_blank" rel="noopener" class="text-canopy-100/80 transition-colors hover:text-white">API JSON Pública</a></li>
                </ul>
            </div>

            <!-- Projeto -->
            <div class="md:col-span-3">
                <h3 class="font-mono text-[11px] font-semibold uppercase tracking-[0.16em] text-canopy-300">
                    Institucional
                </h3>
                <ul class="mt-4 space-y-2.5 text-sm">
                    <li><a href="<?= url('termos') ?>" class="text-canopy-100/80 transition-colors hover:text-white">Termos de Uso</a></li>
                    <li><a href="<?= url('privacidade') ?>" class="text-canopy-100/80 transition-colors hover:text-white">Política de Privacidade</a></li>
                    <li>
                        <a href="https://github.com/ismapereira/green-air" target="_blank" rel="noopener"
                           class="inline-flex items-center gap-1.5 text-canopy-100/80 transition-colors hover:text-white">
                            Código-fonte no GitHub <?= icon('external', 'w-3.5 h-3.5') ?>
                        </a>
                    </li>
                </ul>
            </div>
        </div>

        <div class="mt-12 flex flex-col items-center justify-between gap-4 border-t border-canopy-800/80 pt-7 text-xs text-canopy-300/80 sm:flex-row">
            <p>&copy; <?= date('Y') ?> Green Air · Licença MIT · Ciência Cidadã e Dados Abertos.</p>
            <p class="font-mono text-[11px] tracking-wider text-canopy-400">v4.0 · HERBÁRIO URBANO</p>
        </div>
    </div>
</footer>
