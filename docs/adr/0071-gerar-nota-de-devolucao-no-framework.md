---
status: accepted
---

# Gerar a nota de devolução no framework

A Nota de Devolução (DEV) abria no Hardness, e o botão do RMA novo só conferia. As duas telas têm as mesmas duas abas (`ven003/tab.php:304-318`): devolver itens de nota emitida (`VEN003::gerarNotaTransporte`, VEN003.php:14431) ou de nota recebida (`VEN003::gerarDevolucaoNotaRecebida`, VEN003.php:17822).

Decisão:

- `Fx\Dominio\Fiscal\GeracaoDaDevolucao::gerar` faz a NF-e (finalidade 4) das duas origens numa transação só: trava a empresa e os itens, copia os impostos na proporção devolvida, guarda a chave e o número do item de origem (T008A), totaliza pelas rotinas do banco, zera a quantidade marcada e, na emitida, grava o último número. A recebida nasce sem número, salvo a C031 `inserirNumeroNFeAoGerarNFeDevolucao`.
- As telas são as do RMA. `ven/devolucaoemitidas` e `ven/devolucaorecebidas` herdam delas e trocam só a permissão (C029 179).
- A nota nasce aberta, como no Hardness. Estoque, títulos e transmissão só mexem na finalização (`VEN003::finalizarNf`), que na época continuava em Notas Fiscais, no sistema antigo. Desde 28/12/2026 a tela nova de Notas Fiscais finaliza e transmite.
- Desde 28/12/2026 o `XmlDaNota` monta na devolução a referência por item (`DFeReferenciado`) e o IPI devolvido (`impostoDevol`), com as recusas do Hardness (`nfe4.class.php:4722-4816`), também para a devolução que o Hardness gera. A referência por item só existe no esquema PL_010, que passa a valer para essa nota mesmo sem a Reforma ligada na empresa. O emissor do Hardness fica só com a referência por item das notas de crédito e débito.
- O desconto da origem é rateado nos itens da devolução: a rotina do item roda de novo depois de o desconto entrar no cabeçalho. O Hardness declara esse rateio (`VEN003.php:15251` e `18301`), mas chama a rotina antes, e o XML saía com o desconto só no total. O `XmlDaNota` também recusa a devolução cujo total não bate com a soma dos itens.

## Diferenças do Hardness

- `T008_Codigo_CFOP` e `T008_Flag_Entrada_Saida` são os da CFOP de devolução do item. O Hardness gravava os da CFOP de venda quando nenhuma era escolhida, mas o XML dele lia a CFOP pelo `T008_D006_Id` (`nfe4.class.php:1725`), que é a de devolução: a nota autorizada sai igual. CST, PIS, COFINS e modalidade do ST continuam vindo de onde ele tirava.
- O destinatário vazio é o da nota de origem. Na emitida, o Hardness obrigava a escolher.
- O destino do item vem da venda, em vez de ser perguntado.
- As travas da NF-e da ADR 0044 (CNPJ da última nota e base da empresa) valem também aqui, quando a nota sai numerada.
- O telefone do cliente sai na recebida. No Hardness saía vazio, por uma variável errada.

## Consequences

Fica de fora, recusado com aviso para gerar pelo sistema antigo: origem em cupom fiscal ou NFC-e, CFOP que não é de devolução, e a configuração que recalcula alíquotas ou peso. Também não vieram frete e despesas, outros modelos e finalidades, outra empresa emitente, a regra de CFOP e a integração com o WMS.
