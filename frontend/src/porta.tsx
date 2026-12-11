// A porta do dia a dia, antes do shell (ADR 0034). Login e senha, a empresa quando há
// mais de uma, e a recusa que a sessão devolve. Esqueci a senha pede o login e dispara
// o envio que já existe. A transação de autorização no endereço segue com a entrada.
import { createRoot } from "react-dom/client";
import { useState, type FormEvent } from "react";
import { Aviso, type TomDoAviso } from "./desktop/componentes/Aviso";
import { Botao } from "./desktop/componentes/Botao";
import { Campo, Entrada } from "./desktop/componentes/Campo";
import { Escolha } from "./desktop/componentes/Escolha";

type Empresa = { id: number; nome: string };

type Resposta = {
  recusa?: string;
  empresas?: Empresa[];
  destino?: string;
};

const transacao = new URLSearchParams(window.location.search).get("mcp_oauth_tx") ?? "";

function Porta() {
  const [login, setLogin] = useState("");
  const [senha, setSenha] = useState("");
  const [senhaVisivel, setSenhaVisivel] = useState(false);
  const [empresas, setEmpresas] = useState<Empresa[] | null>(null);
  const [empresa, setEmpresa] = useState("");
  const [recusa, setRecusa] = useState("");
  const [erroEmpresa, setErroEmpresa] = useState("");
  const [enviando, setEnviando] = useState(false);
  const [enviandoLink, setEnviandoLink] = useState(false);
  const [esqueci, setEsqueci] = useState(false);
  const [loginEsqueci, setLoginEsqueci] = useState("");
  const [avisoEsqueci, setAvisoEsqueci] = useState("");
  const [tomEsqueci, setTomEsqueci] = useState<TomDoAviso>("erro");

  async function entrar(evento: FormEvent) {
    evento.preventDefault();
    setRecusa("");
    setErroEmpresa("");
    if (empresas && empresas.length > 1 && empresa === "") {
      setErroEmpresa("Selecione a empresa.");
      return;
    }
    setEnviando(true);
    const corpo: { login: string; senha: string; empresa?: number; transacao?: string } = { login, senha };
    if (empresas && empresas.length > 1 && empresa !== "") corpo.empresa = Number(empresa);
    if (transacao !== "") corpo.transacao = transacao;
    let dados: Resposta;
    try {
      const resposta = await fetch("/fx/entrar.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(corpo),
      });
      dados = (await resposta.json()) as Resposta;
    } catch {
      setRecusa("Não foi possível entrar.");
      setEnviando(false);
      return;
    }
    setEnviando(false);
    if (dados.recusa) {
      setRecusa(dados.recusa);
      return;
    }
    if (dados.empresas && dados.empresas.length > 1) {
      setEmpresas(dados.empresas);
      setEmpresa("");
      return;
    }
    if (dados.destino) window.location.assign(dados.destino);
  }

  async function enviarLink(evento: FormEvent) {
    evento.preventDefault();
    setAvisoEsqueci("");
    setEnviandoLink(true);
    let dados: { code?: boolean; data?: string };
    try {
      const resposta = await fetch("/login/esqueci_senha.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: new URLSearchParams({ login: loginEsqueci }),
      });
      dados = (await resposta.json()) as { code?: boolean; data?: string };
    } catch {
      setTomEsqueci("erro");
      setAvisoEsqueci("Não foi possível enviar.");
      setEnviandoLink(false);
      return;
    }
    setEnviandoLink(false);
    setTomEsqueci(dados.code ? "sucesso" : "erro");
    setAvisoEsqueci(dados.data || "Não foi possível enviar.");
  }

  return (
    <main className="tw:flex tw:min-h-dvh tw:items-center tw:justify-center tw:bg-canvas tw:p-4">
      <section
        className="login-card tw:flex tw:w-full tw:max-w-[var(--tw-container-cartao)] tw:flex-col tw:gap-3 tw:rounded-cartao tw:border tw:border-line tw:bg-paper tw:p-cartao tw:shadow-superficie"
        aria-labelledby="porta-titulo"
      >
        <img
          className="login-logo tw:h-10 tw:w-auto tw:self-start"
          src="/login/fixar.png"
          alt="Fixar Industrial"
        />
        <h1 id="porta-titulo" className="tw:text-ficha-titulo tw:font-semibold tw:text-ink">
          Entrar
        </h1>
        <form id="form-login" className="tw:flex tw:flex-col tw:gap-3" onSubmit={entrar}>
          {recusa && (
            <div id="login-erro">
              <Aviso tom="erro">{recusa}</Aviso>
            </div>
          )}
          <Campo rotulo="Usuário" nome="login">
            <Entrada
              id="login-user"
              name="login"
              value={login}
              autoComplete="username"
              autoFocus
              onChange={(evento) => {
                setLogin(evento.target.value);
                setEmpresas(null);
                setEmpresa("");
                setErroEmpresa("");
              }}
            />
          </Campo>
          <Campo rotulo="Senha" nome="senha">
            <div className="tw:flex tw:items-center tw:gap-1">
              <Entrada
                id="login-password"
                name="senha"
                type={senhaVisivel ? "text" : "password"}
                className="tw:min-w-0 tw:flex-1"
                value={senha}
                autoComplete="current-password"
                onChange={(evento) => setSenha(evento.target.value)}
              />
              <Botao
                id="ver-senha"
                type="button"
                variante="discreto"
                aria-pressed={senhaVisivel}
                aria-label={senhaVisivel ? "Esconder a senha" : "Mostrar a senha"}
                onClick={() => setSenhaVisivel((visivel) => !visivel)}
              >
                {senhaVisivel ? "Esconder" : "Mostrar"}
              </Botao>
            </div>
          </Campo>
          {empresas && empresas.length > 1 && (
            <Campo rotulo="Empresa" nome="empresa" erro={erroEmpresa || undefined} obrigatorio>
              <Escolha
                name="empresa"
                placeholder="Empresa"
                opcoes={empresas.map((item) => ({ valor: String(item.id), rotulo: item.nome }))}
                aoMudar={(valor) => {
                  setEmpresa(valor);
                  setErroEmpresa("");
                }}
              />
            </Campo>
          )}
          <Botao
            variante="primario"
            type="submit"
            disabled={enviando}
            aria-busy={enviando || undefined}
            className="tw:w-full"
          >
            {enviando ? "Entrando…" : "Entrar"}
          </Botao>
        </form>
        <Botao type="button" variante="discreto" onClick={() => setEsqueci(true)}>
          Esqueci a senha
        </Botao>
        {esqueci && (
          <form className="tw:flex tw:flex-col tw:gap-3" onSubmit={enviarLink}>
            <Campo rotulo="Login" nome="login-esqueci">
              <Entrada
                id="esqueci-login"
                name="login"
                value={loginEsqueci}
                autoComplete="username"
                onChange={(evento) => setLoginEsqueci(evento.target.value)}
              />
            </Campo>
            {avisoEsqueci && <Aviso tom={tomEsqueci}>{avisoEsqueci}</Aviso>}
            <Botao
              variante="padrao"
              type="submit"
              disabled={enviandoLink}
              aria-busy={enviandoLink || undefined}
            >
              {enviandoLink ? "Enviando…" : "Enviar"}
            </Botao>
          </form>
        )}
      </section>
    </main>
  );
}

const no = document.getElementById("porta");
if (no) createRoot(no).render(<Porta />);
