<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';
session_start();
include 'includes/header.php';

// Busca opções únicas para os filtros iniciais diretamente do banco
$materias = $pdo->query("SELECT DISTINCT materia FROM questoes WHERE materia IS NOT NULL AND materia != '' ORDER BY materia ASC")->fetchAll(PDO::FETCH_COLUMN);
// Busca assuntos únicos para o filtro inicial
$assuntos = $pdo->query("SELECT DISTINCT assunto FROM questoes WHERE assunto IS NOT NULL AND assunto != '' ORDER BY assunto ASC")->fetchAll(PDO::FETCH_COLUMN);
$bancas = $pdo->query("SELECT DISTINCT banca FROM questoes WHERE banca IS NOT NULL AND banca != '' ORDER BY banca ASC")->fetchAll(PDO::FETCH_COLUMN);
$anos = $pdo->query("SELECT DISTINCT ano FROM questoes WHERE ano IS NOT NULL ORDER BY ano DESC")->fetchAll(PDO::FETCH_COLUMN);
$esferas = $pdo->query("SELECT DISTINCT esfera FROM questoes WHERE esfera IS NOT NULL ORDER BY esfera ASC")->fetchAll(PDO::FETCH_COLUMN);
$escolaridades = $pdo->query("SELECT DISTINCT escolaridade FROM questoes WHERE escolaridade IS NOT NULL ORDER BY escolaridade ASC")->fetchAll(PDO::FETCH_COLUMN);
$niveis = ['Fácil', 'Médio', 'Difícil'];

function processarComentario($texto) {
    // 1. Segurança contra scripts maliciosos
    $texto = htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');

    // 2. O Tradutor: Troca [color=#hex] por <span style="color:#hex">
    $pattern = '/\[color=(#[a-fA-F0-9]{3,6}|[a-zA-Z]+)\](.*?)\[\/color\]/is';
    $texto = preg_replace($pattern, '<span style="color:$1">$2</span>', $texto);

    // 3. Respeita as quebras de linha digitadas
    return nl2br($texto);
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <title>Missões - Operação Concurso</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/questoes.css">

    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

</head>

<body style="background: var(--bg-dark); color: white;">

    <div class="filter-header">
        <form id="form-filtros">
            <div class="filter-grid">
                <div class="filter-group" style="grid-column: 1 / -1;">
                    <label><i class="fas fa-search"></i> Palavra-Chave</label>
                    <input type="text" name="busca" placeholder="Pesquisar termo nos enunciados...">
                </div>

                <div class="filter-group">
                    <label>Matérias</label>
                    <select name="materia[]" id="select-materia" multiple="multiple">
                        <?php foreach ($materias as $m): ?>
                            <option value="<?= htmlspecialchars($m) ?>"><?= htmlspecialchars($m) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-group">
                    <label>Assuntos</label>
                    <select name="assunto[]" id="select-assunto" multiple="multiple">
                        <?php foreach ($assuntos as $as): ?>
                            <option value="<?= htmlspecialchars($as) ?>"><?= htmlspecialchars($as) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>


                <div class="filter-group">
                    <label>Bancas</label>
                    <select name="banca[]" multiple="multiple">
                        <?php foreach ($bancas as $b): ?>
                            <option value="<?= htmlspecialchars($b) ?>"><?= htmlspecialchars($b) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-group">
                    <label>Esfera</label>
                    <select name="esfera[]" multiple="multiple">
                        <?php foreach ($esferas as $e): ?>
                            <option value="<?= htmlspecialchars($e) ?>"><?= htmlspecialchars($e) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-group">
                    <label>Escolaridade</label>
                    <select name="escolaridade[]" multiple>
                        <?php foreach ($escolaridades as $esc): ?>
                            <option value="<?= htmlspecialchars($esc) ?>"><?= htmlspecialchars($esc) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-group">
                    <label>Nível</label>
                    <select name="nivel[]" multiple>
                        <?php foreach ($niveis as $n): ?>
                            <option value="<?= htmlspecialchars($n) ?>"><?= htmlspecialchars($n) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-group">
                    <label>Ano</label>
                    <select name="ano[]" multiple="multiple">
                        <?php foreach ($anos as $a): ?>
                            <option value="<?= $a ?>"><?= $a ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-group" style="justify-content: flex-end;">
                    <button type="button" onclick="carregarQuestoes(1)" class="btn-filtrar-principal">
                        <i class="fas fa-crosshairs"></i> APLICAR FILTROS TÁTICOS
                    </button>
                </div>
            </div>
        </form>
        <div id="filtros-ativos" class="container-tags-inferior"></div>
    </div>

    <div class="container-main">
        <section id="feed-questoes">
            <div id="lista-questoes">
                <p style="text-align: center; color: gray;">Iniciando reconhecimento de campo...</p>
            </div>
            <div id="paginacao" style="margin: 40px 0; display: flex; justify-content: center; gap: 15px;"></div>
        </section>
    </div>

    <div id="modal-denuncia" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.85); z-index:10000; justify-content:center; align-items:center;">
    <div style="background:#161b22; padding:25px; border-radius:12px; border:1px solid #30363d; width:400px;">
        <h3 id="titulo-modal" style="color:#f1c40f; margin-top:0;">🚩 Reportar Erro</h3>
        
        <form id="form-denuncia-operacional"> <input type="hidden" id="denuncia-item-id" name="id_alvo">
            <input type="hidden" id="denuncia-categoria" name="categoria">

            <label style="display:block; color:#f1c40f; font-size:0.7rem; margin-bottom:5px;">TIPO DE IRREGULARIDADE</label>
            <select id="denuncia-tipo" name="tipo_erro" style="width:100%; padding:10px; background:#0d1117; color:white; border-radius:5px; border:1px solid #30363d; margin-bottom:15px;"></select>

            <label style="display:block; color:#f1c40f; font-size:0.7rem; margin-bottom:5px;">DESCRIÇÃO DO PROBLEMA</label>
            <textarea name="detalhes" id="denuncia-obs" required style="width:100%; height:80px; background:#0d1117; color:white; border-radius:5px; border:1px solid #30363d; padding:10px; resize:none;"></textarea>
            <div style="display:flex; gap:10px; margin-top:20px;">
                <button type="button" onclick="fecharModalDenuncia()" style="flex:1; background:#30363d; color:white; border:none; padding:10px; border-radius:5px; cursor:pointer;">ABORTAR</button>
                <button type="submit" style="flex:2; background:#238636; color:white; border:none; padding:10px; border-radius:5px; font-weight:bold; cursor:pointer;">ENVIAR RELATÓRIO</button>
            </div>
        </form>
    </div>
</div>

    <script>
        window.idUsuarioLogado = "<?php echo $_SESSION['user_id'] ?? ''; ?>";
        // Passando o ID da sessão do PHP para uma constante global no JavaScript
        const idUsuarioLogado = "<?php echo $_SESSION['user_id'] ?? ''; ?>";
    </script>

    <script src="assets/js/questoes.js"></script>
</body>

</html>