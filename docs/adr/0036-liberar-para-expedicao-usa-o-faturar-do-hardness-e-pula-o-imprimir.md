---
status: accepted
---

# Liberar para Expedição usa o Faturar do Hardness pela ponte e pula a etapa Imprimir

O botão Faturar do pedido no Hardness (`ven002`) não emite nota: libera o pedido para a expedição. No desktop novo ele se chama **Liberar para Expedição**. As regras dele somam cerca de 1.500 linhas em `VEN002.php` (`faturarPedido`, `verificaCreditoLiberado`, `gerarPedidoTransporte`, `enviarPedidoMatriz`), `VEN001::verificaAlcadaNovo` e `prog/outros/distribuicaoItemPedidoEstoque.php`. A Fixar usa controle de crédito, alçada e venda com estoque da matriz.

Em 13/12/2026, com um vendedor testando o fluxo de vendas na semana seguinte, o Jhon escolheu a ponte: a janela do pedido (`frontend/src/desktop/livres/ven/crm.tsx`) chama as mesmas rotas AJAX do legado na mesma ordem do botão de lá (`validarCamposNFe`, `verificaAlcadaNovo`, `faturarPedido` ou `enviarParaAnalise`, `abortouFaturarPedido`), pelo arquivo `faturar-legado.ts`. As regras ficam iguais às de hoje.

O Jhon também decidiu tirar a etapa Imprimir da expedição: qualquer etapa pode imprimir o pedido, e imprimir deixa de ser obrigatório. O Faturar do legado deixa o pedido no `statusInicialPedido` da empresa (1, Imprimir, na Fixar). Logo depois, o comando `separar` do `ven/crm` (`backend/prog/ven/crm/Separacao.php`) faz o que a impressão autenticada fazia (`EST002::ImprimirPedidoUsuarioAutenticado`): reprocessa a reserva de estoque dos itens (`Fx\Dominio\Estoque\Reserva`, de `CAD002::processaEstoquePedidos`), recusa sem estoque e passa o pedido a 2 (Separação), ou a 10 ou 3 conforme `desabilitarSeparacao` e `desabilitarConferencia`.

## Considered Options

- Portar as regras do Faturar para o framework agora. De 3 a 5 dias, e a expedição e a NF-e não chegariam ao teste da semana.
- Mudar a C031 `statusInicialPedido` para 2. É dado da produção, e o reprocessamento de estoque e quem imprimiu não seriam gravados.

## Consequences

- Pedido que vai para análise de crédito (status 6) volta pelo Hardness ao `statusInicialPedido`, Imprimir. A janela do pedido mostra **Enviar para separação** para o pedido parado em 1, e a expedição nova trata o 1 como Separação.
- O usuário que libera fica como quem imprimiu (`T005_Usuario_Pecas`, `T005_C007_Id_Separou`), como na impressão autenticada.
- `faturar-legado.ts` sai quando o `faturarPedido` migrar. Até lá, uma mudança nas rotas do `ven002` vinda da publicação do fornecedor pode quebrar o botão.
