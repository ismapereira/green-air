# Banco de Dados — Green Air v5.3

> **Compatibilidade:** O schema `green_air` da v3.x/v4.x foi 100% preservado sem migrações destrutivas. Na v5.1, execute `php database/migrate.php` — ou clique em **"Aplicar Migrations Pendentes"** diretamente em `/admin/sistema` (sem SSH!) — para criar de forma idempotente `idx_trees_lat_lng`, soft-delete (`trees.deleted_at`, `trees.deleted_by`), `tree_history`, `audit_logs` e `tree_followers`. Mesmo antes da migration, todos os models degradam graciosamente sem erros.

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

### `tree_history` (v5.0 — Aditiva)
Prontuário fitossanitário e linha do tempo de fotografias comparativas por espécime.

| Coluna             | Tipo           | Descrição                                                                 |
| ------------------ | -------------- | ------------------------------------------------------------------------- |
| id                 | INT PK AI      | Identificador único                                                       |
| tree_id            | INT            | Árvore associada (`trees.id`)                                             |
| user_id            | INT NULL       | Contribuidor/moderador responsável                                        |
| event_type         | VARCHAR(40)    | `created`, `updated`, `status_change`, `photo_update`, `suggestion_approved`, `restored` |
| previous_status_id | INT NULL       | Status anterior (em transições fitossanitárias)                           |
| new_status_id      | INT NULL       | Novo status                                                               |
| notes              | TEXT NULL      | Notas de campo ou descrição da alteração                                  |
| photo              | VARCHAR(255)   | Nome do arquivo fotográfico comparativo                                   |
| created_at         | TIMESTAMP      | Data/hora do marco                                                        |

### `audit_logs` (v5.0 — Aditiva)
Trilha de auditoria de governança e moderação exibida em `/admin/auditoria`.

| Coluna      | Tipo         | Descrição                                                   |
| ----------- | ------------ | ----------------------------------------------------------- |
| id          | BIGINT PK AI | Identificador único                                         |
| user_id     | INT NULL     | Ator responsável pela operação                              |
| action      | VARCHAR(80)  | Código da ação (`tree.soft_delete`, `tree.restore`, etc.)   |
| entity_type | VARCHAR(50)  | Tipo de entidade (`tree`, `user`, `suggestion`, etc.)       |
| entity_id   | INT NULL     | ID do registro afetado                                      |
| details     | TEXT NULL    | Metadados estruturados em JSON                              |
| ip_address  | VARCHAR(45)  | Endereço IP da requisição                                   |
| user_agent  | VARCHAR(255) | Agente do navegador                                         |
| created_at  | TIMESTAMP    | Momento do registro                                         |

### `tree_followers` (v5.1 — Aditiva)
Relacionamento de apadrinhamento/acompanhamento de árvores para envio automático de notificações.

| Coluna     | Tipo      | Descrição                                   |
| ---------- | --------- | ------------------------------------------- |
| id         | INT PK AI | Identificador único                         |
| user_id    | INT       | Guardião acompanhando (`users.id`)          |
| tree_id    | INT       | Árvore acompanhada (`trees.id`)             |
| created_at | TIMESTAMP | Data de início do acompanhamento            |

### `email_verifications` e Colunas OAuth em `users` (v5.2 — Aditiva)
- `users.google_id` (`VARCHAR(64) NULL UNIQUE`): identificador OpenID Connect (`sub`) do Google.
- `users.email_verified_at` (`TIMESTAMP NULL`): data de confirmação do e-mail (backfill automático para contas legadas).
- `email_verifications` (`id`, `user_id`, `token_hash` SHA-256, `expires_at`, `created_at`): tokens de uso único válidos por 24h.

### Índices de Performance

```sql
-- Consultas do mapa (filtros e Bounding Box v4.1)
CREATE INDEX idx_trees_species ON trees(species_id);
CREATE INDEX idx_trees_status ON trees(status_id);
CREATE INDEX idx_trees_lat_lng ON trees(latitude, longitude);
CREATE INDEX idx_trees_deleted_at ON trees(deleted_at);

-- Dashboard (contagens por período)
CREATE INDEX idx_trees_created ON trees(created_at);

-- Rankings de contribuidores
CREATE INDEX idx_trees_user ON trees(user_id);

-- Rate limiting de login
CREATE INDEX idx_login_attempts_email ON login_attempts(email, attempted_at);

-- Curadoria e fila de moderação por categoria + status (v5.3)
CREATE INDEX idx_community_cat_status ON community_suggestions(category, status);
```

## Seeds Padrão

- **5 níveis**: Bronze, Prata, Ouro, Diamante, Lenda
- **6 espécies**: Ipê-Amarelo, Pau-Brasil, Jacarandá, Sibipiruna, Quaresmeira, Não identificada
- **4 status**: Saudável, Necessita Poda, Risco de Queda, Doente
- **10 badges**: Primeira Árvore, Plantador, Guardião Verde, etc.
- **1 admin**: admin@greenair.com / admin123
