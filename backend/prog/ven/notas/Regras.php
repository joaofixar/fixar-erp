<?php

namespace Fx\Prog\Ven\Notas;

use Fx\Dominio\Fiscal\CabecalhoDaNota;
use Fx\Dominio\Fiscal\ObservacaoDaNota;
use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/**
 * A nota da empresa da sessão (a lista do ven003 filtra por T007_C004_Id, grid.php:177) e a inclusão
 * do cabeçalho sem pedido (incluirNota, VEN003.php:7464).
 */
final class Regras extends Base
{
    public const SO_CONSULTA = 'A nota já gravada é só para consulta nesta tela; use os comandos da lista.';

    /** Só a inclusão grava; editar a não transmitida é o ticket 04 de .scratch/incluir-nota. */
    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return (string) $pedido->acaoId === '' ? null : self::SO_CONSULTA;
    }

    public function pertence(Contexto $contexto, string $id): bool
    {
        if ($contexto->banco === null || !ctype_digit($id)) {
            return false;
        }
        $linhas = $contexto->banco->consultar('SELECT T007_Id FROM T007 WHERE T007_Id = ? AND T007_C004_Id = ?', array($id, $contexto->empresa));
        return is_array($linhas) && $linhas !== array();
    }

    /** A placa sem hífen nem espaço (VEN003.php:7732), e só o tipo que a finalidade pede. */
    public function calcular(Contexto $contexto, array $valores, string $campo): array
    {
        $finalidade = self::valor($valores, 'T007_Flag_Finalidade_NFe');
        $limpos = array('T007_Transportadora_Placa_Veiculo' => str_replace(array('-', ' '), '', self::valor($valores, 'T007_Transportadora_Placa_Veiculo')));
        foreach (array('5' => 'T007A_Tipo_NF_Credito', '6' => 'T007A_Tipo_NF_Debito') as $pede => $tipo) {
            if ($finalidade !== (string) $pede) {
                $limpos[$tipo] = '';
            }
        }
        return array('valores' => $limpos);
    }

    /** As recusas do incluirNota (VEN003.php:7560-7580, 7752-7770 e 7823-7828). */
    public function erros(Contexto $contexto, Pedido $pedido): array
    {
        $v = static fn (string $campo): string => self::valor($pedido->campos, $campo);
        $erros = array();
        // O valor vem do navegador: fora da lista, a coluna o recusaria sem explicar.
        foreach ((new Formulario())->definicao($contexto)->campos as $id => $campo) {
            $opcoes = $campo['select'] ?? array();
            if (!isset($opcoes['fxOpcoes']) && $opcoes !== array() && $v($id) !== '' && !in_array($v($id), array_column($opcoes, 'value'), true)) {
                $erros[$id] = 'Escolha uma opção da lista.';
            }
        }
        $operacao = $v('T007_Flag_Entrada_Saida');
        if ($v('T007_Flag_Finalidade_NFe') === '5') {
            if ($operacao !== 'E') {
                $erros['T007_Flag_Entrada_Saida'] = 'NF de crédito deve ser emitida como operação de entrada.';
            }
            if ($v('T007A_Tipo_NF_Credito') === '') {
                $erros['T007A_Tipo_NF_Credito'] = 'Informe um tipo válido de NF de crédito.';
            } elseif ($v('T007A_Tipo_NF_Credito') === '02' && (int) date('Y') < 2029) {
                $erros['T007A_Tipo_NF_Credito'] = 'NF de crédito tipo 02 somente pode ser emitida a partir de janeiro de 2029.';
            }
        } elseif ($v('T007_Flag_Finalidade_NFe') === '6') {
            if ($operacao !== 'S') {
                $erros['T007_Flag_Entrada_Saida'] = 'NF de débito deve ser emitida como operação de saída.';
            }
            if ($v('T007A_Tipo_NF_Debito') === '') {
                $erros['T007A_Tipo_NF_Debito'] = 'Informe um tipo válido de NF de débito.';
            }
        }
        $placa = $v('T007_Transportadora_Placa_Veiculo');
        if ($placa !== '' && (int) $v('T007_D022_Id') <= 0) {
            $erros['T007_Transportadora_Placa_Veiculo'] = 'Informe a transportadora ou deixe a placa vazia.';
        } elseif ($placa !== '' && strlen($placa) !== 7) {
            $erros['T007_Transportadora_Placa_Veiculo'] = 'A placa do veículo tem 7 caracteres.';
        } elseif ($placa !== '' && $v('T007_Estado_Veiculo') === '') {
            $erros['T007_Estado_Veiculo'] = 'Informe a UF do veículo.';
        }
        if ($v('T007_Quantidade_Volumes') !== '' && !ctype_digit($v('T007_Quantidade_Volumes'))) {
            $erros['T007_Quantidade_Volumes'] = 'Informe um número inteiro.';
        }
        foreach (array('T007_Observacao_Nota_Fiscal_1' => ObservacaoDaNota::LIMITE, 'T007_Observacao_Nota_Fiscal_2' => 5000) as $campo => $limite) {
            if (strlen($v($campo)) > $limite) {
                $erros[$campo] = 'A observação passou de ' . $limite . ' caracteres.';
            }
        }
        // Aqui, antes de gravar, porque depoisDeIncluir só desfaz: não diz o motivo.
        if ($erros === array() && $contexto->banco !== null && CabecalhoDaNota::numeraAoIncluir($contexto)) {
            $numeracao = CabecalhoDaNota::numeracao($contexto->banco, $contexto->empresa);
            if (is_string($numeracao)) {
                $erros['_numero'] = $numeracao;
            }
        }
        return $erros;
    }

    public function depoisDeIncluir(Contexto $contexto, string $id): array|false
    {
        return $contexto->banco === null ? false : CabecalhoDaNota::completar($contexto->banco, $id, $contexto);
    }

    private static function valor(array $campos, string $campo): string
    {
        return is_scalar($campos[$campo] ?? null) ? trim((string) $campos[$campo]) : '';
    }
}
