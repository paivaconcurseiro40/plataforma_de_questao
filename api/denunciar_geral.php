<?php
require_once '../includes/db.php';
session_start();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') exit;

$id_alvo   = filter_input(INPUT_POST, 'id_alvo', FILTER_SANITIZE_NUMBER_INT);
$categoria = $_POST['categoria'] ?? 'questao'; // 'questao' ou 'comentario'
$tipo_erro = $_POST['tipo_erro'] ?? '';
$detalhes  = $_POST['detalhes'] ?? '';
$user_id   = $_SESSION['user_id'] ?? 0;

if (!$id_alvo || empty($detalhes)) {
    echo json_encode(['success' => false, 'error' => 'Preencha o relatório detalhado!']);
    exit;
}

try {
    $sql = "INSERT INTO denuncias_gerais (id_alvo, categoria, usuario_id, tipo_erro, detalhes) VALUES (?, ?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id_alvo, $categoria, $user_id, $tipo_erro, $detalhes]);

    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Erro interno no banco: ' . $e->getMessage()]);
}