---
status: accepted
---

# O custo da importação é calculado no framework

O Hardness calcula a D.I. na rotina `T055_Gravar_Totalizacao`, item por item. A Quotation e a PO têm outra conta, em PHP (`IMP004::calculaCustoProduto`, `IMP005::calculaCustoProduto`), completada por `T294_Gravar_Totalizacao` e `T296_Gravar_Totalizacao`.

Decisão:

- `Fx\Dominio\Comex\CustoDaImportacao` faz a conta da D.I., sem banco: recebe a D.I., os itens e as despesas e devolve as colunas da T055 por item, a soma por adição e na D.I., e o rateio de cada despesa. Quem chama lê e grava.
- **Os dois modelos calculam.** A spec previa só o modelo 2 (despesas da T168) e o 1 (valores do cabeçalho) para consulta. A cópia da produção indica o contrário: `modeloCalculosDI` está em 1 e a T168 não passou de 3 registros, para perto de 144 D.I. O dono decidiu em 28/12/2026 levar os dois.
- O esperado dos testes saiu da rotina do Hardness, rodada na Base local com D.I. fixas.

## Diferenças de propósito em relação ao Hardness

- **O rateio fecha.** O arredondamento sobra no Hardness (um AFRMM de 417,33 soma 417,34 nos itens). Aqui a sobra vai para quem o arredondamento mais afastou, e as despesas aduaneiras e acessórias não perdem duas casas.
- **O divisor é a soma de quem recebe.** O Hardness divide pelo VMLE digitado, e uma diferença para a soma dos itens deixa despesa de fora ou a cobra a mais. No peso, divide só pelos itens com frete, mas cobra de todos: 1.000,00 viraram 1.609,31. Só o frete do cabeçalho (modelo 1) pula o item sem frete. Com o VMLE igual à soma e todos os itens com frete, o resultado é o mesmo.
- **Alíquota com decimais.** A rotina guarda a alíquota do ICMS com duas casas e calcula 19,5% como 20%. Aqui vale a alíquota inteira.
- **Recusa em vez de valor vazio ou zero:** D.I. ou despesa em moeda estrangeira sem cotação, despesa sem base de rateio, rateio pelo peso sem peso e item com cálculo manual, em que a rotina do Hardness falha.
- **Despesa por fórmula é recusada** enquanto não tiver o valor confirmado. A fórmula é código PHP guardado no banco, executado com `eval`.

## O que ficou como no Hardness

- A marca de PIS ou a de COFINS soma nas duas bases.
- O AFRMM entra sempre na base do ICMS. Se a despesa também estiver marcada para essa base, conta duas vezes.
- No modelo 1, a despesa da T168 entra pelo valor lançado, sem cotação.
- O preço da nota soma o custo do produto duas vezes, porque ele já está na base do II. A conferir antes de gerar a nota da D.I.

## Diferenças da Quotation e da PO, que passam a usar esta conta

- Rateiam sempre sobre o total. Ignoram a base de rateio por adição, o valor confirmado e o câmbio de fechamento.
- Têm bases de PIS e de COFINS separadas.
- Somam PIS, COFINS, IPI e ICMS a pagar no custo sempre. Na D.I. depende das marcas `T075_Somar_*_Custo`, que quem chamar para Quotation e PO manda como S.
- Somam no preço da nota a despesa marcada para isso. A D.I. ignora essa marca.

Não apareceu motivo de negócio para as três primeiras. As duas últimas se conferem nos tickets da PO e da Quotation.
