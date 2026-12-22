<?php

namespace Fx\Prog\Est\Rmadocumentos;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

final class Regras extends Base
{
    public const CAMPO_ARQUIVO = 'T271_Nome_Arquivo';

    public function pertence(Contexto $contexto, string $id): bool
    {
        if ($contexto->banco === null || !ctype_digit($id)) {
            return false;
        }
        $linhas = $contexto->banco->consultar(
            'SELECT T271_Id FROM T271 LEFT JOIN T182 ON T182_Id = T271_T182_Id LEFT JOIN D009 ON D009_Id = T182_D009_Id'
            . ' WHERE T271_Id = ? AND D009_C004_Id = ? LIMIT 1',
            array($id, (string) $contexto->empresa),
        );
        return is_array($linhas) && isset($linhas[0]);
    }

    public function erros(Contexto $contexto, Pedido $pedido): array
    {
        $incluindo = $pedido->acaoId === null || $pedido->acaoId === '';
        $nome = $pedido->campos[self::CAMPO_ARQUIVO] ?? '';
        return $incluindo && (is_array($nome) || trim((string) $nome) === '')
            ? array(self::CAMPO_ARQUIVO => 'Escolha o arquivo.')
            : array();
    }

    public function depoisDeIncluir(Contexto $contexto, string $id): array
    {
        if (!ctype_digit($id)) {
            return array();
        }
        return array(
            'UPDATE T271 SET T271_C007_Id = ' . $contexto->usuario . ', T271_Data_Hora_Upload = NOW() WHERE T271_Id = ' . $id,
        );
    }

    public function campoArquivo(): string
    {
        return self::CAMPO_ARQUIVO;
    }
}
