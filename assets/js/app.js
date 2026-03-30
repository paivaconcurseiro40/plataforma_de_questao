// Variáveis de controlo do cronómetro
let timerInterval;
let startTime;
let isRunning = false;

// Função para formatar o tempo (00:00:00)
function formatarTempo(diff) {
    const h = Math.floor(diff / 3600000);
    const m = Math.floor((diff % 3600000) / 60000);
    const s = Math.floor((diff % 60000) / 1000);
    return [h, m, s].map(v => v.toString().padStart(2, '0')).join(':');
}

// Atualiza o display visual
window.updateDisplay = function() {
    const now = Date.now();
    const diff = now - startTime;
    const timeString = formatarTempo(diff);
    
    const globalDisplay = document.getElementById('global-timer-display');
    if (globalDisplay) globalDisplay.innerText = timeString;
};

// Lógica de Iniciar/Parar
window.toggleTimer = function() {
    const btn = document.getElementById('btn-global-timer');
    
    if (!isRunning) {
        // INICIAR
        startTime = Date.now();
        localStorage.setItem('patrol_start_time', startTime);
        timerInterval = setInterval(window.updateDisplay, 1000);
        
        if (btn) {
            btn.innerText = "PARAR";
            btn.classList.add('running');
            btn.style.background = "#e74c3c"; // Forçar cor vermelha
        }
        isRunning = true;
    } else {
        // PARAR
        const totalSegundos = Math.floor((Date.now() - startTime) / 1000);
        
        clearInterval(timerInterval);
        localStorage.removeItem('patrol_start_time');
        
        if (document.getElementById('global-timer-display')) {
            document.getElementById('global-timer-display').innerText = "00:00:00";
        }
        
        if (btn) {
            btn.innerText = "INICIAR";
            btn.classList.remove('running');
            btn.style.background = "#2ecc71"; // Forçar cor verde
        }
        isRunning = false;

        // Salvar no banco de dados
        if (totalSegundos > 0) salvarTempoEstudo(totalSegundos);
    }
};

// Função para Minimizar
window.toggleTimerMin = function() {
    const widget = document.getElementById('timer-widget');
    const icon = document.getElementById('timer-icon');
    if (widget) {
        widget.classList.toggle('timer-minimized');
        if (icon) icon.innerText = widget.classList.contains('timer-minimized') ? '+' : '−';
    }
};

// Enviar para o PHP
function salvarTempoEstudo(segundos) {
    fetch('api/salvar_tempo.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `duracao=${segundos}`
    }).then(res => res.json()).then(data => console.log("Tempo guardado!"));
}

// Inicialização ao carregar a página
document.addEventListener('DOMContentLoaded', () => {
    // Vincular o clique da minimização
    const headerClick = document.getElementById('timer-header-click');
    if (headerClick) {
        headerClick.onclick = window.toggleTimerMin;
    }

    // Verificar se já estava a correr (Persistência)
    const savedStart = localStorage.getItem('patrol_start_time');
    if (savedStart) {
        startTime = parseInt(savedStart);
        timerInterval = setInterval(window.updateDisplay, 1000);
        isRunning = true;
        const btn = document.getElementById('btn-global-timer');
        if (btn) {
            btn.innerText = "PARAR";
            btn.classList.add('running');
            btn.style.background = "#e74c3c";
        }
    }
});
