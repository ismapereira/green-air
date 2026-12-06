# Design System — "Herbário Contemporâneo" (Green Air v4.0)

O Design System do Green Air v4.0 adota uma estética **Editorial Botânico Premium**, inspirada em pranchas contemporâneas de herbário científico e atlas cartográficos modernos. Todas as definições estão centralizadas em [resources/css/app.css](../resources/css/app.css) usando Tailwind CSS v4 (`@theme`).

---

## 1. Princípios Estéticos

- **Clareza Editorial:** superfícies em papel linho quente (`#F9F8F4`) e branco puro (`#FFFFFF`) com bordas arquitetônicas finas (`1px #E5E1D8`), evitando excesso de sombras artificiais ou glassmorphism sobreposto.
- **Identidade Memorável (Prancha de Espécime):** cada árvore recebe código tabular (`#GA-0042`), título em serifa editorial, nome científico em itálico e coordenadas em fonte monoespaçada.
- **Performance Cartográfica:** nenhuma transição global (`* { transition }`), garantindo pan e zoom fluidos a 60fps no Leaflet.
- **Consistência Total:** área pública, painel do contribuidor e painel administrativo compartilham exatamente os mesmos tokens, componentes e linguagem visual.

---

## 2. Tipografia

| Função | Fonte | Uso |
| :--- | :--- | :--- |
| **Display / Editorial** | `Fraunces` (Optical Size) | Títulos principais, nomes populares de espécies e nomes científicos em itálico |
| **Interface / Corpo** | `Plus Jakarta Sans` | Navegação, botões, formulários, descrições e tabelas |
| **Dados / Coordenadas** | `JetBrains Mono` (`tabular-nums`) | Coordenadas GPS, códigos `#GA-0042`, contadores e paginação |

---

## 3. Paleta Cromática (`@theme`)

### Superfícies & Linhas
- `--color-canvas`: `#F9F8F4` (Fundo editorial principal)
- `--color-surface`: `#FFFFFF` (Cards e pranchas)
- `--color-linen` / `--color-surface-subtle`: `#F2EFE9` (Fundos secundários e pílulas)
- `--color-line` / `--color-stone-line`: `#E5E1D8` (Bordas finas)

### Tinta (Contraste WCAG AA/AAA)
- `--color-ink-950`: `#151A17` (Títulos)
- `--color-ink-800`: `#252E28` (Corpo forte)
- `--color-ink-600`: `#4A554E` (Texto corrido)
- `--color-ink-400`: `#7F8B84` (Metadados)

### Cor Dominante — Verde Mata Atlântica (`canopy`)
- `canopy-950` (`#0B2117`), `canopy-900` (`#143627`), `canopy-800` (`#173F2B`), `canopy-700` (`#1B5036`), `canopy-50` (`#EEF6F1`)

### Acento Cirúrgico — Terracota Botânico (`terracotta`)
- `terracotta-500` (`#C26D3A`), `terracotta-600` (`#A5582A`), `terracotta-50` (`#FCF4EE`)

### Semântica de Saúde Arbórea (Mapa, Badges, Fichas e Gráficos)
| Estado | Token | Hex |
| :--- | :--- | :--- |
| **Saudável** | `--color-status-healthy` | `#1E7F4E` |
| **Necessita Poda** | `--color-status-pruning` | `#C97A16` |
| **Risco de Queda** | `--color-status-risk` | `#C43E3E` |
| **Doente** | `--color-status-sick` | `#7C4DBA` |
