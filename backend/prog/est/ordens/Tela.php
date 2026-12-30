<?php

namespace Fx\Prog\Est\Ordens;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;
use Fx\Prog\Est\Cotacoes\Parcela;
use Fx\Prog\Est\Srm\Chamada;

/**
 * Ordens de compra (est016 do Hardness): a lista, os produtos e o histórico de status, e a ficha da OC
 * (ticket 22) e os serviços (ticket 31). No Hardness abre pela faixa do S.R.M. (Ordem Compra, C029 171,
 * srm001/tab.php:48-50).
 * Ficam com outros tickets: Por grupo, que abre depois de gerar as OCs (est009/grid.php:1944;
 * tickets 28 e 29), e a Análise de OC, que tem menu próprio [173] (ticket 25).
 */
final class Tela extends Base
{
    public const ABAS = array(
        'produtos' => 'Produtos',
        'divergencias' => 'Divergências',
        'defeitos' => 'Defeitos',
    );
    private const SIM_NAO = array('N' => 'Não', 'S' => 'Sim');

    public function permissao(): ?int
    {
        return 171;
    }

    public function nome(): string
    {
        return 'Ordens';
    }

    public function titulo(): string
    {
        return 'Ordem de compra';
    }

    /** A OC abre em ficha (est016content02, content.php:32). */
    public function edicao(): string
    {
        return 'ficha';
    }

    /** Produtos (est016content04, content.php:865-884), serviços (est016content05, content.php:926-942) e trocas (est016contentTrocas, content.php:906-921) ao lado da ficha. */
    public function filhas(): array
    {
        return array(
            'produtos' => array('rotulo' => 'Produtos', 'tela' => 'est/ordemprodutos', 'coluna' => 'T225_T224_Id', 'edicao' => 'aoLado'),
            'servicos' => array('rotulo' => 'Serviços', 'tela' => 'est/ordemservicos', 'coluna' => 'T230_T224_Id', 'edicao' => 'aoLado'),
            'trocas' => array('rotulo' => 'Trocas', 'tela' => 'est/ordemtrocas', 'coluna' => 'T222_T224_Id', 'edicao' => 'aoLado'),
            // est016GridPagamento (grid.php:976-1011). Gerar é o comando da ficha.
            'parcelas' => array('rotulo' => 'Parcelas', 'tela' => 'est/ordemparcelas', 'coluna' => 'T226_T224_Id'),
            'documentos' => array('rotulo' => 'Documentos', 'tela' => 'est/ordemdocumentos', 'coluna' => 'T227_T224_Id', 'edicao' => 'aoLado'),
        );
    }

    /** Aplicar IPV, desconto e gerar parcelas (est016/form.php:1561-1639 e EST016.php:1148). */
    public function comandos(Contexto $contexto, ?string $acaoId): array
    {
        if ($acaoId === null || !$this->regras()->pertence($contexto, $acaoId)) {
            return array();
        }
        $linhas = $contexto->banco?->consultar('SELECT T224_Pgto_Parcelas, T224_Pgto_Primeiro_Vcto_Tipo, T224_Pgto_Primeiro_Vcto_Valor,'
            . ' T224_Pgto_Dias_Vcto_Tipo, T224_Pgto_Dias_Vcto_Valor, T224_Pgto_Portador FROM T224 WHERE T224_Id = ?', array($acaoId));
        $t224 = is_array($linhas) && isset($linhas[0]) ? $linhas[0] : array();
        $portadores = $contexto->banco?->consultar('SELECT D031_Id, D031_Portador FROM D031 ORDER BY D031_Portador');
        $parcelas = array(
            array('id' => 'parcelas', 'rotulo' => 'Parcelas', 'tipo' => 'escolha', 'opcoes' => Parcelas::simulacao($contexto, $acaoId), 'valor' => (string) ($t224['T224_Pgto_Parcelas'] ?? '') ?: '1'),
            array('id' => 'primeiroTipo', 'rotulo' => '1º vencimento', 'tipo' => 'escolha', 'opcoes' => array('Dias' => 'Dias', 'Data' => 'Data'), 'valor' => (string) ($t224['T224_Pgto_Primeiro_Vcto_Tipo'] ?? '') ?: 'Dias'),
            array('id' => 'primeiro', 'rotulo' => 'Dias ou data do 1º vencimento', 'tipo' => 'texto', 'valor' => (string) ($t224['T224_Pgto_Primeiro_Vcto_Valor'] ?? '')),
            array('id' => 'diasTipo', 'rotulo' => 'Dias venc.', 'tipo' => 'escolha', 'opcoes' => array('I' => 'Intervalo', 'F' => 'Dia Fixo'), 'valor' => ($t224['T224_Pgto_Dias_Vcto_Tipo'] ?? '') === 'Dia Fixo' ? 'F' : 'I'),
            array('id' => 'dias', 'rotulo' => 'Intervalo ou dia fixo', 'tipo' => 'texto', 'valor' => (string) ($t224['T224_Pgto_Dias_Vcto_Valor'] ?? '')),
            array('id' => 'portador', 'rotulo' => 'Portador', 'tipo' => 'escolha', 'opcoes' => array('' => '') + array_column(is_array($portadores) ? $portadores : array(), 'D031_Portador', 'D031_Id'), 'valor' => (string) ($t224['T224_Pgto_Portador'] ?? '')),
        );
        if ($contexto->configuracao('usarFretePrimeiraParcela') === 'S') {
            foreach (array('frete' => 'Frete', 'st' => 'ST', 'ipi' => 'IPI') as $id => $rotulo) {
                $parcelas[] = array('id' => $id, 'rotulo' => $rotulo . ' na primeira parcela', 'tipo' => 'escolha', 'opcoes' => self::SIM_NAO, 'valor' => 'N');
            }
        }
        $total = Parcelas::cabeca($contexto, $acaoId)['total'];
        return array_merge(array(
            array('nome' => 'ipv', 'rotulo' => 'Aplicar IPV', 'campos' => array(array('id' => 'ipv', 'rotulo' => 'Aplicar IPV', 'tipo' => 'texto', 'obrigatorio' => true))),
            array('nome' => 'desconto', 'rotulo' => 'Desconto %', 'campos' => array(
                array('id' => 'desconto', 'rotulo' => '% Desconto', 'tipo' => 'texto', 'obrigatorio' => true),
                array('id' => 'base', 'rotulo' => 'Desconto base', 'tipo' => 'escolha', 'opcoes' => array('tabela' => 'Preço tabela', 'pedido' => 'Preço pedido'), 'valor' => 'tabela'),
            )),
            array('nome' => 'descontoReais', 'rotulo' => 'Desconto R$', 'campos' => array(array('id' => 'valor', 'rotulo' => 'Desconto (R$)', 'tipo' => 'texto', 'obrigatorio' => true))),
            array('nome' => 'valorTotal', 'rotulo' => 'Definir valor total', 'campos' => array(array('id' => 'valor', 'rotulo' => 'Valor Total (R$)', 'tipo' => 'texto', 'obrigatorio' => true, 'valor' => number_format($total, 2, ',', '.')))),
            array('nome' => 'parcelas', 'rotulo' => 'Gerar parcelas', 'campos' => $parcelas),
            // est016FormAdicionarParcela_btn (est016/form.php): os mesmos campos, sem o número de parcelas nem o que vai na primeira.
            array('nome' => 'adicionarParcela', 'rotulo' => 'Adicionar parcela', 'campos' => array_slice($parcelas, 1, 5)),
            array('nome' => 'importar', 'rotulo' => 'Importar itens', 'campos' => array(
                array('id' => 'origem', 'rotulo' => 'OC de origem', 'tipo' => 'texto', 'obrigatorio' => true),
            )),
            array('nome' => 'pdf', 'rotulo' => 'PDF', 'arquivo' => true),
            array('nome' => 'email', 'rotulo' => 'E-mail', 'campos' => array(
                array('id' => 'para', 'rotulo' => 'Para', 'tipo' => 'texto', 'valor' => Envio::destinatario($contexto, $acaoId), 'obrigatorio' => true),
                array('id' => 'assunto', 'rotulo' => 'Assunto', 'tipo' => 'texto', 'valor' => 'Ordem de Compra Nº ' . $acaoId, 'obrigatorio' => true),
                array('id' => 'mensagem', 'rotulo' => 'Mensagem', 'tipo' => 'texto', 'valor' => 'Segue nossa ordem de Compra ' . $acaoId . ' em anexo.'),
            )),
            array('nome' => 'whatsapp', 'rotulo' => 'WhatsApp', 'arquivo' => true, 'campos' => array(
                array('id' => 'celular', 'rotulo' => 'Celular', 'tipo' => 'texto', 'valor' => Envio::celular($contexto, $acaoId)),
            )),
        ), Status::daFicha($contexto, $acaoId), Movimento::daFicha($contexto, $acaoId), array(
            // O fornecedor do cabeçalho abre o S.R.M. (est016/outro.php:82).
            Chamada::comando(),
        ));
    }

    /** Processar as OCs vencidas da empresa (EST016.php:5359) e gerar a OT (EST016.php:5404), na barra da lista. */
    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        return $aba === '' ? array_merge(
            array(array('nome' => 'processarVencidas', 'rotulo' => 'Processar vencidas', 'onde' => 'lista')),
            Movimento::daLista(),
        ) : array();
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        if ($nome === 'processarVencidas') {
            return Status::vencidas($contexto);
        }
        if ($nome === 'gerarOt') {
            return Movimento::executar($nome, $contexto, '', $dados);
        }
        $id = (string) ($dados['chave'] ?? '');
        if ($nome === 'srm') {
            return Chamada::abrir($contexto, 'T224', $id);
        }
        $valor = (string) ($dados['valor'] ?? '');
        if (!in_array($nome, array('ipv', 'desconto', 'descontoReais', 'valorTotal', 'parcelas', 'adicionarParcela', 'importar', 'cancelar', 'reativar', 'finalizar', 'retornar', 'liberar', 'dividir', 'mudarEmpresa', 'pedidoTransferencia', 'coleta', 'faturarEmergencia', 'pdf', 'email', 'whatsapp'), true)) {
            return null;
        }
        if (!$this->regras()->pertence($contexto, $id)) {
            return array('ok' => false, 'geral' => 'Ordem de compra não encontrada.');
        }
        return match ($nome) {
            'ipv' => Precos::ipv($contexto, $id, (string) ($dados['ipv'] ?? '')),
            'desconto' => Precos::percentual($contexto, $id, (string) ($dados['desconto'] ?? ''), (string) ($dados['base'] ?? 'tabela')),
            'descontoReais' => Precos::emReais($contexto, $id, $valor, false),
            'valorTotal' => Precos::emReais($contexto, $id, $valor, true),
            'parcelas' => Parcelas::gerar($contexto, $id, $dados),
            'adicionarParcela' => Parcela::adicionar($contexto, 'T226', 'T224', $id, $dados),
            'importar' => Importar::itens($contexto, $id, (string) ($dados['origem'] ?? ''), (string) ($dados['confirmado'] ?? '')),
            'cancelar' => Status::cancelar($contexto, $id, (string) ($dados['observacao'] ?? ''), (string) ($dados['motivo'] ?? '')),
            'reativar' => Status::reativar($contexto, $id),
            'finalizar' => Status::finalizar($contexto, $id),
            'retornar' => Status::retornar($contexto, $id),
            'liberar' => Status::liberar($contexto, $id),
            'dividir' => Movimento::executar($nome, $contexto, $id, $dados),
            'mudarEmpresa' => Movimento::executar($nome, $contexto, $id, $dados),
            'pedidoTransferencia' => Movimento::executar($nome, $contexto, $id, $dados),
            'coleta' => Movimento::executar($nome, $contexto, $id, $dados),
            'faturarEmergencia' => Movimento::executar($nome, $contexto, $id, $dados),
            'pdf' => Impressao::ordem($contexto, $id),
            'email' => Envio::email($contexto, $id, $dados),
            'whatsapp' => Envio::whatsapp($contexto, $id, (string) ($dados['celular'] ?? '')),
        };
    }

    public function abasDaLista(): array
    {
        return self::ABAS;
    }

    public function gradeDaAba(string $nome, Contexto $contexto): ?Definicao
    {
        return match ($nome) {
            'produtos' => Grade::produtos($contexto),
            'divergencias' => Grade::divergencias($contexto),
            'defeitos' => Grade::defeitos($contexto),
            default => null,
        };
    }

    public function consulta(string $nome, Contexto $contexto, array $dados): ?array
    {
        return $nome === 'historico' ? Historico::daOrdem($contexto, $dados) : null;
    }
}
