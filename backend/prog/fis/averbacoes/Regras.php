<?php

namespace Fx\Prog\Fis\Averbacoes;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/**
 * O restricaoTravar da D174 (src/hardness3/configuracoes/D174.php:5-35): a averbação ligada a um MDF-e
 * transmitido ou finalizado (T279 -> T276) não se altera nem se exclui. Grava-se na ficha da apólice e é
 * da empresa da seguradora dela.
 */
final class Regras extends Base
{
    public const TRANSMITIDA = 'MDFe já transmitida. Não é possível alterar.';
    public const FINALIZADA = 'MDFe já finalizada, para altera-lá utilize o botão "Habilitar edição"';
    public const SEM_APOLICE = 'A averbação se grava na ficha da apólice.';

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        if ((string) ($pedido->campos['D174_D173_Id'] ?? '') === '') {
            return self::SEM_APOLICE;
        }
        $id = (string) ($pedido->acaoId ?? '');
        return $id === '' ? null : $this->travada($contexto, $id);
    }

    public function pertence(Contexto $contexto, string $id): bool
    {
        $linhas = $contexto->banco?->consultar(
            'SELECT D172_C004_Id AS empresa FROM D174 JOIN D173 ON D173_Id = D174_D173_Id JOIN D172 ON D172_Id = D173_D172_Id WHERE D174_Id = ? LIMIT 1',
            array($id)
        );
        return is_array($linhas) && (string) ($linhas[0]['empresa'] ?? '') === (string) $contexto->empresa;
    }

    public function recusaExcluir(Contexto $contexto, string $id): ?string
    {
        return $this->travada($contexto, $id);
    }

    private function travada(Contexto $contexto, string $id): ?string
    {
        $linhas = $contexto->banco?->consultar(
            'SELECT T276_Numero_Protocolo_MDFe AS protocolo, T276_Flag_Travar_MDFe AS travar FROM D174'
            . ' LEFT JOIN T279 ON T279_Id = D174_T279_Id LEFT JOIN T276 ON T276_Id = T279_T276_Id WHERE D174_Id = ? LIMIT 1',
            array($id)
        );
        $linha = is_array($linhas) ? ($linhas[0] ?? array()) : array();
        if (trim((string) ($linha['protocolo'] ?? '')) !== '') {
            return self::TRANSMITIDA;
        }
        return (string) ($linha['travar'] ?? '') === 'S' ? self::FINALIZADA : null;
    }
}
