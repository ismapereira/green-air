import React, { useEffect, useRef, useState } from 'react';
import Chart from 'chart.js/auto';
import {
    Check,
    Code2,
    Copy,
    Download,
    Droplets,
    HeartPulse,
    Sun,
    Thermometer,
    Wind,
} from 'lucide-react';
import type { AnalyticsProps, ClimateSnapshot } from '../types';
import { apiFetch } from '../lib/api';
import { getActiveTheme, type ThemeMode } from '../lib/theme';

const BOTANICAL_PALETTE = [
    '#143627',
    '#2F855A',
    '#C26D3A',
    '#57A37B',
    '#C97A16',
    '#3B7A8C',
    '#7C4DBA',
    '#87938C',
    '#1E4D38',
    '#D89166',
];

function statusColorForLabel(label: string): string {
    const n = label.toLowerCase();
    if (n.includes('saud')) return '#1E7F4E';
    if (n.includes('poda')) return '#C97A16';
    if (n.includes('risco') || n.includes('queda')) return '#C43E3E';
    if (n.includes('doent')) return '#7C4DBA';
    return '#66726B';
}

/**
 * AnalyticsIsland — Painel de Estatísticas, Impacto Ambiental e Dados Abertos
 * Renderiza gráficos Chart.js 4 compilados pelo Vite na estética Editorial Botânica
 */
export default function AnalyticsIsland({
    impact,
    speciesDistribution,
    statusDistribution,
    sizeDistribution,
    monthlyGrowth,
    exportUrls,
}: AnalyticsProps) {
    const speciesCanvasRef = useRef<HTMLCanvasElement>(null);
    const statusCanvasRef = useRef<HTMLCanvasElement>(null);
    const growthCanvasRef = useRef<HTMLCanvasElement>(null);
    const sizeCanvasRef = useRef<HTMLCanvasElement>(null);

    const [speciesView, setSpeciesView] = useState<'doughnut' | 'bar'>('bar');
    const [copiedApi, setCopiedApi] = useState(false);
    const [climate, setClimate] = useState<ClimateSnapshot | null>(null);
    const [theme, setTheme] = useState<ThemeMode>(() => getActiveTheme());

    // Recria gráficos automaticamente quando o usuário alterna Claro / Floresta Noturna
    useEffect(() => {
        const onTheme = (ev: Event) => {
            const next = (ev as CustomEvent<{ theme?: ThemeMode }>).detail?.theme;
            setTheme(next || getActiveTheme());
        };
        window.addEventListener('greenair:theme-changed', onTheme);
        return () => window.removeEventListener('greenair:theme-changed', onTheme);
    }, []);

    const isDark = theme === 'dark';
    const chartText = isDark ? '#CFE0D6' : '#36403A';
    const chartMuted = isDark ? '#99B0A2' : '#66726B';
    const chartStrong = isDark ? '#F2F6F3' : '#171D1A';
    const chartGrid = isDark ? '#263A30' : '#EBECE8';
    const chartBorder = isDark ? '#131F19' : '#FFFFFF';

    // Carrega monitoramento climático e qualidade do ar (OpenWeather / Open-Meteo) sem bloquear gráficos
    useEffect(() => {
        apiFetch<{ success: boolean; data: ClimateSnapshot }>('api/clima')
            .then((res) => {
                if (res.success && res.data?.available) {
                    setClimate(res.data);
                }
            })
            .catch(() => {
                // Opcional: falha silenciosa se sem acesso externo
            });
    }, []);

    // Gráfico de Espécies (alternável entre Barras e Rosca)
    useEffect(() => {
        const ctx = speciesCanvasRef.current;
        if (!ctx) return;

        const labels = speciesDistribution.labels.slice(0, 10);
        const values = speciesDistribution.data.slice(0, 10);

        const chart = new Chart(ctx, {
            type: speciesView,
            data: {
                labels,
                datasets: [
                    {
                        label: 'Árvores',
                        data: values,
                        backgroundColor: labels.map(
                            (_label: string, i: number) => BOTANICAL_PALETTE[i % BOTANICAL_PALETTE.length]
                        ),
                        borderColor: chartBorder,
                        borderWidth: speciesView === 'doughnut' ? 2 : 0,
                        borderRadius: speciesView === 'bar' ? 6 : 0,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                indexAxis: speciesView === 'bar' ? 'y' : 'x',
                plugins: {
                    legend: {
                        display: speciesView === 'doughnut',
                        position: 'bottom',
                        labels: {
                            font: { family: 'Plus Jakarta Sans', size: 12 },
                            color: chartText,
                            padding: 14,
                            boxWidth: 10,
                            usePointStyle: true,
                        },
                    },
                },
                scales:
                    speciesView === 'bar'
                        ? {
                              x: {
                                  beginAtZero: true,
                                  ticks: {
                                      precision: 0,
                                      color: chartMuted,
                                      font: { family: 'JetBrains Mono', size: 11 },
                                  },
                                  grid: { color: chartGrid },
                              },
                              y: {
                                  ticks: {
                                      color: chartStrong,
                                      font: { family: 'Plus Jakarta Sans', size: 12, weight: 500 },
                                  },
                                  grid: { display: false },
                              },
                          }
                        : undefined,
            },
        });

        return () => chart.destroy();
    }, [speciesDistribution, speciesView, isDark]);

    // Gráfico de Status de Conservação
    useEffect(() => {
        const ctx = statusCanvasRef.current;
        if (!ctx) return;

        const chart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: statusDistribution.labels,
                datasets: [
                    {
                        label: 'Indivíduos',
                        data: statusDistribution.data,
                        backgroundColor: statusDistribution.labels.map(statusColorForLabel),
                        borderRadius: 8,
                        barThickness: 28,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                indexAxis: 'y',
                plugins: {
                    legend: { display: false },
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0,
                            color: chartMuted,
                            font: { family: 'JetBrains Mono', size: 11 },
                        },
                        grid: { color: chartGrid },
                    },
                    y: {
                        ticks: {
                            color: chartStrong,
                            font: { family: 'Plus Jakarta Sans', size: 12, weight: 600 },
                        },
                        grid: { display: false },
                    },
                },
            },
        });

        return () => chart.destroy();
    }, [statusDistribution, isDark]);

    // Gráfico de Crescimento Mensal (12 meses)
    useEffect(() => {
        const ctx = growthCanvasRef.current;
        if (!ctx) return;

        const chart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: monthlyGrowth.labels,
                datasets: [
                    {
                        label: 'Novos registros',
                        data: monthlyGrowth.data,
                        borderColor: isDark ? '#57B082' : '#143627',
                        backgroundColor: isDark ? 'rgba(87, 176, 130, 0.14)' : 'rgba(20, 54, 39, 0.08)',
                        fill: true,
                        tension: 0.35,
                        borderWidth: 2.5,
                        pointBackgroundColor: isDark ? '#57B082' : '#143627',
                        pointBorderColor: chartBorder,
                        pointBorderWidth: 2,
                        pointRadius: 4,
                        pointHoverRadius: 6,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                },
                scales: {
                    x: {
                        ticks: {
                            color: chartMuted,
                            font: { family: 'JetBrains Mono', size: 11 },
                        },
                        grid: { display: false },
                    },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0,
                            color: chartMuted,
                            font: { family: 'JetBrains Mono', size: 11 },
                        },
                        grid: { color: chartGrid },
                    },
                },
            },
        });

        return () => chart.destroy();
    }, [monthlyGrowth, isDark]);

    // Gráfico de Porte
    useEffect(() => {
        const ctx = sizeCanvasRef.current;
        if (!ctx) return;

        const chart = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: sizeDistribution.labels,
                datasets: [
                    {
                        data: sizeDistribution.data,
                        backgroundColor: ['#143627', '#2F855A', '#C26D3A', '#B4BDB7'],
                        borderColor: chartBorder,
                        borderWidth: 2,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '64%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            font: { family: 'Plus Jakarta Sans', size: 12 },
                            color: chartText,
                            padding: 14,
                            usePointStyle: true,
                        },
                    },
                },
            },
        });

        return () => chart.destroy();
    }, [sizeDistribution, isDark]);

    const handleCopyApi = async () => {
        try {
            await navigator.clipboard.writeText(exportUrls.api);
            setCopiedApi(true);
            window.setTimeout(() => setCopiedApi(false), 2000);
        } catch {
            // Silencioso
        }
    };

    return (
        <div className="space-y-8">
            {/* Monitor Climático & Qualidade do Ar (OpenWeather / Open-Meteo) */}
            {climate && climate.temperature_c !== null && (
                <div className="plate-card rounded-2xl border-l-4 p-5 sm:p-6" style={{ borderLeftColor: climate.aqi_color }}>
                    <div className="flex flex-col justify-between gap-4 md:flex-row md:items-center">
                        <div>
                            <div className="flex flex-wrap items-center gap-2">
                                <span className="font-mono text-[10px] font-semibold uppercase tracking-[0.16em] text-canopy-700">
                                    Monitor Microclimático · {climate.city}
                                </span>
                                <span className="rounded-full bg-linen px-2 py-0.5 font-mono text-[10px] text-ink-500">
                                    via {climate.provider} · {climate.updated_at}
                                </span>
                            </div>
                            <p className="mt-1 text-sm text-ink-600">
                                {climate.description} — contexto térmico e de poluentes atmosféricos cruzado com o inventário arbóreo local.
                            </p>
                        </div>

                        <div className="flex flex-wrap items-center gap-4 sm:gap-6">
                            <div className="flex items-center gap-2">
                                <Thermometer className="h-5 w-5 text-terracotta-600" />
                                <div>
                                    <p className="font-mono text-xl font-semibold text-ink-950 tabular-nums">
                                        {climate.temperature_c.toFixed(1)}°C
                                    </p>
                                    {climate.feels_like_c !== null && (
                                        <p className="text-[11px] text-ink-400">
                                            Sensação {climate.feels_like_c.toFixed(1)}°C
                                        </p>
                                    )}
                                </div>
                            </div>

                            {climate.humidity !== null && (
                                <div className="flex items-center gap-2">
                                    <Droplets className="h-4.5 w-4.5 text-canopy-700" />
                                    <div>
                                        <p className="font-mono text-base font-semibold text-ink-900 tabular-nums">
                                            {climate.humidity}%
                                        </p>
                                        <p className="text-[11px] text-ink-400">Umidade</p>
                                    </div>
                                </div>
                            )}

                            <div className="rounded-xl border border-stone-line bg-canvas px-3.5 py-2">
                                <p className="text-[10px] font-bold uppercase tracking-wider text-ink-400">
                                    Qualidade do Ar (AQI)
                                </p>
                                <div className="mt-0.5 flex items-center gap-2">
                                    <span
                                        className="h-2.5 w-2.5 rounded-full"
                                        style={{ backgroundColor: climate.aqi_color }}
                                    />
                                    <span className="text-sm font-semibold text-ink-950">
                                        {climate.aqi_label}
                                    </span>
                                    {climate.pm25 !== null && (
                                        <span className="font-mono text-[11px] text-ink-500">
                                            · PM2.5 {climate.pm25} µg/m³
                                        </span>
                                    )}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            )}

            {/* Estimativa de Impacto Ecológico */}
            <div className="grid grid-cols-1 gap-4 md:grid-cols-3">
                <div className="plate-card rounded-2xl p-6">
                    <div className="flex items-center justify-between">
                        <span className="text-xs font-bold uppercase tracking-wider text-ink-500">
                            Sequestro de CO₂
                        </span>
                        <span className="flex h-9 w-9 items-center justify-center rounded-xl bg-canopy-50 text-canopy-700">
                            <Wind className="h-4 w-4" />
                        </span>
                    </div>
                    <p className="mt-3 font-mono text-3xl font-semibold text-ink-950 tabular-nums">
                        {impact.co2PerYearKg.toLocaleString('pt-BR')} kg
                    </p>
                    <p className="mt-1 text-xs text-ink-500">
                        Estimativa anual de absorção baseada no porte catalogado
                    </p>
                </div>

                <div className="plate-card rounded-2xl p-6">
                    <div className="flex items-center justify-between">
                        <span className="text-xs font-bold uppercase tracking-wider text-ink-500">
                            Cobertura de Sombra
                        </span>
                        <span className="flex h-9 w-9 items-center justify-center rounded-xl bg-terracotta-50 text-terracotta-600">
                            <Sun className="h-4 w-4" />
                        </span>
                    </div>
                    <p className="mt-3 font-mono text-3xl font-semibold text-ink-950 tabular-nums">
                        {impact.canopyShadeM2.toLocaleString('pt-BR')} m²
                    </p>
                    <p className="mt-1 text-xs text-ink-500">
                        Área estimada de copa para mitigação de ilhas de calor
                    </p>
                </div>

                <div className="plate-card rounded-2xl p-6">
                    <div className="flex items-center justify-between">
                        <span className="text-xs font-bold uppercase tracking-wider text-ink-500">
                            Índice de Saúde Arbórea
                        </span>
                        <span className="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-50 text-status-healthy">
                            <HeartPulse className="h-4 w-4" />
                        </span>
                    </div>
                    <p className="mt-3 font-mono text-3xl font-semibold text-ink-950 tabular-nums">
                        {impact.healthRate.toLocaleString('pt-BR')}%
                    </p>
                    <p className="mt-1 text-xs text-ink-500">
                        {impact.healthyTrees} saudáveis · {impact.attentionTrees} requerem atenção
                    </p>
                </div>
            </div>

            {/* Grade Principal de Gráficos */}
            <div className="grid grid-cols-1 gap-6 lg:grid-cols-12">
                {/* Espécies */}
                <div className="plate-card rounded-2xl p-6 lg:col-span-7">
                    <div className="mb-5 flex items-center justify-between gap-2">
                        <div>
                            <h2 className="font-display text-lg font-semibold text-ink-950">
                                Distribuição por Espécie
                            </h2>
                            <p className="text-xs text-ink-500">Top 10 espécies mais catalogadas</p>
                        </div>
                        <div className="inline-flex rounded-xl border border-stone-line bg-canvas p-0.5 text-xs">
                            <button
                                type="button"
                                onClick={() => setSpeciesView('bar')}
                                className={`rounded-lg px-2.5 py-1 font-semibold ${
                                    speciesView === 'bar'
                                        ? 'bg-canopy-900 text-canvas'
                                        : 'text-ink-600 hover:text-ink-950'
                                }`}
                            >
                                Barras
                            </button>
                            <button
                                type="button"
                                onClick={() => setSpeciesView('doughnut')}
                                className={`rounded-lg px-2.5 py-1 font-semibold ${
                                    speciesView === 'doughnut'
                                        ? 'bg-canopy-900 text-canvas'
                                        : 'text-ink-600 hover:text-ink-950'
                                }`}
                            >
                                Pizza
                            </button>
                        </div>
                    </div>
                    <div className="h-72">
                        {speciesDistribution.labels.length > 0 ? (
                            <canvas ref={speciesCanvasRef} />
                        ) : (
                            <div className="flex h-full items-center justify-center text-sm text-ink-400">
                                Nenhuma espécie catalogada ainda.
                            </div>
                        )}
                    </div>
                </div>

                {/* Status */}
                <div className="plate-card rounded-2xl p-6 lg:col-span-5">
                    <div className="mb-5">
                        <h2 className="font-display text-lg font-semibold text-ink-950">
                            Estado de Conservação
                        </h2>
                        <p className="text-xs text-ink-500">Diagnóstico fitossanitário da cidade</p>
                    </div>
                    <div className="h-72">
                        {statusDistribution.labels.length > 0 ? (
                            <canvas ref={statusCanvasRef} />
                        ) : (
                            <div className="flex h-full items-center justify-center text-sm text-ink-400">
                                Sem dados de conservação ainda.
                            </div>
                        )}
                    </div>
                </div>

                {/* Evolução Mensal */}
                <div className="plate-card rounded-2xl p-6 lg:col-span-8">
                    <div className="mb-5">
                        <h2 className="font-display text-lg font-semibold text-ink-950">
                            Crescimento do Inventário
                        </h2>
                        <p className="text-xs text-ink-500">Novos mapeamentos nos últimos 12 meses</p>
                    </div>
                    <div className="h-68">
                        {monthlyGrowth.labels.length > 0 ? (
                            <canvas ref={growthCanvasRef} />
                        ) : (
                            <div className="flex h-full items-center justify-center text-sm text-ink-400">
                                Sem histórico temporal ainda.
                            </div>
                        )}
                    </div>
                </div>

                {/* Distribuição por Porte */}
                <div className="plate-card rounded-2xl p-6 lg:col-span-4">
                    <div className="mb-5">
                        <h2 className="font-display text-lg font-semibold text-ink-950">
                            Distribuição por Porte
                        </h2>
                        <p className="text-xs text-ink-500">Proporção de altura arbórea</p>
                    </div>
                    <div className="h-68">
                        {sizeDistribution.labels.length > 0 ? (
                            <canvas ref={sizeCanvasRef} />
                        ) : (
                            <div className="flex h-full items-center justify-center text-sm text-ink-400">
                                Sem registros de porte ainda.
                            </div>
                        )}
                    </div>
                </div>
            </div>

            {/* Central de Dados Abertos */}
            <div className="rounded-2xl border border-canopy-800/20 bg-canopy-950 p-6 text-canvas sm:p-8">
                <div className="flex flex-col justify-between gap-6 lg:flex-row lg:items-center">
                    <div className="max-w-xl space-y-2">
                        <span className="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1 font-mono text-[11px] font-medium text-canopy-200">
                            <Code2 className="h-3.5 w-3.5" />
                            Dados Abertos · Licença MIT
                        </span>
                        <h2 className="font-display text-2xl font-semibold text-white">
                            Exporte o inventário para pesquisa e SIG
                        </h2>
                        <p className="text-sm leading-relaxed text-canopy-200/80">
                            Baixe o acervo completo em GeoJSON (pronto para QGIS e Mapbox), planilha CSV compatível com Excel ou integre diretamente pela nossa API JSON pública.
                        </p>
                    </div>

                    <div className="flex flex-wrap items-center gap-3">
                        <a
                            href={exportUrls.geojson}
                            className="inline-flex items-center gap-2 rounded-xl bg-canvas px-4 py-2.5 text-sm font-semibold text-canopy-950 hover:bg-linen"
                        >
                            <Download className="h-4 w-4" />
                            Baixar GeoJSON
                        </a>
                        <a
                            href={exportUrls.csv}
                            className="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-sm font-semibold text-white hover:bg-white/15"
                        >
                            <Download className="h-4 w-4" />
                            Baixar CSV
                        </a>
                        <button
                            type="button"
                            onClick={handleCopyApi}
                            className="inline-flex items-center gap-2 rounded-xl border border-white/15 px-4 py-2.5 font-mono text-xs text-canopy-200 hover:bg-white/10"
                        >
                            {copiedApi ? (
                                <>
                                    <Check className="h-3.5 w-3.5 text-canopy-300" /> URL API copiada
                                </>
                            ) : (
                                <>
                                    <Copy className="h-3.5 w-3.5" /> Copiar API JSON
                                </>
                            )}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    );
}
