<?php
require_once '../includes/db.php';
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Usuário não autenticado']);
    exit;
}

$userId = $_SESSION['user_id'];
$periodo = $_GET['periodo'] ?? 'hoje';

// Ajuste do filtro de data
switch ($periodo) {
    case 'semana':
    case '7dias':
        $where = "AND h.data_resolucao >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
        break;
    case 'mes':
    case '30dias':
        $where = "AND h.data_resolucao >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
        break;
    default: // hoje
        $where = "AND DATE(h.data_resolucao) = CURDATE()";
        break;
}

try {
    /* LÓGICA ATUALIZADA:
       1. Pegamos o histórico (h).
       2. INNER JOIN com questoes (q) usando h.questao_id = q.id.
       3. Usamos a coluna q.materia (que já contém o nome da disciplina).
    */
    $sql = "SELECT 
                COALESCE(q.materia, 'Sem Disciplina') as disciplina, 
                CAST(SUM(CASE WHEN h.acertou = 1 THEN 1 ELSE 0 END) AS UNSIGNED) as total_acertos, 
                CAST(SUM(CASE WHEN h.acertou = 0 THEN 1 ELSE 0 END) AS UNSIGNED) as total_erros 
            FROM historico_questoes h
            INNER JOIN questoes q ON h.questao_id = q.id
            WHERE h.usuario_id = ? $where 
            GROUP BY q.materia
            ORDER BY total_acertos DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$userId]);
    $dados = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Garantir que os valores voltem como números para o JavaScript
    foreach ($dados as &$linha) {
        $linha['total_acertos'] = (int)$linha['total_acertos'];
        $linha['total_erros'] = (int)$linha['total_erros'];
    }

    echo json_encode($dados);

} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}