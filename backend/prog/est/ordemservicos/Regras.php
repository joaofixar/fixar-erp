<?php

namespace Fx\Prog\Est\Ordemservicos;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Regras as Base;

/**
 * O serviço da OC. Incluir copia o cadastro (EST016::insereServico, EST016.php:1086-1117) e totaliza
 * a OC, como a ficha de totais da cotação faz ao gravar. Excluir recusa pedido faturado e apaga
 * processos e materiais antes (excluirServico, EST016.php:961-1008). O T231 do veículo fica de fora.
 */
final class Regras extends Base
{
    /** EST016.php:969. */
    public const FATURADA = 'Este pedido já foi faturado.';

    public function pertence(Contexto $contexto, string $id): bool
    {
        $linhas = ctype_digit($id) ? $contexto->banco?->consultar(
            'SELECT 1 FROM T230 JOIN T224 ON T224_Id = T230_T224_Id WHERE T230_Id = ' . $id . ' AND T224_C004_Id = ' . $contexto->empresa
        ) : null;
        return is_array($linhas) && $linhas !== array();
    }

    /** atualizarCamposServicos (est016/form_func-ajax.php:434-461). */
    public function calcular(Contexto $contexto, array $valores, string $campo): array
    {
        $servico = (string) ($valores['T230_D112_Id'] ?? '');
        if ($campo !== 'T230_D112_Id' || !ctype_digit($servico)) {
            return array();
        }
        $linhas = $contexto->banco?->consultar(
            'SELECT D112_Titulo, D112_Descricao, D112_Tempo_Estimado, D112_Valor_Unitario, D112_D110_Id FROM D112 WHERE D112_Id = ' . $servico
        );
        $d = is_array($linhas) ? ($linhas[0] ?? null) : null;
        if (!is_array($d) || !array_key_exists('D112_Titulo', $d)) {
            return array();
        }
        return array('valores' => array(
            'T230_Titulo' => (string) ($d['D112_Titulo'] ?? ''),
            'T230_Descricao' => (string) ($d['D112_Descricao'] ?? ''),
            'T230_Tempo_Estimado' => (string) ($d['D112_Tempo_Estimado'] ?? ''),
            'T230_Valor_Unitario' => number_format((float) ($d['D112_Valor_Unitario'] ?? 0), 2, ',', '.'),
            'T230_D110_Id' => (string) ($d['D112_D110_Id'] ?? ''),
        ));
    }

    public function depoisDeIncluir(Contexto $contexto, string $id): array
    {
        $linha = self::linha($contexto, $id);
        return array_merge(
            self::total($id),
            Copias::doCadastro($contexto, $id, (string) ($linha['T230_D112_Id'] ?? '')),
            self::ordem((string) ($linha['T230_T224_Id'] ?? '')),
        );
    }

    /** A célula de valor e a ficha: totaliza de novo, sem copiar o cadastro outra vez. */
    public function depoisDeAlterar(Contexto $contexto, string $id): array
    {
        $linha = self::linha($contexto, $id);
        return array_merge(self::total($id), self::ordem((string) ($linha['T230_T224_Id'] ?? '')));
    }

    /** EST016.php:965-969. Status vazio não é faturado; a resposta de base do teste não traz a coluna. */
    public function recusaExcluir(Contexto $contexto, string $id): ?string
    {
        if (!ctype_digit($id)) {
            return null;
        }
        $linhas = $contexto->banco?->consultar(
            'SELECT T224_Flag_Status FROM T230 LEFT JOIN T224 ON T224_Id = T230_T224_Id WHERE T230_Id = ' . $id
        );
        $status = (string) (is_array($linhas) ? ($linhas[0]['T224_Flag_Status'] ?? '') : '');
        return $status !== '' && (int) $status > 0 ? self::FATURADA : null;
    }

    /** EST016.php:972-980: processos e materiais saem antes do serviço. */
    public function antesDeExcluir(Contexto $contexto, string $id, array $registro): array
    {
        if (!ctype_digit($id)) {
            return array();
        }
        // EST016.php:988-1000: o T231 do veículo sai quando este é o único serviço dele na OC.
        // A conta não apaga o T231 compartilhado; o DELETE isenta a tabela, senão T231_T230_Id trava.
        return array(
            'DELETE FROM T148 WHERE T148_T230_Id = ' . $id,
            'DELETE FROM T149 WHERE T149_T230_Id = ' . $id,
            'DELETE FROM T231 WHERE T231_T230_Id = ' . $id
                . ' AND (SELECT COUNT(*) FROM T230 WHERE T230_T224_Id = T231_T224_Id AND T230_D116_Id = T231_D116_Id AND T230_D116_Id > 0) <= 1',
        );
    }

    public function depoisDeExcluir(Contexto $contexto, string $id, array $registro): array
    {
        return self::ordem((string) ($registro['T230_T224_Id'] ?? ''));
    }

    /** @return array<string, mixed> */
    private static function linha(Contexto $contexto, string $id): array
    {
        $linhas = $contexto->banco?->consultar('SELECT T230_D112_Id, T230_T224_Id FROM T230 WHERE T230_Id = ' . $id);
        $linha = is_array($linhas) ? ($linhas[0] ?? array()) : array();
        return is_array($linha) ? $linha : array();
    }

    /** @return list<string> */
    private static function total(string $id): array
    {
        return array('UPDATE T230 SET T230_Valor_Total = (T230_Valor_Unitario*T230_Quantidade) WHERE T230_Id = ' . $id);
    }

    /** @return list<string> */
    private static function ordem(string $ordem): array
    {
        return ctype_digit($ordem) ? array("CALL T224_Gravar_Totalizacao_3('" . $ordem . "')") : array();
    }
}
