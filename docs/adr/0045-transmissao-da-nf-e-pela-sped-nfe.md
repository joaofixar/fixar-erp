---
status: accepted
---

# Transmissão da NF-e pela sped-nfe

Quinta ponte do fluxo de vendas (ADR 0041 a 0044). A nota gerada no framework ia para a fila `global.Q001` e o `scripts/queueNF` do legado montava o XML (`nfe4.class.php`, cerca de 15 mil linhas), assinava e transmitia (ADR 0040). Jhon decidiu (15/12) trocar o legado pela biblioteca nfephp-org/sped-nfe, para receber as atualizações de leiaute sem portar código.

Decisão:

- `Fx\Dominio\Fiscal\Nfe\XmlDaNota` monta o XML do modelo 55 a partir da T007/T008/T008A/T118/T002 com o `Make` da sped-nfe (PL_010 com a reforma tributária ligada na empresa, senão PL_009). A assinatura valida contra o esquema oficial. O responsável técnico (infRespTec) sai dos dados da própria empresa (C004).
- `Fx\Dominio\Fiscal\Nfe\Autorizacao` assina, envia em modo síncrono, consulta o recibo quando a SEFAZ devolve 103, junta o protocolo (`Complements::toAuthorize`) e grava T007 e os arquivos em `dados_usuarios/{base}/nfe/xml/assinado` e `xml/autorizado`. Usa os códigos do legado em `T007_TX_Resposta_Codigo` (1, 3, 6, 9, 106, 107, 109, 119, 121, 122, 202 com o cStat no Extra), assim a aba Notas e as telas antigas leem igual. Duplicidade (204/539) vira consulta pela chave. Retransmitir uma nota com XML assinado consulta antes de enviar de novo.
- `Fx\Dominio\Fiscal\Nfe\PortaDaSefaz` é a única costura com a rede; os testes trocam por uma SEFAZ falsa.
- O serviço `nfe` do compose roda `backend/ferramentas/fila-nfe.php`, que lê a mesma `global.Q001`. Nota que o framework ainda não monta (outro modelo, importação, exportação, medicamento, combustível, lote) sai com código 3 e o laço chama o `queueNF.php` legado para ela.

Fica para depois: estorno de estoque e títulos de nota denegada; DANFE e e-mail ao cliente (próxima fatia, sped-da).
