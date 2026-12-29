FROM mariadb:11

# A fotografia, as rotinas e o script de colunas entram na imagem. No Coolify um volume do
# repositório nasce vazio e o banco sobe sem a empresa.
COPY infra/banco/fotografia.sql /semente/fotografia.sql
# As tabelas do sistema novo (fx_*), que não vêm do Hardness nem da carga da produção.
COPY infra/banco/condicoes-de-pagamento.sql /semente/condicoes-de-pagamento.sql
COPY infra/banco/arranjo-da-grade.sql /semente/arranjo-da-grade.sql
COPY infra/banco/fotos-do-produto.sql /semente/fotos-do-produto.sql
COPY infra/banco/notificacoes.sql /semente/notificacoes.sql
COPY infra/banco/acessos.sql /semente/acessos.sql
COPY infra/banco/email.sql /semente/email.sql
COPY infra/banco/quotation.sql /semente/quotation.sql
COPY infra/banco/tabelas-fiscais.sql /semente/tabelas-fiscais.sql
# O banco global do Hardness (fila de transmissão da NF-e).
COPY infra/banco/global.sql /semente/global.sql
COPY infra/banco/aplicar-rotinas-ausentes.sh /usr/local/bin/aplicar-rotinas-ausentes.sh
COPY infra/banco/aplicar-estrutura-ausente.sh /usr/local/bin/aplicar-estrutura-ausente.sh
COPY infra/banco/rotinas-sem-modo-estrito.sh /usr/local/bin/rotinas-sem-modo-estrito.sh
COPY infra/banco/atualizar-rotinas.sh /usr/local/bin/atualizar-rotinas.sh
COPY infra/banco/rotinas-atualizadas.txt /rotinas/atualizadas.txt
COPY infra/banco/tabelas-em-innodb.sh /usr/local/bin/tabelas-em-innodb.sh
COPY infra/banco/ler-estrutura.awk /usr/local/bin/ler-estrutura.awk
COPY src/hardness3/scripts/sql /rotinas/sql
COPY src/hardness3/scripts/atualizacaoBase-rotinas-lista.php /rotinas/lista.php
COPY src/hardness3/scripts/atualizacaoBase.php /rotinas/atualizacaoBase.php
COPY infra/docker/db/subir.sh /usr/local/bin/subir-producao.sh

RUN chmod +x /usr/local/bin/subir-producao.sh /usr/local/bin/aplicar-rotinas-ausentes.sh /usr/local/bin/aplicar-estrutura-ausente.sh /usr/local/bin/rotinas-sem-modo-estrito.sh /usr/local/bin/tabelas-em-innodb.sh /usr/local/bin/atualizar-rotinas.sh

ENTRYPOINT ["/usr/local/bin/subir-producao.sh"]
CMD ["mariadbd"]
