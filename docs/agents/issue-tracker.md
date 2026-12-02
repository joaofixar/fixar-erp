# Rastreador: markdown local

Os tickets e as specs deste repositório são arquivos markdown em `.scratch/<assunto>/`. Cada dev tem os seus na própria máquina. O git ignora a pasta inteira (`/.scratch/` no `.gitignore`), então nada disso entra no commit.

As decisões compartilhadas ficam em `GLOSSARY.md` e `docs/adr/`. Não publique ticket lá.

A prosa é em português. Ficam em inglês os tokens que os skills gravam e leem: `Status:`, `Type:`, `Blocked by:`, os rótulos de `triage-labels.md`, os títulos `## Comments` e `## Answer`, e o título da seção `## Wayfinding` abaixo.

## Convenções

- Um assunto por diretório: `.scratch/<assunto>/`
- A spec é `.scratch/<assunto>/spec.md`
- Cada ticket é um arquivo em `.scratch/<assunto>/issues/<NN>-<slug>.md`, numerado a partir de `01`. Nunca junte vários tickets num arquivo só.
- O estado da triagem é uma linha `Status:` perto do topo (os papéis estão em `triage-labels.md`)
- Comentários entram no fim do arquivo, sob o título `## Comments`

## Quando uma skill disser "publique no rastreador"

Crie um arquivo novo em `.scratch/<assunto>/` (e o diretório, se ainda não existir). Não faça `git add` desse diretório.

## Quando uma skill disser "busque o ticket"

Leia o arquivo no caminho indicado. O dev normalmente passa o caminho ou o número.

O próximo ticket de implementação é o de menor número com algum critério ainda aberto, e com cada ticket em `Blocked by:` já com todos os critérios marcados.

## Wayfinding

Usado pelo `/wayfinder`. O mapa tem um arquivo filho por ticket.

- **Mapa**: `.scratch/<assunto>/map.md` (notas, decisões até aqui, o que ainda está em aberto).
- **Ticket filho**: `.scratch/<assunto>/issues/<NN>-<slug>.md`, numerado a partir de `01`, com a pergunta no corpo. A linha `Type:` registra o tipo (`research`, `prototype`, `grilling` ou `task`). A linha `Status:` registra `claimed` ou `resolved`.
- **Bloqueio**: uma linha `Blocked by: NN, NN` perto do topo. O ticket só está livre quando todos os arquivos listados estão `resolved`.
- **Fronteira**: varra `.scratch/<assunto>/issues/` pelos arquivos abertos, sem bloqueio e sem dono. O de menor número ganha.
- **Assumir**: grave `Status: claimed` antes de começar.
- **Resolver**: acrescente a resposta sob `## Answer`, grave `Status: resolved` e anote um ponteiro (resumo e caminho) nas decisões do `map.md`.
