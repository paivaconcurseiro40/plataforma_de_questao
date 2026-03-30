<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'includes/db.php';
require_once 'includes/functions.php';

// 1. Identificação do Usuário
$id_sessao = $_SESSION['user_id'] ?? $_SESSION['usuario_id'] ?? $_SESSION['id_discord'] ?? null;

if (!$id_sessao) {
    header('Location: login.php');
    exit();
}

// 2. Busca Dados do Usuário
$stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id_discord = ?");
$stmt->execute([$id_sessao]);
$u = $stmt->fetch();

if (!$u) {
    session_destroy();
    header('Location: login.php');
    exit();
}

// 3. Busca Notificações (Usando a função do seu functions.php)
$notificacoes = buscarNotificacoes($pdo, $id_sessao);
?>

<style>
    .nav-links {
        display: flex;
        align-items: center;
        gap: 20px;
    }

    .nav-links a {
        color: #8b949e;
        text-decoration: none;
        font-weight: 500;
        transition: 0.3s;
    }

    .nav-links a:hover {
        color: var(--police-blue);
    }

    .notif-container {
        position: relative;
        cursor: pointer;
    }

    .badge-count {
        position: absolute;
        top: -8px;
        right: -8px;
        background: #f85149;
        color: white;
        font-size: 10px;
        padding: 2px 6px;
        border-radius: 50%;
        font-weight: bold;
    }

    .notif-dropdown {
        display: none;
        position: absolute;
        right: 0;
        top: 120%;
        width: 320px;
        background: #161b22;
        border: 1px solid #30363d;
        border-radius: 8px;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.5);
        z-index: 1000;
    }

    .notif-header {
        padding: 12px;
        border-bottom: 1px solid #30363d;
        display: flex;
        justify-content: space-between;
        align-items: center;
        color: #f0f6fc;
    }

    .notif-item {
        padding: 12px;
        border-bottom: 1px solid #21262d;
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 10px;
    }

    .notif-item:hover {
        background: #1f242c;
    }

    .notif-content {
        flex: 1;
        font-size: 0.85rem;
        color: #c9d1d9;
    }

    .notif-content small {
        display: block;
        color: #8b949e;
        font-size: 0.7rem;
        margin-top: 4px;
    }

    .btn-del-notif {
        background: none;
        border: none;
        color: #f85149;
        cursor: pointer;
        font-size: 1.1rem;
        line-height: 1;
        padding: 0 5px;
        opacity: 0.7;
    }

    .btn-del-notif:hover {
        opacity: 1;
    }

    .profile-nav {
        display: flex;
        align-items: center;
        gap: 12px;
        border-left: 1px solid #30363d;
        padding-left: 20px;
    }

    .profile-nav img {
        width: 35px;
        height: 35px;
        border-radius: 50%;
        border: 2px solid #3498db;
    }

    .rank-badge {
        background: linear-gradient(to left, #161b22, #29323f);
        color: white;
        font-size: 0.65rem;
        padding: 2px 6px;
        border-radius: 4px;
        font-weight: bold;
        border: 1px solid #535353;
    }

    /* Timer Widget */
    .timer-float {
        position: fixed;
        bottom: 20px;
        left: 20px;
        background: #161b22;
        border: 2px solid #3498db;
        border-radius: 8px;
        z-index: 1000;
        width: 150px;
        font-family: monospace;
    }

    .timer-header {
        background: #3498db;
        color: white;
        padding: 8px;
        cursor: pointer;
        display: flex;
        justify-content: space-between;
        font-size: 12px;
    }

    #timer-content {
        padding: 10px;
        text-align: center;
    }

    #global-timer-display {
        font-size: 1.2rem;
        color: #fff;
        margin-bottom: 5px;
    }

    #btn-global-timer {
        width: 100%;
        border: none;
        border-radius: 4px;
        padding: 5px;
        color: white;
        cursor: pointer;
        font-weight: bold;
    }
</style>

<header>
    <div class="logo">
        <img src="./assets/img/padrao/coe.png" alt="COE" style="width: 45px;">
    </div>

    <nav class="nav-links">
        <a href="index.php">Painel Tático</a>
        <a href="questoes.php">Missões</a>
        <a href="ranking.php">Ranking</a>

        <div class="notif-container" onclick="toggleNotif(event)">
            <span style="font-size: 1.3rem;">🔔</span>
            <span id="notif-badge" class="badge-count" style="<?= count($notificacoes) > 0 ? '' : 'display:none;' ?>">
                <?= count($notificacoes) ?>
            </span>

            <div id="dropdownNotif" class="notif-dropdown">
                <div class="notif-header">
                    <span style="font-size: 0.75rem; font-weight: bold; color: #e3b341;">NOTIFICAÇÕES</span>
                    <button onclick="acaoNotificacao('limpar')" style="background:none; border:none; color:#58a6ff; font-size:0.65rem; cursor:pointer;">Limpar Tudo</button>
                </div>

                <ul id="container-notificacoes" style="list-style:none; padding:0; margin:0; max-height: 350px; overflow-y: auto;">
                    <?php if (empty($notificacoes)): ?>
                        <li style="padding:20px; text-align:center; color:#8b949e; font-size:0.8rem;">Nenhuma notificação encontrada.</li>
                    <?php else: ?>
                        <?php foreach ($notificacoes as $n): ?>
                            <li class="notif-item" id="notif-<?= $n['id'] ?>">
                                <div class="notif-content">
                                    <?= htmlspecialchars($n['mensagem']) ?>
                                    <small><?= date('d/m H:i', strtotime($n['data_notificacao'])) ?></small>
                                </div>
                                <button class="btn-del-notif" onclick="event.stopPropagation(); acaoNotificacao('deletar', <?= $n['id'] ?>)">&times;</button>
                            </li>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </ul>
                <div id="paginacao-notificacoes" style="padding: 5px; text-align: center;"></div>
            </div>
        </div>

        <div class="profile-nav">
            <div style="text-align: right;">
                <div style="color: #f0f6fc; font-size: 0.85rem; font-weight: bold;"><?= htmlspecialchars($u['nome']) ?></div>
                <div class="rank-badge"><?= htmlspecialchars($u['patente']) ?></div>
            </div>
            <a href="perfil.php">
                <img src="<?= htmlspecialchars($u['avatar']) ?>" alt="Avatar">
            </a>
            <a href="logout.php" style="color: #f85149; font-size: 0.75rem; text-decoration: none; margin-left: 5px;">Sair</a>
        </div>
    </nav>

    <div id="timer-widget" class="timer-float">
        <div id="timer-header-click" class="timer-header">
            <span>⏱️ PATRULHA</span>
            <span id="timer-icon">−</span>
        </div>
        <div id="timer-content">
            <select id="timer-materia" class="timer-select" style="width:100%; margin-bottom:5px; font-size:10px; background:#0d1117; color:white; border:1px solid #30363d;">
                <option value="">Selecione a Matéria...</option>
                <?php
                // Busca as matérias únicas que você já tem na tabela de questões
                $stmtM = $pdo->query("SELECT DISTINCT materia FROM questoes ORDER BY materia ASC");
                while ($m = $stmtM->fetch()) {
                    echo "<option value='" . htmlspecialchars($m['materia']) . "'>" . htmlspecialchars($m['materia']) . "</option>";
                }
                ?>
            </select>

            <input type="text" id="timer-assunto" placeholder="Assunto..." style="width:100%; margin-bottom:8px; font-size:10px; background:#0d1117; color:white; border:1px solid #30363d; padding:2px;">

            <div id="global-timer-display">00:00:00</div>
            <button id="btn-global-timer">INICIAR</button>
        </div>
    </div>
</header>

<script>
    // Gerenciamento do Dropdown
    function toggleNotif(event) {
        event.stopPropagation();
        const dropdown = document.getElementById('dropdownNotif');
        const isVisible = dropdown.style.display === 'block';

        // Fecha todos os outros dropdowns se houver
        dropdown.style.display = isVisible ? 'none' : 'block';

        // Se for abrir, podemos atualizar a lista via AJAX opcionalmente
        if (!isVisible) {
            // carregarNotificacoes(1); // Descomente se quiser atualizar sempre que abrir
        }
    }

    // Fechar ao clicar fora
    document.addEventListener('click', function(e) {
        const dropdown = document.getElementById('dropdownNotif');
        if (!dropdown.contains(e.target)) {
            dropdown.style.display = 'none';
        }
    });

    // Ações de Notificação (Deletar/Limpar)
    function acaoNotificacao(tipo, id = null) {
        if (tipo === 'limpar' && !confirm("Deseja apagar todas as notificações?")) return;

        const url = tipo === 'limpar' ?
            'api/gerenciar_notificacoes.php?acao=limpar' :
            `api/gerenciar_notificacoes.php?acao=deletar&id=${id}`;

        fetch(url)
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    if (tipo === 'limpar') {
                        document.getElementById('container-notificacoes').innerHTML = '<li style="padding:20px; text-align:center; color:#8b949e; font-size:0.8rem;">Nenhuma notificação encontrada.</li>';
                        document.getElementById('notif-badge').style.display = 'none';
                    } else {
                        // Remove o item da lista visualmente
                        const item = document.getElementById(`notif-${id}`);
                        if (item) item.remove();

                        // Atualiza o contador do Badge
                        const badge = document.getElementById('notif-badge');
                        let count = parseInt(badge.innerText) - 1;
                        if (count <= 0) {
                            badge.style.display = 'none';
                            document.getElementById('container-notificacoes').innerHTML = '<li style="padding:20px; text-align:center; color:#8b949e; font-size:0.8rem;">Nenhuma notificação encontrada.</li>';
                        } else {
                            badge.innerText = count;
                        }
                    }
                }
            })
            .catch(err => console.error("Erro ao processar notificação:", err));
    }

    // Lógica do Cronômetro Persistente
    const Timer = {
        interval: null,
        start() {
            const startTime = localStorage.getItem('patrol_start_time');
            if (!startTime) return;

            // Mantém a matéria e o assunto preenchidos se a página recarregar
            if (localStorage.getItem('patrol_materia')) {
                document.getElementById('timer-materia').value = localStorage.getItem('patrol_materia');
            }
            if (localStorage.getItem('patrol_assunto')) {
                document.getElementById('timer-assunto').value = localStorage.getItem('patrol_assunto');
            }

            this.interval = setInterval(() => {
                const diff = Math.floor((Date.now() - startTime) / 1000);
                const h = Math.floor(diff / 3600).toString().padStart(2, '0');
                const m = Math.floor((diff % 3600) / 60).toString().padStart(2, '0');
                const s = (diff % 60).toString().padStart(2, '0');
                document.getElementById('global-timer-display').innerText = `${h}:${m}:${s}`;
            }, 1000);

            const btn = document.getElementById('btn-global-timer');
            btn.innerText = "PARAR";
            btn.style.background = "#f85149";
        },
        stop() {
            clearInterval(this.interval);
            const startTime = localStorage.getItem('patrol_start_time');
            const total = Math.floor((Date.now() - startTime) / 1000);

            const materia = document.getElementById('timer-materia').value;
            const assunto = document.getElementById('timer-assunto').value;

            // Limpa tudo do localStorage
            localStorage.removeItem('patrol_start_time');
            localStorage.removeItem('patrol_materia');
            localStorage.removeItem('patrol_assunto');

            document.getElementById('global-timer-display').innerText = "00:00:00";
            const btn = document.getElementById('btn-global-timer');
            btn.innerText = "INICIAR";
            btn.style.background = "#2ecc71";

            const params = new URLSearchParams();
            params.append('duracao', total);
            params.append('materia', materia);
            params.append('assunto', assunto);

            fetch('api/salvar_tempo.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: params.toString()
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        alert(`Missão Cumprida! XP Ganho: ${data.xp_ganho}`);
                        location.reload();
                    }
                });
        }
    };

    document.getElementById('btn-global-timer').onclick = function() {
        if (localStorage.getItem('patrol_start_time')) {
            Timer.stop();
        } else {
            const mat = document.getElementById('timer-materia').value;
            const ass = document.getElementById('timer-assunto').value;

            if (mat === "") {
                alert("Selecione uma disciplina para iniciar a patrulha!");
                return;
            }

            localStorage.setItem('patrol_start_time', Date.now());
            localStorage.setItem('patrol_materia', mat);
            localStorage.setItem('patrol_assunto', ass);
            Timer.start();
        }
    };

    document.getElementById('timer-header-click').onclick = function() {
        const widget = document.getElementById('timer-widget');
        widget.style.height = widget.style.height === '32px' ? 'auto' : '32px';
        widget.style.overflow = 'hidden';
        document.getElementById('timer-icon').innerText = widget.style.height === '32px' ? '+' : '−';
    };

    // Iniciar timer se já estiver rodando
    if (localStorage.getItem('patrol_start_time')) Timer.start();
    else document.getElementById('btn-global-timer').style.background = "#2ecc71";
</script>