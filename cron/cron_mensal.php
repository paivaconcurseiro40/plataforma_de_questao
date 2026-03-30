<?php
require_once 'includes/db.php'; // Ajuste o caminho

// 1. Busca Top 3 Pontuação Geral
$ranking = $pdo->query("SELECT nome FROM usuarios ORDER BY pontos DESC LIMIT 3")->fetchAll(PDO::FETCH_COLUMN);
$nomesRanking = implode(", ", $ranking);

// 2. Busca Top 3 Atividade no Mês (Quem mais resolveu questões nos últimos 30 dias)
$sqlAtividade = "SELECT u.nome, COUNT(h.id) as total 
                 FROM usuarios u 
                 JOIN historico_questoes h ON u.id = h.usuario_id 
                 WHERE h.data_resolucao >= DATE_SUB(NOW(), INTERVAL 1 MONTH)
                 GROUP BY u.id 
                 ORDER BY total DESC 
                 LIMIT 3";
$atividade = $pdo->query($sqlAtividade)->fetchAll(PDO::FETCH_COLUMN);
$nomesAtividade = implode(", ", $atividade);

$mensagem = "🏆 DESTAQUES DO MÊS\n\n" .
           "⭐ TOP RANKING: $nomesRanking\n" .
           "🔥 MAIS ATIVOS: $nomesAtividade\n\n" .
           "A Central parabeniza os operadores pelo excelente desempenho!";

// 3. Envia para todos
$pdo->prepare("INSERT INTO notificacoes (usuario_id, mensagem) SELECT id, ? FROM usuarios")->execute([$mensagem]);

echo "Relatório mensal disparado!";