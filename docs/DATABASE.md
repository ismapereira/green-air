# Banco de Dados — Green Air v4.0

> **Compatibilidade:** O schema `green_air` da v3.x foi 100% preservado sem migrações destrutivas. Na v4.0, a tabela `tree_suggestions` foi ativada para o fluxo colaborativo de sugestões de atualização diretamente na ficha de cada árvore.

## Diagrama Relacional

```
┌──────────────┐     ┌──────────────┐     ┌──────────────┐
│  user_levels │     │    users     │     │   badges     │
│──────────────│     │──────────────│     │──────────────│
│ id           │◄────│ level_id     │     │ id           │
│ name         │     │ id           │────►│ slug         │
│ min_points   │     │ name         │     │ name         │
└──────────────┘     │ email        │     │ criteria_*   │
                     │ password     │     └──────┬───────┘
                     │ role         │            │
                     │ points       │     ┌──────▼───────┐
                     └──────┬───────┘     │ user_badges  │
                            │             │──────────────│
                   ┌────────┤             │ user_id      │
                   │        │             │ badge_id     │
            ┌──────▼──────┐ │             └──────────────┘
            │    trees    │ │
            │─────────────│ │
            │ id          │ │     ┌──────────────┐
            │ user_id     │─┘     │ tree_species │
            │ species_id  │──────►│ id           │
            │ status_id   │──┐    │ name         │
            │ latitude    │  │    │ scientific_* │
            │ longitude   │  │    └──────────────┘
            │ photo       │  │
            └──────┬──────┘  │    ┌──────────────┐
                   │         └───►│ tree_status  │
                   │              │ id           │
            ┌──────▼──────┐       │ name         │
            │contributions│       │ description  │
            │    _log     │       └──────────────┘
            │─────────────│
            │ user_id     │
            │ tree_id     │
            │ action      │
            │ points_*    │
            └─────────────┘
```

## Tabelas

### `users`
Usuários da plataforma.

| Coluna     | Tipo         | Descrição                          |
| ---------- | ------------ | ---------------------------------- |
| id         | INT PK AI    | Identificador único                |
| name       | VARCHAR(100) | Nome completo                      |
| email      | VARCHAR(100) | E-mail (unique)                    |
| password   | VARCHAR(255) | Hash bcrypt                        |
| photo      | VARCHAR(255) | Caminho da foto de perfil          |
| role       | ENUM         | user, moderator, admin             |
| level_id   | INT FK       | Nível atual (user_levels)          |
| points     | INT          | Pontos acumulados                  |
| created_at | TIMESTAMP    | Data de criação                    |

### `trees`
Árvores cadastradas no sistema.

| Coluna       | Tipo          | Descrição                        |
| ------------ | ------------- | -------------------------------- |
| id           | INT PK AI     | Identificador único              |
| user_id      | INT FK        | Quem cadastrou                   |
| species_id   | INT FK        | Espécie (tree_species)           |
| status_id    | INT FK        | Status (tree_status)             |
| latitude     | DECIMAL(10,8) | Latitude GPS                     |
| longitude    | DECIMAL(11,8) | Longitude GPS                    |
| address      | VARCHAR(255)  | Endereço aproximado              |
| size         | VARCHAR(50)   | Pequeno, Médio, Grande           |
| age_approx   | INT           | Idade aproximada em anos         |
| observations | TEXT          | Observações livres               |
| photo        | VARCHAR(255)  | Caminho da foto                  |
| created_at   | TIMESTAMP     | Data de cadastro                 |

### `tree_species`
Catálogo de espécies.

| Coluna          | Tipo         | Descrição            |
| --------------- | ------------ | -------------------- |
| id              | INT PK AI    | Identificador        |
| name            | VARCHAR(100) | Nome popular         |
| scientific_name | VARCHAR(100) | Nome científico      |

### `tree_status`
Status de preservação.

| Coluna      | Tipo         | Descrição               |
| ----------- | ------------ | ----------------------- |
| id          | INT PK AI    | Identificador           |
| name        | VARCHAR(50)  | Nome do status          |
| description | VARCHAR(255) | Descrição do status     |

### Índices de Performance

```sql
-- Consultas do mapa (filtros)
CREATE INDEX idx_trees_species ON trees(species_id);
CREATE INDEX idx_trees_status ON trees(status_id);

-- Dashboard (contagens por período)
CREATE INDEX idx_trees_created ON trees(created_at);

-- Rankings de contribuidores
CREATE INDEX idx_trees_user ON trees(user_id);

-- Rate limiting de login
CREATE INDEX idx_login_attempts_email ON login_attempts(email, attempted_at);
```

## Seeds Padrão

- **5 níveis**: Bronze, Prata, Ouro, Diamante, Lenda
- **6 espécies**: Ipê-Amarelo, Pau-Brasil, Jacarandá, Sibipiruna, Quaresmeira, Não identificada
- **4 status**: Saudável, Necessita Poda, Risco de Queda, Doente
- **10 badges**: Primeira Árvore, Plantador, Guardião Verde, etc.
- **1 admin**: admin@greenair.com / admin123
