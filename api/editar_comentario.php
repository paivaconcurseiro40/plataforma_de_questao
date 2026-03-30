<?php
require_once '../includes/db.php';
session_start();

$id = (int)$_POST['id'];
$texto = trim($_POST['texto']);
$user_id = $_SESSION['user_id'] ?? null;

if (!$user_id || empty($texto)) {
    echo json_encode(['success' => false, 'message' => 'Dados inválidos.']);
    exit;
}

// Segurança: O WHERE garante que só o dono do id_discord edite o próprio comentário
$sql = "UPDATE comentarios_user SET texto = ? WHERE id = ? AND id_discord = ?";
$stmt = $pdo->prepare($sql);
$success = $stmt->execute([$texto, $id, $user_id]);

echo json_encode(['success' => $success && $stmt->rowCount() > 0]);