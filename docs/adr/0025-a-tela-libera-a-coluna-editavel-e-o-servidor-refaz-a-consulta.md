---
status: accepted
---

# A tela libera a coluna editável, e o servidor refaz a consulta do "editar todos"

No Hardness, a célula editável da grade grava por uma rota genérica (`prog/sistema/funcoes/editarCampo.php`) que aceita qualquer campo de uma lista global de cerca de 1.100 (`configuracoes/_colunaEditarRestricoes.php`), sem conferir a C029 da tela nem se o registro é da empresa. O "editar todos" (`editarColuna.php:1025-1219`) recebe do navegador o SQL da lista e roda como chegou, e o modo fórmula encaixa SQL livre em `SET campo = (...)`.

No framework, a coluna editável é marcada na grade da própria tela (`colunaEditar`, `colunaEditarTodos`), e só o que a tela marca é editável. A célula grava pelo mesmo caminho da ficha, restrito àquele campo: C029, `pertence`, recusa, validação, `Regras::erros`, gatilhos e auditoria. O "editar todos" refaz a consulta no servidor, pela grade e pelos filtros da pessoa, passa cada linha pelo mesmo caminho e grava tudo ou nada. Os modos são valor, % desconto, % acréscimo e data; a fórmula não existe.

## Considered Options

- Portar a lista global de campos liberados. Libera campo que a tela não mostra, e duas fontes (a grade e a lista) teriam de concordar.
- Gravar a célula com `UPDATE` direto, como o legado. Pula as regras da ficha, a empresa e a auditoria.
- Manter a fórmula como SQL, conferida por uma lista de funções aceitas. Qualquer brecha nessa conferência é injeção de SQL num cadastro fiscal; se fizer falta, volta como operação fechada.

## Consequences

- O campo editável precisa existir no formulário da tela: é de lá que vêm o tipo, as opções, as casas e as regras.
- O "editar todos" fica mais lento que o `UPDATE` em massa do legado, porque confere cada linha. Sem limite por ora; numa tela grande, o limite entra depois.
- Quem usava a fórmula no legado perde o modo. Coluna da tabela auxiliar e campo JSON ficam para depois.
