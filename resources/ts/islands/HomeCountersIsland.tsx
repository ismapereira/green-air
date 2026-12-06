import React, { useEffect, useRef, useState } from 'react';
import { Trees, Sprout, Users, Wind } from 'lucide-react';

interface HomeCountersProps {
    totalTrees: number;
    totalSpecies: number;
    totalContributors: number;
    co2PerYearKg: number;
}

/**
 * HomeCountersIsland — Barra editorial de telemetria ambiental com animação suave
 * Usa IntersectionObserver e números tabulares em JetBrains Mono
 */
export default function HomeCountersIsland({
    totalTrees,
    totalSpecies,
    totalContributors,
    co2PerYearKg,
}: HomeCountersProps) {
    const containerRef = useRef<HTMLDivElement>(null);
    const [started, setStarted] = useState(false);
    const [values, setValues] = useState({
        trees: 0,
        species: 0,
        contributors: 0,
        co2: 0,
    });

    useEffect(() => {
        const node = containerRef.current;
        if (!node) return;

        const observer = new IntersectionObserver(
            (entries) => {
                if (entries.some((e) => e.isIntersecting)) {
                    setStarted(true);
                    observer.disconnect();
                }
            },
            { threshold: 0.2 }
        );
        observer.observe(node);
        return () => observer.disconnect();
    }, []);

    useEffect(() => {
        if (!started) return;
        const duration = 1100;
        const startTime = performance.now();
        let rafId = 0;

        const tick = (now: number) => {
            const progress = Math.min((now - startTime) / duration, 1);
            const eased = 1 - Math.pow(1 - progress, 3);

            setValues({
                trees: Math.round(eased * totalTrees),
                species: Math.round(eased * totalSpecies),
                contributors: Math.round(eased * totalContributors),
                co2: Math.round(eased * co2PerYearKg),
            });

            if (progress < 1) {
                rafId = requestAnimationFrame(tick);
            }
        };

        rafId = requestAnimationFrame(tick);
        return () => cancelAnimationFrame(rafId);
    }, [started, totalTrees, totalSpecies, totalContributors, co2PerYearKg]);

    const items = [
        {
            label: 'Árvores catalogadas',
            sublabel: 'Indivíduos georreferenciados',
            value: values.trees.toLocaleString('pt-BR'),
            icon: Trees,
            accent: 'text-canopy-700 bg-canopy-50',
        },
        {
            label: 'Espécies registradas',
            sublabel: 'Biodiversidade identificada',
            value: values.species.toLocaleString('pt-BR'),
            icon: Sprout,
            accent: 'text-canopy-700 bg-canopy-50',
        },
        {
            label: 'Guardiões ativos',
            sublabel: 'Cidadãos e pesquisadores',
            value: values.contributors.toLocaleString('pt-BR'),
            icon: Users,
            accent: 'text-terracotta-600 bg-terracotta-50',
        },
        {
            label: 'CO₂ estimado / ano',
            sublabel: 'Sequestro de carbono (kg)',
            value: `${values.co2.toLocaleString('pt-BR')} kg`,
            icon: Wind,
            accent: 'text-canopy-800 bg-linen',
        },
    ];

    return (
        <div
            ref={containerRef}
            className="plate-card grid grid-cols-1 divide-y divide-stone-line overflow-hidden rounded-2xl sm:grid-cols-2 sm:divide-y-0 lg:grid-cols-4 lg:divide-x"
        >
            {items.map((item) => {
                const Icon = item.icon;
                return (
                    <div key={item.label} className="p-6 sm:p-7">
                        <div className="flex items-center justify-between">
                            <span className="text-xs font-semibold uppercase tracking-[0.1em] text-ink-500">
                                {item.label}
                            </span>
                            <span className={`flex h-8 w-8 items-center justify-center rounded-lg ${item.accent}`}>
                                <Icon className="h-4 w-4" />
                            </span>
                        </div>
                        <p className="mt-3 font-mono text-3xl font-semibold tracking-tight text-ink-950 tabular-nums">
                            {item.value}
                        </p>
                        <p className="mt-1 text-xs text-ink-400">{item.sublabel}</p>
                    </div>
                );
            })}
        </div>
    );
}
