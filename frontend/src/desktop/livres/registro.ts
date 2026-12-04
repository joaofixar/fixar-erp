// As telas livres do desktop (docs/adr/0019): a rota da tela no servidor, que vem no nó
// [data-fx-tela], e o arquivo dela em src/desktop/livres/{modulo}/{tela}.tsx. Cada uma é um
// import() próprio: o código dela só chega quando a tela abre (o pedaço telas-*.js).
import type * as React from "react";
import type { Fonte } from "../tela/contrato";
import type { Hospede } from "../tela/hospede";

export type PropsDaTelaLivre = { fonte: Fonte; hospede?: Hospede };

export type CargaDaTelaLivre = () => Promise<{ default: React.ComponentType<PropsDaTelaLivre> }>;

export const TELAS_LIVRES: Record<string, CargaDaTelaLivre> = {
  "/fx/etc/auditoria/": () => import("./etc/auditoria"),
};
