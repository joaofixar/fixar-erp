# O que falta para sair do Hardness

Levantado em 17/12/2026, na branch `feat/srm`, depois de trazer a `master` (`ce8490c0`). A conta é o menu vivo, `backend/menu/entradas.php`: 100 entradas, 56 no framework novo, 44 ainda abrem o Hardness (em 18/12 as quatro exportações de XML passaram, e Receber, Pagar, Caixa e Cobranças antigos saíram do menu; COB abre o Contas a Receber novo, que tem a agenda de cobrança e a simulação de renegociação; ACN abre a Análise de Crédito na aba Notas; CTR abre Créditos Troca nova; PRJ abre a Projeção Orçamentária nova; SER abre o Serasa - Relato novo, com a remessa normal e, desde 21/12, a conciliação).

O mapa `docs/mapa-telas-front.md` é de 09/12/2026 e está atrás deste arquivo. Os tickets em `.scratch/` ficam fora do git: este relatório é o que viaja para outra máquina.

## O que chegou da master

- Vendas: contato, Preço 1, tributos, código do cliente e edição na célula do documento (ADR 0069).
- Fiscal: tabelas oficiais com vigência, e a conferência de CFOP usa o destino do item da nota. O simulador acompanha.
- S.R.M.: fila da análise de OC, Liberar na ordem e aprovação pelo limite de cada pessoa (`Alcada.php`).
- Acessos: a C029 ganha as permissões 14 e 98, que o menu já usava.
- Migração de dado: boletos, remessas e retornos (T117, T117A, T035, T037, T038).
- Desktop: a janela de um comando mostra a mensagem do servidor antes de fechar.

No merge, o menu de Estoque ficou o desta branch (Estoque, Expedição, Notas Recebidas, Conhecimentos, RMA, Análise de OC e Conferência Cega no framework). A ordem de compra ficou com os comandos dos dois lados, inclusive Liberar.

## Para a substituição acabar

Duas coisas ainda prendem o Hardness, além das 42 entradas:

1. A página logada ainda é a dele. `frontend/src/shell/legado.ts` é a ponte: empresa, usuário e cada tela antiga abrem por ali. O arquivo sai quando a última tela migrar (ADR 0034).
2. O acesso próprio já existe, mas login, menu e permissão continuam lendo o legado até `acessos.php virar` (ADR 0061).

Dentro de telas que já migraram, dois buracos combinados: o RMA não grava a nota fiscal de devolução (o botão antigo abre a janela da nota de venda, que segue no Hardness), e a Conferência Cega não abre o faturamento do pedido.

## Menu que já é framework (59)

- **Cadastros:** Clientes, Fornecedores, Transportadoras, Representantes, Agenda, Produtos, Bancos/Caixas, Centro de Custos, Funcionários, Plano de Contas, Grupos, Certificados.
- **Vendas:** Orçamentos, Pedidos, Análise de Orçamento, Análise de Pedido.
- **Estoque:** S.R.M., Estoque, Expedição (nova), Notas Fiscais Recebidas, Conhecimentos, RMA, Análise de Ordem de compra, Conferência Cega.
- **Financeiro:** Contas a Receber (nova), Contas a Pagar (nova), Boletos (nova), Caixa e Bancos (nova), Análise de Crédito, Limite de Crédito (nova), Créditos Troca, Projeção Orçamentária, Serasa - Relato (remessa normal e conciliação).
- **Fiscal:** CFOP, NCM (regras da empresa e cadastro), ICMS, NCM por Grupo, Simples Nacional, Simulador fiscal, Países, Outros, as quatro exportações de XML (XNF, XNE, XCR, XCE).
- **Gerencial:** Relatórios (em 22/12: `rel/relatorios`, com o catálogo na lista própria e uma aba por relatório, 11 telas no lugar dos 21 do Hardness).
- **Outros:** Auditoria.
- **Configuração:** Usuários/Perfis, Empresas (em 21/12: lista, inativas, ficha, certificado digital, inclusão pela conta 63, rodapé, logos, a seção MDF-e e os avisos), Produtos, Condições de pagamento, Financeiro, Nota Fiscal, Periféricos, Comercial (em 21/12: `cad/comercialconfig`, com os Canais Prospecção Cliente na lista própria e uma aba por cadastro: Motivos Cancelamento, Tipos de Transporte, Moedas, Variáveis IPV, Tipo agenda, Status RMA e Tipo RMA; Pedidos Periódicos, Usuários B2B e Status Ordem Compra ficaram fora), MDF-e (em 21/12: `fis/mdfeconfig`, com os Veículos na lista própria e as abas Lacres e Seguradoras; a ficha da seguradora leva as apólices, e a da apólice as averbações), Comex (em 21/12: `cad/comexconfig`, com os Portos na lista própria e as abas Despachantes, Checklist de processos, Pacotes de despesas, com os valores na ficha, e Despesas), P.C.P. (em 22/12: `cad/pcpconfig`, com as Máquinas na lista própria e a aba Funções).

## Menu que ainda é Hardness (42)

Operação, sem tela nova no menu:

- **Vendas:** C.R.M. antigo (CRM), Emails (EML), Notas Fiscais (NFS; a lista nova já está no menu como "Notas Fiscais (nova)", sem ficha nem ações), Emitir Notas Fiscais da Loja (NFL), Nota de Devolução (DEV), PDV.
- **Fiscal:** Cidades, SPED Contribuições, SPED Fiscal, Exportação EBS. Cidades já tem o back-end em `fis/cidades` (cidades e bairros); o menu espera a aba CEP (`global.W004`), que fica em outro banco e a gravação da ficha não alcança.
- **Comex:** Importação (IMP), Análise PO (APO).
- **Gerencial:** BI Dashboards, API, BI Hardness, BI Link.
- **Configuração:** BI, Suporte Técnico, Opções, Personalizações, IDE, Exportar Personalizações, Fast Crud. Opções já tem o back-end em `cad/opcoes` (todas as seções menos Integração, que fica fora: a Fixar não usa nenhuma, e as chaves continuam na C031, sem tela; consulta e comandos descritos na `Tela.php`) e espera o desenho livre `frontend/src/desktop/livres/cad/opcoes.tsx` para o menu trocar.

Fora do uso da Fixar, ou ferramenta de suporte:

- P.C.P. de Estoque (PCP). A spec de Estoque deixou esta entrada no Hardness.
- Contábil (CTB): tabelas vazias na produção.
- Sintegra (SIN) e TXT NF-e (TNF): a operação não usa.
- Outros: Log Erros, Importação CSV, Exportar Dados PDV, Contratos Clientes, Email Whitelist, Atualização BD, MySQL, Teclas de Atalho, Log Geral, Sistema, Copiar Tabelas, Log erros PHP, Correção NFC-e, Processos de Banco.

## S.R.M.

O menu já abre `est/srm`. A faixa tem cotação, análise de cotação, ordem, notas recebidas, compras de estoque e emergência, e-mail, pagar e conhecimentos. A ficha do fornecedor lista notas, produtos, XML, cotações, ordens, conhecimentos, pagar e e-mail.

Os critérios que os tickets locais ainda deixam abertos são de escrita e de fechamento, não de lista: gerar e editar cotação e OC até o fim, documentos, PDF, e-mail e WhatsApp onde ainda faltar, finalizar e cancelar a nota, carta de correção, WMS, e tirar o que restar de ação do Hardness na faixa. O ticket 01 (faixa vazia e "S.R.M. (novo)" ao lado do antigo) está atrás do código: a faixa existe e o menu tem uma entrada só.

## Por onde continuar

1. Notas Fiscais de venda (NFS), Nota de Devolução (DEV) e o PDV. São o miolo de Vendas que ainda é Hardness.
2. Fechar as escritas do S.R.M. que a faixa ainda devolve ao Hardness.
3. Cidades, SPED, Importação e a configuração que a Fixar abre todo dia (Opções; Empresas já migrou).
4. Com a última tela fora, remover `legado.ts` e fazer a virada do acesso.
