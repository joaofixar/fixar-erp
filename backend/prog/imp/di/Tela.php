<?php

namespace Fx\Prog\Imp\Di;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;

/**
 * Declaração de Importação (imp003 do Hardness, src/hardness3/prog/imp/imp003): a lista, os produtos de todas as
 * D.I. e a ficha com os itens, as despesas, o XML, o Calcular, nos dois modelos de cálculo, a nota de entrada, a entrada
 * no estoque, a L.I., o checklist, os documentos, o e-mail, os títulos e a consulta da DUIMP. É a tela do menu
 * Importação: as etapas antes da D.I. ficam nas abas da lista, cada uma com a permissão dela (imp003/tab.php:14-31).
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // backend/menu/entradas.php: Comex > Importação [49].
        return 49;
    }

    public function nome(): string
    {
        return 'Declarações de importação';
    }

    public function titulo(): string
    {
        return 'Nova declaração de importação';
    }

    public function tituloEditar(): string
    {
        return 'Declaração de importação';
    }

    public function edicao(): string
    {
        return 'ficha';
    }

    /** excluirDI (IMP003.php:3591). */
    public function exclui(): bool
    {
        return true;
    }

    /** As abas da ficha (tab.php:60-125). */
    public function filhas(): array
    {
        return array(
            'produtos' => array('rotulo' => 'Produtos', 'tela' => 'imp/diprodutos', 'coluna' => 'T055_T075_Id', 'edicao' => 'aoLado'),
            'despesas' => array('rotulo' => 'Despesas', 'tela' => 'imp/didespesas', 'coluna' => 'T168_T075_Id'),
            'lis' => array('rotulo' => 'L.I.', 'tela' => 'imp/dilis', 'coluna' => 'T270_T075_Id'),
            'documentos' => array('rotulo' => 'Documentos', 'tela' => 'imp/didocumentos', 'coluna' => 'T155_T075_Id'),
            'checklist' => array('rotulo' => 'Checklist', 'tela' => 'imp/dichecklist', 'coluna' => 'T161_T075_Id'),
            'emails' => array('rotulo' => 'E-mail', 'tela' => 'imp/diemails', 'coluna' => 'T139_T075_Id'),
            'pagar' => array('rotulo' => 'Contas a pagar', 'tela' => 'imp/dipagar', 'coluna' => 'T015_T075_Id'),
            'receber' => array('rotulo' => 'Contas a receber', 'tela' => 'imp/direceber', 'coluna' => 'T002_T075_Id'),
        );
    }

    /** Os botões Importar XML, Calcular, Gerar NFe, Entrada estoque, Atualizar Custo, Gerar XML LI e Consultar DUIMP (content.php:81-95), e o E-mail. */
    public function comandos(Contexto $contexto, ?string $acaoId): array
    {
        if ($acaoId === null || $contexto->banco === null) {
            return array();
        }
        $motivo = Nota::jaTem($contexto->banco, $acaoId);
        return array(array('nome' => 'calcular', 'rotulo' => 'Calcular'), array('nome' => 'nota', 'rotulo' => 'Gerar NF-e') + ($motivo === null ? array() : array('motivo' => $motivo)), ...Estoque::comandos($contexto, $acaoId), ...ImportarXml::comandos($contexto, $acaoId), ConsultarDuimp::comando($contexto, $acaoId), ArquivoDaLi::comando($contexto, $acaoId), Email::comando($contexto, $acaoId));
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        $di = (string) ($dados['chave'] ?? '');
        $confirmado = ($dados['confirmado'] ?? '') === 'S';
        return match ($nome) {
            'calcular' => Calculo::gravar($contexto, $di, $confirmado),
            'nota' => Nota::gerar($contexto, $di, $confirmado),
            'estoque' => Estoque::entrar($contexto, $di, $confirmado),
            'custo' => Estoque::atualizarCusto($contexto, $di, $confirmado),
            'importarXml' => ImportarXml::receber($contexto, $di, $dados),
            'baixarXml' => ImportarXml::baixar($contexto, $di),
            'consultarDuimp' => ConsultarDuimp::consultar($contexto, $di, $confirmado),
            'gerarLi' => ArquivoDaLi::gerar($contexto, $di, $confirmado),
            'email' => Email::enviar($contexto, $di, $dados),
            default => null,
        };
    }

    public function abasDaLista(): array
    {
        return array(
            'produtos' => 'Produtos',
            // Com a C029 258 ou a 259; quem só tem a 259 abre a emergência.
            'compras' => array('rotulo' => 'Compras internacionais', 'tela' => array('imp/compras', 'imp/emergencia', 'imp/comprasemergencia', 'imp/montagensemergencia')),
            'quotation' => array('rotulo' => 'Quotation', 'tela' => 'imp/quotation'),
            'po' => array('rotulo' => 'Purchase Order', 'tela' => 'imp/po'),
        );
    }

    public function gradeDaAba(string $nome, Contexto $contexto): ?Definicao
    {
        return $nome === 'produtos' ? Grade::produtos($contexto) : null;
    }

    /** O processo e em que pé ele está: nota, estoque e divergência. */
    public function cabecalho(Contexto $contexto, array $valores, ?string $acaoId): array
    {
        if ($acaoId === null || $contexto->banco === null) {
            return array();
        }
        $linhas = $contexto->banco->consultar(
            "SELECT 'fx_di_cabecalho' AS fx_origem, T075_Numero_DI, T075_Modelo_Calculos, D024_Nome_Empresa, D119_Nome AS Despachante, "
            . Regras::NOTA . ' AS Nota, ' . Regras::ESTOQUE . ' AS Estoque, (SELECT COUNT(*) FROM T055 WHERE T055_T075_Id = T075_Id) AS Itens,'
            . ' (SELECT COUNT(*) FROM T055 WHERE T055_T075_Id = T075_Id AND IFNULL(T055_D009_Id, 0) = 0) AS SemProduto,'
            . " (SELECT COUNT(*) FROM T055 WHERE T055_T075_Id = T075_Id AND T055_Flag_Produto_Divergencia = 'S') AS Divergentes,"
            . ' (SELECT SUM(T055_Valor_Total_Preco_Nota_Fiscal) FROM T055 WHERE T055_T075_Id = T075_Id) AS TotalNota, (SELECT SUM(T055_Valor_Total_Custo_Final) FROM T055 WHERE T055_T075_Id = T075_Id) AS TotalCusto'
            . ' FROM T075 LEFT JOIN D024 ON D024_Id = T075_D024_Id LEFT JOIN D119 ON D119_Id = T075_D119_Id WHERE T075_Id = ? AND T075_C004_Id = ?',
            array($acaoId, $contexto->empresa)
        );
        $d = is_array($linhas) ? ($linhas[0] ?? null) : null;
        if ($d === null) {
            return array();
        }
        $nota = (string) ($d['Nota'] ?? '');
        $estoque = (string) ($d['Estoque'] ?? '');
        // Com nota, os valores são os dela: a D.I. que o Hardness calculou tem diferença de propósito (ADR 0073).
        $emDia = $nota !== '' || (int) ($d['Itens'] ?? 0) === 0 || Calculo::emDia($contexto, $acaoId);
        return array(
            'titulo' => 'D.I. ' . ((string) ($d['T075_Numero_DI'] ?? '') ?: $acaoId),
            'resumo' => array(
                array('rotulo' => 'Fornecedor', 'valor' => (string) ($d['D024_Nome_Empresa'] ?? '')),
                array('rotulo' => 'Despachante', 'valor' => (string) ($d['Despachante'] ?? '')),
                array('rotulo' => 'Itens', 'valor' => (string) ($d['Itens'] ?? '0')),
                array('rotulo' => 'Nota R$', 'valor' => number_format((float) ($d['TotalNota'] ?? 0), 2, ',', '.')),
                array('rotulo' => 'Custo R$', 'valor' => number_format((float) ($d['TotalCusto'] ?? 0), 2, ',', '.')),
            ),
            'selos' => array_values(array_filter(array(
                $nota === '' ? 'Sem NF-e' : 'NF-e ' . $nota,
                $estoque === '' ? 'Fora do estoque' : 'No estoque em ' . $estoque,
                (int) ($d['SemProduto'] ?? 0) > 0 ? $d['SemProduto'] . ' sem produto' : '',
                (int) ($d['Divergentes'] ?? 0) > 0 ? 'Com divergência' : '',
                'Modelo ' . ($d['T075_Modelo_Calculos'] ?? ''),
                $emDia ? '' : 'Cálculo pendente',
            ))),
        );
    }
}
