<?php

namespace Fx\Framework\Regra;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;

final class Certificado
{
    public const MENSAGEM = 'Você  não possui permissão para incluir/alterar/excluir produtos';

    public const CONFLITO_ARQUIVO = 'Deve ser enviado uma Foto ou um Link.';

    public const FALHA_ARQUIVO = 'Não foi possível realizar o upload, selecione o arquivo e tente novamente';

    public const EXTENSAO_RECUSADA = 'Envie o certificado em PDF ou imagem (jpg, png, gif, webp).';

    // A pasta dos certificados é servida pelo Apache: extensão fora da lista poderia virar código executável.
    private const EXTENSOES = array('pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp');

    public static function extensaoRecusada(string $nomeArquivo): ?string
    {
        $extensao = strtolower(pathinfo(trim($nomeArquivo), PATHINFO_EXTENSION));
        return in_array($extensao, self::EXTENSOES, true) ? null : self::EXTENSAO_RECUSADA;
    }

    public static function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        $operacao = ($pedido->acaoId === null || $pedido->acaoId === '') ? 'incluir' : 'alterar';
        if (self::pode($operacao, $contexto->permissoes, $contexto->preCadastro)) {
            return null;
        }
        return self::MENSAGEM;
    }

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

    public static function conflitoArquivo(string $nomeArquivo, string $link): ?string
    {
        if (trim($nomeArquivo) !== '' && trim($link) !== '') {
            return self::CONFLITO_ARQUIVO;
        }
        return null;
    }

    public static function destinoArquivo(string $diretorio, string $id, string $nome): string
    {
        $extensao = pathinfo($nome, PATHINFO_EXTENSION);
        if ($extensao === '') {
            $extensao = 'tmp';
        }
        return rtrim($diretorio, "/\\") . DIRECTORY_SEPARATOR . $id . '.' . $extensao;
    }
}
