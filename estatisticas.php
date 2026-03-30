<?php
require_once 'includes/db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$userId = $_SESSION['user_id'];

// --- 1. LÓGICA DE FILTRO DE DATA ---
$periodo = $_GET['periodo'] ?? '7dias';
switch ($periodo) {
    case 'hoje':
        $where = "AND DATE(data_sessao) = CURDATE()";
        $tituloPeriodo = "de Hoje";
        break;
    case '30dias':
        $where = "AND data_sessao >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
        $tituloPeriodo = "dos Últimos 30 Dias";
        break;
    case 'ano':
        $where = "AND YEAR(data_sessao) = YEAR(CURDATE())";
        $tituloPeriodo = "deste Ano (" . date('Y') . ")";
        break;
    default: // 7dias
        $where = "AND data_sessao >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
        $tituloPeriodo = "dos Últimos 7 Dias";
}

// --- 2. BUSCA DADOS PARA RESUMO E GRÁFICO ---
$stmt = $pdo->prepare("
    SELECT materia, SUM(segundos) as total_segundos, COUNT(*) as total_sessoes
    FROM historico_estudo 
    WHERE usuario_id = ? AND materia IS NOT NULL AND materia != '' $where
    GROUP BY materia 
    ORDER BY total_segundos DESC
");
$stmt->execute([$userId]);
$dadosGrafico = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalGeralSegundos = 0;
$labels = [];
$segundosBrutos = [];
foreach ($dadosGrafico as $d) {
    $labels[] = $d['materia'];
    $segundosBrutos[] = (int)$d['total_segundos'];
    $totalGeralSegundos += $d['total_segundos'];
}

$horasTotais = floor($totalGeralSegundos / 3600);
$minutosTotais = floor(($totalGeralSegundos % 3600) / 60);

include 'includes/header.php';
?>

<link rel="stylesheet" href="assets/css/estatisticas.css">
<link rel="stylesheet" href="assets/css/style.css">

<div class="stats-wrapper">

    <div class="filter-bar">
        <div>
            <h2 style="margin:0; font-size: 1.4rem; color: #fff;">Relatório de Operações</h2>
            <small style="color: #8b949e;">Análise detalhada <?= $tituloPeriodo ?></small>
        </div>
        <div class="filter-group">
            <button class="btn-filter <?= $periodo == 'hoje' ? 'active' : '' ?>" onclick="location.href='?periodo=hoje'">Hoje</button>
            <button class="btn-filter <?= $periodo == '7dias' ? 'active' : '' ?>" onclick="location.href='?periodo=7dias'">7 Dias</button>
            <button class="btn-filter <?= $periodo == '30dias' ? 'active' : '' ?>" onclick="location.href='?periodo=30dias'">Mês</button>
            <button class="btn-filter <?= $periodo == 'ano' ? 'active' : '' ?>" onclick="location.href='?periodo=ano'">Ano</button>
        </div>
    </div>

    <div class="summary-container">
        <div class="summary-card">
            <span class="label">Tempo Total Acumulado</span>
            <span class="value"><?= $horasTotais ?>h <?= $minutosTotais ?>m</span>
        </div>
        <div class="summary-card">
            <span class="label">Disciplinas Ativas</span>
            <span class="value"><?= count($labels) ?></span>
        </div>
        <div class="summary-card">
            <span class="label">Sessões Realizadas</span>
            <span class="value" style="color: #3498db;"><?= array_sum(array_column($dadosGrafico, 'total_sessoes')) ?></span>
        </div>
    </div>

    <div class="card full-width">
        <h3><span style="color: #3498db;">📊</span> Distribuição de Esforço por Matéria</h3>
        <div class="chart-area">
            <?php if (empty($labels)): ?>
                <div class="no-data">Nenhuma atividade registrada neste período.</div>
            <?php else: ?>
                <canvas id="graficoHoras"></canvas>
            <?php endif; ?>
        </div>
    </div>

    <div class="card full-width">
        <div class="calendar-header">
            <h3><span style="color: #2ecc71;">📅</span> Consistência Mensal</h3>
            <div class="calendar-nav">
                <button class="btn-nav" onclick="mudarMes(-1)">◀</button>
                <span id="mes-atual" style="font-weight: bold; min-width: 120px; text-align: center; color: #fff;">---</span>
                <button class="btn-nav" onclick="mudarMes(1)">▶</button>
            </div>
        </div>
        <div id="calendario-container">
        </div>
        <div class="calendar-legend">
            <span>Menos</span>
            <div class="legend-box"></div>
            <div class="legend-box v-low"></div>
            <div class="legend-box v-mid"></div>
            <div class="legend-box v-high"></div>
            <span>Mais</span>
        </div>
    </div>

    <div class="card full-width">
        <h3><span style="color: #f1c40f;">📋</span> Registro de Missões Recentes</h3>
        <div style="overflow-x: auto;">
            <table class="stats-table">
                <thead>
                    <tr>
                        <th>Data/Hora</th>
                        <th>Disciplina</th>
                        <th>Assunto Detectado</th>
                        <th>Tempo de Serviço</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $stmtLogs = $pdo->prepare("SELECT * FROM historico_estudo WHERE usuario_id = ? $where ORDER BY data_sessao DESC LIMIT 15");
                    $stmtLogs->execute([$userId]);
                    $sessoes = $stmtLogs->fetchAll();

                    foreach ($sessoes as $s):
                        $h = floor($s['segundos'] / 3600);
                        $m = floor(($s['segundos'] % 3600) / 60);
                        $seg = $s['segundos'] % 60;
                    ?>
                        <tr>
                            <td style="color: #8b949e;"><?= date('d/m/Y H:i', strtotime($s['data_sessao'])) ?></td>
                            <td>
                                <span class="badge-materia"><?= htmlspecialchars($s['materia']) ?></span>
                            </td>
                            <td style="color: #c9d1d9;"><?= htmlspecialchars($s['assunto'] ?: 'Operação Padrão') ?></td>
                            <td class="text-duration"><?= sprintf('%02dh %02dm %02ds', $h, $m, $seg) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>


<div id="modalDetalhes" class="modal-overlay" onclick="fecharModal()">
    <div class="modal-content" onclick="event.stopPropagation()">
        <span class="close-btn" onclick="fecharModal()">&times;</span>
        <div id="conteudo-modal">Carregando...</div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    // 1. UTILITÁRIOS
    function formatarSegundos(segundos) {
        const h = Math.floor(segundos / 3600);
        const m = Math.floor((segundos % 3600) / 60);
        const s = segundos % 60;
        let parts = [];
        if (h > 0) parts.push(h + 'h');
        if (m > 0) parts.push(m + 'm');
        if (s > 0 || (h === 0 && m === 0)) parts.push(s + 's');
        return parts.join(' ');
    }

    // 2. CONFIGURAÇÃO DO GRÁFICO
    Chart.defaults.color = '#8b949e';
    Chart.defaults.scale.grid.color = 'rgba(255, 255, 255, 0.05)';

    const ctx = document.getElementById('graficoHoras');
    if (ctx) {
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: <?= json_encode($labels) ?>,
                datasets: [{
                    label: 'Tempo Estudado',
                    data: <?= json_encode($segundosBrutos) ?>,
                    backgroundColor: 'rgba(52, 152, 219, 0.5)',
                    borderColor: '#3498db',
                    borderWidth: 1,
                    borderRadius: 6,
                    hoverBackgroundColor: '#3498db'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return Math.floor(value / 3600) + 'h';
                            }
                        }
                    },
                    x: {
                        ticks: {
                            font: {
                                size: 11
                            }
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: '#161b22',
                        titleColor: '#3498db',
                        bodyColor: '#fff',
                        borderColor: '#30363d',
                        borderWidth: 1,
                        padding: 12,
                        displayColors: false,
                        callbacks: {
                            label: function(context) {
                                return `⏱ Tempo: ${formatarSegundos(context.raw)}`;
                            }
                        }
                    }
                }
            }
        });
    }

    // 3. LÓGICA DO CALENDÁRIO
    let dataCalendario = new Date();

    function carregarCalendario() {
        const mes = dataCalendario.getMonth() + 1;
        const ano = dataCalendario.getFullYear();
        const mesesNomes = ["Janeiro", "Fevereiro", "Março", "Abril", "Maio", "Junho", "Julho", "Agosto", "Setembro", "Outubro", "Novembro", "Dezembro"];

        document.getElementById('mes-atual').innerText = mesesNomes[dataCalendario.getMonth()] + " " + ano;

        fetch(`ajax/calendario_stats.php?mes=${mes}&ano=${ano}`)
            .then(response => response.text())
            .then(html => {
                document.getElementById('calendario-container').innerHTML = html;
            })
            .catch(err => console.error("Erro ao carregar calendário:", err));
    }

    function mudarMes(delta) {
        dataCalendario.setMonth(dataCalendario.getMonth() + delta);
        carregarCalendario();
    }

    // Inicialização
    document.addEventListener('DOMContentLoaded', carregarCalendario);

    function verDetalhesDia(data) {
        document.getElementById('modalDetalhes').style.display = 'flex';
        document.getElementById('conteudo-modal').innerHTML = 'Carregando missões...';

        fetch(`ajax/detalhes_dia.php?data=${data}`)
            .then(response => response.text())
            .then(html => {
                document.getElementById('conteudo-modal').innerHTML = html;
            });
    }

    function fecharModal() {
        document.getElementById('modalDetalhes').style.display = 'none';
    }
</script>