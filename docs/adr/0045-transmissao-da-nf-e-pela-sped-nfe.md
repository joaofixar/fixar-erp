---
status: accepted
---

# Transmissão da NF-e pela sped-nfe

Quinta ponte do fluxo de vendas (ADR 0041 a 0044). A nota gerada no framework ia para a fila `global.Q001` e o `scripts/queueNF` do legado montava o XML (`nfe4.class.php`, cerca de 15 mil linhas), assinava e transmitia (ADR 0040). Jhon decidiu (15/12) trocar o legado pela biblioteca nfephp-org/sped-nfe, para receber as atualizações de leiaute sem portar código.

Decisão:

- `Fx\Dominio\Fiscal\Nfe\XmlDaNota` monta o XML do modelo 55 a partir da T007/T008/T008A/T118/T002 com o `Make` da sped-nfe (PL_010 com a reforma tributária ligada na empresa ou com referência por item na devolução, ver o ADR 0071; senão PL_009). A assinatura valida contra o esquema oficial. O responsável técnico (infRespTec) sai dos dados da própria empresa (C004).
- `Fx\Dominio\Fiscal\Nfe\Autorizacao` assina, envia em modo síncrono, consulta o recibo quando a SEFAZ devolve 103, junta o protocolo (`Complements::toAuthorize`) e grava T007 e os arquivos em `dados_usuarios/{base}/nfe/xml/assinado` e `xml/autorizado`. Usa os códigos do legado em `T007_TX_Resposta_Codigo` (1, 3, 6, 9, 106, 107, 109, 119, 121, 122, 202 com o cStat no Extra), assim a aba Notas e as telas antigas leem igual. Duplicidade (204/539) vira consulta pela chave. Retransmitir uma nota com XML assinado consulta antes de enviar de novo.
- `Fx\Dominio\Fiscal\Nfe\PortaDaSefaz` é a única costura com a rede; os testes trocam por uma SEFAZ falsa.
- O serviço `nfe` do compose roda `backend/ferramentas/fila-nfe.php`, que lê a mesma `global.Q001`. Nota que o framework ainda não monta (outro modelo, devolução e complementar de importação, exportação com registro, medicamento, combustível, lote) sai com código 3 e o laço chama o `queueNF.php` legado para ela.
- A nota de entrada da D.I. sai aqui desde 30/12/2026. O `vNF` vai sem o II, igual ao `T007_Valor_Total`: o preço do item já o inclui, e a sped-nfe o somaria de novo. A SEFAZ não confere o `vNF` na importação (RC 18670/2018 da SEFAZ-SP), então o erro passaria. O `vItem` e o `vNFTot` da reforma são os da rotina do banco, que soma o II.

- `Fx\Dominio\Fiscal\Nfe\Danfe` faz o DANFE pela nfephp-org/sped-da a partir do nfeProc (T007, o arquivo da Autorizacao ou os caminhos do queueNF legado), com a logo da empresa como o legado (`imagens/logo/{empresa}.{ext}`). O DANFE da Expedição deixa de abrir o `imprimir_danfe.php` do Hardness.
- `Fx\Dominio\Fiscal\Nfe\EmailDaNota` manda XML e DANFE ao cliente (e-mail de nota, senão o geral; vendedor interno e contatos D013 conforme a C031), pelo PHPMailer 7. Remetente: a caixa da NF-e na C031 (`NFe_Email*`), senão a caixa de quem envia (C007, ADR 0031). Grava `T007_Data_Envio_Email`. Na Expedição é o comando "Enviar por e-mail" (aba Aguardando coleta e ficha da nota autorizada). Não é automático: no queueNF do Hardness a etapa de e-mail está desligada (queueNF.php:849), então ligar o envio automático é uma decisão à parte. O padrão Hardness (caixa fixa da Hardness no etapa4) não foi portado.

Fica para depois: estorno de estoque e títulos de nota denegada; carta de correção, certificado de qualidade e boletos no e-mail; cancelamento e inutilização pela sped-nfe.
