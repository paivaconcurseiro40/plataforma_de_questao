<?php
require_once '../includes/db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

// 1. Filtros Dinâmicos
$materia_filter = $_GET['materia'] ?? '';
$nivel_filter = $_GET['nivel'] ?? '';
$esfera_filter = $_GET['esfera'] ?? '';

$sql = "SELECT * FROM questoes WHERE 1=1";
$params = [];

if ($materia_filter) { $sql .= " AND materia = ?"; $params[] = $materia_filter; }
if ($nivel_filter) { $sql .= " AND nivel = ?"; $params[] = $nivel_filter; }
if ($esfera_filter) { $sql .= " AND esfera = ?"; $params[] = $esfera_filter; }

$sql .= " ORDER BY id DESC LIMIT 50";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$questoes = $stmt->fetchAll();

$materias = $pdo->query("SELECT DISTINCT materia FROM questoes WHERE materia IS NOT NULL ORDER BY materia ASC")->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Gestão de Acervo | QG ADMIN</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --accent: #f1c40f;
            --bg: #0d1117;
            --card: #161b22;
            --border: #30363d;
            --text-muted: #8b949e;
        }
        body { background: var(--bg); color: #c9d1d9; font-family: 'Inter', sans-serif; margin: 0; }
        .admin-layout { display: flex; min-height: 100vh; }
        
        /* Sidebar */
        .sidebar { width: 260px; background: var(--card); border-right: 1px solid var(--border); padding: 25px 20px; position: fixed; height: 100vh; }
        .sidebar h2 { color: var(--accent); font-size: 1.1rem; text-transform: uppercase; display: flex; align-items: center; gap: 12px; margin-bottom: 35px; }
        .nav-menu a { display: flex; align-items: center; gap: 12px; padding: 14px 18px; color: var(--text-muted); text-decoration: none; border-radius: 8px; margin-bottom: 8px; transition: 0.3s; }
        .nav-menu a:hover, .nav-menu a.active { background: #21262d; color: #fff; }

        .content { flex: 1; margin-left: 260px; padding: 50px; }
        
        /* Filtros e Tabela */
        .filter-section { background: var(--card); padding: 20px; border-radius: 10px; border: 1px solid var(--border); margin-bottom: 25px; display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; }
        .input-admin { width: 100%; padding: 10px; background: #0d1117; border: 1px solid var(--border); border-radius: 6px; color: white; }
        
        table { width: 100%; border-collapse: collapse; background: var(--card); border-radius: 10px; overflow: hidden; border: 1px solid var(--border); }
        th { background: #21262d; padding: 15px; text-align: left; color: var(--accent); font-size: 12px; text-transform: uppercase; }
        td { padding: 15px; border-bottom: 1px solid var(--border); font-size: 13px; }
        
        .badge { padding: 2px 6px; border-radius: 4px; font-size: 10px; font-weight: bold; }
        .badge-gold { border: 1px solid var(--accent); color: var(--accent); }
        .btn-edit { background: #30363d; color: white; border: none; padding: 8px; border-radius: 4px; cursor: pointer; }
        .btn-edit:hover { background: var(--accent); color: black; }
    </style>
</head>
<body>

<div class="admin-layout">
    <aside class="sidebar">
        <h2><i class="fas fa-shield-alt"></i> QG ADMIN</h2>
        <nav class="nav-menu">
            <a href="index.php"><i class="fas fa-robot"></i> Infiltração IA</a>
            <a href="denuncias.php"><i class="fas fa-exclamation-circle"></i> Alertas de Erros</a>
            <a href="gerenciar_questoes.php" class="active"><i class="fas fa-database"></i> Banco de Missões</a>
            <a href="../index.php" target="_blank"><i class="fas fa-external-link-alt"></i> Ver Plataforma</a>
        </nav>
    </aside>

    <main class="content">
        <header style="margin-bottom: 30px;">
            <h1>Gerenciamento de Acervo</h1>
            <p style="color: var(--text-muted);">Visualize e edite questões táticas do banco de dados.</p>
        </header>

        <div class="filter-section">
            <select id="f-materia" class="input-admin" onchange="filtrar()">
                <option value="">Todas as Matérias</option>
                <?php foreach($materias as $m): ?>
                    <option value="<?= $m ?>" <?= $materia_filter == $m ? 'selected' : '' ?>><?= $m ?></option>
                <?php endforeach; ?>
            </select>
            <select id="f-nivel" class="input-admin" onchange="filtrar()">
                <option value="">Todos os Níveis</option>
                <option value="Fácil" <?= $nivel_filter == 'Fácil' ? 'selected' : '' ?>>Fácil</option>
                <option value="Médio" <?= $nivel_filter == 'Médio' ? 'selected' : '' ?>>Médio</option>
                <option value="Difícil" <?= $nivel_filter == 'Difícil' ? 'selected' : '' ?>>Difícil</option>
            </select>
            <select id="f-esfera" class="input-admin" onchange="filtrar()">
                <option value="">Todas as Esferas</option>
                <option value="Federal" <?= $esfera_filter == 'Federal' ? 'selected' : '' ?>>Federal</option>
                <option value="Estadual" <?= $esfera_filter == 'Estadual' ? 'selected' : '' ?>>Estadual</option>
            </select>
        </div>

        <table>
            <thead>
                <tr>
                    <th style="width: 50px;">ID</th>
                    <th style="width: 200px;">Dados</th>
                    <th>Enunciado</th>
                    <th style="width: 80px;">Ação</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($questoes as $q): ?>
                <tr>
                    <td>#<?= $q['id'] ?></td>
                    <td>
                        <span class="badge badge-gold"><?= $q['materia'] ?></span><br>
                        <small style="color: var(--text-muted);"><?= $q['banca'] ?> (<?= $q['ano'] ?>)</small>
                    </td>
                    <td style="color: #e6edf3;">
                        <?= mb_strimwidth(strip_tags($q['texto_questao']), 0, 100, "...") ?>
                    </td>
                    <td>
                        <button onclick="window.location.href='editar_questao.php?id=<?= $q['id'] ?>'" class="btn-edit">
                            <i class="fas fa-edit"></i>
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </main>
</div>

<script>
function filtrar() {
    const mat = document.getElementById('f-materia').value;
    const niv = document.getElementById('f-nivel').value;
    const esf = document.getElementById('f-esfera').value;
    window.location.href = `gerenciar_questoes.php?materia=${mat}&nivel=${niv}&esfera=${esf}`;
}
</script>

</body>
</html>