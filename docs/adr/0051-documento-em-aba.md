---
status: accepted
---

# Documento da janela livre em aba própria

Esta é a fase 5 da bancada (ADR 0047). Jhon decidiu que o documento abre em aba. Na bancada, o documento das telas com janela livre deixa de abrir numa janela por cima da lista e passa a abrir numa aba própria, no centro. Isso vale para o orçamento e o pedido do C.R.M., os documentos das análises, o título a receber e a pagar, a conta do caixa, o limite de crédito e as condições de pagamento. O Ir para (`PED 595236`), o número em link na grade e o Incluir seguem o mesmo caminho.

- O shell ganhou `abrirDocumento(no, chave, titulo, aba)`. Ele cria a aba com um nó `data-fx-tela` + `data-fx-ficha` + `data-fx-em-aba` montado no próprio navegador, sem pedir HTML ao servidor. O mesmo documento já aberto volta para a frente.
- O pacote das telas monta `DocumentoNaAba`: é o mesmo desenho da janela livre, dentro de `JanelaNaAbaProvider`. Ali, a `Janela` de fora vira a própria aba (`JanelaComoAba`): título, miolo e rodapé ocupam a área, sem véu e sem limite de largura. As janelas que o desenho abre por cima (histórico, lupa, pedido dentro do título) continuam modais, presas à aba.
- A aba leva o título do documento ("Pedido Nº 595236") e acompanha quando ele muda, como na inclusão que ganha número. Esc e o x da aba perguntam antes de descartar alteração não gravada. Fechar volta para a lista, que se atualiza.

Os desenhos (`livres/`) não mudaram. O `crm.tsx` não foi quebrado em centro, inspetor e painel como o plano previa. O ganho que o Jhon pediu (documento em aba, largura toda) veio sem mexer nas 2.400 linhas que o vendedor usa todo dia. A divisão fica para quando houver uma razão própria.

Fora da bancada (o mostruário comum e a outra tela da faixa), segue a janela por cima.

## Considered Options

- Reescrever cada desenho como tela livre de aba. Isso duplicaria código e arriscaria o fluxo do vendedor.
- Uma rota `ficha/` no servidor para o documento. O nó não precisa de nada do servidor, então montá-lo no navegador economiza uma ida à rede.
