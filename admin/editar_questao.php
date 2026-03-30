<?php
require_once '../includes/db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$id = $_GET['id'] ?? 0;
$msg = '';

// 1. Processar a Atualização
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sql = "UPDATE questoes SET 
            materia = ?, assunto = ?, banca = ?, ano = ?, 
            nivel = ?, esfera = ?, texto_questao = ?, 
            alt_a = ?, alt_b = ?, alt_c = ?, 
            alt_d = ?, alt_e = ?, resposta_correta = ?
            WHERE id = ?";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $_POST['materia'], $_POST['assunto'], $_POST['banca'], $_POST['ano'],
        $_POST['nivel'], $_POST['esfera'], $_POST['texto_questao'],
        $_POST['alt_a'], $_POST['alt_b'], $_POST['alt_c'], // Nomes ajustados aqui também!
        $_POST['alt_d'], $_POST['alt_e'], $_POST['resposta_correta'],
        $id
    ]);
    $msg = "Missão Cumprida! Questão #$id atualizada com sucesso.";
    
    // Recarrega os dados para mostrar os valores novos nos campos
    $stmt = $pdo->prepare("SELECT * FROM questoes WHERE id = ?");
    $stmt->execute([$id]);
    $q = $stmt->fetch();
}

// 2. Buscar dados atuais da questão
$stmt = $pdo->prepare("SELECT * FROM questoes WHERE id = ?");
$stmt->execute([$id]);
$q = $stmt->fetch();

if (!$q) {
    die("Questão não encontrada no banco de dados.");
}
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <title>Editor de Missão | QG ADMIN</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --accent: #f1c40f;
            --bg: #0d1117;
            --card: #161b22;
            --border: #30363d;
        }

        body {
            background: var(--bg);
            color: #c9d1d9;
            font-family: 'Inter', sans-serif;
            margin: 0;
        }

        .admin-layout {
            display: flex;
        }

        .content {
            flex: 1;
            margin-left: 260px;
            padding: 40px;
        }

        .form-edit {
            background: var(--card);
            border: 1px solid var(--border);
            padding: 30px;
            border-radius: 12px;
            max-width: 900px;
        }

        .grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }

        label {
            display: block;
            font-size: 0.75rem;
            color: var(--accent);
            text-transform: uppercase;
            font-weight: bold;
            margin-bottom: 8px;
        }

        input,
        select,
        textarea {
            width: 100%;
            padding: 12px;
            background: #0d1117;
            border: 1px solid var(--border);
            border-radius: 6px;
            color: #fff;
            font-size: 0.9rem;
            box-sizing: border-box;
        }

        textarea {
            height: 150px;
            resize: vertical;
        }

        .alt-group {
            margin-bottom: 10px;
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .alt-label {
            background: var(--border);
            padding: 12px;
            border-radius: 6px;
            font-weight: bold;
            min-width: 40px;
            text-align: center;
        }

        .btn-save {
            background: var(--accent);
            color: #000;
            border: none;
            padding: 15px 30px;
            border-radius: 8px;
            font-weight: 800;
            cursor: pointer;
            width: 100%;
            font-size: 1rem;
        }

        .success-banner {
            background: rgba(46, 204, 113, 0.1);
            border: 1px solid #2ecc71;
            color: #2ecc71;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
    </style>
</head>

<body>

    <div class="admin-layout">
        <aside class="sidebar" style="width: 260px; background: var(--card); border-right: 1px solid var(--border); position: fixed; height: 100vh; padding: 25px 20px;">
            <h2 style="color: var(--accent);"><i class="fas fa-shield-alt"></i> QG ADMIN</h2>
            <nav class="nav-menu">
                <a href="index.php" style="color:#8b949e; text-decoration:none; display:block; padding:10px;"><i class="fas fa-robot"></i> Infiltração IA</a>
                <a href="denuncias.php" style="color:#8b949e; text-decoration:none; display:block; padding:10px;"><i class="fas fa-exclamation-circle"></i> Alertas de Erros</a>
                <a href="gerenciar_questoes.php" style="color:#8b949e; text-decoration:none; display:block; padding:10px;"><i class="fas fa-database"></i> Banco de Missões</a>
            </nav>
        </aside>

        <main class="content">
            <header style="margin-bottom: 30px;">
                <h1>✏️ Editar Questão #<?= $id ?></h1>
                <p>Modifique os parâmetros da questão para garantir a precisão do acervo.</p>
            </header>

            <?php if ($msg): ?> <div class="success-banner"><?= $msg ?></div> <?php endif; ?>

            <form action="" method="POST" class="form-edit">
                <div class="grid">
                    <div>
                        <label>Matéria</label>
                        <input type="text" name="materia" value="<?= htmlspecialchars($q['materia']) ?>">
                    </div>
                    <div>
                        <label>Assunto</label>
                        <input type="text" name="assunto" value="<?= htmlspecialchars($q['assunto']) ?>">
                    </div>
                    <div>
                        <label>Banca</label>
                        <input type="text" name="banca" value="<?= htmlspecialchars($q['banca']) ?>">
                    </div>
                    <div>
                        <label>Ano</label>
                        <input type="number" name="ano" value="<?= $q['ano'] ?>">
                    </div>
                    <div>
                        <label>Nível</label>
                        <select name="nivel">
                            <option value="Fácil" <?= $q['nivel'] == 'Fácil' ? 'selected' : '' ?>>Fácil</option>
                            <option value="Médio" <?= $q['nivel'] == 'Médio' ? 'selected' : '' ?>>Médio</option>
                            <option value="Difícil" <?= $q['nivel'] == 'Difícil' ? 'selected' : '' ?>>Difícil</option>
                        </select>
                    </div>
                    <div>
                        <label>Resposta Correta (Gabarito)</label>
                        <select name="resposta" style="border: 1px solid var(--accent);">
                            <?php foreach (['A', 'B', 'C', 'D', 'E'] as $letra): ?>
                                <option value="<?= $letra ?>" <?= $q['resposta_correta'] == $letra ? 'selected' : '' ?>>Alternativa <?= $letra ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div style="margin-bottom: 25px;">
                    <label>Enunciado da Questão</label>
                    <textarea name="texto_questao"><?= htmlspecialchars($q['texto_questao']) ?></textarea>
                </div>

                <label>Alternativas</label>
                <label>Conteúdo das Alternativas</label>
                <?php
                // Agora usando os nomes EXATOS que o seu print_r mostrou: alt_a, alt_b, etc.
                $mapa_alternativas = [
                    'a' => 'alt_a',
                    'b' => 'alt_b',
                    'c' => 'alt_c',
                    'd' => 'alt_d',
                    'e' => 'alt_e'
                ];

                foreach ($mapa_alternativas as $letra => $coluna):
                    $texto_atual = $q[$coluna] ?? '';
                ?>
                    <div class="alt-group" style="margin-bottom: 12px; display: flex; gap: 10px;">
                        <span class="alt-label" style="background: var(--border); padding: 12px; border-radius: 6px; font-weight: bold; min-width: 40px; text-align: center; color: var(--accent);">
                            <?= strtoupper($letra) ?>
                        </span>
                        <input type="text"
                            name="<?= $coluna ?>"
                            value="<?= htmlspecialchars($texto_atual) ?>"
                            style="flex: 1; padding: 12px; background: #0d1117; border: 1px solid var(--border); border-radius: 6px; color: #fff;">
                    </div>
                <?php endforeach; ?>

                <div style="margin-top: 30px;">
                    <button type="submit" class="btn-save">
                        <i class="fas fa-save"></i> SALVAR ALTERAÇÕES TÁTICAS
                    </button>
                </div>
            </form>
        </main>
    </div>

</body>

</html>