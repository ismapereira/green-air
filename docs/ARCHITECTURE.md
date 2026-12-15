# Arquitetura — Green Air v5.4

## Visão Geral (Arquitetura Híbrida PHP 8.2 + Ilhas React 19 / TypeScript)

O Green Air v4.0 adota uma arquitetura híbrida que combina **renderização server-side em PHP 8.2 MVC** com **Ilhas Interativas em React 19 + TypeScript** compiladas pelo Vite 6:

- **PHP entrega a casca HTML rápida, SEO-friendly, autenticação de sessão e segurança CSRF.**
- **Ilhas React 19 (`resources/ts/islands/*`)** são montadas sob demanda via `data-island` + `React.lazy`, garantindo code-splitting real (o Leaflet só é baixado em páginas de mapa; o Chart.js só carrega em Estatísticas) e eliminando conflitos de navegação SPA.
- **API REST JSON interna (`/api/*`)** atende simultaneamente às Ilhas React e ao consumo público de Dados Abertos.

```text
Cliente HTTP
   │
   ▼
public/index.php (Front Controller + Security Headers)
   │
   ▼
GreenAir\Core\App
   ├── Router (GET/POST/PUT/PATCH/DELETE + CSRF automático em mutações)
   ├── Middleware Pipeline (CsrfMiddleware → AuthMiddleware → VerifiedMiddleware → AdminMiddleware → RateLimitMiddleware)
   └── Controller (Web MVC, API JSON, OAuth 2.0, SEO/Sitemap, PWA Manifest/SW)
          ├── Models (PDO Prepared Statements + Soft-Delete + TreeHistory + TreeFollower + EmailVerification + PasswordReset SHA-256)
          ├── Services (AuthService, GoogleAuthService, RateLimitService, AuditService, MigrationService, SystemDiagnosticsService, ImportService, ClimateService, SpeciesIdentificationService, SpeciesCuratorService, BotanicalGuideService, StatsService + CacheService, BadgeService, ExportService, MailService HTTP/SMTP, UploadService GD/WebP)
          └── Views PHP (layout/base.php ou layout/admin.php)
                 ├── Vite::headTags() / Vite::scriptTags() via manifest.json
                 └── island('nome', $props) → Hidratação React 19 + TypeScript
```

---

## Componentes do Core PHP (`src/Core/`)

| Arquivo | Responsabilidade |
| :--- | :--- |
| `App.php` | Bootstrap, carregamento de rotas, execução de middlewares e tratamento 404 (HTML ou JSON). |
| `Router.php` | Match de rotas dinâmicas (`{id}`), agrupamento por prefixo e injeção automática de `CsrfMiddleware` em verbos de mutação. |
| `Request.php` | Abstração de superglobals com separação explícita `query()` (GET) vs `input()` (POST/JSON body), method override (`_method`) e detecção `wantsJson()`. |
| `Response.php` | Helpers `json()`, `redirect()` (protegido contra open-redirect), `download()` (CSV/GeoJSON) e `error()`. |
| `Validator.php` | Validação fluente reutilizável: e-mail, comprimentos UTF-8, faixas geográficas (`lat ∈ [-90, 90]`, `lng ∈ [-180, 180]`) e integridade referencial (`existsInTable` com allowlist). |
| `Vite.php` | Integração com `public/assets/build/.vite/manifest.json` (produção com cache-busting) e modo HMR opcional (`VITE_DEV_SERVER=true`). |

---

## Arquitetura Frontend (`resources/ts/`)

- `resources/ts/main.tsx`: Engine de hidratação com `React.lazy`, `Suspense` e `IslandErrorBoundary` isolado por componente.
- `resources/ts/lib/api.ts`: Cliente HTTP `apiFetch()` que injeta `X-CSRF-TOKEN` e resolve `BASE_URL` automaticamente, além de helpers de geocodificação direta/reversa via Nominatim.
- `resources/ts/lib/mapTiles.ts`: Configuração centralizada de camadas cartográficas 100% gratuitas sem chave de API (**Atlas Claro OSM Editorial**, **Cartográfico Esri** e **Satélite Esri**).
- `resources/ts/lib/heatmapLayer.ts`: Camada nativa HTML5 Canvas de Mapa de Calor (*Heatmap*) para Leaflet, sem dependências CJS legadas.
- `resources/ts/lib/exif.ts`: Parser binário EXIF APP1/TIFF client-side (zero dependências) para extrair GPS de fotografias JPEG de campo antes da compressão.
- `resources/ts/lib/offlineQueue.ts`: Fila persistente em IndexedDB (`green-air-field-v1`) para Modo Campo Offline-First com sincronização automática.
- `resources/ts/lib/importParser.ts`: Parser client-side RFC-4180 CSV (`;` / `,`, UTF-8 BOM) e GeoJSON RFC 7946 para fatiamento de grandes inventários (até 25.000 linhas) em lotes de 200 registros.
- `resources/ts/lib/notificationGroups.ts`: Utilitário puro de agrupamento visual de notificações não lidas do mesmo tipo (usado em `NotificationsIsland` e no popover do sino da `NavbarIsland`).
- `resources/ts/lib/theme.ts`: Controle do Modo Escuro Editorial (*Floresta Noturna*) com persistência em `localStorage` e evento global para gráficos.
- `resources/ts/lib/socialCardCanvas.ts`: Renderizador HTML5 Canvas client-side para Cards Sociais Stories (`9:16`) e Feed (`1:1`) com QR Code embutido.
- `resources/ts/components/BeforeAfterSlider.tsx`: Comparador fotográfico interativo "Antes & Depois" com arraste por ponteiro/toque/teclado e seletor de datas históricas.
- `resources/ts/types/index.ts`: Contratos TypeScript estritos espelhando os payloads do backend PHP.
- `resources/ts/islands/`:
  - `NavbarIsland.tsx` — Navegação editorial, popover de notificações AJAX e dropdown de conta.
  - `ToastHostIsland.tsx` — Flash messages e toasts globais.
  - `HomeCountersIsland.tsx` — Telemetria animada na Homepage.
  - `MapExplorerIsland.tsx` — Mapa Leaflet + MarkerCluster com marcadores por status, troca Atlas/Satélite/OSM, busca + geocoding, GPS e drawer de detalhes.
  - `TreeFormIsland.tsx` — Estúdio de cadastro/edição com mapa, geocoding reverso, dropzone com compressão client-side e busca de espécie.
  - `TreeDetailIsland.tsx` — Mini-mapa interativo, lightbox fotográfico, comparador Antes & Depois (`BeforeAfterSlider`), linha do tempo fitossanitária, botão Apadrinhar/Acompanhar e envio AJAX de sugestões.
  - `BotanicalPlateIsland.tsx` — Estúdio de placa botânica imprimível com QR Code vetorial SVG gerado offline (`qrcode`).
  - `BulkImportIsland.tsx` — Importador assíncrono em lotes AJAX (200 árvores/lote) com dry-run imediato, barra de progresso e cancelamento seguro.
  - `SocialCardIsland.tsx` — Modal gerador de Cards Compartilháveis PNG `1080px` (Stories/Feed) via Canvas + Web Share API.
  - `AnalyticsIsland.tsx` — Gráficos Chart.js 4, painel de impacto ecológico e central de dados abertos.
  - `NotificationsIsland.tsx` — Central de notificações com leitura em tempo real.
  - `ConfirmActionIsland.tsx` — Modal acessível de confirmação para ações destrutivas.

---

## Segurança por Padrão

1. **CSRF:** `Router` aplica `CsrfMiddleware` automaticamente em todo `POST`/`PUT`/`PATCH`/`DELETE`, validando `_csrf` ou header `X-CSRF-TOKEN` via `hash_equals()`.
2. **SQL Injection:** 100% PDO Prepared Statements (`ATTR_EMULATE_PREPARES = false`) + allowlist regex em `Model::sanitizeIdentifier()` e `Validator::existsInTable()`.
3. **XSS:** Helper `e()` obrigatório em saídas HTML e serialização `island()` com flags `JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT`.
4. **CSV Injection:** `ExportService::safeCsvCell()` neutraliza células iniciadas por `=`, `+`, `-`, `@`.
5. **Upload Seguro, Sanitização EXIF e WebP:** `UploadService` valida MIME real via `finfo`, corrige rotação EXIF antes de reencodar via PHP GD (eliminando 100% dos metadados privados EXIF/IPTC/XMP e possíveis payloads) e gera thumbnails WebP de `400px` em `uploads/trees/thumbs/`.
6. **Rate Limiting Atômico em Janela Deslizante:** `RateLimitService` usa bloqueio exclusivo `flock()` (`attempt()`), coleta de lixo probabilística (`purgeExpired()`) e chaves hasheadas em SHA-256 em `storage/cache/ratelimit/`, acoplado ao `RateLimitMiddleware` parametrizável (`rate:<bucket>,<max>,<window>[,ip|user]`).
7. **Governança, Soft-Delete e Auditoria:** `AuditService` grava ações críticas em `audit_logs` (`/admin/auditoria`), e `Tree::softDelete()` arquiva exclusões em lixeira com restauração reversível.
