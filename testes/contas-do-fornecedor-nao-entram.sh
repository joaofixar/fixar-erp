#!/usr/bin/env bash
# As contas do fornecedor (root, hard_*) são recusadas antes de qualquer porta do Hardness
# (.scratch/porta-e-acesso, etapa 1). A recusa mora no arquivo pré-carregado
# infra/docker/php/compatibilidade.php, lido em todo pedido. O login antigo deixava um hard_*
# entrar como o usuário 63 com qualquer senha quando o domínio não é o do fornecedor.
# Confere pela base no ar, sem sessão, e não escreve nada.
#   BASE_URL=http://127.0.0.1:8080 testes/contas-do-fornecedor-nao-entram.sh
set -euo pipefail

base="${BASE_URL:-http://127.0.0.1:8080}"
falhou=0

reclamar() {
  echo "FALHOU: $1" >&2
  falhou=1
}

# Código HTTP de um POST de login/senha ao caminho dado. $3, se vier, é o nome do campo de login.
codigo_login() {
  local caminho="$1" login="$2" campo="${3:-login}"
  curl -sS --max-time 20 -o /dev/null -w '%{http_code}' \
    --data-urlencode "${campo}=${login}" --data-urlencode 'senha=x' "$base$caminho"
}

echo "As contas do fornecedor são recusadas com 403 no login antigo"
for conta in root hard_suporte hard_qualquercoisa; do
  obtido="$(codigo_login /hardness3/outros/login/index.php "$conta")"
  [ "$obtido" = "403" ] || reclamar "login '$conta' respondeu $obtido; esperado 403"
done

echo "A recusa não depende de maiúsculas nem de espaços em volta"
for conta in "ROOT" "  Hard_Suporte " "HARD_X"; do
  obtido="$(codigo_login /hardness3/outros/login/index.php "$conta")"
  [ "$obtido" = "403" ] || reclamar "login '$conta' respondeu $obtido; esperado 403"
done

echo "O corpo da recusa é objetivo"
corpo="$(curl -sS --max-time 20 --data-urlencode 'login=root' --data-urlencode 'senha=x' \
  "$base/hardness3/outros/login/index.php")"
[ "$corpo" = "Acesso negado." ] || reclamar "o corpo da recusa foi '$corpo'"

echo "O campo Login do diálogo interno também é recusado"
obtido="$(codigo_login /hardness3/outros/login/index.php hard_x Login)"
[ "$obtido" = "403" ] || reclamar "campo Login com 'hard_x' respondeu $obtido; esperado 403"

echo "Um POST do fornecedor à porta nova cai na recusa antes do PHP da porta"
obtido="$(codigo_login /fx/entrar.php root)"
[ "$obtido" = "403" ] || reclamar "login 'root' em /fx/entrar.php respondeu $obtido; esperado 403"

echo "A porta nova continua recusando o fornecedor pelo próprio JSON"
corpo="$(curl -sS --max-time 20 -H 'Content-Type: application/json' \
  --data '{"login":"root","senha":"x"}' "$base/fx/entrar.php")"
case "$corpo" in
  *recusa*) ;;
  *) reclamar "a porta nova não recusou 'root' via JSON: $corpo" ;;
esac

echo "Um usuário comum não é barrado pela regra: chega ao Hardness"
# Com senha errada o Hardness responde a própria tela (200), não o 403 da regra.
obtido="$(codigo_login /hardness3/outros/login/index.php usuario-que-nao-existe)"
[ "$obtido" != "403" ] || reclamar "um login comum foi barrado pela regra das contas do fornecedor"

echo "A página de login segue no ar"
obtido="$(curl -sS --max-time 20 -o /dev/null -w '%{http_code}' "$base/login/")"
[ "$obtido" = "200" ] || reclamar "/login/ respondeu $obtido; esperado 200"

if [ "$falhou" -ne 0 ]; then
  exit 1
fi
echo "OK: contas do fornecedor recusadas, acesso comum preservado."
