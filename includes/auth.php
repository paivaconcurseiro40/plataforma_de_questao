<?php
require_once 'db.php';
session_start();

// CONFIGURAÇÕES DO DISCORD
$clientID     = '1467989027490627626';
$clientSecret = 'dAL6fc0jjo3osGKsf08JQytWQFUptrF1';
$redirectURI  = 'http://localhost/meu-site-policial/includes/auth.php';

// 1. Redirecionamento para o Discord
if (!isset($_GET['code'])) {
    $params = [
        'client_id' => $clientID,
        'redirect_uri' => $redirectURI,
        'response_type' => 'code',
        'scope' => 'identify email' // Adicionado email para o banco
    ];
    header('Location: https://discord.com/api/oauth2/authorize?' . http_build_query($params));
    die();
}

// 2. Troca o Código pelo Token
$code = $_GET['code'];
$tokenData = [
    'client_id' => $clientID,
    'client_secret' => $clientSecret,
    'grant_type' => 'authorization_code',
    'code' => $code,
    'redirect_uri' => $redirectURI
];

$ch = curl_init('https://discord.com/api/oauth2/token');
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($tokenData));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$response = json_decode(curl_exec($ch));

if (isset($response->access_token)) {
    $access_token = $response->access_token;

    // 3. Busca os dados do usuário
    $ch = curl_init('https://discord.com/api/users/@me');
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $access_token]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $userData = json_decode(curl_exec($ch));

    $discordID = $userData->id;
    $globalName = $userData->global_name ?? $userData->username;
    $email = $userData->email ?? '';
    $avatar = "https://cdn.discordapp.com/avatars/{$discordID}/{$userData->avatar}.png";

    // 4. Lógica de Inserção Otimizada para o Novo Banco
    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id_discord = ?");
    $stmt->execute([$discordID]);
    $user = $stmt->fetch();

    if (!$user) {
        // Se é o primeiro login no banco novo, define como ADMIN (1)
        // Removida a coluna 'username' que não existe no SQL atualizado
        $stmt = $pdo->prepare("INSERT INTO usuarios (id_discord, nome, email, avatar, is_admin) VALUES (?, ?, ?, ?, 1)");
        $stmt->execute([$discordID, $globalName, $email, $avatar]);
    } else {
        // Atualiza apenas os dados visuais
        $stmt = $pdo->prepare("UPDATE usuarios SET nome = ?, avatar = ? WHERE id_discord = ?");
        $stmt->execute([$globalName, $avatar, $discordID]);
    }

    // Busca o usuário atualizado para garantir os dados da sessão
    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id_discord = ?");
    $stmt->execute([$discordID]);
    $user = $stmt->fetch();

    // 5. Inicia as Sessões
    $_SESSION['user_id'] = $user['id_discord'];
    $_SESSION['nome']    = $user['nome'];
    $_SESSION['avatar']  = $user['avatar'];
    $_SESSION['is_admin'] = $user['is_admin']; // ESSENCIAL PARA O PAINEL ADMIN

    setcookie('user_session', $discordID, time() + (86400 * 365), "/");

    // 6. Redirecionamento Inteligente
    if ($user['is_admin'] == 1) {
        header('Location: ../admin/index.php');
    } else {
        header('Location: ../index.php');
    }
    exit();
} else {
    die("Erro na autenticação com o Discord. Verifique o Redirect URI no Developer Portal.");
}