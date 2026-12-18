// A janela da Análise de Crédito (backend/prog/fin/analisecredito): na fila, o pedido na janela do
// C.R.M., só para leitura; na aba Notas, a linha abre o cliente na janela do limite (fin/limites),
// que a tela responde pela consulta "cliente" e pelo Alterar limite.
import * as React from "react";
import type { PropsDaJanelaLivre } from "../registro";

const Pedido = React.lazy(() => import("../ven/crm").then((m) => ({ default: m.JanelaDaAnaliseDePedido })));
const Cliente = React.lazy(() => import("./limites"));

export default function JanelaDaAnaliseDeCredito(props: PropsDaJanelaLivre) {
  return props.aba === "notas" ? <Cliente {...props} /> : <Pedido {...props} />;
}
