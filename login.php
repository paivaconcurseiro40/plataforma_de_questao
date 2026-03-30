<?php
session_start();

// Verifica se a variável de sessão 'user_id' existe
// Se existir, o usuário já está autenticado e é jogado para a index
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <title>Login - Operação Concurso</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        :root {
            --police-blue: #003366;
            --gold: #ffd700;
        }

        body {
            margin: 0;
            padding: 0;
            overflow: hidden;
            font-family: sans-serif;
        }

        .login-container {
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            background: rgba(0, 23, 72, 0.43);
        }

        /* CARD COM BORDA ANIMADA E VIDRO FOSCO */
        .login-card {
            position: relative;
            background: #161b2294;
            padding: 3rem;
            border-radius: 15px;
            max-width: 400px;
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            box-shadow: 0 8px 32px 0 #0000005e;

            /* Garante que o conteúdo fique acima da borda */
            z-index: 1;
            overflow: hidden;
            /* Corta o excesso do gradiente girando */
        }

        /* A MÁGICA DA BORDA: Camada de fundo que gira */
        .login-card::before {
            content: "";
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            /* As cores que você pediu: Vermelho e Azul */
            background: conic-gradient(red, blue, transparent, transparent, red);
            animation: girar 4s linear infinite;
            z-index: -2;
            /* Fica atrás do fundo do card */
        }

        /* Camada para manter o efeito de vidro fosco centralizado */
        .login-card::after {
            content: "";
            position: absolute;
            inset: 3px;
            /* Espessura da borda (mude aqui se quiser mais fina/grossa) */
            background: #161b2294;
            /* Cor original do seu card */
            border-radius: 13px;
            /* Um pouco menor que o raio externo */
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            z-index: -1;
            /* Fica entre a borda girando e o texto */
        }

        @keyframes girar {
            from {
                transform: rotate(0deg);
            }

            to {
                transform: rotate(360deg);
            }
        }

        .logo_img {
            width: 200px;
            height: 200px;
            border-radius: 5px;
            margin-bottom: 1rem;
        }

        .video_login {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100vh;
            z-index: -2;
            object-fit: cover;
        }

        .btn {
            text-decoration: none;
            color: white;
            padding: 12px 24px;
            border-radius: 5px;
            font-weight: bold;
            background: #5865F2;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            transition: all 0.3s ease;
            border: none;
        }

        /* Estilo base do ícone (Branco) */
        .btn img {
            width: 20px;
            filter: brightness(0) invert(1);
            transition: all 0.3s ease;
        }

        /* Efeito Hover no Botão */
        .btn:hover {
            background: #4752c4;
            box-shadow: 0 5px 20px rgba(88, 101, 242, 0.6);
            transform: scale(1.02);
        }

        /* Gatilho da Animação: Ocorre apenas 1 vez por entrada do mouse */
        .btn:hover img {
            /* 0.5s é a duração, forwards mantém o estado final da animação */
            animation: animarIcone 0.5s ease-out forwards;
        }

        /* Definição da Animação: Ele cresce, gira e para no lugar */
        @keyframes animarIcone {
            0% {
                transform: scale(1) rotate(0deg);
            }

            50% {
                transform: scale(1.4) rotate(-15deg);
                /* Dá um "pulo" e inclina */
            }

            100% {
                transform: scale(1.2) rotate(0deg);
                /* Para levemente maior e reto */
                filter: brightness(0) invert(1) drop-shadow(0 0 5px white);
            }
        }

        /* Opcional: Efeito de "subida" do texto também */
        .btn:hover span {
            transform: translateY(-1px);
        }

        h1 {
            font-size: min(16px, 5vw);
        }

        .audio-control {
            position: fixed;
            bottom: 20px;
            right: 20px;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: rgba(22, 27, 34, 0.8);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: white;
            font-size: 20px;
            cursor: pointer;
            z-index: 100;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.5);
        }

        .audio-control:hover {
            transform: scale(1.1);
            background: #5865F2;
            /* Cor do Discord ao passar o mouse */
            border-color: white;
        }

        /* Pequena animação de pulso para o usuário notar o botão */
        .audio-control.muted {
            animation: pulse-red 2s infinite;
        }

        @keyframes pulse-red {
            0% {
                box-shadow: 0 0 0 0 rgba(255, 0, 0, 0.4);
            }

            70% {
                box-shadow: 0 0 0 10px rgba(255, 0, 0, 0);
            }

            100% {
                box-shadow: 0 0 0 0 rgba(255, 0, 0, 0);
            }
        }
    </style>
</head>

<body>
    <video id="meuVideo" src="assets/img/padrao/video_login.mp4" class="video_login" autoplay muted loop playsinline></video>

    <div class="login-container">
        <div class="login-card">
            <img src="assets/img/padrao/coe.png" alt="" class="logo_img">
            <h1 style="color: var(--gold); margin-bottom: 10px;">COE - Comando Operacional de Estudos</h1>
            <p style="margin-bottom: 30px; color: white;">Acesse sua conta para iniciar o treinamento tático.</p>
            <a href="includes/auth.php" class="btn">
                <img src="https://cdn-icons-png.flaticon.com/512/5968/5968756.png" alt="Discord">
                Entrar com Discord
            </a>
        </div>
    </div>

    <button id="btnAudio" class="audio-control">
        <span id="audioIcon">🔇</span>
    </button>

    <script>
        const video = document.getElementById('meuVideo');
        const btnAudio = document.getElementById('btnAudio');
        const audioIcon = document.getElementById('audioIcon');

        // Função para alternar o áudio
        function toggleAudio() {
            if (video.muted) {
                video.muted = false;
                audioIcon.innerText = '🔊';
                btnAudio.classList.remove('muted');
            } else {
                video.muted = true;
                audioIcon.innerText = '🔇';
                btnAudio.classList.add('muted');
            }
        }

        // Clique no botão de áudio
        btnAudio.addEventListener('click', toggleAudio);

        // Ativa o áudio automaticamente no primeiro clique em QUALQUER lugar (opcional)
        document.body.addEventListener('click', function() {
            if (video.muted) {
                toggleAudio();
            }
        }, {
            once: true
        });
    </script>
</body>

</html>