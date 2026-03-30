<?php
// 1. Configurações de erro e Headers (Sempre no topo)
error_reporting(0); // Impede que avisos do PHP "sujem" o JSON
ini_set('display_errors', 0);
header('Content-Type: application/json; charset=utf-8');

require_once '../includes/db.php'; 
session_start();

// Limpa qualquer saída acidental (espaços, BOM)
if (ob_get_length()) ob_clean();

// 2. Verificação de Sessão
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Sessão expirada.']);
    exit;
}

$id_comentario = $_POST['id'] ?? 0;
$id_usuario = $_SESSION['user_id'];

try {
    // 3. Execução da Lógica
    // Verificamos se o comentário pertence ao usuário antes de deletar
    $stmt = $pdo->prepare("DELETE FROM comentarios_user WHERE id = ? AND id_discord = ?");
    $stmt->execute([$id_comentario, $id_usuario]);

    if ($stmt->rowCount() > 0) {
        $response = ['success' => true];
    } else {
        $response = ['success' => false, 'error' => 'Comentário não encontrado ou você não tem permissão.'];
    }
} catch (Exception $e) {
    $response = ['success' => false, 'error' => 'Erro interno no banco de dados.'];
}

// 4. Resposta Única e Final
echo json_encode($response);
exit;