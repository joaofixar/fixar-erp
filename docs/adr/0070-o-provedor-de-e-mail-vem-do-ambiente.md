---
status: accepted
---

# O provedor de e-mail vem do ambiente

A ADR 0031 fixou a Hostinger no código, e a gravação da caixa copiava servidor e porta para cada usuário (C007). O envio lia de lá. Trocar de provedor pedia mudar o código e regravar todo mundo. O Hardness tinha a mesma Hostinger fixa e, em cada envio, uma lista de hosts com SSL.

O servidor de e-mail passa a ser configuração do ambiente:

| Variável | Em branco ou inválida |
| --- | --- |
| `FX_EMAIL_SMTP_SERVIDOR` | `smtp.hostinger.com` |
| `FX_EMAIL_SMTP_PORTA` | `465` |
| `FX_EMAIL_SMTP_SEGURANCA` (`ssl`, `tls` ou `nenhuma`) | `ssl` |
| `FX_EMAIL_IMAP_SERVIDOR` | `imap.hostinger.com` |
| `FX_EMAIL_IMAP_PORTA` | `993` |

O usuário (C007) e a caixa da NF-e (C031) guardam só o endereço, a senha e a assinatura (e o usuário SMTP, que é o endereço). O servidor gravado neles deixa de valer. A gravação da caixa continua preenchendo as colunas do servidor, porque o Hardness recusa a caixa sem elas. As outras regras da 0031 seguem: senha obrigatória quando o endereço muda, caixa apagada quando o endereço sai.

No framework, quem lê é `Fx\Dominio\Email\Provedor`. O Hardness lê as mesmas variáveis em `TransporteDeEmail`, chamado nos dois pontos por onde tudo passa: a conexão SMTP do phpmailer e o construtor do `comunicacaoEmail` (IMAP). As contas do fornecedor, com senha fixa no código do Hardness (`@hardness.com.br`, `@hardness1.com.br` e `@chasistemas.com.br`), ficam no servidor delas. O boleto do próprio Hardness (`hardness/boleto`) usa outra cópia do phpmailer, com conta do fornecedor, e também fica como está.

## Considered Options

- Um serviço transacional com uma credencial só (SES, Resend, Brevo). Ninguém gravaria senha de caixa, mas o e-mail enviado não ficaria na pasta de enviados da pessoa, e o domínio precisaria ser validado no serviço. Fica para depois; a troca seria no `Provedor` e no `Carteiro`.
- Continuar lendo o servidor do usuário e regravar a C007 a cada troca. Seria escrita na produção, e quem ficasse de fora pararia de enviar.
- Trocar cada envio do Hardness, um a um. São mais de quinze, e o próximo esquecido ficaria no provedor antigo.

## Consequences

- Trocar de provedor é mudar o `.env` e subir os contêineres `web` e `nfe`. Cada pessoa ainda grava a senha nova da caixa em Meu usuário.
- Quem tem caixa gravada antes da 0031, em outro servidor, passa a sair pela Hostinger já na subida, mesmo sem mexer no `.env`. Se a senha gravada não for a da Hostinger, o envio dessa pessoa é recusado até ela gravar a nova.
- A caixa da NF-e vale com endereço e senha também no Hardness: sem usuário gravado, ele entra com o endereço. Usuário e autenticação seguem na configuração porque ele ainda os lê.
- O Hardness só abre o IMAP com criptografia na porta 993. Provedor com outra porta pede ajuste no `comunicacaoEmail`.
- As caixas de ordem de compra, alerta e boleto da configuração (`OC_Email_*`, `OC_Alerta_Email_*`, `Boleto_Email_*`) também saem pelo ambiente: o servidor digitado nelas não decide o envio. O alerta de ordem de compra ainda exige o campo preenchido (`EST016.php`).
