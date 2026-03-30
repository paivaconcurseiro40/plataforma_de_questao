// --- 1. ESTILOS TÁTICOS (MANTIDOS) ---
const style = document.createElement("style");
style.innerHTML = `
    .btn-reportar-js {
        display: inline-flex; align-items: center; gap: 8px;
        background: #161b22; color: #ffffff; border: 1px solid #30363d;
        padding: 6px 12px; border-radius: 6px; font-weight: bold;
        font-size: 11px; cursor: pointer; text-transform: uppercase;
        transition: 0.2s; font-family: 'Inter', sans-serif;
    }
    .btn-reportar-js:hover { background: #f10f0f; color: #0d1117; }
`;
document.head.appendChild(style);

let paginaAtual = 1;
let selecaoTemporaria = {}; // INICIALIZAÇÃO COMO OBJETO

// --- 2. INICIALIZAÇÃO (SELECT2 E EVENTOS) ---
$(document).ready(function () {
    const $selectMateria = $("#select-materia").select2({
        placeholder: "Clique para selecionar matérias...",
        allowClear: true,
        width: "100%",
        closeOnSelect: false,
    });

    // Inicialização simples do Assunto (sem funções de setinha)
    $("#select-assunto").select2({
        placeholder: "Selecione os Assuntos...",
        allowClear: true,
        width: "100%",
        closeOnSelect: false,
    });

    $selectMateria.on("change", function () {
        atualizarAssuntosDinamicos();
    });

    // Outros selects
    $("select[multiple]").not("#select-materia, #select-assunto").select2({
        placeholder: "Selecione...",
        allowClear: true,
        width: "100%",
        closeOnSelect: false,
    });

    carregarQuestoes(1);
});

// --- 3. FUNÇÃO DINÂMICA DE ASSUNTOS (ESTILO GRAN) ---
function atualizarAssuntosDinamicos() {
    const materias = $('#select-materia').val(); 
    const $selectAssunto = $('#select-assunto');
    const valoresAtuais = $selectAssunto.val() || [];

    $.ajax({
        url: 'api/get_assuntos.php',
        type: 'POST', // Mudamos para POST para maior estabilidade
        data: { 
            materias: materias,
            _t: Date.now() // Timestamp para explodir o cache do navegador
        },
        dataType: 'json',
        success: function(data) {
            $selectAssunto.empty();
            if (Array.isArray(data)) {
                data.forEach(assunto => {
                    const selected = valoresAtuais.includes(assunto);
                    const option = new Option(assunto, assunto, selected, selected);
                    $selectAssunto.append(option);
                });
            }
            $selectAssunto.trigger('change');
        },
        error: function(xhr) {
            console.error("Erro crítico na API:", xhr.responseText);
        }
    });
}

// --- 4. CARREGAMENTO DE QUESTÕES COM SORTEIO E NUMERAÇÃO ---
function carregarQuestoes(pagina) {
  paginaAtual = pagina;
  const formElement = document.getElementById("form-filtros");
  const formData = new FormData(formElement);
  const params = new URLSearchParams();

  // Captura múltiplos valores para os campos do Select2
  for (const [key, value] of formData.entries()) {
    if (value && value !== "" && value !== "null") {
      params.append(key, value);
    }
  }
  params.append("pagina", pagina);

  atualizarTagsFiltro();

  const lista = document.getElementById("lista-questoes");
  lista.innerHTML =
    '<p style="text-align: center; color: var(--gold);">Sincronizando com a Central...</p>';

  fetch(`api/get_questoes.php?${params.toString()}`)
    .then((res) => res.json())
    .then((data) => {
      lista.innerHTML = "";
      if (!data.questoes || data.questoes.length === 0) {
        lista.innerHTML =
          '<div style="text-align: center; padding: 50px;"><h3>Nenhuma missão encontrada.</h3></div>';
        document.getElementById("paginacao").innerHTML = "";
        return;
      }

      // Loop com INDEX para gerar a numeração sequencial (1, 2, 3...)
      data.questoes.forEach((q, index) => {
        const numeroSequencial = (pagina - 1) * 10 + (index + 1);
        lista.innerHTML += renderizarQuestao(q, numeroSequencial);
      });

      configurarPaginacao(data.total_paginas, data.pagina_atual);
      window.scrollTo({ top: 0, behavior: "smooth" });
    });
}

// --- 5. RENDERIZAÇÃO DA QUESTÃO (ATUALIZADO) ---
function renderizarQuestao(q, numero) {
  const letras = ["a", "b", "c", "d", "e"];
  let alternativasHTML = "";

  letras.forEach((l) => {
    if (q["alt_" + l]) {
      const letraM = l.toUpperCase();
      alternativasHTML += `
                <div class="alternativa-row" id="row-${q.id}-${letraM}">
                    <button onclick="preSelecionar(${q.id}, '${letraM}')" class="btn-alt alt-btn-${q.id}" id="btn-${q.id}-${letraM}">
                        <strong>${letraM})</strong> ${q["alt_" + l]}
                    </button>
                    <button onclick="cortarAlternativa('${q.id}', '${letraM}')" class="btn-tesoura" title="Eliminar alternativa">✂️</button>
                </div>`;
    }
  });

  return `
    <div class="card" id="card-${q.id}" style="margin-bottom: 30px; padding: 25px; background: var(--card-bg); border-radius: 10px; border: 1px solid var(--border);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 1px solid #ffffff0d; padding-bottom: 10px;">
            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                <span class="rank-badge" style="background:var(--gold); color:black;">QUESTÃO #${numero}</span>
                <span class="rank-badge" style="color: var(--gold); border: 1px solid var(--gold);">${q.banca || "BANCA"}</span>
                <span class="rank-badge" style="color: var(--police-blue);">${q.materia || "MATÉRIA"}</span>
                ${q.assunto ? `<span class="rank-badge" style="color: #9b59b6;">${q.assunto}</span>` : ""}
                <span class="rank-badge">${q.ano || ""}</span>
            </div>
            <button class="btn-reportar-js" onclick="abrirModalDenuncia(${q.id}, 'questao')">⚠️ REPORTAR</button>
        </div>
        
        <div style="font-size: 1.05rem; line-height: 1.7; margin-bottom: 25px; color: #e1e1e1;">
            ${q.texto_questao}
        </div>

        <div id="container-alternativas-${q.id}">${alternativasHTML}</div>
        
        <button id="confirmar-${q.id}" onclick="confirmarResposta(${q.id}, '${q.resposta_correta}')" class="btn-confirmar" style="display:none; width: 100%; margin-top: 20px;">
            CONFIRMAR RESPOSTA
        </button>
    </div>`;
}

// --- 6. FUNÇÕES DE SUPORTE (MANTIDAS) ---
function atualizarTagsFiltro() {
  const container = document.getElementById("filtros-ativos");
  if (!container) return;
  container.innerHTML = "";
  const form = document.getElementById("form-filtros");
  const formData = new FormData(form);
  const keys = [...new Set(formData.keys())];

  keys.forEach((key) => {
    const values = formData.getAll(key).filter((v) => v !== "" && v !== "null");
    values.forEach((value) => {
      if (key === "busca") return;
      const tag = document.createElement("div");
      tag.className = "tag-filtro";
      tag.innerHTML = `<span><strong>${key.replace("[]", "").toUpperCase()}:</strong> ${value}</span> <b>✕</b>`;
      tag.onclick = () => {
        const $select = $(`[name="${key}"]`);
        let currentValues = $select.val();
        if (Array.isArray(currentValues)) {
          $select
            .val(currentValues.filter((v) => v !== value))
            .trigger("change");
        } else {
          $select.val("").trigger("change");
        }
        carregarQuestoes(1);
      };
      container.appendChild(tag);
    });
  });
}

// Inicialização corrigida do Select2
$(document).ready(function () {
  $("select[multiple]").select2({
    placeholder: "Clique para selecionar...",
    allowClear: true,
    width: "100%",
    closeOnSelect: false,
  });

  // IMPORTANTE: Se você quiser que as tags vermelhas apareçam
  // IMEDIATAMENTE ao selecionar (sem clicar no botão azul),
  // adicione este gatilho:
  /*
    $('select[multiple]').on('change', function() {
        atualizarTagsFiltro();
    });
    */
});

function renderizarQuestao(q) {
  const letras = ["a", "b", "c", "d", "e"];
  let alternativasHTML = "";

  // 1. Renderização das Alternativas
  letras.forEach((l) => {
    if (q["alt_" + l]) {
      const letraM = l.toUpperCase();
      alternativasHTML += `
                <div class="alternativa-row" id="row-${q.id}-${letraM}">
                    <button onclick="preSelecionar(${q.id}, '${letraM}')" 
                            class="btn-alt alt-btn-${q.id}" 
                            id="btn-${q.id}-${letraM}">
                        <strong>${letraM})</strong> ${q["alt_" + l]}
                    </button>
                    <button onclick="cortarAlternativa('${q.id}', '${letraM}')" class="btn-tesoura" title="Eliminar alternativa">✂️</button>
                </div>`;
    }
  });

  // --- LÓGICA DE FORMATAÇÃO TÁTICA ---
  const formatarTextoCientifico = (texto) => {
    if (!texto) return "";
    let t = texto;
    t = t.replace(
      /(?:\s|^)(I|II|III|IV|V|VI|VII|VIII|IX|X)[\.\s-]/g,
      '<br><strong style="color: var(--gold); margin-top: 10px; display: inline-block;">$1 -</strong> ',
    );
    t = t.replace(/\(\)/g, "<br>( &nbsp;&nbsp;&nbsp;&nbsp; ) ");
    t = t.replace(/\n/g, "<br>");
    return t.startsWith("<br>") ? t.substring(4) : t;
  };

  const textoEnunciadoProcessado = formatarTextoCientifico(q.texto_questao);
  const textoApoioProcessado = formatarTextoCientifico(q.texto_apoio);

  // 3. Renderização do Texto de Apoio
  let textoApoioHTML = q.texto_apoio
    ? `
    <div style="margin-bottom: 15px;">
        <button onclick="document.getElementById('apoio-${q.id}').toggleAttribute('hidden')" 
                style="background: #30363d; color: var(--gold); border: 1px solid var(--gold); padding: 5px 12px; border-radius: 5px; cursor: pointer; font-size: 0.8rem; font-weight: bold;">
            📖 EXIBIR TEXTO ASSOCIADO
        </button>
        <div id="apoio-${q.id}" hidden 
             style="background: rgba(0,0,0,0.4); padding: 20px; border-left: 3px solid var(--gold); 
                    margin-top: 10px; font-size: 0.95rem; color: #ddd; line-height: 1.8; border-radius: 0 8px 8px 0; text-align: justify;">
            ${textoApoioProcessado}
        </div>
    </div>`
    : "";

  // 4. Retorno do HTML Principal
  return `
    <div class="card" id="card-${q.id}" data-materia="${q.materia}" style="margin-bottom: 30px; padding: 25px; background: var(--card-bg); border-radius: 10px; border: 1px solid var(--border); position: relative;">
        
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 10px; border-bottom: 1px solid #ffffff0d;">
            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                <span class="rank-badge">ID #${q.id}</span>
                <span class="rank-badge" style="color: var(--gold);">${q.banca || "Banca"}</span>
                <span class="rank-badge" style="color: var(--police-blue);">${q.materia || "Matéria"}</span>
                ${q.assunto ? `<span class="rank-badge" style="color: #9b59b6;">${q.assunto}</span>` : ""}
                <span class="rank-badge">${q.ano || ""}</span>
            </div>

            <button class="btn-reportar-js" onclick="abrirModalDenuncia(${q.id},    'questao')">
              <span style="font-size: 1.1rem;">⚠️</span> REPORTAR ERRO
            </button>
        </div>

        ${textoApoioHTML}
        ${q.imagem_questao ? `<div style="text-align: center; margin-bottom: 20px;"><img src="${q.imagem_questao}" style="max-width: 100%; border-radius: 8px; border: 1px solid var(--border);"></div>` : ""}
        
        <div style="font-size: 1.05rem; line-height: 1.7; margin-bottom: 25px; color: #e1e1e1;">
            ${textoEnunciadoProcessado}
        </div>

        <div id="container-alternativas-${q.id}" style="margin-bottom: 20px;">
            ${alternativasHTML}
        </div>

        <button id="confirmar-${q.id}" onclick="confirmarResposta(${q.id}, '${q.resposta_correta}')" class="btn-confirmar" style="display:none;">
            CONFIRMAR RESPOSTA
        </button>
        
        <div class="respostas-container" style="margin-top: 20px; border-top: 1px solid var(--border); padding-top: 20px;">
             <button onclick="alternarComentarios(${q.id})" class="btn-toggle-comentarios" id="btn-coments-${q.id}">
                💬 VER ANÁLISES TÉCNICAS
             </button>

             <div id="wrapper-comentarios-${q.id}" style="display: none;">
                <div id="lista-comentarios-${q.id}"><small>Carregando análises...</small></div>
                
                <div class="comentario-toolbar" style="margin-top:15px; background: #21262d; padding: 5px; border: 1px solid var(--border); border-bottom: none; display: flex; gap: 8px; border-radius: 5px 5px 0 0;">
                    <button type="button" onclick="aplicarFormatacao(${q.id}, 'b')" style="background:none; border:none; color:white; cursor:pointer; font-weight:bold;">B</button>
                    <div onclick="aplicarFormatacao(${q.id}, 'color', '#ff5555')" style="width:15px; height:15px; background:#ff5555; border-radius:50%; cursor:pointer;"></div>
                    <div onclick="aplicarFormatacao(${q.id}, 'color', '#50fa7b')" style="width:15px; height:15px; background:#50fa7b; border-radius:50%; cursor:pointer;"></div>
                    <div onclick="aplicarFormatacao(${q.id}, 'color', '#8be9fd')" style="width:15px; height:15px; background:#8be9fd; border-radius:50%; cursor:pointer;"></div>
                </div>

                <div style="display:flex; flex-direction:column; gap:5px;">
                    <div id="respondendo-label-${q.id}" style="font-size: 0.75rem; color: var(--gold); display:none; background: rgba(0,0,0,0.2); padding: 5px; border-radius: 3px;"></div>
                    
                    <div style="display:flex; gap:10px;">
                        <input type="hidden" id="pai-id-${q.id}" value=""> 
                        <textarea id="txt-comento-${q.id}" placeholder="Escreva sua análise técnica..." style="flex:1; height:60px; background:var(--bg-dark); color:white; border:1px solid var(--border); border-radius: 0 0 5px 5px; padding:10px; resize: none;"></textarea>
                        <button onclick="postarComentario(${q.id})" class="btn" style="background: var(--police-blue); border: none; color: white; border-radius: 5px; cursor: pointer; padding: 0 15px;">ENVIAR</button>
                    </div>
                </div>
             </div>
        </div>
    </div>`;
}

// 1. Funções de Controle do Modal
function abrirModalDenuncia(id, categoria = "questao") {
  const modal = document.getElementById("modal-denuncia");
  if (!modal) return; // Segurança contra o erro de 'null'

  document.getElementById("denuncia-item-id").value = id;
  document.getElementById("denuncia-categoria").value = categoria;

  const titulo = document.getElementById("titulo-modal");
  const select = document.getElementById("denuncia-tipo");

  // Limpa e popula o select conforme o alvo (Questão ou Comentário)
  select.innerHTML = "";
  if (categoria === "questao") {
    titulo.innerText = "🚩 Reportar Erro na Questão #" + id;
    const opcoes = [
      { v: "gabarito_errado", t: "Gabarito Incorreto" },
      { v: "texto_errado", t: "Erro no Texto/Banca/Ano" },
      { v: "imagem_ruim", t: "Problema na Imagem" },
      { v: "outro", t: "Outro Motivo" },
    ];
    opcoes.forEach((o) => select.add(new Option(o.t, o.v)));
  } else {
    titulo.innerText = "🛡️ Denunciar Comentário #" + id;
    const opcoes = [
      { v: "ofensivo", t: "Linguagem Ofensiva" },
      { v: "spam", t: "Spam / Propaganda" },
      { v: "erro_tecnico", t: "Informação Técnica Errada" },
    ];
    opcoes.forEach((o) => select.add(new Option(o.t, o.v)));
  }

  modal.style.display = "flex";
}

function fecharModalDenuncia() {
  const modal = document.getElementById("modal-denuncia");
  if (modal) modal.style.display = "none";
}

// 2. Inicialização do Envio (Resolve o erro de 'null' no onsubmit)
document.addEventListener("DOMContentLoaded", () => {
  const form = document.getElementById("form-denuncia-operacional");

  if (form) {
    form.onsubmit = function (e) {
      e.preventDefault();

      const formData = new FormData(this);

      fetch("api/denunciar_geral.php", {
        method: "POST",
        body: formData,
      })
        .then((res) => res.json())
        .then((data) => {
          if (data.success) {
            alert("✅ Relatório enviado ao Comando Central!");
            fecharModalDenuncia();
            this.reset();
          } else {
            alert("❌ Falha: " + data.error);
          }
        })
        .catch(() => alert("❌ Erro crítico de conexão."));
    };
  }
});

function alternarComentarios(qId) {
  const wrapper = document.getElementById(`wrapper-comentarios-${qId}`);
  const btn = document.getElementById(`btn-coments-${qId}`);

  if (wrapper.style.display === "none") {
    wrapper.style.display = "block";
    btn.innerHTML = "❌ FECHAR ANÁLISES";
    carregarComentarios(qId);
  } else {
    wrapper.style.display = "none";
    btn.innerHTML = "💬 VER ANÁLISES TÉCNICAS";
  }
}

function preSelecionar(qId, letra) {
  if (
    document.getElementById(`row-${qId}-${letra}`).classList.contains("cortada")
  )
    return;
  document
    .querySelectorAll(`.alt-btn-${qId}`)
    .forEach((b) => b.classList.remove("selecionada"));
  document.getElementById(`btn-${qId}-${letra}`).classList.add("selecionada");
  selecaoTemporaria[qId] = letra;
  document.getElementById(`confirmar-${qId}`).style.display = "block";
}

function confirmarResposta(qId, gabarito) {
  const letra = selecaoTemporaria[qId];
  if (!letra) return;

  // CAPTURA A MATÉRIA DO CARD
  const materia = document
    .getElementById(`card-${qId}`)
    .getAttribute("data-materia");

  const acertou = letra.toUpperCase() === gabarito.toUpperCase();
  const botoes = document.querySelectorAll(`.alt-btn-${qId}`);

  botoes.forEach((b) => {
    b.disabled = true;
    if (b.id === `btn-${qId}-${gabarito.toUpperCase()}`)
      b.classList.add("correta");
    if (!acertou && b.id === `btn-${qId}-${letra.toUpperCase()}`)
      b.classList.add("errada");
  });

  // CHAMA APENAS UMA VEZ PASSANDO A MATÉRIA
  registrarResposta(qId, acertou, materia);

  document.getElementById(`confirmar-${qId}`).style.display = "none";
}

// Função para criar notificações na tela
function mostrarNotificacao(mensagem, tipo) {
  const toast = document.createElement("div");
  toast.style.cssText = `
        position: fixed;
        bottom: 20px;
        right: 20px;
        background: ${tipo === "success" ? "var(--success)" : "var(--police-blue)"};
        color: white;
        padding: 15px 25px;
        border-radius: 8px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.5);
        z-index: 9999;
        font-weight: bold;
        animation: slideIn 0.5s forwards;
    `;
  toast.innerHTML = mensagem;
  document.body.appendChild(toast);

  setTimeout(() => {
    toast.style.animation = "fadeOut 0.5s forwards";
    setTimeout(() => toast.remove(), 500);
  }, 3000);
}

function cortarAlternativa(qId, letra) {
  const row = document.getElementById(`row-${qId}-${letra}`);
  row.classList.toggle("cortada");
  if (selecaoTemporaria[qId] === letra) {
    selecaoTemporaria[qId] = null;
    document.getElementById(`confirmar-${qId}`).style.display = "none";
    document
      .getElementById(`btn-${qId}-${letra}`)
      .classList.remove("selecionada");
  }
}

function carregarComentarios(questaoId, pagina = 1) {
  fetch(`api/get_comentarios.php?questao_id=${questaoId}&p=${pagina}`)
    .then((res) => res.json())
    .then((comentarios) => {
      const container = document.getElementById(
        `lista-comentarios-${questaoId}`,
      );
      if (!container) return;

      // SEPARAÇÃO TÁTICA: Filtra o que é IA e o que é Usuário
      const analisesIA = comentarios.filter((c) => c.tipo_autor === "IA");
      const analisesUser = comentarios.filter((c) => c.tipo_autor === "USER");

      // Renderiza a estrutura de abas se for a primeira página
      if (pagina === 1) {
        container.innerHTML = `
                <div class="tabs-missao" style="display:flex; gap:10px; border-bottom:1px solid #30363d; margin-bottom:15px;">
                    <button onclick="alternarAba(${questaoId}, 'ia')" id="btn-ia-${questaoId}" class="tab-btn active">🤖 ANÁLISE CENTRAL</button>
                    <button onclick="alternarAba(${questaoId}, 'user')" id="btn-user-${questaoId}" class="tab-btn">👥 CONCURSEIROS (${analisesUser.length})</button>
                </div>
                <div id="conteudo-ia-${questaoId}">${renderizarLista(analisesIA, questaoId)}</div>
                <div id="conteudo-user-${questaoId}" style="display:none;">${renderizarLista(analisesUser, questaoId)}</div>
            `;
      }
    });
}

// FUNÇÃO AUXILIAR PARA GERAR O HTML (Para não repetir código)
function renderizarListaComentarios(lista, questaoId) {
  if (!lista || lista.length === 0)
    return '<small style="color:gray; padding:20px; display:block; text-align:center;">Nenhum registro nesta categoria.</small>';

  return lista
    .map((com) => {
      // 1. Identificação de Papéis
      const isDono =
        com.tipo_autor === "USER" &&
        String(com.id_discord).trim() ===
          String(window.idUsuarioLogado || "").trim();
      const isIA = com.tipo_autor === "IA";
      const isResposta =
        com.pai_id !== null && com.pai_id !== "0" && com.pai_id !== 0;

      // 2. Estilização Dinâmica
      const bordaCor = isIA ? "var(--gold)" : "var(--police-blue)";
      const nomeCor = isIA ? "var(--gold)" : "white";

      // 3. Lógica do Avatar
      let avatarHTML = isIA
        ? `<div style="width: 40px; height: 40px; background: #1b2735; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 20px; border: 2px solid var(--gold); box-shadow: 0 0 8px rgba(255, 204, 0, 0.2);">🤖</div>`
        : `<img src="${com.avatar}" style="width: 40px; height: 40px; border-radius: 50%; border: 2px solid var(--police-blue); object-fit: cover;" onerror="this.src='https://cdn-icons-png.flaticon.com/512/149/149071.png'">`;

      return `
            <div class="comentario-item" style="margin-bottom: 15px; margin-left: ${isResposta ? "45px" : "0"}; background: rgba(255,255,255,0.03); padding: 15px; border-radius: 8px; border-left: 3px solid ${isResposta ? "#484f58" : bordaCor}; transition: transform 0.2s;">
                <div style="display: flex; gap: 12px;">
                    ${avatarHTML}

                    <div style="flex: 1;">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                            <div>
                                <div style="display: flex; align-items: center; gap: 5px;">
                                    <strong style="color: ${nomeCor}; font-size: 0.9rem;">
                                        ${isIA ? "INTELIGÊNCIA CENTRAL" : com.nome}
                                    </strong>
                                    ${isIA ? '<span style="background: var(--gold); color: #000; font-size: 0.6rem; padding: 1px 4px; border-radius: 3px; font-weight: bold; letter-spacing: 1px;">OFICIAL</span>' : ""}
                                </div>
                                
                                <div style="font-size: 0.7rem; color: #8b949e; display: flex; gap: 8px; margin-top: 2px;">
                                    <span><i class="fas fa-medal"></i> ${isIA ? "SISTEMA" : com.patente || "Recruta"}</span>
                                    <span>•</span>
                                    <span><i class="fas fa-star"></i> LVL ${isIA ? "∞" : com.nivel || 1}</span>
                                </div>
                            </div>
                            <small style="color: #484f58; font-size: 0.7rem;">
                                ${new Date(com.data_postagem).toLocaleDateString("pt-BR")}
                            </small>
                        </div>

                        <div class="comentario-texto" style="color: #e6edf3; font-size: 0.95rem; margin-top: 10px; line-height: 1.6;">
                            ${typeof formatarBBCode === "function" ? formatarBBCode(com.texto) : com.texto}
                        </div>

                        <div class="votos-container" style="display: flex; gap: 15px; margin-top: 12px; align-items: center; border-top: 1px solid rgba(255,255,255,0.05); padding-top: 10px;">
                            <button class="btn-voto" onclick="votar(${com.id}, 'gostei', '${com.tipo_autor}')" style="background:none; border:none; color:#8b949e; cursor:pointer; font-size: 0.85rem;">
                                👍 <span id="count-gostei-${com.tipo_autor}-${com.id}">${com.curtidas || 0}</span>
                            </button>
                            <button class="btn-voto" onclick="votar(${com.id}, 'nao_gostei', '${com.tipo_autor}')" style="background:none; border:none; color:#8b949e; cursor:pointer; font-size: 0.85rem;">
                                👎 <span id="count-nao_gostei-${com.tipo_autor}-${com.id}">${com.descurtidas || 0}</span>
                            </button>
                            
                            <div style="margin-left: auto; display: flex; gap: 8px;">
                                ${
                                  isDono
                                    ? `
                                    <div style="margin-left: auto; display: flex; gap: 8px;">
                                        <button onclick="editarComentario(${com.id}, \`${com.texto.replace(/`/g, "\\`").replace(/\$/g, "\\$")}\`, ${questaoId})" 
                                                style="background:none; border:none; cursor:pointer; font-size:1rem;">✏️</button>
                                        
                                        <button onclick="deletarMeuComentario(${com.id}, ${questaoId})" 
                                                style="background:none; border:none; cursor:pointer; font-size:1rem;">🗑️</button>
                                    </div>
                                `
                                    : ""
                                }
                                ${!isIA ? `<button onclick="abrirModalResposta(${com.id}, ${questaoId})" style="background:none; border:none; color:#58a6ff; font-size:0.75rem; cursor:pointer;">Responder</button>` : ""}
                            </div>
                        </div>
                    </div>
                </div>
            </div>`;
    })
    .join("");
}
// FUNÇÃO PARA ALTERNAR AS ABAS
function alternarAba(questaoId, tipo) {
  const conteudoIA = document.getElementById(`conteudo-ia-${questaoId}`);
  const conteudoUser = document.getElementById(`conteudo-user-${questaoId}`);
  const btnIA = document.getElementById(`btn-ia-${questaoId}`);
  const btnUser = document.getElementById(`btn-user-${questaoId}`);

  // Verificação de segurança: só executa se os elementos existirem
  if (!conteudoIA || !conteudoUser || !btnIA || !btnUser) return;

  if (tipo === "ia") {
    conteudoIA.style.display = "block";
    conteudoUser.style.display = "none";
    btnIA.classList.add("active");
    btnUser.classList.remove("active");
  } else {
    conteudoIA.style.display = "none";
    conteudoUser.style.display = "block";
    btnIA.classList.remove("active");
    btnUser.classList.add("active");
  }
}

// Converte os códigos de cor e negrito em HTML real
function formatarBBCode(texto) {
  if (!texto) return "";
  return texto
    .replace(/\*\*(.*?)\*\*/g, "<strong>$1</strong>") // Converte ** em <strong>
    .replace(/\[b\](.*?)\[\/b\]/g, "<strong>$1</strong>")
    .replace(
      /\[color=(.*?)\](.*?)\[\/color\]/g,
      '<span style="color:$1">$2</span>',
    )
    .replace(/\n/g, "<br>"); // Garante que as quebras de linha funcionem
}

// Prepara o campo de texto para uma resposta
function prepararResposta(qId, paiId, nome) {
  const inputPai = document.getElementById(`pai-id-${qId}`);
  const label = document.getElementById(`respondendo-label-${qId}`);
  const textarea = document.getElementById(`txt-comento-${qId}`);

  if (inputPai && label) {
    inputPai.value = paiId;
    label.innerHTML = `Replying to <strong>@${nome}</strong> <span onclick="cancelarResposta(${qId})" style="cursor:pointer; color:red; margin-left:5px;">[X]</span>`;
    label.style.display = "block";
    textarea.focus();
    textarea.placeholder = `Escreva sua resposta para ${nome}...`;
  }
}

function cancelarResposta(qId) {
  document.getElementById(`pai-id-${qId}`).value = "";
  document.getElementById(`respondendo-label-${qId}`).style.display = "none";
  document.getElementById(`txt-comento-${qId}`).placeholder =
    "Escreva sua análise técnica...";
}

// 1. Função de Votação (Toggle Inteligente)
function votar(comentarioId, tipo, tipoAutor) {
  const params = new URLSearchParams();
  params.append("comentario_id", comentarioId);
  params.append("tipo", tipo);
  params.append("tipo_autor", tipoAutor);

  fetch("api/votar_comentario.php", {
    method: "POST",
    body: params,
  })
    .then((res) => res.json())
    .then((data) => {
      if (data.success) {
        // Atualiza os contadores na tela usando os IDs dinâmicos que criamos
        document.getElementById(
          `count-gostei-${tipoAutor}-${comentarioId}`,
        ).innerText = data.novas_curtidas;
        document.getElementById(
          `count-nao_gostei-${tipoAutor}-${comentarioId}`,
        ).innerText = data.novas_descurtidas;
      } else {
        alert(data.message || "Erro ao processar voto.");
      }
    })
    .catch((err) => console.error("Erro na votação:", err));
}

// 2. Função de Deleção
// Função para inserir o BBCode no campo de texto
function aplicarCorNoTexto() {
  const inputCor = document.getElementById("cor_seletor");
  const textarea = document.getElementById("comentario_texto");
  const cor = inputCor.value;
  const start = textarea.selectionStart;
  const end = textarea.selectionEnd;
  const selecionado = textarea.value.substring(start, end);

  if (selecionado.length > 0) {
    textarea.value =
      textarea.value.substring(0, start) +
      `[color=${cor}]${selecionado}[/color]` +
      textarea.value.substring(end);
  } else {
    alert("Selecione o texto que deseja colorir!");
  }
}

// Função para enviar o pedido de exclusão para a API
function deletarMeuComentario(idComentario, questaoId) {
  if (!confirm("🚨 Deseja realmente apagar sua análise?")) return;

  fetch("api/deletar_comentario.php", {
    method: "POST",
    headers: { "Content-Type": "application/x-www-form-urlencoded" },
    body: `id=${idComentario}`,
  })
    .then((res) => res.text()) // Lemos como texto primeiro para evitar aquele erro de "Unexpected character"
    .then((text) => {
      try {
        const data = JSON.parse(text);
        if (data.success) {
          // Aqui está o segredo: recarregar apenas os comentários daquela questão
          carregarComentarios(questaoId);
        } else {
          alert("Erro: " + (data.error || "Ação não permitida."));
        }
      } catch (e) {
        console.error("Resposta inválida do servidor:", text);
      }
    })
    .catch((err) => console.error("Erro na conexão:", err));
}

function editarComentario(id, textoAntigo, questaoId) {
  const novoTexto = prompt("📝 Edite sua análise:", textoAntigo);

  if (
    novoTexto !== null &&
    novoTexto.trim() !== "" &&
    novoTexto !== textoAntigo
  ) {
    const params = new URLSearchParams();
    params.append("id", id);
    params.append("texto", novoTexto);

    fetch("api/editar_comentario.php", {
      method: "POST",
      body: params,
    })
      .then((res) => res.json())
      .then((data) => {
        if (data.success) {
          // SUCESSO: Atualiza a lista sem dar F5 na página
          carregarComentarios(questaoId);
        } else {
          alert("Erro ao editar: " + data.message);
        }
      });
  }
}

function postarComentario(questaoId) {
  const campoTexto = document.getElementById(`txt-comento-${questaoId}`);
  if (!campoTexto) return;

  const textoValue = campoTexto.value.trim();
  if (textoValue === "") {
    alert("⚠️ Digite algo antes de enviar sua análise.");
    return;
  }

  const params = new URLSearchParams();
  params.append("questao_id", questaoId);
  params.append("texto", textoValue);

  const paiIdInput = document.getElementById(`pai-id-${questaoId}`);
  if (paiIdInput && paiIdInput.value !== "0") {
    params.append("pai_id", paiIdInput.value);
  }

  fetch("api/postar_comentario.php", {
    method: "POST",
    body: params,
  })
    .then((res) => res.text()) // Lemos como texto para evitar o erro SyntaxError
    .then((text) => {
      try {
        return JSON.parse(text);
      } catch (e) {
        console.error("Servidor respondeu algo inválido:", text);
        throw new Error("Resposta do servidor não é um JSON válido.");
      }
    })
    .then((data) => {
      if (data.success) {
        campoTexto.value = "";
        if (paiIdInput) paiIdInput.value = "0";

        const labelRep = document.getElementById(`label-resposta-${questaoId}`);
        if (labelRep) labelRep.style.display = "none";

        // Recarrega a lista para mostrar o novo comentário (já com botões de deletar/editar se for o dono)
        carregarComentarios(questaoId);

        setTimeout(() => {
          alternarAba(questaoId, "user");
        }, 300);
      } else {
        alert("Erro: " + (data.message || data.error));
      }
    })
    .catch((err) => {
      console.error("Erro na requisição:", err);
      alert("Houve um problema ao salvar seu comentário. Verifique o console.");
    });
}

function configurarPaginacao(total, atual) {
  const container = document.getElementById("paginacao");
  if (total <= 1) {
    container.innerHTML = "";
    return;
  }
  container.innerHTML = `
                <button class="paginacao-btn" onclick="carregarQuestoes(${atual - 1})" ${atual <= 1 ? "disabled" : ""}>Anterior</button>
                <span style="color: gray; align-self: center;">Página ${atual} de ${total}</span>
                <button class="paginacao-btn" onclick="carregarQuestoes(${atual + 1})" ${atual >= total ? "disabled" : ""}>Próxima</button>
            `;
}

function aplicarFormatacao(questaoId, acao, valor = null) {
  const textarea = document.getElementById(`txt-comento-${questaoId}`);
  const start = textarea.selectionStart;
  const end = textarea.selectionEnd;
  const textoSelecionado = textarea.value.substring(start, end);
  let novoTexto = "";

  if (acao === "b") {
    novoTexto = `[b]${textoSelecionado}[/b]`;
  } else if (acao === "color") {
    novoTexto = `[color=${valor}]${textoSelecionado}[/color]`;
  }

  textarea.setRangeText(novoTexto, start, end, "select");
  textarea.focus();
}
// Função para converter os códigos [b] e [color] em HTML ao exibir
function formatarBBCode(texto) {
  if (!texto) return "";

  // 1. Escapa HTML para evitar quebras de layout
  let t = texto
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;");

  return (
    t
      // Negrito: [b]texto[/b]
      .replace(/\[b\](.*?)\[\/b\]/gi, "<strong>$1</strong>")
      // Cores: [color=#hex]texto[/color] ou [color=red]texto[/color]
      .replace(
        /\[color=(.*?)\](.*?)\[\/color\]/gi,
        function (match, cor, conteudo) {
          const corLimpa = cor.replace(/['"]/g, "").trim(); // Remove aspas extras
          return `<span style="color:${corLimpa}">${conteudo}</span>`;
        },
      )
      // Quebra de linha
      .replace(/\n/g, "<br>")
  );
}
document.addEventListener("input", function (e) {
  if (
    e.target.tagName.toLowerCase() === "textarea" &&
    e.target.id.startsWith("txt-comento-")
  ) {
    e.target.style.height = "auto"; // Reseta para calcular
    let novaAltura = e.target.scrollHeight;
    if (novaAltura > 400) {
      e.target.style.height = "400px";
      e.target.style.overflowY = "auto";
    } else {
      e.target.style.height = novaAltura + "px";
      e.target.style.overflowY = "hidden";
    }
  }
});

// Função para gerar o HTML de cada comentário (o seu .map antigo vai aqui dentro)
function renderizarLista(lista, questaoId) {
  if (!lista || lista.length === 0)
    return '<small style="color:gray; padding:20px; display:block; text-align:center;">Nenhum registro encontrado.</small>';

  return lista
    .map((com) => {
      const isIA = com.tipo_autor === "IA";
      const isDono =
        com.tipo_autor === "USER" &&
        String(com.id_discord).trim() ===
          String(window.idUsuarioLogado || "").trim();
      const isResposta =
        com.pai_id !== null && com.pai_id !== "0" && com.pai_id !== 0;

      const bordaCor = isIA ? "var(--gold)" : "var(--police-blue)";
      const nomeCor = isIA ? "var(--gold)" : "#ffffff";

      return `
            <div class="comentario-item" style="margin-bottom: 20px; margin-left: ${isResposta ? "45px" : "0"}; background: rgba(255,255,255,0.03); padding: 15px; border-radius: 8px; border-left: 3px solid ${bordaCor};">
                <div style="display: flex; gap: 12px; align-items: flex-start;">
                    <div style="flex-shrink: 0;">
                        ${
                          isIA
                            ? `<div style="width: 42px; height: 42px; background: #1b2735; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 20px; border: 2px solid var(--gold);">🤖</div>`
                            : `<img src="${com.avatar}" style="width: 42px; height: 42px; border-radius: 50%; border: 2px solid var(--police-blue); object-fit: cover;" onerror="this.src='assets/img/default-avatar.png'">`
                        }
                    </div>

                    <div style="flex: 1; min-width: 0;">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                            <div>
                                <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                                    <strong style="color: ${nomeCor}; font-size: 0.95rem;">${isIA ? "INTELIGÊNCIA CENTRAL" : com.nome}</strong>
                                    ${isIA ? '<span style="background:var(--gold); color:black; font-size:0.6rem; padding:1px 4px; border-radius:3px; font-weight:bold;">OFICIAL</span>' : ""}
                                </div>
                                <div style="font-size: 0.75rem; color: #8b949e; margin-top: 2px;">
                                    <span>${isIA ? "SISTEMA" : com.patente || "Recruta"}</span> • 
                                    <span>LVL ${isIA ? "∞" : com.nivel || 1}</span>
                                </div>
                            </div>
                            <small style="color: #484f58; font-size: 0.7rem;">${new Date(com.data_postagem).toLocaleDateString("pt-BR")}</small>
                        </div>

                        <div class="comentario-texto" style="color: #e6edf3; font-size: 0.95rem; margin-top: 12px; line-height: 1.6; text-align: left;">
                            ${typeof formatarBBCode === "function" ? formatarBBCode(com.texto) : com.texto}
                        </div>

                        <div style="margin-top: 15px; display: flex; justify-content: space-between; align-items: center; border-top: 1px solid rgba(255,255,255,0.05); padding-top: 10px;">
                            <div style="display: flex; gap: 15px;">
                                <button class="btn-voto" onclick="votar(${com.id}, 'gostei', '${com.tipo_autor}')" style="background:none; border:none; color:#8b949e; cursor:pointer; font-size: 0.85rem;">
                                    👍 <span>${com.curtidas || 0}</span>
                                </button>
                                <button class="btn-voto" onclick="votar(${com.id}, 'nao_gostei', '${com.tipo_autor}')" style="background:none; border:none; color:#8b949e; cursor:pointer; font-size: 0.85rem;">
                                    👎 <span>${com.descurtidas || 0}</span>
                                </button>
                                <a href="javascript:void(0)" 
                                    onclick="abrirModalDenuncia(${com.id}, 'comentario')" 
                                    style="color: #f85149; text-decoration: none; font-size: 0.8rem; font-weight: bold; margin-left: 10px;">
                                    <span style="font-size: 0.9rem;">🚩</span> Denunciar
                                </a>
                            </div>

                            <div style="display: flex; gap: 10px;">
                                ${
                                  isDono
                                    ? `
                                    <button onclick="editarComentario(${com.id}, \`${com.texto.replace(/`/g, "\\`")}\`, ${questaoId})" style="background:none; border:none; cursor:pointer; font-size: 0.9rem;">✏️</button>
                                    <button onclick="deletarMeuComentario(${com.id}, ${questaoId})" style="background:none; border:none; cursor:pointer; font-size: 0.9rem;">🗑️</button>
                                `
                                    : ""
                                }
                                ${!isIA ? `<button onclick="abrirModalResposta(${com.id}, ${questaoId})" style="background:none; border:none; color:#58a6ff; font-size:0.8rem; cursor:pointer;">Responder</button>` : ""}
                            </div>
                        </div>
                    </div>
                </div>
            </div>`;
    })
    .join("");
}

$(document).ready(function () {
  // Inicializa o Select2 nos campos
  const selectMateria = $("#select-materia");
  const selectAssunto = $("#select-assunto");

  selectMateria.on("change", function () {
    const materiasSelecionadas = $(this).val(); // Pega array de matérias

    // Faz a requisição para buscar assuntos dessas matérias
    fetch(
      `api/get_assuntos.php?${new URLSearchParams({ "materias[]": materiasSelecionadas })}`,
    )
      .then((res) => res.json())
      .then((assuntos) => {
        // Limpa o select de assuntos atual
        selectAssunto.empty();

        // Adiciona os novos assuntos retornados
        assuntos.forEach((assunto) => {
          const option = new Option(assunto, assunto, false, false);
          selectAssunto.append(option);
        });

        // Atualiza o Select2 para mostrar os novos dados
        selectAssunto.trigger("change");
      })
      .catch((err) => console.error("Erro ao carregar assuntos:", err));
  });
});

function registrarResposta(qId, acertou, materia) {
  // 1. Enviamos a resposta para o servidor
  fetch("api/registrar_resposta.php", {
    method: "POST",
    headers: { "Content-Type": "application/x-www-form-urlencoded" },
    body: `questao_id=${qId}&resultado=${acertou ? "acerto" : "erro"}&materia=${encodeURIComponent(materia)}`,
  })
    .then((res) => {
      // Verificação de segurança: o servidor retornou um JSON válido?
      if (!res.ok) throw new Error("Erro na rede ou resposta do servidor.");
      return res.json();
    })
    .then((data) => {
      console.log("Resposta do servidor:", data);

      // 2. Se o servidor retornar sucesso (mesmo no erro da questão, o registro pode ser sucesso)
      if (data.success) {
        // Exibe o Toast de XP se ganhou algo (só ganha na primeira vez do dia)
        if (data.xp_ganho > 0) {
          mostrarToast(`+${data.xp_ganho} XP Adquirido!`);
        }

        // Lógica de Promoção de Nível
        // Se o servidor enviou um 'promovido' ou se o novo_nivel é maior que o atual
        if (
          data.promovido ||
          (typeof nivelAtualLocal !== "undefined" &&
            data.novo_nivel > nivelAtualLocal)
        ) {
          mostrarToast(`🎖️ PROMOÇÃO: Você agora é Nível ${data.novo_nivel}!`);
          nivelAtualLocal = data.novo_nivel;

          // ATUALIZA O NAVBAR: Chama a função que recarrega as notificações no sino
          if (typeof carregarNotificacoes === "function") {
            carregarNotificacoes(1);
          }
        }

        // Se for a primeira vez que ele resolve hoje, atualizamos o sino mesmo sem subir de nível
        // pois pode ter chegado uma notificação de "XP ganho" ou registro.
        if (
          !data.ja_resolvida_hoje &&
          typeof carregarNotificacoes === "function"
        ) {
          carregarNotificacoes(1);
        }
      }

      // 3. Lógica da IA (Invocada se o usuário errar a questão)
      if (!acertou) {
        console.log("Erro detectado. Invocando IA para questão: " + qId);
        if (typeof carregarExplicacaoIA === "function") {
          carregarExplicacaoIA(qId);
        }
      }
    })
    .catch((error) => {
      console.error("Erro ao registrar resposta:", error);
      mostrarToast("❌ Erro ao salvar progresso.");
    });
}

function carregarExplicacaoIA(qId) {
  const btn = document.getElementById(`btn-coments-${qId}`);
  const container = document.getElementById(`lista-comentarios-${qId}`);
  const wrapper = document.getElementById(`wrapper-comentarios-${qId}`);

  // Abre a área de comentários e avisa que está analisando
  if (wrapper) wrapper.style.display = "block";
  if (btn) btn.innerHTML = "⌛ IA ANALISANDO...";
  if (container)
    container.innerHTML =
      "<p style='color:var(--gold); text-align:center; padding:20px;'>🤖 RECOMPILANDO DADOS DA MISSÃO...</p>";

  const params = new URLSearchParams();
  params.append("questao_id", qId);

  fetch("api/explicar_erro.php", {
    method: "POST",
    headers: { "Content-Type": "application/x-www-form-urlencoded" },
    body: params.toString(),
  })
    .then((res) => res.json())
    .then((data) => {
      console.log("Resposta da IA:", data);
      if (data.success || data.message === "IA já comentou") {
        // Recarrega os comentários (que agora vêm com o UNION da IA)
        carregarComentarios(qId);

        // Força a aba IA a ficar ativa após 1 segundo
        setTimeout(() => {
          alternarAba(qId, "ia");
          if (btn) btn.innerHTML = "❌ FECHAR ANÁLISES";
        }, 1000);
      } else {
        if (container)
          container.innerHTML = `<p style='color:red;'>Erro: ${data.error}</p>`;
      }
    })
    .catch((err) => {
      console.error("Erro no Fetch da IA:", err);
    });
}

function mostrarToast(mensagem) {
  const toast = document.createElement("div");
  toast.className = "toast-notificacao";
  toast.innerHTML = `<div>${mensagem}</div>`;
  document.body.appendChild(toast);

  // Remove automaticamente após 5 segundos
  setTimeout(() => {
    toast.style.opacity = "0";
    toast.style.transition = "0.5s";
    setTimeout(() => toast.remove(), 500);
  }, 5000);
}
