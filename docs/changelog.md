# Changelog do FX ERP

As entregas aprovadas, da mais nova para a mais antiga. Cada linha diz o que mudou e onde está a decisão.

## Não publicado

### Acesso próprio: tabelas, importação e conferência

- Tabelas próprias de usuários, empresas, perfis, permissões e lado comercial (`fx_usuario`, `fx_usuario_empresa`, `fx_perfil`, `fx_perfil_permissao`, `fx_usuario_comercial`), criadas na subida do db. Nada muda para quem usa: o acesso ainda vem do legado (ADR 0061).
- `php /backend/ferramentas/acessos.php` importa o acesso do legado e confere, usuário por usuário e empresa por empresa, que as tabelas novas dão as mesmas permissões.
- `acessos.php virar` passa login, menu e permissões para as tabelas novas (só com a conferência zerada); `acessos.php voltar` desfaz e `acessos.php administrador LOGIN sim` torna um usuário administrador. Senhas antigas viram bcrypt no primeiro login depois da virada. Gravar usuário ou perfil pelas telas novas agora limpa o cache do legado (ADR 0061).
- Equipes de vendas (responsáveis e vendedores) e visibilidade por perfil (todos, da equipe, só os meus): o responsável vê clientes, documentos e títulos da equipe. Permissão nova "Aprovar orçamento e pedido de qualquer alçada". Valem depois da virada (ADR 0061).
- Usuários no modelo F: faixa com ativos, vendedores, Diretoria (importado), sem acesso há 30 dias e senha antiga; inspetor com acesso, comercial (equipes, clientes que vê, alçada), empresas, permissões e histórico; comandos Copiar acessos e Administrador; marcar usuários e pôr ou tirar de uma equipe; aba Equipes de vendas (ADR 0061).
- Perfis no modelo F: colunas de usuários ativos, permissões e clientes que vê; faixa com perfis sem usuário ativo; inspetor com quem usa, permissões por módulo e histórico; comando Vendas (clientes que vê e aprovação de qualquer alçada) depois da virada (ADR 0061).
- Meu usuário ganha o painel Meu acesso (acesso, comercial e empresas, só leitura) à direita do cadastro (ADR 0061).
- Assinatura do e-mail com editor de texto formatado (negrito, cor, link, alinhamento, listas) e imagem (escolher, colar ou arrastar; redimensionar), em Meu usuário e na ficha do usuário. O HTML é limpo no servidor e a imagem fica no bucket, com endereço público para o e-mail (ADR 0062).

### Desktop no modelo bancada (fases 2 a 5)

- Código de três letras em cada tela e Ir para no F6, com número (`VEN 174688`, `PED 595236`, `REC A23363A`), respeitando permissão e carteira do vendedor (ADR 0048). A árvore mostra os códigos e guarda telas fixadas e recentes.
- Lista com inspetor da linha e painel das listas filhas; totais padrão nas colunas de valor, em pt-BR, sobre o filtro inteiro; soma da seleção na barra de status (ADR 0049).
- Edição da janela padrão no inspetor e ficha mais larga (ADR 0050).
- Orçamento, pedido, título e as demais janelas livres abrem em aba própria (ADR 0051).

### Subida do banco sem recriar coluna que já existe (ERPFX-70)

- O `infra/banco/aplicar-estrutura-ausente.sh` passou a comparar o nome das colunas sem diferenciar maiúsculas e minúsculas. A subida não tenta mais criar a `T013_Cnpj_Fornecedor`, que já existe na base como `T013_CNPJ_Fornecedor`.
- A `D069_IPI_3` do Hardness ficou como está, por decisão do João, porque a coluna Preço Sugerido não é usada. Numa base nova, a falha dela na subida pode ser ignorada.
- Ainda aparecem dois avisos conhecidos na subida, que não quebram nada: o índice `IDX_D009_T066_Id` e 6 gatilhos cujo arquivo só tem DROP.
- Aprovado pelo QA em 2026-12-01 no volume original.

### Cidades e UFs sem duplicadas na Base (ERPFX-68)

- A carga da Base agora remove as cidades duplicadas do `D020` (Cidades) e fica com a linha do IBGE. O passo é o `infra/banco/unificar-cidades.sh` e roda depois do `infra/banco/geografia-e-tributos.sql`, no volume novo e em toda subida do banco.
- O `infra/banco/de-para-cidades.csv` lista os 225 ids que saem e o id que fica no lugar de cada um. As referências a esses ids passam para a cidade que fica antes da remoção.
- O `infra/banco/correcoes-cidade-d024.csv` corrige a cidade de 10 Clientes que apontavam para "Paraná" (id 99). O estado do Cliente passa a vir da cidade nova.
- Com `CIDADES_ENSAIO=1` o passo mostra o resultado e desfaz tudo. Ele para antes de qualquer alteração se alguma tabela que toca for MyISAM, como o `C007` (Usuário) e o `D061`.
- A produção não muda e continua com as duplicadas. A conversão pelo de-para na importação do histórico ainda não foi testada, porque a importação ainda não existe.
- Validado pelo QA em 2026-12-01 no `fixar-qa-db`. O `D020` foi de 5800 para 5575 cidades e continua com 5569 códigos IBGE. O total de referências não mudou, e não sobrou nenhuma referência órfã nem cidade duplicada. Rodar o passo duas vezes dá o mesmo resultado. Ainda falta testar o login, a tela de Cidade e os formulários de Cliente e de Empresa na Base local depois da limpeza.
- Decisão: [ADR 0012](adr/0012-cidade-duplicada-sai-na-carga-pelo-de-para.md).