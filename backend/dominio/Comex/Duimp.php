<?php

namespace Fx\Dominio\Comex;

/**
 * O que a resposta da DUIMP diz, nas colunas da D.I. (IMP006.php). Os impostos do item vêm calculados pela Receita, em
 * reais e pelo total do item, e o CustoDaImportacao os mantém (T055_Flag_Calculo_Manual = I).
 */
final class Duimp
{
    private const IMPOSTOS = array('II' => 'Imposto_Importacao', 'IPI' => 'IPI', 'PIS' => 'PIS', 'COFINS' => 'COFINS');

    /** A versão vigente, ou 0. */
    public static function versao(array $versoes): int
    {
        return (int) self::texto($versoes['versao'] ?? $versoes[0]['versao'] ?? '');
    }

    /**
     * Os itens da lista do cabeçalho ou da consulta de itens: número => o item como veio.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function lista(array $resposta): array
    {
        $lista = $resposta['itens'] ?? $resposta['itensDuimp'] ?? $resposta['result'] ?? (array_is_list($resposta) ? $resposta : array());
        $itens = array();
        foreach (is_array($lista) ? $lista : array() as $item) {
            $numero = is_array($item) ? self::numeroDoItem($item) : 0;
            if ($numero > 0) {
                $itens[$numero] = $item;
            }
        }
        ksort($itens);
        return $itens;
    }

    /** O número da adição, no item, na lista ou no cabeçalho (obterNumeroAdicaoItem, IMP006.php:1510-1555). */
    public static function adicao(int $numero, array $item, array $daLista, array $cabecalho): string
    {
        foreach (array($item, $daLista) as $fonte) {
            foreach (array($fonte, $fonte['adicao'] ?? null) as $onde) {
                foreach (array('numeroAdicao', 'adicao', 'numeroSequencialAdicao') as $campo) {
                    $valor = is_array($onde) ? self::texto($onde[$campo] ?? '') : '';
                    if ($valor !== '') {
                        return $valor;
                    }
                }
            }
        }
        foreach (is_array($cabecalho['adicoes'] ?? null) ? $cabecalho['adicoes'] : array() as $adicao) {
            if (is_array($adicao['itens'] ?? null) && in_array($numero, array_map(static fn (mixed $i): int => (int) self::texto($i), $adicao['itens']), true)) {
                return self::texto($adicao['numero'] ?? '');
            }
        }
        return '';
    }

    /** O produto do item no catálogo da Receita, ou null se falta uma parte da chave. @return array{responsavel: string, codigo: string, versao: string}|null */
    public static function produto(array $item): ?array
    {
        $produto = array('responsavel' => self::texto($item['produto']['niResponsavel'] ?? ''), 'codigo' => self::texto($item['produto']['codigo'] ?? ''), 'versao' => self::texto($item['produto']['versao'] ?? ''));
        return in_array('', $produto, true) ? null : $produto;
    }

    /** O primeiro código interno do produto no catálogo: é o nosso código de produto. */
    public static function codigoInterno(array $catalogo): string
    {
        $codigos = ($catalogo[0] ?? $catalogo)['codigosInterno'] ?? array();
        return (string) (current(array_filter(array_map(self::texto(...), is_array($codigos) ? $codigos : array()), static fn (string $c): bool => $c !== '')) ?: '');
    }

    /**
     * O item pronto para gravar (persistirItemT055, IMP006.php:760-925).
     *
     * @return array{adicao: string, ncm: string, codigoInterno: string, produto: string, versaoProduto: string, descricao: string, peso: float, campos: array<string, string>} campos: coluna da T055 => valor
     */
    public static function item(array $item, string $adicao, string $codigoInterno): array
    {
        $quantidade = self::numero($item['mercadoria']['quantidadeComercial'] ?? 0);
        $porUnidade = static fn (float $total): float => $quantidade > 0 ? $total / $quantidade : 0.0;
        $peso = self::numero($item['mercadoria']['pesoLiquido'] ?? 0);
        $frete = self::numero($item['condicaoVenda']['frete']['valorBRL'] ?? 0);
        $seguro = self::numero($item['condicaoVenda']['seguro']['valorBRL'] ?? 0);
        $unitario = self::numero($item['mercadoria']['valorUnitarioMoedaNegociada'] ?? 0);
        $campos = array(
            'T055_Quantidade' => self::casas($quantidade, 5),
            'T055_Valor_Custo_Unitario' => self::casas($unitario > 0 ? $unitario : $porUnidade(self::numero($item['condicaoVenda']['valorMoedaNegociada'] ?? 0)), 7),
            'T055_Peso_Kg_Liquido_Unitario' => self::casas($porUnidade($peso), 6),
            'T055_Peso_Kg_Liquido_Unitario_Fatura' => self::casas($porUnidade($peso), 6),
            'T055_Valor_Total_Frete' => self::casas($frete, 6),
            'T055_Valor_Frete' => self::casas($porUnidade($frete), 6),
            'T055_Valor_Total_Seguro' => self::casas($seguro, 6),
            'T055_Valor_Seguro' => self::casas($porUnidade($seguro), 6),
        );
        foreach (self::IMPOSTOS as $tipo => $nome) {
            $tributo = self::tributo($item, $tipo);
            $campos['T055_Aliquota_' . $nome] = self::casas(self::numero($tributo['memoriaCalculo']['valorAliquota'] ?? 0), 2);
            $campos['T055_Valor_Base_' . $nome] = self::casas(self::numero($tributo['memoriaCalculo']['baseCalculoBRL'] ?? 0), 6);
            $campos['T055_Valor_' . $nome] = self::casas(self::numero($tributo['valoresBRL']['calculado'] ?? 0), 6);
        }
        return array(
            'adicao' => $adicao, 'ncm' => (string) preg_replace('/\D/', '', self::texto($item['produto']['ncm'] ?? '')), 'codigoInterno' => $codigoInterno,
            'produto' => self::texto($item['produto']['codigo'] ?? ''), 'versaoProduto' => self::texto($item['produto']['versao'] ?? ''),
            'descricao' => self::texto($item['mercadoria']['descricao'] ?? ''), 'peso' => $peso, 'campos' => $campos,
        );
    }

    /**
     * O cabeçalho nas colunas da T075 (atualizarCabecalhoT075, IMP006.php:660-758). O imposto que o cabeçalho não traz
     * é a soma dos itens.
     *
     * @param array<int, array<string, mixed>> $itens de item()
     * @return array<string, string>
     */
    public static function cabecalho(array $duimp, array $itens): array
    {
        $siscomex = self::tributo($duimp, 'TAXA_UTILIZACAO');
        $campos = array(
            'T075_Numero_DI' => mb_substr(self::texto($duimp['identificacao']['numero'] ?? ''), 0, 30),
            'T075_CNPJ_Importador' => self::documento(self::texto($duimp['identificacao']['importador']['ni'] ?? '')),
            'T075_Data_Emissao_DI' => preg_match('/^\d{4}-\d{2}-\d{2}/', self::texto($duimp['identificacao']['dataRegistro'] ?? ''), $data) === 1 ? $data[0] : '',
        );
        // O que a DUIMP não diz fica como está na ficha.
        $campos = array_filter($campos, static fn (string $valor): bool => $valor !== '') + array(
            'T075_Valor_Frete' => self::casas(self::numero($duimp['carga']['frete']['valorMoedaNegociada'] ?? 0), 4),
            'T075_Valor_Seguro' => self::casas(self::numero($duimp['carga']['seguro']['valorMoedaNegociada'] ?? 0), 4),
            'T075_Valor_SISCOMEX' => self::casas(self::siscomex($siscomex), 4),
        );
        foreach (self::IMPOSTOS as $tipo => $nome) {
            $tributo = self::tributo($duimp, $tipo);
            $valor = self::numero($tributo['valoresBRL']['calculado'] ?? 0);
            // O IPI zerado no cabeçalho vale; nos outros, o zero é falta do dado (IMP006.php:709-722).
            $doCabecalho = $valor > 0 || ($tipo === 'IPI' && $tributo !== array());
            $campos['T075_Valor_' . $nome] = self::casas($doCabecalho ? $valor : self::soma($itens, 'T055_Valor_' . $nome), 4);
        }
        return $campos + array('T075_Peso_Liquido' => self::casas((float) array_sum(array_column($itens, 'peso')), 4), 'T075_Duimp_Situacao' => mb_substr(self::situacao($duimp), 0, 80));
    }

    /** As despesas do modelo 2 em reais, por T168_Tipo_Despesa: seguro, Siscomex e frete (IMP006.php:1080-1145). @return array<int, string> */
    public static function despesas(array $duimp, array $itens): array
    {
        return array(
            3 => self::casas(self::soma($itens, 'T055_Valor_Total_Seguro'), 4),
            4 => self::casas(self::siscomex(self::tributo($duimp, 'TAXA_UTILIZACAO')), 4),
            6 => self::casas(self::soma($itens, 'T055_Valor_Total_Frete'), 4),
        );
    }

    public static function situacao(array $duimp): string
    {
        return self::texto($duimp['situacao']['situacaoDuimp'] ?? '');
    }

    private static function numeroDoItem(array $item): int
    {
        foreach (array($item, $item['identificacao'] ?? null) as $onde) {
            foreach (array('numeroItem', 'numero', 'item', 'ordem', 'indice') as $campo) {
                $numero = is_array($onde) ? (int) self::texto($onde[$campo] ?? '') : 0;
                if ($numero > 0) {
                    return $numero;
                }
            }
        }
        return preg_match('#/itens/(\d+)(?:\?.*)?$#', self::texto($item['link'] ?? ''), $m) === 1 ? (int) $m[1] : 0;
    }

    private static function tributo(array $de, string $tipo): array
    {
        $tributos = $de['tributos']['tributosCalculados'] ?? array();
        foreach (is_array($tributos) ? $tributos : array() as $tributo) {
            if (is_array($tributo) && strtoupper(self::texto($tributo['tipo'] ?? '')) === $tipo) {
                return $tributo;
            }
        }
        return array();
    }

    /** A taxa: a recolher, a recolhida ou a calculada, a primeira que tiver valor (IMP006.php:1385-1400). */
    private static function siscomex(array $taxa): float
    {
        foreach (array('aRecolher', 'recolhido', 'calculado') as $campo) {
            $valor = self::numero($taxa['valoresBRL'][$campo] ?? 0);
            if ($valor > 0) {
                return $valor;
            }
        }
        return 0.0;
    }

    private static function soma(array $itens, string $coluna): float
    {
        return array_sum(array_map(static fn (array $item): float => (float) $item['campos'][$coluna], $itens));
    }

    private static function documento(string $texto): string
    {
        $digitos = (string) preg_replace('/\D/', '', $texto);
        return match (strlen($digitos)) {
            14 => XmlDaDi::cnpj($digitos),
            11 => vsprintf('%s%s%s.%s%s%s.%s%s%s-%s%s', str_split($digitos)),
            default => $digitos,
        };
    }

    private static function texto(mixed $valor): string
    {
        return is_scalar($valor) ? trim((string) $valor) : '';
    }

    /** Número do JSON ou texto brasileiro (toFloat, IMP006.php:1590-1601). */
    private static function numero(mixed $valor): float
    {
        $texto = self::texto($valor);
        return (float) (is_numeric($texto) ? $texto : str_replace(array('.', ','), array('', '.'), $texto));
    }

    private static function casas(float $valor, int $casas): string
    {
        return number_format($valor, $casas, '.', '');
    }
}
