# 0063 — PDF do orçamento e do pedido, com link de 30 dias

Data: 16/12/2026

## Contexto

O vendedor imprime o orçamento e o pedido para gerar o PDF e manda ao cliente por conta própria.
O Jhon pediu a impressão no formato e no tema do FX, com Baixar, WhatsApp e e-mail. No Hardness a
montagem é uma classe só que decide pelo id se é pedido, orçamento, nota ou ordem de compra.

Layout escolhido sobre os mockups em `/mnt/project-files/impressao-vendas/`: a estrutura da
compacta (C), que aguenta pedido com muitos itens, com a faixa azul reta no topo (mistura D).

## Decisão

- `Fx\Dominio\Vendas\Pdf::orcamento()` e `::pedido()` montam o HTML (só tabelas) e geram o PDF com
  o dompdf (`dompdf/dompdf` no `framework/composer.json`), A4, DejaVu Sans, sem recurso remoto. A
  logo vem de `dados_usuarios/{base}/imagens/logo/{C004_Id}.ext` em data URI.
- O rodapé da empresa (C004_Observacao_Rodape_*, HTML do editor do Hardness) não entra no PDF, a pedido do Jhon.
- A regra do legado para imprimir/enviar vale aqui: com a condição que gera contas
  (`D006_Flag_Gera_Contas = 'R'`) e `permitirOrcamentoEmailImpSemPagamento = 'N'` na C031, as
  parcelas precisam existir e somar o total (`ven001/form_func-ajax.php:1382`).
- O link público é sem sessão: `/fx/pdf/?d={o|p}{id}-{vence}-{assinatura}`, HMAC-SHA256 com
  `FX_LINK_SEGREDO` (ou derivado de `FX_DB_SENHA`). Vale 30 dias e gera o PDF na hora, com os
  dados de quando o cliente abre. Trocar o segredo invalida os links enviados.
- Na barra do documento (crm), o menu Imprimir tem Baixar PDF e Enviar pelo WhatsApp. Os dois
  pedem o link pela consulta `pdf` (que passa pela carteira do vendedor). O WhatsApp abre
  `wa.me` com o celular do contato (ou do cliente) e a mensagem com o link.
- O e-mail fica com o sistema de e-mail próprio (outra thread), que chama `Pdf` para o anexo.

## Consequências

- Quem tem o link vê o documento por 30 dias, como um anexo encaminhado. O link não lista nada,
  não abre sessão e não é indexado (`X-Robots-Tag: noindex`).
- O deploy precisa reconstruir a imagem do `web` (composer instala o dompdf).
- Um PDF gerado depois de mudar o documento mostra o documento novo.
