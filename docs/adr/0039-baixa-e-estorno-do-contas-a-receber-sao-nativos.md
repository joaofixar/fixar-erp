---
status: accepted
---

# Baixa e estorno do Contas a Receber são nativos, sem ponte com o Hardness

O financeiro migra em fatias (plano aprovado pelo Jhon em 14/12/2026). A primeira é o Contas a Receber (`fin/receber`, C029 35): filas pela situação do título, a janela livre do título e os comandos Baixar, Estornar e Cancelar título.

Diferente do Liberar para Expedição (0036) e do Gerar NF-e (0037), a baixa foi portada para o servidor novo em vez de chamar o legado. `FIN001::baixar` (`src/hardness3/bibliotecas/classes/FIN001.php:28`) e `FIN001::estornar` (`:880`) são regra curta e clara, em transação, e quem faz a conta são as rotinas da base (`T002_Gravar_Totalizacao`, `T002_Baixar_Titulo`), que o código novo chama igual. Uma ponte por JSONP não devolveria erro confiável, como já acontece no Aprovar do ven013 (0038). O Jhon escolheu a opção nativa.

`backend/prog/fin/receber/Baixa.php` faz, numa transação: o lote T045; por título os juros e o desconto em T020, o crédito em T019 ("DUPLI . No. ...") na data do recebimento, as duas rotinas da base e, com a C031 `atualizaPortadorPagamentoTitulo`, o portador da baixa no título. A T103, tabela de trabalho em que o legado edita valor e portador, não é usada: valor, juros, desconto e portador chegam no pedido, e a T103 que sobrou do legado para o título é apagada, como ele faz ao terminar.

## Considered Options

- Ponte com o `fin001` pelo navegador, como no Faturar. Sem erro confiável e com a T103 compartilhada entre a tela nova e a velha.
- Abrir a janela de baixa do legado. A pessoa sairia da tela nova para achar o título de novo.

## Consequences

- O lote na lista (Baixar nas linhas marcadas) recebe o saldo inteiro de cada título com o portador dele. Para receber parte, com juros ou desconto, ou noutro portador, a baixa é pela janela do título. Baixa parcial é o mesmo caminho: a rotina da base só põe a data de recebimento quando o saldo zera.
- C029 267 vale como no legado: banco/caixa só o do usuário e data de hoje.
- Com a C031 `baixaTitulos` (a baixa personalizada) a tela nova recusa e manda para o legado.
- O estorno roda `T002_Gravar_Totalizacao`, que o legado monta e não executa (`FIN001.php:985`): no novo, o recebido do título fica certo depois do estorno.
- Boleto, remessa, retorno, cheques, crédito troca, agrupar, reparcelar e dividir seguem no `fin001` até as fatias deles.
