/**
 * Parser Client-Side de CSV (RFC 4180, ',' ou ';') e GeoJSON (RFC 7946) — Green Air v5.3
 * Valida arquivos grandes (até 25.000 árvores) instantaneamente no navegador antes de fatiar
 * em lotes assíncronos de 200 registros para /admin/importar/lote (zero timeout na InfinityFree).
 */

export interface ParsedImportRow {
    line: number;
    species_name: string;
    scientific_name: string;
    status_name: string;
    size: string;
    age_approx: string;
    latitude: number;
    longitude: number;
    address: string;
    observations: string;
}

export interface ParsedImportError {
    line: number;
    message: string;
}

export interface ClientParseResult {
    format: 'csv' | 'geojson';
    totalRows: number;
    valid: ParsedImportRow[];
    errors: ParsedImportError[];
}

const MAX_CLIENT_ROWS = 25000;

function normalizeKey(value: string): string {
    return value
        .trim()
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/[-_]+/g, ' ')
        .replace(/\s+/g, ' ');
}

function pickAlias(row: Record<string, string>, keys: string[]): string {
    for (const k of keys) {
        const val = row[k];
        if (val !== undefined && val.trim() !== '') {
            return val.trim();
        }
    }
    return '';
}

/**
 * Lê uma linha CSV respeitando aspas duplas e escapes ("")
 */
function parseCsvLine(line: string, delimiter: string): string[] {
    const out: string[] = [];
    let current = '';
    let inQuotes = false;

    for (let i = 0; i < line.length; i++) {
        const ch = line[i];
        if (inQuotes) {
            if (ch === '"' && line[i + 1] === '"') {
                current += '"';
                i++;
            } else if (ch === '"') {
                inQuotes = false;
            } else {
                current += ch;
            }
        } else if (ch === '"') {
            inQuotes = true;
        } else if (ch === delimiter) {
            out.push(current);
            current = '';
        } else {
            current += ch;
        }
    }
    out.push(current);
    return out;
}

function mapAndValidate(
    lineNum: number,
    rawMap: Record<string, string>,
    valid: ParsedImportRow[],
    errors: ParsedImportError[]
): void {
    const latStr = pickAlias(rawMap, ['latitude', 'lat', 'y']).replace(',', '.');
    const lngStr = pickAlias(rawMap, ['longitude', 'lng', 'lon', 'long', 'x']).replace(',', '.');

    const lat = Number(latStr);
    const lng = Number(lngStr);

    if (
        latStr === '' ||
        lngStr === '' ||
        !Number.isFinite(lat) ||
        !Number.isFinite(lng) ||
        lat < -90 ||
        lat > 90 ||
        lng < -180 ||
        lng > 180 ||
        (Math.abs(lat) < 0.00001 && Math.abs(lng) < 0.00001)
    ) {
        errors.push({
            line: lineNum,
            message: `Coordenadas ausentes ou inválidas (${latStr || '?'}, ${lngStr || '?'}).`,
        });
        return;
    }

    valid.push({
        line: lineNum,
        species_name: pickAlias(rawMap, ['especie', 'species', 'species name', 'nome popular', 'arvore', 'name']),
        scientific_name: pickAlias(rawMap, ['nome cientifico', 'scientific name', 'cientifico']),
        status_name: pickAlias(rawMap, ['status', 'estado', 'status name', 'conservacao', 'saude']),
        size: pickAlias(rawMap, ['porte', 'size', 'tamanho']),
        age_approx: pickAlias(rawMap, ['idade aprox', 'idade', 'age approx', 'age']),
        latitude: Number(lat.toFixed(8)),
        longitude: Number(lng.toFixed(8)),
        address: pickAlias(rawMap, ['endereco', 'address', 'logradouro', 'local', 'rua']),
        observations: pickAlias(rawMap, ['observacoes', 'observations', 'obs', 'notas', 'notes']),
    });
}

/**
 * Faz o parse completo do texto CSV ou GeoJSON localmente no navegador
 */
export function parseImportDataset(rawText: string, fileName: string): ClientParseResult {
    const clean = rawText.replace(/^\uFEFF/, '');
    const ext = fileName.split('.').pop()?.toLowerCase() || '';
    const isGeoJson = ext === 'geojson' || ext === 'json' || clean.trimStart().startsWith('{');

    const valid: ParsedImportRow[] = [];
    const errors: ParsedImportError[] = [];
    let totalRows = 0;

    if (isGeoJson) {
        let parsed: { features?: Array<{ geometry?: { type?: string; coordinates?: unknown[] }; properties?: Record<string, unknown> }> };
        try {
            parsed = JSON.parse(clean);
        } catch {
            return {
                format: 'geojson',
                totalRows: 0,
                valid: [],
                errors: [{ line: 1, message: 'Arquivo GeoJSON malformado (erro de sintaxe JSON).' }],
            };
        }

        const features = Array.isArray(parsed?.features) ? parsed.features : [];
        for (let i = 0; i < features.length; i++) {
            if (totalRows >= MAX_CLIENT_ROWS) {
                errors.push({
                    line: i + 1,
                    message: `Limite máximo de ${MAX_CLIENT_ROWS.toLocaleString('pt-BR')} árvores por arquivo atingido.`,
                });
                break;
            }
            totalRows++;

            const feat = features[i];
            const props = feat?.properties && typeof feat.properties === 'object' ? feat.properties : {};
            const normProps: Record<string, string> = {};
            for (const [k, v] of Object.entries(props)) {
                if (v !== null && v !== undefined && typeof v !== 'object') {
                    normProps[normalizeKey(k)] = String(v);
                }
            }

            if (
                feat?.geometry?.type === 'Point' &&
                Array.isArray(feat.geometry.coordinates) &&
                feat.geometry.coordinates.length >= 2
            ) {
                normProps['longitude'] = String(feat.geometry.coordinates[0]);
                normProps['latitude'] = String(feat.geometry.coordinates[1]);
            }

            mapAndValidate(i + 1, normProps, valid, errors);
        }

        return { format: 'geojson', totalRows, valid, errors };
    }

    // Parse CSV
    const lines = clean.split(/\r\n|\n|\r/);
    if (lines.length < 2) {
        return {
            format: 'csv',
            totalRows: 0,
            valid: [],
            errors: [{ line: 1, message: 'O arquivo CSV precisa de cabeçalho e ao menos uma linha de dados.' }],
        };
    }

    const headerLine = lines[0];
    const semiCount = (headerLine.match(/;/g) || []).length;
    const commaCount = (headerLine.match(/,/g) || []).length;
    const delimiter = semiCount >= commaCount ? ';' : ',';
    const headers = parseCsvLine(headerLine, delimiter).map(normalizeKey);

    for (let i = 1; i < lines.length; i++) {
        const line = lines[i].trim();
        if (!line) continue;

        if (totalRows >= MAX_CLIENT_ROWS) {
            errors.push({
                line: i + 1,
                message: `Limite máximo de ${MAX_CLIENT_ROWS.toLocaleString('pt-BR')} árvores por arquivo atingido.`,
            });
            break;
        }
        totalRows++;

        const cols = parseCsvLine(line, delimiter);
        const rowMap: Record<string, string> = {};
        headers.forEach((h, idx) => {
            if (h) rowMap[h] = cols[idx] ?? '';
        });

        mapAndValidate(i + 1, rowMap, valid, errors);
    }

    return { format: 'csv', totalRows, valid, errors };
}
