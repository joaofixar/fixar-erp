---
status: accepted
---

# Cidade duplicada sai na carga pelo de-para

O D020 (Cidades) da produção tem a mesma cidade em mais de um id, e cada id tem referências em cadastros e movimentos. A produção é só para consulta, então a unificação acontece na Base, e não na produção. Depois do `infra/banco/geografia-e-tributos.sql`, que continua sendo um espelho da produção com os ids preservados, a carga ganha um passo que aplica o `infra/banco/de-para-cidades.csv`. Ele converte as referências, remove os ids que saem e preenche o `D020_D018_Id` das cidades sem par a partir da UF em texto. A importação do histórico converte o `D020_Id` de cada registro pelo mesmo de-para antes de gravar.

O de-para tem três colunas: o id que sai, o id que fica e o motivo. Fica o cadastro do IBGE, que é a linha com `D020_D018_Id` preenchido e a UF em texto vazia. O id não serve de critério, porque a carga do IBGE também tem ids baixos, como Belo Horizonte (2555) e Niterói (3468). A grafia com e sem acento conta como a mesma cidade. Um distrito sem referência, como o ATUBA, sai sem par. Os casos ambíguos são marcados para o João revisar, e o de-para só é aplicado depois dessa revisão.

Na revisão de 2026-12-01, o João aprovou estes casos:

- Grafia diferente da mesma cidade: Sant'Ana do Livramento 146→5217 e "São José do Oste" 184→4799 (São João do Oeste).
- Duas linhas do próprio IBGE: fica a que tem referência, então 5813→4026 (Santa Bárbara d'Oeste) e 5815→4420 (Pérola d'Oeste).
- Bairro ou distrito vai para o município: Comendador Soares 246→3470 (Nova Iguaçu) e Tatuapé 47→4075 (São Paulo).
- Código do IBGE errado no cadastro antigo: Irati 149→4310 (Irati, PR). O código do IBGE no cadastro antigo era o de Ibaiti.
- Atuba 140 não tem referência e sai sem par.
- Cidade sem UF que ganha o estado pela UF em texto e fica igual a uma linha do IBGE no nome e no estado também entra no de-para, com o mesmo critério. O ensaio de 2026-12-01 achou 29 desses pares, como ASSAI 154→4181, e o de-para passou a ter 225 linhas.
- "Paraná" 99 não é cidade e fica fora do de-para. As 10 referências são todas de Cliente (D024) e vão para o `infra/banco/correcoes-cidade-d024.csv`. Esse arquivo guarda só o id do Cliente e o id da cidade nova, achada pelo CEP, e não traz nome nem CEP, para não expor dado de Cliente no repositório. O registro com endereço na China, que na prática é um Fornecedor, vai para a cidade "EXTERIOR" (5812), que já existe no D020 com o código IBGE 9999999 e está ligada à UF "EX" (28) do D018. A cidade 0 não existe no D020 e não é usada como destino, e nenhum Cliente fica com ela. O João revisa o CSV linha por linha antes de ele ser aplicado.

## Considered Options

- Unificar na produção. Não há homologação que copie a produção, e a produção não recebe escrita.
- Inativar os ids que saem em vez de removê-los. O João decidiu remover, para não manter registro duplicado. Um registro antigo que chegue com um desses ids é convertido pelo de-para.
- Ficar com o id que tem mais referências. O critério ficou com o cadastro do IBGE, que é a mesma regra para todas as cidades.
- Ficar com o id do 3488 em diante. A carga do IBGE começa em ids mais baixos, então o id não identifica a linha do IBGE.

## Consequences

- O `infra/banco/de-para-cidades.csv` e o `infra/banco/correcoes-cidade-d024.csv` ficam no repositório. Depois que os ids saem do D020, eles são a única ligação com os ids antigos. A carga aplica os dois.
- Quando a cidade de um Cliente muda pelo `infra/banco/correcoes-cidade-d024.csv`, o estado do Cliente é gravado a partir da cidade nova, pelo `D020_D018_Id`, e as linhas em que o estado mudou são listadas. O CSV continua só com as duas colunas.
- A carga e a importação usam os nomes de tabela em minúsculas da produção e não dependem de o esquema da produção ser igual ao local.
- O passo é o `infra/banco/unificar-cidades.sh`. Ele roda depois do `geografia-e-tributos.sql` no volume novo e em toda subida de um volume que já tem dados, porque o INSERT IGNORE do espelho traria de volta os ids removidos. As colunas `*_D020_Id` vêm do `information_schema`. Um id que sai e ainda tem referência não é removido e aparece num aviso. Com `CIDADES_ENSAIO=1` o passo mostra o resultado e desfaz tudo, e `CIDADES_DADOS` indica o caminho dos CSVs.
- O ROLLBACK não desfaz tabela MyISAM, e o `C007` (Usuário) e o `D061` são MyISAM. As tabelas não são convertidas para InnoDB, porque isso mudaria o esquema do Hardness e a Base deixaria de ser igual à produção. Com `CIDADES_ENSAIO=1`, o script confere o motor de cada tabela e para antes de qualquer UPDATE se alguma não for InnoDB. Para ensaiar, grava de verdade num banco de teste e recarrega o dump depois.
- A produção continua com as duplicatas. Toda carga ou importação que traga `D020_Id` da produção passa pelo de-para.
- As cidades do IBGE sem nenhuma referência ficam, porque servem para os cadastros novos. A contagem delas tem que ser a mesma antes e depois do passo.
- A cidade sem par e sem UF em texto vai para uma lista à parte, em vez de ficar com o `D020_D018_Id` vazio sem aviso.
- O ensaio roda numa base local separada, carregada com o dump das tabelas de movimento tirado pelo usuário readonly, num volume de teste próprio.
