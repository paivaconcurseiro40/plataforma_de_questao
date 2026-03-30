<?php
require_once '../includes/db.php';
session_start();

if (isset($_SESSION['usuario_id'])) {
    $userId = $_SESSION['usuario_id'];

    // Atualiza todas as notificações não lidas desse usuário
    $stmt = $pdo->prepare("UPDATE notificacoes SET lida = 1 WHERE usuario_id = ? AND lida = 0");
    $stmt->execute([$userId]);
}

// Redireciona de volta para a página de onde o usuário veio
header("Location: " . $_SERVER['HTTP_REFERER']);
exit;