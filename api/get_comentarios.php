<?php
require_once '../includes/db.php';
session_start();

// Pegamos o ID da questão e a página
$questao_id = isset($_GET['questao_id']) ? (int)$_GET['questao_id'] : 0;
$pagina = isset($_GET['p']) ? (int)$_GET['p'] : 1;
$itens_por_pagina = 10;
$offset = ($pagina - 1) * $itens_por_pagina;

try {
    $pdo->exec("SET NAMES utf8mb4");

    // A QUERY utiliza UNION para juntar o comentário da IA com os dos usuários
    // Parte da IA no get_comentarios.php
$sql = "
(SELECT 
    c.id, 
    c.questao_id, 
    c.texto, 
    NULL as pai_id,      -- IA não tem comentário pai
    c.curtidas,          -- Agora existem após o ALTER TABLE
    c.descurtidas,       -- Agora existem após o ALTER TABLE
    c.data_postagem,
    'IA' as tipo_autor,
    'INTELIGÊNCIA CENTRAL' as nome,
    'assets/img/ia_avatar.png' as avatar,
    'SISTEMA' as patente,
    '∞' as nivel,
    '0' as id_discord
FROM comentarios_ia c
WHERE c.questao_id = :qid1)

UNION ALL

(SELECT 
    cu.id, cu.questao_id, cu.texto, cu.pai_id, cu.curtidas, cu.descurtidas, cu.data_postagem,
    'USER' as tipo_autor,
    u.nome, u.avatar, u.patente, u.nivel, u.id_discord
FROM comentarios_user cu
INNER JOIN usuarios u ON cu.id_discord = u.id_discord
WHERE cu.questao_id = :qid2)

ORDER BY tipo_autor ASC, data_postagem DESC 
LIMIT :limit OFFSET :offset";

    $stmt = $pdo->prepare($sql);

    // BindValue para garantir que LIMIT e OFFSET sejam tratados como inteiros
    $stmt->bindValue(':qid1', $questao_id, PDO::PARAM_INT);
    $stmt->bindValue(':qid2', $questao_id, PDO::PARAM_INT);
    $stmt->bindValue(':limit', $itens_por_pagina, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

    $stmt->execute();
    $comentarios = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Limpa o buffer para evitar que espaços em branco corrompam o JSON
    if (ob_get_length()) ob_clean();
    
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($comentarios);

} catch (Exception $e) {
    if (ob_get_length()) ob_clean();
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => $e->getMessage()]);
}