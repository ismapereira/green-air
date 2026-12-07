import React, { useEffect, useState } from 'react';
import QRCode from 'qrcode';
import { Download, Printer, QrCode, ArrowLeft } from 'lucide-react';

interface BotanicalPlateProps {
    code: string;
    speciesName: string;
    scientificName: string | null;
    statusName: string;
    statusColor: string;
    size: string | null;
    address: string | null;
    latitude: number;
    longitude: number;
    treeUrl: string;
    backUrl: string;
}

type PlateFormat = 'field' | 'park' | 'poster';

/**
 * BotanicalPlateIsland — Estúdio de Placa Botânica com QR Code Vetorial (SVG)
 * Gera QR Code 100% local/offline (sem API externa) pronto para impressão em campo, parques e escolas
 */
export default function BotanicalPlateIsland({
    code,
    speciesName,
    scientificName,
    statusName,
    statusColor,
    size,
    address,
    latitude,
    longitude,
    treeUrl,
    backUrl,
}: BotanicalPlateProps) {
    const [format, setFormat] = useState<PlateFormat>('park');
    const [qrSvg, setQrSvg] = useState<string>('');

    useEffect(() => {
        QRCode.toString(treeUrl, {
            type: 'svg',
            margin: 1,
            errorCorrectionLevel: 'H',
            color: {
                dark: '#143627',
                light: '#FFFFFF',
            },
        })
            .then(setQrSvg)
            .catch(() => setQrSvg(''));
    }, [treeUrl]);

    const handleDownloadSvg = () => {
        if (!qrSvg) return;
        const blob = new Blob([qrSvg], { type: 'image/svg+xml;charset=utf-8' });
        const href = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = href;
        a.download = `green-air-qr-${code.replace(/[^a-zA-Z0-9-]/g, '')}.svg`;
        a.click();
        URL.revokeObjectURL(href);
    };

    const formatWidthClass =
        format === 'field'
            ? 'max-w-sm'
            : format === 'park'
              ? 'max-w-2xl'
              : 'max-w-3xl';

    return (
        <div className="space-y-6">
            {/* Barra de Controles (oculta na impressão via print:hidden) */}
            <div className="plate-card flex flex-col justify-between gap-4 rounded-2xl p-5 sm:flex-row sm:items-center print:hidden">
                <div className="flex flex-wrap items-center gap-2">
                    <a
                        href={backUrl}
                        className="inline-flex items-center gap-1.5 rounded-xl border border-stone-line bg-canvas px-3 py-2 text-xs font-semibold text-ink-700 hover:bg-linen"
                    >
                        <ArrowLeft className="h-3.5 w-3.5" /> Ficha
                    </a>
                    <div className="inline-flex rounded-xl border border-stone-line bg-canvas p-1 text-xs">
                        {(
                            [
                                ['field', 'Etiqueta 10×15'],
                                ['park', 'Placa Parque (A5)'],
                                ['poster', 'Cartaz Escola (A4)'],
                            ] as Array<[PlateFormat, string]>
                        ).map(([id, label]) => (
                            <button
                                key={id}
                                type="button"
                                onClick={() => setFormat(id)}
                                className={`rounded-lg px-3 py-1.5 font-semibold transition-colors ${
                                    format === id
                                        ? 'bg-canopy-900 text-canvas'
                                        : 'text-ink-600 hover:text-ink-950'
                                }`}
                            >
                                {label}
                            </button>
                        ))}
                    </div>
                </div>

                <div className="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        onClick={handleDownloadSvg}
                        disabled={!qrSvg}
                        className="inline-flex items-center gap-1.5 rounded-xl border border-stone-line bg-surface px-3.5 py-2 text-xs font-semibold text-ink-800 hover:bg-linen disabled:opacity-50"
                    >
                        <Download className="h-3.5 w-3.5 text-canopy-700" />
                        Baixar QR (SVG)
                    </button>
                    <button
                        type="button"
                        onClick={() => window.print()}
                        className="inline-flex items-center gap-1.5 rounded-xl bg-canopy-900 px-4 py-2 text-xs font-semibold text-canvas shadow-sm hover:bg-canopy-800"
                    >
                        <Printer className="h-3.5 w-3.5" />
                        Imprimir / Salvar PDF
                    </button>
                </div>
            </div>

            {/* Pré-visualização Editorial da Placa Botânica (Alvo de Impressão) */}
            <div className={`mx-auto ${formatWidthClass} print:max-w-none`}>
                <article className="overflow-hidden rounded-3xl border-2 border-canopy-900 bg-white shadow-xl print:rounded-2xl print:shadow-none">
                    {/* Cabeçalho Botânico Verde Mata */}
                    <div className="flex items-center justify-between bg-canopy-950 px-6 py-4 text-canvas">
                        <div className="flex items-center gap-2.5">
                            <QrCode className="h-5 w-5 text-canopy-300" />
                            <div>
                                <p className="font-display text-base font-semibold leading-none text-white">
                                    Green Air
                                </p>
                                <p className="mt-0.5 font-mono text-[9px] uppercase tracking-[0.2em] text-canopy-300">
                                    Atlas Botânico Urbano
                                </p>
                            </div>
                        </div>
                        <span className="rounded-lg border border-white/20 bg-white/10 px-2.5 py-1 font-mono text-xs font-bold tracking-wider text-white">
                            {code}
                        </span>
                    </div>

                    {/* Corpo da Placa */}
                    <div
                        className={`grid gap-6 p-6 sm:p-8 ${
                            format === 'field' ? 'grid-cols-1 text-center' : 'grid-cols-1 items-center sm:grid-cols-12'
                        }`}
                    >
                        <div className={format === 'field' ? 'space-y-3' : 'space-y-4 sm:col-span-7'}>
                            <div>
                                <p className="font-mono text-[10px] font-semibold uppercase tracking-[0.18em] text-canopy-700">
                                    Identificação Botânica
                                </p>
                                <h1
                                    className={`mt-1 font-display font-semibold leading-tight text-ink-950 ${
                                        format === 'poster' ? 'text-4xl' : 'text-3xl'
                                    }`}
                                >
                                    {speciesName}
                                </h1>
                                {scientificName && (
                                    <p className="mt-1 font-display text-lg italic text-ink-600">
                                        {scientificName}
                                    </p>
                                )}
                            </div>

                            <div
                                className={`flex flex-wrap gap-2 ${
                                    format === 'field' ? 'justify-center' : ''
                                }`}
                            >
                                <span className="inline-flex items-center gap-1.5 rounded-full border border-stone-line bg-canvas px-3 py-1 text-xs font-semibold text-ink-900">
                                    <span
                                        className="h-2 w-2 rounded-full"
                                        style={{ backgroundColor: statusColor }}
                                    />
                                    {statusName}
                                </span>
                                {size && (
                                    <span className="rounded-full border border-stone-line bg-canvas px-3 py-1 text-xs font-semibold text-ink-700">
                                        Porte {size}
                                    </span>
                                )}
                            </div>

                            <div className="space-y-1 border-t border-stone-line pt-3 text-xs text-ink-600">
                                {address && <p className="font-medium text-ink-800">{address}</p>}
                                <p className="font-mono text-[11px] text-ink-500">
                                    GPS: {latitude.toFixed(6)}°, {longitude.toFixed(6)}°
                                </p>
                            </div>
                        </div>

                        {/* QR Code SVG Vetorial */}
                        <div
                            className={`flex flex-col items-center justify-center ${
                                format === 'field' ? 'pt-2' : 'sm:col-span-5'
                            }`}
                        >
                            <div
                                className={`rounded-2xl border-2 border-canopy-900/15 bg-white p-3 ${
                                    format === 'poster' ? 'h-56 w-56' : 'h-44 w-44'
                                }`}
                                dangerouslySetInnerHTML={{ __html: qrSvg }}
                            />
                            <p className="mt-2.5 text-center font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-canopy-800">
                                Aponte a câmera para ver a ficha viva
                            </p>
                        </div>
                    </div>

                    {/* Rodapé Institucional */}
                    <div className="flex flex-wrap items-center justify-between gap-2 border-t border-stone-line bg-canvas px-6 py-3 font-mono text-[10px] text-ink-500">
                        <span>Ciência Cidadã · Dados Abertos</span>
                        <span className="truncate">{treeUrl}</span>
                    </div>
                </article>
            </div>
        </div>
    );
}
