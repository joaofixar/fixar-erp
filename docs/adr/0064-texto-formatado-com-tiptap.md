# 0064 — Texto formatado no framework, com Tiptap

Data: 16/12/2026

## Contexto

A assinatura de e-mail do usuário (`C007_Email_Assinatura`) é HTML: o legado a editava com o
nicEditor e a anexa aos e-mails de NF-e, títulos e pedidos (FIN001, VEN001, EST008,
`EmailDaNota`). A tela nova mostrava uma área de texto simples, sem negrito, link nem imagem. O
Jhon (16/12) pediu um editor que aceite imagem (o logo da empresa) e escolheu, entre Tiptap,
Lexical e um editor próprio, o Tiptap no framework.

## Decisão

- O framework ganha o tipo de campo `html` (`Construtor\Formulario::html`, largura 12). O desktop
  desenha com `componentes/EditorDeTexto.tsx`: Tiptap 3 (MIT, headless) por baixo e a barra feita
  com Toolbar/Toggle/Popover do ui-sdk e os ícones do desktop, para seguir o modelo F nos dois
  temas. Carrega sob demanda (pedaço próprio do telas.js, cerca de 450 KB), só na tela que tem o
  campo. O valor vai num input escondido com o id do campo: o Gravar não muda.
- A área do texto é branca com texto escuro também no tema escuro: é a prévia do e-mail, que abre
  em fundo branco.
- O servidor não confia no HTML: `Formulario\Html::limpar` passa tudo por uma lista de marcas,
  atributos e estilos; tira script, eventos, iframe, `javascript:` e imagem que não seja http(s);
  e troca o que não cabe no latin1 da C007 por entidade, para a gravação não falhar no modo
  estrito.
- Imagem: o campo diz em `imagens` o comando escondido que a recebe. O navegador reduz (até
  1200 px, PNG ou JPEG, até 1 MB) e envia; `Dominio\Usuario\ImagemDeAssinatura` confere (PNG/JPEG,
  até 1600 px) e guarda no bucket do ERP como `assinaturas/{sha256}.{png|jpg}`. A resposta traz o
  endereço público `/fx/imagem/assinaturas/…` (na `chave`, que o contrato já aceita), e o editor
  insere a imagem com o endereço completo. Colar e arrastar imagem também enviam.
- `/fx/imagem/…` (nginx → `backend/publico/imagem.php`) é público e sem sessão, porque quem abre é
  o leitor de e-mail do cliente: só serve chaves de assinatura e responde 302 para um endereço
  temporário do bucket. O nome pelo sha256 não é adivinhável e repete a mesma imagem sem
  duplicar.
- Sem armazenador (Base local sem R2), o comando não existe e o editor não mostra o botão de
  imagem.

## Consequências

- Outros campos HTML (observação do pedido, corpo de e-mail) usam o mesmo tipo; para aceitar
  imagem precisam de um comando como o da assinatura.
- A imagem fica no bucket enquanto alguma assinatura a usar; não há limpeza das que ninguém usa
  mais (são pequenas).
- O legado continua lendo a mesma coluna, já limpa.
