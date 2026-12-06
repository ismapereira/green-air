-- ============================================================
-- Green Air v3.1 — Seed de Badges (Conquistas)
-- Executar após o schema.sql
-- ============================================================

INSERT INTO badges (slug, name, description, icon, color, criteria_type, criteria_value) VALUES
('first_tree',    'Primeira Árvore',   'Cadastrou sua primeira árvore',       '🌱', '#10B981', 'trees_count', 1),
('explorer',      'Explorador',        'Cadastrou 5 árvores',                 '🧭', '#3B82F6', 'trees_count', 5),
('guardian',      'Guardião Verde',    'Cadastrou 25 árvores',                '🛡️', '#8B5CF6', 'trees_count', 25),
('master',        'Mestre Verde',      'Cadastrou 100 árvores',               '👑', '#F59E0B', 'trees_count', 100),
('points_100',    'Centenário',        'Alcançou 100 pontos de contribuição',  '💯', '#EF4444', 'points', 100),
('points_500',    'Lenda Urbana',      'Alcançou 500 pontos de contribuição',  '🌟', '#F97316', 'points', 500),
('suggester',     'Colaborador',       'Fez sua primeira sugestão à comunidade','💡', '#06B6D4', 'suggestions_count', 1)
ON DUPLICATE KEY UPDATE name = VALUES(name);
