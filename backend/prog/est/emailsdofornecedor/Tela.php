<?php

namespace Fx\Prog\Est\Emailsdofornecedor;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;
use Fx\Prog\Est\Emails\Leitura;

/**
 * Lista filha do est/srm na visão do fornecedor (srm001ContentEmailFornecedor > etc006TabLeituraCliente):
 * os e-mails enviados ao fornecedor, de qualquer usuário. Não entra no menu nem na faixa.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // srm001/tab.php:110-112.
        return 133;
    }

    public function nome(): string
    {
        return 'E-mail';
    }

    public function titulo(): string
    {
        return 'E-mail';
    }

    public function consulta(string $nome, Contexto $contexto, array $dados): ?array
    {
        // Só o e-mail do fornecedor aberto, como a lista filha (o legado não recorta: etc006/content.php:41).
        return $nome === 'leitura' ? Leitura::doFornecedor($contexto, $dados) : null;
    }
}
