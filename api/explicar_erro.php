<?php
require_once '../includes/db.php';
header('Content-Type: application/json; charset=utf-8');

// Captura o ID
$questao_id = isset($_POST['questao_id']) ? (int)$_POST['questao_id'] : 0;

if ($questao_id <= 0) {
    echo json_encode(['success' => false, 'error' => 'ID de questão inválido.']);
    exit;
}

try {
    // 1. Verifica se já existe para não gastar API
    $stmt = $pdo->prepare("SELECT texto FROM comentarios_ia WHERE questao_id = ?");
    $stmt->execute([$questao_id]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => true, 'message' => 'IA já comentou']);
        exit;
    }

    // 2. Busca dados da questão
    $stmt = $pdo->prepare("SELECT texto_questao, resposta_correta, materia FROM questoes WHERE id = ?");
    $stmt->execute([$questao_id]);
    $q = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$q) {
        echo json_encode(['success' => false, 'error' => 'Questão não encontrada no banco.']);
        exit;
    }

    // 3. Configuração Gemini
    $api_key = "AIzaSyCxgtZFg1-5dRkXjdtQ4XvsXx5uMVqYjVc"; // <--- COLOQUE SUA CHAVE AQUI
    $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=" . $api_key;

    $prompt = "Aja como um instrutor policial experiente e motivador. 
Explique de forma HUMANIZADA e TÉCNICA por que a alternativa {$q['resposta_correta']} está correta.

REGRAS DE OURO:
1. Comece com uma saudação curta e encorajadora.
2. Seja direto: use no máximo 3 parágrafos curtos ou tópicos.
3. Foque no 'pulo do gato' (o detalhe técnico que define a questão).
4. Use apenas as tags [b] para negrito e [color=#HEX] para destacar termos jurídicos. Não use asteriscos.
5. Resuma: Não repita o enunciado, vá direto ao ponto jurídico.

Dados da questão de {$q['materia']}: " . strip_tags($q['texto_questao']);

    $payload = json_encode([
        "contents" => [["parts" => [["text" => $prompt]]]]
    ]);

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    $result = curl_exec($ch);
    $response = json_decode($result, true);
    curl_close($ch);

    $texto_ia = $response['candidates'][0]['content']['parts'][0]['text'] ?? null;

    if ($texto_ia) {
        $ins = $pdo->prepare("INSERT INTO comentarios_ia (questao_id, texto) VALUES (?, ?)");
        $ins->execute([$questao_id, $texto_ia]);
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'A IA não gerou resposta. Verifique a chave API.']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
