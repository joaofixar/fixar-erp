// A porta do dia a dia, antes do shell (ADR 0034). Login e senha, a empresa quando há
// mais de uma, e a recusa que a sessão devolve. Esqueci a senha pede o login e dispara
// o envio que já existe. A transação de autorização no endereço segue com a entrada.
import { createRoot } from "react-dom/client";
import { useState, type FormEvent } from "react";
import { Dialog, DialogBackdrop, DialogContent, DialogDescription, DialogTitle } from "@ui-sdk/react/dialog";
import { Field, FieldLabel } from "@ui-sdk/react/field";
import { PasswordInput, PasswordInputControl, PasswordInputToggle } from "@ui-sdk/react/password-input";
import { Aviso, type TomDoAviso } from "./desktop/componentes/Aviso";
import { Botao } from "./desktop/componentes/Botao";
import { Campo, Entrada } from "./desktop/componentes/Campo";
import { Escolha } from "./desktop/componentes/Escolha";
import { CONTROLE_SEM_ALTURA, cx } from "./desktop/classes";
import { Icone } from "./desktop/icones";

type Empresa = { id: number; nome: string };

type Resposta = {
  recusa?: string;
  empresas?: Empresa[];
  destino?: string;
};

const transacao = new URLSearchParams(window.location.search).get("mcp_oauth_tx") ?? "";

// O fundo do sistema com um brilho do acento atrás do cartão. Cor, tema e acento saem dos
// tokens: o porta.php liga data-fx-tema e data-fx-acento antes de pintar, pela escolha que a
// pessoa fez no shell (localStorage fx-tema e fx-acento).
const FUNDO =
  "tw:flex tw:min-h-dvh tw:flex-col tw:items-center tw:justify-center tw:gap-4.5 tw:bg-canvas tw:px-5 tw:py-8 " +
  "tw:bg-[radial-gradient(circle_at_50%_38%,color-mix(in_srgb,var(--tw-color-accent)_10%,transparent),transparent_45%)]";

const CARTAO =
  "login-card tw:flex tw:w-full tw:max-w-(--tw-container-cartao) tw:flex-col tw:gap-3.5 tw:rounded-lg tw:border tw:border-line tw:bg-paper tw:p-6 tw:shadow-superficie " +
  "tw:[&_label]:text-cromado tw:[&_label]:font-semibold tw:[&_label]:text-ink " +
  "tw:[&_input]:h-controle tw:**:[[role=combobox]]:h-controle";

/** O hexágono do FX ERP (o mesmo do favicon), na cor do acento. */
function MarcaFx() {
  return (
    <svg viewBox="0 0 64 64" aria-hidden="true" className="tw:size-8 tw:shrink-0">
      <polygon className="tw:fill-accent" points="32,0.5 59.3,16.3 59.3,47.8 32,63.5 4.7,47.8 4.7,16.3" />
      <g className="tw:fill-on-accent">
        <polygon points="14,19 30,19 30,25 21,25 21,29.5 28.5,29.5 28.5,35.5 21,35.5 21,45 14,45" />
        <polygon points="31,19 38,19 51,45 44,45" />
        <polygon points="44,19 51,19 38,45 31,45" />
      </g>
    </svg>
  );
}

const CAMPO = cx(CONTROLE_SEM_ALTURA, "tw:h-controle");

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

  function abrirEsqueci() {
    setLoginEsqueci((atual) => (atual === "" ? login : atual));
    setAvisoEsqueci("");
    setEsqueci(true);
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
    <main className={FUNDO}>
      <section className={CARTAO} aria-labelledby="porta-titulo">
        <div className="tw:flex tw:items-center tw:gap-2.5 tw:border-b tw:border-line tw:pb-3.5">
          <MarcaFx />
          <div>
            <p className="tw:m-0 tw:text-[15px] tw:leading-5 tw:font-bold tw:text-ink">FX ERP</p>
            <p className="tw:m-0 tw:text-cromado tw:text-muted">Fixar Industrial</p>
          </div>
        </div>
        <header>
          <h1 id="porta-titulo" className="tw:m-0 tw:text-[18px] tw:leading-6 tw:font-semibold tw:text-ink">
            Entrar
          </h1>
          <p className="tw:m-0 tw:text-cromado tw:text-muted">Acesse com o seu usuário.</p>
        </header>
        <form id="form-login" className="tw:flex tw:flex-col tw:gap-3 tw:[&_button[type=submit]]:h-controle tw:[&_button[type=submit]]:w-full" onSubmit={entrar}>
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
              placeholder="Seu usuário"
              autoComplete="username"
              autoFocus
              className="tw:h-controle"
              onChange={(evento) => {
                setLogin(evento.target.value);
                setEmpresas(null);
                setEmpresa("");
                setErroEmpresa("");
              }}
            />
          </Campo>
          <Field name="senha" className="tw:flex tw:min-w-0 tw:flex-col tw:gap-0.5">
            <div className="tw:flex tw:items-baseline tw:justify-between tw:gap-2">
              <FieldLabel className="tw:text-cromado tw:font-semibold tw:text-ink">Senha</FieldLabel>
              <button
                type="button"
                className="tw:cursor-pointer tw:border-0 tw:bg-transparent tw:p-0 tw:text-cromado tw:font-medium tw:text-accent tw:underline-offset-3 tw:hover:underline tw:focus-visible:shadow-foco tw:focus-visible:outline-none"
                onClick={abrirEsqueci}
              >
                Esqueceu a senha?
              </button>
            </div>
            <PasswordInput
              value={senha}
              onValueChange={setSenha}
              visible={senhaVisivel}
              onVisibleChange={setSenhaVisivel}
              name="senha"
              autoComplete="current-password"
              className="tw:relative tw:flex tw:w-full"
            >
              <PasswordInputControl id="login-password" placeholder="Sua senha" className={cx(CAMPO, "tw:pr-9")} />
              <PasswordInputToggle
                id="ver-senha"
                aria-label={senhaVisivel ? "Esconder a senha" : "Mostrar a senha"}
                className="tw:absolute tw:inset-y-0 tw:right-0 tw:grid tw:w-9 tw:cursor-pointer tw:place-items-center tw:border-0 tw:bg-transparent tw:p-0 tw:text-muted tw:hover:text-ink tw:focus-visible:shadow-foco tw:focus-visible:outline-none"
              >
                <Icone nome={senhaVisivel ? "olho-fechado" : "olho"} />
              </PasswordInputToggle>
            </PasswordInput>
          </Field>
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
          <Botao variante="primario" type="submit" disabled={enviando} aria-busy={enviando || undefined}>
            {enviando ? "Entrando…" : "Entrar"}
          </Botao>
        </form>
      </section>
      <p className="tw:text-cromado tw:text-muted">© Fixar Industrial {new Date().getFullYear()}</p>
      <Dialog open={esqueci} onOpenChange={(aberta) => { if (!aberta) setEsqueci(false); }}>
        <DialogBackdrop className="tw:fixed tw:inset-0 tw:z-2 tw:bg-ink/45 tw:backdrop-blur-[3px]" />
        <DialogContent
          inline
          className="tw:fixed tw:top-1/2 tw:left-1/2 tw:z-3 tw:w-[min(100%-2rem,var(--tw-container-cartao))] tw:-translate-x-1/2 tw:-translate-y-1/2 tw:rounded-lg tw:bg-paper tw:p-6 tw:shadow-flutuante tw:outline-none"
        >
          <p className="tw:mb-1.5 tw:text-[11px] tw:leading-4 tw:font-bold tw:tracking-[0.09em] tw:text-muted tw:uppercase">
            Acesso ao sistema
          </p>
          <DialogTitle id="esqueci-titulo" className="tw:text-[18px] tw:leading-6 tw:font-semibold tw:text-ink">
            Recuperação de senha
          </DialogTitle>
          <DialogDescription className="tw:mt-1.5 tw:text-cromado tw:text-muted">
            Informe seu login para receber as instruções de redefinição de senha.
          </DialogDescription>
          <form className="tw:mt-4 tw:flex tw:flex-col tw:gap-3.5" onSubmit={enviarLink}>
            <Campo rotulo="Login" nome="login-esqueci">
              <Entrada
                id="esqueci-login"
                name="login"
                value={loginEsqueci}
                placeholder="Login"
                autoComplete="username"
                autoFocus
                className="tw:h-controle"
                onChange={(evento) => setLoginEsqueci(evento.target.value)}
              />
            </Campo>
            {avisoEsqueci && <Aviso tom={tomEsqueci}>{avisoEsqueci}</Aviso>}
            <div className="tw:flex tw:justify-end tw:gap-2">
              <Botao type="button" onClick={() => setEsqueci(false)}>
                Fechar
              </Botao>
              <Botao variante="primario" type="submit" disabled={enviandoLink} aria-busy={enviandoLink || undefined}>
                {enviandoLink ? "Enviando…" : "Enviar"}
              </Botao>
            </div>
          </form>
        </DialogContent>
      </Dialog>
    </main>
  );
}

const no = document.getElementById("porta");
if (no) createRoot(no).render(<Porta />);
