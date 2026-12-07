import L from 'leaflet';

/**
 * CanvasHeatmapLayer — Camada nativa de Mapa de Calor (Heatmap) para Leaflet em TypeScript
 * Zero dependências legadas CJS: usa HTML5 Canvas com gradientes radiais e LUT cromática botânica/térmica.
 * Permite visualizar densidade de arborização vs. desertos verdes e focos de risco.
 */

export type HeatPoint = [number, number, number?]; // [lat, lng, intensity 0..1]

export interface HeatmapOptions {
    radius?: number;
    blur?: number;
    maxOpacity?: number;
}

/**
 * Gera tabela de lookup (256 entradas RGBA) do verde mata ao terracota/alerta
 */
function buildPaletteLut(): Uint8ClampedArray {
    const canvas = document.createElement('canvas');
    canvas.width = 256;
    canvas.height = 1;
    const ctx = canvas.getContext('2d');
    if (!ctx) return new Uint8ClampedArray(256 * 4);

    const grad = ctx.createLinearGradient(0, 0, 256, 0);
    grad.addColorStop(0.0, 'rgba(20, 54, 39, 0)');
    grad.addColorStop(0.22, 'rgba(30, 127, 78, 0.55)');
    grad.addColorStop(0.5, 'rgba(87, 163, 123, 0.72)');
    grad.addColorStop(0.75, 'rgba(201, 122, 22, 0.85)');
    grad.addColorStop(1.0, 'rgba(196, 62, 62, 0.94)');

    ctx.fillStyle = grad;
    ctx.fillRect(0, 0, 256, 1);
    return ctx.getImageData(0, 0, 256, 1).data;
}

export class CanvasHeatmapLayer extends L.Layer {
    private canvas: HTMLCanvasElement | null = null;
    private points: HeatPoint[] = [];
    private radius: number;
    private blur: number;
    private maxOpacity: number;
    private paletteLut: Uint8ClampedArray;
    private stampCanvas: HTMLCanvasElement;

    constructor(points: HeatPoint[] = [], options: HeatmapOptions = {}) {
        super();
        this.points = points;
        this.radius = options.radius ?? 26;
        this.blur = options.blur ?? 18;
        this.maxOpacity = options.maxOpacity ?? 0.85;
        this.paletteLut = buildPaletteLut();
        this.stampCanvas = this.createRadialStamp(this.radius, this.blur);
    }

    public setLatLngs(points: HeatPoint[]): this {
        this.points = points;
        this.redraw();
        return this;
    }

    public onAdd(map: L.Map): this {
        const pane = map.getPane('overlayPane');
        if (!pane) return this;

        const canvas = L.DomUtil.create('canvas', 'leaflet-heatmap-layer leaflet-zoom-animated');
        canvas.style.pointerEvents = 'none';
        canvas.style.position = 'absolute';
        pane.appendChild(canvas);
        this.canvas = canvas;

        map.on('moveend zoomend resize', this.redraw, this);
        this.redraw();
        return this;
    }

    public onRemove(map: L.Map): this {
        map.off('moveend zoomend resize', this.redraw, this);
        if (this.canvas && this.canvas.parentNode) {
            this.canvas.parentNode.removeChild(this.canvas);
        }
        this.canvas = null;
        return this;
    }

    public redraw(): void {
        const map = this._map;
        const canvas = this.canvas;
        if (!map || !canvas) return;

        const size = map.getSize();
        const topLeft = map.containerPointToLayerPoint([0, 0]);
        L.DomUtil.setPosition(canvas, topLeft);

        if (canvas.width !== size.x || canvas.height !== size.y) {
            canvas.width = size.x;
            canvas.height = size.y;
        }

        const ctx = canvas.getContext('2d', { willReadFrequently: true });
        if (!ctx) return;
        ctx.clearRect(0, 0, size.x, size.y);

        if (this.points.length === 0 || size.x === 0 || size.y === 0) return;

        const half = this.stampCanvas.width / 2;
        const pad = half + 10;

        // 1. Acumula intensidades no canal alfa usando carimbo radial pré-renderizado
        for (let i = 0; i < this.points.length; i++) {
            const [lat, lng, intensity = 0.65] = this.points[i];
            const pt = map.latLngToContainerPoint([lat, lng]);
            if (pt.x < -pad || pt.y < -pad || pt.x > size.x + pad || pt.y > size.y + pad) {
                continue;
            }
            ctx.globalAlpha = Math.max(0.15, Math.min(1, intensity));
            ctx.drawImage(this.stampCanvas, pt.x - half, pt.y - half);
        }

        // 2. Coloriza cada pixel pelo alfa acumulado usando a paleta botânica/térmica
        const imgData = ctx.getImageData(0, 0, size.x, size.y);
        const data = imgData.data;
        const lut = this.paletteLut;

        for (let i = 0; i < data.length; i += 4) {
            const alpha = data[i + 3];
            if (alpha === 0) continue;
            const lutIdx = alpha * 4;
            data[i]     = lut[lutIdx];
            data[i + 1] = lut[lutIdx + 1];
            data[i + 2] = lut[lutIdx + 2];
            data[i + 3] = Math.round(lut[lutIdx + 3] * this.maxOpacity);
        }

        ctx.putImageData(imgData, 0, 0);
    }

    private createRadialStamp(radius: number, blur: number): HTMLCanvasElement {
        const total = radius + blur;
        const stamp = document.createElement('canvas');
        stamp.width = total * 2;
        stamp.height = total * 2;
        const ctx = stamp.getContext('2d');
        if (!ctx) return stamp;

        const grad = ctx.createRadialGradient(total, total, 0, total, total, total);
        grad.addColorStop(0, 'rgba(0, 0, 0, 1)');
        grad.addColorStop(0.55, 'rgba(0, 0, 0, 0.45)');
        grad.addColorStop(1, 'rgba(0, 0, 0, 0)');

        ctx.fillStyle = grad;
        ctx.fillRect(0, 0, stamp.width, stamp.height);
        return stamp;
    }
}
