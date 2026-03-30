<?php
require_once '../includes/db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    exit('Acesso negado');
}

$userId = $_SESSION['user_id'];

// Pega o mês e ano via GET ou usa o atual
$mes = isset($_GET['mes']) ? (int)$_GET['mes'] : (int)date('m');
$ano = isset($_GET['ano']) ? (int)$_GET['ano'] : (int)date('Y');

// Busca estudos do mês selecionado
// PDO::FETCH_KEY_PAIR transforma o resultado em um array onde a DATA é a chave e o TOTAL é o valor
$stmt = $pdo->prepare("
    SELECT DATE(data_sessao) as dia, SUM(segundos) as total 
    FROM historico_estudo 
    WHERE usuario_id = ? AND MONTH(data_sessao) = ? AND YEAR(data_sessao) = ?
    GROUP BY DATE(data_sessao)
");
$stmt->execute([$userId, $mes, $ano]);
$atividades = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

// Lógica para montar o esqueleto do calendário
$primeiroDiaData = "{$ano}-{$mes}-01";
$diasNoMes = date('t', strtotime($primeiroDiaData));
$diaSemanaInicio = date('w', strtotime($primeiroDiaData)); // 0 (dom) a 6 (sab)

echo '<div class="calendar-grid">';

// 1. Preenche os espaços vazios antes do dia 1 (para alinhar o dia da semana)
for ($i = 0; $i < $diaSemanaInicio; $i++) {
    echo '<div class="calendar-day empty" style="border:none; background:transparent;"></div>';
}

// 2. Gera os dias do mês
for ($dia = 1; $dia <= $diasNoMes; $dia++) {
    $dataChave = sprintf('%04d-%02d-%02d', $ano, $mes, $dia);
    $segundos = isset($atividades[$dataChave]) ? (int)$atividades[$dataChave] : 0;

    $nivelVerde = "";
    $tempoTexto = "";

    if ($segundos > 0) {
        // Define a intensidade do verde baseado no tempo
        if ($segundos < 3600) $nivelVerde = 'v-low';      // Menos de 1h
        elseif ($segundos < 10800) $nivelVerde = 'v-mid'; // Entre 1h e 3h
        else $nivelVerde = 'v-high';                      // Mais de 3h

        // Formata o tempo para aparecer no quadradinho (Ex: 1h 20m)
        $h = floor($segundos / 3600);
        $m = floor(($segundos % 3600) / 60);

        if ($h > 0) $tempoTexto .= "{$h}h";
        if ($m > 0) $tempoTexto .= "{$m}m";
        if ($h == 0 && $m == 0) $tempoTexto = $segundos . "s";
    }

    // Título para o Mouse (Tooltip)
    $tooltip = "Dia {$dia}: " . ($segundos > 0 ? $tempoTexto : "Sem registros");

    // Procure a linha do echo do calendar-day e substitua por esta:
    $clickAction = $segundos > 0 ? "onclick='verDetalhesDia(\"{$dataChave}\")'" : "";

    echo "<div class='calendar-day {$nivelVerde}' {$clickAction} title='{$tooltip}'>
        <span class='day-num'>{$dia}</span>
        " . ($tempoTexto ? "<span class='day-time'>{$tempoTexto}</span>" : "") . "
      </div>";
}

echo '</div>';
