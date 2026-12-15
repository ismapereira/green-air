# Changelog — Green Air

Todas as mudanças notáveis do projeto são documentadas neste arquivo.

O formato é baseado no [Keep a Changelog](https://keepachangelog.com/pt-BR/1.0.0/).

## [5.4.0] — 2026-12-15

### Enciclopédia Botânica, Card Social Stories/Feed, Central de Alertas, Comparativo por Bairros, Cache IA e Floresta Noturna

#### Adicionado
- **Enciclopédia / Guia Interativo de Espécies (`/especies` e `/especie/{id}`):** `BotanicalGuideService` (fichas botânicas curadas de origem nativa/exótica, família, floração, calçadas e benefícios ecológicos + fallback dinâmico), `TreeSpecies::catalogWithStats()` / `findWithDetails()`, `SpeciesController`, views editoriais e suporte automático a `?species_id=` e `?risk_only=1` na URL do `MapExplorerIsland` + inclusão de `/especies` no `/sitemap.xml`.
- **Gerador de Card Compartilhável Social (Stories 9:16 & Feed 1:1):** `resources/ts/lib/socialCardCanvas.ts` e ilha lazy-loaded `SocialCardIsland.tsx` gerando artes PNG `1080px` 100% no navegador via HTML5 Canvas com QR Code real embutido (`qrcode`), download em 1 clique e compartilhamento nativo Web Share API nas fichas `/arvore/{id}` e `/guardiao/{id}`.
- **Central de Alertas & Manejo Fitossanitário (`/admin/alertas`):** `AdminAlertsController` e view operacional com KPIs clicáveis (*Risco de Queda*, *Doente*, *Poda*), último marco do prontuário sem queries N+1, registro rápido de protocolos técnicos (*Vistoria agendada*, *Poda realizada*, *Tratamento*, *Marcar como Saudável*) gravando em `tree_history`, `audit_logs` e notificando autor/seguidores, além de exportação `GET /admin/alertas/exportar` em CSV UTF-8 seguro para secretarias municipais.
- **Comparativo entre Bairros / Regiões (`/estatisticas` e `/api/estatisticas`):** `StatsService::extractRegionFromAddress()` e `getNeighborhoodComparison()` agregando endereços Nominatim/manuais por bairro/região com ranking visual de arborização, taxa de saúde (%) e focos de risco/atenção, com links diretos para o catálogo e boletim filtrado por região.
- **Otimização da IA Botânica (Cache SHA-256 + Miniatura 800px):** `SpeciesIdentificationService::identify()` agora cacheia resultados válidos por `sha256_file` durante 10 min (evitando gasto duplicado de cota na mesma foto), enquanto `TreeFormIsland.tsx` envia uma cópia auxiliar leve de `800px` para `/api/especies/identificar` mantendo a imagem oficial de `1600px` para o cadastro.
- **Modo Escuro Editorial ("Floresta Noturna"):** tokens semânticos em `resources/css/app.css` para `html.dark` (incluindo filtro noturno dos tiles do Leaflet e recalibração dinâmica dos gráficos Chart.js em `AnalyticsIsland.tsx`), inicialização FOUC-free em `base.php` e `admin.php`, `resources/ts/lib/theme.ts` e botão de alternância Claro/Escuro na `NavbarIsland` e no header administrativo.
- **Novos Testes Unitários (`tests/Unit/V54FeaturesTest.php`):** cobertura de `BotanicalGuideService`, extração e agregação de bairros em `StatsService`, cache `SHA-256` em `SpeciesIdentificationService` e segurança das rotas v5.4.

---

## [5.3.0] — 2026-12-10

### Selos de Conta & Avatar Google, Importador Assíncrono em Lotes, Comparador Antes & Depois e Hardening da IA Botânica

#### Adicionado
- **Selos de Segurança no `/perfil` & Sincronização do Avatar Google:** `DashboardController` e `resources/views/dashboard/profile.php` exibem agora o card **"Segurança da Conta"** com selos de status de **E-mail Verificado** (com botão inline de reenvio) e **Google OAuth Vinculado**; `GoogleAuthService::normalizeUserInfo()` valida URLs de avatar com allowlist HTTPS `googleusercontent.com` (proteção anti-SSRF) e `AuthService::maybeSyncGoogleAvatar()` baixa e sanitiza automaticamente a foto de perfil via PHP GD no primeiro acesso Google.
- **Importador Assíncrono em Lotes AJAX (`200 árvores/lote`):** nova ilha React `resources/ts/islands/BulkImportIsland.tsx` + parser client-side CSV/GeoJSON `resources/ts/lib/importParser.ts` (suporta até 25.000 linhas sem timeout PHP na InfinityFree), barra de progresso em tempo real, botão cancelar e novo endpoint `POST /admin/importar/lote` (`AdminImportController::processBatch`, `ImportService::parseBatchRows()`), mantendo o envio server-side clássico como fallback colapsável.
- **Comparador Fotográfico Interativo "Antes & Depois" (`/arvore/{id}`):** novo componente reutilizável `resources/ts/components/BeforeAfterSlider.tsx` integrado em `TreeDetailIsland.tsx`, com divisória arrastável (mouse, toque e teclado), seletores de datas quando há 3+ fotos históricas e preservação automática da foto original em `TreeCrudController::update()` para árvores anteriores à v5.0.
- **Fluxo Curado de Novas Espécies Sugeridas pela IA (`SpeciesCuratorService` + `Notification::notifyAdmins()`):** quando a IA sugere uma espécie ainda ausente no catálogo local (`tree_species`), clicar na sugestão no `TreeFormIsland` seleciona automaticamente *"Não identificada"*, anota a espécie nas observações, envia automaticamente uma solicitação `category = 'species'` para `/admin/sugestoes` e **notifica automaticamente administradores e moderadores** no sino da navbar (`type = 'species_proposal'`). Na Central de Moderação, o administrador vê link direto para a foto da árvore, campos editáveis de nome popular/científico, **aprovação em 1 clique** (`POST /admin/sugestoes/{id}/aprovar-especie`) e **aprovação em lote opcional** para re-vincular todas as outras propostas pendentes da mesma espécie (por nome popular ou científico normalizado), gravando no `tree_history` e notificando todos os autores e seguidores.
- **Agrupamento Visual de Notificações & Debounce no Sino (`notificationGroups.ts`, `POST /api/notificacoes/ler-tipo`):** rajadas de 2+ notificações não lidas do mesmo tipo agora são consolidadas em cards expansíveis tanto na central `/notificacoes` (com toggle *"Agrupar similares"* e botão *"Ler grupo"* em 1 clique) quanto no popover da `NavbarIsland` (com refresh sob demanda protegido por debounce/cooldown de 8 s e debounce de 180 ms na sincronização de eventos).
- **Índice Composto de Moderação (`database/migrations/2026_12_15_v5_3_community_index.sql` + `MigrationService`):** cria de forma idempotente `idx_community_cat_status ON community_suggestions (category, status)` — aplicável via `php database/migrate.php` ou em 1 clique no `/admin/sistema`.

#### Corrigido & Melhorado
- **Correção na Moderação Comunitária (`AdminSuggestionsController::updateStatus`):** removido trecho indevido que referenciava variável inexistente `$item['tree_id']` ao atualizar sugestões comunitárias.
- **Hardening da IA de Espécies por Foto (`src/Services/SpeciesIdentificationService.php`):** atualizado modelo padrão Gemini Vision para `gemini-2.5-flash` (configurável via `GEMINI_MODEL` no `.env` com fallback automático para `gemini-2.0-flash` em HTTP 404), adicionado `parseGeminiJsonText()` tolerante a cercas markdown ````json`, corrigida extensão multipart no Pl@ntNet conforme MIME real (`extensionForMime`), adicionadas mensagens claras de diagnóstico (HTTP 401/403, 429, rede/SSL) e log sanitizado sem exposição de chaves em `storage/logs/species_ai.log`.
- **Cobertura de Testes Unitários Expandida:** novos casos em `tests/Unit/SpeciesCuratorServiceTest.php`, `tests/Unit/ImportAndSystemTest.php`, `tests/Unit/SpeciesIdentificationServiceTest.php` e `tests/Unit/OAuthAndMailDriversTest.php` cobrindo curadoria de novas espécies IA, lotes JSON assíncronos, parsing markdown Gemini/MIME e allowlist anti-SSRF do avatar Google.

---

## [5.2.0] — 2026-12-07

### Login Social Google OAuth 2.0, Verificação de E-mail & Drivers HTTP Brevo/Resend

#### Adicionado
- **E-mail Transacional via API HTTP (`src/Services/MailService.php`):** suporte nativo a **Brevo API v3** (`BREVO_API_KEY`, 300 e-mails/dia grátis) e **Resend API** (`RESEND_API_KEY`, 100/dia grátis) via HTTPS porta `443` — contornando bloqueios de SMTP em hospedagens gratuitas como a InfinityFree — com detecção automática (`MAIL_DRIVER=auto`) e fallback SMTP/preview local.
- **Login Social com Google OAuth 2.0 (`src/Services/GoogleAuthService.php`):** cliente OpenID Connect leve em PHP puro (`cURL`, zero dependência pesada no Composer), escopos gratuitos `openid email profile`, validação `state` em tempo constante (`hash_equals`), exigência de `email_verified === true` contra *account takeover*, rotas `/auth/google` e `/auth/google/callback` e botões *"Continuar com Google"* em `/login` e `/registro`.
- **Verificação de E-mail Configurável (`src/Models/EmailVerification.php`, `src/Middleware/VerifiedMiddleware.php`):** tokens `SHA-256` de uso único (validade 24h), rotas `/verificar-email/{token}` e `POST /verificar-email/reenviar` (com rate limit `3/15min`), banner discreto no `/painel` e modo estrito opcional via `REQUIRE_EMAIL_VERIFICATION=true` no `.env`. Contas pré-existentes e contas Google já entram verificadas.
- **Migration Aditiva v5.2 (`database/migrations/2026_12_07_v5_2_oauth_verification.sql` + `MigrationService`):** adiciona `users.google_id`, `uk_users_google_id`, `users.email_verified_at` (com backfill automático das contas legadas) e tabela `email_verifications`.
- **Diagnóstico Expandido em `/admin/sistema` & Testes Unitários (`tests/Unit/OAuthAndMailDriversTest.php`):** exibe driver ativo de e-mail, status e Callback URI do Google OAuth prontos para copiar, além de testes completos de OAuth, Brevo/Resend e tokens SHA-256.

---

## [5.1.0] — 2026-12-06

### Operação Sem SSH, Placas QR Botânicas, Guardiões/Apadrinhamento, Importador em Lote e Boletim PDF

#### Adicionado
- **Painel de Diagnóstico & Manutenção (`/admin/sistema`) + Backfill WebP:** `MigrationService` (engine idempotente reutilizada por CLI e Web), `SystemDiagnosticsService`, `AdminSystemController` e tela `/admin/sistema` com status de PHP/extensões/pastas/migrations, botão **"Aplicar Migrations Pendentes"**, limpeza de cache e **geração em lote de thumbnails WebP (`400px`)** para fotos antigas — ideal para hospedagem compartilhada sem SSH (InfinityFree).
- **Placa Botânica com QR Code Imprimível (`/arvore/{id}/placa`):** nova ilha React `BotanicalPlateIsland` com geração local/offline de QR Code vetorial SVG (`qrcode`), 3 formatos de impressão (*Etiqueta 10×15*, *Placa Parque A5*, *Cartaz Escola A4*), download SVG e folha `@media print`.
- **Perfil Público de Guardião (`/guardiao/{id}`) & Apadrinhar Árvore:** `GuardianController` exibindo impacto ecológico individual (CO₂/ano, sombra, espécies distintas), medalhas e acervo (sem expor e-mail); tabela aditiva `tree_followers` (`database/migrations/2026_12_06_v5_1_community.sql`), `TreeFollower` model, endpoint `POST /api/arvore/{id}/acompanhar` e notificações automáticas aos apadrinhadores em mudanças de status, novas fotos ou observações aprovadas.
- **Importador em Lote CSV / GeoJSON (`/admin/importar`):** `ImportService` e `AdminImportController` com suporte a CSV (`;` Excel PT-BR e `,`) e GeoJSON RFC 7946, pré-validação (*dry-run*), criação opcional de espécies novas, modelos prontos para download (`/admin/importar/modelo`), placeholder SVG botânico (`tree_photo_url`) e persistência transacional auditada.
- **Boletim Executivo / Relatório Técnico Imprimível (`/estatisticas/relatorio`):** `PublicController::report()` gerando relatório A4 pronto para PDF com KPIs ecológicos, monitor climático e **Fila Prioritária de Manejo Urbano** (ordenando Risco de Queda → Doente → Necessita Poda) com filtros por bairro/espécie e links GPS.
- **Novos Testes Unitários:** `tests/Unit/ImportAndSystemTest.php` cobrindo importação CSV PT-BR, GeoJSON RFC 7946 e backfill WebP em lote.

---

## [5.0.0] — 2026-12-06

### Evolução Completa — Modo Campo PWA, EXIF/WebP, IA Botânica, Heatmap, Prontuário, Clima/AQI, Auditoria e CI

#### Adicionado
- **Rate Limiting Atômico + Middleware + GC:** `RateLimitService::attempt()` com bloqueio exclusivo `flock()` contra *race conditions*, coleta de lixo probabilística `purgeExpired()` e `RateLimitMiddleware` parametrizável no `Router` (`rate:<bucket>,<max>,<window>[,ip|user]`).
- **EXIF GPS Client-Side + Sanitização EXIF + Thumbnails WebP (`400px`):** leitor binário zero-dependências em `resources/ts/lib/exif.ts` extrai GPS de fotos JPEG antes da compressão; `UploadService` corrige orientação EXIF, reencoda via PHP GD (eliminando 100% dos metadados privados) e gera thumbnails WebP em `uploads/trees/thumbs/` servidos via helper `tree_thumb_url()`.
- **Modo Campo PWA Offline-First:** rotas dinâmicas `/manifest.webmanifest` e `/sw.js` (`PwaController`) compatíveis com subdiretórios XAMPP, fila offline persistente em IndexedDB (`resources/ts/lib/offlineQueue.ts`), captura offline no `TreeFormIsland` e badge de sincronização automática/manual na `NavbarIsland`.
- **Identificação Assistida de Espécies por Foto (IA):** `SpeciesIdentificationService` + `SpeciesAiController` (`POST /api/especies/identificar`, com rate limit 15/h) suportando **Pl@ntNet API** (`PLANTNET_API_KEY`) e **Gemini Vision** (`GEMINI_API_KEY`) com pareamento inteligente ao catálogo interno `tree_species`.
- **Mapa de Calor (*Heatmap*) e Filtro Rápido Risco/Poda:** camada nativa Canvas `resources/ts/lib/heatmapLayer.ts` (zero dependências CJS legadas) e toggle **Risco / Poda** (`?risk_only=1`) no `MapExplorerIsland` e `Tree::forMap()`.
- **Prontuário Fitossanitário & Fotos Comparativas:** tabela aditiva `tree_history` + `TreeHistory` model + linha do tempo interativa em `TreeDetailIsland` com Lightbox para fotos históricas e preservação de fotos anteriores ao atualizar fichas.
- **Soft-Delete, Lixeira e Trilha de Auditoria:** colunas aditivas `trees.deleted_at` / `deleted_by`, tabela `audit_logs`, `AuditService`, tela `/admin/auditoria` (`AdminAuditController`), abas **Ativas / Lixeira** em `/admin/arvores` com **Restaurar** e **Excluir definitivamente**, e runner idempotente `php database/migrate.php` (`database/migrations/2026_12_06_v5_evolution.sql`).
- **SEO Territorial & Open Graph:** `SeoController` (`/sitemap.xml` dinâmico e `/robots.txt`) + meta tags Open Graph, Twitter `summary_large_image`, canonical e JSON-LD `Place`/`GeoCoordinates` em cada `/arvore/{id}`.
- **Integração Climática & Qualidade do Ar (AQI):** `ClimateService` + `GET /api/clima` ativando `OPENWEATHER_API_KEY` com fallback automático gratuito **Open-Meteo** (cache 10 min), exibido no painel `/estatisticas` e na barra do `/mapa`.
- **Pipeline CI & Deploy Automático InfinityFree (`.github/workflows/ci.yml` e `.github/workflows/deploy.yml`):** CI executa `php -l`, `php tests/run.php`, `npm run typecheck`, `npm run build` e descoberta Playwright E2E; Deploy compila `vendor/` (`--no-dev`) e `public/assets/build/` e sincroniza automaticamente para `/htdocs/` na InfinityFree via `FTP_SERVER`, `FTP_USERNAME` e `FTP_PASSWORD` preservando `.env`, `uploads/` e `storage/`.
- **Hardening para Hospedagem Compartilhada (InfinityFree):** detecção de HTTPS via `X-Forwarded-Proto` em `config/app.php`, guarda contra `putenv` desabilitado em `config/env.php`, bloqueio direto a arquivos/diretórios internos no `.htaccess` raiz e migration SQL portável sem `USE` fixo.

---

## [4.2.0] — 2026-12-06

### Rate Limiting Anti-Abuso, Testes E2E Playwright e Documentação de Testes

#### Adicionado
- **Rate Limiting Reutilizável (`src/Services/RateLimitService.php`):** limitador de taxa em janela deslizante armazenado em `storage/cache/ratelimit/` com chaves hasheadas em SHA-256 (sem expor IPs ou e-mails em nomes de arquivo) e totalmente isolado da invalidação de cache `stats_*`.
- **Proteção em Endpoints Sensíveis:**
  - `/esqueci-senha` (`AuthController::sendResetLink`): limite de 5 solicitações/15min por IP e 3/15min por e-mail contra abuso de envio SMTP.
  - `/registro` (`AuthController::register`): limite de 5 cadastros/hora por IP contra criação automatizada de contas.
  - `/api/arvore/{id}/sugestao` (`TreeController::storeSuggestion`): limite de 10 sugestões/hora por usuário autenticado, retornando HTTP `429` JSON com header `Retry-After`.
- **Testes Unitários de Rate Limiting (`tests/Unit/RateLimitServiceTest.php`):** cobertura de janela, contagem restante, tempo de espera, isolamento de buckets e independência do `CacheService`.
- **Suíte E2E Playwright (`playwright.config.ts`, `e2e/green-air.spec.ts`):** 6 cenários executados em Desktop e Mobile (`chromium-desktop` e `chromium-mobile`), incluindo verificação de hidratação das ilhas React, alternância de camadas no mapa com teste de regressão contra requisições `cartocdn.com`, filtros do catálogo, exportações GeoJSON/CSV, CSRF no login/recuperação de senha e página 404.
- **Documentação de Testes (`docs/TESTING.md`):** guia completo cobrindo testes unitários PHP, typecheck TypeScript e execução da suíte E2E Playwright.

---

## [4.1.0] — 2026-12-06

### Correções Cartográficas, Performance, Recuperação de Senha e Testes

#### Corrigido
- **Aviso de API Key no Mapa:** substituído CARTO (`basemaps.cartocdn.com`, que passou a exigir chave de API) por módulo centralizado [resources/ts/lib/mapTiles.ts](../resources/ts/lib/mapTiles.ts) usando exclusivamente provedores gratuitos sem API Key: **Atlas Claro** (OpenStreetMap com filtro editorial `.ga-tiles-editorial`), **Cartográfico** (Esri World Topo Map) e **Satélite** (Esri World Imagery) em todas as telas com mapa (`/mapa`, `/cadastrar-arvore`, `/editar-arvore/{id}` e `/arvore/{id}`).

#### Adicionado
- **Viewport Bounding Box no Mapa (`?bounds=south,west,north,east`):** suporte em `MapController`, `Tree::forMap()` e botão **"Buscar nesta área"** em `MapExplorerIsland` + migration aditiva idempotente [2026_12_06_add_trees_spatial_index.sql](../database/migrations/2026_12_06_add_trees_spatial_index.sql) criando índice composto `idx_trees_lat_lng`.
- **Cache de Estatísticas (`src/Services/CacheService.php`):** cache JSON em `storage/cache/` com TTL de 5 minutos em `StatsService` e invalidação automática imediata ao cadastrar, editar ou excluir árvores, espécies ou status.
- **Recuperação de Senha via SMTP:** `src/Models/PasswordReset.php` (tokens SHA-256 de uso único, TTL 60 min), `src/Services/MailService.php` (SMTP STARTTLS/SSL sem dependências + proteção contra SMTP Header Injection + preview em `storage/logs/mail_preview.log` em desenvolvimento), rotas `/esqueci-senha` e `/redefinir-senha/{token}` e views editoriais.
- **Suíte de Testes Automatizados (`tests/`):** runner `php tests/run.php` (`composer test` / `npm test`) com testes cobrindo `Validator`, `ExportService` (CSV/GeoJSON/CSV Injection), `CacheService`, `Router`, `Request`, `MailService`, `PasswordReset` e helpers anti-XSS.

---

## [4.0.0] — 2026-12-06

### Reconstrução Completa — Arquitetura Híbrida + Design System "Herbário Contemporâneo"

#### Arquitetura & Frontend Moderno
- **Migração para React 19 + TypeScript (Ilhas Interativas via Vite 6):** substitui `@hotwired/turbo`, Alpine via CDN e scripts globais quebrados por 9 ilhas lazy-loaded com `ErrorBoundary` isolado (`NavbarIsland`, `ToastHostIsland`, `HomeCountersIsland`, `MapExplorerIsland`, `TreeFormIsland`, `TreeDetailIsland`, `AnalyticsIsland`, `NotificationsIsland`, `ConfirmActionIsland`).
- **Assets 100% locais com manifest (`src/Core/Vite.php`):** `leaflet`, `leaflet.markercluster`, `chart.js` e `lucide-react` compilados pelo Vite com hash/cache-busting e suporte a subdiretórios XAMPP.
- **Design System Editorial Botânico Premium (`resources/css/app.css`):** tipografia `Fraunces` + `Plus Jakarta Sans` + `JetBrains Mono`, superfícies em papel linho (`#F9F8F4`), verde Mata Atlântica (`#143627`), acento terracota (`#C26D3A`) e semântica cromática unificada de saúde arbórea.

#### Novas Funcionalidades
- **Mapa Interativo Avançado (`/mapa`):** marcadores coloridos por estado de conservação, alternância Atlas Claro / Satélite / OSM, busca de espécies + geocodificação de endereços (Nominatim), botão GPS pulsante, painel lateral recolhível + drawer mobile e prévia rápida de espécime.
- **Catálogo Botânico (`/arvores`):** galeria pública pesquisável, filtrável, ordenável e paginada.
- **Central de Dados Abertos (`/api/arvores/export` e `/api/estatisticas`):** exportação real em **GeoJSON (RFC 7946)** e **CSV (UTF-8 com BOM e proteção contra CSV Injection)** + estimativas de sequestro de CO₂ e área de copa.
- **Estúdio de Cadastro/Edição (`/cadastrar-arvore`):** geocodificação reversa automática ao marcar/arrastar o pino, busca de ruas, dropzone fotográfico com preview e compressão client-side `.jpg`, busca de espécies e seleção visual de status/porte.
- **Monitoramento Colaborativo de Árvores (`tree_suggestions`):** envio AJAX de sugestões de atualização direto na ficha (`/arvore/{id}`) + Lightbox fotográfico + fila de moderação no Admin com recompensa automática.
- **Exclusão Segura pelo Dono (`/excluir-arvore/{id}`):** modal acessível de confirmação com remoção física da imagem em disco.
- **Layout Administrativo Unificado (`layout/admin.php`):** sidebar dedicada coerente com o restante da plataforma.

#### Segurança & Bugs Corrigidos
- **Corrigido** conflito Turbo Drive vs `DOMContentLoaded` que impedia carregamento de mapa e gráficos na navegação.
- **Corrigido** `* { transition: 200ms }` global que degradava performance de pan/zoom do Leaflet.
- **Corrigido** filtros, buscas e paginações quebradas no Painel Admin (`AdminUsersController`, `AdminTreesController` e `AdminSuggestionsController` liam POST em vez de GET `query()`).
- **Corrigido** `AdminTreesController::delete` que não removia a foto física em `uploads/trees/`.
- **Corrigido** `BadgeService` para suportar todos os critérios de conquistas (`trees_count`, `points`, `suggestions_count`, `community_suggestions_count`, `accepted_suggestions_count`, `distinct_species_count`, `tree_suggestions_count`, `streak_days`) com barra de progresso real.
- **Blindado** `Model::findAll()` / `count()` com `sanitizeIdentifier()` contra SQL Injection e criado `Core/Validator.php` com checagem de limites geográficos e integridade referencial.
- **Ativado** `CsrfMiddleware` automaticamente em todas as rotas de mutação no `Router` com suporte a `X-CSRF-TOKEN`.

---

## [3.3.0] — 2026-05-17

### ⚙️ Fase 4: Painel Administrativo

#### Adicionado
- **AdminMiddleware**: Verificação de role 'admin' com redirect e flash message para não-admins
- **AdminDashboardController**: Métricas gerais (árvores, usuários, espécies, sugestões pendentes) + atividade recente
- **AdminUsersController**: Listagem paginada com busca, alteração de cargo (user/moderator/admin), proteção contra auto-edição
- **AdminSuggestionsController**: Moderação com filtros de status, contagem por status, atualização com notificação automática ao autor
- **AdminTreesController**: Listagem paginada de árvores, exclusão com cleanup de contributions_log
- **View Dashboard Admin**: Header dark slate, 4 cards de métricas, navegação com badge pendentes, árvores e atividade recente
- **View Usuários Admin**: Tabela com avatar, cargo (badges coloridos), formulário inline de alteração de role
- **View Sugestões Admin**: Filtros por status, cards com detalhes e formulário inline para responder/alterar status
- **View Árvores Admin**: Tabela com thumbnail, espécie, contribuidor, ações (ver/editar/excluir com confirmação)
- **Navbar**: Link "⚙️ Admin" condicional para usuários com role admin (desktop e mobile)
- **Middleware ativado**: 'admin' adicionado ao mapeamento de middlewares no App.php

---

## [3.2.0] — 2026-05-17

### 🏅 Fase 3: Gamificação, Notificações & Comunidade

#### Adicionado
- **Badge Model**: 7 conquistas com critérios automáticos (trees_count, points, suggestions_count)
- **BadgeService**: Verificação e desbloqueio automático de badges após cada ação, com notificação em tempo real
- **Notification Model**: Sistema de notificações in-app com leitura, contagem e marcação em massa
- **NotificationController**: Listagem, marcar como lida (individual e em massa), suporte AJAX
- **CommunitySuggestion Model**: Sugestões da comunidade com categorias (feature, species, improvement, bug, other)
- **CommunityController**: CRUD de sugestões com validação, pontuação automática e verificação de badge
- **View de Badges**: Grid responsivo com barra de progresso, estado visual (cor vs grayscale), data de desbloqueio
- **View de Notificações**: Lista com ícones por tipo, tempo relativo em PT-BR, ações de marcação
- **View de Ranking**: Pódio visual (top 3 com medalhas), tabela completa com destaque do usuário logado
- **View de Sugestões**: Formulário com categorias (emojis), listagem com status e resposta admin
- **Navbar**: Ícone de sino (SVG) com badge numérica de notificações não lidas
- **Dashboard**: Links rápidos para Conquistas, Notificações, Ranking e Sugestões + preview de badges recentes
- **Ranking público**: Rota /ranking sem autenticação, ordenado por pontos e árvores
- **Seed de Badges**: Script PHP (run_badges.php) para garantir encoding UTF-8 correto
- **StatsService**: getTopContributors expandido com pontos, nível e ID do usuário

#### Integração
- TreeCrudController chama BadgeService::checkAndAward() após cada cadastro de árvore
- Controller base injeta `unreadNotifications` em todas as views automaticamente
- Flash messages exibem badges recém-desbloqueadas junto com pontuação

---

## [3.1.0] — 2026-05-10

### 🔐 Fase 2: Autenticação & Contribuição

#### Adicionado
- **Model User**: Autenticação (findByEmail, create), perfil (updateProfile), gamificação (addPoints com promoção de nível)
- **AuthService**: Login com rate limiting (login_attempts), registro com validação, logout com session destroy, session fixation prevention
- **UploadService**: Upload seguro com verificação real de MIME (finfo), tamanho máximo, nomeação única, remoção de arquivos
- **AuthMiddleware**: Bloqueio de rotas protegidas, redirect_after_login, suporte a JSON (401)
- **AuthController**: Formulários de login e registro com CSRF, repopulação de campos, login automático pós-registro
- **DashboardController**: Painel com resumo (árvores, pontos, nível), edição de perfil com upload de foto
- **TreeCrudController**: Cadastro e edição de árvores (ownership check), upload de foto, pontuação automática, log de contribuição
- **Views de Auth**: Login (gradient card), Registro (4 campos + validação visual por campo)
- **Views de Dashboard**: Painel (avatar, cards de ação, lista de árvores), Perfil (foto, dados, senha, nível)
- **Views de Árvore**: Cadastro (mapa Leaflet interativo + geolocalização), Edição (dados pré-populados)
- **Navbar dinâmica**: Estado logado (nome + logout) e deslogado (Entrar) em desktop e mobile
- **Flash messages**: Sistema de mensagens de sucesso/erro pós-redirect

#### Corrigido
- Duplicação de BASE_PATH no Response::redirect() em ambientes de subdiretório
- Controller base agora injeta currentUser e flashSuccess/flashError em todas as views

---

## [3.0.0] — 2026-05-09

### ⚡ Reescrito do Zero
Reescrita completa do projeto com nova arquitetura MVC, abandonando Bootstrap em favor de Tailwind CSS v4 e PHP puro com namespaces PSR-4.

### Adicionado
- **Core**: App, Router, Request, Response — kernel MVC moderno
- **Router**: Parâmetros dinâmicos `{id}`, agrupamento, middleware pipeline
- **Models**: Model base com findAll, paginate, count + Tree, TreeSpecies, TreeStatus
- **Services**: StatsService para cálculos do dashboard público
- **Controllers**: HomeController, PublicController, MapController, TreeController
- **Middleware**: CsrfMiddleware com hash_equals
- **Frontend**: Tailwind CSS v4 com paleta ecológica (leaf, sky, earth)
- **Homepage**: Hero com gradient, contadores animados (IntersectionObserver), seções informativas
- **Dashboard**: Gráficos Chart.js (doughnut, barras, linha), top contribuidores, últimas árvores
- **Mapa**: Leaflet + MarkerCluster com filtros dinâmicos e GPS do usuário
- **Ficha da árvore**: Foto, mini-mapa, dados completos, breadcrumb
- **404**: Página personalizada com layout completo
- **Segurança**: CSRF tokens, prepared statements, XSS prevention, security headers
- **Build**: Vite para compilação de Tailwind CSS
- **Documentação**: README, INSTALLATION, ARCHITECTURE, DATABASE, CHANGELOG

### Removido
- Bootstrap 5.3
- Materialize CSS
- jQuery
- Estrutura MVC legada

### Alterado
- Banco de dados preservado — schema unificado com novas tabelas de gamificação
- URLs limpas via Front Controller + Apache mod_rewrite

---

## [2.x] — 2025/2026

### Funcionalidades Anteriores
- Sistema completo de autenticação (login, registro, recuperação de senha)
- CRUD de árvores com upload de fotos
- Mapa interativo com Leaflet
- Dashboard administrativo
- Sistema de badges
- reCAPTCHA v2
- Migração de Bootstrap para Materialize CSS
