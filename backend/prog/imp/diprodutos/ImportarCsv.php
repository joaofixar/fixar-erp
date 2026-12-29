<?php

namespace Fx\Prog\Imp\Diprodutos;

use DomainException;
use Fx\Framework\Banco\Conexao;
use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Auditoria;
use Fx\Framework\Servico\Importacao;
use Fx\Prog\Imp\Di\Regras as DaDi;

/**
 * Os itens da D.I. por CSV, a planilha do despachante (importarCSV, IMP003.php:1870-2210; o manual, outro.php:216-300).
 *
 * Diferenças: produto e quantidade são obrigatórios; o número com letra é recusado (o banco o cortava) e também o
 * 1.000 sem vírgula, que lá virava 1; a vírgula vale como decimal; o produto é o da empresa; a coluna LI é o número da
 * L.I. desta D.I. (o Hardness gravava o texto no lugar do id); a D.I. com nota ou no estoque recusa. Como lá, o CSV não
 * olha a C031 permitirProdutosDuplicadosImportacao: o mesmo produto pode vir em duas adições.
 */
final class ImportarCsv
{
    public const TITULOS = array('PRODUTO', 'QUANTIDADE', 'UNIDADE', 'NCM', 'PRECO UNITARIO', 'ME', 'PESO UNITARIO', 'II', 'IPI', 'PIS', 'COFINS', 'ADICAO', 'ITEM', 'LOCAL',
        'AC_DRAWBACK', 'LI', 'ICMS', 'ICMS PRESUMIDO', 'REDUCAO ICMS', 'REDUCAO ICMS PRESUMIDO', 'ICMS PIS/COFINS', 'ICMS CREDITO PRESUMIDO');

    /** Título => a coluna, o que vale em branco e o maior valor que cabe nela. ICMS em branco fica vazio: o cálculo o pede. */
    private const NUMEROS = array(
        'QUANTIDADE' => array('T055_Quantidade', '0', 9999999), 'PRECO UNITARIO' => array('T055_Valor_Custo_Unitario', '0', 9999999999999), 'PESO UNITARIO' => array('T055_Peso_Kg_Liquido_Unitario', '0', 9999999999999),
        'II' => array('T055_Aliquota_Imposto_Importacao', '0', 999.99), 'IPI' => array('T055_Aliquota_IPI', '0', 999.99), 'PIS' => array('T055_Aliquota_PIS', '0', 999.99), 'COFINS' => array('T055_Aliquota_COFINS', '0', 999.99),
        'ICMS' => array('T055_Aliquota_ICMS', null, 999.99), 'ICMS PRESUMIDO' => array('T055_Aliquota_ICMS_Presumido', null, 999.99), 'REDUCAO ICMS' => array('T055_Percentual_Reducao_ICMS', null, 999.99),
        'REDUCAO ICMS PRESUMIDO' => array('T055_Percentual_Reducao_ICMS_Presumido', null, 999.99), 'ICMS PIS/COFINS' => array('T055_Aliquota_ICMS_PIS_COFINS', null, 999.99),
        'ICMS CREDITO PRESUMIDO' => array('T055_Aliquota_ICMS_Credito_Presumido', null, 999.99),
    );

    /** 1.000 é mil para quem digita e 1 para o banco: melhor perguntar do que errar a quantidade. */
    private const DUVIDOSO = '/^[1-9]\d{0,2}(\.\d{3})+$/';

    /** Título => a coluna de texto e o tamanho dela. */
    private const TEXTOS = array('ADICAO' => array('T055_Valor_Adicao', 10), 'ITEM' => array('T055_Adicao_Item', 5), 'AC_DRAWBACK' => array('T055_Item_Ac_Drawback', 20));

    /** @return array<string, mixed> */
    public static function comando(): array
    {
        return array(
            'nome' => 'importarCsv', 'rotulo' => 'Importar CSV', 'onde' => 'lista',
            'descricao' => 'Separado por ponto e vírgula, com os títulos na primeira linha: ' . implode(';', self::TITULOS) . '. PRODUTO e QUANTIDADE são obrigatórios. ME: 1 sim, 2 não. Números sem ponto de milhar: 1000 ou 1000,5.',
            'campos' => array(array('id' => 'csv', 'rotulo' => 'Arquivo', 'tipo' => 'arquivo', 'extensoes' => array('csv'), 'obrigatorio' => true)),
        );
    }

    public static function receber(Contexto $contexto, string $di, array $dados): array
    {
        $banco = $contexto->banco;
        if ($banco === null || !(new DaDi())->pertence($contexto, $di)) {
            return array('ok' => false, 'geral' => DaDi::SEM_DI);
        }
        $lido = Importacao::ler((string) ($dados['csv']['origem'] ?? ''), self::TITULOS);
        $erros = $lido['erros'];
        $itens = $marcas = array();
        foreach ($lido['linhas'] as $linha) {
            try {
                [$item, $daLinha, $marca] = self::item($contexto, $banco, $di, $linha['valores']);
            } catch (DomainException $falha) {
                return array('ok' => false, 'geral' => $falha->getMessage());
            }
            $itens[] = $item;
            $marcas = array_merge($marcas, $marca);
            array_push($erros, ...array_map(static fn (string $erro): array => array('linha' => $linha['linha'], 'mensagem' => $erro), $daLinha));
        }
        if ($erros !== array()) {
            return Importacao::recusa($erros);
        }
        if (!$banco->iniciar()) {
            return array('ok' => false, 'geral' => Importacao::FALHA_BANCO);
        }
        $trava = $banco->consultar('SELECT T075_Id FROM T075 WHERE T075_Id = ? AND T075_C004_Id = ? FOR UPDATE', array($di, $contexto->empresa));
        $recusa = $trava === false ? Importacao::FALHA_BANCO : DaDi::fechada($contexto, $di, 'O CSV não pode ser importado');
        foreach ($recusa === null ? $itens : array() as $item) {
            if (Itens::incluir($banco, array('T055_T075_Id' => $di) + $item) === null) {
                $recusa = Importacao::FALHA_BANCO;
                break;
            }
        }
        if ($recusa !== null || !$banco->confirmar()) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => $recusa ?? Importacao::FALHA_BANCO);
        }
        $auditoria = Auditoria::sql('U', 'T075', $di, array(), 'importar ' . count($itens) . ' itens por CSV', $contexto->usuario, $contexto->ip);
        if ($auditoria !== '') {
            $banco->executar($auditoria);
        }
        return array('ok' => true, 'chave' => '', 'mensagem' => 'CSV importado: ' . count($itens) . (count($itens) === 1 ? ' item' : ' itens') . '. Falta calcular.'
            . ($marcas === array() ? '' : ' Produto com mais de uma marca, confira a que entrou: ' . implode(', ', array_unique($marcas)) . '.'));
    }

    /** @return array{0: array<string, mixed>, 1: list<string>, 2: list<string>} o item, os erros da linha e o código que tem mais de uma marca */
    private static function item(Contexto $contexto, Conexao $banco, string $di, array $v): array
    {
        $erros = array();
        $ler = static fn (string $sql, array $valores): array => Itens::linhas($banco, $sql, $valores);
        $produtos = $v['PRODUTO'] === '' ? array() : $ler(
            "SELECT 'fx_di_csv_produto' AS fx_origem, D009_Id, D001_Codigo_Produto, D001_Descricao_Produto FROM D001 JOIN D049 ON D049_D001_Id = D001_Id JOIN D009 ON D009_D049_Id = D049_Id"
            . ' WHERE D001_Codigo_Produto = ? AND D009_C004_Id = ? ORDER BY D009_Id',
            array($v['PRODUTO'], $contexto->empresa)
        );
        $produto = $produtos[0] ?? null;
        if ($produto === null) {
            $erros[] = $v['PRODUTO'] === '' ? 'Informe o produto.' : 'O produto ' . $v['PRODUTO'] . ' não está cadastrado.';
        }
        $item = array('T055_D009_Id' => $produto['D009_Id'] ?? null, 'T055_Codigo_Produto' => $produto['D001_Codigo_Produto'] ?? null, 'T055_Descricao_Produto' => $produto['D001_Descricao_Produto'] ?? null,
            'T055_Flag_ME' => array('' => null, '1' => 'S', '2' => 'N')[$v['ME']] ?? null);
        if (!in_array($v['ME'], array('', '1', '2'), true)) {
            $erros[] = 'A coluna ME tem "' . $v['ME'] . '". Use 1 para sim ou 2 para não.';
        }
        foreach (self::NUMEROS as $titulo => [$coluna, $vazio, $maximo]) {
            $numero = $v[$titulo] === '' ? $vazio : self::numero($v[$titulo], $maximo);
            if (preg_match(self::DUVIDOSO, $v[$titulo]) === 1) {
                $erros[] = 'A coluna ' . $titulo . ' tem "' . $v[$titulo] . '", que pode ser milhar ou decimal. Escreva 1000 ou 1,000.';
            } elseif ($numero === false || ($titulo === 'QUANTIDADE' && (float) $numero <= 0)) {
                $erros[] = 'A coluna ' . $titulo . ' tem "' . $v[$titulo] . '", que não é um valor válido.';
            }
            $item[$coluna] = $numero === false ? null : $numero;
        }
        foreach (self::TEXTOS as $titulo => [$coluna, $tamanho]) {
            if (mb_strlen($v[$titulo]) > $tamanho) {
                $erros[] = 'A coluna ' . $titulo . ' passa de ' . $tamanho . ' caracteres.';
            }
            $item[$coluna] = $v[$titulo];
        }
        $item += array('T055_D037_Id' => null, 'T055_D005_Id' => null, 'T055_T066_Id' => null, 'T055_T270_Id' => null);
        if ($v['UNIDADE'] !== '') {
            $item['T055_D037_Id'] = $ler("SELECT 'fx_di_csv_unidade' AS fx_origem, D037_Id FROM D037 WHERE D037_Descricao_Unidade = ? ORDER BY D037_Id LIMIT 1", array($v['UNIDADE']))[0]['D037_Id'] ?? null;
            if ($item['T055_D037_Id'] === null) {
                $erros[] = 'A unidade ' . $v['UNIDADE'] . ' não está cadastrada.';
            }
        }
        if ($v['NCM'] !== '') {
            $item['T055_D005_Id'] = Itens::ncm($banco, $v['NCM']);
            if ($item['T055_D005_Id'] === null) {
                $erros[] = 'A NCM ' . $v['NCM'] . ' não está cadastrada.';
            }
        }
        if ($v['LOCAL'] !== '' && $produto !== null) {
            $item['T055_T066_Id'] = $ler(
                "SELECT 'fx_di_csv_local' AS fx_origem, T066_Id FROM T066 JOIN D004 ON D004_Id = T066_D004_Id WHERE T066_D009_Id = ? AND D004_Local = ? ORDER BY T066_Id LIMIT 1",
                array($produto['D009_Id'], $v['LOCAL'])
            )[0]['T066_Id'] ?? null;
            if ($item['T055_T066_Id'] === null) {
                $erros[] = 'A locação ' . $v['LOCAL'] . ' não está cadastrada no produto.';
            }
        }
        if ($v['LI'] !== '') {
            $item['T055_T270_Id'] = $ler("SELECT 'fx_di_csv_li' AS fx_origem, T270_Id FROM T270 WHERE T270_T075_Id = ? AND T270_Numero_LI = ? ORDER BY T270_Id LIMIT 1", array($di, $v['LI']))[0]['T270_Id'] ?? null;
            if ($item['T055_T270_Id'] === null) {
                $erros[] = 'A L.I. ' . $v['LI'] . ' não está nesta D.I.';
            }
        }
        return array($item, $erros, count($produtos) > 1 ? array($v['PRODUTO']) : array());
    }

    /** 1.234,56 e 1234.56 valem o mesmo. Sem vírgula, o ponto é decimal, como no Hardness. */
    private static function numero(string $texto, float $maximo): string|false
    {
        $numero = str_contains($texto, ',') ? str_replace(array('.', ','), array('', '.'), $texto) : $texto;
        return preg_match('/^\d+(\.\d+)?$/', $numero) === 1 && (float) $numero <= $maximo ? $numero : false;
    }
}
