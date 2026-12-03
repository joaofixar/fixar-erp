<?php

namespace Fx\Prog\Cad\Cad007;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

final class Regras extends Base
{
    public const MENSAGEM = 'Você  não possui permissão para incluir/alterar/excluir produtos';

    public const CONFLITO_ARQUIVO = 'Deve ser enviado uma Foto ou um Link.';

    public const EXTENSAO_RECUSADA = 'Envie o certificado em PDF ou imagem (jpg, png, gif, webp).';

    // A pasta dos certificados é servida pelo Apache: extensão fora da lista poderia virar código executável.
    private const EXTENSOES = array('pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp');

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        $operacao = ($pedido->acaoId === null || $pedido->acaoId === '') ? 'incluir' : 'alterar';
        return self::pode($operacao, $contexto->permissoes, $contexto->preCadastro) ? null : self::MENSAGEM;
    }

    /** 186 altera o cadastro completo, 187 o pré-cadastro; incluir aceita qualquer uma. */
    public static function pode(string $operacao, array $permissoes, ?string $preCadastro): bool
    {
        $tem = static function (int $id) use ($permissoes): bool {
            return in_array($id, $permissoes, true);
        };
        if ($operacao === 'incluir') {
            return $tem(186) || $tem(187);
        }
        if ($preCadastro === 'S') {
            return $tem(187);
        }
        return $tem(186);
    }

    public function campoArquivo(): string
    {
        return 'T140_Nome_Arquivo';
    }

    public function recusaArquivo(string $nome, array $campos): ?string
    {
        return self::conflitoArquivo($nome, trim((string) ($campos['T140_Link'] ?? '')))
            ?? self::extensaoRecusada($nome);
    }

    public static function conflitoArquivo(string $nomeArquivo, string $link): ?string
    {
        return trim($nomeArquivo) !== '' && trim($link) !== '' ? self::CONFLITO_ARQUIVO : null;
    }

    public static function extensaoRecusada(string $nomeArquivo): ?string
    {
        $extensao = strtolower(pathinfo(trim($nomeArquivo), PATHINFO_EXTENSION));
        return in_array($extensao, self::EXTENSOES, true) ? null : self::EXTENSAO_RECUSADA;
    }
}
