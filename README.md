# Green Air v5.3 — Atlas Colaborativo de Árvores Urbanas

<div align="center">

[![Estrelas](https://img.shields.io/github/stars/ismapereira/green-air?style=flat-square&color=143627)](https://github.com/ismapereira/green-air/stargazers) [![Forks](https://img.shields.io/github/forks/ismapereira/green-air?style=flat-square&color=1B5036)](https://github.com/ismapereira/green-air/network/members) [![Issues](https://img.shields.io/github/issues/ismapereira/green-air?style=flat-square&color=C26D3A)](https://github.com/ismapereira/green-air/issues) ![Último Commit](https://img.shields.io/github/last-commit/ismapereira/green-air?style=flat-square&color=2B7D54) ![Licença](https://img.shields.io/badge/Licença-MIT-143627?style=flat-square)

![PHP](https://img.shields.io/badge/PHP-8.2+-777BB4?style=flat-square&logo=php&logoColor=white) ![React](https://img.shields.io/badge/React-19-20232A?style=flat-square&logo=react&logoColor=61DAFB) ![TypeScript](https://img.shields.io/badge/TypeScript-5-3178C6?style=flat-square&logo=typescript&logoColor=white) ![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-v4-06B6D4?style=flat-square&logo=tailwindcss&logoColor=white) ![Vite](https://img.shields.io/badge/Vite-6-646CFF?style=flat-square&logo=vite&logoColor=white) ![Leaflet](https://img.shields.io/badge/Leaflet-1.9-199900?style=flat-square&logo=leaflet&logoColor=white) ![MySQL](https://img.shields.io/badge/MySQL-Database-4479A1?style=flat-square&logo=mysql&logoColor=white)

</div>

**Plataforma open-source de georreferenciamento, catalogação botânica e dados abertos para arborização urbana.**

Green Air conecta cidadãos, pesquisadores e gestores públicos para mapear, identificar espécies, monitorar o estado fitossanitário das árvores e disponibilizar o acervo completo em formatos abertos (**JSON**, **GeoJSON** e **CSV**).

---

## Principais Funcionalidades

### Núcleo Público & Dados Abertos
- **Homepage Editorial ("Herbário Contemporâneo"):** apresentação do acervo vivo, barra de telemetria animada e espécimes recém-catalogados.
- **Mapa Interativo Avançado (`/mapa`):** marcadores coloridos por estado de conservação, camadas 100% gratuitas sem chave de API (**Atlas Claro OSM Editorial**, **Cartográfico Esri** e **Satélite Esri**), camada nativa de **Mapa de Calor (*Heatmap*)**, filtro rápido **Risco / Poda** para gestão municipal, busca de árvores e endereços (Nominatim), filtro espacial por **Viewport Bounding Box ("Buscar nesta área")**, pílula de **Clima & Qualidade do Ar**, localização GPS, painel lateral/mobile recolhível e prévia rápida do espécime.
- **Catálogo Botânico (`/arvores`):** galeria pesquisável, filtrável por espécie, status e porte, ordenável e paginada com **thumbnails WebP (`400px`)** de carregamento leve.
- **Ficha Botânica (`/arvore/{id}`), Comparador Antes & Depois, Placa QR Code (`/arvore/{id}/placa`) & Apadrinhamento:** código editorial (`#GA-0001`), fotografia com Lightbox em tela cheia, **Comparador Fotográfico Interativo "Antes & Depois"** (slider arrastável por toque/mouse/teclado + seleção de datas históricas), **Prontuário Fitossanitário** (linha do tempo de status + fotos comparativas), **Placa Botânica imprimível com QR Code vetorial SVG** (3 formatos), botão **Acompanhar / Apadrinhar Árvore** com alertas automáticos, mini-mapa interativo e metadados ricos **Open Graph + JSON-LD**.
- **Estatísticas, Boletim PDF, Clima & Dados Abertos (`/estatisticas` e `/estatisticas/relatorio`):** monitor microclimático e de qualidade do ar (**OpenWeather** com fallback automático gratuito **Open-Meteo**), gráficos Chart.js interativos, **Boletim Executivo imprimível** com fila prioritária de manejo urbano (risco/doentes/poda) e exportação em **CSV (UTF-8)** e **GeoJSON (RFC 7946)**.
- **Perfis Públicos de Guardiões (`/guardiao/{id}`):** vitrine compartilhável com impacto individual (CO₂/ano, área de copa, espécies descobertas), medalhas conquistadas e árvores catalogadas/apadrinhadas.

### Conta, Gamificação & Comunidade
- **Autenticação Segura, Google OAuth 2.0, Verificação de E-mail & E-mail HTTP (Brevo/Resend):** login tradicional com bloqueio contra força bruta + **Login em 1 clique com Google OAuth 2.0** (puro PHP cURL com sincronização segura do avatar Google via PHP GD), **Verificação de E-mail** com tokens SHA-256 (modo suave com banner no painel ou estrito via `REQUIRE_EMAIL_VERIFICATION=true`), selos de **Segurança da Conta** no `/perfil`, rate limiting atômico (`flock` + `RateLimitMiddleware`) e `MailService` multi-driver (**Brevo HTTP**, **Resend HTTP** porta `443` compatível com InfinityFree gratuita e **SMTP**).
- **Estúdio de Cadastro/Edição (`/cadastrar-arvore`) & Modo Campo PWA Offline-First:** captura de GPS, **extração automática de GPS via EXIF da foto**, **sanitização de metadados EXIF + geração de thumbnails WebP (`400px`) via GD**, **identificação assistida de espécies por foto (Pl@ntNet / Gemini Vision)**, geocodificação reversa automática e **fila Offline-First em IndexedDB** com Service Worker (`/sw.js`, `/manifest.webmanifest`) e sincronização automática ao retomar o sinal.
- **Painel do Contribuidor (`/painel`), Perfil (`/perfil`), Conquistas (`/badges`) e Ranking (`/ranking`):** progresso de nível, barra de progresso real por critério de conquista e gestão das próprias árvores (incluindo exclusão segura com modal de confirmação).
- **Notificações Interativas (`/notificacoes` + Sino na Navbar):** leitura individual e em massa via AJAX sem recarregar a página.
- **Comunidade (`/comunidade/sugestoes`):** envio de propostas de espécies e melhorias + vitrine de sugestões aceitas/implementadas.

### Painel Administrativo Unificado (`/admin`) & CI/CD
- Layout dedicado com sidebar editorial unificada para gestão de **Árvores (com Lixeira Soft-Delete e Restauração)**, **Espécies**, **Status de Conservação**, **Usuários**, **Central de Moderação**, **Importador Assíncrono em Lotes CSV/GeoJSON (`/admin/importar` — 200 árvores/lote via AJAX sem timeout até 25.000 linhas)**, **Trilha de Auditoria (`/admin/auditoria`)** e **Diagnóstico & Manutenção sem SSH (`/admin/sistema` com migrations e backfill WebP)**, além de **CI automático (`.github/workflows/ci.yml`)** e **Deploy FTP automático para InfinityFree (`.github/workflows/deploy.yml`)**.

---

## Stack Tecnológica

| Camada | Tecnologia |
| :--- | :--- |
| **Backend** | PHP 8.2+ (MVC, Repository Pattern, Services, PSR-4 via Composer) |
| **Frontend** | React 19 + TypeScript (Ilhas Interativas com code-splitting), Tailwind CSS v4 |
| **Build** | Vite 6 com manifest JSON (`src/Core/Vite.php`) |
| **Cartografia** | Leaflet 1.9 + Leaflet.MarkerCluster (compilados localmente via npm) |
| **Visualização** | Chart.js 4 + Lucide React |
| **Banco de Dados** | MySQL 5.7+ / MariaDB 10+ (schema `green_air` preservado) |
| **Servidor** | Apache (XAMPP/LAMP) com `mod_rewrite` |

---

## Instalação Rápida

```bash
# 1. Dependências PHP e Frontend
composer install
npm install

# 2. Compilar assets de produção (CSS + Ilhas React/TS)
npm run build

# 3. Configurar ambiente (.env), importar schema/seeds e aplicar migrations aditivas
cp .env.example .env
mysql -u root -p < database/schema.sql
mysql -u root -p < database/seeds.sql
php database/migrate.php
```

Acesse via XAMPP em `http://localhost/Desenvolvimentos/green-air/`.

### Scripts de Desenvolvimento

```bash
npm run typecheck   # Verifica tipagem TypeScript estrita (tsc --noEmit)
npm test            # Executa typecheck TypeScript + suíte de testes PHP (tests/run.php)
composer test       # Executa apenas a suíte de testes unitários e de segurança PHP
npm run test:e2e    # Executa testes End-to-End Playwright (Desktop + Mobile)
npm run test:e2e:ui # Abre o runner visual interativo do Playwright
npm run build       # Gera build de produção otimizado em public/assets/build/
npm run dev         # Servidor HMR Vite (opcional com VITE_DEV_SERVER=true no .env)
```

---

## API Pública & Dados Abertos

- `GET /api/mapa/arvores?species_id=&status_id=&size=&q=&risk_only=1&bounds=south,west,north,east` — Lista enriquecida de árvores em JSON (com thumbnails WebP, filtro de risco/poda e Viewport Bounding Box).
- `GET /api/arvores/export?format=geojson` — Exportação GeoJSON (RFC 7946) pronta para QGIS/Mapbox.
- `GET /api/arvores/export?format=csv` — Planilha CSV UTF-8 com BOM compatível com Excel.
- `GET /api/estatisticas` — Resumo consolidado, séries dos gráficos e impacto ecológico estimado.
- `GET /api/clima?lat=&lng=` — Monitoramento climático e qualidade do ar (OpenWeather ou fallback gratuito Open-Meteo).
- `GET /sitemap.xml` e `GET /robots.txt` — Indexação SEO territorial dinâmica de todas as fichas `/arvore/{id}`.
- `GET /manifest.webmanifest` e `GET /sw.js` — Manifest instalável PWA e Service Worker do Modo Campo.

---

## Documentação Completa

Consulte o índice completo em [docs/INDEX.md](docs/INDEX.md):
- [Arquitetura do Sistema](docs/ARCHITECTURE.md)
- [Design System "Herbário Contemporâneo"](docs/DESIGN_SYSTEM.md)
- [Guia de Instalação](docs/INSTALLATION.md)
- [Modelo de Banco de Dados](docs/DATABASE.md)
- [Guia de Testes (PHP, TypeScript e Playwright E2E)](docs/TESTING.md)
- [Histórico de Versões](docs/CHANGELOG.md)

---

Distribuído sob a licença **MIT**.
