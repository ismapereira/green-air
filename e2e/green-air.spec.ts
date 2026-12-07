import { test, expect } from '@playwright/test';

/**
 * Suíte End-to-End (Playwright) — Green Air v4.2
 * Valida hidratação das Ilhas React 19, camadas gratuitas do mapa (sem API key CARTO),
 * catálogo, gráficos, API de dados abertos (JSON/GeoJSON/CSV) e fluxos de autenticação.
 */

test.describe('Green Air — Fluxos Públicos e Cartografia', () => {
    test('Homepage carrega sem erros de console e hidrata Navbar e Contadores', async ({ page }) => {
        const pageErrors: string[] = [];
        page.on('pageerror', (err) => pageErrors.push(err.message));

        await page.goto('./');

        await expect(page).toHaveTitle(/Green Air/i);
        await expect(page.locator('h1')).toContainText(/árvores urbanas/i);

        // Verifica hidratação das ilhas React
        await expect(page.locator('[data-island="navbar"]')).toHaveAttribute('data-hydrated', 'true');
        await expect(page.locator('[data-island="home-counters"]')).toHaveAttribute('data-hydrated', 'true');

        // Link de ação principal presente
        await expect(page.getByRole('link', { name: /Explorar o Mapa/i })).toBeVisible();
        expect(pageErrors).toEqual([]);
    });

    test('Mapa interativo carrega Leaflet sem depender de CARTO API Key e alterna camadas', async ({ page }) => {
        const forbiddenCartoRequests: string[] = [];
        const pageErrors: string[] = [];

        page.on('request', (req) => {
            if (req.url().includes('cartocdn.com')) {
                forbiddenCartoRequests.push(req.url());
            }
        });
        page.on('pageerror', (err) => pageErrors.push(err.message));

        const apiResponsePromise = page.waitForResponse(
            (res) => res.url().includes('api/mapa/arvores') && res.status() === 200
        );

        await page.goto('./mapa');

        // Confirma hidratação da ilha do mapa e container Leaflet
        await expect(page.locator('[data-island="map-explorer"]')).toHaveAttribute('data-hydrated', 'true');
        await expect(page.locator('.leaflet-container')).toBeVisible();

        // Confirma resposta JSON da API de árvores
        const apiRes = await apiResponsePromise;
        const json = await apiRes.json();
        expect(json.success).toBe(true);
        expect(Array.isArray(json.data)).toBe(true);

        // Testa alternância entre provedores gratuitos (Atlas Claro / Cartográfico / Satélite)
        await page.getByRole('button', { name: 'Cartográfico' }).click();
        await page.getByRole('button', { name: 'Satélite' }).click();
        await page.getByRole('button', { name: 'Atlas Claro' }).click();

        // Testa novos controles v5.0: Mapa de Calor (Heatmap) e Filtro Risco / Poda
        const heatBtn = page.getByRole('button', { name: 'Mapa de Calor' });
        await heatBtn.click();
        await expect(heatBtn).toHaveAttribute('aria-pressed', 'true');
        await heatBtn.click();

        const riskBtn = page.getByRole('button', { name: 'Risco / Poda' });
        await riskBtn.click();
        await expect(riskBtn).toHaveAttribute('aria-pressed', 'true');
        await riskBtn.click();

        // Garante zero chamadas para domínios CARTO que exigem chave de API
        expect(forbiddenCartoRequests).toEqual([]);
        expect(pageErrors).toEqual([]);
    });

    test('Catálogo botânico (/arvores) exibe barra de busca e aceita filtros', async ({ page }) => {
        await page.goto('./arvores');

        await expect(page.locator('h1')).toContainText(/Catálogo Botânico/i);
        const searchInput = page.locator('#cat-q');
        await expect(searchInput).toBeVisible();

        await searchInput.fill('Ipê');
        await page.getByRole('button', { name: 'Filtrar' }).click();
        await expect(page).toHaveURL(/q=Ip/i);
    });

    test('Estatísticas (/estatisticas) hidrata gráficos e endpoints de Dados Abertos respondem corretamente', async ({ page, request }) => {
        await page.goto('./estatisticas');

        await expect(page.locator('h1')).toContainText(/Estatísticas e Dados Abertos/i);
        await expect(page.locator('[data-island="analytics"]')).toHaveAttribute('data-hydrated', 'true');

        // Valida exportação GeoJSON RFC 7946
        const geoRes = await request.get('./api/arvores/export?format=geojson');
        expect(geoRes.status()).toBe(200);
        const geo = await geoRes.json();
        expect(geo.type).toBe('FeatureCollection');
        expect(Array.isArray(geo.features)).toBe(true);

        // Valida exportação CSV UTF-8
        const csvRes = await request.get('./api/arvores/export?format=csv');
        expect(csvRes.status()).toBe(200);
        const csvText = await csvRes.text();
        expect(csvText).toContain('especie');
        expect(csvText).toContain('latitude');
    });
});

test.describe('Green Air — Autenticação e Recuperação de Senha', () => {
    test('Login exibe token CSRF e link funcional para recuperação de senha', async ({ page }) => {
        await page.goto('./login');

        await expect(page.locator('h1')).toContainText(/Entrar no Green Air/i);
        await expect(page.locator('input[name="_csrf"]')).toHaveAttribute('value', /.+/);

        await page.getByRole('link', { name: /Esqueci minha senha/i }).click();
        await expect(page).toHaveURL(/esqueci-senha/);
        await expect(page.locator('h1')).toContainText(/Esqueceu sua senha/i);
        await expect(page.locator('input[name="_csrf"]')).toHaveAttribute('value', /.+/);
    });

    test('Página 404 renderiza layout completo com navegação de retorno', async ({ page }) => {
        const res = await page.goto('./rota-que-nao-existe-teste-e2e');
        expect(res?.status()).toBe(404);
        await expect(page.locator('h1')).toContainText(/Página não encontrada/i);
    });

    test('Endpoints v5.0 de SEO (/sitemap.xml, /robots.txt), PWA (/manifest.webmanifest, /sw.js) e Clima (/api/clima) respondem corretamente', async ({ request }) => {
        const sitemap = await request.get('./sitemap.xml');
        expect(sitemap.status()).toBe(200);
        expect(await sitemap.text()).toContain('<urlset');

        const robots = await request.get('./robots.txt');
        expect(robots.status()).toBe(200);
        expect(await robots.text()).toContain('Sitemap:');

        const manifest = await request.get('./manifest.webmanifest');
        expect(manifest.status()).toBe(200);
        const manifestJson = await manifest.json();
        expect(manifestJson.short_name).toBe('Green Air');

        const sw = await request.get('./sw.js');
        expect(sw.status()).toBe(200);
        expect(await sw.text()).toContain('CACHE_NAME');

        const climate = await request.get('./api/clima');
        expect(climate.status()).toBe(200);
        const climateJson = await climate.json();
        expect(climateJson.success).toBe(true);

        const report = await request.get('./estatisticas/relatorio');
        expect(report.status()).toBe(200);
        expect(await report.text()).toContain('Boletim Técnico');
    });
});
