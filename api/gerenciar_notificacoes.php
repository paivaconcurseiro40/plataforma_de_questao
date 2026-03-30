<?php
session_start();
require_once '../includes/db.php';
header('Content-Type: application/json');

$discord_id = $_SESSION['user_id'] ?? $_SESSION['id_discord'] ?? null;

if (!$discord_id) {
    echo json_encode(['success' => false, 'message' => 'Não autenticado']);
    exit;
}

$acao = $_GET['acao'] ?? 'listar';

try {
    // Pegamos o ID numérico do usuário baseado no discord_id para usar nas notificações
    $stmtUser = $pdo->prepare("SELECT id FROM usuarios WHERE id_discord = ?");
    $stmtUser->execute([$discord_id]);
    $userIdInterno = $stmtUser->fetchColumn();

    if (!$userIdInterno) throw new Exception("Usuário não encontrado.");

    if ($acao === 'deletar') {
        $id = (int)$_GET['id'];
        $pdo->prepare("DELETE FROM notificacoes WHERE id = ? AND usuario_id = ?")->execute([$id, $userIdInterno]);
        echo json_encode(['success' => true]);
    } elseif ($acao === 'limpar') {
        $pdo->prepare("DELETE FROM notificacoes WHERE usuario_id = ?")->execute([$userIdInterno]);
        echo json_encode(['success' => true]);
    } else {
        // LISTAR COM PAGINAÇÃO
        $limit = 5;
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $offset = ($page - 1) * $limit;

        // Conta o total de notificações do usuário
        $totalStmt = $pdo->prepare("SELECT COUNT(*) FROM notificações WHERE usuario_id = (SELECT id FROM usuarios WHERE id_discord = ?)");
        $totalStmt->execute([$discord_id]);
        $totalRegistros = $totalStmt->fetchColumn();
        $totalPaginas = ceil($totalRegistros / $limit);

        // Busca os dados...
        // No echo json_encode, envie:
        echo json_encode([
            'success' => true,
            'notificacoes' => $notificacoes,
            'total_paginas' => $totalPaginas,
            'pagina_atual' => $page,
            'total_registros' => $totalRegistros
        ]);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
