<?php

namespace Fx\Prog\Fin\Receber;

use Fx\Dominio\Financeiro\Cobranca\GeracaoDoBoleto;
use Fx\Framework\Contexto;
use Fx\Prog\Fin\Boletos\Comandos as ContasDeCobranca;

/**
 * Os comandos do Contas a Receber novo e a tradução do que chega do desktop para a Baixa.
 * Baixar marcados é a "Baixar" do fin001 (grid.php:758) com o saldo inteiro de cada título;
 * Baixar na janela do título aceita valor parcial, juros, desconto e outro portador, como a
 * grade T103 do legado deixava editar.
 */
final class Comandos
{
    public const PERMISSAO = 35;

    public static function baixarMarcados(Contexto $contexto): array
    {
        return array(
            'nome' => 'baixarMarcados',
            'rotulo' => 'Baixar',
            'onde' => 'selecao',
            'permissao' => self::PERMISSAO,
            'descricao' => 'Cada título marcado é baixado pelo saldo inteiro, com o portador dele. Para receber parte, juros ou desconto, abra o título.',
            'campos' => self::camposDoBanco($contexto),
        );
    }

    public static function baixarTitulo(Contexto $contexto, array $titulo): array
    {
        $saldo = number_format((float) ($titulo['Saldo'] ?? 0), 2, ',', '.');
        $portadores = array('' => 'O do título') + Baixa::portadores($contexto);
        return array(
            'nome' => 'baixarTitulo',
            'rotulo' => 'Baixar',
            'permissao' => self::PERMISSAO,
            'descricao' => 'Saldo de ' . $saldo . '. Um valor menor deixa o título aberto com o resto.',
            'campos' => array_merge(
                array(
                    array('id' => 'valor', 'rotulo' => 'Valor recebido do saldo', 'tipo' => 'valor', 'valor' => $saldo, 'obrigatorio' => true),
                    array('id' => 'juros', 'rotulo' => 'Juros', 'tipo' => 'valor', 'valor' => ''),
                    array('id' => 'desconto', 'rotulo' => 'Desconto', 'tipo' => 'valor', 'valor' => ''),
                    array('id' => 'portador', 'rotulo' => 'Portador', 'tipo' => 'escolha', 'valor' => '', 'opcoes' => $portadores),
                ),
                self::camposDoBanco($contexto),
            ),
        );
    }

    /** Gerar boleto nos títulos marcados, na conta de cobrança escolhida (FIN005::gerarBoleto nativo). */
    public static function gerarBoletos(Contexto $contexto): array
    {
        $contas = ContasDeCobranca::contas($contexto);
        return array(
            'nome' => 'gerarBoletos',
            'rotulo' => 'Gerar boleto',
            'onde' => 'selecao',
            'permissao' => self::PERMISSAO,
            'descricao' => 'Um boleto por título marcado, pelo saldo e no vencimento do título. Imprima, envie e mande ao banco em Boletos (nova).',
            'campos' => array(array('id' => 'conta', 'rotulo' => 'Conta de cobrança', 'tipo' => 'escolha', 'valor' => (string) array_key_first($contas), 'obrigatorio' => true, 'opcoes' => $contas)),
        );
    }

    public static function simularRenegociacao(Contexto $contexto): array
    {
        return array(
            'nome' => 'simularRenegociacao',
            'rotulo' => 'Simular renegociação',
            'onde' => 'selecao',
            'leitura' => true,
            'permissao' => self::PERMISSAO,
            'descricao' => 'Mostra as parcelas que o Renegociar geraria para os títulos marcados, sem gravar nada.',
            'campos' => Renegociacao::campos($contexto, 'receber'),
        );
    }

    public static function renegociar(Contexto $contexto): array
    {
        return array(
            'nome' => 'renegociar',
            'rotulo' => 'Renegociar',
            'onde' => 'selecao',
            'permissao' => self::PERMISSAO,
            'descricao' => 'Os títulos marcados, do mesmo cliente, viram novas parcelas iguais do saldo somado. Uma parcela agrupa; várias reparcelam ou dividem.',
            'campos' => Renegociacao::campos($contexto, 'receber'),
        );
    }

    public static function incluirTitulo(Contexto $contexto): array
    {
        return array(
            'nome' => 'incluirTitulo',
            'rotulo' => 'Incluir título',
            'onde' => 'lista',
            'permissao' => self::PERMISSAO,
            'descricao' => 'Título avulso, fora da nota. A taxa do portador entra como desconto, como no legado.',
            'campos' => Cadastro::campos($contexto),
        );
    }

    public static function alterarTitulo(Contexto $contexto, array $titulo): array
    {
        return array(
            'nome' => 'alterarTitulo',
            'rotulo' => 'Alterar',
            'permissao' => Baixa::PERMISSAO_ALTERAR,
            'descricao' => (float) ($titulo['T002_Valor_Recebido'] ?? 0) > 0 ? 'O título já tem recebimento: o valor não muda.' : 'Os totais e o saldo se refazem ao gravar.',
            'campos' => Cadastro::campos($contexto, $titulo),
        );
    }

    public static function estornar(Contexto $contexto): array
    {
        $campos = array(array('id' => 'motivo', 'rotulo' => 'Motivo', 'tipo' => 'area', 'valor' => '', 'obrigatorio' => true));
        if ($contexto->configuracao('HabilitarDataAtualEstornoReceber') !== 'S') {
            $campos[] = array('id' => 'data', 'rotulo' => 'Data do estorno', 'tipo' => 'data', 'valor' => date('d/m/Y'), 'obrigatorio' => true);
        }
        return array(
            'nome' => 'estornar',
            'rotulo' => 'Estornar',
            'perigo' => true,
            'permissao' => self::PERMISSAO,
            'descricao' => 'Lança o recebido inteiro de volta, negativo, e o título volta a aberto.',
            'campos' => $campos,
        );
    }

    public static function cancelar(): array
    {
        return array(
            'nome' => 'cancelar',
            'rotulo' => 'Cancelar título',
            'perigo' => true,
            'permissao' => Baixa::PERMISSAO_ALTERAR,
            'descricao' => 'O título some das filas. O total vira um desconto "CANCELADO" e o motivo fica gravado.',
            'campos' => array(array('id' => 'motivo', 'rotulo' => 'Motivo', 'tipo' => 'area', 'valor' => '', 'obrigatorio' => true)),
        );
    }

    /** Banco/caixa e as datas; com a C029 267 o banco é o do usuário e a data é hoje. */
    private static function camposDoBanco(Contexto $contexto): array
    {
        $bancos = Baixa::bancos($contexto);
        $campos = array(array(
            'id' => 'banco', 'rotulo' => 'Banco/caixa', 'tipo' => 'escolha', 'obrigatorio' => true,
            'valor' => count($bancos) === 1 ? (string) array_key_first($bancos) : '',
            'opcoes' => $bancos,
        ));
        if (Baixa::datasLivres($contexto)) {
            $campos[] = array('id' => 'recebimento', 'rotulo' => 'Data do recebimento', 'tipo' => 'data', 'valor' => date('d/m/Y'), 'obrigatorio' => true);
            $campos[] = array('id' => 'baixa', 'rotulo' => 'Data da baixa', 'tipo' => 'data', 'valor' => date('d/m/Y'), 'obrigatorio' => true);
        }
        return $campos;
    }

    public static function executar(string $nome, Contexto $contexto, array $dados): ?array
    {
        // O comando da janela não passa pela conferência da lista: a C029 confere aqui.
        if (in_array($nome, array('baixarMarcados', 'baixarTitulo', 'estornar', 'cancelar', 'incluirTitulo', 'alterarTitulo', 'renegociar', 'simularRenegociacao', 'gerarBoletos', 'registrarCobranca'), true) && !$contexto->pode(self::PERMISSAO)) {
            return array('ok' => false, 'geral' => 'Seu perfil não tem a permissão do Contas a Receber.');
        }
        $texto = static fn (string $chave): string => trim((string) ($dados[$chave] ?? ''));
        // O título da janela tem de ser visível para quem pede (empresa e carteira do vendedor).
        if (in_array($nome, array('baixarTitulo', 'estornar', 'cancelar', 'alterarTitulo', 'registrarCobranca'), true) && Titulos::titulo($contexto, $texto('chave')) === null) {
            return array('ok' => false, 'geral' => 'Título não encontrado.');
        }
        $banco = $texto('banco');
        $recebimento = Baixa::dataIso($texto('recebimento'));
        $baixa = Baixa::dataIso($texto('baixa'));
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
                    return array('ok' => false, 'geral' => 'Marque os títulos para baixar.');
                }
                return Baixa::baixar($contexto, $itens, $banco, $recebimento, $baixa);
            case 'baixarTitulo':
                $chave = $texto('chave');
                $erros = array();
                $valores = array();
                foreach (array('valor', 'juros', 'desconto') as $campo) {
                    $valores[$campo] = Baixa::numero($texto($campo));
                    if ($valores[$campo] === null || $valores[$campo] < 0) {
                        $erros[$campo] = 'Valor inválido.';
                    }
                }
                if ($erros !== array()) {
                    return array('ok' => false, 'erros' => $erros);
                }
                return Baixa::baixar($contexto, array($chave => $valores + array('portador' => $texto('portador'))), $banco, $recebimento, $baixa);
            case 'gerarBoletos':
                $titulos = array_values(array_filter(array_map('strval', (array) ($dados['chaves'] ?? array())), static fn (string $id): bool => Titulos::titulo($contexto, $id) !== null));
                if ($titulos === array()) {
                    return array('ok' => false, 'geral' => 'Marque os títulos.');
                }
                $r = GeracaoDoBoleto::gerar($contexto->banco, $contexto->empresa, $texto('conta'), $titulos);
                if (!$r['ok']) {
                    return array('ok' => false, 'geral' => (string) $r['erro']);
                }
                $quantos = count($r['boletos']);
                return array('ok' => true, 'chave' => $titulos[0], 'mensagem' => ($quantos === 1 ? '1 boleto gerado' : $quantos . ' boletos gerados') . '. Imprima, envie e gere a remessa em Boletos (nova).');
            case 'renegociar':
                return Renegociacao::renegociar($contexto, 'receber', array_map('strval', (array) ($dados['chaves'] ?? array())), $dados);
            case 'simularRenegociacao':
                return Renegociacao::simular($contexto, 'receber', array_map('strval', (array) ($dados['chaves'] ?? array())), $dados);
            case 'incluirTitulo':
                return Cadastro::incluir($contexto, $dados);
            case 'alterarTitulo':
                return Cadastro::alterar($contexto, $texto('chave'), $dados);
            case 'cancelar':
                return Baixa::cancelar($contexto, $texto('chave'), $texto('motivo'));
            case 'registrarCobranca':
                return Agenda::registrar($contexto, $texto('chave'), $dados);
            case 'estornar':
                return Baixa::estornar($contexto, $texto('chave'), $texto('motivo'), Baixa::dataIso($texto('data')));
        }
        return null;
    }
}
