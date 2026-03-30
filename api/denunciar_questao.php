<?php
require_once '../includes/db.php';
session_start();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $qId  = $_POST['questao_id'] ?? 0;
    $tipo = $_POST['tipo'] ?? '';
    $obs  = $_POST['obs'] ?? '';
    $uId  = $_SESSION['user_id'] ?? 0; // ID do usuário logado

    if ($qId > 0 && !empty($tipo)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO denuncias_questoes (questao_id, usuario_id, tipo_erro, comentario, status) VALUES (?, ?, ?, ?, 'pendente')");
            $stmt->execute([$qId, $uId, $tipo, $obs]);
            
            echo json_encode(['success' => true]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'error' => 'Erro no banco: ' . $e->getMessage()]);
        }
    } else {
        echo json_encode(['success' => false, 'error' => 'Dados incompletos.']);
    }
}