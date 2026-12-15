<?php

namespace Fx\Prog\Fin\Pagar;

use Fx\Framework\Contexto;
use Fx\Prog\Fin\Receber\Baixa as Receber;

/**
 * Os comandos do Contas a Pagar novo. Pagar marcados é a "Baixar" do fin002 com o saldo inteiro
 * de cada título; Pagar na janela aceita valor parcial, juros, desconto e outro portador.
 */
final class Comandos
{
    /** menu.php: Financeiro > Contas a Pagar [36]. */
    public const PERMISSAO = 36;

    public static function baixarMarcados(Contexto $contexto): array
    {
        return array(
            'nome' => 'baixarMarcados',
            'rotulo' => 'Pagar',
            'onde' => 'selecao',
            'permissao' => self::PERMISSAO,
            'descricao' => 'Cada título marcado é pago pelo saldo inteiro, com o portador dele. Para pagar parte, juros ou desconto, abra o título.',
            'campos' => self::camposDoBanco($contexto),
        );
    }

    public static function baixarTitulo(Contexto $contexto, array $titulo): array
    {
        $saldo = number_format((float) ($titulo['Saldo'] ?? 0), 2, ',', '.');
        return array(
            'nome' => 'baixarTitulo',
            'rotulo' => 'Pagar',
            'permissao' => self::PERMISSAO,
            'descricao' => 'Saldo de ' . $saldo . '. Um valor menor deixa o título aberto com o resto.',
            'campos' => array_merge(
                array(
                    array('id' => 'valor', 'rotulo' => 'Valor pago do saldo', 'tipo' => 'valor', 'valor' => $saldo, 'obrigatorio' => true),
                    array('id' => 'juros', 'rotulo' => 'Juros', 'tipo' => 'valor', 'valor' => ''),
                    array('id' => 'desconto', 'rotulo' => 'Desconto', 'tipo' => 'valor', 'valor' => ''),
                    array('id' => 'portador', 'rotulo' => 'Portador', 'tipo' => 'escolha', 'valor' => '', 'opcoes' => array('' => 'O do título') + Pagamento::portadores($contexto)),
                ),
                self::camposDoBanco($contexto),
            ),
        );
    }

    public static function renegociar(Contexto $contexto): array
    {
        return array(
            'nome' => 'renegociar',
            'rotulo' => 'Renegociar',
            'onde' => 'selecao',
            'permissao' => self::PERMISSAO,
            'descricao' => 'Os títulos marcados, do mesmo fornecedor, viram novas parcelas iguais do saldo somado. Uma parcela agrupa; várias reparcelam ou dividem.',
            'campos' => \Fx\Prog\Fin\Receber\Renegociacao::campos($contexto, 'pagar'),
        );
    }

    public static function incluirTitulo(Contexto $contexto): array
    {
        return array(
            'nome' => 'incluirTitulo',
            'rotulo' => 'Incluir título',
            'onde' => 'lista',
            'permissao' => self::PERMISSAO,
            'descricao' => 'Conta a pagar avulsa, fora da entrada de nota.',
            'campos' => Cadastro::campos($contexto),
        );
    }

    public static function alterarTitulo(Contexto $contexto, array $titulo): array
    {
        return array(
            'nome' => 'alterarTitulo',
            'rotulo' => 'Alterar',
            'permissao' => Cadastro::PERMISSAO_ALTERAR,
            'descricao' => (float) ($titulo['T015_Valor_Pago'] ?? 0) > 0 ? 'O título já tem pagamento: o valor não muda.' : 'Os totais e o saldo se refazem ao gravar.',
            'campos' => Cadastro::campos($contexto, $titulo),
        );
    }

    public static function estornar(Contexto $contexto): array
    {
        $campos = array(array('id' => 'motivo', 'rotulo' => 'Motivo', 'tipo' => 'area', 'valor' => '', 'obrigatorio' => true));
        if ($contexto->configuracao('HabilitarDataAtualEstornoPagar') !== 'S') {
            $campos[] = array('id' => 'data', 'rotulo' => 'Data do estorno', 'tipo' => 'data', 'valor' => date('d/m/Y'), 'obrigatorio' => true);
        }
        return array(
            'nome' => 'estornar',
            'rotulo' => 'Estornar',
            'perigo' => true,
            'permissao' => self::PERMISSAO,
            'descricao' => 'Lança o pago inteiro de volta no banco do título e o título volta a aberto.',
            'campos' => $campos,
        );
    }

    public static function excluir(): array
    {
        return array(
            'nome' => 'excluir',
            'rotulo' => 'Excluir título',
            'perigo' => true,
            'permissao' => Pagamento::PERMISSAO_EXCLUIR,
            'descricao' => 'O título sai das filas. Os títulos que ele agrupava voltam a aberto.',
            'campos' => array(),
        );
    }

    private static function camposDoBanco(Contexto $contexto): array
    {
        $bancos = Pagamento::bancos($contexto);
        return array(
            array(
                'id' => 'banco', 'rotulo' => 'Banco/caixa', 'tipo' => 'escolha', 'obrigatorio' => true,
                'valor' => count($bancos) === 1 ? (string) array_key_first($bancos) : '',
                'opcoes' => $bancos,
            ),
            array('id' => 'baixa', 'rotulo' => 'Data do pagamento', 'tipo' => 'data', 'valor' => date('d/m/Y'), 'obrigatorio' => true),
        );
    }

    public static function executar(string $nome, Contexto $contexto, array $dados): ?array
    {
        if (in_array($nome, array('baixarMarcados', 'baixarTitulo', 'estornar', 'excluir', 'incluirTitulo', 'alterarTitulo', 'renegociar'), true) && !$contexto->pode(self::PERMISSAO)) {
            return array('ok' => false, 'geral' => 'Seu perfil não tem a permissão do Contas a Pagar.');
        }
        $texto = static fn (string $chave): string => trim((string) ($dados[$chave] ?? ''));
        $banco = $texto('banco');
        $data = Receber::dataIso($texto('baixa'));
        switch ($nome) {
            case 'baixarMarcados':
                $itens = array();
                foreach ($dados['chaves'] ?? array() as $chave) {
                    $titulo = Titulos::titulo($contexto, (string) $chave);
                    if ($titulo !== null) {
                        $itens[(string) $chave] = array('valor' => (float) ($titulo['Saldo'] ?? 0));
                    }
                }
                if ($itens === array()) {
                    return array('ok' => false, 'geral' => 'Marque os títulos para pagar.');
                }
                return Pagamento::baixar($contexto, $itens, $banco, $data);
            case 'baixarTitulo':
                $erros = array();
                $valores = array();
                foreach (array('valor', 'juros', 'desconto') as $campo) {
                    $valores[$campo] = Receber::numero($texto($campo));
                    if ($valores[$campo] === null || $valores[$campo] < 0) {
                        $erros[$campo] = 'Valor inválido.';
                    }
                }
                if ($erros !== array()) {
                    return array('ok' => false, 'erros' => $erros);
                }
                return Pagamento::baixar($contexto, array($texto('chave') => $valores + array('portador' => $texto('portador'))), $banco, $data);
            case 'estornar':
                return Pagamento::estornar($contexto, $texto('chave'), $texto('motivo'), Receber::dataIso($texto('data')));
            case 'renegociar':
                return \Fx\Prog\Fin\Receber\Renegociacao::renegociar($contexto, 'pagar', array_map('strval', (array) ($dados['chaves'] ?? array())), $dados);
            case 'incluirTitulo':
                return Cadastro::incluir($contexto, $dados);
            case 'alterarTitulo':
                return Cadastro::alterar($contexto, $texto('chave'), $dados);
            case 'excluir':
                return Pagamento::excluir($contexto, $texto('chave'));
        }
        return null;
    }
}
