<?php
// Ativa o buffer de saída para evitar que qualquer erro de texto quebre o JSON
ob_start();

// Caminho absoluto para evitar erro 404 ou de inclusão
require_once __DIR__ . '/../../includes/db.php';

session_start();

// Limpa qualquer aviso ou espaço em branco que tenha sido gerado antes
ob_clean();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Sessão expirada.']);
    exit;
}

$comId = $_POST['comentario_id'] ?? 0;
$denId = $_POST['denuncia_id'] ?? 0;

if (!$comId || !$denId) {
    echo json_encode(['success' => false, 'error' => 'Dados incompletos.']);
    exit;
}

try {
    $pdo->beginTransaction();

    // 1. Apaga o comentário específico (tabela confirmada: comentarios_user)
    $st1 = $pdo->prepare("DELETE FROM comentarios_user WHERE id = ?");
    $st1->execute([$comId]);

    // 2. Finaliza a denúncia na tabela geral
    $st2 = $pdo->prepare("UPDATE denuncias_gerais SET status = 'resolvido' WHERE id = ?");
    $st2->execute([$denId]);

    $pdo->commit();
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

// Encerra a execução para garantir que nada mais seja enviado
exit;