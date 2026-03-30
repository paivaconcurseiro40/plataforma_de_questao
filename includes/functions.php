<?php
require_once 'db.php';

/**
 * Define a hierarquia oficial de patentes baseada no XP
 */
function obterPatente($xp)
{
    if ($xp >= 90000) return "Coronel";
    if ($xp >= 60000) return "Major";
    if ($xp >= 40000) return "Capitão";
    if ($xp >= 25000) return "Tenente";
    if ($xp >= 15000) return "Subtenente";
    if ($xp >= 10000) return "1º Sargento";
    if ($xp >= 6000)  return "2º Sargento";
    if ($xp >= 3000)  return "3º Sargento";
    if ($xp >= 1500)  return "Cabo";
    if ($xp >= 500)   return "Soldado";
    return "Recruta";
}

/**
 * Motor de Progressão: Adiciona XP e processa evoluções
 */
function adicionarXP($pdo, $id_discord, $quantidade) {
    $stmt = $pdo->prepare("SELECT id_discord, xp, nivel, patente FROM usuarios WHERE id_discord = ?");
    $stmt->execute([$id_discord]);
    $user = $stmt->fetch();

    if (!$user) return; 

    $novoXP = $user['xp'] + $quantidade;
    $novoNivel = floor($novoXP / 100) + 1;
    $novaPatente = obterPatente($novoXP);

    $upd = $pdo->prepare("UPDATE usuarios SET xp = ?, nivel = ?, patente = ? WHERE id_discord = ?");
    $upd->execute([$novoXP, $novoNivel, $novaPatente, $id_discord]);

    // Notificações
    if ($novoNivel > $user['nivel']) {
        criarNotificacao($pdo, $id_discord, "🎖️ EVOLUÇÃO: Você subiu para o nível $novoNivel!", 'nivel');
    }

    if ($novaPatente !== $user['patente']) {
        criarNotificacao($pdo, $id_discord, "⚔️ PROMOÇÃO: Você agora é " . strtoupper($novaPatente) . "!", 'patente');
    }
}

/**
 * Cria uma notificação no banco usando o ID_DISCORD
 */
function criarNotificacao($pdo, $id_discord, $mensagem, $tipo = 'anuncio')
{
    $stmt = $pdo->prepare("INSERT INTO notificacoes (usuario_id, mensagem, tipo, lida, data_notificacao) VALUES (?, ?, ?, 0, NOW())");
    $stmt->execute([$id_discord, $mensagem, $tipo]);
}

/**
 * Busca notificações (Usado no header.php)
 */
function buscarNotificacoes($pdo, $id_discord)
{
    $stmt = $pdo->prepare("
        SELECT * FROM notificacoes 
        WHERE usuario_id = ? 
        AND lida = 0 
        ORDER BY data_notificacao DESC
    ");
    $stmt->execute([$id_discord]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Utilitário para verificar conquistas ou patentes
 */
function atualizarPatente($pdo, $id_discord)
{
    $stmt = $pdo->prepare("SELECT xp FROM usuarios WHERE id_discord = ?");
    $stmt->execute([$id_discord]);
    $xp = $stmt->fetchColumn();

    $novaPatente = obterPatente($xp);
    $stmt = $pdo->prepare("UPDATE usuarios SET patente = ? WHERE id_discord = ?");
    $stmt->execute([$novaPatente, $id_discord]);

    return $novaPatente;
}