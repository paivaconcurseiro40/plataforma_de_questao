<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';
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

if (!isset($_SESSION['user_id'])) {
    header('Location: includes/auth.php');
    exit();
}

$userId = $_SESSION['user_id'];

// Busca dados detalhados do usuário
$stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id_discord = ?");
$stmt->execute([$userId]);
$u = $stmt->fetch();

// Calcula estatísticas básicas
$stmt = $pdo->prepare("SELECT COUNT(*) as total, SUM(acertou) as acertos FROM historico_questoes WHERE usuario_id = ?");
$stmt->execute([$userId]);
$stats = $stmt->fetch();

$totalQuestoes = $stats['total'] ?? 0;
$totalAcertos = $stats['acertos'] ?? 0;
$taxaAcerto = ($totalQuestoes > 0) ? round(($totalAcertos / $totalQuestoes) * 100, 1) : 0;
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Dossiê do Agente - <?= $u['nome'] ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="container-perfil" style="padding: 2rem; max-width: 900px; margin: 0 auto;">
    <div class="card" style="text-align: center; border-top: 5px solid var(--gold);">
        <img src="<?= $u['avatar'] ?>" style="width: 120px; height: 120px; border-radius: 50%; border: 4px solid var(--card-bg); margin-top: -60px; box-shadow: 0 4px 10px rgba(0,0,0,0.5);">
        <h2 style="margin-top: 15px; color: var(--text-bright);"><?= $u['nome'] ?></h2>
        <p style="color: var(--police-blue);">@<?= $u['username'] ?></p>
        <span class="rank-badge" style="font-size: 1.2rem;"><?= $u['patente'] ?></span>
        
        <div style="display: flex; justify-content: space-around; margin-top: 30px; border-top: 1px solid var(--border); padding-top: 20px;">
            <div>
                <small>NÍVEL</small>
                <div style="font-size: 1.5rem; color: var(--police-blue); font-weight: bold;"><?= $u['nivel'] ?></div>
            </div>
            <div>
                <small>XP TOTAL</small>
                <div style="font-size: 1.5rem; color: var(--police-blue); font-weight: bold;"><?= $u['xp'] ?></div>
            </div>
            <div>
                <small>TAXA DE ACERTO</small>
                <div style="font-size: 1.5rem; color: var(--success); font-weight: bold;"><?= $taxaAcerto ?>%</div>
            </div>
        </div>
    </div>

    <div class="card" style="margin-top: 20px;">
        <h3>Medalhas de Temporada (<?= $u['temporada_ano'] ?>)</h3>
        <p style="color: gray; font-size: 0.9rem;">As patentes e o ranking resetam anualmente. Continue treinando!</p>
        <div style="display: flex; gap: 10px; margin-top: 10px;">
            <?php if($totalQuestoes >= 100): ?> 🎖️ Veterano de 100 Missões <?php endif; ?>
            <?php if($taxaAcerto >= 80 && $totalQuestoes > 50): ?> 🎯 Atirador de Elite <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>