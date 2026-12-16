<?php

namespace Fx\Prog\Cad\Produtos;

use Fx\Framework\Contexto;
use Fx\Framework\Literal;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/**
 * As regras da D001 que o legado guarda em src/hardness3/configuracoes/D001.php. O que só pede o
 * campo preenchido está no formulário. A integração com o WMS (D001.php:114-128) fica fora: a Base
 * local não fala com o mundo. D001_Flag_Tipo e D001_Flag_Multimarcas não estão nesta ficha.
 */
final class Regras extends Base
{
    public const SEM_PRODUTO = 'Você não possui permissão para incluir/alterar/excluir produtos';

    /**
     * CAD002::incluirMarca (bibliotecas/classes/CAD002.php:496-600): a marca, a D041 e uma D009 com a
     * D009A para cada empresa, com o ICF e o IPV padrão dela. A ficha grava depois a marca e os preços
     * da empresa atual (ADR 0026). Decisão do dono (ticket 40): as outras empresas não recebem os preços
     * digitados, ao contrário do legado.
     */
    public function depoisDeIncluir(Contexto $contexto, string $id): array
    {
        $produto = Literal::texto($id);
        return array(
            'INSERT INTO D049 (D049_D001_Id) VALUES (' . $produto . ')',
            'INSERT INTO D041 (D041_D049_Id, D041_Valor_Custo) SELECT D049_Id, 0 FROM D049 WHERE D049_D001_Id = ' . $produto,
            'INSERT INTO D009 (D009_D049_Id, D009_D001_Id, D009_C004_Id, D009_ICF_1, D009_IPV_1)'
                . ' SELECT D049_Id, D049_D001_Id, C004_Id, C004_ICF_Padrao, C004_IPV_Padrao FROM D049 CROSS JOIN C004 WHERE D049_D001_Id = ' . $produto,
            'INSERT INTO D009A (D009A_D009_Id) SELECT D009_Id FROM D009 WHERE D009_D001_Id = ' . $produto,
        );
    }

    /**
     * restricaoTravar (D001.php:134-152): incluir passa; alterar um pré-cadastro exige a 187, e um
     * produto que já saiu do pré-cadastro exige a 186.
     */
    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        if ($pedido->acaoId === null || $pedido->acaoId === '') {
            return null;
        }
        return self::travado($contexto, $pedido->acaoId);
    }

    /** A mesma trava na exclusão (D001.php:134-152). */
    public function recusaExcluir(Contexto $contexto, string $id): ?string
    {
        return self::travado($contexto, $id);
    }

    /**
     * Chave estrangeira, código sem repetir e o EAN fora do pré-cadastro (D001.php:5-56).
     *
     * @return array<string, string>
     */
    public function erros(Contexto $contexto, Pedido $pedido): array
    {
        $erros = array();
        self::semRepetir($contexto, $pedido, $erros, 'D001_Codigo_Produto', 'Código Produto');
        self::estrangeira($contexto, $pedido, $erros, 'D001_C008_Id');
        self::estrangeira($contexto, $pedido, $erros, 'D001_D037_Id');
        if ($contexto->configuracao('obrigatorioGrupoPreCadastroProduto') === 'S') {
            self::estrangeira($contexto, $pedido, $erros, 'D001_D003_Id');
        }
        if ($contexto->configuracao('obrigatorioSetorPreCadastroProduto') === 'S') {
            self::estrangeira($contexto, $pedido, $erros, 'D001_D060_Id');
        }
        if ($contexto->configuracao('obrigatorioSubGrupoPreCadastroProduto') === 'S') {
            self::estrangeira($contexto, $pedido, $erros, 'D001_D002_Id');
        }
        $pre = self::preCadastro($contexto, $pedido);
        if ($pre === 'N' || ($pre === 'S' && $contexto->configuracao('obrigatorioNCMPreCadastroProduto') === 'S')) {
            self::estrangeira($contexto, $pedido, $erros, 'D001_D005_Id');
        }
        if ($pre === 'N') {
            self::ean($contexto, $pedido, $erros);
        }
        return $erros;
    }

    /** @param array<string, string> $erros */
    private static function ean(Contexto $contexto, Pedido $pedido, array &$erros): void
    {
        if (!array_key_exists('D001_Codigo_Barras', $pedido->campos)) {
            return;
        }
        $valor = $pedido->campos['D001_Codigo_Barras'];
        $texto = is_array($valor) ? '' : (string) $valor;
        if (trim($texto) === '') {
            $erros['D001_Codigo_Barras'] = 'Não pode ser vazio.';
        } else {
            self::semRepetir($contexto, $pedido, $erros, 'D001_Codigo_Barras', 'EAN');
        }
        if (strlen($texto) > 13) {
            $erros['D001_Codigo_Barras'] = 'Deve ser composto por até 13 números.';
        }
    }

    /** @param array<string, string> $erros */
    private static function semRepetir(Contexto $contexto, Pedido $pedido, array &$erros, string $campo, string $rotulo): void
    {
        if (!array_key_exists($campo, $pedido->campos) || isset($erros[$campo])) {
            return;
        }
        $valor = $pedido->campos[$campo];
        $texto = is_array($valor) ? '' : trim((string) $valor);
        if ($texto === '' || $contexto->banco === null || !self::ocupado($contexto, $campo, $texto, $pedido->acaoId)) {
            return;
        }
        $erros[$campo] = "Não é permitido duplicidade de registros para o este campo. '{$texto}' já existe no campo '{$rotulo}'!";
    }

    /** rVerificaFK (restricoes.php:223-236). A coluna da outra tabela é o id sem o prefixo D001_. */
    private static function estrangeira(Contexto $contexto, Pedido $pedido, array &$erros, string $campo): void
    {
        if (!array_key_exists($campo, $pedido->campos)) {
            return;
        }
        $valor = $pedido->campos[$campo];
        $texto = is_array($valor) ? '' : trim((string) $valor);
        if ($texto === '') {
            $erros[$campo] = 'Não pode ser vazio.';
            return;
        }
        if ($texto === '...') {
            $erros[$campo] = 'Um item deve ser selecionado.';
            return;
        }
        $coluna = substr($campo, strlen('D001_'));
        $tabela = explode('_', $coluna)[0];
        if (!self::existe($contexto, $tabela, $coluna, $texto)) {
            $erros[$campo] = "A entrada ({$texto}) não existe na tabela ({$tabela}). Restrição de chave estrangeira.";
        }
    }

    private static function preCadastro(Contexto $contexto, Pedido $pedido): string
    {
        if (array_key_exists('D001_Flag_Pre_Cadastro', $pedido->campos)) {
            $valor = $pedido->campos['D001_Flag_Pre_Cadastro'];
            return is_array($valor) ? '' : trim((string) $valor);
        }
        if ($pedido->acaoId === null || $contexto->banco === null || !ctype_digit($pedido->acaoId)) {
            return '';
        }
        $linhas = $contexto->banco->consultar(
            'SELECT D001_Flag_Pre_Cadastro FROM D001 WHERE D001_Id = ' . $pedido->acaoId . ' LIMIT 1'
        );
        return is_array($linhas) && isset($linhas[0]) ? (string) ($linhas[0]['D001_Flag_Pre_Cadastro'] ?? '') : '';
    }

    /** A permissão de alterar o produto $id: 187 no pré-cadastro, senão 186. Também vale para as fotos. */
    public static function travado(Contexto $contexto, string $id): ?string
    {
        $pre = '';
        if ($contexto->banco !== null && ctype_digit($id)) {
            $linhas = $contexto->banco->consultar(
                'SELECT D001_Flag_Pre_Cadastro FROM D001 WHERE D001_Id = ' . $id . ' LIMIT 1'
            );
            $pre = is_array($linhas) && isset($linhas[0]) ? (string) ($linhas[0]['D001_Flag_Pre_Cadastro'] ?? '') : '';
        }
        return $contexto->pode($pre === 'S' ? 187 : 186) ? null : self::SEM_PRODUTO;
    }

    private static function ocupado(Contexto $contexto, string $coluna, string $valor, ?string $acaoId): bool
    {
        $sql = 'SELECT ' . $coluna . ' FROM D001 WHERE ' . $coluna . ' = ' . Literal::texto($valor);
        if ($acaoId !== null && $acaoId !== '' && ctype_digit($acaoId)) {
            $sql .= ' AND D001_Id <> ' . $acaoId;
        }
        $linhas = $contexto->banco?->consultar($sql . ' LIMIT 1');
        return is_array($linhas) && isset($linhas[0]);
    }

    private static function existe(Contexto $contexto, string $tabela, string $coluna, string $valor): bool
    {
        if ($contexto->banco === null) {
            return false;
        }
        $linhas = $contexto->banco->consultar(
            'SELECT ' . $coluna . ' FROM ' . $tabela . ' WHERE ' . $coluna . ' = ' . Literal::texto($valor) . ' LIMIT 1'
        );
        return is_array($linhas) && isset($linhas[0]);
    }
}
