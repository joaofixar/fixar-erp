<?php

namespace Fx\Framework\Arquivo;

/**
 * Onde o ERP guarda arquivo privado, fora do disco da aplicação: o bucket do ERP no Cloudflare R2
 * (Arquivo\R2). O arquivo não tem link público; quem mostra pede um endereço temporário.
 * Nos testes, o armazenador é um falso na memória.
 */
interface Armazenador
{
    /** Grava, ou substitui, o arquivo da chave. false: não gravou, e o anterior continua. */
    public function guardar(string $chave, string $conteudo, string $tipo): bool;

    /** Apaga o arquivo da chave. Chave que não existe também é true. false: não apagou. */
    public function apagar(string $chave): bool;

    /** O arquivo existe. Sem resposta do armazenamento, false. */
    public function existe(string $chave): bool;

    /** Um endereço para ler o arquivo, válido por $segundos. Não é link permanente. */
    public function endereco(string $chave, int $segundos): string;
}
