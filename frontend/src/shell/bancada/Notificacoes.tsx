// As notificações na bancada (ADR 0060): o painel que o sino do trilho abre, os avisos no canto
// inferior direito e a janela de preferências. O estado e a conversa com o servidor ficam em
// ../notificacoes.ts.
import { Button } from "@ui-sdk/react/button";
import { Dialog, DialogBackdrop, DialogClose, DialogContent, DialogDescription, DialogTitle } from "@ui-sdk/react/dialog";
import { SegmentedControl, SegmentedControlIndicator, SegmentedControlItem } from "@ui-sdk/react/segmented-control";
import { Switch, SwitchThumb } from "@ui-sdk/react/switch";
import { Toast, ToastClose, ToastRegion } from "@ui-sdk/react/toast";
import { CheckCheck, CircleCheck, CircleX, Package, PackageCheck, Settings2, Wallet, X, type LucideIcon } from "lucide-react";
import { useEffect, useState, type ReactNode } from "react";
import { createPortal } from "react-dom";
import { classesDoBotao } from "../../desktop/componentes/Botao";
import { estado, fecharPops } from "../estado";
import {
  abrirPreferencias,
  avisos,
  caixa,
  cancelarAcao,
  carregarLista,
  escolherAba,
  escolherAssunto,
  fecharPreferencias,
  gravarPreferencias,
  grupoDoDia,
  marcarLida,
  marcarTodas,
  pedirPermissaoDoWindows,
  permissaoDoWindows,
  quando,
  rodarAcao,
  sinoAbriu,
  abrirDaNotificacao,
  type Notificacao,
  type PreferenciaDoTipo,
} from "../notificacoes";
import { BotaoDeIcone } from "./comum";

const ICONE: Record<string, LucideIcon> = {
  orcamento_aprovado: CircleCheck,
  pedido_aprovado: CircleCheck,
  orcamento_negado: CircleX,
  pedido_negado: CircleX,
  credito_liberado: Wallet,
  credito_negado: Wallet,
  estoque_chegou: PackageCheck,
  estoque_parcial: Package,
};

const TOM: Record<string, string> = {
  ok: "tw:bg-success-soft tw:text-success",
  ng: "tw:bg-danger-soft tw:text-danger",
  ac: "tw:bg-accent-soft tw:text-accent",
  at: "tw:bg-atencao/10 tw:text-atencao",
  mu: "tw:bg-faixa tw:text-muted",
};

// O botão da notificação: o do desktop, mais baixo, para caber duas ações numa linha.
const BOTAO = " tw:h-6 tw:px-2 tw:text-[12.5px]";

function IconeDaNotificacao({ n }: { n: Notificacao }) {
  const Desenho = ICONE[n.tipo] ?? CircleCheck;
  return (
    <span aria-hidden="true" className={"tw:grid tw:size-[30px] tw:shrink-0 tw:place-items-center tw:rounded-lg " + (TOM[n.tom] ?? TOM.mu)}>
      <Desenho size={16} strokeWidth={1.75} />
    </span>
  );
}

/** Os botões da notificação, ou o andamento da ação que está rodando. */
function Acoes({ n }: { n: Notificacao }) {
  const andamento = caixa.andamento[n.id];
  if (andamento?.fase === "perguntando") {
    return (
      <div data-fx-notificacao-pergunta="" className="tw:mt-2 tw:flex tw:flex-wrap tw:items-center tw:gap-1.5">
        <span className="tw:w-full tw:text-[12.5px] tw:font-medium">{andamento.texto}</span>
        <Button className={classesDoBotao("primario") + BOTAO} onClick={() => void rodarAcao(n, andamento.acao, true)}>
          Confirmar
        </Button>
        <Button className={classesDoBotao("padrao") + BOTAO} onClick={() => cancelarAcao(n.id)}>
          Cancelar
        </Button>
      </div>
    );
  }
  if (andamento?.fase === "rodando") {
    return <p className="tw:m-0 tw:mt-2 tw:text-[12.5px] tw:text-muted">{andamento.acao.rotulo}…</p>;
  }
  if (andamento?.fase === "feito" || andamento?.fase === "erro") {
    const abrir = andamento.abrir;
    return (
      <div className="tw:mt-2 tw:flex tw:flex-wrap tw:items-center tw:gap-1.5">
        <span role={andamento.fase === "erro" ? "alert" : "status"} className={"tw:w-full tw:text-[12.5px] " + (andamento.fase === "erro" ? "tw:text-danger" : "tw:text-success")}>
          {andamento.texto}
        </span>
        {abrir ? (
          <Button className={classesDoBotao("padrao") + BOTAO} onClick={() => void abrirDaNotificacao(n, { rotulo: "Abrir", tipo: "abrir", ir: abrir })}>
            Abrir
          </Button>
        ) : null}
      </div>
    );
  }
  if (!n.acoes.length) return null;
  return (
    <div className="tw:mt-2 tw:flex tw:flex-wrap tw:gap-1.5">
      {n.acoes.map((acao) => (
        <Button
          key={acao.rotulo}
          data-fx-notificacao-acao={acao.nome ?? acao.tipo}
          className={classesDoBotao(acao.principal ? "primario" : "padrao") + BOTAO}
          onClick={() => void rodarAcao(n, acao)}
        >
          {acao.rotulo}
        </Button>
      ))}
    </div>
  );
}

function Item({ n }: { n: Notificacao }) {
  return (
    <li
      data-fx-notificacao={n.id}
      data-lida={n.lida ? "" : undefined}
      className={
        "tw:relative tw:grid tw:grid-cols-[30px_1fr_auto] tw:gap-2.5 tw:border-0 tw:border-b tw:border-solid tw:border-grid-line tw:px-3 tw:py-2.5 " +
        (n.lida ? "" : "tw:bg-accent-soft/55")
      }
    >
      {n.lida ? null : <span aria-label="Não lida" className="tw:absolute tw:top-[19px] tw:left-1 tw:size-1.5 tw:rounded-full tw:bg-accent" />}
      <IconeDaNotificacao n={n} />
      <div className="tw:min-w-0">
        <p className={"tw:m-0 " + (n.lida ? "tw:font-medium tw:text-muted" : "tw:font-semibold")}>{n.titulo}</p>
        {n.detalhe ? <p className="tw:m-0 tw:mt-px tw:text-[12.5px] tw:text-muted">{n.detalhe}</p> : null}
        <Acoes n={n} />
      </div>
      <div className="tw:flex tw:flex-col tw:items-end tw:gap-1">
        <time dateTime={n.criada} className="tw:whitespace-nowrap tw:text-[11.5px] tw:text-muted">
          {quando(n.criada)}
        </time>
        {n.lida ? null : (
          <BotaoDeIcone
            rotulo="Marcar como lida"
            data-fx-notificacao-lida=""
            lado="bottom"
            className="tw:grid tw:size-5 tw:place-items-center tw:rounded tw:text-muted tw:outline-none tw:hover:bg-hover tw:hover:text-ink tw:focus-visible:shadow-foco"
            onClick={() => void marcarLida(n.id)}
          >
            <CheckCheck size={13} aria-hidden="true" />
          </BotaoDeIcone>
        )}
      </div>
    </li>
  );
}

const ICONE_DO_CABECALHO =
  "tw:grid tw:size-7 tw:place-items-center tw:rounded-md tw:text-muted tw:outline-none tw:hover:bg-hover tw:hover:text-ink tw:focus-visible:shadow-foco";

const SEGMENTO =
  "tw:relative tw:z-1 tw:flex tw:h-6 tw:items-center tw:gap-1 tw:rounded-md tw:px-2.5 tw:text-cromado tw:text-muted tw:outline-none tw:data-checked:text-ink tw:data-checked:font-medium tw:focus-visible:shadow-foco";

function Contador({ n }: { n: number }) {
  return n > 0 ? <span className="tw:min-w-[18px] tw:rounded-full tw:bg-accent-soft tw:px-1.5 tw:text-center tw:text-[10.5px] tw:font-semibold tw:leading-4 tw:text-accent">{n > 99 ? "99+" : n}</span> : null;
}

/** O painel do sino, ao lado do trilho, da altura da área. */
export function PainelDoSino() {
  const aberto = estado.pop === "sino";
  useEffect(() => {
    if (aberto) sinoAbriu();
  }, [aberto]);
  if (!aberto) return null;
  const grupos: { dia: string; itens: Notificacao[] }[] = [];
  for (const n of caixa.itens) {
    const dia = grupoDoDia(n.criada);
    const ultimo = grupos[grupos.length - 1];
    if (ultimo && ultimo.dia === dia) ultimo.itens.push(n);
    else grupos.push({ dia, itens: [n] });
  }
  // No body, fora do #fx-shell: o shell é position fixed (um contexto de empilhamento próprio) e
  // a área das telas ficava por cima do painel, qualquer que fosse o z-index.
  return createPortal(
    <section
      id="fx-notificacoes"
      data-fx-notificacoes=""
      data-fx-react=""
      role="dialog"
      aria-label="Notificações"
      className="tw:fixed tw:top-8 tw:bottom-[22px] tw:left-9 tw:z-200002 tw:flex tw:w-[420px] tw:max-w-[calc(100vw-48px)] tw:flex-col tw:font-sans tw:border-0 tw:border-r tw:border-solid tw:border-divisa tw:bg-paper tw:text-cromado tw:text-ink tw:shadow-flutuante"
    >
      <header className="tw:flex tw:items-center tw:gap-1.5 tw:px-3 tw:pt-2.5 tw:pb-1.5">
        <h2 className="tw:m-0 tw:text-cromado-titulo tw:font-semibold">Notificações</h2>
        <div className="tw:ml-auto tw:flex tw:gap-0.5">
          <BotaoDeIcone rotulo="Marcar todas como lidas" className={ICONE_DO_CABECALHO} disabled={caixa.naoLidas === 0} onClick={() => void marcarTodas()}>
            <CheckCheck size={16} aria-hidden="true" />
          </BotaoDeIcone>
          <BotaoDeIcone rotulo="Preferências de notificação" data-fx-preferencias-abrir="" className={ICONE_DO_CABECALHO} onClick={abrirPreferencias}>
            <Settings2 size={16} aria-hidden="true" />
          </BotaoDeIcone>
          <BotaoDeIcone rotulo="Fechar" dica="Fechar (Esc)" className={ICONE_DO_CABECALHO} onClick={fecharPops}>
            <X size={16} aria-hidden="true" />
          </BotaoDeIcone>
        </div>
      </header>
      <div className="tw:flex tw:items-center tw:gap-2 tw:border-0 tw:border-b tw:border-solid tw:border-line tw:px-3 tw:pb-2">
        <SegmentedControl
          aria-label="Quais mostrar"
          value={caixa.aba}
          onValueChange={(valor) => {
            if (valor === "naoLidas" || valor === "todas") escolherAba(valor);
          }}
          className="tw:relative tw:isolate tw:inline-flex tw:items-center tw:gap-0.5 tw:rounded-lg tw:border tw:border-solid tw:border-line tw:bg-canvas tw:p-0.5"
        >
          <SegmentedControlIndicator className="tw:absolute tw:top-(--segmented-control-indicator-top) tw:left-(--segmented-control-indicator-left) tw:h-(--segmented-control-indicator-height) tw:w-(--segmented-control-indicator-width) tw:rounded-md tw:bg-paper tw:shadow-superficie tw:transition-all tw:duration-200 tw:not-data-visible:hidden tw:data-[activation-direction=none]:transition-none" />
          <SegmentedControlItem value="naoLidas" data-fx-aba-notificacoes="naoLidas" className={SEGMENTO}>
            Não lidas <Contador n={caixa.naoLidas} />
          </SegmentedControlItem>
          <SegmentedControlItem value="todas" data-fx-aba-notificacoes="todas" className={SEGMENTO}>
            Todas
          </SegmentedControlItem>
        </SegmentedControl>
      </div>
      {Object.keys(caixa.assuntos).length ? (
        <div role="group" aria-label="Assunto" className="tw:flex tw:flex-wrap tw:gap-1.5 tw:border-0 tw:border-b tw:border-solid tw:border-line tw:px-3 tw:py-2">
          {[["", "Tudo"], ...Object.entries(caixa.assuntos)].map(([chave, nome]) => {
            const escolhido = caixa.assunto === chave;
            return (
              <Button
                key={chave || "tudo"}
                aria-pressed={escolhido}
                data-fx-assunto={chave}
                onClick={() => escolherAssunto(chave ?? "")}
                className={
                  "tw:h-5 tw:rounded-full tw:border tw:border-solid tw:px-2 tw:text-[12px] tw:outline-none tw:focus-visible:shadow-foco " +
                  (escolhido ? "tw:border-accent tw:bg-accent-soft tw:font-medium tw:text-accent" : "tw:border-line tw:bg-paper tw:text-ink tw:hover:bg-hover")
                }
              >
                {nome}
              </Button>
            );
          })}
        </div>
      ) : null}
      <div className="tw:min-h-0 tw:flex-1 tw:overflow-auto">
        {caixa.erro ? (
          <div role="alert" className="tw:flex tw:flex-col tw:items-start tw:gap-2 tw:p-3 tw:text-danger">
            {caixa.erro}
            <Button className={classesDoBotao("padrao") + BOTAO} onClick={() => void carregarLista()}>
              Tentar de novo
            </Button>
          </div>
        ) : null}
        {!caixa.erro && !caixa.carregando && caixa.itens.length === 0 ? (
          <p data-fx-notificacoes-vazio="" className="tw:m-0 tw:p-6 tw:text-center tw:text-muted">
            {caixa.aba === "naoLidas" ? "Nada novo por aqui." : "Nenhuma notificação ainda."}
          </p>
        ) : null}
        {grupos.map((grupo) => (
          <section key={grupo.dia} aria-label={grupo.dia}>
            <h3 className="tw:m-0 tw:px-3 tw:pt-2.5 tw:pb-1 tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-muted">{grupo.dia}</h3>
            <ul className="tw:m-0 tw:list-none tw:p-0">
              {grupo.itens.map((n) => (
                <Item key={n.id} n={n} />
              ))}
            </ul>
          </section>
        ))}
        {caixa.mais && !caixa.carregando ? (
          <div className="tw:p-3 tw:text-center">
            <Button className={classesDoBotao("discreto") + BOTAO} onClick={() => void carregarLista(true)}>
              Ver mais antigas
            </Button>
          </div>
        ) : null}
        {caixa.carregando ? <p className="tw:m-0 tw:p-3 tw:text-center tw:text-muted">Carregando…</p> : null}
      </div>
      <footer className="tw:flex tw:items-center tw:border-0 tw:border-t tw:border-solid tw:border-line tw:px-3 tw:py-2 tw:text-[12px] tw:text-muted">
        Aprovações, crédito e estoque dos seus documentos.
      </footer>
    </section>,
    document.body,
  );
}

/** Os avisos novos, no canto inferior direito (o Toast do UI SDK). Somem em 8 s. */
export function AvisosNaTela() {
  return createPortal(
    <ToastRegion
      toaster={avisos}
      aria-label="Avisos"
      expanded
      data-fx-avisos=""
      data-fx-react=""
      className="tw:fixed tw:font-sans tw:text-cromado tw:text-ink tw:right-3 tw:bottom-8 tw:z-200003 tw:m-0 tw:flex tw:w-[380px] tw:max-w-[calc(100vw-24px)] tw:list-none tw:flex-col tw:gap-2 tw:p-0"
    >
      {(item) => {
        const n = item.data as Notificacao;
        return (
          <Toast
            data-fx-aviso={n.id}
            className="tw:grid tw:grid-cols-[30px_1fr_16px] tw:gap-2.5 tw:rounded-[10px] tw:border tw:border-solid tw:border-line tw:bg-paper tw:p-3 tw:text-cromado tw:text-ink tw:shadow-flutuante tw:transition-opacity tw:duration-200 tw:data-ending-style:opacity-0 tw:data-starting-style:opacity-0"
          >
            <IconeDaNotificacao n={n} />
            <div className="tw:min-w-0">
              <p className="tw:m-0 tw:font-semibold">{n.titulo}</p>
              {n.detalhe ? <p className="tw:m-0 tw:text-[12.5px] tw:text-muted">{n.detalhe}</p> : null}
              <Acoes n={n} />
            </div>
            <ToastClose aria-label="Fechar aviso" className="tw:grid tw:size-4 tw:place-items-center tw:rounded tw:text-muted tw:outline-none tw:hover:text-ink tw:focus-visible:shadow-foco">
              <X size={14} aria-hidden="true" />
            </ToastClose>
          </Toast>
        );
      }}
    </ToastRegion>,
    document.body,
  );
}

function Interruptor({ ligado, rotulo, desligado = false, aoMudar }: { ligado: boolean; rotulo: string; desligado?: boolean; aoMudar: (ligado: boolean) => void }) {
  return (
    <Switch
      aria-label={rotulo}
      checked={ligado}
      disabled={desligado}
      onCheckedChange={(proximo) => aoMudar(Boolean(proximo))}
      className="tw:relative tw:inline-flex tw:h-[17px] tw:w-[30px] tw:shrink-0 tw:rounded-full tw:bg-divisa tw:outline-none tw:transition-colors tw:focus-visible:shadow-foco tw:data-checked:bg-accent tw:data-disabled:opacity-40"
    >
      <SwitchThumb className="tw:absolute tw:top-0.5 tw:left-0.5 tw:size-[13px] tw:rounded-full tw:bg-white tw:shadow-campo tw:transition-transform tw:data-checked:translate-x-[13px]" />
    </Switch>
  );
}

/** Preferências: o aviso na tela e o do Windows, por tipo. O sino recebe sempre. */
export function JanelaDePreferencias() {
  const aberta = caixa.preferenciasAbertas;
  const [escolhas, setEscolhas] = useState<PreferenciaDoTipo[]>([]);
  const [permissao, setPermissao] = useState(permissaoDoWindows());
  useEffect(() => {
    if (aberta && caixa.preferencias) setEscolhas(caixa.preferencias.map((p) => ({ ...p })));
    if (aberta) setPermissao(permissaoDoWindows());
  }, [aberta, caixa.preferencias]);
  const mudar = (tipo: string, campo: "tela" | "windows", valor: boolean) =>
    setEscolhas((atuais) => atuais.map((e) => (e.tipo === tipo ? { ...e, [campo]: valor } : e)));
  const linhas: ReactNode[] = [];
  let assunto = "";
  for (const escolha of escolhas) {
    if (escolha.assunto !== assunto) {
      assunto = escolha.assunto;
      linhas.push(
        <tr key={"g-" + assunto}>
          <td colSpan={4} className="tw:bg-faixa tw:px-3 tw:py-1 tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-muted">
            {assunto}
          </td>
        </tr>,
      );
    }
    linhas.push(
      <tr key={escolha.tipo} data-fx-preferencia={escolha.tipo} className="tw:border-0 tw:border-b tw:border-solid tw:border-grid-line">
        <td className="tw:px-3 tw:py-1.5">{escolha.rotulo}</td>
        <td className="tw:px-3 tw:py-1.5 tw:text-muted">{escolha.quem}</td>
        <td className="tw:px-3 tw:py-1.5 tw:text-center">
          <Interruptor rotulo={escolha.rotulo + ": aviso na tela"} ligado={escolha.tela} aoMudar={(v) => mudar(escolha.tipo, "tela", v)} />
        </td>
        <td className="tw:px-3 tw:py-1.5 tw:text-center">
          <Interruptor rotulo={escolha.rotulo + ": Windows"} ligado={escolha.windows} desligado={permissao === "denied" || permissao === "sem"} aoMudar={(v) => mudar(escolha.tipo, "windows", v)} />
        </td>
      </tr>,
    );
  }
  const querWindows = escolhas.some((e) => e.windows);
  return (
    <Dialog
      open={aberta}
      onOpenChange={(abrir) => {
        if (!abrir) fecharPreferencias();
      }}
    >
      <DialogBackdrop className="tw:fixed tw:inset-0 tw:z-200004 tw:bg-side/30" />
      <DialogContent
        data-fx-preferencias=""
        className="tw:fixed tw:top-1/2 tw:left-1/2 tw:z-200005 tw:m-0 tw:flex tw:max-h-[calc(100vh-48px)] tw:w-[min(720px,calc(100%-32px))] tw:-translate-x-1/2 tw:-translate-y-1/2 tw:flex-col tw:overflow-hidden tw:rounded-xl tw:border tw:border-solid tw:border-line tw:bg-paper tw:font-sans tw:text-cromado tw:text-ink tw:shadow-flutuante tw:outline-none"
      >
        <div className="tw:flex tw:items-center tw:gap-2 tw:border-0 tw:border-b tw:border-solid tw:border-line tw:px-4 tw:py-2.5">
          <Settings2 size={16} aria-hidden="true" />
          <DialogTitle className="tw:m-0 tw:text-cromado-titulo tw:font-semibold">Preferências de notificação</DialogTitle>
          <DialogClose aria-label="Fechar" className={"tw:ml-auto " + ICONE_DO_CABECALHO}>
            <X size={16} aria-hidden="true" />
          </DialogClose>
        </div>
        <DialogDescription className="tw:m-0 tw:px-4 tw:pt-2.5 tw:text-muted">
          Tudo chega ao sino. Aqui você escolhe o que também aparece na tela e no Windows (com o sistema minimizado).
        </DialogDescription>
        <div className="tw:min-h-0 tw:overflow-auto tw:px-1 tw:pt-2">
          {escolhas.length === 0 ? (
            <p className="tw:m-0 tw:p-4 tw:text-muted">Carregando…</p>
          ) : (
            <table className="tw:w-full tw:border-collapse">
              <thead>
                <tr className="tw:border-0 tw:border-b tw:border-solid tw:border-divisa tw:bg-painel tw:text-left">
                  <th className="tw:px-3 tw:py-1.5 tw:font-semibold">Aviso</th>
                  <th className="tw:px-3 tw:py-1.5 tw:font-semibold">Quem recebe</th>
                  <th className="tw:px-3 tw:py-1.5 tw:text-center tw:font-semibold">Na tela</th>
                  <th className="tw:px-3 tw:py-1.5 tw:text-center tw:font-semibold">Windows</th>
                </tr>
              </thead>
              <tbody>{linhas}</tbody>
            </table>
          )}
        </div>
        {querWindows && permissao !== "granted" ? (
          <div className="tw:mx-4 tw:mt-2 tw:flex tw:items-center tw:gap-2 tw:rounded-md tw:border tw:border-solid tw:border-line tw:bg-header tw:px-3 tw:py-2 tw:text-[12.5px]">
            {permissao === "denied"
              ? "O navegador bloqueou as notificações deste site. Libere nas configurações do navegador (cadeado ao lado do endereço)."
              : permissao === "sem"
                ? "Este navegador não mostra notificações do Windows."
                : "Para o aviso do Windows, o navegador precisa da sua permissão."}
            {permissao === "default" ? (
              <Button className={classesDoBotao("padrao") + BOTAO + " tw:ml-auto"} onClick={() => void pedirPermissaoDoWindows().then(setPermissao)}>
                Permitir
              </Button>
            ) : null}
          </div>
        ) : null}
        <div className="tw:flex tw:items-center tw:justify-end tw:gap-2 tw:px-4 tw:py-3">
          {caixa.erroDasPreferencias ? (
            <span role="alert" className="tw:mr-auto tw:text-danger">
              {caixa.erroDasPreferencias}
            </span>
          ) : null}
          <DialogClose className={classesDoBotao("padrao")}>Cancelar</DialogClose>
          <Button
            data-fx-preferencias-gravar=""
            className={classesDoBotao("primario")}
            disabled={caixa.gravandoPreferencias || escolhas.length === 0}
            onClick={() => void gravarPreferencias(escolhas)}
          >
            Gravar
          </Button>
        </div>
      </DialogContent>
    </Dialog>
  );
}
