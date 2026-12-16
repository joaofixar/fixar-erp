---
status: accepted
---

# Código de transação e o Ir para da bancada

Esta é a fase 2 da bancada (ADR 0047). Cada entrada do menu (`backend/menu/entradas.php`) ganha um `codigo` de três letras, único, como CLI, VEN, REC e NFS. O F6 abre a paleta, que agora também é o Ir para. A pessoa digita o código e abre a tela. Se digitar o código e o número, abre o registro: `VEN 174688` abre o orçamento, `PED 595236` abre o pedido, `REC A23363A` abre o título pela duplicata.

Quem decide para onde ir é a rota `GET /fx/ir/?q=` (`backend/publico/ir.php` e `Fx\Framework\Rota\Ir`). Ela só considera as entradas que o menu do perfil mostra, pela mesma regra do menu (`fxEntradasDoPerfil`: C029, alçada, usuário e o recorte do vendedor de fato). Um código que o perfil não vê dá a mesma resposta de um código que não existe. Isso vale também para os sinônimos.

O número vira chave em `Base::registroDoNumero`. O padrão procura a chave na própria grade da tela, com o recorte dela (empresa, fila e carteira do vendedor), e depois confere `Regras::pertence`. Para isso existe `Grade\Procura::chave`. Assim, o Ir para não abre nada que a lista não mostraria. Quando o número não é a chave, a tela sobrescreve o método: no receber e no pagar, o número pode ser o do título ou a duplicata, em qualquer fila.

Uma entrada pode ter mais nomes:

- `sinonimos`: o nome do programa do legado que a tela nova substitui, como FIN001 e VEN001. O sinônimo vence o `menuId` da entrada legada, então FIN001 abre o Contas a Receber novo.
- `codigosDasAbas`: um código que abre uma aba da lista. No C.R.M., PED abre a aba de pedidos.
- A entrada legada aceita o próprio `menuId`, como VEN003.

Se o código for de uma tela do legado, ela abre normalmente e o número é ignorado.

No navegador, o shell abre a aba da tela e entrega o pedido pelo hóspede, com `aoPedirRegistro` e `pegarRegistroPedido`. Quem abre o registro é a lista principal, do jeito da própria tela: ficha, janela ou janela livre. O pedido fica guardado no hóspede até a lista ter linhas e a faixa de abas estar decidida. Sem isso, a lista que remonta durante a carga perderia a janela aberta.

A árvore mostra o código na frente de cada tela. No topo dela ficam as telas fixadas, marcadas pelo alfinete da linha, e as últimas seis abertas. As duas listas ficam no localStorage, separadas por login.

## Considered Options

- Código numérico, como as transações do SAP. É mais difícil de decorar e não diz nada a quem lê.
- Usar só o código do legado (CRM001, FIN001). Ele é longo, e as telas novas não têm um.
- Resolver tudo no navegador. O menu já traz os códigos, mas a permissão do registro e a carteira do vendedor só o servidor sabe conferir. Por isso só o código sozinho abre direto no navegador; o código com número sempre pergunta à rota.

## Consequences

- Toda entrada nova do menu precisa de código. O teste `testes/menu-sai-da-fonte-unica.php` exige três letras, sem repetir, e sinônimos únicos.
- A tela com grade e chave já abre pelo número sem escrever código novo.
- Fixadas e recentes ficam por navegador. Gravar no arranjo do usuário (ADR 0028) entra junto com o estado das regiões, na fase 3.
