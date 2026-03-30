<?php
require_once '../includes/db.php';
session_start();

error_reporting(0); // Impede que avisos apareçam e quebrem o JSON
ini_set('display_errors', 0);
header('Content-Type: application/json');

// AJUSTADO: Agora usa 'user_id' para bater com seu auth.php
$id_discord = $_SESSION['user_id'] ?? null; 

if (!$id_discord) {
    echo json_encode(['success' => false, 'message' => 'Sessão não encontrada.']);
    exit;
}

$questao_id = (int)$_POST['questao_id'];
$texto = trim($_POST['texto']);
$pai_id = (!empty($_POST['pai_id']) && $_POST['pai_id'] != "0") ? (int)$_POST['pai_id'] : null;

try {
    // Salvando na tabela nova que você criou
    $sql = "INSERT INTO comentarios_user (questao_id, id_discord, texto, pai_id, data_postagem) 
            VALUES (:qid, :uid, :txt, :pai, NOW())";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':qid' => $questao_id,
        ':uid' => $id_discord,
        ':txt' => $texto,
        ':pai' => $pai_id
    ]);

    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

function renderizarComentario($texto) {
    // Transforma [color=#hex]texto[/color] em <span style="color:#hex">texto</span>
    $texto = preg_replace('/\[color=(.*?)\](.*?)\[\/color\]/is', '<span style="color:$1">$2</span>', $texto);
    
    // Transforma quebras de linha em <br> (para tirar o pre-wrap se desejar)
    return nl2br(htmlspecialchars($texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false));
}

// Na hora de exibir:
echo renderizarComentario($c['texto']);