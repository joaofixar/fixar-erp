---
status: accepted
---

# A faixa da lista mostra outra tela na mesma aba

A lista de uma tela pode trazer, ao lado, outra lista dela ou outra tela. No legado isso é a aba de dentro da janela: Configuração de Produtos mostra Departamentos e Marcas no mesmo lugar; Notas Fiscais mostra a grade e, ao lado, Inutilizar, Importar e o MDF-e. O front pedia `lista/{id}/` à tela atual, e o item que apontava para outra tela respondia 404.

A faixa da lista fica na aba da tela que o menu abriu, e o nome da aba é o dessa tela. O item que é outra lista troca a lista no miolo. O item que aponta para outra tela monta essa tela no miolo, com a faixa dela junto, sem abrir outra aba. Abrir a mesma tela pelo menu é outra aba. Um registro tem uma ficha: abrir de novo traz a que já está aberta, e fechar volta para a aba que a abriu, ainda no item da faixa.

Não há desenho entre a lista padrão e a tela livre. Lista comum continua lista. Processo sem lista vira tela livre, com rota, e a faixa aponta para ela. O que era aba dentro do processo vira seção: Importar é um item, XML e TXT são seções. A tela livre não tem faixa. Tela que só existe na faixa não entra no menu, e a paleta lista o menu.

O botão da lista que no legado abria o mesmo processo numa janela traz o item da faixa. Não nasce uma segunda superfície. A edição do registro, como incluir nota fiscal, não é esse processo: é ficha, janela ou janela livre, e isso a migração de cada tela decide.

## Considered Options

- Abrir outra aba ao escolher o item que aponta para outra tela. Marcas ganhava aba própria e a pessoa saía de Configuração de Produtos. Na faixa mista do ICMS, Compras trocava a lista e Transporte saía da aba.
- Abrir uma janela livre para o processo que a faixa já mostra. Inutilizar existiria duas vezes, na faixa e numa janela.
- Dar faixa à tela livre, para XML e TXT serem outra faixa dentro de Importar. A faixa deixava de ser coisa da lista.
- Um miolo meio livre na lista genérica, para a pasta do legado que tem grade e painel. A lista comum de Notas Fiscais virava arquivo próprio.

## Consequences

- Configuração de Produtos continua o nome da aba enquanto o miolo mostra Marcas. Locações, aberta por ali, mostra a faixa dela, com Armazéns, debaixo da faixa de Configuração.
- Enviar para a Sefaz tem item no menu e item na faixa de Notas Fiscais. Pelo menu, a aba se chama como o menu. Pelo botão ou pela faixa, a aba continua Notas Fiscais.
- Inutilizar não tem item de menu nem entra na paleta. A única entrada é a faixa de Notas Fiscais.
- A lista de Notas Fiscais segue tela genérica. Os processos ao lado são outras telas.
- A janela genérica não entra nisto: continua o formulário chapado, pela emenda do ADR 0020. A janela livre continua o desenho próprio da edição, como o C.R.M.
- A lupa não entra nisto: a escolha de um registro de outra tela abre a lista numa janela, sobre a ficha ou sobre a janela de edição.
