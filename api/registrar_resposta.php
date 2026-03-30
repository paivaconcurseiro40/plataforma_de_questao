<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php'; // Garante o acesso à função adicionarXP e obterPatente
header('Content-Type: application/json');

// 1. Identificação do Usuário (Usando as chaves de sessão que você utiliza)
$id_discord = $_SESSION['usuario_id'] ?? $_SESSION['user_id'] ?? $_SESSION['id_discord'] ?? null;

if (!$id_discord) {
    echo json_encode(['success' => false, 'message' => 'Sessão não encontrada. Faça login novamente.']);
    exit;
}

// 2. Captura de dados do formulário (POST)
$questao_id = isset($_POST['questao_id']) ? (int)$_POST['questao_id'] : 0;
$resultado_texto = $_POST['resultado'] ?? ''; // Espera 'acerto' ou 'erro'
$acertou_num = ($resultado_texto === 'acerto') ? 1 : 0;

try {
    $pdo->beginTransaction();

    // 3. ANTI-FARM: Verifica se o usuário já resolveu ESTA questão HOJE
    $stmt = $pdo->prepare("SELECT id FROM historico_questoes 
                           WHERE usuario_id = ? AND questao_id = ? 
                           AND DATE(data_resolucao) = CURDATE() LIMIT 1");
    $stmt->execute([$id_discord, $questao_id]);
    $ja_resolveu_hoje = $stmt->fetch();

    $xp_ganho = 0;

    // 4. Registro no Histórico: Gravamos todas as tentativas para fins estatísticos
    $stmt = $pdo->prepare("INSERT INTO historico_questoes (usuario_id, questao_id, acertou, data_resolucao) 
                           VALUES (?, ?, ?, NOW())");
    $stmt->execute([$id_discord, $questao_id, $acertou_num]);

    // 5. Processamento de Recompensa: Só ganha XP/Pontos se for a primeira vez no dia para essa questão
    if (!$ja_resolveu_hoje) {
        // Define XP: 10 para acerto, 3 para erro
        $xp_ganho = ($acertou_num === 1) ? 100 : 5;

        // Chamada da função centralizada de progressão
        // Ela já cuida do XP, Nível, Patente e Notificações internamente
        adicionarXP($pdo, $id_discord, $xp_ganho);

        // Se acertou, incrementamos também os "pontos" (contador de acertos totais)
        if ($acertou_num === 1) {
            $stmt = $pdo->prepare("UPDATE usuarios SET pontos = pontos + 1 WHERE id_discord = ?");
            $stmt->execute([$id_discord]);
        }
    }

    $pdo->commit();

    // 6. Resposta para o JavaScript
    // Buscamos os dados atualizados para retornar ao Front-end
    $stmt = $pdo->prepare("SELECT nivel, xp, patente FROM usuarios WHERE id_discord = ?");
    $stmt->execute([$id_discord]);
    $usuarioAtualizado = $stmt->fetch(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'xp_ganho' => $xp_ganho,
        'novo_nivel' => $usuarioAtualizado['nivel'] ?? 1,
        'patente_atual' => $usuarioAtualizado['patente'] ?? 'Recruta',
        'resultado' => $resultado_texto,
        'questao_id' => $questao_id,
        'ja_resolvida_hoje' => (bool)$ja_resolveu_hoje
    ]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    
    // Log do erro para o desenvolvedor
    error_log("Erro ao registrar resposta: " . $e->getMessage());
    
    echo json_encode([
        'success' => false, 
        'message' => 'Erro interno ao processar sua resposta.'
    ]);
}