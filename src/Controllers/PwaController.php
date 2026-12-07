<?php
namespace GreenAir\Controllers;

use GreenAir\Core\Request;

/**
 * PwaController — Serve /manifest.webmanifest e /sw.js dinamicamente com suporte a subdiretórios (XAMPP/LAMP)
 * Habilita instalação do Green Air na tela inicial (PWA) e cache offline para Modo Campo
 *
 * @package GreenAir\Controllers
 */
class PwaController extends Controller
{
    /**
     * Web App Manifest (instalável no celular e desktop)
     */
    public function manifest(Request $request): void
    {
        $iconSvg = "data:image/svg+xml," . rawurlencode(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">'
            . '<rect width="512" height="512" rx="112" fill="#143627"/>'
            . '<path d="M256 400v-80m0 0c-64 0-104-42-104-96 0-54 43-104 104-120 61 16 104 66 104 120 0 54-40 96-104 96Z" '
            . 'fill="none" stroke="#EEF6F1" stroke-width="28" stroke-linecap="round" stroke-linejoin="round"/>'
            . '</svg>'
        );

        $manifest = [
            'name'             => 'Green Air — Atlas de Árvores Urbanas',
            'short_name'       => 'Green Air',
            'description'      => 'Plataforma open-source de georreferenciamento, catalogação botânica e monitoramento colaborativo de árvores urbanas.',
            'lang'             => 'pt-BR',
            'start_url'        => BASE_URL,
            'scope'            => BASE_URL,
            'display'          => 'standalone',
            'orientation'      => 'portrait-primary',
            'background_color' => '#F9F8F4',
            'theme_color'      => '#143627',
            'categories'       => ['education', 'navigation', 'utilities'],
            'icons'            => [
                [
                    'src'     => $iconSvg,
                    'sizes'   => 'any',
                    'type'    => 'image/svg+xml',
                    'purpose' => 'any maskable',
                ],
            ],
            'shortcuts'        => [
                [
                    'name'       => 'Explorar Mapa',
                    'short_name' => 'Mapa',
                    'url'        => url('mapa'),
                ],
                [
                    'name'       => 'Catalogar Árvore',
                    'short_name' => 'Catalogar',
                    'url'        => url('cadastrar-arvore'),
                ],
                [
                    'name'       => 'Estatísticas & Dados',
                    'short_name' => 'Dados',
                    'url'        => url('estatisticas'),
                ],
            ],
        ];

        header('Content-Type: application/manifest+json; charset=utf-8');
        header('Cache-Control: public, max-age=3600');
        echo json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        exit;
    }

    /**
     * Service Worker leve para cache de assets Vite (stale-while-revalidate) e navegação resiliente offline
     */
    public function serviceWorker(Request $request): void
    {
        $base = BASE_URL;
        $scopePath = (BASE_PATH !== '' ? BASE_PATH : '') . '/';

        header('Content-Type: application/javascript; charset=utf-8');
        header('Cache-Control: no-cache, no-store, must-revalidate');
        header('Service-Worker-Allowed: ' . $scopePath);

        echo <<<JS
/* Green Air v5.0 — Service Worker Modo Campo Offline-First */
const CACHE_NAME = 'green-air-v5-shell';
const BASE_URL = '{$base}';

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) =>
            cache.addAll([BASE_URL, BASE_URL + 'mapa', BASE_URL + 'cadastrar-arvore']).catch(() => undefined)
        )
    );
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) =>
            Promise.all(keys.filter((k) => k !== CACHE_NAME).map((k) => caches.delete(k)))
        )
    );
    self.clients.claim();
});

self.addEventListener('fetch', (event) => {
    const req = event.request;
    if (req.method !== 'GET') return;

    const url = new URL(req.url);
    if (url.origin !== self.location.origin) return;

    // Nunca armazena em cache painel admin, logout ou APIs dinâmicas sensíveis
    if (url.pathname.includes('/admin') || url.pathname.includes('/logout') || url.pathname.includes('/api/')) {
        return;
    }

    // Assets compilados pelo Vite: Cache-First com revalidação silenciosa
    if (url.pathname.includes('/assets/build/')) {
        event.respondWith(
            caches.match(req).then((cached) => {
                const network = fetch(req).then((res) => {
                    if (res && res.ok) {
                        const clone = res.clone();
                        caches.open(CACHE_NAME).then((c) => c.put(req, clone));
                    }
                    return res;
                }).catch(() => cached);
                return cached || network;
            })
        );
        return;
    }

    // Páginas HTML: Network-First com fallback para versão em cache offline
    if (req.mode === 'navigate') {
        event.respondWith(
            fetch(req)
                .then((res) => {
                    if (res && res.ok) {
                        const clone = res.clone();
                        caches.open(CACHE_NAME).then((c) => c.put(req, clone));
                    }
                    return res;
                })
                .catch(() => caches.match(req).then((cached) => cached || caches.match(BASE_URL)))
        );
    }
});
JS;
        exit;
    }
}
