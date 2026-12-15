declare module 'qrcode' {
    export interface QRCodeToStringOptions {
        type?: 'svg' | 'utf8' | 'terminal';
        margin?: number;
        width?: number;
        errorCorrectionLevel?: 'L' | 'M' | 'Q' | 'H';
        color?: {
            dark?: string;
            light?: string;
        };
    }

    export interface QRCodeToDataURLOptions {
        margin?: number;
        width?: number;
        errorCorrectionLevel?: 'L' | 'M' | 'Q' | 'H';
        color?: {
            dark?: string;
            light?: string;
        };
    }

    export function toString(text: string, options?: QRCodeToStringOptions): Promise<string>;
    export function toDataURL(text: string, options?: QRCodeToDataURLOptions): Promise<string>;
}
