<?php
require_once '../includes/db.php';

// Mudamos para POST para evitar limites de URL e problemas de cache
$materias = $_POST['materias'] ?? [];

if (!is_array($materias)) {
    $materias = array_filter(array_map('trim', explode(',', (string)$materias)));
} else {
    $materias = array_filter(array_map('trim', $materias));
}

header('Content-Type: application/json; charset=utf-8');

try {
    if (empty($materias)) {
        $sql = "SELECT DISTINCT assunto FROM questoes WHERE assunto IS NOT NULL AND assunto != '' ORDER BY assunto ASC";
        $stmt = $pdo->query($sql);
    } else {
        $placeholders = implode(',', array_fill(0, count($materias), '?'));
        // TRIM e BINARY ajudam a bater exatamente o que está no banco
        $sql = "SELECT DISTINCT assunto FROM questoes 
                WHERE TRIM(materia) IN ($placeholders) 
                AND assunto IS NOT NULL 
                AND assunto != '' 
                ORDER BY assunto ASC";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array_values($materias));
    }

    $assuntos = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Garante que não há lixo no buffer antes do JSON
    ob_clean(); 
    echo json_encode($assuntos ?: []);

} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}