---
status: accepted
---

# A ficha lê e altera as tabelas ligadas e a auxiliar, e as Regras criam as linhas ligadas

No Hardness, a gravação automática (`automacaoBanco.php`) escreve só a tabela da ficha e a auxiliar `<T>A`. A auxiliar recebe `INSERT ... ON DUPLICATE KEY UPDATE` pela `<T>A_<T>_Id`, sem a tela declarar nada. O que a ficha mostra de outras tabelas é gravado à mão por uma classe da tela. No produto, `CAD002::atualizarMarca` faz `UPDATE` na D049 de todas as marcas, na D009 e na D009A da empresa atual, e escreve todas as colunas que lista, mesmo as que não estavam na ficha. `CAD002::incluirMarca` cria essas linhas na inclusão.

No framework, a auxiliar segue automática, como no legado. A tabela ligada é declarada na ficha, com a tabela e a condição de ligação (`{chave}` e `{empresa}`). O campo pertence à tabela pelo prefixo do id.
- **Leitura:** um `SELECT` com `LEFT JOIN`, que mostra a primeira linha da ligação.
- **Gravação:** só os campos enviados e não travados, com `UPDATE ... WHERE` pela ligação, em todas as linhas dela.
- **Inclusão:** grava a principal, depois a auxiliar, depois `Regras::depoisDeIncluir`, que cria as linhas ligadas, e por fim o `UPDATE` das ligadas.

Tudo roda numa transação, com uma linha de T162 por tabela alterada. O campo que não é de nenhuma tabela fica fora do `SELECT` e da gravação.

## Considered Options

- Gravar as outras tabelas nas Regras da tela, como a CAD002. Cada tela reescreveria a leitura e a gravação, e o desktop não saberia quais campos editam.
- Criar as linhas ligadas no framework. Quantas linhas e com que valores padrão (uma D009 por empresa, com o IPV e o ICF da C004) é regra de produto, não da ficha.
- Escrever todas as colunas, como o legado. A coluna que a ficha não mostra seria apagada.

## Consequences

- A ficha mostra só a primeira linha da ligação, e a gravação vale para todas. Se as marcas de um produto tiverem valores diferentes, a gravação as iguala, como no legado.
- Ligação sem linha não grava nada e não dá erro.
- Na inclusão, a auxiliar e a ligada só recebem o que veio preenchido: o vazio não apaga o padrão que as Regras acabaram de gravar (o IPV e o ICF da empresa).
- A auxiliar de uma ligada (D009A) não tem chave única no vínculo. Por isso a ficha primeiro cria a linha que falta, como `CAD002::atualizarFlagProdutoPertenceEmpresa`, e depois faz o `UPDATE`.
- A célula editável (ADR 0025) passa a aceitar campo da auxiliar e da ligada.
