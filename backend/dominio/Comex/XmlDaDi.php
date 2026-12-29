<?php

namespace Fx\Dominio\Comex;

use DomainException;
use DOMDocument;
use DOMElement;

/**
 * Lê o XML da D.I. do Siscomex (ImportarXML, IMP003.php:2609-3055). Os números vêm inteiros, com as casas implícitas
 * (trataNumeros), e as datas em AAAAMMDD.
 *
 * Diferenças: confere o arquivo (o Hardness seguia com o que lesse) e soma os pagamentos da mesma receita, em vez de
 * ficar com o último. O campo que o arquivo não traz não muda na D.I. (lá, virava vazio ou zero).
 */
final class XmlDaDi
{
    public const INVALIDO = 'O arquivo não é um XML válido, ou está cortado.';
    public const OUTRO = 'O XML não é o de uma D.I.';
    public const VARIAS = 'O XML tem mais de uma D.I. Envie uma por arquivo.';

    /** Código de receita => o imposto, no nome da coluna da T075 (IMP003.php:2905-2913). */
    public const RECEITAS = array('7811' => 'SISCOMEX', '1038' => 'IPI', '5629' => 'COFINS', '5602' => 'PIS', '0086' => 'Imposto_Importacao');

    /**
     * @return array{numero: string, cnpj: string, cabecalho: array<string, string>, despesas: array<int, string>, itens: list<array<string, string>>, pagamentos: list<array{imposto: string, valor: string, data: ?string}>}|string
     *     cabecalho: coluna da T075 => valor, sem as que o arquivo não traz; despesas: tipo da T168 => reais; texto = por que o arquivo não serve
     */
    public static function ler(string $xml): array|string
    {
        $anterior = libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        $ok = $xml !== '' && $dom->loadXML($xml, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($anterior);
        if (!$ok) {
            return self::INVALIDO;
        }
        $declaracoes = $dom->getElementsByTagName('declaracaoImportacao');
        $di = $declaracoes->item(0);
        if ($di === null || $declaracoes->length > 1) {
            return $di === null ? self::OUTRO : self::VARIAS;
        }
        try {
            return self::declaracao($di);
        } catch (DomainException $recusa) {
            return $recusa->getMessage();
        }
    }

    private static function declaracao(DOMElement $di): array
    {
        $numero = self::texto($di, 'numeroDI');
        $cnpj = self::texto($di, 'importadorNumero');
        $registro = self::data($di, 'dataRegistro');
        if (preg_match('/^\d{10}$/', $numero) !== 1) {
            throw new DomainException('O XML está sem o número da D.I.');
        }
        if (preg_match('/^\d{14}$/', $cnpj) !== 1) {
            throw new DomainException('O XML está sem o CNPJ do importador.');
        }
        if ($registro === null) {
            throw new DomainException('O XML está sem a data de registro.');
        }
        $pagamentos = self::pagamentos($di);
        $impostos = array_fill_keys(array_map(static fn (string $i): string => 'T075_Valor_' . $i, self::RECEITAS), 0.0);
        foreach ($pagamentos as $pagamento) {
            $impostos['T075_Valor_' . $pagamento['imposto']] += (float) $pagamento['valor'];
        }
        $impostos = array_map(static fn (float $v): string => number_format($v, 2, '.', ''), $impostos);
        $reais = self::numero($di, 'localEmbarqueTotalReais');
        $dolares = self::numero($di, 'localEmbarqueTotalDolares');
        $icms = $di->getElementsByTagName('icms')->item(0);
        return array(
            'numero' => $numero,
            'cnpj' => $cnpj,
            'cabecalho' => array_filter(array(
                'T075_Numero_DI' => substr($numero, 0, 2) . '/' . substr($numero, 2, 7) . '-' . substr($numero, -1),
                'T075_CNPJ_Importador' => self::cnpj($cnpj),
                'T075_Data_Emissao_DI' => $registro,
                'T075_Data_Embarque' => self::data($di, 'conhecimentoCargaEmbarqueData'),
                'T075_Valor_VMLE' => $dolares,
                'T075_Valor_VMLD' => self::numero($di, 'localDescargaTotalDolares'),
                'T075_Cotacao_ME' => (float) $reais > 0 && (float) $dolares > 0 ? number_format((float) $reais / (float) $dolares, 4, '.', '') : null,
                'T075_Valor_Frete' => self::numero($di, 'freteTotalDolares'),
                'T075_Valor_Seguro' => self::numero($di, 'seguroTotalDolares'),
                'T075_Peso_Bruto' => self::numero($di, 'cargaPesoBruto', 5),
                'T075_Peso_Liquido' => self::numero($di, 'cargaPesoLiquido', 5),
                'T075_Valor_ICMS' => $icms === null ? null : self::numero($icms, 'valorTotalIcms'),
            ) + $impostos, static fn (?string $v): bool => $v !== null),
            // T168_Tipo_Despesa: 3 seguro, 4 SISCOMEX, 6 frete. THC e AFRMM não vêm no XML (IMP003.php:3075-3079).
            'despesas' => array_filter(array(3 => self::numero($di, 'seguroTotalReais'), 4 => $impostos['T075_Valor_SISCOMEX'], 6 => self::numero($di, 'freteTotalReais')), static fn (?string $v): bool => $v !== null),
            'itens' => self::itens($di),
            'pagamentos' => $pagamentos,
        );
    }

    /** As mercadorias de cada adição; a NCM e as alíquotas são da adição. @return list<array<string, string>> */
    private static function itens(DOMElement $di): array
    {
        $adicoes = $di->getElementsByTagName('adicao');
        if ((int) self::texto($di, 'totalAdicoes') !== $adicoes->length) {
            throw new DomainException('O XML diz ter ' . (int) self::texto($di, 'totalAdicoes') . ' adições e traz ' . $adicoes->length . '. O arquivo está incompleto.');
        }
        if ($adicoes->length === 0) {
            throw new DomainException('O XML não traz itens.');
        }
        $itens = array();
        foreach ($adicoes as $adicao) {
            $daAdicao = array(
                'Valor_Adicao' => self::texto($adicao, 'numeroAdicao'),
                'ncm' => self::texto($adicao, 'dadosMercadoriaCodigoNcm'),
                'Aliquota_Imposto_Importacao' => self::numero($adicao, 'iiAliquotaAdValorem') ?? '0.00',
                'Aliquota_IPI' => self::numero($adicao, 'ipiAliquotaAdValorem') ?? '0.00',
                'Aliquota_PIS' => self::numero($adicao, 'pisPasepAliquotaAdValorem') ?? '0.00',
                'Aliquota_COFINS' => self::numero($adicao, 'cofinsAliquotaAdValorem') ?? '0.00',
            );
            $mercadorias = $adicao->getElementsByTagName('mercadoria');
            if ($mercadorias->length === 0) {
                throw new DomainException('A adição ' . $daAdicao['Valor_Adicao'] . ' do XML não traz itens.');
            }
            foreach ($mercadorias as $mercadoria) {
                $sequencia = self::texto($mercadoria, 'numeroSequencialItem');
                $quantidade = self::numero($mercadoria, 'quantidade', 5);
                $unitario = self::numero($mercadoria, 'valorUnitario', 7);
                if ((float) $quantidade <= 0 || $unitario === null) {
                    throw new DomainException('A adição ' . $daAdicao['Valor_Adicao'] . ', item ' . $sequencia . ', está sem ' . ($unitario === null ? 'valor unitário.' : 'quantidade.'));
                }
                $itens[] = $daAdicao + array(
                    'Adicao_Item' => $sequencia,
                    'Descricao_Produto' => self::texto($mercadoria, 'descricaoMercadoria'),
                    'Quantidade' => (string) $quantidade,
                    'Valor_Custo_Unitario' => $unitario,
                );
            }
        }
        return $itens;
    }

    /** @return list<array{imposto: string, valor: string, data: ?string}> */
    private static function pagamentos(DOMElement $di): array
    {
        $pagamentos = array();
        foreach ($di->getElementsByTagName('pagamento') as $pagamento) {
            $imposto = self::RECEITAS[self::texto($pagamento, 'codigoReceita')] ?? null;
            $valor = self::numero($pagamento, 'valorReceita');
            if ($imposto !== null && (float) $valor > 0) {
                $pagamentos[] = array('imposto' => $imposto, 'valor' => (string) $valor, 'data' => self::data($pagamento, 'dataPagamento'));
            }
        }
        return $pagamentos;
    }

    public static function cnpj(string $digitos): string
    {
        return vsprintf('%s%s.%s%s%s.%s%s%s/%s%s%s%s-%s%s', str_split($digitos));
    }

    private static function texto(DOMElement $de, string $tag): string
    {
        return trim((string) $de->getElementsByTagName($tag)->item(0)?->textContent);
    }

    /** trataNumeros (IMP003.php): 12345 com 2 casas é 123.45. Null quando o arquivo não traz. */
    private static function numero(DOMElement $de, string $tag, int $casas = 2): ?string
    {
        $texto = self::texto($de, $tag);
        if ($texto === '') {
            return null;
        }
        if (!ctype_digit($texto)) {
            throw new DomainException('O campo ' . $tag . ' do XML não é um número: ' . mb_substr($texto, 0, 30) . '.');
        }
        return substr_replace(str_pad(ltrim($texto, '0'), $casas + 1, '0', STR_PAD_LEFT), '.', -$casas, 0);
    }

    private static function data(DOMElement $de, string $tag): ?string
    {
        return preg_match('/^(\d{4})(\d\d)(\d\d)$/', self::texto($de, $tag), $d) === 1 && checkdate((int) $d[2], (int) $d[3], (int) $d[1])
            ? $d[1] . '-' . $d[2] . '-' . $d[3] : null;
    }
}
