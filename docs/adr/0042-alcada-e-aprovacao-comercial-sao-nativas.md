---
status: accepted
---

# A alçada e a aprovação comercial são nativas

Segunda das seis pontes do fluxo de vendas (ADR 0041). A janela do orçamento conferia a alçada pela rota `verificaAlcadaNovo` do ven001 (`alcada-legado.ts`), ao abrir e a cada mudança, e o Gerar Pedido chamava a mesma rota antes de gerar. O Aprovar das análises de orçamento e de pedido seguia no navegador para o `ven005AprovarOrcamento` e o `ven013AprovarPedido` (`aprovar-legado.ts`, ADR 0038), e a linha do histórico vinha depois, num segundo comando.

Decisão:

- `Fx\Dominio\Vendas\Alcada` faz a conta do `VEN001::verificaAlcadaNovo` (VEN001.php:11531) sem banco: faixas do vendedor e do supervisor da C031 (total, parcelas, prazo médio, portador), frete que pede alçada, desconto contra os limites do supervisor (à vista com 1 parcela e prazo médio até 7 dias), o aprovado que continua enquanto não passa do que foi aprovado e o perfil diretor sempre dentro.
- `AlcadaDoDocumento` lê o orçamento ou o pedido (o desconto é o do `calculaPercentualDesconto*`), grava a liberação (0 dentro, 4 fora), a alçada pedida e o motivo, e aprova (liberação 2, o que foi aprovado e a linha da T178, numa transação; o pedido vai a 14).
- A janela do C.R.M. recebe a alçada já conferida no documento, só leitura (`Documentos::comAlcadaAoVivo`). Quem grava é o Gerar Pedido, que confere de novo e recusa com o motivo.
- O Aprovar das duas análises grava no servidor. Saiu o comando `registrarAprovacao`.

Diferenças de propósito em relação ao legado:

- Limite de desconto vazio vale zero (o legado comparava número com texto e mandava tudo ao diretor).
- O aprovado que mudou lista todas as diferenças, e não só a última.
- O saldo futuro do item do pedido aprovado usa `T006_D009_Id` (o legado usava `T004_D009_Id` e o UPDATE falhava).
- O faturamento automático depois da análise de pedido (`FaturarPedidoAposAnalisePedido`, N na Fixar) não roda: o vendedor libera o pedido.
- Sem desconto o percentual é zero (o legado parava no PHP 8 com `'' * 100`).

A conferência da alçada do pedido no Liberar para Expedição (`faturar-legado.ts`) sai na fatia do Liberar, que usa o mesmo `AlcadaDoDocumento`.

## Considered Options

- Manter a conferência ao vivo como comando separado chamado pelo navegador. Dava uma ida a mais ao servidor e gravava no banco só por abrir a janela.
