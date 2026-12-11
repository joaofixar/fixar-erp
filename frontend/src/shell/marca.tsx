// O traço do shell, o mesmo de shell/icones.ts, dentro do chrome em React.
import type { NomeDeIcone } from "./icones";
import { icone } from "./icones";

export function Marca({ nome, tamanho, className }: { nome: NomeDeIcone; tamanho: number; className?: string }) {
  return <i aria-hidden="true" className={className} dangerouslySetInnerHTML={{ __html: icone(nome, tamanho) }} />;
}
