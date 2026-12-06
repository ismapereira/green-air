# Guia de Instalação — Green Air v4.0

## Pré-requisitos
- **PHP 8.2+** com extensões `pdo_mysql`, `fileinfo`, `mbstring` e `json`
- **MySQL 5.7+** ou **MariaDB 10.4+**
- **Apache** com `mod_rewrite` habilitado (ex: XAMPP)
- **Composer 2+**
- **Node.js 18+** e **npm 9+**

---

## Passo a Passo (XAMPP / Windows ou Linux)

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

### Criar ou preservar o banco `green_air`
- **Instalação nova:** importe [database/schema.sql](../database/schema.sql) e [database/seeds.sql](../database/seeds.sql).
- **Atualização de v3.x para v4.0:** nenhuma alteração destrutiva é necessária — o banco `green_air` existente é 100% compatível e preservado.

---

## Desenvolvimento Local

- **Modo padrão (recomendado no XAMPP):** rode `npm run build` após alterações em CSS/TSX e acesse `http://localhost/Desenvolvimentos/green-air/`.
- **Modo HMR (Hot Module Replacement):** adicione `VITE_DEV_SERVER=true` no `.env` e execute `npm run dev` em paralelo ao Apache.
- **Verificação de tipos:** execute `npm run typecheck` para validar todo o código TypeScript.
