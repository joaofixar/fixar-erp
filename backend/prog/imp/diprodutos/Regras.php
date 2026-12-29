<?php

namespace Fx\Prog\Imp\Diprodutos;

use Fx\Dominio\Comex\ProdutoDaImportacao;
use Fx\Framework\Banco\Conexao;
use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;
use Fx\Prog\Imp\Di\Regras as DaDi;

/**
 * O item da D.I.: a carga do produto (atualizarCamposProdutos, form_func-ajax.php:16-66), a trava do repetido
 * (form.php:1011-1023) e os gatilhos da configuracoes/T055.php.
 *
 * Diferença: o item não se exclui com nota que vale ou depois do estoque, como a D.I. (IMP003.php:3607-3613); no
 * Hardness dava para apagar um a um o que a D.I. não deixa apagar.
 *
 * Do T055_Gravar_Totalizacao, gravar faz só os totais de custo e peso; impostos e custo final são do Calcular (Di\Calculo).
 */
final class Regras extends Base
{
    public const SEM_LI = 'Escolha uma L.I. desta D.I.';
    public const REPETIDO = 'Já existe um item com este código nesta D.I. Selecione outro.';

    /** O produto do item antes da alteração, lido em erros(). */
    private int $produtoAnterior = 0;

    public function pertence(Contexto $contexto, string $id): bool
    {
        if ($contexto->banco === null || !ctype_digit($id)) {
            return false;
        }
        $linhas = $contexto->banco->consultar('SELECT T055_Id FROM T055 JOIN T075 ON T075_Id = T055_T075_Id WHERE T055_Id = ? AND T075_C004_Id = ?', array($id, $contexto->empresa));
        return is_array($linhas) && $linhas !== array();
    }

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return DaDi::semDi($contexto, $pedido, 'T055_T075_Id');
    }

    public function erros(Contexto $contexto, Pedido $pedido): array
    {
        $id = (string) $pedido->acaoId;
        $di = (string) ($pedido->campos['T055_T075_Id'] ?? '');
        $produto = (string) ($pedido->campos['T055_D009_Id'] ?? '');
        $li = (string) ($pedido->campos['T055_T270_Id'] ?? '');
        if ($li !== '' && $li !== '0') {
            $daDi = $contexto->banco?->consultar(
                "SELECT 'fx_di_li_do_item' AS fx_origem, T270_Id FROM T270 WHERE T270_Id = ? AND T270_T075_Id = IFNULL((SELECT T055_T075_Id FROM T055 WHERE T055_Id = ?), ?)",
                array($li, $id, $di)
            );
            if (!is_array($daDi) || $daDi === array()) {
                return array('T055_T270_Id' => self::SEM_LI);
            }
        }
        if ($id !== '') {
            $linhas = $contexto->banco?->consultar('SELECT T055_D009_Id FROM T055 WHERE T055_Id = ?', array($id));
            if (!is_array($linhas)) {
                return array('T055_D009_Id' => DaDi::FALHA);
            }
            $this->produtoAnterior = (int) ($linhas[0]['T055_D009_Id'] ?? 0);
            return array();
        }
        if ($contexto->configuracao('permitirProdutosDuplicadosImportacao') !== 'N') {
            return array();
        }
        // Pelo código: o mesmo produto em outra marca também repete.
        $iguais = $contexto->banco?->consultar(
            'SELECT T055_Id FROM T055 WHERE T055_T075_Id = ? AND T055_Codigo_Produto = (SELECT D001_Codigo_Produto FROM D009 JOIN D049 ON D049_Id = D009_D049_Id JOIN D001 ON D001_Id = D049_D001_Id WHERE D009_Id = ?) LIMIT 1',
            array($di, $produto)
        );
        return $iguais === array() ? array() : array('T055_D009_Id' => self::REPETIDO);
    }

    /** @return array<string, string> as L.I. da D.I. (form.php:966-967) */
    public static function lis(?Conexao $banco, string $di): array
    {
        $linhas = $banco?->consultar("SELECT 'fx_di_li_opcoes' AS fx_origem, T270_Id, T270_Numero_LI FROM T270 WHERE T270_T075_Id = ? ORDER BY T270_Numero_LI, T270_Id", array($di));
        $opcoes = array('' => '...');
        foreach (is_array($linhas) ? $linhas : array() as $linha) {
            $opcoes[(string) $linha['T270_Id']] = (string) $linha['T270_Numero_LI'] ?: 'L.I. ' . $linha['T270_Id'];
        }
        return $opcoes;
    }

    /** Na gravação, só o código: é do cadastro, não do navegador. */
    public function calcular(Contexto $contexto, array $valores, string $campo): array
    {
        $produto = (string) ($valores['T055_D009_Id'] ?? '');
        $p = in_array($campo, array('', 'T055_D009_Id'), true) ? ProdutoDaImportacao::cadastro($contexto, $produto) : null;
        if ($p === null) {
            return array();
        }
        $codigo = array('T055_Codigo_Produto' => (string) $p['D001_Codigo_Produto']);
        if ($campo === '') {
            return array('valores' => $codigo);
        }
        return array('valores' => $codigo + array(
            'T055_Descricao_Produto' => (string) $p['D001_Descricao_Produto'],
            'T055_Descricao_Produto_Ingles' => (string) $p['D001_Descricao_Ingles'],
            // Escondidos: vão ao banco como estão.
            'T055A_Largura' => number_format((float) $p['D001A_Largura'], 6, '.', ''),
            'T055A_Altura' => number_format((float) $p['D001A_Altura'], 6, '.', ''),
            'T055A_Comprimento' => number_format((float) $p['D001A_Comprimento'], 6, '.', ''),
        ) + ProdutoDaImportacao::campos($contexto, $p, 'T055', 'T075', (string) ($valores['T055_T075_Id'] ?? '')));
    }

    public function depoisDeIncluir(Contexto $contexto, string $id): array
    {
        return array(self::totais($id));
    }

    /** O gatilho do banco refaz a OC só do produto novo (T055_trigger_apos_alteracao.sql). */
    public function depoisDeAlterar(Contexto $contexto, string $id): array
    {
        return array_merge(
            array(self::totais($id), "CALL T055_Gravar_Saldo_Disponivel('" . $id . "', 'U')"),
            $this->produtoAnterior > 0 ? array(DaDi::refazerOc((string) $this->produtoAnterior)) : array(),
        );
    }

    public function recusaExcluir(Contexto $contexto, string $id): ?string
    {
        $linhas = $contexto->banco?->consultar('SELECT T055_T075_Id FROM T055 WHERE T055_Id = ?', array($id));
        return is_array($linhas) && isset($linhas[0])
            ? DaDi::fechada($contexto, (string) ($linhas[0]['T055_T075_Id'] ?? ''), 'O item da D.I. não pode ser excluído')
            : DaDi::FALHA;
    }

    /** A cópia do item no XML importado (T310) sai com ele. */
    public function antesDeExcluir(Contexto $contexto, string $id, array $registro): array
    {
        return array_merge(DaDi::devolverAPo('T055_Id', $id), array('DELETE FROM T310 WHERE T310_T055_Id = ' . $id));
    }

    public function depoisDeExcluir(Contexto $contexto, string $id, array $registro): array
    {
        $produto = (int) ($registro['T055_D009_Id'] ?? 0);
        return $produto > 0 ? array(DaDi::refazerOc((string) $produto)) : array();
    }

    /** carregarLocacoes (form_func-ajax.php:258-267): as locações do produto. A coluna da principal, que ele lê, não está na fotografia do banco. */
    public static function locais(?Conexao $banco, string $produto): array
    {
        $linhas = ctype_digit($produto) ? $banco?->consultar(
            'SELECT T066_Id, D004_Local FROM T066 LEFT JOIN D004 ON D004_Id = T066_D004_Id WHERE T066_D009_Id = ? ORDER BY T066_Id',
            array($produto)
        ) : array();
        $opcoes = array('' => '...');
        foreach (is_array($linhas) ? $linhas : array() as $l) {
            $opcoes[(string) ($l['T066_Id'] ?? '')] = ($l['D004_Local'] ?? '') . ' (' . ($l['T066_Id'] ?? '') . ')';
        }
        return $opcoes;
    }

    /** A empresa e o fornecedor da D.I. e os totais de custo e peso (T055_Gravar_Totalizacao.sql:339 e 371). */
    public static function totais(string $id): string
    {
        return 'UPDATE T055 JOIN T075 ON T075_Id = T055_T075_Id SET T055_C004_Id = T075_C004_Id, T055_D024_Id = IFNULL(T075_D024_Id, 0),'
            . ' T055_Valor_Total_Custo = T055_Valor_Custo_Unitario * T055_Quantidade, T055_Peso_Kg_Liquido_Total = T055_Peso_Kg_Liquido_Unitario * T055_Quantidade'
            . ' WHERE T055_Id = ' . $id;
    }
}
