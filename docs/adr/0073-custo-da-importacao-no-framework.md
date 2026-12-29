---
status: accepted
---

# O custo da importação é calculado no framework

O Hardness calcula a D.I. na rotina `T055_Gravar_Totalizacao`, item por item (`scripts/sql/T055_Gravar_Totalizacao.sql`; as linhas citadas sem arquivo são dela). A Quotation e a PO têm outra conta, em PHP (`calculaCustoProduto`, `IMP004.php:2501` e `IMP005.php:2976`), completada por `T294_Gravar_Totalizacao` e `T296_Gravar_Totalizacao`.

Decisão:

- `Fx\Dominio\Comex\CustoDaImportacao` faz a conta da D.I., sem banco: recebe a D.I., os itens e as despesas e devolve as colunas da T055 por item, a soma por adição e na D.I., e o rateio de cada despesa. Quem chama lê e grava.
- **Os dois modelos calculam.** A spec previa só o modelo 2 (despesas da T168) e o 1 (valores do cabeçalho) para consulta. A cópia da produção indica o contrário: `modeloCalculosDI` está em 1 e a T168 não passou de 3 registros, para perto de 144 D.I. O dono decidiu em 28/12/2026 levar os dois.
- O esperado dos testes saiu da rotina do Hardness, rodada na Base local com D.I. fixas.

## Diferenças de propósito em relação ao Hardness

- **O rateio fecha.** O arredondamento sobra no Hardness (um AFRMM de 417,33 soma 417,34 nos itens). Aqui a sobra vai para quem o arredondamento mais afastou, e as despesas aduaneiras e acessórias não perdem duas casas (linhas 25 e 26).
- **O divisor é a soma de quem recebe.** O Hardness divide pelo VMLE digitado, e uma diferença para a soma dos itens deixa despesa de fora ou a cobra a mais. No peso, divide só pelos itens com frete, mas cobra de todos (linha 124): 1.000,00 viraram 1.609,31. Só o frete do cabeçalho (modelo 1) pula o item sem frete. Com o VMLE igual à soma e todos os itens com frete, o resultado é o mesmo.
- **Alíquota com decimais.** A rotina guarda a alíquota do ICMS com duas casas e calcula 19,5% como 20% (linha 40). Aqui vale a alíquota inteira.
- **Recusa em vez de valor vazio ou zero:** D.I. ou despesa em moeda estrangeira sem cotação, despesa sem base de rateio, rateio pelo peso sem peso, item negativo, item sem alíquota de ICMS (zero vale) e item com cálculo manual, em que a rotina do Hardness falha (linha 530: chama a função do preço com 5 argumentos, e ela pede 18).
- **O preço da nota conta o custo do produto uma vez.** O Hardness soma o custo à base do II, que já o contém (`scripts/sql/T055_Valor_Total_Preco_Nota_Fiscal.sql:4`). O dono decidiu em 29/12/2026 contar uma vez só, sem comparar com uma nota real. A D.I. calculada no Hardness aparece com o cálculo pendente e precisa de Calcular antes de gerar a nota.
- **Despesa por fórmula é recusada**, menos no modelo 2 com o valor confirmado. A fórmula é código PHP guardado no banco, executado com `eval` (`IMP003.php:3438`).
- A entrada no estoque da D.I. já grava o custo final do item no histórico, quando a CFOP atualiza custo. No Hardness, a entrada ia sem custo, e ele só chegava pelo botão Atualizar Custo, na linha da nota.

## O que ficou como no Hardness

- A marca de PIS ou a de COFINS soma nas duas bases (linha 285).
- O AFRMM entra sempre na base do ICMS (linha 365). Se a despesa também estiver marcada para essa base, conta duas vezes.
- No modelo 1, a despesa da T168 entra pelo valor lançado, sem cotação (linha 184).
- No modelo 1, sem nenhum item marcado para frete, o frete do cabeçalho não entra no custo.
- O total da nota da D.I. é o da rotina da nota, nos dois modelos. No Hardness, o modelo 2 gravava o da função `T055_Valor_Total_Nota_Fiscal`, que devolve sempre 0.

## Diferenças da Quotation e da PO, que passam a usar esta conta

- Rateiam sempre sobre o total. Ignoram a base de rateio por adição, o valor confirmado e o câmbio de fechamento.
- Têm bases de PIS e de COFINS separadas.
- Somam PIS, COFINS, IPI e ICMS a pagar no custo sempre. Na D.I. depende das marcas `T075_Somar_*_Custo`, que quem chamar para Quotation e PO manda como S.
- Somam no preço da nota a despesa marcada para isso. A D.I. ignora essa marca.
- Ignoram o acréscimo de impostos do item (`Percentual_Acrescimo_Impostos`), que a D.I. aplica.
- Somam o AFRMM na base do ICMS só se a despesa estiver marcada, uma vez.
- Somam em `Valor_Total_Despesas` toda despesa com alguma marca. A D.I. soma ali só a do tipo Outras.

Não apareceu motivo de negócio para essas diferenças, então vale a conta da D.I., menos no AFRMM: a regra da D.I. contaria a despesa marcada duas vezes, e quem chama passa `afrmmSoMarcado`. As dos impostos no custo, do preço da nota e do total de despesas se conferem nos tickets da PO e da Quotation.

### Conferência na PO (29/12/2026)

A conta do Hardness (`calculaCustoProduto` e `T296_Gravar_Totalizacao`) rodou na Base local com uma PO de dois itens, frete em moeda estrangeira e desembaraço. Bases, impostos e custo final deram o mesmo valor daqui (`imp-po-custo.php`). Depois, 150 POs sorteadas, com todos os tipos de despesa e as marcas de PIS e COFINS iguais: nenhuma diferença acima de 1 centavo. Das três diferenças:

- **Impostos no custo:** iguais. A PO manda as marcas como S e ignora as `T295_Somar_*_Custo`, que o Hardness não mostra (`imp005/tab.php:62`) e só servem à D.I. gerada. A D.I. nasce sem somar IPI e ICMS a pagar, então o custo dela sai menor que o previsto na PO.
- **Preço da nota:** o Hardness soma o custo do produto duas vezes também aqui, e aqui conta uma. A despesa marcada só para o preço da nota não entra, como na D.I.: uma taxa de 50,00 somava 50,00 lá.
- **Total de despesas:** leva só as do tipo Outras. Só aparece na lista de itens, separado por tipo, e não entra em outra conta.

### Na Quotation (29/12/2026)

As telas da Quotation herdam as da PO (`Fx\Dominio\Comex\Compra` troca as tabelas), e o Calcular é o mesmo, com as mesmas diferenças. A conta do Hardness é a mesma função nos dois (`IMP004.php:2501` e `IMP005.php:2976`), então a conferência da PO vale aqui e não foi repetida.
