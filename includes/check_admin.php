<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$stmt = $pdo->prepare("SELECT cargo FROM usuarios WHERE id_discord = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

if (!$user || $user['cargo'] !== 'admin') {
    die("🚨 ACESSO NEGADO: Você não tem autorização para acessar o Centro de Comando.");
}
?>