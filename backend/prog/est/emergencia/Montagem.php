<?php

namespace Fx\Prog\Est\Emergencia;

use Fx\Framework\Contexto;

/**
 * Gerar montagem do estoque e da emergência (EST007::est007GerarMontagemEstoque e est007GerarMontagemEmergencia,
 * EST007.php:1030-1240; est009/grid_func-ajax.php:1126-1210): os itens marcados pela pessoa viram uma montagem (T047), cada
 * um com os sub-itens do cadastro (D042).
 *
 * Diferença: o item sem quantidade é recusado; lá, a montagem nascia com zero.
 */
final class Montagem
{
    public const FALHA = 'Não foi possível gerar a montagem. Tente de novo.';

    /** @return array<string, mixed> */
    public static function doEstoque(Contexto $contexto, string $confirmado): array
    {
        return self::gerar($contexto, $confirmado, 'MONTAGEM ESTOQUE', "SELECT 'fx_montar' AS fx_origem, D049_Id, D001_Codigo_Produto, D009_Id,"
            . ' IF(D009_Quantidade_Comprar > 0, D009_Quantidade_Comprar, D009_Quantidade_Comprar_Calculada) AS Quantidade'
            . ' FROM D009 JOIN D049 ON D049_Id = D009_D049_Id JOIN D001 ON D001_Id = D049_D001_Id'
            . " WHERE D009_Flag_Cotar = 'S' AND D009_C004_Id = " . $contexto->empresa . ' AND D009_C007_Id_Comprar = ' . $contexto->usuario . ' ORDER BY D009_Id');
    }

    /** @return array<string, mixed> */
    public static function daEmergencia(Contexto $contexto, string $confirmado): array
    {
        $grade = Faltas::montagens($contexto);
        $falta = array_values(array_filter(array_column($grade->colunas, 'colunaValor'), static fn (string $c): bool => str_ends_with($c, ' as Falta')))[0];
        return self::gerar($contexto, $confirmado, 'Montagem de emergência', Escrita::comColunas(
            $grade,
            "'fx_montar' AS fx_origem, D049_Id, D001_Codigo_Produto, " . substr($falta, 0, -strlen(' as Falta')) . ' AS Quantidade',
            "T006_Flag_Gerar_Cotacao = 'S' AND T006_C007_Id_Comprador = " . $contexto->usuario
        ));
    }

    /** @return array<string, mixed> */
    private static function gerar(Contexto $contexto, string $confirmado, string $observacao, string $marcados): array
    {
        $banco = $contexto->banco;
        $linhas = $banco?->consultar($marcados);
        if ($banco === null || !is_array($linhas)) {
            return self::recusa(Escrita::LEITURA);
        }
        if ($linhas === array()) {
            return self::recusa(Escrita::NENHUM_ITEM);
        }
        $sem = array_column(array_filter($linhas, static fn (array $l): bool => (float) $l['Quantidade'] <= 0), 'D001_Codigo_Produto');
        if ($sem !== array()) {
            return self::recusa('Sem quantidade a montar: ' . implode(', ', $sem) . '.');
        }
        if ($confirmado !== 'S') {
            $n = count($linhas);
            return array('ok' => false, 'confirmar' => 'Será gerada uma montagem para ' . $n . ($n === 1 ? ' produto selecionado.' : ' produtos selecionados.'));
        }
        if (!$banco->iniciar()) {
            return self::recusa(self::FALHA);
        }
        $montagem = $banco->executar('INSERT INTO T047 (T047_C004_Id, T047_C007_Id, T047_Data, T047_Observacao) VALUES (?, ?, CURDATE(), ?)', array($contexto->empresa, $contexto->usuario, $observacao));
        $ok = is_string($montagem);
        foreach ($ok ? $linhas : array() as $linha) {
            $ok = $ok && self::item($contexto, $montagem, $linha);
        }
        if (!$ok || !$banco->confirmar()) {
            $banco->desfazer();
            return self::recusa(self::FALHA);
        }
        return array('ok' => true, 'chave' => '', 'mensagem' => 'Montagem ' . $montagem . ' gerada.');
    }

    /** @param array<string, mixed> $linha */
    private static function item(Contexto $contexto, string $montagem, array $linha): bool
    {
        $banco = $contexto->banco;
        $item = $banco->executar(
            "INSERT INTO T048 (T048_D049_Id, T048_T047_Id, T048_C004_Id, T048_Quantidade, T048_Codigo_Produto, T048_Observacao) VALUES (?, ?, ?, ?, ?, '')",
            array($linha['D049_Id'], $montagem, $contexto->empresa, $linha['Quantidade'], $linha['D001_Codigo_Produto'])
        );
        if ($item === false || $banco->executar(
            'INSERT INTO T071 (T071_T048_Id, T071_D009_Id, T071_Quantidade, T071_Codigo_Produto) SELECT ?, D009_Id, D042_Quantidade, D001_Codigo_Produto FROM D042'
            . ' JOIN D009 ON D009_D049_Id = D042_D049_Id_Itens AND D009_C004_Id = ? LEFT JOIN D049 ON D049_Id = D042_D049_Id_Itens LEFT JOIN D001 ON D001_Id = D049_D001_Id WHERE D042_D049_Id = ?',
            array($item, $contexto->empresa, $linha['D049_Id'])
        ) === false) {
            return false;
        }
        // Só a do estoque gasta a marca e a quantidade; a do pedido sai da lista por estar em montagem.
        return !isset($linha['D009_Id']) || $banco->executar(
            "UPDATE D009 SET D009_Flag_Cotar = 'N', D009_C007_Id_Comprar = 0, D009_Quantidade_Comprar = 0 WHERE D009_Id = ?",
            array($linha['D009_Id'])
        ) !== false;
    }

    /** @return array{ok: false, geral: string} */
    private static function recusa(string $motivo): array
    {
        return array('ok' => false, 'geral' => $motivo);
    }
}
