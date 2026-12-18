// Serasa - Relato (docs/adr/0019): a tela do fin001ContentSerasaRelato. Cada comando do servidor
// (backend/prog/fin/serasa) gera um arquivo do Relato para subir à mão no portal do Serasa; a
// janela do comando pede os campos e entrega o arquivo para baixar.
import { useQuery } from "@tanstack/react-query";
import * as React from "react";
import * as z from "zod/mini";
import { Aviso } from "../../componentes/Aviso";
import { Botao } from "../../componentes/Botao";
import { Carregando } from "../../componentes/Carregando";
import { JanelaDoComando } from "../../tela/JanelaDoComando";
import { Comando, mensagemDe } from "../../tela/contrato";
import type { PropsDaTelaLivre } from "../registro";

const Comandos = z.object({ comandos: z.array(Comando) });

export default function Serasa({ fonte }: PropsDaTelaLivre) {
  const consulta = useQuery({
    queryKey: [fonte.id, "comandos"],
    queryFn: () => {
      if (!fonte.consultar)
        throw new Error("A tela não sabe consultar o servidor.");
      return fonte.consultar("comandos", {}, Comandos);
    },
  });
  const [comando, setComando] = React.useState<Comando | null>(null);
  const comandos = consulta.data?.comandos ?? [];

  return (
    <div
      data-fx-react=""
      className="tw:flex tw:h-full tw:min-h-0 tw:flex-col tw:bg-paper"
    >
      <div className="tw:flex tw:items-center tw:gap-2 tw:border-b tw:border-line tw:bg-header tw:px-3 tw:py-2">
        <p className="tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-muted">
          Arquivos do Relato
        </p>
        {comandos.map((item) => (
          <Botao key={item.nome} onClick={() => setComando(item)}>
            {item.rotulo}
          </Botao>
        ))}
      </div>
      {consulta.isPending ? (
        <Carregando />
      ) : consulta.isError ? (
        <div className="tw:px-3 tw:pt-2">
          <Aviso tom="erro">{mensagemDe(consulta.error)}</Aviso>
        </div>
      ) : (
        <dl className="tw:flex tw:flex-col tw:px-3 tw:py-2">
          {comandos.map((item) => (
            <div
              key={item.nome}
              className="tw:flex tw:gap-3 tw:border-b tw:border-line tw:py-1.5"
            >
              <dt className="tw:w-40 tw:font-medium">{item.rotulo}</dt>
              <dd className="tw:text-muted">{item.descricao}</dd>
            </div>
          ))}
        </dl>
      )}
      <JanelaDoComando
        fonte={fonte}
        chave=""
        comando={comando}
        abaDoArquivo={null}
        aoFechar={() => setComando(null)}
        aoConcluir={() => undefined}
      />
    </div>
  );
}
