<?php

/**
 * MOTOR DE INFILTRAÇÃO DE DADOS - OPERAÇÃO CONCURSO
 * Versão: 4.0 (IA Multi-PDF com Classificação Tática)
 */

set_time_limit(0);
require_once '../includes/db.php';
session_start();

// Chave da API do Gemini
$apiKey = "AIzaSyCxgtZFg1-5dRkXjdtQ4XvsXx5uMVqYjVc";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['pdf_prova'])) {

    // 1. Captura de Meta-Dados de Contingência
    $bancaBackup = $_POST['banca_manual'] ?? 'Não informada';
    $anoBackup   = $_POST['ano_manual'] ?? date('Y');
    $instBackup  = $_POST['inst_manual'] ?? 'Não informada';

    // 2. Preparação do Prompt com Novos Filtros
    $pdfProvaData = base64_encode(file_get_contents($_FILES['pdf_prova']['tmp_name']));

    $prompt = "Você é um especialista em concursos públicos. Analise os documentos PDF enviados.
               REGRAS DE EXTRAÇÃO E CLASSIFICAÇÃO:
               1. Identifique enunciado, alternativas (A-E) e resposta correta.
               2. MATÉRIA: Identifique a disciplina (ex: Direito Administrativo).
               3. ASSUNTO: Identifique o assunto principal (ex: Atos Administrativos).
               4. SUB-ASSUNTO: Identifique o tema específico (ex: Atributos ou Extinção).
               5. NÍVEL: Classifique como 'Fácil', 'Médio' ou 'Difícil'.
               6. ESFERA: Identifique se o órgão é 'Federal', 'Estadual' ou 'Municipal'.
               7. ESCOLARIDADE: Classifique como 'Fundamental', 'Médio' ou 'Superior'.
               8. CARGO: Identifique o cargo específico da prova.

               RETORNE ESTRITAMENTE UM ARRAY JSON NESTE FORMATO:
               [{
                   'enunciado': '...',
                   'texto_apoio': '...',
                   'alt_a': '...',
                   'alt_b': '...',
                   'alt_c': '...',
                   'alt_d': '...',
                   'alt_e': '...',
                   'resposta': 'A',
                   'materia': '...',
                   'assunto': '...',
                   'sub_assunto': '...',
                   'nivel': '...',
                   'esfera': '...',
                   'escolaridade': '...',
                   'banca': '...',
                   'cargo': '...',
                   'ano': '...'
               }]";

    $parts = [["text" => $prompt]];

    // Adiciona o PDF da Prova
    $parts[] = [
        "inline_data" => [
            "mime_type" => "application/pdf",
            "data" => $pdfProvaData
        ]
    ];

    // Adiciona o PDF do Gabarito se ele existir
    if (!empty($_FILES['pdf_gabarito']['tmp_name'])) {
        $pdfGabData = base64_encode(file_get_contents($_FILES['pdf_gabarito']['tmp_name']));
        $parts[] = [
            "inline_data" => [
                "mime_type" => "application/pdf",
                "data" => $pdfGabData
            ]
        ];
    }

    // 3. Comunicação com a API (Gemini 1.5 Flash - Estável para PDFs longos)
    $payload = [
        "contents" => [["parts" => $parts]],
        "generationConfig" => [
            "response_mime_type" => "application/json",
            "temperature" => 0.1
        ]
    ];

    // Endpoint atualizado para o modelo 1.5 Flash (mais rápido para análise de documentos)
    $ch = curl_init("https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=" . $apiKey);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

    $response = curl_exec($ch);
    $data = json_decode($response, true);

    // 4. Processamento e Inserção Tática no Banco
    if (isset($data['candidates'][0]['content']['parts'][0]['text'])) {
        $questoes = json_decode($data['candidates'][0]['content']['parts'][0]['text'], true);

        $totalInserido = 0;

        foreach ($questoes as $q) {
            $hash = md5(trim($q['enunciado']));

            $assuntoCompleto = $q['assunto'];
            if (!empty($q['sub_assunto'])) {
                $assuntoCompleto .= " > " . $q['sub_assunto'];
            }

            // AJUSTE: Mudei 'enunciado' para 'texto_questao' conforme seu banco de dados
            $sql = "INSERT IGNORE INTO questoes 
                    (texto_questao, texto_apoio, alt_a, alt_b, alt_c, alt_d, alt_e, 
                    resposta_correta, materia, assunto, nivel, escolaridade, 
                    esfera, banca, instituicao, cargo, ano, hash_duplicidade) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $q['enunciado'],
                $q['texto_apoio'] ?? null,
                $q['alt_a'] ?? '',
                $q['alt_b'] ?? '',
                $q['alt_c'] ?? '',
                $q['alt_d'] ?? '',
                $q['alt_e'] ?? null,
                strtoupper($q['resposta'] ?? 'A'),
                $q['materia'] ?? 'Geral',
                $assuntoCompleto,
                $q['nivel'] ?? 'Médio',
                $q['escolaridade'] ?? 'Superior',
                $q['esfera'] ?? 'Federal',
                $q['banca'] ?: $bancaBackup,
                $instBackup,
                $q['cargo'] ?: ($q['cargo_sugerido'] ?? 'Não informado'),
                $q['ano'] ?: $anoBackup,
                $hash
            ]);

            if ($stmt->rowCount() > 0) {
                $totalInserido++;
            }
        }

        // --- INÍCIO DA NOTIFICAÇÃO GLOBAL ---
        if ($totalInserido > 0) {
            $msgGlobal = "🚀 NOVAS MISSÕES: A Central acaba de infiltrar $totalInserido novas questões de " . ($questoes[0]['materia'] ?? 'diversas matérias') . ". Vá conferir!";

            // Insere uma linha na tabela de notificações para cada usuário existente
            $sqlNotif = "INSERT INTO notificacoes (usuario_id, mensagem, lida, data_notificacao) 
                         SELECT id, ?, 0, NOW() FROM usuarios";
            $stmtNotif = $pdo->prepare($sqlNotif);
            $stmtNotif->execute([$msgGlobal]);
        }
        // --- FIM DA NOTIFICAÇÃO GLOBAL ---

        header("Location: index.php?sucesso=1&total=$totalInserido");
    } else {
        $erroMsg = $data['error']['message'] ?? "IA recusou o processamento. O PDF pode ser muito grande ou protegido.";
        header("Location: index.php?erro=" . urlencode($erroMsg));
    }
    exit;
}
