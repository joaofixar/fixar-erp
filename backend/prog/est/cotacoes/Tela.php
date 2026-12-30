<?php

namespace Fx\Prog\Est\Cotacoes;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;
use Fx\Prog\Est\Srm\Chamada;

/**
 * Cotações de compra (est015 do Hardness): a lista, as canceladas por motivo e os produtos cotados,
 * e a ficha da cotação com os produtos (ticket 17). No Hardness só abre pela faixa do S.R.M. (Cotação Compra, C029 170,
 * srm001/tab.php:44-46). "Prod. x Forn." está comentada na faixa (srm001/tab.php:172) e não migra;
 * "Por grupo" abre de uma cotação (est015/content.php:1388) e vem com a cotação (tickets 17 a 21).
 */
final class Tela extends Base
{
    public const ABAS = array('canceladas' => 'Canceladas', 'produtos' => 'Produtos');
    public const SIM_NAO = array('N' => 'Não', 'S' => 'Sim');

    public function permissao(): ?int
    {
        return 170;
    }

    public function nome(): string
    {
        return 'Cotações';
    }

    public function titulo(): string
    {
        return 'Cotação de compra';
    }

    /** A cotação abre em ficha, com os produtos ao lado (est015TabEditarOrcamento, tab.php:67-105). */
    public function edicao(): string
    {
        return 'ficha';
    }

    public function filhas(): array
    {
        return array(
            'produtos' => array('rotulo' => 'Produtos', 'tela' => 'est/cotacaoprodutos', 'coluna' => 'T219_T218_Id', 'edicao' => 'aoLado'),
            // est015contentServicos e est015contentTrocas (content.php:712-750). No legado as abas estão
            // comentadas (tab.php:95-96); entram aqui por decisão do ticket 17.
            'servicos' => array('rotulo' => 'Serviços', 'tela' => 'est/cotacaoservicos', 'coluna' => 'T223_T218_Id', 'edicao' => 'aoLado'),
            'trocas' => array('rotulo' => 'Trocas', 'tela' => 'est/cotacaotrocas', 'coluna' => 'T222_T218_Id', 'edicao' => 'aoLado'),
            // est015contentPagamentos (content.php:1017-1037): a lista; gerar é o comando Parcelas.
            'parcelas' => array('rotulo' => 'Parcelas', 'tela' => 'est/cotacaoparcelas', 'coluna' => 'T220_T218_Id'),
            // Produtos X Fornecedor do grupo (content.php:159): os itens das cotações do mesmo grupo.
            'documentos' => array('rotulo' => 'Documentos', 'tela' => 'est/cotacaodocumentos', 'coluna' => 'T221_T218_Id', 'edicao' => 'aoLado'),
            'grupo' => array('rotulo' => 'Grupo', 'tela' => 'est/cotacaogrupo',
                'vinculo' => "T219_T218_Id IN (SELECT G.T218_Id FROM T218 AS G JOIN T218 AS P ON P.T218_Grupo = G.T218_Grupo WHERE P.T218_Id = {pai} AND G.T218_Grupo > 0 AND G.T218_Flag_Perdido != 'S')"),
        );
    }

    /** Aplicar IPV, Aplicar Desconto (Percentual, Reais, Definir valor total) e Gerar Parcelas do legado. */
    public function comandos(Contexto $contexto, ?string $acaoId): array
    {
        if ($acaoId === null || !$this->regras()->pertence($contexto, $acaoId)) {
            return array();
        }
        $linhas = $contexto->banco?->consultar('SELECT T218_Valor_Total, T218_Pgto_Parcelas, T218_Pgto_Primeiro_Vcto_Tipo, T218_Pgto_Primeiro_Vcto_Valor,'
            . ' T218_Pgto_Dias_Vcto_Tipo, T218_Pgto_Dias_Vcto_Valor, T218_Pgto_Portador FROM T218 WHERE T218_Id = ' . $acaoId);
        $t218 = is_array($linhas) && isset($linhas[0]) ? $linhas[0] : array();
        $portadores = $contexto->banco?->consultar('SELECT D031_Id, D031_Portador FROM D031 ORDER BY D031_Portador');
        $parcelas = array(
            array('id' => 'parcelas', 'rotulo' => 'Parcelas', 'tipo' => 'escolha', 'opcoes' => Parcelas::simulacao($contexto, $acaoId), 'valor' => (string) ($t218['T218_Pgto_Parcelas'] ?? '') ?: '1'),
            array('id' => 'primeiroTipo', 'rotulo' => '1º vencimento', 'tipo' => 'escolha', 'opcoes' => array('Dias' => 'Dias', 'Data' => 'Data'), 'valor' => (string) ($t218['T218_Pgto_Primeiro_Vcto_Tipo'] ?? '') ?: 'Dias'),
            array('id' => 'primeiro', 'rotulo' => 'Dias ou data do 1º vencimento', 'tipo' => 'texto', 'valor' => (string) ($t218['T218_Pgto_Primeiro_Vcto_Valor'] ?? '')),
            array('id' => 'diasTipo', 'rotulo' => 'Dias venc.', 'tipo' => 'escolha', 'opcoes' => array('I' => 'Intervalo', 'F' => 'Dia Fixo'), 'valor' => ($t218['T218_Pgto_Dias_Vcto_Tipo'] ?? '') === 'Dia Fixo' ? 'F' : 'I'),
            array('id' => 'dias', 'rotulo' => 'Intervalo ou dia fixo', 'tipo' => 'texto', 'valor' => (string) ($t218['T218_Pgto_Dias_Vcto_Valor'] ?? '')),
            array('id' => 'portador', 'rotulo' => 'Portador', 'tipo' => 'escolha', 'opcoes' => array('' => '') + array_column(is_array($portadores) ? $portadores : array(), 'D031_Portador', 'D031_Id'), 'valor' => (string) ($t218['T218_Pgto_Portador'] ?? '')),
        );
        // form.php:3140-3163: só com a C031 usarFretePrimeiraParcela.
        if ($contexto->configuracao('usarFretePrimeiraParcela') === 'S') {
            foreach (array('frete' => 'Frete', 'st' => 'ST', 'ipi' => 'IPI') as $id => $rotulo) {
                $parcelas[] = array('id' => $id, 'rotulo' => $rotulo . ' na primeira parcela', 'tipo' => 'escolha', 'opcoes' => self::SIM_NAO, 'valor' => 'N');
            }
        }
        return array(
            array('nome' => 'ipv', 'rotulo' => 'Aplicar IPV', 'campos' => array(array('id' => 'ipv', 'rotulo' => 'Aplicar IPV', 'tipo' => 'texto', 'obrigatorio' => true))),
            array('nome' => 'desconto', 'rotulo' => 'Desconto %', 'campos' => array(
                array('id' => 'desconto', 'rotulo' => '% Desconto', 'tipo' => 'texto', 'obrigatorio' => true),
                array('id' => 'base', 'rotulo' => 'Desconto base', 'tipo' => 'escolha', 'opcoes' => array('tabela' => 'Preço tabela', 'pedido' => 'Preço pedido'), 'valor' => 'tabela'),
            )),
            array('nome' => 'descontoReais', 'rotulo' => 'Desconto R$', 'campos' => array(array('id' => 'valor', 'rotulo' => 'Desconto (R$)', 'tipo' => 'texto', 'obrigatorio' => true))),
            array('nome' => 'valorTotal', 'rotulo' => 'Definir valor total', 'campos' => array(array('id' => 'valor', 'rotulo' => 'Valor Total (R$)', 'tipo' => 'texto', 'obrigatorio' => true,
                'valor' => number_format((float) ($t218['T218_Valor_Total'] ?? 0), 2, ',', '.')))),
            array('nome' => 'parcelas', 'rotulo' => 'Gerar parcelas', 'campos' => $parcelas),
            // est015FormAdicionarParcela_btn (est015/form.php): os mesmos campos, sem o número de parcelas nem o que vai na primeira.
            array('nome' => 'adicionarParcela', 'rotulo' => 'Adicionar parcela', 'campos' => array_slice($parcelas, 1, 5)),
            // Gerar O.C. (srm001/grid.php:1128): os itens marcados, ainda sem OC.
            array('nome' => 'gerarOc', 'rotulo' => 'Gerar OC'),
            // Importar Ítens (content.php:198): o campo do legado se chama "Ordem de compra" (form.php:3874), mas é a cotação.
            array('nome' => 'importar', 'rotulo' => 'Importar itens', 'campos' => array(
                array('id' => 'origem', 'rotulo' => 'Cotação de origem', 'tipo' => 'texto', 'obrigatorio' => true),
            )),
            // Imprimir (content.php:343-370): o PDF da cotação, entregue uma vez.
            array('nome' => 'imprimir', 'rotulo' => 'Imprimir', 'arquivo' => true),
            // E-mail (content.php:318-340): o PDF em anexo, pela caixa de quem envia.
            array('nome' => 'email', 'rotulo' => 'E-mail', 'campos' => array(
                array('id' => 'para', 'rotulo' => 'Para', 'tipo' => 'texto', 'valor' => Envio::destinatario($contexto, $acaoId), 'obrigatorio' => true),
                array('id' => 'assunto', 'rotulo' => 'Assunto', 'tipo' => 'texto', 'valor' => 'Cotação de Compra Nº ' . $acaoId, 'obrigatorio' => true),
                array('id' => 'mensagem', 'rotulo' => 'Mensagem', 'tipo' => 'texto', 'valor' => 'Segue nossa cotação de Compra ' . $acaoId . ' em anexo.'),
            )),
            // WhatsApp (content.php:229-268): o texto da cotação; abre o WhatsApp numa aba.
            array('nome' => 'whatsapp', 'rotulo' => 'WhatsApp', 'arquivo' => true, 'campos' => array(
                array('id' => 'celular', 'rotulo' => 'Celular', 'tipo' => 'texto', 'valor' => Envio::celular($contexto, $acaoId), 'obrigatorio' => true),
            )),
            // Enviar para análise (content.php:290): vai para a lista de análise (est/cotacoesanalise).
            array('nome' => 'analise', 'rotulo' => 'Enviar para análise'),
            // Cancelar com motivo (grid_func-callback.php:35-50, form.php:3300-3360).
            array('nome' => 'cancelar', 'rotulo' => 'Cancelar cotação', 'perigo' => true, 'campos' => array(
                array('id' => 'motivo', 'rotulo' => 'Motivo', 'tipo' => 'escolha', 'opcoes' => Cancelamento::motivos($contexto), 'obrigatorio' => true),
                array('id' => 'observacao', 'rotulo' => 'Observação', 'tipo' => 'texto', 'obrigatorio' => true),
            )),
            // Trocar empresa (est015/outro.php:396): a cotação inteira vai para a empresa escolhida.
            array('nome' => 'mudarEmpresa', 'rotulo' => 'Trocar empresa', 'campos' => array(
                array('id' => 'empresa', 'rotulo' => 'Empresa', 'tipo' => 'escolha', 'opcoes' => Empresas::opcoes($contexto), 'valor' => (string) $contexto->empresa, 'obrigatorio' => true),
            )),
            // O fornecedor do cabeçalho abre o S.R.M. (est015/outro.php:83).
            Chamada::comando(),
        );
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        $id = (string) ($dados['chave'] ?? '');
        if ($nome === 'srm') {
            return Chamada::abrir($contexto, 'T218', $id);
        }
        $valor = (string) ($dados['valor'] ?? '');
        if (!in_array($nome, array('ipv', 'desconto', 'descontoReais', 'valorTotal', 'parcelas', 'adicionarParcela', 'gerarOc', 'mudarEmpresa', 'importar', 'analise', 'cancelar', 'imprimir', 'email', 'whatsapp'), true)) {
            return null;
        }
        if (!$this->regras()->pertence($contexto, $id)) {
            return array('ok' => false, 'geral' => 'Cotação não encontrada.');
        }
        return match ($nome) {
            'ipv' => Precos::ipv($contexto, $id, (string) ($dados['ipv'] ?? '')),
            'desconto' => Precos::percentual($contexto, $id, (string) ($dados['desconto'] ?? ''), (string) ($dados['base'] ?? 'tabela')),
            'descontoReais' => Precos::emReais($contexto, $id, $valor, false),
            'valorTotal' => Precos::emReais($contexto, $id, $valor, true),
            'parcelas' => Parcelas::gerar($contexto, $id, $dados),
            'adicionarParcela' => Parcela::adicionar($contexto, 'T220', 'T218', $id, $dados),
            'gerarOc' => Gerar::executar($contexto, $id, $dados),
            'mudarEmpresa' => Empresas::mudar($contexto, $id, (string) ($dados['empresa'] ?? '')),
            'importar' => Importar::itens($contexto, $id, (string) ($dados['origem'] ?? '')),
            'imprimir' => Impressao::cotacao($contexto, $id),
            'email' => Envio::email($contexto, $id, $dados),
            'whatsapp' => Envio::whatsapp($contexto, $id, (string) ($dados['celular'] ?? '')),
            'analise' => Liberacao::enviar($contexto, $id),
            'cancelar' => Cancelamento::cancelar($contexto, $id, (string) ($dados['motivo'] ?? ''), (string) ($dados['observacao'] ?? '')),
        };
    }

    public function abasDaLista(): array
    {
        return self::ABAS;
    }

    public function gradeDaAba(string $nome, Contexto $contexto): ?Definicao
    {
        return match ($nome) {
            'canceladas' => Grade::canceladas($contexto),
            'produtos' => Grade::produtos($contexto),
            default => null,
        };
    }
}
