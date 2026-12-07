# Guia de Testes — Green Air v4.2

O Green Air adota uma pirâmide de testes em três camadas — **Unitários/Segurança PHP**, **Tipagem Estática TypeScript** e **End-to-End (E2E) com Playwright** — garantindo confiabilidade contínua sem bloquear o fluxo de desenvolvimento local em XAMPP.

---

## 1. Testes Unitários e de Segurança PHP (`tests/`)

A suíte PHP não possui dependências externas pesadas e foi projetada para rodar em milissegundos, sem exigir conexão ativa ao MySQL.

### Execução

```bash
# Via PHP CLI diretamente
php tests/run.php

# Via Composer
composer test

# Typecheck TypeScript + suíte PHP combinados
npm test
```

### Cobertura Atual

| Arquivo | Escopo Validado |
| :--- | :--- |
| `tests/Unit/ValidatorTest.php` | Validação de e-mail, comprimentos UTF-8 (`minLength`/`maxLength`) e limites geográficos (`latitude ∈ [-90, 90]`, `longitude ∈ [-180, 180]`). |
| `tests/Unit/ExportServiceTest.php` | Geração de GeoJSON (RFC 7946), CSV UTF-8 com BOM e neutralização contra **CSV Injection** (`=`, `+`, `-`, `@`). |
| `tests/Unit/CacheServiceTest.php` | Persistência JSON em `storage/cache/`, respeito a TTL e invalidação seletiva por prefixo (`forgetByPrefix`). |
| `tests/Unit/RateLimitServiceTest.php` | Janela deslizante (`tooManyAttempts`, `hit`, `remaining`, `availableIn`), isolamento entre buckets e independência da invalidação de cache `stats_*`. |
| `tests/Unit/CoreSecurityTest.php` | Injeção automática de `CsrfMiddleware` pelo `Router` em rotas de mutação, escape anti-XSS (`e()`), hashing SHA-256 de tokens de redefinição e prevenção contra SMTP Header Injection. |

---

## 2. Verificação Estática (TypeScript + Sintaxe PHP)

```bash
# Checagem estrita de tipos nas Ilhas React 19 (resources/ts/)
npm run typecheck
```

Para checar sintaxe de todos os arquivos PHP do projeto (PowerShell):

```powershell
Get-ChildItem config,public,routes,src,resources/views,tests -Recurse -Filter *.php | ForEach-Object { php -l $_.FullName }
```

---

## 3. Testes End-to-End com Playwright (`e2e/`)

A suíte Playwright testa a aplicação real no navegador em dois perfis (**Desktop 1366×900** e **Mobile Pixel 5**), cobrindo hidratação das Ilhas React 19, mapa Leaflet, filtros e endpoints de Dados Abertos.

### Pré-requisitos (uma única vez)

1. Garanta que o **Apache** e o **MySQL** estejam ativos no XAMPP e o build de assets gerado (`npm run build`).
2. Instale o binário do Chromium gerenciado pelo Playwright:

```bash
npx playwright install chromium
```

### Execução

```bash
# Executa toda a suíte E2E (Desktop + Mobile) contra o XAMPP local padrão
npm run test:e2e

# Modo visual interativo (UI Mode) para depuração passo a passo
npm run test:e2e:ui

# Abre o relatório HTML gerado em playwright-report/
npm run test:e2e:report
```

Para rodar contra outra URL (ex.: staging ou subdiretório customizado), defina a variável `PLAYWRIGHT_BASE_URL`:

```powershell
$env:PLAYWRIGHT_BASE_URL = "http://localhost:8080/"
npm run test:e2e
```

### Cenários Validados (`e2e/green-air.spec.ts`)

1. **Homepage (`/`):** título, zero erros de console (`pageerror`), hidratação de `navbar` e `home-counters` (`data-hydrated="true"`) e CTA principal.
2. **Mapa Interativo (`/mapa`):** hidratação de `map-explorer`, renderização do container `.leaflet-container`, resposta `200` JSON válida de `/api/mapa/arvores`, alternância entre **Atlas Claro**, **Cartográfico** e **Satélite**, e **teste de regressão garantindo zero requisições a `cartocdn.com` (API Key)**.
3. **Catálogo Botânico (`/arvores`):** barra de busca `#cat-q` e submissão de filtros via GET.
4. **Estatísticas & Dados Abertos (`/estatisticas`):** hidratação da ilha `analytics` + validação HTTP `200` de `/api/arvores/export?format=geojson` (`FeatureCollection`) e `format=csv`.
5. **Autenticação & Recuperação (`/login` → `/esqueci-senha`):** presença de token `_csrf` válido e navegação funcional ao fluxo de recuperação de senha.
6. **Tratamento 404:** código HTTP `404` e renderização completa do layout de erro.
