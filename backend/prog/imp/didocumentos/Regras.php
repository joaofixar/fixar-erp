<?php

namespace Fx\Prog\Imp\Didocumentos;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;
use Fx\Prog\Imp\Di\Regras as DaDi;

class Regras extends Base
{
    public const CAMPO_ARQUIVO = 'T155_Nome_Arquivo';
    public const FALTA_ARQUIVO = 'Escolha o arquivo.';

    public function pertence(Contexto $contexto, string $id): bool
    {
        $linhas = ctype_digit($id) ? $contexto->banco?->consultar('SELECT T155_Id FROM T155 JOIN T075 ON T075_Id = T155_T075_Id WHERE T155_Id = ? AND T075_C004_Id = ?', array($id, $contexto->empresa)) : null;
        return is_array($linhas) && $linhas !== array();
    }

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return DaDi::semDi($contexto, $pedido, 'T155_T075_Id');
    }

    public function erros(Contexto $contexto, Pedido $pedido): array
    {
        $falta = (string) $pedido->acaoId === '' && trim((string) ($pedido->campos[self::CAMPO_ARQUIVO] ?? '')) === '';
        return $falta ? array(self::CAMPO_ARQUIVO => self::FALTA_ARQUIVO) : array();
    }

    public function depoisDeIncluir(Contexto $contexto, string $id): array
    {
        return array('UPDATE T155 SET T155_C007_Id = ' . $contexto->usuario . ', T155_Data_Hora_Upload = NOW() WHERE T155_Id = ' . $id);
    }

    public function campoArquivo(): string
    {
        return self::CAMPO_ARQUIVO;
    }

    /** {dados}/di/{id}.{extensão} (form.php:1306-1310), o mesmo lugar do Hardness. */
    public function destinoArquivo(string $diretorio, string $id, string $nome, array $registro = array()): string
    {
        return parent::destinoArquivo(rtrim($diretorio, '/\\') . DIRECTORY_SEPARATOR . 'di', $id, $nome);
    }
}
