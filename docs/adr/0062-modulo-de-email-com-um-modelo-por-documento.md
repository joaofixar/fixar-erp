# 0062 — Módulo de e-mail com um modelo por documento

Data: 16/12/2026

## Contexto

No Hardness o e-mail de documento é a tela `prog/etc/etc006/form.php` (2.214 linhas). Ela testa
qual id chegou (uns 20: `T003`, `T005`, `T007`, `T011`, `T002`, `T117`...), chama o `montarEmail`
ou `montarEmailPdf` da classe de cada um (`VEN001`, `VEN002`, `VEN003`, `EST006`...) e grava o envio
na `T139`, que tem uma coluna para cada tipo de documento. No framework só existia o e-mail da
NF-e (`Fiscal\Nfe\EmailDaNota`, ADR 0045), com o SMTP dentro dele.

O Jhon pediu um sistema de e-mail próprio, para o vendedor mandar orçamento e pedido ao cliente
pelo sistema, no tema do FX (16/12/2026).

## Decisão

`Fx\Dominio\Email` faz o envio de qualquer documento, e cada documento sabe montar o seu e-mail:

- `Modelo` é a interface do documento: chave, C029 de quem pode enviar, rascunho (destinatários,
  assunto, texto, resumo, itens, nomes dos anexos, avisos), caixa que envia, anexos (gerados só
  no envio) e a marca depois do envio. `Modelos::LISTA` liga a chave à classe: `orcamento`
  (`Vendas\EmailDoOrcamento`), `pedido` (`Vendas\EmailDoPedido`) e `nfe` (`Fiscal\Nfe\EmailDaNota`).
  Documento novo entra com a classe dele; ninguém testa qual id chegou.
- `Envio` é um só: aplica o que a pessoa mudou na janela, confere os endereços (erro por campo,
  como a gravação das telas), acha a caixa, gera os anexos, monta o corpo e manda pelo `Carteiro`
  (PHPMailer; os testes trocam por uma função).
- `Caixa`: a do usuário (C007, servidor do ambiente, ADR 0070); a NF-e tenta antes a caixa da
  configuração (C031 `NFe_Email*`).
- `Layout`: o corpo no visual da bancada (modelo F): faixa com a empresa e o código do documento,
  rótulos em caixa alta, tabela densa com linha de 1 px, números à direita, assinatura do usuário.
  O cliente de e-mail não lê variável de CSS: as cores do tema claro vão escritas no estilo.
- `Historico` grava todo envio, aceito ou recusado, em `fx_email_envio` (documento = modelo + id,
  remetente, para, cópias, assunto, texto, anexos, motivo da recusa). A tabela nasce na subida do
  banco (`infra/banco/email.sql`) e, se faltar, na primeira gravação (`Estrutura`). A linha do tempo
  do orçamento e do pedido mostra os envios. `lido` e `lixeira` são as marcas da caixa de
  e-mails (`est/emails`), só para o dono do envio: o histórico do documento não olha para elas.
- `Mensagem` é o envio que não nasce de um documento: o e-mail novo e a resposta da caixa de e-mails
  (`est/emails`, C029 13). Fica fora de `Modelos::LISTA`, porque a janela do documento abre por modelo e
  id. Usa o mesmo `Envio` e o mesmo histórico, com o modelo `mensagem`. A resposta guarda o código e o id
  do documento da mensagem respondida: os filtros da caixa (cliente, orçamento, pedido) a acham, e a ficha
  do documento não a conta como envio dele. O e-mail novo não tem documento nem cliente.
- A caixa de e-mails (`est/emails`) junta a `T139` e o `fx_email_envio` do usuário: enviados e lixeira
  sempre; recebidos e spam só com `recebimentoEmail` = S. Marcar, mandar para a lixeira e restaurar gravam
  nos dois históricos. A `T139` é MyISAM e não volta no ROLLBACK, por isso é sempre a última a ser gravada.
- A tela `etc/email` (sem menu) serve a janela comum `JanelaDeEmail`
  (`frontend/src/desktop/livres/etc/email.tsx`): rascunho, prévia e enviar. Confere a C029 do
  modelo e, para o vendedor de fato, a carteira. O orçamento e o pedido abrem a janela pelo menu Imprimir.
- O PDF do orçamento e do pedido vem de `Vendas\Pdf` (ADR 0063) e vai em anexo; se ele não sai
  (sem forma de pagamento, parcelas que não batem), o envio para com o motivo. A janela abre pelo
  item "Enviar por e-mail" do menu Imprimir do documento (Alt+Shift+E).

## Consequências

- O envio do framework não grava a `T139`: o histórico do Hardness não mostra esses envios. Quem precisa
  do histórico olha o documento ou a caixa de e-mails na tela nova. A exceção é a cotação, a ordem de
  compra e a D.I., que gravam nos dois; a caixa mostra cada um uma vez.
- A busca das mensagens novas depende de um leitor IMAP, que a imagem ainda não tem: com o recebimento
  ligado, o botão diz isso, e a caixa mostra o que já está na `T139`.
- O envio é síncrono (até 20 s de espera do SMTP). Fila fica para quando houver envio automático
  em volume.
- Fora por enquanto: boleto e cobrança do financeiro, envio automático da NF-e após a autorização.
