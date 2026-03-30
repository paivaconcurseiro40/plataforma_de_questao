<?php
require_once '../includes/db.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id'])) {
    $qId = $_POST['questao_id'];
    $motivo = $_POST['motivo'];
    $uId = $_SESSION['user_id'];

    $stmt = $pdo->prepare("INSERT INTO denuncias_gabarito (questao_id, usuario_id, motivo) VALUES (?, ?, ?)");
    $stmt->execute([$qId, $uId, $motivo]);

    echo json_encode(['success' => true]);
}