<?php

namespace Fx\Prog\Fin\Caixa;

use Fx\Framework\Contexto;
use Fx\Framework\Json\Desenho;
use Fx\Framework\Tela\Base;

/**
 * Caixa e Bancos no desktop novo (o fin003 do Hardness, menu Financeiro [37]). A lista são as
 * contas com o saldo; o clique abre a janela livre da conta (frontend/src/desktop/livres/fin/caixa.tsx)
 * com o extrato do período e os comandos. Extrato OFX, regras e conciliação ficam no legado.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return Comandos::PERMISSAO;
    }

    public function nome(): string
    {
        return 'Contas';
    }

    public function titulo(): string
    {
        return 'Conta';
    }

    public function tituloEditar(): string
    {
        return 'Conta';
    }

    public function edicao(): string
    {
        return 'livre';
    }

    public function inclui(): bool
    {
        return false;
    }

    /**
     * A conta no inspetor da bancada (modelo F, ADR 0053): CONTA e ÚLTIMOS 30 DIAS, e o painel
     * EXTRATO com o período da janela (o mais novo em cima, saldo depois de cada lançamento).
     */
    public function inspetor(Contexto $contexto, string $chave, string $aba): ?array
    {
        $janela = Contas::janela($contexto, $chave, '', '');
        if ($janela === null) {
            return null;
        }
        $negativo = str_starts_with($janela['saldo'], '-');
        return array(
            'secoes' => array(
                array('titulo' => 'Conta', 'linhas' => array_values(array_filter(array(
                    array('rotulo' => 'Conta', 'valor' => $janela['nome']),
                    $janela['agencia'] !== '' ? array('rotulo' => 'Agência', 'valor' => $janela['agencia']) : null,
                    $janela['numero'] !== '' ? array('rotulo' => 'Número', 'valor' => $janela['numero']) : null,
                    array('rotulo' => 'Saldo', 'valor' => $janela['saldo'], 'destaque' => true) + ($negativo ? array('tom' => 'perigo') : array()),
                )))),
                array('titulo' => 'Últimos 30 dias', 'linhas' => array(
                    array('rotulo' => 'Saldo anterior', 'valor' => $janela['saldoAnterior']),
                    array('rotulo' => '+ Entradas', 'valor' => $janela['entradas'], 'tom' => 'sucesso'),
                    array('rotulo' => '− Saídas', 'valor' => $janela['saidas'], 'tom' => 'perigo'),
                    array('rotulo' => '= Saldo', 'valor' => $janela['saldoFinal'], 'destaque' => true),
                )),
            ),
            'tabelas' => array(array(
                'id' => 'extrato',
                'titulo' => 'Extrato',
                'colunas' => array(
                    array('rotulo' => 'Data'),
                    array('rotulo' => 'Histórico'),
                    array('rotulo' => 'Pessoa'),
                    array('rotulo' => 'Portador'),
                    array('rotulo' => 'Origem'),
                    array('rotulo' => 'Valor', 'numero' => true),
                    array('rotulo' => 'Saldo', 'numero' => true),
                ),
                'linhas' => array_map(static fn (array $l): array => array(
                    $l['data'],
                    trim($l['descricao'] . ($l['complemento'] !== '' ? ' · ' . $l['complemento'] : '')),
                    $l['pessoa'],
                    $l['portador'],
                    $l['origem'],
                    $l['valor'],
                    $l['saldo'],
                ), array_slice($janela['extrato'], 0, 200)),
            )),
        );
    }

    public function consulta(string $nome, Contexto $contexto, array $dados): ?array
    {
        if ($nome !== 'conta') {
            return null;
        }
        $id = (string) ($dados['id'] ?? '');
        $janela = Contas::janela($contexto, $id, (string) ($dados['de'] ?? ''), (string) ($dados['ate'] ?? ''));
        if ($janela === null) {
            return array('erro' => 'Conta não encontrada nesta empresa.');
        }
        $janela['comandos'] = Desenho::comandos($this->comandos($contexto, $id), $contexto);
        return $janela;
    }

    public function comandos(Contexto $contexto, ?string $acaoId): array
    {
        if ($acaoId === null || Contas::conta($contexto, $acaoId) === null) {
            return array();
        }
        // Sem Atualizar saldo (fin003): refazer o saldo pela soma da T019 zeraria as contas da
        // produção, cuja T019 não tem o histórico; o saldo da D007 segue pelos gatilhos.
        return array(Comandos::lancar($contexto), Comandos::transferir($contexto, $acaoId));
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        return Comandos::executar($nome, $contexto, $dados);
    }
}
