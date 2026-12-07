/**
 * Leitor EXIF GPS Client-Side (Zero Dependências) — Green Air v5.0
 * Extrai coordenadas GPS diretamente do cabeçalho APP1/TIFF de fotos JPEG tiradas em campo
 * antes da compressão em canvas (que remove metadados EXIF por privacidade).
 */

export interface ExifGpsCoords {
    latitude: number;
    longitude: number;
}

function readAscii(view: DataView, start: number, length: number): string {
    let out = '';
    for (let i = 0; i < length; i++) {
        if (start + i >= view.byteLength) break;
        const code = view.getUint8(start + i);
        if (code === 0) break;
        out += String.fromCharCode(code);
    }
    return out;
}

function readRational(view: DataView, offset: number, littleEndian: boolean): number {
    if (offset + 8 > view.byteLength) return 0;
    const num = view.getUint32(offset, littleEndian);
    const den = view.getUint32(offset + 4, littleEndian);
    return den === 0 ? 0 : num / den;
}

function dmsToDecimal(deg: number, min: number, sec: number, ref: string): number {
    let value = deg + min / 60 + sec / 3600;
    if (ref === 'S' || ref === 'W') {
        value = -Math.abs(value);
    }
    return value;
}

/**
 * Extrai latitude e longitude decimais de um arquivo JPEG contendo tags EXIF GPS.
 * Retorna `null` caso a imagem não seja JPEG ou não contenha geolocalização EXIF.
 */
export async function extractExifGps(file: File): Promise<ExifGpsCoords | null> {
    if (!file || (file.type && file.type !== 'image/jpeg' && file.type !== 'image/jpg')) {
        return null;
    }

    try {
        // Lê apenas os primeiros 128 KB (suficiente para cabeçalhos EXIF APP1)
        const slice = file.slice(0, 131072);
        const buffer = await slice.arrayBuffer();
        const view = new DataView(buffer);

        // Verifica assinatura SOI JPEG (0xFFD8)
        if (view.byteLength < 12 || view.getUint16(0, false) !== 0xffd8) {
            return null;
        }

        let offset = 2;
        while (offset + 4 < view.byteLength) {
            if (view.getUint8(offset) !== 0xff) break;
            const marker = view.getUint8(offset + 1);
            offset += 2;

            // Fim dos cabeçalhos antes dos dados da imagem (SOS)
            if (marker === 0xda || marker === 0xd9) break;

            const segmentLength = view.getUint16(offset, false);
            if (segmentLength < 2 || offset + segmentLength > view.byteLength) break;

            // Segmento APP1 (0xE1) iniciando com "Exif\0\0"
            if (marker === 0xe1 && readAscii(view, offset + 2, 4) === 'Exif') {
                const tiffStart = offset + 8;
                if (tiffStart + 8 > view.byteLength) return null;

                const byteOrder = view.getUint16(tiffStart, false);
                const littleEndian = byteOrder === 0x4949; // 'II'
                if (!littleEndian && byteOrder !== 0x4d4d) return null; // 'MM'

                const firstIfdOffset = view.getUint32(tiffStart + 4, littleEndian);
                const ifd0Start = tiffStart + firstIfdOffset;
                if (ifd0Start + 2 > view.byteLength) return null;

                // Procura tag 0x8825 (GPSInfoIFDPointer) no IFD0
                const entries = view.getUint16(ifd0Start, littleEndian);
                let gpsIfdOffset: number | null = null;

                for (let i = 0; i < entries; i++) {
                    const entryOffset = ifd0Start + 2 + i * 12;
                    if (entryOffset + 12 > view.byteLength) break;
                    const tag = view.getUint16(entryOffset, littleEndian);
                    if (tag === 0x8825) {
                        gpsIfdOffset = tiffStart + view.getUint32(entryOffset + 8, littleEndian);
                        break;
                    }
                }

                if (gpsIfdOffset === null || gpsIfdOffset + 2 > view.byteLength) {
                    return null;
                }

                const gpsEntries = view.getUint16(gpsIfdOffset, littleEndian);
                let latRef = 'N';
                let lngRef = 'E';
                let latDms: [number, number, number] | null = null;
                let lngDms: [number, number, number] | null = null;

                for (let i = 0; i < gpsEntries; i++) {
                    const entryOffset = gpsIfdOffset + 2 + i * 12;
                    if (entryOffset + 12 > view.byteLength) break;
                    const tag = view.getUint16(entryOffset, littleEndian);

                    if (tag === 0x0001) {
                        // GPSLatitudeRef ('N' ou 'S')
                        latRef = readAscii(view, entryOffset + 8, 2).toUpperCase();
                    } else if (tag === 0x0003) {
                        // GPSLongitudeRef ('E' ou 'W')
                        lngRef = readAscii(view, entryOffset + 8, 2).toUpperCase();
                    } else if (tag === 0x0002 || tag === 0x0004) {
                        // 3 valores RATIONAL (graus, minutos, segundos)
                        const valueOffset = tiffStart + view.getUint32(entryOffset + 8, littleEndian);
                        if (valueOffset + 24 <= view.byteLength) {
                            const d = readRational(view, valueOffset, littleEndian);
                            const m = readRational(view, valueOffset + 8, littleEndian);
                            const s = readRational(view, valueOffset + 16, littleEndian);
                            if (tag === 0x0002) latDms = [d, m, s];
                            if (tag === 0x0004) lngDms = [d, m, s];
                        }
                    }
                }

                if (latDms && lngDms) {
                    const latitude = dmsToDecimal(latDms[0], latDms[1], latDms[2], latRef);
                    const longitude = dmsToDecimal(lngDms[0], lngDms[1], lngDms[2], lngRef);

                    if (
                        Number.isFinite(latitude) &&
                        Number.isFinite(longitude) &&
                        latitude >= -90 &&
                        latitude <= 90 &&
                        longitude >= -180 &&
                        longitude <= 180 &&
                        !(Math.abs(latitude) < 0.0001 && Math.abs(longitude) < 0.0001)
                    ) {
                        return { latitude, longitude };
                    }
                }
                return null;
            }

            offset += segmentLength;
        }
    } catch {
        // Imagem sem EXIF válido ou formato incompatível
    }

    return null;
}
