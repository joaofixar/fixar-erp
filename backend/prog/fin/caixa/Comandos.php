<?php

namespace Fx\Prog\Fin\Caixa;

use Fx\Framework\Contexto;

/** Os comandos da janela da conta: Lançar, Transferir e Atualizar saldo. */
final class Comandos
{
    /** menu.php: Financeiro > Caixa e Bancos [37]. */
    public const PERMISSAO = 37;

    public static function lancar(Contexto $contexto): array
    {
        return array(
            'nome' => 'lancar',
            'rotulo' => 'Lançar',
            'permissao' => self::PERMISSAO,
            'descricao' => 'Entrada ou saída avulsa nesta conta (tarifa, aporte, despesa sem título).',
            'campos' => array(
                array('id' => 'tipo', 'rotulo' => 'Tipo', 'tipo' => 'escolha', 'valor' => 'D', 'obrigatorio' => true, 'opcoes' => array('D' => 'Saída', 'C' => 'Entrada')),
                array('id' => 'data', 'rotulo' => 'Data', 'tipo' => 'data', 'valor' => date('d/m/Y'), 'obrigatorio' => true),
                array('id' => 'valor', 'rotulo' => 'Valor', 'tipo' => 'valor', 'valor' => '', 'obrigatorio' => true),
                array('id' => 'descricao', 'rotulo' => 'Referente a', 'tipo' => 'texto', 'valor' => '', 'obrigatorio' => true),
                array('id' => 'plano', 'rotulo' => 'Conta do plano', 'tipo' => 'escolha', 'valor' => '', 'obrigatorio' => true, 'opcoes' => Lancamento::contasDoPlano($contexto)),
                array('id' => 'observacao', 'rotulo' => 'Observação', 'tipo' => 'area', 'valor' => ''),
            ),
        );
    }

    public static function transferir(Contexto $contexto, string $origem): array
    {
        return array(
            'nome' => 'transferir',
            'rotulo' => 'Transferir',
            'permissao' => self::PERMISSAO,
            'descricao' => 'Sai desta conta e entra na de destino, na mesma data.',
            'campos' => array(
                array('id' => 'destino', 'rotulo' => 'Para a conta', 'tipo' => 'escolha', 'valor' => '', 'obrigatorio' => true, 'opcoes' => Lancamento::destinos($contexto, $origem)),
                array('id' => 'data', 'rotulo' => 'Data', 'tipo' => 'data', 'valor' => date('d/m/Y'), 'obrigatorio' => true),
                array('id' => 'valor', 'rotulo' => 'Valor', 'tipo' => 'valor', 'valor' => '', 'obrigatorio' => true),
                array('id' => 'descricao', 'rotulo' => 'Referente a', 'tipo' => 'texto', 'valor' => 'TRANSFERENCIA', 'obrigatorio' => true),
                array('id' => 'plano', 'rotulo' => 'Conta do plano', 'tipo' => 'escolha', 'valor' => '', 'opcoes' => array('' => 'Nenhuma') + Lancamento::contasDoPlano($contexto)),
                array('id' => 'observacao', 'rotulo' => 'Observação', 'tipo' => 'area', 'valor' => ''),
            ),
        );
    }

    public static function atualizarSaldo(): array
    {
        return array(
            'nome' => 'atualizarSaldo',
            'rotulo' => 'Atualizar saldo',
            'permissao' => self::PERMISSAO,
            'descricao' => 'Refaz o saldo da conta e o saldo de cada lançamento pela soma, na ordem das datas.',
            'campos' => array(),
        );
    }

    public static function executar(string $nome, Contexto $contexto, array $dados): ?array
    {
        if (!in_array($nome, array('lancar', 'transferir', 'atualizarSaldo'), true)) {
            return null;
        }
        if (!$contexto->pode(self::PERMISSAO)) {
            return array('ok' => false, 'geral' => 'Seu perfil não tem a permissão do Caixa e Bancos.');
        }
        $conta = trim((string) ($dados['chave'] ?? ''));
        if (Contas::conta($contexto, $conta) === null) {
            return array('ok' => false, 'geral' => 'Conta não encontrada nesta empresa.');
        }
        return match ($nome) {
            'lancar' => Lancamento::lancar($contexto, $conta, $dados),
            'transferir' => Lancamento::transferir($contexto, $conta, $dados),
            'atualizarSaldo' => Lancamento::atualizarSaldo($contexto, $conta),
        };
    }
}
