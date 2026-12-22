<?php

namespace Fx\Prog\Cad\Avisos;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Regras as Base;

/**
 * A imagem de fundo fica em dados_usuarios/{base}/imagens/avisos/{nome enviado}, com o nome na
 * C032_Imagem, como o legado grava (form.php:1396-1408) e o shell lê (publico/area.php:12).
 * shortcut: sem o id no nome, dois avisos com o mesmo arquivo dividem a imagem (o legado também);
 * pôr o id exige mudar o que o shell e o Hardness leem.
 */
class Regras extends Base
{
    public const CAMPO_ARQUIVO = 'C032_Imagem';
    public const EXTENSOES = array('png', 'jpg', 'jpeg', 'gif');
    public const NAO_E_IMAGEM = 'A imagem tem de ser PNG, JPG ou GIF.';

    public function campoArquivo(): string
    {
        return self::CAMPO_ARQUIVO;
    }

    public function recusaArquivo(string $nome, array $campos): ?string
    {
        return in_array(strtolower(pathinfo($nome, PATHINFO_EXTENSION)), self::EXTENSOES, true) ? null : self::NAO_E_IMAGEM;
    }

    /** Na gravação, a coluna leva só o nome do arquivo, o mesmo do disco (destinoArquivo). */
    public function calcular(Contexto $contexto, array $valores, string $campo): array
    {
        $nome = $valores[self::CAMPO_ARQUIVO] ?? null;
        return $campo === '' && is_string($nome) && $nome !== '' ? array('valores' => array(self::CAMPO_ARQUIVO => self::nome($nome))) : array();
    }

    private static function nome(string $enviado): string
    {
        return basename(str_replace('\\', '/', $enviado));
    }

    public function destinoArquivo(string $diretorio, string $id, string $nome, array $registro = array()): string
    {
        return rtrim($diretorio, "/\\") . '/imagens/avisos/' . self::nome($nome);
    }
}
