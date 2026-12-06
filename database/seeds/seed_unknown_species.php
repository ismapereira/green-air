<?php
/**
 * Seed: Adicionar espécie "Não identificada" para o botão "Não sei a espécie"
 */
$pdo = new PDO('mysql:host=localhost;dbname=green_air;charset=utf8mb4', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);

$stmt = $pdo->prepare("SELECT id FROM tree_species WHERE name = :n");
$stmt->execute(['n' => 'Não identificada']);

if ($stmt->fetch()) {
    echo "Espécie 'Não identificada' já existe.\n";
} else {
    $pdo->exec("INSERT INTO tree_species (name, scientific_name) VALUES ('Não identificada', NULL)");
    echo "Espécie 'Não identificada' adicionada com ID: " . $pdo->lastInsertId() . "\n";
}
