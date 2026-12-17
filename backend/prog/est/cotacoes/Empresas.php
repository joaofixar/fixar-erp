<?php

namespace Fx\Prog\Est\Cotacoes;

use Fx\Framework\Contexto;
use Fx\Framework\Literal;
use Fx\Prog\Est\Cotacaoprodutos\Aliquotas;
use Fx\Prog\Est\Cotacaoprodutos\Cfop;
use Fx\Prog\Est\Cotacaoprodutos\Itens;

/**
 * Dividir a cotação e trocar a empresa, a tela Dividir do legado (est015/outro.php:380-440, empresa
 * escolhida em est015FormSelecionarEmpresa, form.php:3722-3790). Cada item troca o produto (D009)
 * pelo da empresa nova, ganha o CFOP da regra de compra dela e as alíquotas são refeitas. Tudo numa
 * transação: um item sem cadastro ou sem dado fiscal desfaz tudo.
 * Diferenças: o CFOP do cabeçalho fica como está (o retornaCFOP sem produto monta um SQL quebrado,
 * EST015.php:5220-5250); item já em OC (T225) não sai da cotação.
 */
final class Empresas
{
    public const SEM_ITENS = 'Não há itens selecionadas para dividir o pedido';
    public const EMPRESA = 'Escolha a empresa.';
    public const SEM_CADASTRO = 'Produto sem cadastro na empresa escolhida: ';

    /** As empresas ativas (form.php:3749). */
    public static function opcoes(Contexto $contexto): array
    {
        $linhas = $contexto->banco?->consultar("SELECT C004_Id, C004_Nome_Empresa FROM C004 WHERE C004_Flag_Ativo = 'S' ORDER BY C004_Nome_Empresa");
        return array_column(is_array($linhas) ? $linhas : array(), 'C004_Nome_Empresa', 'C004_Id');
    }

    /**
     * EST015::est015DividirOrcamento (EST015.php:5985-6148): os itens marcados vão para uma cotação
     * nova, cópia do cabeçalho na empresa escolhida. Os marcados são os da seleção da lista de
     * produtos (no legado, o T219_Flag_Dividir); serviços e trocas ficam.
     */
    public static function dividir(Contexto $contexto, string $cotacao, mixed $chaves, string $empresa): array
    {
        $ids = is_array($chaves) ? array_values(array_filter($chaves, static fn ($id): bool => is_string($id) && ctype_digit($id))) : array();
        if ($ids === array()) {
            return array('ok' => false, 'geral' => self::SEM_ITENS);
        }
        $banco = $contexto->banco;
        $copia = $banco?->consultar('SELECT * FROM T218 WHERE T218_Id = ' . $cotacao . ' AND T218_C004_Id = ' . $contexto->empresa);
        $itens = $banco?->consultar('SELECT T219_Id FROM T219 WHERE T219_T218_Id = ' . $cotacao . ' AND T219_Id IN (' . implode(', ', $ids) . ')');
        if (!is_array($copia) || !isset($copia[0]) || !is_array($itens) || count($itens) !== count($ids)) {
            return array('ok' => false, 'geral' => Itens::NAO_ACHADO);
        }
        return self::mover($contexto, $cotacao, $ids, $empresa, false, $copia[0]);
    }

    /** EST015::est015MudarFilial (EST015.php:5856-5984): a cotação inteira, itens e trocas, vai para a empresa escolhida. */
    public static function mudar(Contexto $contexto, string $cotacao, string $empresa): array
    {
        $itens = $contexto->banco?->consultar('SELECT T219_Id FROM T219 WHERE T219_T218_Id = ' . $cotacao);
        return self::mover($contexto, $cotacao, array_map('strval', array_column(is_array($itens) ? $itens : array(), 'T219_Id')), $empresa, true, array());
    }

    private static function mover(Contexto $contexto, string $cotacao, array $ids, string $empresa, bool $inteira, array $cabecalho): array
    {
        $banco = $contexto->banco;
        if (!ctype_digit($empresa) || !isset(self::opcoes($contexto)[$empresa])) {
            return array('ok' => false, 'erros' => array('empresa' => self::EMPRESA));
        }
        $faturado = $ids === array() ? array() : $banco->consultar('SELECT 1 FROM T225 WHERE T225_T219_Id IN (' . implode(', ', $ids) . ') LIMIT 1');
        if (is_array($faturado) && $faturado !== array()) {
            return array('ok' => false, 'geral' => Itens::FATURADA);
        }
        $nova = clone $contexto;
        $nova->empresa = (int) $empresa;
        $fornecedor = (string) (int) ($banco->consultar('SELECT T218_D024_Id FROM T218 WHERE T218_Id = ' . $cotacao)[0]['T218_D024_Id'] ?? 0);
        // O produto e o CFOP de cada item na empresa nova (EST015.php:6042-6067 e 5876-5900).
        $itens = array();
        foreach ($ids as $id) {
            $linha = $banco->consultar('SELECT T219_Codigo_Produto, Nova.D009_Id FROM T219 LEFT JOIN D009 AS Atual ON Atual.D009_Id = T219_D009_Id'
                . ' LEFT JOIN D009 AS Nova ON Nova.D009_D049_Id = Atual.D009_D049_Id AND Nova.D009_C004_Id = ' . $empresa . ' WHERE T219_Id = ' . $id);
            $produto = is_array($linha) ? (string) ($linha[0]['D009_Id'] ?? '') : '';
            if (!ctype_digit($produto)) {
                return array('ok' => false, 'geral' => self::SEM_CADASTRO . (string) ($linha[0]['T219_Codigo_Produto'] ?? $id));
            }
            $cfop = Cfop::doItem($nova, $fornecedor, $produto, '', '');
            $itens[$id] = array($produto, $cfop === '' ? '0' : $cfop);
        }
        $trocas = array();
        if ($inteira) {
            $linhas = $banco->consultar('SELECT T222_Id, Nova.D009_Id FROM T222 LEFT JOIN D009 AS Atual ON Atual.D009_Id = T222_D009_Id'
                . ' LEFT JOIN D009 AS Nova ON Nova.D009_D049_Id = Atual.D009_D049_Id AND Nova.D009_C004_Id = ' . $empresa . ' WHERE T222_T218_Id = ' . $cotacao);
            foreach (is_array($linhas) ? $linhas : array() as $troca) {
                if (!ctype_digit((string) ($troca['D009_Id'] ?? ''))) {
                    return array('ok' => false, 'geral' => self::SEM_CADASTRO . 'troca ' . $troca['T222_Id']);
                }
                $trocas[(string) $troca['T222_Id']] = (string) $troca['D009_Id'];
            }
        }

        if (!$banco->iniciar()) {
            return array('ok' => false, 'geral' => Itens::FALHA);
        }
        $falhou = static function () use ($banco): array {
            $banco->desfazer();
            return array('ok' => false, 'geral' => Itens::FALHA);
        };
        $destino = $cotacao;
        if ($inteira) {
            if ($banco->executar('UPDATE T218 SET T218_C004_Id = ' . $empresa . ' WHERE T218_Id = ' . $cotacao) === false) {
                return $falhou();
            }
        } else {
            // EST015.php:6001-6031: cópia de todo o cabeçalho, com a empresa nova.
            unset($cabecalho['T218_Id']);
            $cabecalho['T218_C004_Id'] = $empresa;
            $valores = array_map(static fn ($v): string => $v === null ? 'NULL' : Literal::texto((string) $v), $cabecalho);
            $destino = (string) $banco->executar('INSERT INTO T218 (' . implode(', ', array_keys($cabecalho)) . ') VALUES (' . implode(', ', $valores) . ')');
            if (!ctype_digit($destino) || (int) $destino === 0) {
                return $falhou();
            }
        }
        $passos = array();
        foreach ($itens as $id => [$produto, $cfop]) {
            // EST015.php:6072 (dividir) e 5919 (trocar a empresa).
            $passos[] = 'UPDATE T219 SET ' . ($inteira ? '' : 'T219_T218_Id = ' . $destino . ", T219_Flag_Dividir = 'N', ") . 'T219_C004_Id = ' . $empresa
                . ', T219_D009_Id = ' . $produto . ', T219_D006_Id = ' . $cfop . ' WHERE T219_Id = ' . $id;
        }
        foreach ($trocas as $id => $produto) {
            $passos[] = 'UPDATE T222 SET T222_C004_Id = ' . $empresa . ', T222_D009_Id = ' . $produto . ' WHERE T222_Id = ' . $id;
        }
        foreach ($passos as $sql) {
            if ($banco->executar($sql) === false) {
                return $falhou();
            }
        }
        // atualizarAliquotas da cotação de destino (EST015.php:6140 e 5975), com o item já na empresa nova.
        $passos = array();
        foreach (array_keys($itens) as $id) {
            $aliquotas = Aliquotas::doItem($nova, (string) $id);
            if ($aliquotas['erro'] !== '') {
                $banco->desfazer();
                return array('ok' => false, 'geral' => $aliquotas['erro']);
            }
            array_push($passos, ...$aliquotas['passos']);
        }
        array_push($passos, ...Itens::refazerCotacao($destino), ...($destino === $cotacao ? array() : Itens::refazerCotacao($cotacao)));
        foreach ($passos as $sql) {
            if ($banco->executar($sql) === false) {
                return $falhou();
            }
        }
        if (!$banco->confirmar()) {
            return $falhou();
        }
        return array('ok' => true, 'chave' => $destino);
    }
}
