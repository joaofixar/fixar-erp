---
status: accepted
---

# O jQuery do desktop sobe em etapas, e a primeira é a 1.8.3 com ajustes

O desktop logado deixa de carregar o `static/js/jquery-1.6.2.min.js` da publicação e passa a carregar `/fx/jquery.js`. O arquivo é o jQuery 1.8.3 oficial, minificado, com `framework-fx/desktop/src/jquery/compat.ts` emendado no fim. O oficial fica em `framework-fx/desktop/vendor/`, e o `construir.mjs` confere o sha256 dele antes de gravar a saída.

A 1.8.3 é a última versão antes da 1.9, e a etapa para nela por causa do script de conteúdo solto. As telas montam a resposta do servidor numa `div` fora da página (`$("<div></div>").html(resposta)`), e é o script dessa resposta que religa os cliques da linha da grade depois de uma edição. Da 1.9 em diante esse script não roda, e o jQuery Migrate não cobre o caso. A etapa seguinte, 1.12.4 com o Migrate 1.4.1, começa por tratar esse ponto. Depois vem a 3.x com o Migrate 3, e o jQuery UI 1.8.16 fica por último.

Quem escreve a lista de scripts da página logada é o core ofuscado, `sistema/index-framework.php`. O `bin/adaptar-hardness.py` troca nele o pedido do 1.6.2 pelo `/fx/jquery.js`, e recoloca a troca a cada trazer.

Os ajustes devolvem o que o desktop e o jQuery UI 1.8.16 ainda pedem do 1.6.2:

- `$.curCSS`, que saiu na 1.8.
- `outerWidth(undefined)` e as outras três medidas devolvendo número. Na 1.8 viram "definir".
- Altura e largura negativas sem efeito. Na 1.8 viram `0px`.
- `$.browser` calculado como na 1.6.2: no Chrome, `webkit` e `safari`, com a versão do WebKit.
- `.focus()` e `.blur()` rodando o `focusin` e o `focusout` só quando o foco muda de lugar.

## Considered Options

- Regra no `.htaccess`, como a do `sistema.js` (ADR 0014). O mesmo arquivo 1.6.2 é pedido pelo B2B, pelo mobile, pela grade em HTML e por telas avulsas, que não passaram pela verificação e continuam nele.
- Ir direto para a 1.12.4 com o Migrate. Na atualização de uma linha da grade, dos oito scripts que hoje rodam só um rodou, sem exceção e sem aviso do Migrate.
- Os ajustes num segundo arquivo. O jQuery UI 1.8.16 guarda as medidas do jQuery quando carrega e tem de achar as ajustadas; outro pedido seria outro trecho do adaptador, com a ordem por conta dele.
- Corrigir o jQuery UI 1.8.16 em vez do jQuery. Ele é arquivo da publicação, minificado, e o trazer devolve o original.

## Consequences

- As outras páginas continuam no jQuery 1.6.2 da publicação. Só o desktop logado mudou.
- Se a publicação mudar a linha do pedido, o adaptador para em vez de seguir com o jQuery dela. `testes/desktop-serve-o-jquery-da-fixar.sh` cobre a página, o arquivo e o adaptador.
- Voltar atrás é tirar a tupla `JQUERY` do adaptador e desfazer o trecho no `index-framework.php`.
- Cada ajuste sai quando quem depende dele sair. O do foco só vale para a 1.7 e a 1.8: a 1.9 muda o foco outra vez, e ele é revisto na etapa seguinte.
- O ajuste do foco repete um defeito da 1.6.2: o tratador de `focus` ligado direto no campo roda duas vezes quando o `.focus()` move o foco. Há tela que alterna estado nesse tratador.
- Seletor que a 1.6.2 engolia agora estoura. `$("#toolbar-btn-B.I.")` devolvia vazio e passou a dar erro de sintaxe; em `janelas.ts` a busca é por `getElementById`. Tela com id de ponto em seletor montado por concatenação estoura do mesmo jeito.
- Duas diferenças da 1.8 ficaram: `focus` e `blur` delegados (`.live`, `.delegate`) não rodam mais no disparo sem mudança de foco, e o tratador delegado roda antes do direto no mesmo elemento. O desktop e as telas não delegam `focus` nem `blur`.
- Os tipos do jQuery continuam os da versão atual (ADR 0015), agora sobre a 1.8.3.
