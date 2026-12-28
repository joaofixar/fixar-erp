<?php

namespace Fx\Prog\Ven\Notasitens;

use Fx\Dominio\Fiscal\ItensDaNota;
use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Validacao;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;
use Fx\Prog\Ven\Crm\Cfop;
use Fx\Prog\Ven\Notas\Regras as DaNota;

/** Incluir, editar e excluir o item da nota aberta (incluirProduto, VEN003.php:10437). */
final class Regras extends Base
{
    public const PRODUTO = 'Produto não encontrado nesta empresa ou inativo.';
    public const TROCA = 'Para trocar o produto, exclua este item e inclua outro.';

    public function pertence(Contexto $contexto, string $id): bool
    {
        return self::nota($contexto, $id) !== '';
    }

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        $id = (string) $pedido->acaoId;
        return DaNota::travaDaAba($contexto, $pedido, 'T008_T007_Id', $id === '' ? '' : self::nota($contexto, $id));
    }

    public function recusaExcluir(Contexto $contexto, string $id): ?string
    {
        return DaNota::trava($contexto, self::nota($contexto, $id));
    }

    /** Escolher o produto traz a descrição, a unidade, o preço de tabela e o CFOP da regra da empresa. */
    public function calcular(Contexto $contexto, array $valores, string $campo): array
    {
        $produto = self::valor($valores, 'T008_D009_Id');
        if ($campo !== 'T008_D009_Id' || !ctype_digit($produto)) {
            return array();
        }
        $p = self::produto($contexto, $produto);
        if (!is_array($p)) {
            return array('aviso' => $p ?? ItensDaNota::FALHA);
        }
        $nota = $contexto->banco === null ? ItensDaNota::FALHA : ItensDaNota::nota($contexto->banco, self::valor($valores, 'T008_T007_Id'));
        if (is_string($nota)) {
            return array('aviso' => $nota);
        }
        $cfop = Cfop::doItem($contexto, (string) $nota['T007_D024_Id'], $produto);
        $retorno = array('valores' => array(
            'T008_Descricao_Produto' => (string) $p['D001_Descricao_Produto'],
            'T008_D037_Id' => (string) $p['D001_D037_Id'],
            'T008_Valor_Preco_Sem_Desconto_Unitario' => number_format((float) $p['D009_Preco_1'], 4, ',', '.'),
            'T008_D006_Id' => (int) $cfop > 0 ? (string) $cfop : '',
        ));
        return $cfop === false ? $retorno + array('aviso' => Cfop::semRegra((string) $p['D001_Descricao_Produto'])) : $retorno;
    }

    public function erros(Contexto $contexto, Pedido $pedido): array
    {
        $v = static fn (string $campo): string => self::valor($pedido->campos, $campo);
        $banco = $contexto->banco;
        $id = (string) $pedido->acaoId;
        $nota = $banco === null ? ItensDaNota::FALHA : ItensDaNota::nota($banco, $id === '' ? $v('T008_T007_Id') : self::nota($contexto, $id));
        if ($banco === null || is_string($nota)) {
            return array('_nota' => is_string($nota) ? $nota : ItensDaNota::FALHA);
        }
        $erros = array();
        // Só a nota normal exige quantidade e preço: a complementar pode ter um deles zerado.
        $normal = (string) $nota['T007_Flag_Finalidade_NFe'] === '1';
        foreach (array('T008_Quantidade' => array('a quantidade', 3), 'T008_Valor_Preco_Sem_Desconto_Unitario' => array('o preço', 4)) as $campo => [$nome, $casas]) {
            $valor = (float) Validacao::convertido('moeda', $v($campo), $casas);
            if ($valor < 0 || ($normal && $valor <= 0)) {
                $erros[$campo] = 'Informe ' . $nome . ($normal ? ', maior que zero.' : ', sem valor negativo.');
            }
        }
        $erros += self::referencia($contexto, $nota, $v('T008A_Chave_Acesso_DFe_Referenciado'), $v('T008A_Item_DFe_Referenciado'));
        $produto = $v('T008_D009_Id');
        $p = self::produto($contexto, $produto);
        if (!is_array($p)) {
            return array('T008_D009_Id' => $p ?? ItensDaNota::FALHA) + $erros;
        }
        $outros = $banco->consultar('SELECT T008_Id AS Gravado, T008_D009_Id FROM T008 WHERE T008_T007_Id = ?', array((string) $nota['T007_Id']));
        if ($outros === false) {
            return array('_nota' => ItensDaNota::FALHA);
        }
        foreach ($outros as $outro) {
            $mesmo = (string) $outro['T008_D009_Id'] === $produto;
            if ((string) $outro['Gravado'] === $id && !$mesmo) {
                $erros['T008_D009_Id'] = self::TROCA;
            } elseif ((string) $outro['Gravado'] !== $id && $mesmo && $contexto->configuracao('permitirProdutosDuplicadosVenda') === 'N') {
                $erros['T008_D009_Id'] = 'Este produto já está na nota.';
            }
        }
        // Aqui, antes de gravar, porque depoisDeIncluir só desfaz: não diz o motivo.
        if ($erros === array()) {
            $imposto = ItensDaNota::imposto($banco, $nota, $produto, $v('T008_D006_Id'));
            if (is_string($imposto)) {
                $erros['T008_D006_Id'] = $imposto;
            }
        }
        return $erros;
    }

    public function depoisDeIncluir(Contexto $contexto, string $id): array|false
    {
        return self::completar($contexto, $id, true);
    }

    public function depoisDeAlterar(Contexto $contexto, string $id): array|false
    {
        return self::completar($contexto, $id, false);
    }

    public function depoisDeExcluir(Contexto $contexto, string $id, array $registro): array|false
    {
        $passos = $contexto->banco === null ? '' : ItensDaNota::totalizar($contexto->banco, (string) ($registro['T008_T007_Id'] ?? ''), $id);
        return is_string($passos) ? false : array(DaNota::aindaAberta((string) ($registro['T008_T007_Id'] ?? '')), ...$passos);
    }

    /** O DF-e referenciado pelo item (VEN003.php:10758-10795): só na nota de crédito 06 e na de débito 03 e 04. */
    private static function referencia(Contexto $contexto, array $nota, string $chave, string $item): array
    {
        $campoChave = 'T008A_Chave_Acesso_DFe_Referenciado';
        $campoItem = 'T008A_Item_DFe_Referenciado';
        $tipo = match ((string) $nota['T007_Flag_Finalidade_NFe']) {
            '5' => 'crédito ' . $nota['T007A_Tipo_NF_Credito'],
            '6' => 'débito ' . $nota['T007A_Tipo_NF_Debito'],
            default => '',
        };
        $semItem = $tipo === 'débito 03';
        if (!$semItem && !in_array($tipo, array('crédito 06', 'débito 04'), true)) {
            return $chave . $item === '' ? array() : array($campoChave => 'A referência por item só vale na NF de crédito tipo 06 e na de débito tipos 03 e 04. Use a aba Notas referenciadas.');
        }
        $erros = array();
        if (preg_match('/^\d{44}$/', $chave) !== 1) {
            $erros[$campoChave] = 'NF de ' . str_replace(' ', ' tipo ', $tipo) . ' exige em cada item a chave do documento referenciado, com 44 dígitos.';
        }
        if ($semItem && $item !== '') {
            $erros[$campoItem] = 'NF de débito tipo 03 não leva o número do item referenciado.';
        } elseif (!$semItem && (!ctype_digit($item) || (int) $item <= 0)) {
            $erros[$campoItem] = 'Informe o número do item do documento referenciado.';
        }
        $daNota = $contexto->banco?->consultar('SELECT T132_Id FROM T132 WHERE T132_T007_Id = ? LIMIT 1', array((string) $nota['T007_Id']));
        if (!is_array($daNota) || $daNota !== array()) {
            $erros += array($campoChave => is_array($daNota) ? 'A nota já tem documento referenciado no cabeçalho. Use um ou outro.' : ItensDaNota::FALHA);
        }
        return $erros;
    }

    /** @return array<string, mixed>|string|null o produto ativo da empresa, a recusa ou null na falha da base */
    private static function produto(Contexto $contexto, string $id): array|string|null
    {
        $linhas = $contexto->banco?->consultar(
            'SELECT D001_Descricao_Produto, D001_D037_Id, D009_Preco_1 FROM D009 JOIN D049 ON D049_Id = D009_D049_Id JOIN D001 ON D001_Id = D049_D001_Id'
            . " WHERE D009_Id = ? AND D009_C004_Id = ? AND D001_Flag_Ativo = 'S' AND IFNULL(D049_Flag_Ativo, '') != 'N'",
            array($id, $contexto->empresa)
        );
        return is_array($linhas) ? ($linhas[0] ?? self::PRODUTO) : null;
    }

    /** A nota do item, se é da empresa; senão, vazio. */
    private static function nota(Contexto $contexto, string $id): string
    {
        $linhas = ctype_digit($id)
            ? $contexto->banco?->consultar('SELECT T008_T007_Id FROM T008 JOIN T007 ON T007_Id = T008_T007_Id WHERE T008_Id = ? AND T007_C004_Id = ?', array($id, $contexto->empresa))
            : null;
        return is_array($linhas) ? (string) ($linhas[0]['T008_T007_Id'] ?? '') : '';
    }

    /** @return list<string>|false */
    private static function completar(Contexto $contexto, string $id, bool $novo): array|false
    {
        $passos = $contexto->banco === null ? '' : ItensDaNota::completar($contexto->banco, $id, $novo);
        return is_string($passos) ? false : array(DaNota::aindaAberta(self::nota($contexto, $id)), ...$passos);
    }

    private static function valor(array $campos, string $campo): string
    {
        return is_scalar($campos[$campo] ?? null) ? trim((string) $campos[$campo]) : '';
    }
}
