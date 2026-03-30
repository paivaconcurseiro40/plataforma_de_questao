<?php
require_once '../includes/db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$itens_por_pagina = 10;
$pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
if ($pagina < 1) $pagina = 1;
$offset = ($pagina - 1) * $itens_por_pagina;

// 1. Gerenciamento do Sorteio (SEED)
// Criamos uma semente aleatória por sessão para que a ordem mude a cada nova pesquisa,
// mas se mantenha a mesma enquanto o usuário navega entre as páginas (1, 2, 3...)
if (!isset($_SESSION['busca_seed']) || $pagina == 1) {
    $_SESSION['busca_seed'] = rand(1, 9999);
}
$seed = $_SESSION['busca_seed'];

// 2. Captura de Filtros (Adicionado 'assunto' à lista)
$busca   = $_GET['busca'] ?? '';
$filtros = [
    'materia'      => $_GET['materia'] ?? [],
    'assunto'      => $_GET['assunto'] ?? [], // Adicionado suporte a assuntos
    'banca'        => $_GET['banca'] ?? [],
    'ano'          => $_GET['ano'] ?? [],
    'nivel'        => $_GET['nivel'] ?? [],
    'esfera'       => $_GET['esfera'] ?? [],
    'escolaridade' => $_GET['escolaridade'] ?? []
];

$query = " FROM questoes WHERE 1=1";
$params = [];

// Filtro de Busca Textual
if (!empty($busca)) {
    $query .= " AND (texto_questao LIKE ? OR texto_apoio LIKE ?)";
    $params[] = "%$busca%";
    $params[] = "%$busca%";
}

// 3. Processamento Dinâmico de Filtros Múltiplos
foreach ($filtros as $campo => $valores) {
    if (!empty($valores)) {
        // Garante que seja um array (Select2 envia como array)
        $valoresArray = (array)$valores;
        
        // Remove valores vazios ou "null" de strings
        $valoresArray = array_filter($valoresArray, function($v) {
            return $v !== "" && $v !== "null" && !is_null($v);
        });

        if (!empty($valoresArray)) {
            $placeholders = implode(',', array_fill(0, count($valoresArray), '?'));
            $query .= " AND $campo IN ($placeholders)";
            
            foreach ($valoresArray as $v) {
                $params[] = $v;
            }
        }
    }
}

// 4. Contagem Total
$sql_count = "SELECT COUNT(*) " . $query;
$stmt_count = $pdo->prepare($sql_count);
$stmt_count->execute($params);
$total_registros = (int)$stmt_count->fetchColumn();
$total_paginas = ceil($total_registros / $itens_por_pagina);

// 5. Busca dos Dados com Sorteio (RAND com SEED)
// ORDER BY RAND($seed) garante o sorteio sem repetir itens na paginação
$sql_data = "SELECT * " . $query . " ORDER BY RAND($seed) LIMIT $itens_por_pagina OFFSET $offset";
$stmt_data = $pdo->prepare($sql_data);
$stmt_data->execute($params);
$questoes = $stmt_data->fetchAll(PDO::FETCH_ASSOC);

// Resposta JSON
header('Content-Type: application/json');
echo json_encode([
    'questoes' => $questoes,
    'total_paginas' => $total_paginas,
    'pagina_atual' => $pagina,
    'total_registros' => $total_registros,
    'seed_usada' => $seed // Útil para debug
]);