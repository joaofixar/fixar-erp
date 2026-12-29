---
status: accepted
---

# Recuperar a senha no framework

O Esqueci a senha do Hardness (`outros/login/esqueci_senha.php` e `redefinir_senha.php`) monta o link a partir do resumo da senha guardada, manda pela conta do fornecedor e responde "Login inválido", o que revela quem tem conta. A janela da senha vencida (`prog/sistema/funcoes/senha.php`) manda a senha nova por e-mail.

Decisão:

- `Fx\Dominio\Usuario\Recuperacao` tem duas operações, atrás de duas rotas públicas em POST JSON, com a conferência de origem e o limite de tentativas da entrada:
  - `/fx/recuperar.php` recebe `{login}` e responde `{ok: true, mensagem}`, com a mesma mensagem para qualquer login. A resposta sai antes de procurar o login, para o texto e a demora serem os mesmos. O motivo de não enviar vai para o log.
  - `/fx/redefinir.php` recebe `{token, nova, confirmacao}` e responde `{ok: true, mensagem}`, `{ok: false, erros: {nova, confirmacao}}` (senha recusada, corrige na página), `{ok: false, link: false, geral}` (o link não vale, pede outro) ou `{ok: false, geral}` (não gravou, tenta de novo com o mesmo link). Não abre sessão.
  - Nas duas, a recusa antes de ler o pedido é `{ok: false, geral}` com 403 (origem), 405 (não é POST) ou 503 (sem banco). O 429 do limite vem do nginx, em HTML.
- O link é `<FX_URL>/login/#redefinir=<token>`: um token aleatório de 64 hexadecimais, de 30 minutos e um uso. Fica depois do `#` para não ir ao log do servidor nem ao `Referer`. A `fx_senha_recuperacao` guarda só o resumo dele. Pedir de novo apaga o anterior; usar apaga os outros. Trocar a senha ou o e-mail por outro caminho mata o link: a linha guarda os dois resumidos com o token de chave. Senha recusada não gasta o link.
- O endereço vem da `FX_URL` do ambiente, nunca do cabeçalho do pedido. Sem ela, ou sem `https`, nada é enviado.
- Quem ainda não tem senha definida não recebe link: a primeira senha é a T.I. que define.
- A troca é a `TrocaDeSenha`, com a política, o histórico, o reflexo e a auditoria (origem "recuperação"). O uso do link e a senha entram na mesma transação.
- O e-mail sai pela caixa da NF-e da primeira empresa da pessoa que tenha uma, pelo provedor do ambiente (ADR 0070). Fica fora do histórico de envios, que guardaria o link. Depois da troca vai um aviso, sem a senha.
- A janela da senha vencida continua a mesma. O nginx entrega o POST dela (`/sistema/funcoes/senha/alterar/`) ao `/fx/senha.php`, que troca pelo framework e responde no formato que ela lê.

## Consequences

- Até a página de login ganhar o formulário de redefinir e passar a chamar `/fx/recuperar.php`, a recuperação em uso é a do Hardness. Enquanto o endereço antigo estiver aberto, o link previsível dele, inclusive o de quem não tem senha, continua valendo. Ele fecha quando a porta deixar de precisar dele.
- As telas Usuários e Meu usuário seguem sem mandar aviso da troca.
- A janela da senha vencida não pede a senha atual, como antes. O `csrf` que ela manda nunca foi conferido, e não dá para conferir: o Hardness fecha a sessão antes de guardá-lo. A defesa é a de origem.
- A troca administrativa do Hardness (`alterarAdmin`) ainda manda a senha por e-mail. A tela Usuários do framework não a usa.
