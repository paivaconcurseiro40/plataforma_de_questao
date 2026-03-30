<?php
require_once '../includes/db.php';
session_start();
$userId = $_SESSION['user_id'];
$data = $_GET['data'];

$stmt = $pdo->prepare("SELECT materia, assunto, segundos FROM historico_estudo WHERE usuario_id = ? AND DATE(data_sessao) = ?");
$stmt->execute([$userId, $data]);
$detalhes = $stmt->fetchAll();

if ($detalhes) {
    echo "<h4>Missões em " . date('d/m/Y', strtotime($data)) . "</h4>";
    echo "<ul style='list-style:none; padding:0;'>";
    foreach ($detalhes as $d) {
        $h = floor($d['segundos'] / 3600);
        $m = floor(($d['segundos'] % 3600) / 60);
        echo "<li style='margin-bottom:10px; padding:10px; background:#0d1117; border-radius:5px;'>
                <strong style='color:#58a6ff;'>{$d['materia']}</strong>: " . ($d['assunto'] ?: 'Operação Padrão') . " 
                <span style='float:right; color:#f1c40f;'>{$h}h {$m}m</span>
              </li>";
    }
    echo "</ul>";
}
?>