# 0058 — As fotos do produto no bucket do ERP (R2)

Data: 16/12/2026

## Contexto

No legado, a foto do produto é um arquivo no disco da aplicação (T172, em
`dados_usuarios/{base}/produtos/{D001}/fotos/`), enviado pela aba Fotos do cad002. A ficha nova
(ADR 0057) só mostrava essas fotos. O Jhon pediu que, sem foto, a ficha mostre uma área para
adicionar, e que a foto vá para o nosso R2 em vez do disco. O ERP já guarda o avatar no bucket
privado (ADR 0032, `Arquivo\Armazenador`). Pediu também os rótulos sem a numeração: "Preço" e "IPV".

## Decisão

- Cada foto é um arquivo privado em `produtos/{D001_Id}/fotos/{aleatório}.webp` no bucket do ERP e
  uma linha da `fx_produto_foto` (produto_id, chave, nome, ordem, quem e quando). Quem mostra pede
  um endereço temporário (1 hora). Até 12 fotos por produto.
- O navegador reduz a imagem escolhida (JPG, PNG ou WebP) a 1600 px no lado maior e envia em WebP;
  a rota aceita só WebP de até 4 MB e 2400 px, conferido pelo conteúdo. Assim o servidor não
  decodifica imagem (o GD da produção não tem WebP).
- O envio e a remoção são comandos da tela (`foto` e `semFoto`) marcados `escondido`: não aparecem
  na barra; o inspetor da ficha os chama. A permissão é a de alterar o produto (186, ou 187 no
  pré-cadastro). O inspetor manda `fotos` (comandos, permitido, motivo) só quando há armazenador.
- No inspetor: sem foto, a área inteira chama para adicionar (clique ou arraste); com fotos, a
  miniatura "+" e o arrasto sobre a foto. Remover fica na janela ampliada, com confirmação, e só
  vale para as fotos do bucket.
- As fotos do legado (T172, senão T144) continuam aparecendo depois das do bucket, só leitura.
  Não há migração dos arquivos antigos; o legado não vê as fotos novas.

## Consequências

- A `fx_produto_foto` entra na imagem do banco da produção (`infra/docker/db`) e na Base local. O
  primeiro deploy precisa reconstruir o contêiner `db` (ou rodar `infra/banco/fotos-do-produto.sql`).
- Sem as variáveis `FX_R2_*`, a ficha não oferece envio e mostra só as fotos do legado.
- Falha ao gravar a linha apaga o arquivo do bucket; falha ao apagar do bucket mantém a linha.
