---
status: superseded by 0070
---

# A caixa de e-mail do usuário é sempre da Hostinger

A Fixar só usa caixa na Hostinger. A janela do usuário e a ficha de Usuários/Perfis pediam servidor, porta, autenticação, segurança e IMAP, e cada pessoa podia apontar o envio para outro host. O envio lê esses campos no usuário. Parte dele só liga SSL para uma lista fixa de hosts e ignora a coluna de segurança.

Com o endereço preenchido, gravar escreve a Hostinger e não mostra esses campos. O SMTP fica `smtp.hostinger.com`, porta 465, SSL, autenticação ligada e usuário igual ao endereço. O IMAP fica `imap.hostinger.com`, porta 993. Senha em branco mantém a gravada quando o endereço não muda, e a tela não a devolve. Se o endereço mudou, ou se ainda não há senha gravada, a senha é obrigatória. Sem endereço, a gravação apaga servidor, porta, usuário, senha e IMAP, e o envio segue recusando enquanto o servidor está vazio. O que já está no banco só muda na próxima gravação. A assinatura continua texto. Não há teste de envio nesta janela.

## Considered Options

- Deixar os campos visíveis, com a Hostinger só como valor inicial. A pessoa continuaria apontando a caixa para outro host.
- Regravar todo usuário agora. Quem ainda não tem senha da Hostinger pararia de enviar no meio da migração.
- Travar só a janela de quem está na sessão e deixar a ficha de Usuários/Perfis livre. A mesma caixa teria duas regras.

## Consequences

- Os envios que ignoram a coluna de segurança passam a ligar SSL quando o servidor é `smtp.hostinger.com`, como já fazem com o Gmail. Sem isso, gravar a porta 465 não faz a mensagem sair.
- A caixa de entrada, com o recebimento ligado, acha o IMAP no usuário depois da gravação.
- Até a pessoa gravar, o servidor antigo continua valendo.
