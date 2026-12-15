---
status: accepted
---

# A NF-e transmite pelo serviço nfe, com a fila e o emissor do Hardness

No Hardness, gerar a nota (`VEN012::gerarNotaFiscal`) e transmitir são passos separados. O Enviar da aba "Enviar NFe para Sefaz" só marca `T007_TX_Resposta_Codigo = 12` e grava uma linha em `global.Q001`. Quem gera o XML, assina com o certificado A1, envia, consulta o recibo e grava o protocolo é o `scripts/queueNF`, um laço fora do servidor web. A ADR 0021 já previa manter esse emissor até a NF-e ganhar ticket próprio.

Na produção (15/12/2026) nada disso existia: sem o banco `global`, sem o processo e sem o `conf.php` da fila. A primeira nota da simulação (pedido 595236, homologação) foi gerada e ficou sem caminho até a Sefaz.

Decisão:

- O banco do Coolify cria o `global` (Q001, T136, Q007) em toda subida, a partir de `infra/banco/global.sql`, e dá acesso ao usuário do ERP.
- Um serviço `nfe` no `docker-compose.prod.yml`, com a mesma imagem do `web`, roda `fila-nfe` (o laço do `queueNF.php` como www-data). Ele divide com o `web` o volume `dados_usuarios`, onde ficam o certificado (gravado pelo cadastro de Empresas), o XML e o DANFE. Uma Sefaz lenta não segura o sistema.
- O `gravar-conf.php` grava o `scripts/queueNF/conf.php` com a senha do banco do ambiente.
- O emissor nunca tinha rodado no PHP 8. A transmissão entra nas adaptações do `ferramentas/adaptar-hardness.py`: conexão da fila sem modo estrito, assinatura do `SoapClient::__doRequest`, certificado ausente sem parar o processo e, em todo o legado, chave de array com nome de coluna sem aspas (`$m[T007_Id]`), que no PHP 8 é constante indefinida e para o pedido.
- O Jhon escolheu (15/12) que a Expedição nova tenha um botão só, Emitir NF-e: gera a nota (a ponte da ADR 0037) e o comando `transmitirNfe` já põe na fila (`Expedicao\Transmissao`). A aba Notas mostra o pedido em 4 com a nota ainda sem protocolo, com a situação (Gerada, Na fila, Transmitindo, Rejeitada) e o motivo; Transmitir manda de novo depois de corrigir. Aguardando coleta só mostra o pedido com a nota autorizada, e tem o DANFE (o `imprimir_danfe.php` do Hardness).

## Considered Options

- Rodar a fila dentro do contêiner `web`, como terceiro processo. Uma falha na fila derrubaria o sistema.
- Portar a transmissão para o framework novo agora. É o ticket próprio da NF-e (ADR 0021), com teste em homologação; a fila do Hardness destrava a simulação já.

## Consequences

- O certificado A1 sobe pelo cadastro de Empresas (legado), que grava o `.pfx` e os `.pem` em `dados_usuarios/<banco>/nfe/cert/` e o caminho em `C004_Localizacao_Certificados`.
- Os logs da fila aparecem no serviço `nfe` do Coolify e em `/tmp/QueueNF-*.txt` dentro dele.
- Com a C031 `NFeEnviarEmailAutomatico` a fila manda o DANFE ao cliente na autorização, também em homologação.
- A imagem liga o provedor `legacy` do OpenSSL 3 (`infra/docker/php/openssl-legado.sh`). O `.pfx` da Fixar veio cifrado com algoritmo antigo e o `openssl_pkcs12_read` recusava o envio no cadastro de Empresas ("digital envelope routines::unsupported"); a assinatura da fila lê o mesmo arquivo.
