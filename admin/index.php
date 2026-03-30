<?php

/**
 * CENTRAL DE INTELIGÊNCIA - QG ADMIN
 * Versão: 4.0 (Interface de Infiltração IA)
 */
require_once '../includes/db.php';
session_start();

// Proteção de Acesso
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Central de Inteligência | QG ADMIN</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --accent: #f1c40f;
            --bg: #0d1117;
            --card: #161b22;
            --border: #30363d;
            --text-main: #c9d1d9;
            --text-muted: #8b949e;
        }

        body {
            background: var(--bg);
            color: var(--text-main);
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            margin: 0;
            overflow-x: hidden;
        }

        .admin-layout {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar Estilizada */
        .sidebar {
            width: 260px;
            background: var(--card);
            border-right: 1px solid var(--border);
            padding: 25px 20px;
            position: fixed;
            height: 100vh;
        }

        .sidebar h2 {
            color: var(--accent);
            font-size: 1.1rem;
            letter-spacing: 1px;
            margin-bottom: 35px;
            display: flex;
            align-items: center;
            gap: 12px;
            text-transform: uppercase;
        }

        .nav-menu a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 18px;
            color: var(--text-muted);
            text-decoration: none;
            border-radius: 8px;
            margin-bottom: 8px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            font-weight: 500;
        }

        .nav-menu a:hover,
        .nav-menu a.active {
            background: #21262d;
            color: #fff;
            box-shadow: inset 0 0 0 1px var(--border);
        }

        .nav-menu a i {
            font-size: 1.1rem;
            width: 20px;
        }

        /* Área de Conteúdo */
        .content {
            flex: 1;
            margin-left: 260px;
            padding: 50px;
            max-width: 1000px;
        }

        header h1 {
            font-size: 2rem;
            margin-bottom: 10px;
            color: #fff;
        }

        header p {
            color: var(--text-muted);
            margin-bottom: 40px;
            line-height: 1.6;
        }

        /* Card de Upload */
        .card-upload {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 40px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.4);
        }

        .grid-inputs {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
            margin-bottom: 25px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-size: 0.75rem;
            font-weight: 700;
            margin-bottom: 10px;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .form-control {
            width: 100%;
            padding: 14px;
            background: #0d1117;
            border: 1px solid var(--border);
            border-radius: 8px;
            color: #fff;
            font-size: 0.95rem;
            transition: border-color 0.2s;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--accent);
        }

        /* Botão de Deploy IA */
        .btn-deploy {
            width: 100%;
            background: var(--accent);
            color: #000;
            border: none;
            padding: 18px;
            border-radius: 10px;
            font-weight: 800;
            font-size: 1rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
            transition: all 0.4s;
            margin-top: 10px;
            text-transform: uppercase;
        }

        .btn-deploy:hover {
            filter: brightness(1.1);
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(241, 196, 15, 0.3);
        }

        .btn-deploy:disabled {
            background: #30363d;
            color: #8b949e;
            cursor: not-allowed;
            transform: none;
        }

        /* Alertas */
        .status-msg {
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 15px;
            animation: slideIn 0.4s ease-out;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .success {
            background: rgba(46, 204, 113, 0.15);
            border: 1px solid #2ecc71;
            color: #2ecc71;
        }

        .error {
            background: rgba(231, 76, 60, 0.15);
            border: 1px solid #e74c3c;
            color: #e74c3c;
        }

        .info-box {
            background: rgba(48, 54, 61, 0.4);
            padding: 18px;
            border-radius: 8px;
            margin-bottom: 30px;
            font-size: 0.85rem;
            color: var(--text-muted);
            border-left: 4px solid var(--accent);
        }
    </style>
</head>

<body>

    <div class="admin-layout">
        <aside class="sidebar">
            <h2><i class="fas fa-shield-alt"></i> QG ADMIN</h2>
            <nav class="nav-menu">
                <a href="index.php" class="<?= !isset($_GET['page']) ? 'active' : '' ?>"><i class="fas fa-robot"></i> Infiltração IA</a>

                <?php
                $stmt_count = $pdo->query("SELECT COUNT(*) FROM denuncias_questoes WHERE status = 'pendente'");
                $total_pendente = $stmt_count->fetchColumn();
                ?>
                <a href="denuncias.php" class="<?= isset($_GET['page']) && $_GET['page'] == 'denuncias' ? 'active' : '' ?>">
                    <i class="fas fa-exclamation-circle"></i> Alertas de Erros
                    <?php if ($total_pendente > 0): ?>
                        <span style="background: #e74c3c; color: white; font-size: 0.7rem; padding: 2px 6px; border-radius: 10px; margin-left: auto;">
                            <?= $total_pendente ?>
                        </span>
                    <?php endif; ?>
                </a>

                <a href="gerenciar_questoes.php"><i class="fas fa-database"></i> Banco de Missões</a>
                <a href="../index.php" target="_blank"><i class="fas fa-external-link-alt"></i> Ver Plataforma</a>
            </nav>
        </aside>

        <main class="content">
            <header>
                <h1>Infiltrar Novas Questões</h1>
                <p>O cérebro <strong>Gemini 1.5 Flash</strong> fará a varredura tática dos PDFs para extrair enunciados e classificar filtros automaticamente.</p>
            </header>

            <?php if (isset($_GET['sucesso'])): ?>
                <div class="status-msg success">
                    <i class="fas fa-check-circle fa-lg"></i>
                    <span>Missão Cumprida! <strong><?= (int)$_GET['total'] ?></strong> questões foram catalogadas e classificadas com sucesso.</span>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['erro'])): ?>
                <div class="status-msg error">
                    <i class="fas fa-exclamation-triangle fa-lg"></i>
                    <span><strong>Abortar Missão:</strong> <?= htmlspecialchars($_GET['erro']) ?></span>
                </div>
            <?php endif; ?>

            <div class="card-upload">
                <form id="uploadForm" action="processar_pdf.php" method="POST" enctype="multipart/form-data">

                    <div class="grid-inputs">
                        <div class="form-group">
                            <label><i class="fas fa-file-pdf"></i> PDF da Prova (Obrigatório)</label>
                            <input type="file" name="pdf_prova" class="form-control" accept="application/pdf" required>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-check-double"></i> Gabarito Separado (Opcional)</label>
                            <input type="file" name="pdf_gabarito" class="form-control" accept="application/pdf">
                        </div>
                    </div>

                    <div class="grid-inputs">
                        <div class="form-group">
                            <label>Banca de Contingência</label>
                            <input type="text" name="banca_manual" class="form-control" placeholder="Ex: FGV, Cebraspe">
                        </div>
                        <div class="form-group">
                            <label>Ano de Contingência</label>
                            <input type="number" name="ano_manual" class="form-control" value="<?= date('Y') ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Instituição / Órgão</label>
                        <input type="text" name="inst_manual" class="form-control" placeholder="Ex: Polícia Federal, TJ-SP">
                    </div>

                    <div class="info-box">
                        <i class="fas fa-microchip"></i>
                        A IA irá ignorar os campos acima se conseguir ler os dados diretamente do PDF. Ela preencherá sozinha: <strong>Matéria, Assunto, Nível, Escolaridade e Esfera</strong>.
                    </div>

                    <button type="submit" class="btn-deploy" id="btnSubmit">
                        <i class="fas fa-bolt"></i> INICIAR ESCANEAMENTO INTELIGENTE
                    </button>
                </form>
            </div>
        </main>
    </div>

    <script>
        document.getElementById('uploadForm').onsubmit = function() {
            const btn = document.getElementById('btnSubmit');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> ESCANEANDO E CLASSIFICANDO... AGUARDE';
            btn.style.opacity = '0.7';
        };
    </script>

</body>

</html>