---
status: accepted
---

# Responsável técnico e CSRT da Fixar na NF-e

Na transmissão pela sped-nfe (ADR 0045) o grupo infRespTec saía com os dados da própria empresa. A Sefaz-PR exige desde 01/04/2025 que o CNPJ do responsável técnico tenha CSRT cadastrado e que a nota leve idCSRT e hashCSRT; a nota 101244 de homologação voltou com a rejeição 974. O legado mandava o CNPJ e o CSRT da Hardness, fixos no código (`nfe4_ext.class.php:3665`).

O FX ERP é da Fixar, não da Hardness. Jhon decidiu (15/12/2026) que a Fixar se cadastra como responsável técnico na Sefaz-PR e gera o próprio CSRT. Não copiamos o CSRT nem a identidade da Hardness.

Decisão:

- `Fx\Dominio\Fiscal\Nfe\ResponsavelTecnico` lê a configuração das variáveis do serviço `nfe`: `FX_NFE_RESP_CNPJ`, `FX_NFE_RESP_CONTATO`, `FX_NFE_RESP_EMAIL`, `FX_NFE_RESP_FONE` e, por ambiente da Sefaz, `FX_NFE_CSRT_ID_HOMOLOGACAO` / `FX_NFE_CSRT_HOMOLOGACAO` e `FX_NFE_CSRT_ID_PRODUCAO` / `FX_NFE_CSRT_PRODUCAO`. O CSRT é segredo: fica no ambiente do Coolify, nunca no git nem no banco. Contato, e-mail e telefone em branco vêm da empresa (C004).
- A sped-nfe calcula o hashCSRT (base64 do SHA-1 de CSRT + chave) quando recebe `CSRT` e `idCSRT`.
- Nota de emitente de UF que valida o CSRT (hoje só o PR, código 41) sem CSRT configurado para o ambiente dela não é montada pelo framework: o motivo contém `XmlDaNota::NAO_ATENDE` e a fila entrega a nota ao `queueNF.php` legado, como as notas de importação ou exportação. Assim nada para enquanto o cadastro na Sefaz não sai.
- Nas outras UFs, sem configuração, o infRespTec continua com os dados da empresa.

Consequência: com as variáveis preenchidas no Coolify (e o serviço `nfe` reiniciado) a NF-e do PR passa a sair pelo emissor novo; antes disso, sai pelo legado com o responsável técnico da Hardness.
