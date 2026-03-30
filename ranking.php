<?php
require_once 'includes/db.php';
session_start();

include 'includes/header.php'; // Isso já verifica login e desenha o menu

// Verifica se a sessão do usuário não existe
if (!isset($_SESSION['user_id'])) {
    // Redireciona o "intruso" para a página de login
    header('Location: login.php');
    exit(); // Interrompe a execução do restante da página
}

require_once 'includes/db.php';
require_once 'includes/functions.php';
// ... restante do código da página

// Busca o Top 50 usuários
$stmt = $pdo->query("SELECT nome, avatar, xp, patente, nivel FROM usuarios ORDER BY xp DESC LIMIT 50");
$ranking = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Ranking Geral - Operação Concurso</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <div style="padding: 2rem; max-width: 800px; margin: 0 auto;">
        <h2 style="text-align: center; margin-bottom: 2rem; color: var(--gold);">LISTA DE CLASSIFICAÇÃO (TEMPORADA 2024)</h2>
        
        <div class="card">
            <table style="width: 100%; border-collapse: collapse; color: var(--text-main);">
                <thead>
                    <tr style="border-bottom: 2px solid var(--border); text-align: left;">
                        <th style="padding: 10px;">Pos.</th>
                        <th>Agente</th>
                        <th>Patente</th>
                        <th style="text-align: right;">XP</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($ranking as $index => $r): ?>
                    <tr style="border-bottom: 1px solid var(--border);">
                        <td style="padding: 15px; font-weight: bold;"><?= $index + 1 ?>º</td>
                        <td style="display: flex; align-items: center; gap: 10px; padding: 15px;">
                            <img src="<?= $r['avatar'] ?>" style="width: 30px; border-radius: 50%;">
                            <?= $r['nome'] ?> <span style="font-size: 0.7rem; color: var(--police-blue);">Nív. <?= $r['nivel'] ?></span>
                        </td>
                        <td class="rank-badge"><?= $r['patente'] ?></td>
                        <td style="text-align: right; font-weight: bold; color: var(--text-bright);"><?= number_format($r['xp'], 0, ',', '.') ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>