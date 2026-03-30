<?php
require_once '../includes/db.php';
session_start();

header('Content-Type: application/json');

// Ajustado para bater com seu auth.php
$usuario_id = $_SESSION['user_id'] ?? null; 

if (!$usuario_id) {
    echo json_encode(['success' => false, 'message' => 'Login necessário']);
    exit;
}

$comentario_id = (int)$_POST['comentario_id'];
$tipo_voto = $_POST['tipo']; // 'gostei' ou 'nao_gostei'
$tipo_autor = $_POST['tipo_autor']; // 'IA' ou 'USER' (enviado pelo JS)

// Define qual a tabela alvo do comentário
$tabela_comentarios = ($tipo_autor === 'IA') ? 'comentarios' : 'comentarios_user';

try {
    $pdo->beginTransaction();

    // 1. Verifica se já existe um voto deste usuário para este comentário específico (filtrando por autor)
    $stmt = $pdo->prepare("SELECT id, tipo FROM comentarios_votos WHERE comentario_id = ? AND usuario_id = ? AND tipo_autor = ?");
    $stmt->execute([$comentario_id, $usuario_id, $tipo_autor]);
    $voto_existente = $stmt->fetch();

    if ($voto_existente) {
        if ($voto_existente['tipo'] === $tipo_voto) {
            // Remove o voto se clicar no mesmo botão
            $stmt = $pdo->prepare("DELETE FROM comentarios_votos WHERE id = ?");
            $stmt->execute([$voto_existente['id']]);
        } else {
            // Altera o voto se clicar no oposto
            $stmt = $pdo->prepare("UPDATE comentarios_votos SET tipo = ? WHERE id = ?");
            $stmt->execute([$tipo_voto, $voto_existente['id']]);
        }
    } else {
        // Insere novo voto com a flag do tipo_autor
        $stmt = $pdo->prepare("INSERT INTO comentarios_votos (comentario_id, usuario_id, tipo, tipo_autor) VALUES (?, ?, ?, ?)");
        $stmt->execute([$comentario_id, $usuario_id, $tipo_voto, $tipo_autor]);
    }

    // 2. Recalcula os totais filtrando por tipo_autor
    $stmtGostei = $pdo->prepare("SELECT COUNT(*) FROM comentarios_votos WHERE comentario_id = ? AND tipo_autor = ? AND tipo = 'gostei'");
    $stmtGostei->execute([$comentario_id, $tipo_autor]);
    $total_gostei = $stmtGostei->fetchColumn();

    $stmtNaoGostei = $pdo->prepare("SELECT COUNT(*) FROM comentarios_votos WHERE comentario_id = ? AND tipo_autor = ? AND tipo = 'nao_gostei'");
    $stmtNaoGostei->execute([$comentario_id, $tipo_autor]);
    $total_nao_gostei = $stmtNaoGostei->fetchColumn();

    // 3. Atualiza a contagem na tabela CORRETA (comentarios ou comentarios_user)
    $stmtUpdate = $pdo->prepare("UPDATE $tabela_comentarios SET curtidas = ?, descurtidas = ? WHERE id = ?");
    $stmtUpdate->execute([$total_gostei, $total_nao_gostei, $comentario_id]);

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'novas_curtidas' => $total_gostei,
        'novas_descurtidas' => $total_nao_gostei
    ]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}