import React, { useRef, useState } from 'react';
import {
    AlertTriangle,
    CheckCircle2,
    FileSpreadsheet,
    Loader2,
    Play,
    Square,
    UploadCloud,
} from 'lucide-react';
import { apiFetch, appUrl, emitToast } from '@/lib/api';
import {
    parseImportDataset,
    type ClientParseResult,
    type ParsedImportError,
} from '@/lib/importParser';

interface BulkImportProps {
    batchUrl: string;
    treesAdminUrl: string;
}

const BATCH_SIZE = 200;

/**
 * BulkImportIsland — Importador Assíncrono em Lotes (AJAX 200 registros/chamada)
 * Suporta bases municipais de 10.000+ árvores sem estourar o timeout da hospedagem (InfinityFree)
 */
export default function BulkImportIsland({ batchUrl, treesAdminUrl }: BulkImportProps) {
    const cancelRef = useRef(false);

    const [fileName, setFileName] = useState<string | null>(null);
    const [parsed, setParsed] = useState<ClientParseResult | null>(null);
    const [createMissingSpecies, setCreateMissingSpecies] = useState(false);

    // Estado da importação em lotes
    const [running, setRunning] = useState(false);
    const [done, setDone] = useState(false);
    const [cancelled, setCancelled] = useState(false);
    const [currentBatch, setCurrentBatch] = useState(0);
    const [totalBatches, setTotalBatches] = useState(0);
    const [insertedTotal, setInsertedTotal] = useState(0);
    const [speciesCreatedTotal, setSpeciesCreatedTotal] = useState(0);
    const [serverErrors, setServerErrors] = useState<ParsedImportError[]>([]);

    const handleFileChange = async (e: React.ChangeEvent<HTMLInputElement>) => {
        const file = e.target.files?.[0];
        if (!file) return;

        if (file.size > 15 * 1024 * 1024) {
            emitToast('error', 'Arquivo excede o limite de 15 MB.');
            return;
        }

        setFileName(file.name);
        setDone(false);
        setCancelled(false);
        setInsertedTotal(0);
        setSpeciesCreatedTotal(0);
        setServerErrors([]);

        const text = await file.text();
        const result = parseImportDataset(text, file.name);
        setParsed(result);
    };

    const handleStartImport = async () => {
        if (!parsed || parsed.valid.length === 0 || running) return;

        cancelRef.current = false;
        setRunning(true);
        setDone(false);
        setCancelled(false);
        setInsertedTotal(0);
        setSpeciesCreatedTotal(0);
        setServerErrors([]);

        const batches = Math.ceil(parsed.valid.length / BATCH_SIZE);
        setTotalBatches(batches);
        setCurrentBatch(0);

        let accInserted = 0;
        let accSpecies = 0;
        const accErrors: ParsedImportError[] = [];

        try {
            for (let b = 0; b < batches; b++) {
                if (cancelRef.current) {
                    setCancelled(true);
                    break;
                }

                setCurrentBatch(b + 1);
                const slice = parsed.valid.slice(b * BATCH_SIZE, (b + 1) * BATCH_SIZE);
                const isLastBatch = b === batches - 1;

                const res = await apiFetch<{
                    success: boolean;
                    inserted: number;
                    species_created: number;
                    errors?: ParsedImportError[];
                    message?: string;
                }>(batchUrl, {
                    method: 'POST',
                    body: JSON.stringify({
                        rows: slice,
                        create_missing_species: createMissingSpecies,
                        is_last_batch: isLastBatch,
                    }),
                });

                if (res.success) {
                    accInserted += res.inserted || 0;
                    accSpecies += res.species_created || 0;
                    if (Array.isArray(res.errors) && res.errors.length > 0) {
                        accErrors.push(...res.errors);
                    }
                    setInsertedTotal(accInserted);
                    setSpeciesCreatedTotal(accSpecies);
                    setServerErrors([...accErrors]);
                } else {
                    accErrors.push({
                        line: b * BATCH_SIZE + 1,
                        message: res.message || `Falha ao gravar lote ${b + 1}.`,
                    });
                    setServerErrors([...accErrors]);
                    break;
                }
            }

            if (!cancelRef.current) {
                setDone(true);
                emitToast(
                    'success',
                    `Importação concluída: ${accInserted.toLocaleString('pt-BR')} árvore(s) adicionada(s)!`
                );
            } else {
                emitToast(
                    'info',
                    `Importação interrompida. ${accInserted.toLocaleString('pt-BR')} árvore(s) já haviam sido salvas.`
                );
            }
        } catch (err) {
            emitToast(
                'error',
                err instanceof Error ? err.message : 'Erro de conexão durante o envio dos lotes.'
            );
        } finally {
            setRunning(false);
        }
    };

    const progressPct =
        totalBatches > 0 ? Math.min(100, Math.round((currentBatch / totalBatches) * 100)) : 0;

    return (
        <div className="space-y-6">
            {/* Zona de Seleção de Arquivo (Parse Instantâneo Local) */}
            <div className="plate-card space-y-5 rounded-2xl p-6">
                <div>
                    <div className="mb-2 flex items-center justify-between gap-2">
                        <span className="text-xs font-semibold uppercase tracking-wider text-ink-600">
                            Importador Assíncrono em Lotes (até 25.000 árvores · 200/lote sem timeout)
                        </span>
                        {fileName && (
                            <span className="inline-flex items-center gap-1 rounded-full bg-canopy-50 px-2.5 py-0.5 font-mono text-[11px] font-semibold text-canopy-900">
                                <FileSpreadsheet className="h-3 w-3" />
                                {fileName}
                            </span>
                        )}
                    </div>

                    <label className="group flex cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed border-stone-line bg-canvas px-6 py-8 text-center transition-colors hover:border-canopy-500 hover:bg-canopy-50/30">
                        <UploadCloud className="h-9 w-9 text-canopy-700 transition-transform group-hover:-translate-y-0.5" />
                        <p className="mt-2.5 text-sm font-semibold text-ink-900">
                            Selecione um arquivo CSV (Excel `;` ou `,`) ou GeoJSON (QGIS)
                        </p>
                        <p className="mt-1 text-xs text-ink-500">
                            A validação (Dry-Run) acontece na hora no seu navegador — nada é gravado até você confirmar.
                        </p>
                        <input
                            type="file"
                            accept=".csv,.geojson,.json"
                            disabled={running}
                            onChange={handleFileChange}
                            className="sr-only"
                        />
                    </label>
                </div>

                <label className="flex items-start gap-2.5 rounded-xl border border-stone-line bg-canvas p-3.5 text-xs text-ink-700">
                    <input
                        type="checkbox"
                        checked={createMissingSpecies}
                        disabled={running}
                        onChange={(e) => setCreateMissingSpecies(e.target.checked)}
                        className="mt-0.5 rounded border-stone-line text-canopy-800 focus:ring-canopy-600"
                    />
                    <span>
                        <strong className="font-semibold text-ink-900">
                            Criar automaticamente espécies novas não encontradas no catálogo
                        </strong>
                        <span className="block text-ink-500">
                            Se desmarcado, espécies desconhecidas serão vinculadas como &ldquo;Não identificada&rdquo;.
                        </span>
                    </span>
                </label>

                {parsed && (
                    <div className="flex flex-wrap items-center gap-3">
                        <button
                            type="button"
                            onClick={handleStartImport}
                            disabled={running || parsed.valid.length === 0}
                            className="inline-flex items-center gap-2 rounded-xl bg-canopy-900 px-5 py-2.5 text-xs font-semibold text-canvas hover:bg-canopy-800 disabled:opacity-50"
                        >
                            {running ? (
                                <>
                                    <Loader2 className="h-4 w-4 animate-spin" />
                                    Importando lote {currentBatch} de {totalBatches}...
                                </>
                            ) : (
                                <>
                                    <Play className="h-3.5 w-3.5" />
                                    Importar {parsed.valid.length.toLocaleString('pt-BR')} árvore(s) em{' '}
                                    {Math.ceil(parsed.valid.length / BATCH_SIZE)} lote(s)
                                </>
                            )}
                        </button>

                        {running && (
                            <button
                                type="button"
                                onClick={() => {
                                    cancelRef.current = true;
                                }}
                                className="inline-flex items-center gap-1.5 rounded-xl border border-red-300 bg-red-50 px-4 py-2.5 text-xs font-semibold text-red-800 hover:bg-red-100"
                            >
                                <Square className="h-3.5 w-3.5" />
                                Cancelar próximo lote
                            </button>
                        )}
                    </div>
                )}
            </div>

            {/* Barra de Progresso em Tempo Real */}
            {(running || done || cancelled) && totalBatches > 0 && (
                <div className="plate-card space-y-3 rounded-2xl p-5">
                    <div className="flex flex-wrap items-center justify-between gap-2 text-xs">
                        <span className="flex items-center gap-2 font-semibold text-ink-900">
                            {done ? (
                                <CheckCircle2 className="h-4 w-4 text-status-healthy" />
                            ) : running ? (
                                <Loader2 className="h-4 w-4 animate-spin text-canopy-700" />
                            ) : (
                                <AlertTriangle className="h-4 w-4 text-amber-600" />
                            )}
                            {done
                                ? 'Importação concluída com sucesso!'
                                : running
                                  ? `Processando lote ${currentBatch} de ${totalBatches}...`
                                  : 'Importação interrompida pelo usuário.'}
                        </span>
                        <span className="font-mono font-bold text-canopy-900 tabular-nums">
                            {progressPct}% · {insertedTotal.toLocaleString('pt-BR')} inserida(s)
                            {speciesCreatedTotal > 0 ? ` · +${speciesCreatedTotal} espécie(s)` : ''}
                        </span>
                    </div>

                    <div className="h-2.5 w-full overflow-hidden rounded-full bg-linen">
                        <div
                            className="h-full rounded-full bg-canopy-700 transition-all duration-300"
                            style={{ width: `${progressPct}%` }}
                        />
                    </div>

                    {done && (
                        <div className="pt-1">
                            <a
                                href={treesAdminUrl || appUrl('admin/arvores')}
                                className="text-xs font-semibold text-canopy-800 underline"
                            >
                                Ver árvores importadas no painel →
                            </a>
                        </div>
                    )}
                </div>
            )}

            {/* Pré-visualização Instantânea (Dry-Run) */}
            {parsed && (
                <div className="space-y-4">
                    <div className="grid grid-cols-2 gap-4 sm:grid-cols-4">
                        <div className="plate-card rounded-2xl p-4">
                            <p className="text-[11px] font-bold uppercase tracking-wider text-ink-400">Formato</p>
                            <p className="mt-1 font-mono text-lg font-semibold uppercase text-ink-950">
                                {parsed.format}
                            </p>
                        </div>
                        <div className="plate-card rounded-2xl p-4">
                            <p className="text-[11px] font-bold uppercase tracking-wider text-ink-400">Linhas Lidas</p>
                            <p className="mt-1 font-mono text-lg font-semibold text-ink-950">
                                {parsed.totalRows.toLocaleString('pt-BR')}
                            </p>
                        </div>
                        <div className="plate-card rounded-2xl p-4">
                            <p className="text-[11px] font-bold uppercase tracking-wider text-ink-400">Válidas</p>
                            <p className="mt-1 font-mono text-lg font-semibold text-status-healthy">
                                {parsed.valid.length.toLocaleString('pt-BR')}
                            </p>
                        </div>
                        <div className="plate-card rounded-2xl p-4">
                            <p className="text-[11px] font-bold uppercase tracking-wider text-ink-400">Ignoradas</p>
                            <p className="mt-1 font-mono text-lg font-semibold text-status-risk">
                                {(parsed.errors.length + serverErrors.length).toLocaleString('pt-BR')}
                            </p>
                        </div>
                    </div>

                    {(parsed.errors.length > 0 || serverErrors.length > 0) && (
                        <div className="plate-card rounded-2xl p-5">
                            <h2 className="mb-3 font-display text-base font-semibold text-status-risk">
                                Ocorrências de validação ({parsed.errors.length + serverErrors.length})
                            </h2>
                            <ul className="max-h-44 space-y-1.5 overflow-y-auto text-xs text-ink-700">
                                {[...parsed.errors, ...serverErrors].slice(0, 30).map((err, i) => (
                                    <li key={i} className="rounded-lg bg-red-50/70 px-3 py-1.5">
                                        <strong className="font-mono">Linha {err.line}:</strong> {err.message}
                                    </li>
                                ))}
                            </ul>
                        </div>
                    )}

                    {parsed.valid.length > 0 && (
                        <div className="plate-card overflow-hidden rounded-2xl">
                            <div className="border-b border-stone-line bg-canvas px-5 py-3">
                                <h2 className="font-display text-base font-semibold text-ink-950">
                                    Pré-visualização (primeiras {Math.min(20, parsed.valid.length)} de{' '}
                                    {parsed.valid.length.toLocaleString('pt-BR')})
                                </h2>
                            </div>
                            <div className="overflow-x-auto">
                                <table className="w-full text-left text-xs">
                                    <thead className="border-b border-stone-line bg-canvas text-[10px] font-bold uppercase tracking-wider text-ink-500">
                                        <tr>
                                            <th className="px-4 py-2.5">Linha</th>
                                            <th className="px-4 py-2.5">Espécie</th>
                                            <th className="px-4 py-2.5">Status</th>
                                            <th className="px-4 py-2.5">Porte</th>
                                            <th className="px-4 py-2.5">Coordenadas</th>
                                            <th className="px-4 py-2.5">Endereço</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-stone-line">
                                        {parsed.valid.slice(0, 20).map((r) => (
                                            <tr key={r.line}>
                                                <td className="px-4 py-2.5 font-mono text-ink-400">#{r.line}</td>
                                                <td className="px-4 py-2.5 font-semibold text-ink-900">
                                                    {r.species_name || 'Não identificada'}
                                                </td>
                                                <td className="px-4 py-2.5 text-ink-700">
                                                    {r.status_name || 'Saudável'}
                                                </td>
                                                <td className="px-4 py-2.5 text-ink-600">{r.size || '—'}</td>
                                                <td className="px-4 py-2.5 font-mono text-[11px] text-ink-600">
                                                    {r.latitude.toFixed(5)}, {r.longitude.toFixed(5)}
                                                </td>
                                                <td className="max-w-xs truncate px-4 py-2.5 text-ink-600">
                                                    {r.address || '—'}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    )}
                </div>
            )}
        </div>
    );
}
