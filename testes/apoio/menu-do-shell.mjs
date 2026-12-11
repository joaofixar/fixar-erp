// O shell lê o menu em GET /fx/menu. Os testes que montam a página do Hardness
// continuam descrevendo o menu no #barra; este apoio traduz isso para o JSON da rota.

function umaLinha(texto) {
  return String(texto || "").replace(/\s+/g, " ").trim();
}

/** O mesmo menu que o #barra descreve, no formato de /fx/menu. */
export function menuDaBarra(document) {
  const barra = document.querySelector("#barra");
  const grupos = [];
  if (!barra) return { grupos };
  for (const grupo of barra.children) {
    if (grupo.id === "menuInicio" || grupo.id === "menuSair") continue;
    const titulo = grupo.querySelector(":scope > a");
    const lista = grupo.querySelector(":scope > ul.menu");
    if (!titulo || !lista) continue;
    const entradas = [];
    for (const linha of lista.children) {
      const ancora = linha.querySelector("a");
      if (!ancora) continue;
      const acao = ancora.getAttribute("onclick");
      if (!acao) continue;
      entradas.push({ nome: umaLinha(ancora.textContent), acao });
    }
    if (entradas.length) grupos.push({ nome: umaLinha(titulo.textContent), entradas });
  }
  return { grupos };
}

/** Responde /fx/menu com o menu dado, ou com o do #barra. As outras rotas não respondem. */
export function instalarMenu(window, menu) {
  const documento = window.document;
  window.fetch = (url) => {
    const endereco = String(url);
    if (endereco === "/fx/menu" || endereco.endsWith("/fx/menu")) {
      return Promise.resolve({
        ok: true,
        json: () => Promise.resolve(menu ?? menuDaBarra(documento)),
      });
    }
    return Promise.resolve({
      ok: false,
      text: () => Promise.resolve(""),
    });
  };
}

export function esperarMenu(window) {
  return new Promise((resolve, reject) => {
    const inicio = Date.now();
    const ver = () => {
      if (window.document.querySelector('[data-fx-menu="pronto"]')) {
        resolve();
        return;
      }
      if (Date.now() - inicio > 2000) {
        reject(new Error("o menu não ficou pronto"));
        return;
      }
      setTimeout(ver, 10);
    };
    ver();
  });
}

export async function esperarItem(window, nome) {
  await esperarMenu(window);
  const item = [...window.document.querySelectorAll("#fx-menu [data-fx-item]")].find((botao) => {
    const rotulo = botao.querySelector("[data-fx-rotulo]");
    return umaLinha(rotulo ? rotulo.textContent : botao.textContent) === nome;
  });
  if (!item) throw new Error("não achei o item " + nome);
  return item;
}
