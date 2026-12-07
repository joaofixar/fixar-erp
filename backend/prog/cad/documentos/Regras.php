<?php

namespace Fx\Prog\Cad\Documentos;

use Fx\Framework\Contexto;
use Fx\Framework\Literal;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/** As regras de src/hardness3/configuracoes/D087.php e do cad001FormDocumentos. */
final class Regras extends Base
{
    public const CAMPO_ARQUIVO = 'D087_Nome_Arquivo';
    /** C029 237 trava incluir, alterar e excluir documentos (restricaoTravar, D087.php:3-11). */
    public const TRAVA = 237;
    public const MENSAGEM = 'Você não tem permissão para incluir, alterar ou excluir documentos.';
    public const SEM_ARQUIVO = 'Escolha o arquivo.';

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return $contexto->pode(self::TRAVA) ? self::MENSAGEM : null;
    }

    public function recusaExcluir(Contexto $contexto, string $id): ?string
    {
        return $contexto->pode(self::TRAVA) ? self::MENSAGEM : null;
    }

    /** O legado só inclui o registro quando o arquivo veio (form.php:1523-1525). */
    public function erros(Contexto $contexto, Pedido $pedido): array
    {
        $incluindo = $pedido->acaoId === null || $pedido->acaoId === '';
        $nome = $pedido->campos[self::CAMPO_ARQUIVO] ?? '';
        return $incluindo && (is_array($nome) || trim((string) $nome) === '') ? array(self::CAMPO_ARQUIVO => self::SEM_ARQUIVO) : array();
    }

    /** Quem enviou e quando: os ocultos D087_C007_Id e D087_Data_Hora_UpLoad do legado (form.php:46-47). */
    public function depoisDeIncluir(Contexto $contexto, string $id): array
    {
        return array('UPDATE D087 SET D087_C007_Id = ' . Literal::texto((string) $contexto->usuario)
            . ', D087_Data_Hora_UpLoad = NOW() WHERE D087_Id = ' . Literal::texto($id));
    }

    public function campoArquivo(): string
    {
        return self::CAMPO_ARQUIVO;
    }

    /** {dados}/documentos/D024_{cliente com 5 dígitos}/{id}.{extensão}, onde o legado guarda e abre (form.php:1531-1535). */
    public function destinoArquivo(string $diretorio, string $id, string $nome, array $registro = array()): string
    {
        $cliente = str_pad((string) ($registro['D087_D024_Id'] ?? ''), 5, '0', STR_PAD_LEFT);
        return parent::destinoArquivo(rtrim($diretorio, "/\\") . DIRECTORY_SEPARATOR . 'documentos' . DIRECTORY_SEPARATOR . 'D024_' . $cliente, $id, $nome);
    }
}
