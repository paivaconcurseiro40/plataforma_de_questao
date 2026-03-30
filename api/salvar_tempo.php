<?php
session_start();
require_once '../includes/db.php';

header('Content-Type: application/json');

$id_discord = $_SESSION['user_id'] ?? null;

if (!$id_discord) {
    echo json_encode(['success' => false, 'message' => 'Usuário não autenticado']);
    exit;
}

$duracao = isset($_POST['duracao']) ? (int)$_POST['duracao'] : 0;
// --- NOVOS CAMPOS ---
$materia = $_POST['materia'] ?? 'Geral';
$assunto = $_POST['assunto'] ?? '';

if ($duracao <= 0) {
    echo json_encode(['success' => false, 'message' => 'Duração inválida']);
    exit;
}

try {
    // 1. Salva a sessão incluindo MATERIA e ASSUNTO
    $stmt = $pdo->prepare("INSERT INTO historico_estudo (usuario_id, materia, assunto, segundos, data_sessao) VALUES (?, ?, ?, ?, NOW())");
    $stmt->execute([$id_discord, $materia, $assunto, $duracao]);

    // 2. Bônus de XP (mantido)
    $xp_bonus = floor($duracao / 300); 
    if ($xp_bonus > 0) {
        $stmt = $pdo->prepare("UPDATE usuarios SET xp = xp + ? WHERE id_discord = ?");
        $stmt->execute([$xp_bonus, $id_discord]);
    }

    echo json_encode([
        'success' => true, 
        'message' => 'Patrulha registrada!',
        'xp_ganho' => $xp_bonus
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Erro no servidor: ' . $e->getMessage()]);
}