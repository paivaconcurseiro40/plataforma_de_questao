<?php
require_once '../../includes/db.php';
session_start();

// Verifica se é admin
if (!isset($_SESSION['user_id'])) exit;

$idDenuncia = $_POST['id'] ?? null;
$acao = $_POST['acao'] ?? null;

if ($idDenuncia && $acao) {
    // 1. Busca qual é a questão desta denúncia
    $stmt = $pdo->prepare("SELECT questao_id FROM denuncias_gabarito WHERE id = ?");
    $stmt->execute([$idDenuncia]);
    $denuncia = $stmt->fetch();

    if ($denuncia) {
        if ($acao === 'anular') {
            // Marca a questão como anulada para não aparecer mais nos filtros
            $up = $pdo->prepare("UPDATE questoes SET anulada = 1 WHERE id = ?");
            $up->execute([$denuncia['questao_id']]);
        }
        
        // 2. Marca a denúncia como resolvida
        $stmt = $pdo->prepare("UPDATE denuncias_gabarito SET status = 'resolvido' WHERE id = ?");
        $stmt->execute([$idDenuncia]);
        
        echo json_encode(['success' => true]);
    }
}