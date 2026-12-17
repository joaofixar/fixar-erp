<?php

namespace Fx\Prog\Est\Cotacaodocumentos;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

final class Regras extends Base
{
    public const CAMPO_ARQUIVO = 'T221_Nome_Arquivo';
    public const SEM_ARQUIVO = 'Escolha o arquivo.';

    /** Só o documento de cotação da empresa da sessão. */
    public function pertence(Contexto $contexto, string $id): bool
    {
        $linhas = ctype_digit($id) ? $contexto->banco?->consultar('SELECT 1 FROM T221 JOIN T218 ON T218_Id = T221_T218_Id WHERE T221_Id = ' . $id . ' AND T218_C004_Id = ' . $contexto->empresa) : null;
        return is_array($linhas) && $linhas !== array();
    }

    /** O legado só inclui o registro quando o arquivo veio (form.php:3508-3509). */
    public function erros(Contexto $contexto, Pedido $pedido): array
    {
        $incluindo = $pedido->acaoId === null || $pedido->acaoId === '';
        $nome = $pedido->campos[self::CAMPO_ARQUIVO] ?? '';
        return $incluindo && (is_array($nome) || trim((string) $nome) === '') ? array(self::CAMPO_ARQUIVO => self::SEM_ARQUIVO) : array();
    }

    /** Quem enviou e quando: os ocultos T221_C007_Id (form.php:3474) e a hora do envio. */
    public function depoisDeIncluir(Contexto $contexto, string $id): array
    {
        return array('UPDATE T221 SET T221_C007_Id = ' . $contexto->usuario . ', T221_Data_Hora_Upload = NOW() WHERE T221_Id = ' . $id);
    }

    public function campoArquivo(): string
    {
        return self::CAMPO_ARQUIVO;
    }

    /** {dados}/cotacaoNovo/{id}.{extensão}, onde o legado guarda e abre (form.php:3517-3520, grid_func-ajax.php:282). */
    public function destinoArquivo(string $diretorio, string $id, string $nome, array $registro = array()): string
    {
        return parent::destinoArquivo(rtrim($diretorio, "/\\") . DIRECTORY_SEPARATOR . 'cotacaoNovo', $id, $nome);
    }
}
