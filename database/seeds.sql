-- ============================================================
-- Green Air v3.0 — Seeds (dados iniciais)
-- ============================================================

USE green_air;

-- Níveis de usuário
INSERT INTO user_levels (name, min_points) VALUES
('Bronze', 0),
('Prata', 50),
('Ouro', 150),
('Diamante', 500),
('Lenda', 1000)
ON DUPLICATE KEY UPDATE name=VALUES(name);

-- Espécies de árvores
INSERT INTO tree_species (name, scientific_name) VALUES
('Ipê-Amarelo', 'Handroanthus albus'),
('Pau-Brasil', 'Paubrasilia echinata'),
('Jacarandá-Mimoso', 'Jacaranda mimosifolia'),
('Sibipiruna', 'Caesalpinia pluviosa'),
('Quaresmeira', 'Tibouchina granulosa'),
('Não identificada', NULL)
ON DUPLICATE KEY UPDATE name=VALUES(name);

-- Status de preservação
INSERT INTO tree_status (name, description) VALUES
('Saudável', 'Árvore em boas condições'),
('Necessita Poda', 'Galhos muito extensos ou tocando fios'),
('Risco de Queda', 'Tronco inclinado ou raízes expostas perigosamente'),
('Doente', 'Apresenta fungos, cupins ou folhas secas')
ON DUPLICATE KEY UPDATE name=VALUES(name);

-- Badges (conquistas)
INSERT INTO badges (slug, name, description, icon, color, criteria_type, criteria_value) VALUES
('first_tree', 'Primeira Árvore', 'Cadastrou sua primeira árvore', 'bi-tree', '#10B981', 'trees_count', 1),
('5_trees', 'Plantador', 'Cadastrou 5 árvores', 'bi-tree-fill', '#059669', 'trees_count', 5),
('10_trees', 'Guardião Verde', 'Cadastrou 10 árvores', 'bi-shield-check', '#047857', 'trees_count', 10),
('25_trees', 'Reflorestador', 'Cadastrou 25 árvores', 'bi-globe-americas', '#065F46', 'trees_count', 25),
('100_trees', 'Centurião', 'Cadastrou 100 árvores. Lendário!', 'bi-trophy-fill', '#F59E0B', 'trees_count', 100),
('first_suggestion', 'Voz Ativa', 'Enviou sua primeira sugestão', 'bi-lightbulb', '#8B5CF6', 'community_suggestions_count', 1),
('suggestion_accepted', 'Colaborador', 'Teve uma sugestão aceita', 'bi-patch-check', '#3B82F6', 'accepted_suggestions_count', 1),
('3_species', 'Explorador', 'Cadastrou 3 espécies diferentes', 'bi-binoculars', '#EC4899', 'distinct_species_count', 3),
('7_day_streak', 'Maratonista', '7 dias consecutivos', 'bi-fire', '#EF4444', 'streak_days', 7),
('first_update', 'Olho Vivo', 'Enviou primeira sugestão de atualização', 'bi-eye', '#14B8A6', 'tree_suggestions_count', 1)
ON DUPLICATE KEY UPDATE name = VALUES(name);

-- Usuário administrador (senha: admin123)
INSERT INTO users (name, email, password, role, level_id, points) VALUES
('Administrador', 'admin@greenair.com', '$2y$10$d7ztJPItR6.tRCFs3xyhcOoO6HCJdbGw15XTsnS.YU0ZA3CyvMJ0G', 'admin', 3, 0)
ON DUPLICATE KEY UPDATE name = VALUES(name), password = VALUES(password), role = VALUES(role);
