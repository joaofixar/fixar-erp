<?php

namespace Fx\Prog\Imp\Di;

use Fx\Dominio\Comex\XmlDaLi;
use Fx\Framework\Contexto;

/**
 * O botão Gerar XML LI (src/hardness3/prog/imp/imp003/content.php:87 e 329-346): entrega o arquivo com todas as L.I. da
 * D.I. Não grava nada nem fala com a Receita.
 */
final class ArquivoDaLi
{
    public const SEM_LI = 'A D.I. não tem L.I. cadastrada.';

    public static function comando(Contexto $contexto, string $di): array
    {
        return array('nome' => 'gerarLi', 'rotulo' => 'Gerar XML da L.I.', 'arquivo' => true) + (self::lis($contexto, $di) === array() ? array('motivo' => self::SEM_LI) : array());
    }

    public static function gerar(Contexto $contexto, string $di, bool $confirmado): array
    {
        $lis = self::lis($contexto, $di);
        $linhas = $contexto->banco?->consultar(
            "SELECT 'fx_di_li_itens' AS fx_origem, T055_T270_Id, D005_Classificacao_Fiscal, D037_Unidade, T055_Peso_Kg_Liquido_Unitario, T055_Quantidade, T055_Valor_Custo_Unitario, T055_Descricao_Produto, D082_Marca, T055_Item_Ac_Drawback"
            . ' FROM T055 LEFT JOIN D005 ON D005_Id = T055_D005_Id LEFT JOIN D037 ON D037_Id = T055_D037_Id LEFT JOIN D009 ON D009_Id = T055_D009_Id LEFT JOIN D049 ON D049_Id = D009_D049_Id LEFT JOIN D082 ON D082_Id = D049_D082_Id'
            . ' WHERE T055_T075_Id = ? AND T055_T270_Id > 0 ORDER BY T055_Id',
            array($di)
        );
        if ($lis === null || !is_array($linhas)) {
            return array('ok' => false, 'geral' => Regras::FALHA);
        }
        if ($lis === array()) {
            return array('ok' => false, 'geral' => self::SEM_LI);
        }
        $itens = array();
        foreach ($linhas as $linha) {
            $itens[(int) $linha['T055_T270_Id']][] = $linha;
        }
        $avisos = array();
        foreach ($lis as $li) {
            $nome = 'L.I. ' . ((string) $li['T270_Numero_LI'] ?: $li['T270_Id']);
            $desta = $itens[(int) $li['T270_Id']] ?? array();
            if ($desta === array()) {
                $avisos[] = $nome . ' está sem item, e sai sem NCM.';
            } elseif (count(array_unique(array_column($desta, 'D005_Classificacao_Fiscal'))) > 1) {
                $avisos[] = $nome . ' tem mais de uma NCM, e sai com a do primeiro item.';
            }
        }
        if ($avisos !== array() && !$confirmado) {
            return array('ok' => false, 'confirmar' => implode(' ', $avisos) . ' Gerar o arquivo assim mesmo?');
        }
        return array('ok' => true, 'chave' => $di, 'arquivo' => array('nome' => 'xml-li-' . $di . '.xml', 'tipo' => 'application/xml', 'conteudo' => XmlDaLi::montar($lis, $itens)));
    }

    /** @return list<array<string, mixed>>|null null quando a leitura falha */
    private static function lis(Contexto $contexto, string $di): ?array
    {
        $linhas = $contexto->banco?->consultar(
            "SELECT 'fx_di_li' AS fx_origem, T270.*, C004_Cnpj, D030_Nome_Pais, D018_UF, D020_Nome_Cidade, D024_Flag_Pessoa_Fisica_Juridica, D024_Nome_Empresa, D024_E_Mail, D024_Nome_Contato, D024_Endereco, D024_Numero, D024_Complemento,"
            . ' T075_Numero_Drawback_Importacao, T075_Codigo_URF_Entrada, T075_Codigo_URF_Despacho, T075_Codigo_Moeda, T075_Codigo_Incoterms, T075_Condicao_Mercadoria, T075_Enquadramento_Material_Usado, T075_Operacao_Enquadramento_Material_Usado'
            . ' FROM T270 JOIN T075 ON T075_Id = T270_T075_Id LEFT JOIN C004 ON C004_Id = T075_C004_Id LEFT JOIN D024 ON D024_Id = T075_D024_Id LEFT JOIN D030 ON D030_Id = D024_D030_Id'
            . ' LEFT JOIN D020 ON D020_Id = D024_D020_Id LEFT JOIN D018 ON D018_Id = D024_D018_Id WHERE T270_T075_Id = ? AND T075_C004_Id = ? ORDER BY T270_Numero_LI, T270_Id',
            array($di, $contexto->empresa)
        );
        return is_array($linhas) ? array_values($linhas) : null;
    }
}
