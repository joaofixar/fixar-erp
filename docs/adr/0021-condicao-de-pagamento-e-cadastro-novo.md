---
status: accepted
---

# A condição de pagamento nasce como cadastro do sistema novo

O orçamento precisa oferecer uma condição conforme o valor, no formato que a operação já usa: uma faixa tem valor mínimo e máximo, e dentro dela várias alternativas de prazo (`15 - 21`, `30/45/60`). Isso não existe no Hardness. `T003_T134_Id` é a faixa de crédito de ICMS do Simples, e a parcela já gravada mora na T089. A tabela com essas faixas está só na produção, como personalização, e a personalização de orçamento continua fora de execução (ADR 0002).

O cadastro é tabela nova da Base local, `fx_faixa_pagamento` e `fx_condicao_pagamento`, fora do espaço de nomes do Hardness. A tela fica em Configuração, na mesma permissão de Orçamentos. A janela do documento lista as condições da faixa em que o total cai e mostra as parcelas que a T089 (ou a T090, no pedido) já tem. Escolher a condição e gerar as parcelas espera a gravação do documento.

## Considered Options

- Ler a tabela personalizada da produção. A produção é só consulta, o nome dessa tabela não está no Hardness, e copiá-la traria a personalização para dentro da base.
- Guardar a faixa num campo do ven001. Não há coluna de condição, e a T089 é a prestação já gravada, não o catálogo.
- Criar a tabela com prefixo `T`. O próximo número livre colide com uma publicação futura do Hardness.

## Emenda (2026-12-14): a faixa na janela livre e a prévia das parcelas

- A faixa edita na janela livre (`frontend/src/desktop/livres/ven/condicoes.tsx`, `backend/prog/ven/condicoes/Faixa.php`): valores e a lista de condições numa grade, uma por linha, com Incluir, Remover, Subir e Descer. Cada condição são prazos crescentes; repetida não entra. O servidor grava o mesmo texto `" - "` em `fx_faixa_pagamento.parcelas` e repõe `fx_condicao_pagamento`, então a lista e o orçamento não mudam. Excluir a faixa tira as condições junto.
- Escolher outra condição no documento mostra a prévia das parcelas (consulta `parcelas` do C.R.M., sem gravar), com o total e a emissão gravados. Gravar aplica.
- O vendedor de fato (`C007_Flag_Vendedor = 'V'`) altera só o valor da parcela; prazo e vencimento seguem a condição. O servidor recusa (decisão do Jhon, 14/12/2026). No Hardness qualquer um editava.
