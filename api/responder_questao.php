<?php
require_once '../includes/db.php';
require_once '../includes/functions.php';
session_start();

// Verifica se a sessão do usuário não existe
if (!isset($_SESSION['user_id'])) {
    // Redireciona o "intruso" para a página de login
    header('Location: login.php');
    exit(); // Interrompe a execução do restante da página
}

require_once 'includes/db.php';
require_once 'includes/functions.php';
// ... restante do código da página

$data = json_decode(file_get_contents('php://input'), true);
$userId = $_SESSION['user_id'];
$questaoId = $data['questao_id'];
$respostaDada = $data['resposta'];

// 1. Verifica se está correta
$stmt = $pdo->prepare("SELECT resposta_correta FROM questoes WHERE id = ?");
$stmt->execute([$questaoId]);
$questao = $stmt->fetch();

$acertou = ($questao['resposta_correta'] === $respostaDada);

// 2. Grava no histórico
$stmt = $pdo->prepare("INSERT INTO historico_questoes (usuario_id, q_id, acertou) VALUES (?, ?, ?)");
$stmt->execute([$userId, $questaoId, $acertou ? 1 : 0]);

// 3. Se acertou, ganha 10 XP
if ($acertou) {
    adicionarXP($pdo, $userId, 10);
}

echo json_encode([
    'correto' => $acertou,
    'gabarito' => $questao['resposta_correta']
]);