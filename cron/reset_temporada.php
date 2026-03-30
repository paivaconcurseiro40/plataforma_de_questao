<?php
require_once '../includes/db.php';

// 1. Arquivar ranking do ano que passou (Opcional - para histórico)
$anoAnterior = date('Y') - 1;

// 2. Resetar Usuários
$sql = "UPDATE usuarios SET xp = 0, nivel = 1, patente = 'Recruta', temporada_ano = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([date('Y')]);

echo "Ranking resetado para a temporada " . date('Y');
?>