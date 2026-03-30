<?php
require_once '../includes/db.php';
require_once '../includes/functions.php';
session_start();

// Usando o ID da sessão que você definiu no sistema (ajuste se for user_id ou id_discord)
$quemCurtiuId = $_SESSION['usuario_id'] ?? $_SESSION['user_id'] ?? null;

if (!$quemCurtiuId || !isset($_POST['id'])) {
    echo json_encode(['success' => false, 'message' => 'Sessão inválida']);
    exit();
}

$comentarioId = (int)$_POST['id'];

try {
    $pdo->beginTransaction();

    // 1. Aumenta o like no comentário
    $stmt = $pdo->prepare("UPDATE comentarios SET likes = likes + 1 WHERE id = ?");
    $stmt->execute([$comentarioId]);

    // 2. Busca quem é o DONO do comentário e o ID da questão (para contexto)
    // Selecionamos o usuario_id (FK numérica) para facilitar a notificação
    $stmt = $pdo->prepare("SELECT usuario_id, questao_id FROM comentarios WHERE id = ?");
    $stmt->execute([$comentarioId]);
    $dadosComentario = $stmt->fetch(PDO::FETCH_ASSOC);

    // 3. Gera a notificação se o dono for outra pessoa
    if ($dadosComentario && $dadosComentario['usuario_id'] != $quemCurtiuId) {
        $msg = "❤️ " . ($_SESSION['nome'] ?? 'Alguém') . " curtiu sua análise técnica na questão #" . $dadosComentario['questao_id'];
        
        // Inserção direta ou via função criarNotificacao
        $stmtNotif = $pdo->prepare("INSERT INTO notificacoes (usuario_id, mensagem) VALUES (?, ?)");
        $stmtNotif->execute([$dadosComentario['usuario_id'], $msg]);
    }

    $pdo->commit();
    echo json_encode(['success' => true]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}