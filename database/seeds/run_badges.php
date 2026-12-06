<?php
/**
 * Script de seed de badges via PHP — garante encoding UTF-8
 * Executar: php database/seeds/run_badges.php
 */

// Conexão direta sem bootstrap (evita dependência de env())
$dsn = 'mysql:host=localhost;dbname=green_air;charset=utf8mb4';
$db = new PDO($dsn, 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

$badges = [
    ['first_tree',  'Primeira Árvore',  'Cadastrou sua primeira árvore',             '🌱', '#10B981', 'trees_count', 1],
    ['explorer',    'Explorador',       'Cadastrou 5 árvores',                       '🧭', '#3B82F6', 'trees_count', 5],
    ['guardian',    'Guardião Verde',   'Cadastrou 25 árvores',                      '🛡️', '#8B5CF6', 'trees_count', 25],
    ['master',      'Mestre Verde',     'Cadastrou 100 árvores',                     '👑', '#F59E0B', 'trees_count', 100],
    ['points_100',  'Centenário',       'Alcançou 100 pontos de contribuição',        '💯', '#EF4444', 'points', 100],
    ['points_500',  'Lenda Urbana',     'Alcançou 500 pontos de contribuição',        '🌟', '#F97316', 'points', 500],
    ['suggester',   'Colaborador',      'Fez sua primeira sugestão à comunidade',     '💡', '#06B6D4', 'suggestions_count', 1],
];

$stmt = $db->prepare(
    "INSERT INTO badges (slug, name, description, icon, color, criteria_type, criteria_value) 
     VALUES (:slug, :name, :description, :icon, :color, :ctype, :cval)
     ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description), icon = VALUES(icon)"
);

foreach ($badges as $b) {
    $stmt->execute([
        'slug'        => $b[0],
        'name'        => $b[1],
        'description' => $b[2],
        'icon'        => $b[3],
        'color'       => $b[4],
        'ctype'       => $b[5],
        'cval'        => $b[6],
    ]);
}

echo count($badges) . " badges inseridas com sucesso!\n";
