# Guia de Instalação e Deploy — Green Air v5.0

## Pré-requisitos
- **PHP 8.2+** com extensões `pdo_mysql`, `gd` (com WebP), `exif`, `fileinfo`, `mbstring`, `curl` e `json`
- **MySQL 5.7+** ou **MariaDB 10.4+**
- **Apache** com `mod_rewrite` habilitado (ex.: XAMPP ou InfinityFree)
- **Composer 2+**
- **Node.js 20+** e **npm 10+**

---

## Instalação Local (XAMPP / Windows ou Linux)

```bash
# 1. Instalar autoload PHP (PSR-4)
composer install

# 2. Instalar dependências Frontend (React 19, TypeScript, Tailwind v4, Leaflet, Chart.js)
npm install

# 3. Compilar assets de produção para public/assets/build/
npm run build

# 4. Configurar variáveis de ambiente
cp .env.example .env
```

Edite `.env` com as credenciais do banco MySQL:
```ini
DB_HOST=localhost
DB_NAME=green_air
DB_USER=root
DB_PASS=
APP_ENV=development
APP_DEBUG=true
```

### Criar ou atualizar o banco `green_air`
- **Instalação nova:** importe [database/schema.sql](../database/schema.sql), [database/seeds.sql](../database/seeds.sql) e execute `php database/migrate.php`.
- **Atualização de v3.x/v4.x para v5.0:** nenhuma alteração destrutiva é necessária — execute `php database/migrate.php` (ou importe [2026_12_06_v5_evolution.sql](../database/migrations/2026_12_06_v5_evolution.sql) no phpMyAdmin) para ativar `idx_trees_lat_lng`, soft-delete (`trees.deleted_at`), `tree_history` e `audit_logs`.

---

## Deploy Automático na InfinityFree (GitHub Actions)

O workflow [.github/workflows/deploy.yml](../.github/workflows/deploy.yml) publica automaticamente cada push na branch `main` (e pode ser acionado manualmente via **Run workflow** no GitHub):

1. Instala `vendor/` de produção (`composer install --no-dev --optimize-autoloader`).
2. Executa `php -l` e `php tests/run.php` como porta de qualidade obrigatória antes do deploy.
3. Compila os assets React/TypeScript/Tailwind via Vite (`npm run typecheck && npm run build`) garantindo a presença de `public/assets/build/.vite/manifest.json`.
4. Sincroniza via FTP para `/htdocs/` usando os secrets já cadastrados no repositório:
   - `FTP_SERVER`
   - `FTP_USERNAME`
   - `FTP_PASSWORD`
5. **Proteção de dados em produção:** o workflow exclui explicitamente `.env`, `uploads/**`, `storage/cache/**` e `storage/logs/**` para nunca sobrescrever credenciais nem apagar fotos enviadas pelos usuários.

### Checklist único no painel da InfinityFree
- Crie o arquivo `/htdocs/.env` com `APP_ENV=production`, `APP_DEBUG=false` e as credenciais MySQL da InfinityFree.
- **E-mail na InfinityFree gratuita (recomendado):** preencha `BREVO_API_KEY` (grátis, 300/dia via HTTPS `443`) + `MAIL_FROM_ADDRESS` no `.env` (`MAIL_DRIVER=auto` ativa automaticamente sem depender de porta SMTP).
- **Login com Google (opcional, 100% gratuito):** no Google Cloud Console, crie credenciais OAuth 2.0 (Aplicativo da Web), adicione a URI de redirecionamento exibida em `/admin/sistema` (`https://seu-dominio/auth/google/callback`) e preencha `GOOGLE_CLIENT_ID` e `GOOGLE_CLIENT_SECRET` no `.env`.
- Acesse `/admin/sistema` logado como administrador e clique em **"Aplicar Pendentes"** para executar automaticamente todas as migrations sem precisar abrir o phpMyAdmin.

---

## Desenvolvimento Local

- **Modo padrão (recomendado no XAMPP):** rode `npm run build` após alterações em CSS/TSX e acesse `http://localhost/Desenvolvimentos/green-air/`.
- **Modo HMR (Hot Module Replacement):** adicione `VITE_DEV_SERVER=true` no `.env` e execute `npm run dev` em paralelo ao Apache.
- **Testes e qualidade:** consulte [TESTING.md](TESTING.md).
