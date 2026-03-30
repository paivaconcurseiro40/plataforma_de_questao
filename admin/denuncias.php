<?php
require_once '../includes/db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

// Lógica para arquivar/resolver
if (isset($_POST['resolver_id'])) {
    $stmt = $pdo->prepare("UPDATE denuncias_gerais SET status = 'resolvido' WHERE id = ?");
    $stmt->execute([$_POST['resolver_id']]);
    header("Location: denuncias.php?sucesso=1&aba=" . ($_GET['aba'] ?? 'questao'));
    exit;
}

// Identifica qual aba está ativa
$aba_ativa = $_GET['aba'] ?? 'questao';
$ordem = $_GET['ordem'] ?? 'DESC';

// Conta denúncias de questões
$count_q = $pdo->query("SELECT COUNT(*) FROM denuncias_gerais WHERE categoria = 'questao' AND status = 'pendente'")->fetchColumn();

// Conta denúncias de comentários
$count_c = $pdo->query("SELECT COUNT(*) FROM denuncias_gerais WHERE categoria = 'comentario' AND status = 'pendente'")->fetchColumn();

// Query corrigida: Verifique se o campo na tabela usuarios é 'id_discord' ou 'id'
$query = "SELECT d.*, 
          (SELECT nome FROM usuarios WHERE id_discord = d.usuario_id LIMIT 1) as denunciante 
          FROM denuncias_gerais d 
          WHERE d.status = 'pendente' AND d.categoria = ?
          ORDER BY d.data_envio $ordem";

$stmt = $pdo->prepare($query);
$stmt->execute([$aba_ativa]);
$denuncias = $stmt->fetchAll();
?>



<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alertas de Erros | QG ADMIN</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* Garantindo que as variáveis existam caso o style.css falhe */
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
            font-family: 'Inter', sans-serif;
            margin: 0;
        }

        .admin-layout {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar Reutilizada do seu Index */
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
            text-transform: uppercase;
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 35px;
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
            transition: 0.3s;
        }

        .nav-menu a:hover,
        .nav-menu a.active {
            background: #21262d;
            color: #fff;
        }

        /* Conteúdo Principal */
        .content {
            flex: 1;
            margin-left: 260px;
            padding: 50px;
        }

        .table-denuncias {
            width: 100%;
            border-collapse: collapse;
            margin-top: 25px;
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 12px;
            overflow: hidden;
        }

        .table-denuncias th {
            background: #21262d;
            color: var(--accent);
            padding: 15px;
            font-size: 0.75rem;
            text-transform: uppercase;
            text-align: left;
        }

        .table-denuncias td {
            padding: 15px;
            border-bottom: 1px solid var(--border);
            font-size: 0.9rem;
        }

        .badge-tipo {
            background: rgba(241, 196, 15, 0.1);
            color: var(--accent);
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.7rem;
            font-weight: bold;
            border: 1px solid rgba(241, 196, 15, 0.2);
        }

        .btn-check {
            background: #238636;
            color: white;
            border: none;
            padding: 8px 12px;
            border-radius: 6px;
            cursor: pointer;
            transition: 0.2s;
        }

        .btn-check:hover {
            background: #2ea043;
        }

        .btn-view {
            color: #58a6ff;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.85rem;
        }

        .btn-view:hover {
            text-decoration: underline;
        }

        /* Estilo das Abas Táticas */
        .tab-container {
            display: flex;
            gap: 5px;
            margin-top: 20px;
        }

        .tab-btn {
            padding: 12px 25px;
            background: #161b22;
            border: 1px solid var(--border);
            color: var(--text-muted);
            cursor: pointer;
            border-radius: 8px 8px 0 0;
            text-decoration: none;
            font-weight: bold;
            transition: 0.3s;
        }

        .tab-btn.active {
            background: var(--accent);
            color: #000;
            border-color: var(--accent);
        }

        .tab-content {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 0 8px 8px 8px;
            padding: 20px;
        }
    </style>
</head>

<body>

    <div class="admin-layout">
        <aside class="sidebar">
            <h2><i class="fas fa-shield-alt"></i> QG ADMIN</h2>
            <nav class="nav-menu">
                <a href="index.php"><i class="fas fa-robot"></i> Infiltração IA</a>
                <a href="denuncias.php" class="active"><i class="fas fa-exclamation-circle"></i> Alertas de Erros</a>
                <a href="gerenciar_questoes.php"><i class="fas fa-database"></i> Banco de Missões</a>
                <a href="../index.php" target="_blank"><i class="fas fa-external-link-alt"></i> Ver Plataforma</a>
            </nav>
        </aside>

        <main class="content">
            <header>
                <h1>🚩 Central de Alertas</h1>
                <p style="color: var(--text-muted);">Triagem de irregularidades no sistema.</p>
            </header>

            <div class="tab-container">
                <a href="?aba=questao" class="tab-btn <?= $aba_ativa == 'questao' ? 'active' : '' ?>">
                    <i class="fas fa-file-alt"></i> QUESTÕES
                    <?php if ($count_q > 0): ?>
                        <span style="background: #f85149; color: white; padding: 2px 6px; border-radius: 10px; font-size: 0.7rem; margin-left: 5px;">
                            <?= $count_q ?>
                        </span>
                    <?php endif; ?>
                </a>
                <a href="?aba=comentario" class="tab-btn <?= $aba_ativa == 'comentario' ? 'active' : '' ?>">
                    <i class="fas fa-comments"></i> COMENTÁRIOS
                    <?php if ($count_c > 0): ?>
                        <span style="background: #f85149; color: white; padding: 2px 6px; border-radius: 10px; font-size: 0.7rem; margin-left: 5px;">
                            <?= $count_c ?>
                        </span>
                    <?php endif; ?>
                </a>
            </div>

            <div class="tab-content">
                <div style="text-align: right; margin-bottom: 15px;">
                    <select onchange="location.href='?aba=<?= $aba_ativa ?>&ordem=' + this.value" style="background: #0d1117; color: white; border: 1px solid var(--border); padding: 5px; border-radius: 4px;">
                        <option value="DESC" <?= $ordem == 'DESC' ? 'selected' : '' ?>>Mais Recentes</option>
                        <option value="ASC" <?= $ordem == 'ASC' ? 'selected' : '' ?>>Mais Antigos</option>
                    </select>
                </div>

                <table class="table-denuncias">
                    <thead>
                        <tr>
                            <th>Data/Hora</th>
                            <th>Alvo</th>
                            <th>Tipo de Erro</th>
                            <th>Relato do Recruta</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($denuncias as $d): ?>
                            <tr>
                                <td>
                                    <span style="font-size: 0.8rem;"><?= date('d/m/Y', strtotime($d['data_envio'])) ?></span><br>
                                    <small style="color: var(--accent);"><?= $d['denunciante'] ?? 'Anônimo' ?></small>
                                </td>
                                <td>
                                    <strong style="color: #fff;">ID #<?= $d['id_alvo'] ?></strong>
                                </td>
                                <td>
                                    <span class="badge-tipo"><?= str_replace('_', ' ', strtoupper($d['tipo_erro'])) ?></span>
                                </td>
                                <td style="max-width: 300px; font-style: italic; font-size: 0.85rem;">
                                    "<?= htmlspecialchars($d['detalhes']) ?>"
                                </td>
                                <td>
                                    <div style="display: flex; gap: 10px;">
                                        <form method="POST">
                                            <input type="hidden" name="resolver_id" value="<?= $d['id'] ?>">
                                            <button type="submit" class="btn-check" title="Arquivar">
                                                <i class="fas fa-archive"></i>
                                            </button>
                                        </form>

                                        <?php if ($aba_ativa == 'questao'): ?>
                                            <a href="editar_questao.php?id=<?= $d['id_alvo'] ?>" class="btn-view" target="_blank">
                                                <i class="fas fa-edit"></i> CORRIGIR
                                            </a>
                                        <?php else: ?>
                                            <button onclick="deletarComentarioAdmin(<?= $d['id_alvo'] ?>, <?= $d['id'] ?>)"
                                                style="background:#842029; color:white; border:none; padding:8px 12px; border-radius:6px; cursor:pointer; font-weight:bold;">
                                                <i class="fas fa-trash"></i> APAGAR
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <script>
        function deletarComentarioAdmin(comId, denunciaId) {
            if (confirm("🚨 ATENÇÃO: Deseja realmente EXCLUIR este comentário e arquivar a denúncia? Esta ação é irreversível.")) {

                // Verifique se o caminho abaixo está correto no seu XAMPP
                fetch('api/admin_moderacao.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded'
                        },
                        body: `comentario_id=${comId}&denuncia_id=${denunciaId}`
                    })
                    .then(res => {
                        // Isso ajuda a descobrir o erro: se não for JSON, ele mostra o texto puro
                        if (!res.ok) throw new Error('Página não encontrada (404)');
                        return res.json();
                    })
                    .then(data => {
                        if (data.success) {
                            location.reload();
                        } else {
                            alert("Erro: " + data.error);
                        }
                    })
                    .catch(err => {
                        console.error(err);
                        alert("Erro de comunicação com o servidor. Verifique o console (F12).");
                    });
            }
        }
    </script>

</body>

</html>