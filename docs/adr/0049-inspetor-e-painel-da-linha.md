---
status: accepted
---

# Inspetor e painel da linha na bancada

Esta é a fase 3 da bancada (ADR 0047). Na lista padrão (`TelaDeLista`), a linha focada alimenta duas regiões da bancada: o inspetor, à direita (Ctrl+I), e o painel inferior (Ctrl+J). Quem desenha as duas é `RegioesDaLinha`, por portal no nó que o hóspede dá em `regiao()`. Sem bancada, como no mostruário comum ou na lupa, nada muda.

- O inspetor mostra na hora as células da linha, porque a lista já as tem. Depois que a pessoa para de andar na grade por 150 ms, chega o que só o servidor sabe, pela rota `GET {rota}inspetor/{chave}/?aba=`: o cabeçalho da tela (o mesmo da ficha) e as listas filhas com a quantidade de cada uma. A linha seguinte já vem pedida de antemão.
- O painel inferior só aparece quando o registro tem listas filhas. Cada filha fica numa aba, com a `ListaFilha` da ficha.
- A rota confere o registro como o Ir para (ADR 0048): `Base::registroDoNumero` precisa devolver a própria chave. Assim, o inspetor só mostra o que a lista da pessoa mostraria, com o filtro da grade, a carteira do vendedor e `Regras::pertence`. A tela pode trocar o conteúdo sobrescrevendo `Base::inspetor`.
- Com o inspetor ligado, o clique na linha só foca. O duplo clique, o Enter ou o botão Abrir do inspetor abrem o registro. Sem inspetor, o clique continua abrindo, como no Hardness (opção `focaNoClique` da grade).
- As linhas marcadas somam as colunas de valor na barra de status ("2 marcadas · Total 1.234,50"), como numa planilha.

## Totais padrão

O rodapé da grade passa a somar, por padrão, toda coluna numérica com casas decimais e sem `FORMAT(` na expressão (`Grade\Sql::totaliza`). A soma considera o filtro inteiro, e não só a página, e sai formatada em pt-BR. `colunaTotal => false` tira a soma de uma coluna, como saldo e limite, que não fazem sentido somados. `true` força a soma. As colunas de dinheiro que vinham com `FORMAT()` no SQL passaram a vir cruas, com `colunaCasasDecimais => 2`.

## Considered Options

- Abrir a ficha inteira no inspetor. É pesado para quem só anda na grade, e a edição no inspetor é a fase 4.
- Pedir o inspetor a cada tecla. Andar com a seta dispararia uma consulta por linha. A espera de 150 ms e a pré-busca da linha seguinte resolvem isso.
- Guardar no arranjo da lista se os painéis estão abertos. A bancada já guarda o estado das regiões por aba (ADR 0047), então não foi preciso.
