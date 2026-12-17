# 0065 — Boleto, remessa e retorno CNAB nativos (BB, Itaú, Santander)

Data: 16/12/2026

## Contexto

A cobrança da Fixar passa por três bancos (Banco do Brasil 001, Itaú 341 e Santander 033), todos
por arquivo CNAB. No Hardness isso vive no FIN005 (`FIN005::gerarBoleto` + `gerar_{banco}.php`;
o do Itaú usa `$this` fora de classe e não roda no PHP 8), no `FIN001::gerarRemessaBancaria` com
os layouts de `bibliotecas/layouts_remessa` e nos `retorno_*.php`. A NF-e gerada pelo framework
(ADR 0044) gravava os títulos sem boleto, e o boleto saía pela tela antiga.

Plano aprovado pelo Jhon em 16/12 (opção A: CNAB nativo agora, APIs dos bancos na fase 2):
https://claude.ai/artifact/KLqKHWivFCo2wysNPJC7Uf.

## Decisão

- Domínio em `backend/dominio/Financeiro/Cobranca`: código de barras e linha digitável
  (`CodigoDeBarras`, `Digitos`), regras de cada banco (`Bancos/`), remessas (`Remessa/`: Itaú 400,
  Santander 400, BB 400 com convênio de 7 dígitos e BB 240) e retornos (`Retorno/`: os mesmos
  quatro layouts). As remessas saem byte a byte iguais às do legado (conferido nos testes).
- Um boleto por título (T117 + T117A), sempre com o saldo do título. `GeracaoDoBoleto` trava a
  D007 (`FOR UPDATE`) e o título, e pula nosso número já usado na conta. Nosso número: BB e
  Santander guardam na D007 o último usado (próximo = D007 + 1); o Itaú guarda o próximo (usa a
  D007 e grava D007 + 1), como o legado.
- A NF-e gera o boleto na mesma transação dos títulos quando o portador da parcela tem
  `D027_Flag_Boleto = 'S'` e `D027_D007_Id` (como o `VEN012.php:6232`). Isso substitui a decisão
  de 15/12 de deixar o boleto da nota no FIN005, conforme o plano aprovado.
- `GeracaoDaRemessa` usa o mesmo filtro do FIN001 (título marcado para enviar, com boleto ativo,
  sem remessa), confere antes (linha zerada, nota sem protocolo, nosso número repetido, cliente sem
  CPF/CNPJ ou endereço) e grava a T035 numa transação.
- Retorno: o arquivo é lido, a conta é achada pelo cabeçalho (agência/conta/convênio contra a
  D007), e cada linha vai à T038. Um arquivo repetido é recusado pelo cabeçalho (T037). O título é
  achado pelo nosso número (no Itaú, pelo uso da empresa = T117_Id). `Retorno\Decisao` baixa
  sozinho só quando o valor fecha: igual ao saldo, saldo + juros/IOF/outros do banco, ou saldo
  menos desconto/abatimento do banco. Pago a maior vira juros só com a flag da conta; pago a menor
  e título não achado ficam pendentes para conferir. A baixa é a do Contas a Receber
  (`Baixa::baixar` com `peloRetorno`), sem T103.
- A T038 guarda a linha do título; o reprocessamento remonta o arquivo com o cabeçalho e o
  trailer da T037, por isso não depende do arquivo original.
- Tela `fin/boletos` "Boletos (nova)" (C029 35): filas A enviar / No banco / Pagos / Cancelados,
  Gerar remessa, Importar retorno, Remessas anteriores, Reprocessar retorno, Imprimir (PDF TCPDF
  com código I25) e Enviar por e-mail (caixa da NF-e, `Email\Caixa::daNfe` e `Email\Carteiro`, ADR 0062). No Contas a Receber,
  comando "Gerar boleto" nos títulos marcados.
- Correção junto: a rotina `T002_Baixar_Titulo` só grava a data de recebimento quando acha
  '0000-00-00'; títulos com a data NULL ficavam com saldo zero e abertos. A baixa nova zera a data
  NULL antes da rotina, e o Incluir título grava '0000-00-00'.

## Fora desta decisão

- Itaú CNAB 240, BB com convênio de 6 dígitos (retorno e remessa recusam com mensagem).
- Instruções ao banco (baixa/cancelamento, prorrogação) por remessa e cancelamento do boleto.
- Conciliação bancária (OFX e extrato) e as APIs dos bancos (registro on-line, Pix, webhook):
  fases seguintes do plano.
- Cheques, crédito de troca, cobranças/agenda, Serasa e importação CSV seguem no legado.
