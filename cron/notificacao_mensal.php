<?php
require_once '../includes/db.php';

// 1. Buscar Top 3 Ranking (Pontos/XP)
$stmt_ranking = $pdo->query("SELECT nome FROM usuarios ORDER BY pontos DESC LIMIT 3");
$top_ranking = $stmt_ranking->fetchAll(PDO::FETCH_COLUMN);
$nomes_ranking = implode(", ", $top_ranking);

// 2. Buscar Top 3 Tempo de Estudo (Supõe que você tenha a coluna 'tempo_estudo_segundos')
// Se não tiver, pode usar a contagem de questões resolvidas no mês
$stmt_tempo = $pdo->query("SELECT nome FROM usuarios ORDER BY tempo_estudo_segundos DESC LIMIT 3");
$top_tempo = $stmt_tempo->fetchAll(PDO::FETCH_COLUMN);
$nomes_tempo = implode(", ", $top_tempo);

$mes_anterior = date('F', strtotime('last month'));

$msg_final = "🏆 DESTAQUES DE " . strtoupper($mes_anterior) . ":\n" .
             "Top Ranking: $nomes_ranking\n" .
             "Top Operadores (Tempo): $nomes_tempo\n" .
             "Parabéns aos envolvidos!";

// 3. Disparar para todos
$sql_bulk = "INSERT INTO notificacoes (usuario_id, mensagem) SELECT id, :msg FROM usuarios";
$pdo->prepare($sql_bulk)->execute([':msg' => $msg_final]);

echo "Notificações mensais enviadas com sucesso.";