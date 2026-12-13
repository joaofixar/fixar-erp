---
status: accepted
---

# O avatar do usuário fica privado no R2

O avatar é a imagem do usuário no shell. Sem imagem, fica a inicial do login. A imagem é da pessoa, a mesma em qualquer empresa, e só ela troca ou remove, na janela aberta pelo flutuante do shell. A lista de usuários não mostra essa imagem.

O arquivo fica privado no bucket do ERP no Cloudflare R2. O shell pede à sessão um endereço temporário para mostrar. A pessoa escolhe JPEG, PNG ou WebP de até 2 MB, recorta um quadrado, e o que se envia e se guarda é um WebP de 256 px. Confirmar o recorte envia na hora. Remover também é na hora: apaga o arquivo e volta a inicial. Se o envio falha, a imagem anterior fica e a janela diz que não gravou. Gravar o cadastro não envia a imagem.

## Considered Options

- Endereço público. Quem tivesse o link veria a imagem, e o bucket do ERP ganharia um prefixo aberto.
- Guardar o arquivo no banco ou no disco da aplicação. A conta e o bucket do ERP já existem.
- Enviar a imagem só no Gravar. A falha do arquivo se misturaria com a do cadastro, e remover esperaria uma gravação que a pessoa pode descartar.

## Consequences

- O endereço temporário não é um link permanente.
- A lista de Usuários/Perfis não ganha coluna de imagem neste trabalho.
- O recorte e a conversão para o WebP de 256 px são do navegador. A rota confere o que chega (WebP, 256 por 256, até 2 MB) e não reconverte: as imagens do PHP não têm o GD com WebP.
- O bucket entra pelas `FX_R2_*` do serviço web (`docker-compose.prod.yml`). Sem elas, a janela não oferece a troca e o shell fica com a inicial. A Base local não tem saída para a internet e fica assim.
