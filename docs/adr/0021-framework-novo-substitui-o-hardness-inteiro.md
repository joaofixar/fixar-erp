---
status: accepted
---

# O framework novo substitui o Hardness inteiro, e o domínio é reescrito sem ponte para o legado

O ADR 0001 dizia que um trecho só seria reescrito quando uma mudança da operação não coubesse num ajuste localizado. O rumo agora é outro: o framework novo (`framework/`, `Fx\Framework\`) e as telas do `backend/` tomam o lugar do Hardness inteiro, e o Hardness deixa de ser necessário para operar.

A tela nova não chama código do Hardness. O que ela precisa de domínio (PDF de documento, e-mail, boleto, nota fiscal) nasce como interface no `backend/`, com implementação nova, teste e uma implementação falsa para o teste da tela. Cada interface é escrita quando uma tela migrada precisa dela, não antes. O `framework/` fica só com o que serve a qualquer tela: grade, formulário, gravação, permissão, contrato JSON, comando e entrega de arquivo.

## Considered Options

- Manter o ADR 0001 e chamar as classes do legado (`bibliotecas/classes/*`) por uma ponte genérica, num processo à parte, com uma lista de serviços por nome. A ponte chegou a ser feita e testada contra a Base local (EST004 pela conexão do legado). Foi descartada porque uma porta genérica para o legado tende a ficar para sempre: cada serviço novo entraria nela em vez de ser reescrito, e o Hardness não sairia.
- Reescrever todo o domínio antes de migrar as telas. Atrasa a migração por serviços que nenhuma tela nova pede ainda, e alguns (a carta de correção, por exemplo) a Fixar talvez nem use.

## Consequences

- O que o framework novo ainda puxa do Hardness sai primeiro: o Leitor do legado (ticket 18), o login e a sessão (15), o menu (16) e o shell (17). Com isso, a tela nova roda sem o Hardness.
- As telas migram em lotes (ticket 31) e pelo piloto ven001 (32). O serviço de domínio que uma tela pedir vira uma interface do backend (ticket 34).
- A nota fiscal e o boleto são os últimos, cada um com ticket próprio e teste no ambiente de homologação da SEFAZ e do banco. Até lá, a tela nova só grava na fila `global.Q001`, e o emissor do legado (`scripts/queueNF`) continua rodando num processo próprio, que não depende de tela.
- O esquema do banco continua o do Hardness. Reescrever o framework não refaz as tabelas; mudar o dado é decisão à parte.
- O que não é tela e não depende do motor de tela (rotinas agendadas, REST API, webhooks, MCP, integrações; levantamento no ticket 20) continua como está até que a operação peça outra coisa ou o Hardness seja desligado.
- O isolamento dos ADRs 0001 e 0002 continua: a Base local não emite nota, não registra boleto e não envia e-mail.

Este ADR substitui o ADR 0001 na regra "um trecho só é reescrito quando uma mudança da operação não cabe num ajuste localizado". O restante do ADR 0001 continua.
