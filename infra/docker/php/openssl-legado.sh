#!/bin/sh
# Liga o provedor "legacy" do OpenSSL 3 na configuração do sistema.
# Certificado A1 (.pfx) exportado por ferramenta antiga vem cifrado com RC2-40/3DES, que o
# OpenSSL 3 só lê com esse provedor. Sem ele o cadastro de Empresas recusa o envio
# ("digital envelope routines::unsupported") e a fila da NF-e não assina (docs/adr/0040).
# O provedor padrão segue ativo; nada mais muda na configuração.
set -e
f=/etc/ssl/openssl.cnf
grep -q '^\[legacy_sect\]' "$f" && exit 0
sed -i -e 's/^default = default_sect$/default = default_sect\nlegacy = legacy_sect/' \
       -e '/^\[default_sect\]$/,/^\[/ s/^# activate = 1$/activate = 1/' "$f"
printf '\n[legacy_sect]\nactivate = 1\n' >> "$f"
grep -q '^legacy = legacy_sect$' "$f"
grep -A1 '^\[default_sect\]$' "$f" | grep -q '^activate = 1$'
