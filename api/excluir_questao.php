<?php
require_once '../includes/db.php';
session_start();

header('Content-Type: application/json');

// Adicione aqui sua verificação de se o usuário é realmente ADMIN
// if ($_SESSION['perfil'] !== 'admin') { exit; }

$id = $_GET['id'] ?? 0;

if ($id > 0) {
    try {
        $stmt = $pdo->prepare("DELETE FROM questoes WHERE id = ?");
        $result = $stmt->execute([$id]);
        
        if ($result) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Falha na execução']);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'ID inválido']);
}