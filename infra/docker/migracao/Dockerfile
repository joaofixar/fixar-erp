FROM docker:cli

# Os scripts da migração (ferramentas/migracao) no Coolify: abre-se o terminal deste
# contêiner e roda-se baixar.sh e carregar.sh. Eles falam com o Docker do servidor pelo
# socket montado no compose. O sed GNU é preciso: o carregar.sh usa \U.
RUN apk add --no-cache bash sed coreutils grep gzip

WORKDIR /fixar-erp
COPY ferramentas/migracao ferramentas/migracao
COPY infra/banco infra/banco

CMD ["sleep", "infinity"]
