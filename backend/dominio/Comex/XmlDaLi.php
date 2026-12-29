<?php

declare(strict_types=1);

namespace Fx\Dominio\Comex;

/**
 * O lote de L.I. para o LI Web da Receita (GerarXMLLI, src/hardness3/bibliotecas/classes/IMP003.php:1549-1844), com os
 * elementos na ordem de lá, inclusive os nomes com erro de grafia. Só monta o arquivo: quem registra é o despachante.
 *
 * Diferenças: a NCM é a dos itens da L.I. (o Hardness casa a L.I. com o item de mesmo id, IMP003.php:1638); o responsável
 * pelo fabricante sai com o contato (lá, o nome da coluna); o tipo do importador é sempre jurídica, porque o
 * identificador é o CNPJ da empresa (lá, o do fornecedor); e `&` e `<` saem escapados.
 */
final class XmlDaLi
{
    /**
     * @param list<array<string, mixed>> $lis T270 com T075, C004 e D024
     * @param array<int, list<array<string, mixed>>> $itens T270_Id => os itens dela
     */
    public static function montar(array $lis, array $itens): string
    {
        $dom = new \DOMDocument('1.0', 'UTF-8');
        $dom->formatOutput = true;
        $lote = $dom->appendChild($dom->createElement('lote-li'));
        foreach (array(
            'xsi:schemaLocation' => 'http://www.serpro.gov.br/liweb/schema/LoteLiWeb.html LoteLiWeb.xsd',
            'xmlns:xsi' => 'http://www.w3.org/2001/XMLSchema-instance',
            'xmlns' => 'http://www.serpro.gov.br/liweb/schema/LoteLiWeb.html',
            'idArquivoLote' => 'A00001',
        ) as $nome => $valor) {
            $lote->setAttribute($nome, $valor);
        }
        foreach ($lis as $li) {
            self::anexar($dom, $lote, array(array('li', self::li($li, $itens[(int) $li['T270_Id']] ?? array()))));
        }
        return (string) $dom->saveXML();
    }

    /**
     * @param array<string, mixed> $l
     * @param list<array<string, mixed>> $itens
     * @return list<array{0: string, 1: mixed}>
     */
    private static function li(array $l, array $itens): array
    {
        $pessoa = $l['D024_Flag_Pessoa_Fisica_Juridica'] === 'J' ? '1' : '2';
        $ncm = $itens[0]['D005_Classificacao_Fiscal'] ?? '';
        $detalhes = array();
        foreach ($itens as $i => $item) {
            array_push(
                $detalhes,
                array('numero-sequencial-produto', $i + 1),
                array('nome-unidade-medida-comercializada', $item['D037_Unidade']),
                array('peso-liquido', $item['T055_Peso_Kg_Liquido_Unitario']),
                array('qtd-mercadoria-unidade-xcomercializada', $item['T055_Quantidade']),
                array('qtd-mercadoria-unidade-estatistica', $item['T055_Quantidade']),
                array('valor-unidade-condicao-venda', $item['T055_Valor_Custo_Unitario']),
                array('valor-unidade-local-embarque', $item['T055_Valor_Custo_Unitario']),
                array('descricao-produto', $item['T055_Descricao_Produto']),
                array('marca', $item['D082_Marca']),
                array('modelo', ''),
                array('numero-serie', ''),
                array('ano-fabricacao', ''),
                array('item-ac-drawback', $item['T055_Item_Ac_Drawback']),
            );
        }
        return array(
            array('identificador-li', $l['T270_Numero_LI']),
            array('tipo-importador', '1'),
            array('identificacao-importador', $l['C004_Cnpj']),
            array('pais-procedencia-mercadoria', $l['D030_Nome_Pais']),
            array('codigo-urf-entrada', $l['T075_Codigo_URF_Entrada']),
            array('codigo-urf-despacho', $l['T075_Codigo_URF_Despacho']),
            array('texto-informacoes-complementares', $l['T270_Informacoes_Complementares']),
            array('tipo-fornecedor', $pessoa),
            array('fornecedor-estrangeiro-nome', $l['D024_Nome_Empresa']),
            array('fornecedor-estrangeiro-email', $l['D024_E_Mail']),
            array('fornecedor-estrangeiro-responsavel', $l['D024_Nome_Contato']),
            array('pais-aquisicao-mercadoria', $l['D030_Nome_Pais']),
            array('fornecedor-estrangeiro-logradouro', $l['D024_Endereco']),
            array('fornecedor-estrangeiro-numero', $l['D024_Numero']),
            array('fornecedor-estrangeiro-complemento', $l['D024_Complemento']),
            array('fornecedor-estrangeiro-cidade', $l['D020_Nome_Cidade']),
            array('fornecedor-estrangeiro-uf', $l['D018_UF']),
            array('fabricante-nome', $l['D024_Nome_Empresa']),
            array('fabricante-email', $l['D024_E_Mail']),
            array('fabricante-responsavel', $l['D024_Nome_Contato']),
            array('fabricante-endereco-logradoudo', $l['D024_Endereco']),
            array('fabricante-endereco-numero', $l['D024_Numero']),
            array('fabricante-endereco-complemento', $l['D024_Complemento']),
            array('fabricante-endereco-cidade', $l['D020_Nome_Cidade']),
            array('fabricante-endereco-estado', $l['D018_UF']),
            array('pais-origem-mercadoria', $l['D030_Nome_Pais']),
            array('subitem-ncm', $ncm),
            array('codigo-mercadoria-naladi', $ncm),
            array('codigo-moeda', $l['T075_Codigo_Moeda']),
            array('codigo-incoterms', $l['T075_Codigo_Incoterms']),
            array('condicao-mercadoria', $l['T075_Condicao_Mercadoria']),
            array('tipo-enquadramento-material-usado', $l['T075_Enquadramento_Material_Usado']),
            array('tipo-operacao-enquadramento-material-usado', $l['T075_Operacao_Enquadramento_Material_Usado']),
            array('destaque-ncm', array(array('numero-destaque-ncm', $l['T270_Numero_Destaque_NCM']))),
            array('processo-anuente', array(array('numero-processo-anuente', $l['T270_Numero_Processo_Anuente']), array('sigla-orgao-anuente', $l['T270_Sigla_Orgao_Anuente']))),
            array('drawback-regime', $l['T075_Numero_Drawback_Importacao']),
            array('drawback-numero-ato-isencao', $l['T270_Drawback_Ato_Isencao']),
            array('drawback-numero-ato-suspencao', $l['T270_Drawback_Ato_Suspensao']),
            array('detalhe-ncm-item-drawback', $detalhes),
            array('regime-acordo-tributario', $l['T270_Regime_Acordo_Tributario']),
            array('fundamento-legal-regime', $l['T270_Fundamento_Legal_Regime']),
            array('tipo-acordo-tarifario', $l['T270_Tipo_Acordo_Tarifario']),
            array('codigo-acordo-aladi', $l['T270_Codigo_Acordo_Alardi']),
            array('cobertura-cambial', $l['T270_Cobertura_Cambial']),
            array('modalidade-pagamento', $l['T270_Modalidade_Pagamento']),
            array('numero-dias-limite-pagamento', $l['T270_Numero_Dias_Limite_Pagamento']),
            array('codigo-orgao-financeiro-internacional', $l['T270_Codigo_Orgao_Financeiro_Internacional']),
            array('codigo-motivo-sem-cobertura', $l['T270_Codigo_Motivo_Sem_Cobertura']),
            // Como no Hardness (IMP003.php:1823): o número da própria L.I.
            array('numero-li-substituida', $l['T270_Numero_LI']),
        );
    }

    /** @param list<array{0: string, 1: mixed}> $elementos */
    private static function anexar(\DOMDocument $dom, \DOMNode $pai, array $elementos): void
    {
        foreach ($elementos as [$nome, $valor]) {
            $elemento = $pai->appendChild($dom->createElement($nome));
            if (is_array($valor)) {
                self::anexar($dom, $elemento, $valor);
            } elseif ((string) $valor !== '') {
                // O XML não aceita caractere de controle, nem escapado.
                $elemento->appendChild($dom->createTextNode((string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', (string) $valor)));
            }
        }
    }
}
