<?php
/**
 * API DE GESTÃO - OPERAÇÃO CONCURSO
 * Versão: 4.1 (Suporte a Filtros IA e Higienização)
 */

require_once '../../includes/db.php';
session_start();

header('Content-Type: application/json');

// Proteção básica de sessão para evitar chamadas externas à API
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Acesso negado: Sessão inválida.']);
    exit;
}

$acao = $_POST['acao'] ?? null;

try {
    if ($acao === 'deletar_massa') {
        $ids = $_POST['ids'] ?? [];
        if (!empty($ids)) {
            // Garante que os IDs sejam inteiros para segurança adicional
            $ids = array_map('intval', $ids);
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            
            $stmt = $pdo->prepare("DELETE FROM questoes WHERE id IN ($placeholders)");
            $stmt->execute($ids);
            
            echo json_encode(['success' => true, 'count' => $stmt->rowCount()]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Nenhum ID selecionado.']);
        }
    } 
    
    elseif ($acao === 'editar_completo') {
        // Atualizado para incluir Matéria e Assunto que a IA agora gera
        $sql = "UPDATE questoes SET 
                enunciado = ?, 
                resposta_correta = ?, 
                nivel = ?, 
                escolaridade = ?, 
                esfera = ?, 
                cargo = ?,
                materia = ?,
                assunto = ?
                WHERE id = ?";
        
        $stmt = $pdo->prepare($sql);
        $success = $stmt->execute([
            $_POST['enunciado'], 
            strtoupper($_POST['gabarito']), // Normaliza gabarito para maiúsculo
            $_POST['nivel'],
            $_POST['escolaridade'], 
            $_POST['esfera'], 
            $_POST['cargo'],
            $_POST['materia'],
            $_POST['assunto'],
            (int)$_POST['id']
        ]);

        echo json_encode(['success' => $success]);
    } 
    
    else {
        echo json_encode(['success' => false, 'error' => 'Ação não reconhecida.']);
    }

} catch (Exception $e) {
    // Retorna o erro amigável para o front-end
    echo json_encode(['success' => false, 'error' => 'Erro na Base de Dados: ' . $e->getMessage()]);
}