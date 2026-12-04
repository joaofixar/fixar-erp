/* Gerado de frontend/src/shell.ts por construir.mjs. Não editar aqui:
   mudar a fonte e rodar npm run build em frontend. */
"use strict";
(() => {
  // src/shell/preferencias.ts
  function lerPreferencia(chave) {
    try {
      return window.localStorage.getItem(chave) || "";
    } catch {
      return "";
    }
  }
  function gravarPreferencia(chave, valor) {
    try {
      window.localStorage.setItem(chave, valor);
    } catch {
    }
  }
  function lerGruposAbertos() {
    try {
      const lista = JSON.parse(lerPreferencia("fx-grupos") || "[]");
      return Array.isArray(lista) ? lista : [];
    } catch {
      return [];
    }
  }
  function gravarGruposAbertos(grupos) {
    gravarPreferencia("fx-grupos", JSON.stringify(grupos));
  }

  // src/shell/estado.ts
  var estado = {
    abas: [],
    /** Raiz da aba à mostra. null é o Início, com a área de trabalho. */
    visivel: null,
    pop: null,
    /** Chave do grupo que o pop "grupo" lista, com a sidebar recolhida. */
    grupoDoPop: null,
    recolhida: lerPreferencia("fx-sidebar") === "recolhida",
    gruposAbertos: lerGruposAbertos(),
    /** Raiz da aba que está sendo arrastada na faixa. */
    arrastando: null
  };
  function indiceDaAba(raiz) {
    return estado.abas.findIndex((aba) => aba.raiz === raiz);
  }

  // src/shell/alertas.ts
  function painelAlertas() {
    return document.querySelector("#messageAlert .messages");
  }
  function tituloAlertas() {
    const painel = painelAlertas();
    if (!painel) return;
    const titulo = painel.querySelector(".header span");
    if (titulo) titulo.textContent = "Alertas";
    painel.setAttribute("role", "dialog");
    painel.setAttribute("aria-label", "Alertas");
  }
  function descartarRascunho() {
    const caixa = document.querySelector("#messageAlert .boxenviarmensagem");
    if (!caixa) return;
    const area = caixa.querySelector("textarea");
    if (area) area.value = "";
    const select2 = caixa.querySelector("select");
    if (select2) select2.selectedIndex = 0;
    const data = caixa.querySelector(".campoData");
    if (data) data.value = "";
    const tempo = caixa.querySelector(".campoTempo");
    if (tempo) tempo.value = "";
    const travar = caixa.querySelector('input[name="msgTravar"]');
    if (travar) travar.checked = false;
    for (const erro of Array.from(caixa.querySelectorAll("span"))) erro.style.display = "none";
    caixa.style.display = "none";
  }
  function restaurarItensOcultos() {
    for (const item of Array.from(document.querySelectorAll("#messageAlert li.msgalert"))) {
      const estilo = item.getAttribute("style") || "";
      if (!/lightgreen/i.test(estilo)) item.setAttribute("style", "");
    }
    const olho = document.querySelector("#messageAlert .exibirOcultarNotificacoes");
    if (!olho) return;
    olho.classList.remove("exibindo");
    olho.setAttribute("src", "/hardness3/static/img/check.png");
    olho.setAttribute("title", "Exibir notificações desabilitadas");
  }
  function posicionarSino() {
    const botao = document.querySelector("[data-fx-sino]");
    const painel = painelAlertas();
    if (!botao || !painel) return;
    const rect = botao.getBoundingClientRect();
    const largura = painel.offsetWidth || 450;
    let esquerda = rect.right - largura;
    if (esquerda < 8) esquerda = 8;
    painel.style.position = "fixed";
    painel.style.top = rect.bottom + 4 + "px";
    painel.style.right = "auto";
    painel.style.left = esquerda + "px";
    painel.style.zIndex = "200002";
    const alerta = document.getElementById("messageAlert");
    if (alerta) alerta.style.zIndex = "200002";
    const corpo = painel.querySelector(".body");
    const area = document.getElementById("fx-area");
    if (!corpo || !area) return;
    const altura = area.getBoundingClientRect().height;
    const limite = altura > 80 ? altura - 32 : 0;
    corpo.style.height = "auto";
    if (limite && corpo.scrollHeight > limite) corpo.style.height = limite + "px";
  }
  function pararAnimacaoDoPainel() {
    if (!window.jQuery) return;
    const api = window.jQuery("#messageAlert .messages");
    if (api && typeof api.stop === "function") api.stop(true, false);
    const painel = painelAlertas();
    if (!painel) return;
    painel.style.height = "";
    painel.style.overflow = "";
  }
  function vigiarTitulo() {
    const painel = painelAlertas();
    if (!painel || painel.dataset.fxTitulo) return;
    const titulo = painel.querySelector(".header span");
    if (!titulo || typeof MutationObserver !== "function") return;
    painel.dataset.fxTitulo = "1";
    const observador = new MutationObserver(() => {
      if (estado.pop !== "sino") return;
      if (titulo.textContent !== "Alertas") titulo.textContent = "Alertas";
    });
    observador.observe(titulo, { childList: true, characterData: true, subtree: true });
  }
  function abrirPainelAlertas() {
    const alerta = document.getElementById("messageAlert");
    const painel = painelAlertas();
    if (!alerta || !painel) return;
    pararAnimacaoDoPainel();
    window.messageAlertHover = true;
    if (window.jQuery) window.jQuery("body").unbind("click.message");
    const enviada = alerta.querySelector(".mensagemenviada");
    if (enviada) enviada.style.display = "none";
    const corpo = painel.querySelector(".body");
    if (corpo) corpo.style.display = "";
    for (const agendado of Array.from(alerta.querySelectorAll(".itemAgendado"))) agendado.remove();
    descartarRascunho();
    tituloAlertas();
    vigiarTitulo();
    painel.style.display = "block";
    alerta.classList.add("fx-aberto");
    posicionarSino();
  }
  function fecharPainelAlertas() {
    pararAnimacaoDoPainel();
    window.messageAlertHover = false;
    if (window.jQuery) window.jQuery("body").unbind("click.message");
    descartarRascunho();
    restaurarItensOcultos();
    const painel = painelAlertas();
    if (painel) painel.style.display = "none";
    const alerta = document.getElementById("messageAlert");
    if (!alerta) return;
    alerta.classList.remove("fx-aberto");
    alerta.style.zIndex = "";
  }
  function pintarSino() {
    const botao = document.querySelector("[data-fx-sino]");
    if (!botao) return;
    botao.setAttribute("aria-expanded", estado.pop === "sino" ? "true" : "false");
    const origem = document.querySelector("#messageAlert .alerts");
    let numero = origem ? parseInt(origem.textContent ?? "", 10) : 0;
    if (isNaN(numero) || numero < 0) numero = 0;
    const selo = botao.querySelector("[data-fx-sino-contagem]");
    if (!selo) return;
    selo.textContent = numero ? String(numero) : "";
    selo.hidden = numero === 0;
  }
  function observarContagem() {
    const origem = document.querySelector("#messageAlert .alerts");
    if (!origem || origem.dataset.fxObservado) return;
    origem.dataset.fxObservado = "1";
    if (typeof MutationObserver !== "function") return;
    new MutationObserver(pintarSino).observe(origem, {
      childList: true,
      characterData: true,
      subtree: true
    });
  }

  // src/shell/icones.ts
  var TRACOS = {
    usuarios: '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
    carrinho: '<circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/>',
    pacote: '<path d="m7.5 4.27 9 5.15"/><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/>',
    carteira: '<path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/>',
    recibo: '<path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/><path d="M16 8h-6a2 2 0 1 0 0 4h4a2 2 0 1 1 0 4H8"/><path d="M12 17.5v-11"/>',
    globo: '<circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"/><path d="M2 12h20"/>',
    calculadora: '<rect width="16" height="20" x="4" y="2" rx="2"/><path d="M8 6h8"/><path d="M16 14v4"/><path d="M16 10h.01"/><path d="M12 10h.01"/><path d="M8 10h.01"/><path d="M12 14h.01"/><path d="M8 14h.01"/><path d="M12 18h.01"/><path d="M8 18h.01"/>',
    grafico: '<path d="M3 3v16a2 2 0 0 0 2 2h16"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/>',
    grade: '<rect width="7" height="7" x="3" y="3" rx="1"/><rect width="7" height="7" x="14" y="3" rx="1"/><rect width="7" height="7" x="14" y="14" rx="1"/><rect width="7" height="7" x="3" y="14" rx="1"/>',
    pasta: '<path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z"/>',
    engrenagem: '<path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/><circle cx="12" cy="12" r="3"/>',
    seta: '<path d="m9 18 6-6-6-6"/>',
    subirDescer: '<path d="m7 15 5 5 5-5"/><path d="m7 9 5-5 5 5"/>',
    painel: '<rect width="18" height="18" x="3" y="3" rx="2"/><path d="M9 3v18"/>',
    fechar: '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
    lupa: '<circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/>',
    sino: '<path d="M6 9a6 6 0 1 1 12 0c0 7 3 7 3 9H3c0-2 3-2 3-9"/><path d="M10 20a2 2 0 0 0 4 0"/>',
    sair: '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>',
    trocar: '<path d="m16 3 4 4-4 4"/><path d="M20 7H4"/><path d="m8 21-4-4 4-4"/><path d="M4 17h16"/>',
    marcado: '<path d="M20 6 9 17l-5-5"/>',
    empresa: '<path d="M12 10h.01"/><path d="M12 14h.01"/><path d="M12 6h.01"/><path d="M16 10h.01"/><path d="M16 14h.01"/><path d="M16 6h.01"/><path d="M8 10h.01"/><path d="M8 14h.01"/><path d="M8 6h.01"/><path d="M9 22v-3a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v3"/><rect x="4" y="2" width="16" height="20" rx="2"/>',
    casa: '<path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8"/><path d="M3 10a2 2 0 0 1 .709-1.528l7-5.999a2 2 0 0 1 2.582 0l7 5.999A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>',
    fora: '<path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>',
    funil: '<path d="M10 20a1 1 0 0 0 .553.895l2 1A1 1 0 0 0 14 21v-7a2 2 0 0 1 .517-1.341L21.74 4.67A1 1 0 0 0 21 3H3a1 1 0 0 0-.742 1.67l7.225 7.989A2 2 0 0 1 10 14z"/>',
    buscaVazia: '<path d="m13.5 8.5-5 5"/><path d="m8.5 8.5 5 5"/><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>'
  };
  function icone(nome, tamanho, classe) {
    return `<svg width="${tamanho}" height="${tamanho}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"` + (classe ? ` class="${classe}"` : "") + ">" + TRACOS[nome] + "</svg>";
  }

  // src/shell/texto.ts
  var ENTIDADES = {
    "&": "&amp;",
    "<": "&lt;",
    ">": "&gt;",
    '"': "&quot;",
    "'": "&#39;"
  };
  function escapar(texto) {
    return String(texto).replace(/[&<>"']/g, (caractere) => ENTIDADES[caractere] ?? caractere);
  }
  function decodificar(texto) {
    const el = document.createElement("textarea");
    el.innerHTML = texto;
    return el.value;
  }
  function dobrar(texto) {
    return String(texto).normalize("NFD").replace(/[\u0300-\u036f]/g, "").replace(/\./g, "").toLowerCase();
  }
  function umaLinha(texto) {
    return String(texto ?? "").replace(/\s+/g, " ").trim();
  }

  // src/shell/menu.ts
  var ICONE_DO_GRUPO = {
    cadastros: "usuarios",
    vendas: "carrinho",
    estoque: "pacote",
    financeiro: "carteira",
    fiscal: "recibo",
    comex: "globo",
    contabil: "calculadora",
    gerencial: "grafico",
    apps: "grade",
    outros: "pasta",
    configuracao: "engrenagem"
  };
  var SECOES = [
    { nome: "Operação", grupos: ["cadastros", "vendas", "estoque"] },
    { nome: "Financeiro e fiscal", grupos: ["financeiro", "fiscal", "comex", "contabil"] },
    { nome: "Gestão", grupos: ["gerencial"] },
    { nome: "Sistema", grupos: ["outros", "configuracao"] }
  ];
  function gruposDoMenu() {
    const barra = document.querySelector("#barra");
    if (!barra) return [];
    const grupos = [];
    for (const grupo of Array.from(barra.children)) {
      if (grupo.id === "menuInicio" || grupo.id === "menuSair") continue;
      const titulo = grupo.querySelector(":scope > a");
      if (!titulo) continue;
      const lista = grupo.querySelector(":scope > ul.menu");
      if (!lista) continue;
      const entradas = [];
      for (const linha of Array.from(lista.children)) {
        const ancora = linha.querySelector("a");
        if (!ancora) continue;
        const acao = ancora.getAttribute("onclick");
        if (!acao) continue;
        entradas.push({ nome: umaLinha(ancora.textContent), acao });
      }
      if (!entradas.length) continue;
      grupos.push({ nome: umaLinha(titulo.textContent), entradas });
    }
    return grupos;
  }
  function chaveDoGrupo(nome) {
    return dobrar(nome).replace(/[^a-z0-9]/g, "");
  }
  function iconeDoGrupo(chave) {
    return ICONE_DO_GRUPO[chave] ?? "pasta";
  }
  function secaoDoGrupo(chave) {
    return SECOES.find((secao) => secao.grupos.includes(chave))?.nome ?? "";
  }
  function grupoDaChave(chave) {
    let achado = null;
    for (const grupo of gruposDoMenu()) {
      if (chaveDoGrupo(grupo.nome) === chave) achado = grupo;
    }
    return achado;
  }
  function grupoApps() {
    return gruposDoMenu().find((grupo) => chaveDoGrupo(grupo.nome) === "apps") ?? null;
  }
  function entradaDaLoja() {
    for (const grupo of gruposDoMenu()) {
      for (const entrada of grupo.entradas) {
        if (entrada.acao.includes("lojaApps")) return entrada;
      }
    }
    return null;
  }
  var TELA_DO_MENU = /(abrirJanela\(\s*event\s*,\s*)divIdRootAberto\(\)(\s*,\s*'[^']*'\s*,\s*menuId\('([^']*)'\))/;
  function raizDaAcao(acao) {
    const texto = String(acao);
    const direta = texto.match(/abrirJanela\(\s*event\s*,\s*'([^']*)'/);
    if (direta) return direta[1] ?? "";
    return texto.match(TELA_DO_MENU)?.[3] ?? "";
  }
  function acaoNoShell(acao) {
    return String(acao).replace(TELA_DO_MENU, "$1'$3'$2");
  }
  function acaoDoMenu(acao) {
    return acaoNoShell(acao).replace(/\s*return false;\s*$/i, "");
  }
  function ehTelaDoMenu(raiz, pai, id) {
    const ids = window.menuUniques;
    if (raiz == null || pai || !ids || id !== ids[String(raiz)]) return false;
    for (const grupo of gruposDoMenu()) {
      for (const entrada of grupo.entradas) {
        if (String(entrada.acao).match(TELA_DO_MENU)?.[3] === String(raiz)) return true;
      }
    }
    return false;
  }
  function tamanhoDeTela(tamanho) {
    if (tamanho == null || tamanho === false || tamanho === "auto" || tamanho === "forcarAuto" || tamanho === "full") {
      return true;
    }
    const largura = Array.isArray(tamanho) ? Number(tamanho[0]) : Number((String(tamanho).match(/^\[\s*(\d+)/) || [])[1]);
    return largura >= 900;
  }
  function entradaDaRaiz(raiz) {
    if (raiz == null) return null;
    for (const grupo of gruposDoMenu()) {
      for (const entrada of grupo.entradas) {
        if (raizDaAcao(entrada.acao) === String(raiz)) {
          return { grupo: grupo.nome, chave: chaveDoGrupo(grupo.nome), nome: entrada.nome };
        }
      }
    }
    return null;
  }

  // src/shell/paleta.ts
  var aberta = false;
  var filtro = "";
  var destaque = -1;
  function paletaAberta() {
    return aberta;
  }
  function itens() {
    const chave = dobrar(filtro.trim());
    const lista = [];
    for (const grupo of gruposDoMenu()) {
      for (const entrada of grupo.entradas) {
        if (!chave || dobrar(entrada.nome).includes(chave) || dobrar(grupo.nome).includes(chave)) {
          lista.push({ grupo: grupo.nome, nome: entrada.nome, acao: entrada.acao });
        }
      }
    }
    return lista;
  }
  function htmlLista(lista) {
    if (!lista.length) {
      return '<p class="tw:m-0 tw:px-3.5 tw:py-4 tw:text-muted">Não há item</p>';
    }
    let grupo = "";
    return lista.map((item, indice) => {
      let titulo = "";
      if (item.grupo !== grupo) {
        grupo = item.grupo;
        titulo = '<p class="tw:m-0 tw:px-3.5 tw:pb-0.5 tw:pt-2.5 tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-muted">' + escapar(item.grupo) + "</p>";
      }
      const ativo = indice === destaque;
      return titulo + '<button type="button" role="option" data-fx-paleta-item="' + indice + '" aria-selected="' + (ativo ? "true" : "false") + '" class="tw:mx-1.5 tw:flex tw:w-[calc(100%-0.75rem)] tw:items-center tw:gap-2.5 tw:rounded-md tw:px-2 tw:py-1.5 tw:text-left' + (ativo ? " tw:bg-accent-soft tw:text-accent" : " tw:text-ink") + '" onclick="' + escapar(acaoDoMenu(item.acao)) + '">' + icone(
        iconeDoGrupo(chaveDoGrupo(item.grupo)),
        15,
        ativo ? "tw:shrink-0" : "tw:shrink-0 tw:text-muted"
      ) + '<span class="tw:min-w-0 tw:flex-1 tw:truncate">' + escapar(item.nome) + "</span></button>";
    }).join("");
  }
  function posicionarPaleta() {
    const caixa = document.querySelector("[data-fx-paleta-caixa]");
    const area = document.getElementById("fx-area");
    if (!caixa || !area) return;
    const rect = area.getBoundingClientRect();
    caixa.style.left = rect.left + rect.width / 2 + "px";
    caixa.style.top = rect.top + rect.height / 2 + "px";
    caixa.style.transform = "translate(-50%, -50%)";
  }
  function pintar() {
    const lista = document.getElementById("fx-paleta-lista");
    if (!lista) return;
    const achados = itens();
    if (!achados.length) destaque = -1;
    else if (destaque < 0 || destaque >= achados.length) destaque = 0;
    lista.innerHTML = htmlLista(achados);
    const ativo = lista.querySelector('[aria-selected="true"]');
    if (ativo && ativo.scrollIntoView) ativo.scrollIntoView({ block: "nearest" });
  }
  function criarCamada() {
    const camada = document.createElement("div");
    camada.id = "fx-paleta";
    camada.innerHTML = '<div data-fx-paleta-fundo class="tw:fixed tw:inset-0 tw:z-200000 tw:bg-side/40"></div><div data-fx-paleta-caixa role="dialog" aria-modal="true" aria-label="Pesquisar o menu" class="tw:fixed tw:z-200001 tw:flex tw:w-[min(560px,calc(100%-32px))] tw:max-h-[min(540px,68vh)] tw:flex-col tw:overflow-hidden tw:rounded-xl tw:border tw:border-solid tw:border-line tw:bg-paper tw:text-cromado tw:text-ink tw:shadow-flutuante"><div class="tw:flex tw:items-center tw:gap-2.5 tw:border-b tw:border-line tw:px-3.5 tw:text-muted">' + icone("lupa", 16, "tw:shrink-0") + '<input id="fx-paleta-filtro" type="text" autocomplete="off" spellcheck="false" placeholder="Filtrar o menu" aria-label="Filtrar o menu" class="tw:w-full tw:bg-paper tw:py-3.5 tw:text-cromado-titulo tw:text-ink tw:outline-none"></div><div id="fx-paleta-lista" role="listbox" class="tw:min-h-0 tw:flex-1 tw:overflow-auto tw:py-1.5"></div><div aria-hidden="true" class="tw:flex tw:items-center tw:gap-4 tw:border-t tw:border-line tw:bg-header tw:px-3.5 tw:py-2 tw:text-cromado-rotulo tw:text-muted"><span><kbd data-fx-tecla>↑</kbd> <kbd data-fx-tecla>↓</kbd> navegar</span><span><kbd data-fx-tecla>Enter</kbd> abrir</span><span><kbd data-fx-tecla>Esc</kbd> fechar</span></div></div>';
    document.body.appendChild(camada);
    camada.querySelector("[data-fx-paleta-fundo]")?.addEventListener("click", fecharPaleta);
    camada.querySelector("#fx-paleta-lista")?.addEventListener("click", (evento) => {
      if (!evento.target.closest("[data-fx-paleta-item]")) return;
      fecharPaleta();
    });
    camada.querySelector("#fx-paleta-filtro")?.addEventListener("input", (evento) => {
      filtro = evento.target.value;
      destaque = 0;
      pintar();
    });
  }
  function abrirPaleta() {
    aberta = true;
    filtro = "";
    destaque = 0;
    if (!document.getElementById("fx-paleta")) criarCamada();
    const campo = document.getElementById("fx-paleta-filtro");
    campo.value = "";
    pintar();
    posicionarPaleta();
    campo.focus();
  }
  function fecharPaleta() {
    aberta = false;
    filtro = "";
    destaque = -1;
    document.getElementById("fx-paleta")?.remove();
  }
  function focarPaleta() {
    document.getElementById("fx-paleta-filtro")?.focus();
  }
  function moverDestaque(passo) {
    const achados = itens();
    if (!achados.length || destaque < 0) return;
    let proximo = destaque + passo;
    if (proximo < 0) proximo = 0;
    if (proximo >= achados.length) proximo = achados.length - 1;
    if (proximo === destaque) return;
    destaque = proximo;
    pintar();
  }
  function escolherDestaque() {
    const lista = document.getElementById("fx-paleta-lista");
    lista?.querySelector('[aria-selected="true"]')?.click();
  }

  // src/shell/sidebar.ts
  function ehAVisivel(entrada) {
    return estado.visivel != null && raizDaAcao(entrada.acao) === estado.visivel;
  }
  function htmlItem(entrada, noPop) {
    const ativo = ehAVisivel(entrada);
    const fora = entrada.acao.includes("window.open(");
    const classe = noPop ? "tw:flex tw:h-8 tw:w-full tw:items-center tw:gap-2 tw:rounded-md tw:px-2 tw:text-left " + (ativo ? "tw:bg-accent-soft tw:font-medium tw:text-accent" : "tw:text-ink tw:hover:bg-black/5") : "tw:flex tw:h-7 tw:w-full tw:items-center tw:gap-2 tw:rounded-md tw:px-2 tw:text-left " + (ativo ? "tw:bg-white/10 tw:font-medium tw:text-white" : "tw:text-side-muted tw:hover:bg-white/5 tw:hover:text-side-ink");
    return '<button type="button" data-fx-item' + (noPop ? ' role="menuitem"' : "") + (ativo ? ' aria-current="page"' : "") + ' class="' + classe + '" onclick="' + escapar(acaoNoShell(entrada.acao)) + '"><span class="tw:min-w-0 tw:flex-1 tw:truncate">' + escapar(entrada.nome) + "</span>" + (fora ? icone("fora", 12, "tw:shrink-0 tw:opacity-60") : "") + "</button>";
  }
  function htmlGrupo(grupo) {
    const chave = chaveDoGrupo(grupo.nome);
    const aberto = estado.gruposAbertos.includes(chave);
    const temAtivo = grupo.entradas.some(ehAVisivel);
    const itens2 = grupo.entradas.map((entrada) => htmlItem(entrada, false)).join("");
    return '<div data-fx-grupo="' + chave + '"><button type="button" data-fx-grupo-titulo="' + chave + '"' + (temAtivo ? " data-fx-ativo" : "") + ' aria-expanded="' + (aberto ? "true" : "false") + '" title="' + escapar(grupo.nome) + '" class="tw:mx-2 tw:flex tw:h-8 tw:w-[calc(100%-1rem)] tw:items-center tw:gap-2.5 tw:rounded-md tw:px-2 tw:text-left tw:hover:bg-white/10 ' + (temAtivo ? "tw:text-white" : "tw:text-side-ink") + '">' + icone(iconeDoGrupo(chave), 16, "tw:shrink-0 tw:opacity-90") + '<span data-fx-rotulo class="tw:min-w-0 tw:flex-1 tw:truncate">' + escapar(grupo.nome) + '</span><span data-fx-rotulo data-fx-seta class="tw:grid tw:text-side-muted">' + icone("seta", 14) + '</span></button><div data-fx-itens role="group" aria-label="' + escapar(grupo.nome) + '" class="tw:mb-1 tw:ml-[1.45rem] tw:mr-2 tw:mt-0.5 tw:border-l tw:border-white/10 tw:pl-2"' + (aberto ? "" : " hidden") + ">" + itens2 + "</div></div>";
  }
  function htmlInicio() {
    const ativo = estado.visivel == null;
    return '<div class="tw:pt-3"><button type="button" data-fx-inicio title="Início"' + (ativo ? ' aria-current="page"' : "") + ' class="tw:mx-2 tw:flex tw:h-8 tw:w-[calc(100%-1rem)] tw:items-center tw:gap-2.5 tw:rounded-md tw:px-2 tw:text-left ' + (ativo ? "tw:bg-white/10 tw:font-medium tw:text-white" : "tw:text-side-ink tw:hover:bg-white/10") + '">' + icone("casa", 16, "tw:shrink-0 tw:opacity-90") + '<span data-fx-rotulo class="tw:min-w-0 tw:flex-1 tw:truncate">Início</span></button></div>';
  }
  function htmlMenu() {
    let html = htmlInicio();
    let secaoAtual = null;
    for (const grupo of gruposDoMenu()) {
      const chave = chaveDoGrupo(grupo.nome);
      if (chave === "apps") continue;
      const secao = secaoDoGrupo(chave) || secaoAtual || SECOES[0].nome;
      if (secao !== secaoAtual) {
        if (secaoAtual !== null) html += "</div>";
        html += '<div data-fx-secao class="tw:pt-3"><p data-fx-secao-titulo class="tw:m-0 tw:truncate tw:px-4 tw:pb-1.5 tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-side-muted">' + escapar(secao) + "</p>";
        secaoAtual = secao;
      }
      html += htmlGrupo(grupo);
    }
    if (secaoAtual !== null) html += "</div>";
    return html;
  }
  var ROTULO_DO_POP = "tw:px-2 tw:pb-1 tw:pt-1.5 tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-muted";
  function htmlPopGrupo(chave) {
    const grupo = grupoDaChave(chave);
    if (!grupo) return "";
    return '<div data-fx-pop role="menu" aria-label="' + escapar(grupo.nome) + '" class="tw:fixed tw:z-200002 tw:max-h-[70vh] tw:w-60 tw:overflow-auto tw:rounded-xl tw:border tw:border-solid tw:border-line tw:bg-paper tw:p-1.5 tw:text-cromado tw:text-ink tw:shadow-flutuante"><div class="' + ROTULO_DO_POP + '">' + escapar(grupo.nome) + "</div>" + grupo.entradas.map((entrada) => htmlItem(entrada, true)).join("") + "</div>";
  }
  function htmlPopApps() {
    const grupo = grupoApps();
    if (!grupo) return "";
    const loja = entradaDaLoja();
    return '<div data-fx-pop role="menu" aria-label="Apps" class="tw:fixed tw:z-200002 tw:max-h-[70vh] tw:w-64 tw:overflow-auto tw:rounded-xl tw:border tw:border-solid tw:border-line tw:bg-paper tw:p-1.5 tw:text-cromado tw:text-ink tw:shadow-flutuante"><div class="' + ROTULO_DO_POP + '">Apps</div>' + grupo.entradas.map((entrada) => htmlItem(entrada, true)).join("") + (loja ? '<div class="tw:mx-1 tw:my-1 tw:h-px tw:bg-line"></div>' + htmlItem({ nome: "Loja de apps", acao: loja.acao }, true) : "") + "</div>";
  }
  function atualizarMenu() {
    const menu = document.getElementById("fx-menu");
    if (menu) menu.innerHTML = htmlMenu();
  }
  function alternarGrupo(chave) {
    const indice = estado.gruposAbertos.indexOf(chave);
    if (indice >= 0) estado.gruposAbertos.splice(indice, 1);
    else estado.gruposAbertos.push(chave);
    gravarGruposAbertos(estado.gruposAbertos);
    const titulo = document.querySelector('[data-fx-grupo-titulo="' + chave + '"]');
    if (!titulo) return;
    titulo.setAttribute("aria-expanded", indice >= 0 ? "false" : "true");
    const itens2 = titulo.parentElement?.querySelector("[data-fx-itens]");
    if (itens2) itens2.hidden = indice >= 0;
  }
  function abrirGrupoDaAba(raiz) {
    const entrada = entradaDaRaiz(raiz);
    if (!entrada || estado.gruposAbertos.includes(entrada.chave)) return;
    estado.gruposAbertos.push(entrada.chave);
    gravarGruposAbertos(estado.gruposAbertos);
  }
  function aplicarRecolhida() {
    const shell = document.getElementById("fx-shell");
    if (!shell) return;
    shell.toggleAttribute("data-fx-recolhida", estado.recolhida);
    const botao = shell.querySelector("[data-fx-recolher]");
    if (!botao) return;
    const texto = estado.recolhida ? "Expandir o menu" : "Recolher o menu";
    botao.setAttribute("aria-label", texto);
    botao.setAttribute("title", texto);
    botao.setAttribute("aria-pressed", estado.recolhida ? "true" : "false");
  }

  // src/shell/acesso.ts
  function select(id) {
    return document.getElementById(id);
  }
  function nomeCurto() {
    const campo = document.querySelector("#campoEmpresa span");
    const texto = campo?.textContent?.trim();
    if (texto) return texto;
    const abreviado = window.g?.nomeEmpresaAbreviado;
    return abreviado ? String(abreviado).trim() : "";
  }
  function nomeCompleto() {
    const meta = document.querySelector('meta[name="fx-empresa-nome"]');
    return (meta ? meta.content.trim() : "") || nomeCurto();
  }
  function fatiasAntesDoBanco() {
    const fonte = document.querySelector("#footer > div > font[title]");
    if (!fonte) return [];
    let no = fonte.previousSibling;
    while (no && no.nodeType !== Node.TEXT_NODE) no = no.previousSibling;
    if (!no) return [];
    return (no.textContent ?? "").replace(/\u00a0/g, " ").split("|").map(umaLinha).filter(Boolean);
  }
  function loginDoAcesso() {
    const campo = document.querySelector("#campoUsuario span");
    if (campo?.textContent?.trim()) return umaLinha(campo.textContent);
    const fatias = fatiasAntesDoBanco();
    if (fatias.length >= 2) return fatias[fatias.length - 2] ?? "";
    return fatias[0] ?? "";
  }
  function perfilDoAcesso() {
    const fatias = fatiasAntesDoBanco();
    if (!fatias.length) return "";
    if (document.getElementById("campoUsuario")) return fatias[0] ?? "";
    return fatias[fatias.length - 1] ?? "";
  }
  function loginDaOpcao(texto) {
    return String(texto).replace(/\u00a0/g, " ").replace(/\s+/g, " ").trim().split(" ")[0] || "";
  }
  function empresas() {
    const origem = select("selecionaEmpresa");
    if (!origem || origem.options.length < 2) return [];
    const lista = [];
    for (const opcao of Array.from(origem.options)) {
      const nome = umaLinha(opcao.getAttribute("data-nome") || opcao.textContent);
      if (!nome) continue;
      lista.push({ id: opcao.value, nome });
    }
    return lista;
  }
  function empresaAtual() {
    const origem = select("selecionaEmpresa");
    return origem ? String(origem.value) : "";
  }
  function usuariosDoAcesso() {
    const origem = select("selecionaUsuario");
    if (!origem) return [];
    const lista = [];
    for (const opcao of Array.from(origem.options)) {
      const login = loginDaOpcao(opcao.textContent);
      if (!login) continue;
      lista.push({ id: opcao.value, login });
    }
    return lista;
  }
  function usuarioAtual() {
    const origem = select("selecionaUsuario");
    return origem ? String(origem.value) : "";
  }
  function passoAtual() {
    const marca = document.body.getAttribute("data-fx-passo");
    return marca === "13" || marca === "14" ? marca : "12";
  }

  // src/shell/topo.ts
  var ROTULO_DO_POP2 = 'class="tw:px-2 tw:pb-1 tw:pt-1.5 tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-muted"';
  function pintarEmpresa() {
    const caixa = document.getElementById("fx-empresa");
    if (!caixa) return;
    const nome = nomeCompleto();
    const miolo = icone("empresa", 16, "tw:shrink-0 tw:text-muted") + '<span class="tw:min-w-0 tw:truncate tw:font-medium">' + escapar(nome) + "</span>";
    if (empresas().length < 2) {
      caixa.innerHTML = '<p class="tw:m-0 tw:flex tw:min-w-0 tw:items-center tw:gap-2 tw:px-2 tw:text-ink" title="' + escapar(nome) + '">' + miolo + "</p>";
      return;
    }
    caixa.innerHTML = '<button type="button" data-fx-empresa class="tw:flex tw:h-8 tw:min-w-0 tw:items-center tw:gap-2 tw:rounded-md tw:px-2 tw:text-ink tw:hover:bg-black/5" title="' + escapar(nome) + '" aria-label="Empresa: ' + escapar(nome) + '. Trocar de empresa" aria-haspopup="listbox" aria-expanded="' + (estado.pop === "empresa" ? "true" : "false") + '">' + miolo + icone("subirDescer", 14, "tw:shrink-0 tw:text-muted") + "</button>";
  }
  function htmlPopEmpresa() {
    const atual = empresaAtual();
    return '<div data-fx-pop role="listbox" aria-label="Empresas" class="tw:fixed tw:z-200002 tw:w-72 tw:rounded-xl tw:border tw:border-solid tw:border-line tw:bg-paper tw:p-1.5 tw:text-cromado tw:text-ink tw:shadow-flutuante"><div ' + ROTULO_DO_POP2 + ">Empresas</div>" + empresas().map((empresa) => {
      const marcada = String(empresa.id) === atual;
      return '<button type="button" role="option" data-fx-empresa-item="' + escapar(empresa.id) + '" aria-selected="' + (marcada ? "true" : "false") + '" class="tw:flex tw:w-full tw:items-center tw:gap-2 tw:rounded-md tw:px-2 tw:py-1.5 tw:text-left tw:text-ink' + (marcada ? " tw:font-medium" : "") + ' tw:hover:bg-black/5"><span class="tw:min-w-0 tw:flex-1 tw:truncate">' + escapar(empresa.nome) + "</span>" + (marcada ? icone("marcado", 15, "tw:shrink-0 tw:text-accent") : "") + "</button>";
    }).join("") + "</div>";
  }
  function htmlInicial(letra) {
    return '<span aria-hidden="true" class="tw:grid tw:size-7 tw:shrink-0 tw:place-items-center tw:rounded-full tw:bg-accent tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:text-on-accent">' + escapar(letra) + "</span>";
  }
  function pintarAvatar() {
    const caixa = document.getElementById("fx-avatar");
    if (!caixa) return;
    const login = loginDoAcesso();
    const troca = usuariosDoAcesso().length > 1 ? '<button type="button" data-fx-trocar class="tw:grid tw:size-7 tw:shrink-0 tw:place-items-center tw:rounded-md tw:text-muted tw:hover:bg-black/5 tw:hover:text-ink" aria-label="Trocar de usuário" title="Trocar de usuário" aria-haspopup="menu" aria-expanded="' + (estado.pop === "troca" ? "true" : "false") + '">' + icone("trocar", 15) + "</button>" : "";
    caixa.innerHTML = '<div class="tw:flex tw:h-8 tw:min-w-0 tw:items-center tw:rounded-md tw:pr-0.5 tw:hover:bg-black/5"><button type="button" data-fx-avatar class="tw:flex tw:h-8 tw:min-w-0 tw:items-center tw:gap-2 tw:rounded-md tw:px-1 tw:text-ink" aria-label="Usuário ' + escapar(login) + '" aria-haspopup="menu" aria-expanded="' + (estado.pop === "avatar" ? "true" : "false") + '">' + htmlInicial(login ? login.charAt(0) : "") + '<span class="tw:max-w-32 tw:truncate tw:font-medium">' + escapar(login) + "</span></button>" + troca + "</div>";
  }
  function htmlDensidade() {
    const atual = passoAtual();
    return [
      { passo: "12", nome: "Pequeno" },
      { passo: "13", nome: "Médio" },
      { passo: "14", nome: "Grande" }
    ].map((item) => {
      const marcada = item.passo === atual;
      return '<button type="button" role="menuitemradio" data-fx-passo="' + item.passo + '" aria-checked="' + (marcada ? "true" : "false") + '" class="tw:rounded tw:py-1 tw:text-center tw:text-xs' + (marcada ? " tw:bg-paper tw:font-medium tw:text-ink tw:shadow-superficie" : " tw:text-muted tw:hover:text-ink") + '">' + item.nome + "</button>";
    }).join("");
  }
  function htmlUsuario(id, login, marcada) {
    return '<button type="button" role="menuitem" data-fx-usuario-item="' + escapar(id) + '" class="tw:flex tw:w-full tw:items-center tw:gap-2 tw:rounded-md tw:px-2 tw:py-1.5 tw:text-left tw:text-ink' + (marcada ? " tw:font-medium" : "") + ' tw:hover:bg-black/5">' + htmlInicial(login ? login.charAt(0) : "") + '<span class="tw:min-w-0 tw:flex-1 tw:truncate">' + escapar(login) + "</span>" + (marcada ? icone("marcado", 15, "tw:shrink-0 tw:text-accent") : "") + "</button>";
  }
  function htmlPopTroca() {
    const atual = usuarioAtual();
    return '<div data-fx-pop role="menu" aria-label="Trocar de usuário" class="tw:fixed tw:z-200002 tw:w-64 tw:rounded-xl tw:border tw:border-solid tw:border-line tw:bg-paper tw:p-1.5 tw:text-cromado tw:text-ink tw:shadow-flutuante">' + usuariosDoAcesso().map((usuario) => htmlUsuario(usuario.id, usuario.login, String(usuario.id) === atual)).join("") + "</div>";
  }
  function htmlPopAvatar() {
    const login = loginDoAcesso();
    const perfil = perfilDoAcesso();
    const linha = '<div class="tw:mx-1 tw:my-1.5 tw:h-px tw:bg-line"></div>';
    return '<div data-fx-pop role="menu" aria-label="Usuário" class="tw:fixed tw:z-200002 tw:w-64 tw:rounded-xl tw:border tw:border-solid tw:border-line tw:bg-paper tw:p-1.5 tw:text-cromado tw:text-ink tw:shadow-flutuante"><div class="tw:flex tw:items-center tw:gap-2.5 tw:px-2 tw:py-1.5">' + htmlInicial(login ? login.charAt(0) : "") + '<div class="tw:min-w-0"><p class="tw:m-0 tw:truncate tw:font-semibold tw:text-ink">' + escapar(login) + '</p><p class="tw:m-0 tw:truncate tw:text-cromado-rotulo tw:text-muted">' + escapar(perfil) + "</p></div></div>" + linha + "<div " + ROTULO_DO_POP2 + '>Densidade</div><div role="group" aria-label="Densidade" class="tw:mx-2 tw:mb-1 tw:grid tw:grid-cols-3 tw:gap-0.5 tw:rounded-md tw:bg-header tw:p-0.5">' + htmlDensidade() + "</div>" + linha + '<button type="button" data-fx-sair role="menuitem" class="tw:flex tw:w-full tw:items-center tw:gap-2 tw:rounded-md tw:px-2 tw:py-1.5 tw:text-left tw:text-ink tw:hover:bg-black/5">' + icone("sair", 15, "tw:text-muted") + "<span>Sair</span></button></div>";
  }
  function pintarApps() {
    const botao = document.querySelector("[data-fx-apps]");
    if (!botao) return;
    botao.hidden = !grupoApps();
    botao.setAttribute("aria-expanded", estado.pop === "apps" ? "true" : "false");
  }

  // src/shell/flutuantes.ts
  function soltarPop() {
    document.querySelector("[data-fx-pop]")?.remove();
  }
  function colocarPop(html, ancora, lado) {
    soltarPop();
    if (!html || !ancora) return;
    const suporte = document.createElement("div");
    suporte.innerHTML = html;
    const pop = suporte.firstElementChild;
    if (!pop) return;
    document.body.appendChild(pop);
    const rect = ancora.getBoundingClientRect();
    if (lado === "lateral") {
      let topo = rect.top;
      const limite = window.innerHeight - pop.offsetHeight - 8;
      if (topo > limite) topo = limite;
      if (topo < 8) topo = 8;
      pop.style.top = topo + "px";
      pop.style.left = rect.right + 8 + "px";
      return;
    }
    pop.style.top = rect.bottom + 4 + "px";
    pop.style.left = "0px";
    let esquerda = lado === "direita" ? rect.right - pop.offsetWidth : rect.left;
    if (esquerda < 8) esquerda = 8;
    pop.style.left = esquerda + "px";
  }
  function sincronizarPop() {
    switch (estado.pop) {
      case "empresa":
        colocarPop(htmlPopEmpresa(), document.querySelector("[data-fx-empresa]"), "esquerda");
        return;
      case "grupo":
        colocarPop(
          htmlPopGrupo(estado.grupoDoPop),
          document.querySelector('[data-fx-grupo-titulo="' + estado.grupoDoPop + '"]'),
          "lateral"
        );
        return;
      case "avatar":
        colocarPop(htmlPopAvatar(), document.getElementById("fx-avatar"), "direita");
        return;
      case "troca":
        colocarPop(htmlPopTroca(), document.querySelector("[data-fx-trocar]"), "direita");
        return;
      case "apps":
        colocarPop(htmlPopApps(), document.querySelector("[data-fx-apps]"), "direita");
        return;
      default:
        soltarPop();
    }
  }
  function redesenharAcesso() {
    pintarEmpresa();
    pintarAvatar();
    pintarSino();
    pintarApps();
    sincronizarPop();
  }
  function fecharPops() {
    if (!estado.pop) return;
    const sino = estado.pop === "sino";
    estado.pop = null;
    if (sino) fecharPainelAlertas();
    redesenharAcesso();
  }
  function alternarPop(nome) {
    if (paletaAberta()) fecharPaleta();
    if (estado.pop === "sino") fecharPainelAlertas();
    estado.pop = estado.pop === nome ? null : nome;
    redesenharAcesso();
  }
  function alternarGrupoNoPop(chave) {
    if (paletaAberta()) fecharPaleta();
    if (estado.pop === "sino") fecharPainelAlertas();
    if (estado.pop === "grupo" && estado.grupoDoPop === chave) {
      estado.pop = null;
    } else {
      estado.pop = "grupo";
      estado.grupoDoPop = chave;
    }
    redesenharAcesso();
  }
  function alternarSino() {
    if (estado.pop === "sino") {
      fecharPops();
      return;
    }
    if (!document.getElementById("messageAlert")) return;
    if (paletaAberta()) fecharPaleta();
    if (estado.pop) {
      estado.pop = null;
      soltarPop();
    }
    estado.pop = "sino";
    abrirPainelAlertas();
    redesenharAcesso();
  }
  function aoClicarNoPainel(evento) {
    if (estado.pop !== "sino") return;
    tituloAlertas();
    const item = evento.target.closest("li.msgalert");
    if (!item || item.isConnected) return;
    estado.pop = null;
    fecharPainelAlertas();
    redesenharAcesso();
  }
  function abrirPaletaDoMenu() {
    if (estado.pop) fecharPops();
    abrirPaleta();
  }
  function aoPesquisar() {
    if (paletaAberta()) {
      focarPaleta();
      return;
    }
    abrirPaletaDoMenu();
  }
  function alternarPaleta() {
    if (paletaAberta()) fecharPaleta();
    else abrirPaletaDoMenu();
  }

  // src/shell/janelas.ts
  function jq() {
    return window.jQuery;
  }
  function medirArea() {
    const area = document.getElementById("fx-area");
    if (!area) return;
    const rect = area.getBoundingClientRect();
    const desktop2 = document.getElementById("desktop");
    window.oneWindow = false;
    window.desktopLeft = Math.round(rect.left);
    window.desktopRight = 0;
    window.desktopDown = 0;
    window.desktopUp = Math.round(rect.top);
    window.desktopUpFull = window.desktopUp;
    window.desktopWidth = Math.round(rect.right);
    window.desktopHeight = Math.round(rect.height);
    if (!desktop2) return;
    desktop2.style.position = "fixed";
    desktop2.style.top = rect.top + "px";
    desktop2.style.left = rect.left + "px";
    desktop2.style.width = rect.width + "px";
    desktop2.style.height = rect.height + "px";
    desktop2.style.margin = "0";
    if (paletaAberta()) posicionarPaleta();
  }
  function caixas(raiz) {
    const lista = [];
    jq()(".ui-dialog-content").each(function() {
      const conteudo = jq()(this);
      if (conteudo.data("janelaIdRoot") !== raiz) return;
      lista.push(conteudo.parent());
    });
    return lista;
  }
  function aplicarMiolo() {
    jq()(".ui-dialog-content").each(function() {
      const conteudo = jq()(this);
      const raiz = conteudo.data("janelaIdRoot");
      if (indiceDaAba(raiz) < 0) return;
      const aberto = raiz === estado.visivel;
      const caixa = conteudo.parent();
      caixa.toggle(aberto);
      if (aberto) {
        caixa.removeClass("ui-widget-content-gray").css("opacity", "1");
      }
      jq()("#w-overlay-" + conteudo.attr("id")).toggle(aberto);
    });
  }
  function esperarMiolo(raiz, pronto) {
    let tentativas = 0;
    (function olhar() {
      if (caixas(raiz).length || tentativas > 40) {
        pronto();
        return;
      }
      tentativas += 1;
      window.setTimeout(olhar, 50);
    })();
  }
  function conteudosDaRaiz(raiz) {
    const lista = [];
    jq()(".ui-dialog-content").each(function() {
      const conteudo = jq()(this);
      if (String(conteudo.data("janelaIdRoot")) !== String(raiz)) return;
      lista.push(conteudo);
    });
    lista.reverse();
    return lista;
  }
  function fecharJanelas(raiz) {
    for (const conteudo of conteudosDaRaiz(raiz)) {
      conteudo.parent().hide();
      jq()("#w-overlay-" + conteudo.attr("id")).remove();
      if (!conteudo.data("dialog")) continue;
      try {
        if (!conteudo.dialog("isOpen")) continue;
        conteudo.dialog("close");
      } catch {
      }
    }
  }
  function fecharJanelasSoltas() {
    const raizes = [];
    jq()(".ui-dialog-content").each(function() {
      const guardada = jq()(this).data("janelaIdRoot");
      if (guardada == null) return;
      const raiz = String(guardada);
      if (indiceDaAba(raiz) >= 0) return;
      if (!raizes.includes(raiz)) raizes.push(raiz);
    });
    raizes.forEach(fecharJanelas);
  }
  function semDialogoVisivel() {
    let algum = false;
    jq()(".ui-dialog").each(function() {
      if (jq()(this).is(":visible")) algum = true;
    });
    return !algum;
  }

  // src/shell/trabalho.ts
  function dataDaNota(nota) {
    return nota.querySelector("time")?.getAttribute("datetime") || "";
  }
  function blocoCertificado(desktop2) {
    for (const img of Array.from(desktop2.getElementsByTagName("img"))) {
      const src = img.getAttribute("src") || "";
      if (!src.includes("certificadoDigital")) continue;
      const card = img.parentElement;
      if (!card || card === desktop2) return null;
      return card;
    }
    return null;
  }
  function montarTrabalho() {
    const desktop2 = document.getElementById("desktop");
    if (!desktop2 || document.getElementById("fx-trabalho")) return;
    const certificado = blocoCertificado(desktop2);
    const avisos = Array.from(desktop2.querySelectorAll("[data-fx-aviso]"));
    const notas = Array.from(desktop2.querySelectorAll("[data-fx-nota]"));
    notas.sort((a, b) => {
      const da = dataDaNota(a);
      const db = dataDaNota(b);
      if (da === db) return 0;
      return da < db ? 1 : -1;
    });
    const trabalho = document.createElement("div");
    trabalho.id = "fx-trabalho";
    if (certificado) {
      certificado.setAttribute("data-fx-certificado", "");
      trabalho.appendChild(certificado);
    }
    for (const aviso of avisos) trabalho.appendChild(aviso);
    for (const nota of notas) {
      for (const midia of Array.from(nota.querySelectorAll("video, iframe"))) midia.remove();
      trabalho.appendChild(nota);
    }
    desktop2.appendChild(trabalho);
    for (const filho of Array.from(desktop2.children)) {
      if (filho === trabalho) continue;
      if (filho.classList && filho.classList.contains("ui-dialog")) continue;
      filho.hidden = true;
    }
  }
  function atualizarTrabalho() {
    const trabalho = document.getElementById("fx-trabalho");
    if (!trabalho) return;
    trabalho.hidden = estado.visivel != null;
  }

  // src/shell/abas.ts
  function htmlFaixa() {
    return estado.abas.map((aba) => {
      const ativa = aba.raiz === estado.visivel;
      const entrada = entradaDaRaiz(aba.raiz);
      const classe = "tw:group tw:flex tw:h-7 tw:max-w-56 tw:shrink-0 tw:cursor-default tw:select-none tw:items-center tw:gap-1.5 tw:rounded-md tw:pl-2.5 tw:pr-1 " + (ativa ? "tw:bg-paper tw:text-ink tw:shadow-superficie" : "tw:text-muted tw:hover:bg-black/5 tw:hover:text-ink");
      return '<div role="tab" draggable="true" class="' + classe + '" data-fx-aba="' + escapar(aba.raiz) + '" aria-selected="' + (ativa ? "true" : "false") + '" title="' + escapar(aba.titulo) + '">' + (entrada ? icone(
        iconeDoGrupo(entrada.chave),
        14,
        ativa ? "tw:shrink-0 tw:text-accent" : "tw:shrink-0"
      ) : "") + '<span class="tw:min-w-0 tw:flex-1 tw:truncate tw:text-left' + (ativa ? " tw:font-medium" : "") + '">' + escapar(aba.titulo) + '</span><button type="button" class="tw:grid tw:size-5 tw:shrink-0 tw:place-items-center tw:rounded tw:text-muted tw:hover:bg-black/10 tw:hover:text-ink' + (ativa ? "" : " tw:opacity-0 tw:group-hover:opacity-100 tw:focus-visible:opacity-100") + '" data-fx-fechar="' + escapar(aba.raiz) + '" aria-label="Fechar ' + escapar(aba.titulo) + '">' + icone("fechar", 12) + "</button></div>";
    }).join("");
  }
  function mostrarVisivel(faixa) {
    if (estado.visivel == null) return;
    let aba = null;
    for (const filho of Array.from(faixa.children)) {
      if (filho.getAttribute("data-fx-aba") === estado.visivel) aba = filho;
    }
    if (!aba) return;
    const faixaRect = faixa.getBoundingClientRect();
    const abaRect = aba.getBoundingClientRect();
    if (abaRect.left < faixaRect.left) {
      faixa.scrollLeft -= faixaRect.left - abaRect.left;
    } else if (abaRect.right > faixaRect.right) {
      faixa.scrollLeft += abaRect.right - faixaRect.right;
    }
  }
  function desenharFaixa() {
    const faixa = document.getElementById("fx-faixa");
    if (!faixa) return;
    faixa.innerHTML = htmlFaixa();
    mostrarVisivel(faixa);
    atualizarMenu();
    if (!document.getElementById("fx-trabalho")) montarTrabalho();
    atualizarTrabalho();
  }
  function mostrarAba(raiz) {
    estado.visivel = raiz;
    desenharFaixa();
    aplicarMiolo();
  }
  function irParaInicio() {
    fecharPops();
    if (estado.visivel == null) return;
    mostrarAba(null);
  }
  function fecharAba(raiz) {
    const indice = indiceDaAba(raiz);
    if (indice < 0 || raiz == null) return;
    const eraVisivel = estado.visivel === raiz;
    estado.abas.splice(indice, 1);
    if (eraVisivel) {
      const proxima = estado.abas[indice] || estado.abas[indice - 1] || null;
      estado.visivel = proxima ? proxima.raiz : null;
    }
    fecharJanelas(raiz);
    desenharFaixa();
    aplicarMiolo();
    window.setTimeout(aplicarMiolo, 400);
  }
  function soltarAba(destino) {
    if (!estado.arrastando || destino === estado.arrastando) return;
    const de = indiceDaAba(estado.arrastando);
    const para = indiceDaAba(destino);
    if (de < 0 || para < 0) return;
    const [item] = estado.abas.splice(de, 1);
    if (item) estado.abas.splice(para, 0, item);
    estado.arrastando = null;
    desenharFaixa();
  }
  function lembrarAba(raiz, titulo) {
    if (indiceDaAba(raiz) < 0) {
      estado.abas.push({ raiz, titulo: titulo || raiz });
    }
    estado.visivel = raiz;
    abrirGrupoDaAba(raiz);
    desenharFaixa();
    esperarMiolo(raiz, aplicarMiolo);
  }

  // src/shell/abrir.ts
  var RAIZ = 1;
  var PAI = 2;
  var ID = 3;
  var TITULO = 4;
  var URL_DA_TELA = 6;
  var TAMANHO = 8;
  var TAMANHO_MINIMO = 9;
  var POSICAO = 10;
  var COM_MOLDURA = 11;
  var abrirOriginal = null;
  function ehCockpitInicial(raiz, titulo, url) {
    return String(raiz) === "Cockpit" && !titulo && String(url).includes("etc011ContentCockpit");
  }
  function deveOcuparAArea(tamanho, posicao) {
    const auto = tamanho === "auto" || tamanho === "forcarAuto" || typeof tamanho === "undefined";
    const centro = posicao === "center" || typeof posicao === "undefined";
    return estado.visivel == null && auto && centro && semDialogoVisivel();
  }
  function abrirSemTamanhoGuardado(contexto, argumentos) {
    const original = abrirOriginal;
    const guardados = window.g?.tamanhosJanelas;
    const url = argumentos[URL_DA_TELA];
    if (!guardados || !Object.prototype.hasOwnProperty.call(guardados, url)) {
      return original.apply(contexto, argumentos);
    }
    const guardado = guardados[url];
    delete guardados[url];
    try {
      return original.apply(contexto, argumentos);
    } finally {
      guardados[url] = guardado;
    }
  }
  function aoAbrirJanela(...argumentos) {
    const original = abrirOriginal;
    const evento = argumentos[0];
    let raiz = argumentos[RAIZ];
    let titulo = argumentos[TITULO];
    const tamanho = argumentos[TAMANHO];
    let posicao = argumentos[POSICAO];
    if (evento && evento.ctrlKey) {
      return original.apply(this, argumentos);
    }
    if (ehCockpitInicial(raiz, titulo, argumentos[URL_DA_TELA])) return void 0;
    medirArea();
    if (ehTelaDoMenu(raiz, argumentos[PAI], argumentos[ID])) {
      if (tamanhoDeTela(tamanho)) {
        argumentos[TAMANHO] = "full";
        argumentos[TAMANHO_MINIMO] = false;
        argumentos[POSICAO] = "topleft";
        argumentos[COM_MOLDURA] = false;
        posicao = "topleft";
        if (!titulo) titulo = entradaDaRaiz(raiz)?.nome ?? "";
      } else {
        argumentos[RAIZ] = window.divIdRootAberto?.();
        raiz = argumentos[RAIZ];
      }
    }
    if (deveOcuparAArea(tamanho, posicao)) {
      argumentos[TAMANHO] = "full";
    }
    if (posicao === "topleft" && raiz) {
      fecharJanelasSoltas();
      const resultado = abrirSemTamanhoGuardado(this, argumentos);
      lembrarAba(String(raiz), titulo ? String(titulo) : String(raiz));
      return resultado;
    }
    return original.apply(this, argumentos);
  }
  function ficarNaFrenteDoAbrirJanela() {
    abrirOriginal = window.abrirJanela ?? null;
    window.abrirJanela = aoAbrirJanela;
  }
  function ficarNaFrenteDaRaizAberta() {
    window.closeLastBtn = false;
    const raizAbertaOriginal = window.divIdRootAberto;
    if (typeof raizAbertaOriginal !== "function") return;
    window.divIdRootAberto = function() {
      if (estado.visivel != null) return estado.visivel;
      const raiz = raizAbertaOriginal.apply(this);
      if (indiceDaAba(String(raiz)) >= 0) return "fx-inicio-" + Date.now();
      return raiz;
    };
  }

  // src/shell/telas.ts
  var PACOTE = { js: "/fx/telas.js", css: "/fx/telas.css" };
  var NOVA = ".ui-dialog-content > [data-fx-tela]:not([data-fx-montada])";
  var FALHA_DE_CARGA = "Não foi possível carregar a tela. Atualize a página (F5) e abra de novo.";
  var carga = null;
  var montadas = /* @__PURE__ */ new Set();
  var origens = /* @__PURE__ */ new Map();
  var pedidas = /* @__PURE__ */ new Map();
  var fichas = 0;
  function carregar() {
    carga ?? (carga = new Promise((pronto, falhou) => {
      const folha = document.createElement("link");
      folha.rel = "stylesheet";
      folha.href = PACOTE.css;
      document.head.appendChild(folha);
      const script = document.createElement("script");
      script.src = PACOTE.js;
      script.onload = () => window.fxTelas ? pronto(window.fxTelas) : falhou(new Error(FALHA_DE_CARGA));
      script.onerror = () => falhou(new Error(FALHA_DE_CARGA));
      document.head.appendChild(script);
    }));
    return carga;
  }
  function raizDe(no) {
    const conteudo = no.closest(".ui-dialog-content");
    const raiz = conteudo && window.jQuery ? window.jQuery(conteudo).data("janelaIdRoot") : null;
    return typeof raiz === "string" ? raiz : null;
  }
  function telasDaRaiz(raiz) {
    return [...montadas].filter((no) => no.isConnected && raizDe(no) === raiz);
  }
  var desktop = {
    abrirFicha(no, chave, titulo) {
      const rota = no.getAttribute("data-fx-tela") ?? "";
      const pedida = chave === "" ? void 0 : pedidas.get(rota + "?" + chave);
      if (pedida && indiceDaAba(pedida) >= 0) {
        mostrarAba(pedida);
        for (const outra of telasDaRaiz(pedida)) window.fxTelas?.retomar(outra);
        return;
      }
      for (const outra of montadas) {
        const raiz2 = raizDe(outra);
        if (chave === "" || !raiz2 || !outra.isConnected) continue;
        if (outra.getAttribute("data-fx-tela") === rota && outra.getAttribute("data-fx-ficha") === chave) {
          mostrarAba(raiz2);
          window.fxTelas?.retomar(outra);
          return;
        }
      }
      fichas += 1;
      const raiz = "fx-ficha-" + fichas;
      const origem = raizDe(no);
      if (origem) origens.set(raiz, origem);
      if (chave !== "") pedidas.set(rota + "?" + chave, raiz);
      window.abrirJanela(
        false,
        raiz,
        "",
        raiz + "-tela",
        titulo,
        ".: " + titulo + " :.",
        rota + "ficha/" + (chave ? "?acaoId=" + encodeURIComponent(chave) : ""),
        "",
        "full",
        false,
        "topleft",
        false
      );
    },
    identificar(no, chave, titulo) {
      no.setAttribute("data-fx-ficha", chave);
      const aba = estado.abas[indiceDaAba(raizDe(no))];
      if (!aba || aba.titulo === titulo) return;
      aba.titulo = titulo;
      desenharFaixa();
    },
    fechar(no) {
      const raiz = raizDe(no);
      if (raiz) fecharTela(raiz, true);
    }
  };
  function abasAlteradas() {
    return estado.abas.filter((aba) => telasDaRaiz(aba.raiz).some((no) => window.fxTelas?.alterada(no)));
  }
  function fecharTela(raiz, decidido = false) {
    if (raiz == null) return;
    if (!decidido) {
      const seguram = telasDaRaiz(raiz).filter((no) => window.fxTelas?.seguraFechamento(no));
      if (seguram.length) {
        mostrarAba(raiz);
        return;
      }
    }
    const origem = origens.get(raiz);
    origens.delete(raiz);
    fecharAba(raiz);
    if (!origem || indiceDaAba(origem) < 0) return;
    mostrarAba(origem);
    for (const no of telasDaRaiz(origem)) window.fxTelas?.retomar(no);
  }
  function montarTelas() {
    for (const no of montadas) {
      if (no.isConnected) continue;
      montadas.delete(no);
      window.fxTelas?.desmontar(no);
    }
    const novas = Array.from(document.querySelectorAll(NOVA));
    if (!novas.length) return;
    for (const no of novas) no.setAttribute("data-fx-montada", "");
    carregar().then(
      (telas) => {
        for (const no of novas) {
          if (!no.isConnected) continue;
          montadas.add(no);
          telas.montar(no, desktop);
        }
      },
      (erro) => {
        carga = null;
        for (const no of novas) no.textContent = erro instanceof Error ? erro.message : FALHA_DE_CARGA;
      }
    );
  }

  // src/shell/miolo.ts
  var AVISO_DO_FILTRO = "Por favor, utilize o filtro.";
  function htmlVazio(nomeIcone, titulo, texto, limpar) {
    return '<div data-fx-vazio role="status"><span data-fx-vazio-icone>' + icone(nomeIcone, 22) + "</span><p data-fx-vazio-titulo>" + escapar(titulo) + "</p>" + (texto ? "<p data-fx-vazio-texto>" + escapar(texto) + "</p>" : "") + (limpar ? '<button type="button" data-fx-vazio-limpar>' + icone("fechar", 14) + "Limpar filtro</button>" : "") + "</div>";
  }
  function pintarVazios() {
    const avisos = document.querySelectorAll(".ui-dialog .gridMsgFiltre:not([data-fx-vazio-pronto])");
    for (const aviso of Array.from(avisos)) {
      const texto = umaLinha(aviso.textContent);
      aviso.setAttribute("data-fx-vazio-pronto", "");
      aviso.innerHTML = texto === AVISO_DO_FILTRO ? htmlVazio(
        "funil",
        "Utilize o filtro",
        "Preencha um campo do filtro e clique em Filtrar para ver os registros.",
        false
      ) : htmlVazio("funil", texto, "", false);
    }
    const tabelas = document.querySelectorAll(
      ".ui-dialog .divToScroll > table.grid"
    );
    for (const tabela of Array.from(tabelas)) {
      const vazia = !!tabela.tHead && tabela.tBodies.length > 0 && !tabela.querySelector("tbody tr");
      const proximo = tabela.nextElementSibling;
      const temVazio = !!proximo && proximo.hasAttribute("data-fx-vazio");
      if (vazia && !temVazio) {
        const painel = tabela.closest(".ui-tabs-panel, .ui-dialog-content");
        const comFiltro = !!(painel && painel.querySelector(".gridFiltro .limparFiltro"));
        tabela.insertAdjacentHTML(
          "afterend",
          htmlVazio(
            "buscaVazia",
            "Nenhum registro encontrado",
            comFiltro ? "Nenhum registro atende ao filtro. Ajuste os campos ou limpe o filtro." : "Ainda não há registro para mostrar.",
            comFiltro
          )
        );
      } else if (!vazia && proximo && temVazio) {
        proximo.remove();
      }
    }
  }
  function limparFiltroDoVazio(botao) {
    const painel = botao.closest(".ui-tabs-panel, .ui-dialog-content");
    painel?.querySelector(".gridFiltro .limparFiltro")?.click();
  }
  var regua = null;
  function larguraDoTexto(texto, fonte) {
    if (!regua) {
      const canvas = document.createElement("canvas");
      regua = canvas.getContext ? canvas.getContext("2d") : null;
      if (!regua) return 0;
    }
    regua.font = fonte;
    return regua.measureText(texto).width;
  }
  function medirRotulos(filtro2) {
    const titulos = filtro2.querySelectorAll(".campoFiltro > .tituloFiltro");
    const primeiro = titulos[0];
    if (!primeiro) return;
    filtro2.setAttribute("data-fx-rotulo", "");
    const estilo = window.getComputedStyle(primeiro);
    const fonte = estilo.fontWeight + " " + estilo.fontSize + " " + estilo.fontFamily;
    const teto = parseFloat(estilo.fontSize) * 11;
    let maior = 0;
    for (const titulo of Array.from(titulos)) {
      const texto = umaLinha(titulo.textContent);
      const largura = larguraDoTexto(texto, fonte);
      if (!largura) return;
      if (largura > teto && !titulo.title) titulo.title = texto;
      if (largura > maior) maior = largura;
    }
    filtro2.style.setProperty("--fx-rotulo", Math.ceil(Math.min(maior, teto)) + 2 + "px");
  }
  var CAMPOS_PRINCIPAIS = 6;
  function campoPreenchido(campo) {
    return Array.from(campo.querySelectorAll(".formInput")).some(
      (entrada) => entrada.classList.contains("amarela")
    );
  }
  function recolherObrigatorio(filtro2, botao) {
    if (filtro2.hasAttribute("data-fx-principais")) return;
    filtro2.setAttribute("data-fx-principais", "");
    if (!botao.classList.contains("botaoOculto")) return;
    if (!botao.classList.contains("ui-icon-plusthick")) return;
    const campos = filtro2.querySelectorAll(".campoFiltro");
    if (filtro2.querySelector(".campoFiltro.filtroOculto")) return;
    for (const campo of Array.from(campos).slice(CAMPOS_PRINCIPAIS)) {
      if (campoPreenchido(campo)) continue;
      campo.classList.add("filtroOculto");
      campo.style.display = "none";
    }
  }
  function arrumarFiltros() {
    const filtros = document.querySelectorAll(".ui-dialog .gridFiltro");
    for (const filtro2 of Array.from(filtros)) {
      if (!filtro2.hasAttribute("data-fx-rotulo")) medirRotulos(filtro2);
      const botao = filtro2.querySelector(".ocultarExibirFiltros");
      if (!botao) continue;
      recolherObrigatorio(filtro2, botao);
      const ocultos = filtro2.querySelectorAll(".campoFiltro.filtroOculto");
      if (botao.getAttribute("data-fx-ocultos") !== String(ocultos.length)) {
        botao.setAttribute("data-fx-ocultos", String(ocultos.length));
      }
      if (!botao.classList.contains("ui-icon-plusthick")) continue;
      for (const oculto of Array.from(ocultos)) {
        if (oculto.style.display && oculto.style.display !== "none") {
          oculto.style.display = "none";
        }
      }
    }
  }
  function marcarObrigatorios(raiz) {
    const rotulos = raiz.querySelectorAll(".form-rotulo:not([data-fx-obrigatorio])");
    for (const rotulo of Array.from(rotulos)) {
      rotulo.setAttribute("data-fx-obrigatorio", "");
      const texto = rotulo.firstChild;
      if (!texto || texto.nodeType !== Node.TEXT_NODE || !/^\s*\*\s/.test(texto.nodeValue ?? "")) {
        continue;
      }
      const marca = document.createElement("span");
      marca.className = "fx-asterisco";
      marca.textContent = "*";
      texto.nodeValue = (texto.nodeValue ?? "").replace(/^\s*\*/, "");
      rotulo.insertBefore(marca, texto);
    }
  }
  function marcarAsteriscos() {
    for (const formulario of Array.from(document.querySelectorAll(".ui-dialog .formFormulario"))) {
      marcarObrigatorios(formulario);
    }
  }
  var ENVIO_DO_FORMULARIO = /Form\w*_?btn$/i;
  function botaoDeEnvio(rodape) {
    const botoes = rodape.querySelectorAll(".buttonsRight button[type=submit][id]");
    for (const botao of Array.from(botoes)) {
      if (botao.hasAttribute("botaoid")) continue;
      if (ENVIO_DO_FORMULARIO.test(botao.id)) return botao;
    }
    return null;
  }
  function trocarEnviarPorGravar(botao) {
    const andar = document.createTreeWalker(botao, NodeFilter.SHOW_TEXT, null);
    let texto;
    while (texto = andar.nextNode()) {
      const valor = texto.nodeValue ?? "";
      if (valor.trim() === "Enviar") texto.nodeValue = valor.replace("Enviar", "Gravar");
    }
  }
  function criarCancelar(rodape) {
    const janela = rodape.closest(".ui-dialog");
    const fechar = janela && janela.querySelector(".ui-dialog-titlebar-close");
    if (!fechar) return null;
    const botao = document.createElement("button");
    botao.type = "button";
    botao.className = "btnFechar fx-cancelar";
    botao.textContent = "Cancelar";
    botao.addEventListener("click", (evento) => {
      evento.preventDefault();
      fechar.click();
    });
    const jq2 = window.jQuery;
    if (jq2 && typeof jq2.fn.button === "function") jq2(botao).button();
    return botao;
  }
  function arrumarRodape(rodape) {
    const envio = botaoDeEnvio(rodape);
    if (!envio) return;
    rodape.classList.add("fx-rodape");
    envio.classList.add("fx-gravar");
    trocarEnviarPorGravar(envio);
    const cancelar = rodape.querySelector(".btnFechar") || criarCancelar(rodape);
    if (cancelar && envio.previousElementSibling !== cancelar) {
      envio.parentNode?.insertBefore(cancelar, envio);
    }
    const meio = rodape.querySelector(".buttonsMiddle");
    if (meio && !meio.children.length) meio.classList.add("fx-vazio");
    const pai = rodape.parentElement;
    if (!pai) return;
    pai.classList.add("fx-com-rodape");
    if (pai.classList.contains("content") && pai.parentElement) {
      pai.parentElement.classList.add("fx-com-rodape");
    }
  }
  function arrumarRodapes() {
    for (const rodape of Array.from(document.querySelectorAll(".ui-dialog .buttonsBottom"))) {
      arrumarRodape(rodape);
    }
  }
  function arrumar() {
    arrumarFiltros();
    pintarVazios();
    marcarAsteriscos();
    arrumarRodapes();
    montarTelas();
  }
  function observarMiolo() {
    if (typeof MutationObserver !== "function") return;
    let agendado = false;
    const adiar = window.requestAnimationFrame || window.setTimeout;
    new MutationObserver(() => {
      if (agendado) return;
      agendado = true;
      adiar.call(window, () => {
        agendado = false;
        arrumar();
      });
    }).observe(document.body, { childList: true, subtree: true });
    arrumar();
  }

  // src/shell/pergunta.ts
  var aoConfirmar = null;
  var focoDeAntes = null;
  function perguntaAberta() {
    return document.getElementById("fx-pergunta") !== null;
  }
  function fecharPergunta() {
    const camada = document.getElementById("fx-pergunta");
    if (!camada) return;
    camada.remove();
    aoConfirmar = null;
    if (focoDeAntes instanceof HTMLElement && focoDeAntes.isConnected) focoDeAntes.focus();
    focoDeAntes = null;
  }
  var BOTAO = "tw:h-8 tw:rounded-md tw:border tw:border-solid tw:bg-paper tw:px-3 tw:font-medium tw:outline-none tw:focus-visible:shadow-foco";
  function perguntar(pergunta) {
    fecharPergunta();
    focoDeAntes = document.activeElement;
    aoConfirmar = pergunta.aoConfirmar;
    const camada = document.createElement("div");
    camada.id = "fx-pergunta";
    camada.innerHTML = '<div data-fx-pergunta-fundo class="tw:fixed tw:inset-0 tw:z-200000 tw:bg-side/40"></div><div role="alertdialog" aria-modal="true" aria-labelledby="fx-pergunta-titulo" aria-describedby="fx-pergunta-texto" class="tw:fixed tw:top-1/2 tw:left-1/2 tw:z-200001 tw:flex tw:w-[min(440px,calc(100%-32px))] tw:-translate-x-1/2 tw:-translate-y-1/2 tw:flex-col tw:gap-3 tw:rounded-xl tw:border tw:border-solid tw:border-line tw:bg-paper tw:p-4 tw:font-sans tw:text-cromado tw:text-ink tw:shadow-flutuante"><h2 id="fx-pergunta-titulo" class="tw:m-0 tw:text-cromado-titulo tw:font-semibold">' + escapar(pergunta.titulo) + '</h2><div id="fx-pergunta-texto" class="tw:flex tw:flex-col tw:gap-2"><p class="tw:m-0 tw:text-muted">' + escapar(pergunta.texto) + '</p><ul class="tw:m-0 tw:max-h-40 tw:list-none tw:overflow-auto tw:rounded-md tw:border tw:border-solid tw:border-line tw:bg-header tw:p-0">' + pergunta.itens.map(
      (item) => '<li class="tw:truncate tw:border-0 tw:border-b tw:border-solid tw:border-grid-line tw:px-2.5 tw:py-1.5 tw:font-medium tw:last:border-b-0">' + escapar(item) + "</li>"
    ).join("") + '</ul></div><div class="tw:flex tw:justify-end tw:gap-1.5"><button type="button" data-fx-pergunta-voltar class="' + BOTAO + ' tw:border-line-strong tw:text-ink tw:hover:bg-hover">Voltar</button><button type="button" data-fx-pergunta-confirmar class="' + BOTAO + ' tw:border-danger-line tw:text-danger tw:hover:bg-danger-soft">' + escapar(pergunta.confirmar) + "</button></div></div>";
    document.body.appendChild(camada);
    camada.querySelector("[data-fx-pergunta-fundo]")?.addEventListener("click", fecharPergunta);
    camada.querySelector("[data-fx-pergunta-voltar]")?.addEventListener("click", fecharPergunta);
    camada.querySelector("[data-fx-pergunta-confirmar]")?.addEventListener("click", () => {
      const seguir = aoConfirmar;
      fecharPergunta();
      seguir?.();
    });
    camada.querySelector("[data-fx-pergunta-voltar]")?.focus();
  }
  function andarNaPergunta(paraTras) {
    const botoes = Array.from(document.querySelectorAll("#fx-pergunta button"));
    if (!botoes.length) return;
    const atual = botoes.indexOf(document.activeElement);
    const proximo = (atual + (paraTras ? -1 : 1) + botoes.length) % botoes.length;
    botoes[proximo]?.focus();
  }

  // src/shell/teclado.ts
  function consumir(evento) {
    evento.preventDefault();
    evento.stopPropagation();
  }
  function aoTecla(evento) {
    if (perguntaAberta()) {
      if (evento.key === "Escape") {
        consumir(evento);
        fecharPergunta();
      } else if (evento.key === "Tab") {
        consumir(evento);
        andarNaPergunta(evento.shiftKey);
      } else {
        evento.stopPropagation();
      }
      return;
    }
    const ctrlK = evento.ctrlKey && !evento.metaKey && !evento.altKey && !evento.shiftKey && evento.key && evento.key.toLowerCase() === "k";
    if (ctrlK) {
      if (!document.getElementById("fx-shell")) return;
      consumir(evento);
      alternarPaleta();
      return;
    }
    if (estado.pop && evento.key === "Escape") {
      consumir(evento);
      fecharPops();
      return;
    }
    if (!paletaAberta()) return;
    if (evento.key === "Escape") {
      consumir(evento);
      fecharPaleta();
      return;
    }
    if (evento.key === "ArrowDown" || evento.key === "ArrowUp") {
      consumir(evento);
      moverDestaque(evento.key === "ArrowDown" ? 1 : -1);
      return;
    }
    if (evento.key === "Enter") {
      consumir(evento);
      escolherDestaque();
    }
  }
  var ATALHOS_DO_MENU = [
    "Alt+M",
    "Alt+C",
    "Alt+V",
    "Alt+E",
    "Alt+F",
    "Alt+L",
    "Alt+X",
    "Alt+B",
    "Alt+G",
    "Alt+T",
    "Alt+O",
    "Alt+S"
  ];
  function tirarAtalhosDoMenu() {
    const atalhos = window.shortcut;
    if (!atalhos || typeof atalhos.remove !== "function") return;
    for (const atalho of ATALHOS_DO_MENU) atalhos.remove(atalho);
  }
  function daTelaEmReact(evento) {
    const alvo2 = evento.target;
    return alvo2 instanceof Element && alvo2.closest("[data-fx-react]") !== null;
  }
  function cercar(atalho) {
    if (atalho.fxCercado) return;
    const original = atalho.callback;
    const cercado = function(evento) {
      if (daTelaEmReact(evento)) return void 0;
      return original.call(this, evento);
    };
    atalho.target.removeEventListener(atalho.event, original, false);
    atalho.target.addEventListener(atalho.event, cercado, false);
    atalho.callback = cercado;
    atalho.fxCercado = true;
  }
  function cercarAtalhosDoHardness() {
    const atalhos = window.shortcut;
    if (!atalhos || !atalhos.all_shortcuts) return;
    for (const atalho of Object.values(atalhos.all_shortcuts)) cercar(atalho);
    const registrar = atalhos.add;
    if (atalhos.fxCercado || typeof registrar !== "function") return;
    atalhos.add = function(nome, funcao, opcoes) {
      registrar.call(this, nome, funcao, opcoes);
      const registrado = this.all_shortcuts?.[nome.toLowerCase()];
      if (registrado) cercar(registrado);
    };
    atalhos.fxCercado = true;
  }
  var TECLAS_DO_MENU = ["Up", "Down", "Left", "Right", "Enter", "Esc"];
  function tirarTeclasDoMenu() {
    const original = window.eventosTeclado;
    if (typeof original !== "function") return;
    if (original.fxSemMenu) return;
    const semMenu = function(...argumentos) {
      if (TECLAS_DO_MENU.includes(argumentos[0])) {
        const aberto = document.querySelector("#topoMenu #barra li a.hover");
        if (aberto && window.jQuery) {
          window.jQuery("#topoMenu #barra li a.hover").trigger("mouseout");
        }
      }
      return original.apply(this, argumentos);
    };
    semMenu.fxSemMenu = true;
    window.eventosTeclado = semMenu;
  }

  // src/shell/troca.ts
  function atualizarNomes(html) {
    if (!html) return;
    const metaNova = html.match(/name="fx-empresa-nome"\s+content="([^"]*)"/);
    if (metaNova) {
      const meta = document.querySelector('meta[name="fx-empresa-nome"]');
      if (meta) meta.setAttribute("content", decodificar(metaNova[1] ?? ""));
    }
    const curto = html.match(/nomeEmpresaAbreviado'\s*:\s*'([^']*)'/);
    if (curto && window.g) window.g.nomeEmpresaAbreviado = decodificar(curto[1] ?? "");
  }
  function depoisDaTroca(html) {
    atualizarNomes(html);
    estado.abas = [];
    estado.visivel = null;
    fecharJanelasSoltas();
    desenharFaixa();
    atualizarMenu();
    estado.pop = null;
    redesenharAcesso();
    medirArea();
  }
  function trocar(selectId, nomeDaTroca, id) {
    const select2 = document.getElementById(selectId);
    const troca = window[nomeDaTroca];
    const jq2 = window.jQuery;
    if (!select2 || typeof troca !== "function" || !jq2) {
      fecharPops();
      return;
    }
    if (String(select2.value) === String(id)) {
      fecharPops();
      return;
    }
    const alteradas = abasAlteradas();
    if (!alteradas.length) {
      executar(select2, nomeDaTroca, id);
      return;
    }
    fecharPops();
    const deEmpresa = nomeDaTroca === "changeEmpresaAtual";
    perguntar({
      titulo: "Há alterações não gravadas",
      texto: "Trocar de " + (deEmpresa ? "empresa" : "usuário") + " fecha todas as abas. O que não foi gravado " + (alteradas.length === 1 ? "nesta aba" : "nestas abas") + " se perde:",
      itens: alteradas.map((aba) => aba.titulo),
      confirmar: "Descartar e trocar",
      aoConfirmar: () => executar(select2, nomeDaTroca, id)
    });
  }
  function executar(select2, nomeDaTroca, id) {
    const troca = window[nomeDaTroca];
    const jq2 = window.jQuery;
    if (typeof troca !== "function" || !jq2) return;
    select2.value = String(id);
    const ajax = jq2.ajax;
    jq2.ajax = function(...argumentos) {
      const opcoes = argumentos[0];
      if (opcoes && typeof opcoes.success === "function") {
        const sucesso = opcoes.success;
        opcoes.success = function(...resposta) {
          const resultado = sucesso.apply(this, resposta);
          depoisDaTroca(typeof resposta[0] === "string" ? resposta[0] : "");
          return resultado;
        };
      }
      jq2.ajax = ajax;
      return ajax.apply(this, argumentos);
    };
    try {
      troca(select2);
    } finally {
      jq2.ajax = ajax;
    }
  }

  // src/shell.ts
  function tirarNuvemESelos() {
    document.querySelector("#topo .lojaApp")?.remove();
    const footer = document.getElementById("footer");
    if (!footer) return;
    for (const span of Array.from(footer.querySelectorAll("span")).reverse()) {
      const texto = span.textContent || "";
      if (texto.includes("Modo IDE") || texto.includes("Editando App")) span.remove();
    }
  }
  function htmlShell() {
    return '<aside class="tw:flex tw:min-h-0 tw:min-w-0 tw:flex-col tw:overflow-hidden tw:bg-side tw:text-side-ink"><div data-fx-marca class="tw:relative tw:flex tw:h-13 tw:shrink-0 tw:items-center tw:gap-2.5 tw:border-b tw:border-white/10 tw:px-3"><img data-fx-logo src="/fx/fixar-branca.png" alt="Fixar Industrial" width="48" height="24" class="tw:block tw:h-6 tw:w-12 tw:shrink-0"><p data-fx-rotulo class="tw:m-0 tw:min-w-0 tw:flex-1 tw:truncate tw:text-cromado-titulo tw:font-semibold tw:text-white">FX ERP</p></div><nav id="fx-menu" aria-label="Menu" class="tw:min-h-0 tw:flex-1 tw:overflow-y-auto tw:overflow-x-hidden tw:pb-4">' + htmlMenu() + '</nav></aside><div class="tw:grid tw:min-h-0 tw:min-w-0 tw:grid-rows-[52px_40px_minmax(0,1fr)]"><header class="tw:flex tw:min-w-0 tw:items-center tw:gap-2 tw:border-b tw:border-line tw:bg-paper tw:pl-2 tw:pr-3"><button type="button" data-fx-recolher class="tw:grid tw:size-8 tw:shrink-0 tw:place-items-center tw:rounded-md tw:text-muted tw:hover:bg-black/5 tw:hover:text-ink">' + icone("painel", 18) + '</button><span aria-hidden="true" class="tw:h-4 tw:w-px tw:shrink-0 tw:bg-line"></span><div id="fx-empresa" class="tw:flex tw:min-w-0 tw:flex-1 tw:items-center"></div><button type="button" data-fx-pesquisar class="tw:flex tw:h-8 tw:w-56 tw:shrink-0 tw:items-center tw:gap-2 tw:rounded-md tw:border tw:border-solid tw:border-line tw:bg-header tw:px-2.5 tw:text-muted tw:hover:border-scroll-handle tw:hover:text-ink" aria-label="Pesquisar o menu">' + icone("lupa", 15, "tw:shrink-0") + '<span class="tw:flex-1 tw:text-left">Pesquisar…</span><kbd data-fx-tecla>Ctrl K</kbd></button><button type="button" data-fx-apps hidden class="tw:grid tw:size-8 tw:shrink-0 tw:place-items-center tw:rounded-md tw:text-muted tw:hover:bg-black/5 tw:hover:text-ink" aria-label="Apps" title="Apps" aria-haspopup="menu" aria-expanded="false">' + icone("grade", 18) + '</button><button type="button" data-fx-sino class="tw:relative tw:grid tw:size-8 tw:shrink-0 tw:place-items-center tw:rounded-md tw:text-muted tw:hover:bg-black/5 tw:hover:text-ink" aria-label="Alertas" aria-haspopup="dialog" aria-expanded="false">' + icone("sino", 18) + '<span data-fx-sino-contagem hidden aria-hidden="true" class="tw:pointer-events-none tw:absolute tw:top-0.5 tw:right-0.5 tw:min-w-3.5 tw:rounded-full tw:bg-accent tw:px-0.5 tw:text-center tw:text-[10px] tw:font-semibold tw:leading-3.5 tw:text-white"></span></button><div id="fx-avatar" class="tw:relative tw:shrink-0"></div></header><div id="fx-faixa" role="tablist" aria-label="Telas abertas" class="tw:flex tw:min-w-0 tw:items-center tw:gap-1 tw:overflow-x-auto tw:bg-canvas tw:px-2"></div><div id="fx-area" class="tw:min-h-0 tw:min-w-0"></div></div>';
  }
  function alternarRecolhida() {
    estado.recolhida = !estado.recolhida;
    gravarPreferencia("fx-sidebar", estado.recolhida ? "recolhida" : "");
    fecharPops();
    aplicarRecolhida();
    window.dispatchEvent(new Event("resize"));
  }
  function alvo(evento, seletor) {
    return evento.target.closest(seletor);
  }
  function aoClicarNoShell(evento) {
    if (alvo(evento, "[data-fx-recolher]")) {
      evento.preventDefault();
      alternarRecolhida();
      return;
    }
    const grupo = alvo(evento, "[data-fx-grupo-titulo]");
    if (grupo) {
      evento.preventDefault();
      const chave = grupo.getAttribute("data-fx-grupo-titulo") ?? "";
      if (estado.recolhida) {
        alternarGrupoNoPop(chave);
        return;
      }
      fecharPops();
      alternarGrupo(chave);
      return;
    }
    if (alvo(evento, "[data-fx-inicio]")) {
      evento.preventDefault();
      irParaInicio();
      return;
    }
    if (alvo(evento, "[data-fx-apps]")) {
      evento.preventDefault();
      alternarPop("apps");
      return;
    }
    if (alvo(evento, "[data-fx-sino]")) {
      evento.preventDefault();
      alternarSino();
      return;
    }
    if (alvo(evento, "[data-fx-empresa]")) {
      evento.preventDefault();
      alternarPop("empresa");
      return;
    }
    if (alvo(evento, "[data-fx-trocar]")) {
      evento.preventDefault();
      alternarPop("troca");
      return;
    }
    if (alvo(evento, "[data-fx-avatar]")) {
      evento.preventDefault();
      alternarPop("avatar");
    }
  }
  function aoClicarNoDocumento(evento) {
    const limparVazio = alvo(evento, "[data-fx-vazio-limpar]");
    if (limparVazio) {
      evento.preventDefault();
      limparFiltroDoVazio(limparVazio);
      return;
    }
    const empresa = alvo(evento, "[data-fx-empresa-item]");
    if (empresa) {
      evento.preventDefault();
      trocar("selecionaEmpresa", "changeEmpresaAtual", empresa.getAttribute("data-fx-empresa-item"));
      return;
    }
    const usuario = alvo(evento, "[data-fx-usuario-item]");
    if (usuario) {
      evento.preventDefault();
      trocar("selecionaUsuario", "changeUsuarioAtual", usuario.getAttribute("data-fx-usuario-item"));
      return;
    }
    if (alvo(evento, "[data-fx-sair]")) {
      evento.preventDefault();
      window.location.href = "/logout";
      return;
    }
    const densidade = alvo(evento, "[data-fx-pop] [data-fx-passo]");
    if (densidade) {
      evento.preventDefault();
      const escolhido = densidade.getAttribute("data-fx-passo");
      if ((escolhido === "12" || escolhido === "13" || escolhido === "14") && escolhido !== passoAtual() && typeof window.alterarTamanhoFonte === "function") {
        window.alterarTamanhoFonte(escolhido);
      }
      fecharPops();
      return;
    }
    if (!estado.pop) return;
    if (alvo(evento, "[data-fx-pop] [data-fx-item]")) {
      fecharPops();
      return;
    }
    if (alvo(
      evento,
      "[data-fx-pop], [data-fx-empresa], [data-fx-avatar], [data-fx-trocar], [data-fx-sino], [data-fx-apps], [data-fx-grupo-titulo], #messageAlert, .ui-datepicker"
    )) {
      return;
    }
    fecharPops();
  }
  function ligarFaixa(faixa) {
    faixa.addEventListener("click", (evento) => {
      const fechar = alvo(evento, "[data-fx-fechar]");
      if (fechar) {
        evento.preventDefault();
        fecharTela(fechar.getAttribute("data-fx-fechar"));
        return;
      }
      const aba = alvo(evento, "[data-fx-aba]");
      if (!aba) return;
      mostrarAba(aba.getAttribute("data-fx-aba"));
    });
    faixa.addEventListener("dragstart", (evento) => {
      if (alvo(evento, "[data-fx-fechar]")) {
        evento.preventDefault();
        return;
      }
      const aba = alvo(evento, "[data-fx-aba]");
      if (!aba) return;
      estado.arrastando = aba.getAttribute("data-fx-aba");
      const dados = evento.dataTransfer;
      dados.effectAllowed = "move";
      dados.setData("text/plain", estado.arrastando ?? "");
    });
    faixa.addEventListener("dragover", (evento) => {
      if (!estado.arrastando) return;
      if (!alvo(evento, "[data-fx-aba]")) return;
      evento.preventDefault();
      evento.dataTransfer.dropEffect = "move";
    });
    faixa.addEventListener("drop", (evento) => {
      const aba = alvo(evento, "[data-fx-aba]");
      if (!aba || !estado.arrastando) return;
      evento.preventDefault();
      soltarAba(aba.getAttribute("data-fx-aba"));
    });
    faixa.addEventListener("dragend", () => {
      estado.arrastando = null;
    });
    faixa.addEventListener(
      "wheel",
      (evento) => {
        if (evento.deltaX || !evento.deltaY) return;
        if (faixa.scrollWidth <= faixa.clientWidth) return;
        evento.preventDefault();
        faixa.scrollLeft += evento.deltaY;
      },
      { passive: false }
    );
  }
  function montar() {
    if (!document.getElementById("topo") || !document.getElementById("desktop")) return;
    tirarNuvemESelos();
    if (document.getElementById("fx-shell")) return;
    if (window.g && String(window.g.oneWindow) === "1") return;
    const shell = document.createElement("div");
    shell.id = "fx-shell";
    shell.className = "tw:fixed tw:inset-0 tw:grid tw:h-dvh tw:bg-canvas tw:font-sans tw:text-cromado tw:text-ink";
    shell.innerHTML = htmlShell();
    document.body.appendChild(shell);
    aplicarRecolhida();
    observarContagem();
    document.getElementById("messageAlert")?.addEventListener("click", aoClicarNoPainel);
    redesenharAcesso();
    shell.addEventListener("click", aoClicarNoShell);
    document.addEventListener("click", aoClicarNoDocumento);
    shell.querySelector("[data-fx-pesquisar]")?.addEventListener("click", aoPesquisar);
    document.addEventListener("keydown", aoTecla, true);
    tirarAtalhosDoMenu();
    tirarTeclasDoMenu();
    cercarAtalhosDoHardness();
    window.setTimeout(tirarAtalhosDoMenu, 0);
    ligarFaixa(document.getElementById("fx-faixa"));
    ficarNaFrenteDaRaizAberta();
    window.fixDesktopSize = medirArea;
    medirArea();
    window.addEventListener("resize", () => {
      medirArea();
      fecharPops();
      aplicarMiolo();
    });
    montarTrabalho();
    atualizarTrabalho();
    observarMiolo();
    ficarNaFrenteDoAbrirJanela();
  }
  function iniciar() {
    if (typeof window.abrirJanela !== "function" || !window.jQuery) {
      window.setTimeout(iniciar, 30);
      return;
    }
    montar();
  }
  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", iniciar);
  } else {
    iniciar();
  }
})();
