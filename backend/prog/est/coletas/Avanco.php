<?php

namespace Fx\Prog\Est\Coletas;

use Fx\Framework\Contexto;

/** EST003::mudarStatusColeta (src/hardness3/bibliotecas/classes/EST003.php:290-307). */
final class Avanco
{
    public const SEM_TRANSPORTE = 'O motorista e o tipo de transporte devem ser informados para prosseguir.';

    public const NAO_ACHADA = 'Ordem de compra não encontrada.';

    /**
     * @param list<mixed> $chaves
     * @return array{ok: bool, geral?: string, chave?: string}
     */
    public static function executar(Contexto $contexto, array $chaves): array
    {
        $banco = $contexto->banco;
        if ($banco === null) {
            return array('ok' => false, 'geral' => self::NAO_ACHADA);
        }
        $ordens = array();
        foreach ($chaves as $chave) {
            $id = (string) $chave;
            if (!ctype_digit($id)) {
                return array('ok' => false, 'geral' => self::NAO_ACHADA);
            }
            $linhas = $banco->consultar(
                'SELECT T224_Flag_Status, T224_D109_Id, T224_Flag_Transporte_Coleta FROM T224'
                . ' WHERE T224_Id = ? AND T224_C004_Id = ? /* fx_coleta */',
                array($id, $contexto->empresa),
            );
            $linha = is_array($linhas) && isset($linhas[0]) && is_array($linhas[0]) ? $linhas[0] : null;
            if ($linha === null) {
                return array('ok' => false, 'geral' => self::NAO_ACHADA);
            }
            $status = (string) ($linha['T224_Flag_Status'] ?? '');
            $destino = $status === '5' ? '6' : ($status === '6' ? '7' : '');
            if ($destino === '') {
                return array('ok' => false, 'geral' => self::NAO_ACHADA);
            }
            $motorista = (int) ($linha['T224_D109_Id'] ?? 0);
            $transporte = (int) ($linha['T224_Flag_Transporte_Coleta'] ?? 0);
            if ($motorista <= 0 || $transporte <= 0) {
                return array('ok' => false, 'geral' => self::SEM_TRANSPORTE);
            }
            $ordens[] = array($id, $destino);
        }
        if ($ordens === array() || !$banco->iniciar()) {
            return array('ok' => false, 'geral' => self::NAO_ACHADA);
        }
        foreach ($ordens as [$id, $destino]) {
            $quando = $destino === '7' ? date('Y-m-d H:i:s') : '0000-00-00 00:00:00';
            $gravou = $banco->executar(
                'UPDATE T224 SET T224_Flag_Status = ?, T224_Nome_Status = T224_Status_Pedido(T224_Flag_Status, T224_Id),'
                . ' T224_Data_Hora_Coleta = ? WHERE T224_Id = ? AND T224_C004_Id = ?',
                array($destino, $quando, $id, $contexto->empresa),
            );
            if ($gravou === false) {
                $banco->desfazer();
                return array('ok' => false, 'geral' => self::NAO_ACHADA);
            }
        }
        if (!$banco->confirmar()) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => self::NAO_ACHADA);
        }
        return array('ok' => true, 'chave' => $ordens[0][0]);
    }
}
