<?php

namespace Fx\Prog\Est\Ordemdocumentos;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

final class Regras extends Base
{
    public const CAMPO_ARQUIVO = 'T227_Nome_Arquivo';
    public const SEM_ARQUIVO = 'Escolha o arquivo.';

    /** Só o documento de ordem da empresa da sessão. */
    public function pertence(Contexto $contexto, string $id): bool
    {
        $linhas = ctype_digit($id) ? $contexto->banco?->consultar(
            'SELECT 1 FROM T227 JOIN T224 ON T224_Id = T227_T224_Id WHERE T227_Id = ' . $id . ' AND T224_C004_Id = ' . $contexto->empresa
        ) : null;
        return is_array($linhas) && $linhas !== array();
    }

    /** O legado só inclui quando o arquivo veio (form.php:2418-2419). */
    public function erros(Contexto $contexto, Pedido $pedido): array
    {
        $incluindo = $pedido->acaoId === null || $pedido->acaoId === '';
        $nome = $pedido->campos[self::CAMPO_ARQUIVO] ?? '';
        return $incluindo && (is_array($nome) || trim((string) $nome) === '') ? array(self::CAMPO_ARQUIVO => self::SEM_ARQUIVO) : array();
    }

    /** Quem enviou e quando (form.php:2381-2382). */
    public function depoisDeIncluir(Contexto $contexto, string $id): array
    {
        return array('UPDATE T227 SET T227_C007_Id = ' . $contexto->usuario . ', T227_Data_Hora_Upload = NOW() WHERE T227_Id = ' . $id);
    }

    public function campoArquivo(): string
    {
        return self::CAMPO_ARQUIVO;
    }

    /** {dados}/ordemCompra/{id}.{extensão} (form.php:2429-2431). */
    public function destinoArquivo(string $diretorio, string $id, string $nome, array $registro = array()): string
    {
        return parent::destinoArquivo(rtrim($diretorio, "/\\") . DIRECTORY_SEPARATOR . 'ordemCompra', $id, $nome);
    }
}
