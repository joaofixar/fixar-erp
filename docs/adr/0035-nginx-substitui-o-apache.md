---
status: accepted
---

# O nginx com PHP-FPM substitui o Apache, e o sistema abre em /

O contêiner web rodava o Apache com mod_php em prefork. Cada pedido, inclusive o de CSS, JS e imagem, ocupava um dos 20 processos com o PHP carregado. As rotas moravam em 20 arquivos `.htaccess`, dois deles quase iguais (`src/.htaccess` e `src/hardness3/.htaccess`), e boa parte das regras existia para esconder `/hardness3/erp` atrás de `/fixar/erp/`.

O contêiner passa a rodar o nginx e o PHP-FPM, um ao lado do outro (`infra/docker/php/web.sh`). O nginx entrega o estático sozinho e só passa ao FPM o que é `.php`. As rotas e os bloqueios estão num arquivo só, `infra/docker/php/nginx.conf`, o mesmo na base local e na produção. Os `.htaccess` saem.

A URL pública fica em duas: `/login` sem sessão e `/` para o sistema. `/` serve o mesmo que `/fixar/erp/` servia (o desktop do Hardness com o shell, `r=erp/`). Sem sessão, o próprio Hardness responde 302 para `/login/`. `/fixar/erp/`, `/hardness3/erp` e `/erp`, pedidos por GET, voltam para `/`. O resto de `/fixar/X` vai para `/hardness3/X`.

## Considered Options

- Manter o Apache e trocar o prefork pelo event com PHP-FPM. Resolve o processo por pedido, mas as rotas continuam espalhadas em `.htaccess` lidos a cada pedido.
- Dois contêineres, um nginx e um PHP-FPM. O código entra na imagem; o nginx precisaria de uma cópia dos mesmos arquivos ou de um volume compartilhado. O compose da produção já fixa um só web por causa da sessão em arquivo e do APCu.
- Deixar `/fixar/erp/` como endereço do sistema. Foi o que o Jhon pediu para tirar.

## Consequences

- O que o Hardness e o framework ainda pedem por dentro continua: arquivo e AJAX em `/hardness3/...`, telas novas e o shell em `/fx/...`. Não aparece na barra de endereço. Sai quando o Hardness sair.
- `testes/rotas-do-nginx.sh` confere as rotas contra a base no ar. Antes da troca, as mesmas 118 rotas foram comparadas com o Apache: 116 iguais. As duas diferenças são de propósito: `/hardness3/.gitignore` não é mais servido, e `/hardness3/outros/login` vai direto para `/login/`, sem passar pela barra.
- O trazer (ADR 0005) pode trazer um `.htaccess` novo ou alterado da publicação. O nginx não lê `.htaccess`: `testes/sem-htaccess.sh` falha, e a regra é levada ao `nginx.conf` à mão. A regra do `sistema.js` (ADR 0014) passou do `.htaccess` para o `nginx.conf`.
- O FPM roda com `clear_env = no`, porque o framework lê a conexão do `getenv()`. O `SERVER_NAME` vai com o Host pedido, como o Apache entregava.
- Bloqueios novos: arquivo oculto, `.sql`, `.log`, `.ini`, `.sh`, `.tar.gz` e afins, `bibliotecas/composer/vendor`, o Smarty compilado, `.php` dentro de `dados_usuarios` e as pastas privadas de lá (o `.htaccess` que o portal do representante grava em tempo de execução não vale mais no nginx). No Apache, `src/hardness3/site/dump.sql` era baixado por qualquer um.
- `/apontamento` passa a abrir o Apontamento de Produção, como o `config/module.php` dele declara. A regra nunca tinha entrado no `.htaccess` da raiz.
- `/x.php/resto` (PATH_INFO) não executa mais `x.php`: vai ao roteador. Nada no código usa esse formato.
- O 302 sai com Location relativo (`absolute_redirect off`). Atrás do proxy do Coolify, o Apache montava `http://` no Location de uma página servida em https.
- Os pedaços do build das telas (`/fx/telas-*-HASH.js`) saem com cache de um ano; o nome muda a cada build.
- O visualizador "Log erros PHP" continua sem arquivo: o erro do PHP vai para o log do contêiner, como ia com o Apache.
- Voltar atrás é reverter o commit e publicar de novo. Os volumes de sessão e de `dados_usuarios` são os mesmos nos dois servidores.
