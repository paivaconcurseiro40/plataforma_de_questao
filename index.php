<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$userId = $_SESSION['user_id'];
$periodo = $_GET['periodo_questoes'] ?? 'hoje';

// --- 0. FILTROS DE TEMPO ---
switch ($periodo) {
    case 'hoje':
        $whereQ = "AND DATE(h.data_resolucao) = CURDATE()";
        break;
    case '7dias':
        $whereQ = "AND DATE(h.data_resolucao) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
        break;
    case '30dias':
        $whereQ = "AND DATE(h.data_resolucao) >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
        break;
    case 'ano':
        $whereQ = "AND YEAR(h.data_resolucao) = YEAR(CURDATE())";
        break;
    default:
        $whereQ = "AND DATE(h.data_resolucao) = CURDATE()";
}

// --- 1. ESTATÍSTICAS DE TEMPO (PATRULHA) ---
$periodos = [
    'dia'    => "AND DATE(data_sessao) = CURDATE()",
    'semana' => "AND DATE(data_sessao) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)",
    'mes'    => "AND MONTH(data_sessao) = MONTH(CURDATE()) AND YEAR(data_sessao) = YEAR(CURDATE())",
    'ano'    => "AND YEAR(data_sessao) = YEAR(CURDATE())"
];

$stats_tempo = [];
foreach ($periodos as $chave => $sql) {
    $stmt = $pdo->prepare("SELECT SUM(segundos) as total FROM historico_estudo WHERE usuario_id = ? $sql");
    $stmt->execute([$userId]);
    $segundos = (int)($stmt->fetch()['total'] ?? 0);
    $h = floor($segundos / 3600);
    $m = floor(($segundos % 3600) / 60);
    $stats_tempo[$chave] = "{$h}h {$m}m";
}

// --- 2. DESEMPENHO EM QUESTÕES (Corrigido com LEFT JOIN) ---
$stmt = $pdo->prepare("
    SELECT 
        IFNULL(m.nome, 'Geral') as disciplina, 
        SUM(CASE WHEN h.acertou = 1 THEN 1 ELSE 0 END) as total_acertos, 
        SUM(CASE WHEN h.acertou = 0 THEN 1 ELSE 0 END) as total_erros 
    FROM historico_questoes h
    LEFT JOIN questoes q ON h.questao_id = q.id
    LEFT JOIN materias m ON q.materia_id = m.id
    WHERE h.usuario_id = ? $whereQ 
    GROUP BY disciplina
");
$stmt->execute([$userId]);
$dadosQuestoes = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

$geralAcertos = (int)array_sum(array_column($dadosQuestoes, 'total_acertos'));
$geralErros = (int)array_sum(array_column($dadosQuestoes, 'total_erros'));

// --- 3. DADOS PARA O GRÁFICO DE LINHA (Engajamento) ---
$labelsLinha = [];
$valoresLinha = [];
for ($i = 6; $i >= 0; $i--) {
    $d = date('d/m', strtotime("-$i days"));
    $labelsLinha[] = $d;
    $valoresLinha[$d] = 0;
}

$stmt = $pdo->prepare("
    SELECT DATE(data_resolucao) as dia, COUNT(*) as total 
    FROM historico_questoes 
    WHERE usuario_id = ? AND DATE(data_resolucao) >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    GROUP BY DATE(data_resolucao)
");
$stmt->execute([$userId]);
$dadosEngajamento = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

foreach ($dadosEngajamento as $row) {
    $formatada = date('d/m', strtotime($row['dia']));
    if (isset($valoresLinha[$formatada])) $valoresLinha[$formatada] = (int)$row['total'];
}
$valoresLinhaFinal = array_values($valoresLinha);

// --- 4. FOCO POR ÁREA (Baseado em TEMPO) ---
$stmt = $pdo->prepare("
    SELECT IFNULL(materia, 'Outros') as nome, SUM(segundos) as total 
    FROM historico_estudo 
    WHERE usuario_id = ? AND segundos > 0
    GROUP BY materia 
    ORDER BY total DESC 
    LIMIT 6
");
$stmt->execute([$userId]);
$dadosMaterias = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

$labelsDoughnut = [];
$valoresDoughnut = [];
$coresFinais = [];
$paletaCores = ['#3498db', '#2ecc71', '#f1c40f', '#e74c3c', '#9b59b6', '#1abc9c'];

foreach ($dadosMaterias as $index => $m) {
    $labelsDoughnut[] = $m['nome'];
    $valoresDoughnut[] = (int)$m['total'];
    $coresFinais[] = $paletaCores[$index % count($paletaCores)];
}

// --- 5. STATUS, SEQUÊNCIA E RANKING ---
$stmt = $pdo->prepare("SELECT id FROM historico_estudo WHERE usuario_id = ? AND (segundos = 0 OR segundos IS NULL) AND DATE(data_sessao) = CURDATE() LIMIT 1");
$stmt->execute([$userId]);
$estaEstudando = $stmt->fetch();
$statusTexto = $estaEstudando ? "Em Serviço" : "Folgando";
$statusCor = $estaEstudando ? "#3498db" : "#8b949e";

$stmt = $pdo->prepare("SELECT COUNT(DISTINCT DATE(data_resolucao)) as total_dias FROM historico_questoes WHERE usuario_id = ? AND data_resolucao >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)");
$stmt->execute([$userId]);
$sequenciaDias = (int)($stmt->fetch()['total_dias'] ?? 0);

$stmt = $pdo->prepare("
    SELECT posicao FROM (
        SELECT usuario_id, RANK() OVER (ORDER BY COUNT(*) DESC) as posicao
        FROM historico_questoes
        GROUP BY usuario_id
    ) as ranking WHERE usuario_id = ?
");
$stmt->execute([$userId]);
$posicaoRanking = $stmt->fetch()['posicao'] ?? '---';
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <title>QG de Operações - Missão Concurso</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/grafico_questoes.css">
    <style>
        .dashboard-container {
            /* Mesma lógica da página de perfil */
            max-width: 1200px;
            /* Limita a largura para não esticar demais */
            margin: 0 auto;
            /* Centraliza na tela */
            padding: 20px;
            /* Espaço interno para não colar nas bordas */

            display: flex;
            flex-wrap: wrap;
            /* Permite que os cards pulem de linha no celular */
            gap: 20px;
            /* Espaço entre os cards */
        }

        .card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.2);
            transition: transform 0.2s;
        }

        .card:hover {
            border-color: var(--police-blue);
        }

        /* Garante que os cards ocupem o espaço correto dentro do flex */
        .col-8 {
            width: calc(66.6% - 20px);
            flex-grow: 1;
        }

        .col-4 {
            width: calc(33.3% - 20px);
            flex-grow: 1;
        }

        .col-12 {
            width: 100%;
        }

        .questoes-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 20px;
            align-items: center;
        }

        .tempo-header {
            text-align: center;
            margin-bottom: 20px;
        }

        .tempo-display {
            font-size: 2.5rem;
            font-weight: 800;
            color: #fff;
            text-shadow: 0 0 10px rgba(52, 152, 219, 0.3);
        }

        .nav-periodos {
            display: flex;
            justify-content: center;
            gap: 8px;
            background: rgba(0, 0, 0, 0.2);
            padding: 5px;
            border-radius: 50px;
            margin-bottom: 15px;
        }

        .btn-p,
        .btn-filter {
            background: none;
            border: none;
            color: var(--text-gray);
            padding: 6px 15px;
            border-radius: 20px;
            cursor: pointer;
            font-size: 0.8rem;
            font-weight: bold;
            transition: 0.3s;
        }

        .btn-p.active,
        .btn-filter.active {
            background: var(--police-blue);
            color: white;
        }

        .chart-container {
            position: relative;
            height: 250px;
            width: 100%;
        }

        .chart-container-side {
            position: relative;
            height: 200px;
        }

        .porcentagem-label {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            text-align: center;
            width: 100%;
        }

        .porcentagem-label h2 {
            margin: 0;
            font-size: 1.8rem;
            color: #fff;
        }

        .porcentagem-label span {
            display: block;
            color: var(--text-gray);
            text-transform: uppercase;
            font-size: 0.7rem;
        }

        h3 {
            font-size: 1rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: var(--text-gray);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .relatorio-disciplinas {
            width: 100%;
            overflow-x: auto;
            /* Cria uma barra de rolagem interna se a tabela for grande demais */
            -webkit-overflow-scrolling: touch;
        }

        .stats-table {
            min-width: 400px;
            /* Garante que a tabela mantenha uma estrutura legível ao rolar */
        }

        .footer-status-container {
            background: linear-gradient(135deg, #161b22 0%, #0d1117 100%);
            display: flex;
            justify-content: space-around;
            padding: 20px;
            flex-wrap: wrap;
            /* Permite que os itens pulem de linha se não couberem */
            gap: 20px;
        }

        /* Ajuste para telas menores (Celular) */
        @media (max-width: 992px) {

            .col-8,
            .col-4 {
                width: 100%;
                /* No celular, todos ficam com 100%, igual no perfil */
            }
        }

        @media (max-width: 768px) {
            .questoes-grid {
                grid-template-columns: 1fr;
                /* Um gráfico em cima do outro */
            }

            .chart-container-main {
                height: 250px !important;
                /* Diminui um pouco a altura para caber na tela do celular */
            }

            .tempo-display {
                font-size: 1.8rem;
                /* Diminui o número do tempo para não quebrar linha */
            }
        }

        @media (max-width: 600px) {
            .footer-status-container>div {
                flex: 1 1 100%;
                /* Cada item ocupa uma linha inteira no celular */
                border-bottom: 1px solid var(--border);
                padding-bottom: 15px;
            }

            .footer-status-container>div:last-child {
                border-bottom: none;
            }
        }
    </style>
</head>

<body>
    <?php
    // 2. O HEADER DEVE ENTRAR AQUI, DENTRO DO BODY
    include 'includes/header.php';
    ?>
    <div class="dashboard-container">

        <div class="card col-12" style="background: linear-gradient(135deg, #161b22 0%, #0d1117 100%); display: flex; justify-content: space-around; padding: 30px; flex-wrap: wrap; gap: 20px; border: 1px solid var(--border); border-radius: 8px;">
            <div style="text-align: center; min-width: 120px;">
                <div style="font-size: 1.5rem;">🛡️</div>
                <div style="color: <?= $statusCor ?>; font-weight: bold; font-size: 1.2rem;"><?= $statusTexto ?></div>
                <small style="color: var(--text-main); opacity: 0.7;">STATUS</small>
            </div>
            <div style="text-align: center; min-width: 120px;">
                <div style="font-size: 1.5rem;">🔥</div>
                <div style="color: var(--gold); font-weight: bold; font-size: 1.2rem;"><?= $sequenciaDias ?> Dias</div>
                <small style="color: var(--text-main); opacity: 0.7;">SEQUÊNCIA</small>
            </div>
            <div style="text-align: center; min-width: 120px;">
                <div style="font-size: 1.5rem;">🏆</div>
                <div style="color: #2ecc71; font-weight: bold; font-size: 1.2rem;">Top <?= $posicaoRanking ?></div>
                <small style="color: var(--text-main); opacity: 0.7;">RANKING</small>
            </div>
        </div>

        <div class="card col-12 footer-status-container">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 15px;">
                <h3 style="margin: 0; min-width: fit-content; border-left: 4px solid #2ecc71; padding-left: 10px;">
                    <span style="color: #2ecc71;">🎯</span> Desempenho em Questões
                </h3>

                <div class="nav-periodos" style="margin: 0; display: flex; gap: 5px; background: rgba(0,0,0,0.2); padding: 5px; border-radius: 50px;">
                    <button class="btn-filter active" onclick="filtrarDesempenho('hoje', this)">Hoje</button>
                    <button class="btn-filter" onclick="filtrarDesempenho('semana', this)">Semana</button>
                    <button class="btn-filter" onclick="filtrarDesempenho('mes', this)">Mês</button>
                </div>
            </div>

            <div class="questoes-grid">
                <div class="chart-container-main" style="height: 300px; position: relative;">
                    <canvas id="chartBarrasQuestoes"></canvas>
                </div>
                <div class="chart-container-side">
                    <canvas id="chartRoscaQuestoes"></canvas>
                    <div class="porcentagem-label">
                        <h2 id="porcentagem-central-texto">0%</h2>
                        <span>Acertos</span>
                    </div>
                </div>
            </div>

            <button onclick="toggleRelatorio()" class="btn-detalhes" style="width: 100%; margin-top: 15px; background: rgba(255,255,255,0.05); border: 1px solid var(--border); color: #2ecc71; padding: 10px; border-radius: 8px; cursor: pointer; font-weight: bold;">
                🔍 VER DETALHES POR DISCIPLINA
            </button>

            <div id="relatorio-disciplinas-container" style="display: none; margin-top: 20px;">
                <table class="stats-table" style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="text-align: left; color: var(--text-gray); font-size: 0.8rem;">
                            <th style="padding: 10px;">Disciplina</th>
                            <th>Acertos</th>
                            <th>Erros</th>
                            <th>Aproveitamento</th>
                        </tr>
                    </thead>
                    <tbody id="tabela-corpo-disciplinas">
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card col-12 footer-status-container">
            <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                <h3><span style="color: var(--police-blue);">⏱️</span> Tempo de Patrulha</h3>
                <a href="estatisticas.php" style="text-decoration: none;">📊</a>
            </div>
            <div class="tempo-header">
                <div class="nav-periodos" style="max-width: 400px; margin: 0 auto 15px;">
                    <button class="btn-p active" onclick="updateT(this, 'dia')">Dia</button>
                    <button class="btn-p" onclick="updateT(this, 'semana')">Semana</button>
                    <button class="btn-p" onclick="updateT(this, 'mes')">Mês</button>
                    <button class="btn-p" onclick="updateT(this, 'ano')">Ano</button>
                </div>
                <div id="display-tempo" class="tempo-display"><?= $stats_tempo['dia'] ?></div>
            </div>
        </div>

        <div class="card col-8 footer-status-container">
            <h3><span>📈</span> Engajamento Operacional</h3>
            <div class="chart-container"><canvas id="lineChart"></canvas></div>
        </div>

        <div class="card col-4 footer-status-container">
            <h3><span>🎯</span> Foco por Área</h3>
            <div class="chart-container"><canvas id="donutChart"></canvas></div>
        </div>

    </div>

    <script>
        // 1. VARIÁVEIS GLOBAIS (Persistem entre atualizações de filtros)
        let chartBarras = null;
        let chartRosca = null;
        let chartLinha = null;
        let chartDonutFoco = null;

        // Dados iniciais de tempo injetados pelo PHP
        const tempoData = <?= json_encode($stats_tempo) ?> || {};

        // 2. FUNÇÕES AUXILIARES
        function formatarSegundos(segundos) {
            if (!segundos) return '0s';
            const h = Math.floor(segundos / 3600);
            const m = Math.floor((segundos % 3600) / 60);
            return h > 0 ? `${h}h ${m}m` : `${m}m`;
        }

        // 3. FUNÇÕES GLOBAIS (Acessíveis pelo HTML onclick)

        // Alternar visibilidade do relatório
        window.toggleRelatorio = function() {
            const container = document.getElementById('relatorio-disciplinas-container');
            if (container) {
                const isHidden = container.style.display === 'none' || container.style.display === '';
                container.style.display = isHidden ? 'block' : 'none';
            }
        };

        // Atualizar Display de Tempo (Patrulha)
        window.updateT = function(btn, p) {
            const display = document.getElementById('display-tempo');
            if (display && tempoData[p]) {
                display.innerText = tempoData[p];
                document.querySelectorAll('.btn-p').forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
            }
        };

        // Função Principal de Filtro (AJAX) - SINCRONIZADA COM O PHP
        window.filtrarDesempenho = function(periodo, btn) {
            if (btn) {
                document.querySelectorAll('.btn-filter').forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
            }

            // Tradução: O JS usa 'semana/mes', mas o seu PHP espera '7dias/30dias'
            let periodoParaPhp = periodo;
            if (periodo === 'semana') periodoParaPhp = '7dias';
            if (periodo === 'mes') periodoParaPhp = '30dias';

            fetch(`api/get_desempenho.php?periodo=${periodoParaPhp}`)
                .then(response => {
                    if (!response.ok) throw new Error('Erro na rede');
                    return response.json();
                })
                .then(data => {
                    // Debug: Veja no console se os dados estão chegando
                    console.log("Dados da API:", data);

                    atualizarTabelaDisciplinas(data);
                    atualizarGraficosQuestoes(data);
                })
                .catch(err => {
                    console.error("Erro ao carregar dados:", err);
                    const corpo = document.getElementById('tabela-corpo-disciplinas');
                    if (corpo) corpo.innerHTML = '<tr><td colspan="4" style="text-align:center; color:red;">Erro ao carregar dados.</td></tr>';
                });
        };

        // 4. ATUALIZAÇÃO DE INTERFACE
        function atualizarTabelaDisciplinas(dados) {
            const corpo = document.getElementById('tabela-corpo-disciplinas');
            const h2Porcentagem = document.getElementById('porcentagem-central-texto');
            if (!corpo) return;

            corpo.innerHTML = '';
            let geralAcertos = 0;
            let geralErros = 0;

            // Se a API retornar erro ou vazio
            if (!dados || dados.length === 0 || dados.error) {
                corpo.innerHTML = '<tr><td colspan="4" style="text-align:center; padding:20px; color:gray;">Nenhum dado para este período.</td></tr>';
                if (h2Porcentagem) h2Porcentagem.innerText = "0%";
                return;
            }

            dados.forEach(dq => {
                const acertos = parseInt(dq.total_acertos) || 0;
                const erros = parseInt(dq.total_erros) || 0;
                const total = acertos + erros;
                const perc = total > 0 ? Math.round((acertos / total) * 100) : 0;
                geralAcertos += acertos;
                geralErros += erros;

                corpo.innerHTML += `
            <tr style="border-top: 1px solid var(--border);">
                <td style="padding: 12px 10px;">
                    <span class="badge-materia" style="background: rgba(46, 204, 113, 0.1); color: #2ecc71; padding: 4px 8px; border-radius: 4px; font-size: 0.8rem;">
                        ${dq.disciplina}
                    </span>
                </td>
                <td style="color: #2ecc71; font-weight: bold;">${acertos}</td>
                <td style="color: #e74c3c; font-weight: bold;">${erros}</td>
                <td>
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <div style="flex-grow: 1; height: 6px; background: rgba(255,255,255,0.1); border-radius: 4px;">
                            <div style="width: ${perc}%; height: 100%; background: #2ecc71; border-radius: 4px;"></div>
                        </div>
                        <small>${perc}%</small>
                    </div>
                </td>
            </tr>`;
            });

            // Atualiza o círculo central com a média geral
            if (h2Porcentagem) {
                const totalGeral = geralAcertos + geralErros;
                h2Porcentagem.innerText = totalGeral > 0 ? Math.round((geralAcertos / totalGeral) * 100) + "%" : "0%";
            }
        }

        function atualizarGraficosQuestoes(dados) {
            const labels = dados.map(d => d.disciplina);
            const acertos = dados.map(d => parseInt(d.total_acertos) || 0);
            const erros = dados.map(d => parseInt(d.total_erros) || 0);

            const totalAcertos = acertos.reduce((a, b) => a + b, 0);
            const totalErros = erros.reduce((a, b) => a + b, 0);

            Chart.defaults.color = '#8b949e';

            // Gráfico de Barras
            // Gráfico de Barras
            const ctxBarras = document.getElementById('chartBarrasQuestoes');
            if (ctxBarras) {
                if (chartBarras) chartBarras.destroy();
                chartBarras = new Chart(ctxBarras, {
                    type: 'bar',
                    data: {
                        labels: labels,
                        datasets: [{
                                label: 'Acertos',
                                data: acertos,
                                backgroundColor: '#2ecc71',
                                borderRadius: 4
                            },
                            {
                                label: 'Erros',
                                data: erros,
                                backgroundColor: '#e74c3c',
                                borderRadius: 4
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            x: {
                                display: false, // Isso remove completamente os nomes em diagonal abaixo das barras
                                grid: {
                                    display: false
                                }
                            },
                            y: {
                                beginAtZero: true,
                                grid: {
                                    color: 'rgba(255, 255, 255, 0.05)'
                                }
                            }
                        },
                        plugins: {
                            legend: {
                                display: true,
                                position: 'top',
                                labels: {
                                    color: '#8b949e'
                                }
                            }
                        }
                    }
                });
            }

            // Gráfico de Rosca (Geral)
            const ctxRosca = document.getElementById('chartRoscaQuestoes');
            if (ctxRosca) {
                if (chartRosca) chartRosca.destroy();
                chartRosca = new Chart(ctxRosca, {
                    type: 'doughnut',
                    data: {
                        labels: ['Acertos', 'Erros'],
                        datasets: [{
                            data: [totalAcertos, totalErros],
                            backgroundColor: ['#2ecc71', '#e74c3c'],
                            borderWidth: 0,
                            cutout: '75%'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                display: false
                            }
                        }
                    }
                });
            }
        }

        // 5. INICIALIZAÇÃO (Roda ao carregar a página)
        document.addEventListener('DOMContentLoaded', () => {
            // --- Gráfico de Linha (Engajamento) ---
            const ctxLinha = document.getElementById('lineChart');
            if (ctxLinha) {
                chartLinha = new Chart(ctxLinha, {
                    type: 'line',
                    data: {
                        labels: <?= json_encode($labelsLinha) ?>,
                        datasets: [{
                            data: <?= json_encode($valoresLinhaFinal) ?>,
                            borderColor: '#3498db',
                            backgroundColor: 'rgba(52, 152, 219, 0.1)',
                            borderWidth: 3,
                            tension: 0.4,
                            fill: true
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                display: false
                            }
                        }
                    }
                });
            }

            // --- Gráfico de Foco (Donut) ---
            const ctxDonut = document.getElementById('donutChart');
            if (ctxDonut) {
                chartDonutFoco = new Chart(ctxDonut, {
                    type: 'doughnut',
                    data: {
                        labels: <?= json_encode($labelsDoughnut) ?>,
                        datasets: [{
                            data: <?= json_encode($valoresDoughnut) ?>,
                            backgroundColor: <?= json_encode($coresFinais) ?>,
                            borderWidth: 0
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    boxWidth: 10,
                                    color: '#8b949e'
                                }
                            },
                            tooltip: {
                                callbacks: {
                                    label: (ctx) => ` ${ctx.label}: ${formatarSegundos(ctx.parsed)}`
                                }
                            }
                        }
                    }
                });
            }

            // --- CARGA INICIAL DE QUESTÕES ---
            // Como o dia 08/02 está vazio, vamos iniciar carregando a 'semana' 
            // para que o gráfico já abra com as informações do dia 03/02 que estão no seu banco.
            const btnSemana = document.querySelector('button[onclick*="semana"]');
            window.filtrarDesempenho('semana', btnSemana);
        });
    </script>
</body>

</html>