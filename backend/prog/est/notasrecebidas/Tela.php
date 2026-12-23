<?php

namespace Fx\Prog\Est\Notasrecebidas;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;
use Fx\Prog\Est\Srm\Chamada;

/**
 * Notas fiscais recebidas (est004 do Hardness, menu Estoque > Notas Fiscais Recebidas [21]): a lista,
 * a ficha (Formulario.php), os itens, o frete NFS e as parcelas. Entra na faixa do S.R.M. e no menu
 * Estoque > Notas Fiscais Recebidas.
 */
final class Tela extends Base
{
    public const ABAS = array('produtos' => 'Produtos', 'internos' => 'Recebimentos internos', 'emails' => 'Recebidas por e-mail');

    public function permissao(): ?int
    {
        // backend/menu/entradas.php: Estoque > Notas Fiscais Recebidas [21].
        return 21;
    }

    public function nome(): string
    {
        return 'Notas fiscais';
    }

    public function titulo(): string
    {
        return 'Nota fiscal recebida';
    }

    /** A nota abre em ficha (est004TabEditarNotaFiscal, tab.php:62). */
    public function edicao(): string
    {
        return 'ficha';
    }

    /** Produtos ao lado (est004ContentProdutosNota) e parcelas (est004ContentPagamentoNota). */
    public function filhas(): array
    {
        return array(
            'produtos' => array('rotulo' => 'Produtos', 'tela' => 'est/notaprodutos', 'coluna' => 'T014_T013_Id', 'edicao' => 'aoLado'),
            'parcelas' => array('rotulo' => 'Parcelas', 'tela' => 'est/notaparcelas', 'coluna' => 'T154_T013_Id'),
            'oc' => array('rotulo' => 'Itens da OC', 'tela' => 'est/notaimportaroc', 'vinculo' => 'T224_D024_Id = (SELECT T013_D024_Id FROM T013 WHERE T013_Id = {pai})'),
            'os' => array('rotulo' => 'Itens da OS', 'tela' => 'est/notaimportaros', 'vinculo' => 'T128_D024_Id = (SELECT T013_D024_Id FROM T013 WHERE T013_Id = {pai})'),
            'notas' => array('rotulo' => 'Itens de outra nota', 'tela' => 'est/notaimportaritens', 'vinculo' => 'T007_D024_Id = (SELECT T013_D024_Id FROM T013 WHERE T013_Id = {pai})'),
            'cartas' => array('rotulo' => 'Carta de correção', 'tela' => 'est/notacartas', 'coluna' => 'T323_T013_Id'),
            'observacoes' => array('rotulo' => 'Observações', 'tela' => 'est/notaobservacoes', 'coluna' => 'T297_T013_Id'),
            'obrigacoes' => array('rotulo' => 'Obrigações', 'tela' => 'est/notaobrigacoes', 'vinculo' => 'T298_T297_Id IN (SELECT T297_Id FROM T297 WHERE T297_T013_Id = {pai})'),
            'ciap' => array('rotulo' => 'CIAP', 'tela' => 'est/notaciap', 'vinculo' => 'T316_T014_Id IN (SELECT T014_Id FROM T014 WHERE T014_T013_Id = {pai})'),
        );
    }

    /** Totalizar, ratear o frete da NFS e gerar as parcelas. */
    public function comandos(Contexto $contexto, ?string $acaoId): array
    {
        if ($acaoId === null || !$this->regras()->pertence($contexto, $acaoId)) {
            return array();
        }
        return array(
            array('nome' => 'verificar', 'rotulo' => 'Verificar', 'campos' => array(
                array('id' => 'confirmar', 'rotulo' => 'Finalizar mesmo com CFOP sem estoque', 'tipo' => 'escolha', 'opcoes' => array('N' => 'Não', 'S' => 'Sim'), 'valor' => 'N'),
            )),
            array('nome' => 'compras', 'rotulo' => 'Finalizar compras'),
            array('nome' => 'estoque', 'rotulo' => 'Finalizar estoque', 'campos' => array(
                array('id' => 'confirmar', 'rotulo' => 'Finalizar mesmo com CFOP sem estoque', 'tipo' => 'escolha', 'opcoes' => array('N' => 'Não', 'S' => 'Sim'), 'valor' => 'N'),
            )),
            array('nome' => 'financeiro', 'rotulo' => 'Finalizar financeiro'),
            array('nome' => 'reprocessar', 'rotulo' => 'Reprocessar histórico'),
            array('nome' => 'cancelar', 'rotulo' => 'Cancelar', 'campos' => array(
                array('id' => 'motivo', 'rotulo' => 'Motivo', 'tipo' => 'texto', 'obrigatorio' => true),
            )),
            array('nome' => 'reverter', 'rotulo' => 'Reverter cancelamento'),
            array('nome' => 'excluir', 'rotulo' => 'Excluir', 'perigo' => true),
            array('nome' => 'totalizar', 'rotulo' => 'Totalizar'),
            array('nome' => 'ratear', 'rotulo' => 'Ratear frete NFS', 'campos' => array(
                array('id' => 'destino', 'rotulo' => 'Nota de produtos', 'tipo' => 'texto', 'obrigatorio' => true),
                array('id' => 'forma', 'rotulo' => 'Forma', 'tipo' => 'escolha', 'opcoes' => Formulario::RATEIOS, 'valor' => '1'),
                array('id' => 'valor', 'rotulo' => 'Valor da NFS', 'tipo' => 'texto', 'obrigatorio' => true),
            )),
            array('nome' => 'baixar', 'rotulo' => 'Baixar XML', 'arquivo' => true),
            array('nome' => 'locacao', 'rotulo' => 'Preencher locação'),
            array('nome' => 'wms', 'rotulo' => 'Enviar ao WMS'),
            array('nome' => 'cancelarWms', 'rotulo' => 'Cancelar no WMS'),
            array('nome' => 'parcelas', 'rotulo' => 'Gerar parcelas', 'campos' => array(
                array('id' => 'numero', 'rotulo' => 'Parcelas', 'tipo' => 'texto', 'obrigatorio' => true),
                array('id' => 'intervalo', 'rotulo' => 'Intervalo em dias', 'tipo' => 'texto', 'obrigatorio' => true),
                array('id' => 'portador', 'rotulo' => 'Portador', 'tipo' => 'texto'),
            )),
            // O fornecedor do cabeçalho abre o S.R.M. (est004/outro.php:51).
            Chamada::comando(),
        );
    }

    public function abasDaLista(): array
    {
        return self::ABAS;
    }

    public function gradeDaAba(string $nome, Contexto $contexto): ?Definicao
    {
        return match ($nome) {
            'produtos' => Grade::produtos($contexto),
            'internos' => Recebimentos::internos($contexto),
            'emails' => Recebimentos::emails($contexto),
            default => null,
        };
    }

    /** est004FormImportarXML (form.php:270): XML ou ZIP, com incluir itens e cadastrar a CFOP. */
    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        if ($aba === 'internos') {
            return array(array(
                'nome' => 'receber',
                'rotulo' => 'Receber',
                'campos' => array(array('id' => 'origem', 'rotulo' => 'Nota de origem', 'tipo' => 'texto', 'obrigatorio' => true)),
            ));
        }
        if ($aba === 'emails') {
            return array(array(
                'nome' => 'importarEmail',
                'rotulo' => 'Importar XML',
                'campos' => array(
                    array('id' => 'email', 'rotulo' => 'E-mail', 'tipo' => 'texto', 'obrigatorio' => true),
                    array('id' => 'indice', 'rotulo' => 'Anexo', 'tipo' => 'texto', 'valor' => '0'),
                ),
            ));
        }
        if ($aba !== '') {
            return array();
        }
        $simNao = array('S' => 'Sim', 'N' => 'Não');
        return array(array(
            'nome' => 'importarXml',
            'rotulo' => 'Importar XML',
            'onde' => 'lista',
            'campos' => array(
                array('id' => 'xml', 'rotulo' => 'Arquivo', 'tipo' => 'arquivo', 'extensoes' => array('xml', 'zip')),
                array('id' => 'incluirItens', 'rotulo' => 'Incluir itens', 'tipo' => 'escolha', 'opcoes' => $simNao, 'valor' => 'S'),
                array('id' => 'cadastrarCfop', 'rotulo' => 'Cadastrar CFOP', 'tipo' => 'escolha', 'opcoes' => $simNao, 'valor' => 'N'),
                array('id' => 'vincularOc', 'rotulo' => 'Vincular OC', 'tipo' => 'escolha', 'opcoes' => $simNao, 'valor' => 'N'),
            ),
        ));
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        if ($nome === 'importarXml') {
            $arquivo = $dados['xml'] ?? array();
            return Importar::receber(
                $contexto,
                is_array($arquivo) ? $arquivo : array(),
                ($dados['incluirItens'] ?? '') === 'S',
                ($dados['cadastrarCfop'] ?? '') === 'S',
                ($dados['vincularOc'] ?? '') === 'S',
            );
        }
        $id = (string) ($dados['chave'] ?? '');
        if ($nome === 'srm') {
            return Chamada::abrir($contexto, 'T013', $id);
        }
        $confirmar = (string) ($dados['confirmar'] ?? '');
        return Nota::protegido(static fn (): ?array => match ($nome) {
            'verificar' => Finalizar::verificar($contexto, $id, $confirmar),
            'compras' => Finalizar::compras($contexto, $id),
            'estoque' => Finalizar::estoque($contexto, $id, $confirmar),
            'financeiro' => Finalizar::financeiro($contexto, $id),
            'reprocessar' => Finalizar::reprocessar($contexto, $id),
            'cancelar' => Finalizar::cancelar($contexto, $id, (string) ($dados['motivo'] ?? '')),
            'reverter' => Finalizar::reverter($contexto, $id),
            'excluir' => Finalizar::excluir($contexto, $id),
            'totalizar' => Totais::totalizar($contexto, $id),
            'ratear' => Frete::ratear($contexto, $id, (string) ($dados['destino'] ?? ''), (string) ($dados['forma'] ?? ''), (string) ($dados['valor'] ?? '')),
            'baixar' => Recebimentos::baixar($contexto, $id),
            'locacao' => Fiscal::locacao($contexto, $id),
            'wms' => Fiscal::enviarWms($contexto, $id),
            'cancelarWms' => Fiscal::cancelarWms($contexto, $id),
            'receber' => Recebimentos::receber($contexto, (string) ($dados['origem'] ?? '')),
            'importarEmail' => Recebimentos::importarEmail($contexto, (string) ($dados['email'] ?? ''), (string) ($dados['indice'] ?? '0')),
            'parcelas' => Parcelas::gerar($contexto, $id, $dados),
            default => null,
        });
    }
}
