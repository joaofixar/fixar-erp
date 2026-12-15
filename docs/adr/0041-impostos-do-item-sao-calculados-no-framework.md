---
status: accepted
---

# Os impostos do item são calculados no framework

Até aqui, depois de gravar o cabeçalho ou mexer num item, o navegador chamava o Atualizar Alíquotas do Hardness (`aliquotas-legado.ts`, rota `atualizarAliquota` do ven001/ven002, em etapas) e depois o comando `recalcularParcelas`. Era a primeira das seis pontes do fluxo de vendas. O Jhon decidiu (15/12/2026) tirar todas e portar as regras para o framework, sem precisar ser idêntico ao legado quando houver ganho.

Decisão:

- `Fx\Dominio\Fiscal\Aliquotas` faz a conta do `VEN001::retornaAliquotas` (ICMS próprio e oculto, ST com MVA ajustado, FCP, IPI, PIS/COFINS, IRPJ/CSLL, CSTs, partilha, IBPT e CBS/IBS). O ICMS do `CAD002::retornaICMS` está em `Icms` e as exceções escritas na NCM (`D149_Regras_MVA`) em `RegrasDaNcm`. São classes sem banco, testadas com casos montados do legado.
- `ImpostosDosItens` lê o banco, grava T004/T004A ou T006/T006A e refaz os totais pelas rotinas do banco (`T00x_Gravar_Totalizacao_4`), que continuam sendo a fonte dos valores (base, ICMS, ST, IPI, totais). Também faz o que os gatilhos PHP da T004/T006 faziam depois do UPDATE do legado e que importa para a nota: a linha T004A/T006A do item novo, a CFOP do cabeçalho, o preço bruto, o volume do pedido, o frete calculado e a data de alteração do orçamento.
- O IPI segue pela função do banco `D009_IPI_3`, como no legado.
- A tela chama um comando só, `recalcular`, que roda impostos e parcelas no servidor numa transação. A ponte saiu.
- `backend/ferramentas/conferir-impostos.php` recalcula sem gravar (sessão somente leitura) e lista as diferenças contra o que o legado gravou nos itens.

## Considered Options

- Manter a ponte até a NF-e nativa. Deixa o orçamento dependente da sessão e do cache em `/tmp` do Hardness, e cada item pede várias idas ao servidor.
- Portar também as rotinas de totalização para PHP. São usadas pelo legado em todo o sistema (NF, compras); mudam quando a NF-e for nativa.

## Consequences

- Diferenças de propósito: a origem do item já entra na conta (o legado lia a gravada antes de atualizá-la), a origem 0 do item não vira importado, a NCM vai para `T004_Classificacao_Fiscal` e o IBPT municipal para o pedido (o legado gravava vazio por chave errada), a UF em minúsculas na regra da NCM vale, e a modalidade vazia na CFOP não zera a do item.
- Fora desta fatia: comissão (o legado sempre dá zero), desconto por CFOP (`D006_Percentual_Desconto_CFOP`), tabela de preço do cliente, notificações e o demonstrativo HTML da NCM (`T004_D005_Id_Info`).
- `backend/testes/dominio-impostos-banco.php` roda contra um MariaDB com as rotinas (`FX_BANCO_TESTE`); sem a variável, é pulado.
