<?php

namespace Fx\Prog\Ven\Notas;

use Fx\Dominio\Fiscal\CabecalhoDaNota;
use Fx\Dominio\Fiscal\ItensDaNota;
use Fx\Dominio\Fiscal\ObservacaoDaNota;
use Fx\Framework\Contexto;
use Fx\Framework\Literal;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/**
 * A nota da empresa da sessão (a lista do ven003 filtra por T007_C004_Id, grid.php:177) e a inclusão
 * do cabeçalho sem pedido (incluirNota, VEN003.php:7464). O cabeçalho, os itens, as parcelas e as
 * referências só mudam na nota aberta: trava() é a mesma para os quatro.
 */
final class Regras extends Base
{
    public const SO_CONSULTA = 'Isto é só para consulta nesta tela; use os comandos da lista.';

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return (string) $pedido->acaoId === '' ? null : self::trava($contexto, (string) $pedido->acaoId);
    }

    /**
     * Por que a nota não muda mais, ou null (incluirProduto, VEN003.php:10437; configuracoes/T007.php:103).
     * Nesta tela só se edita a NF-e (modelo 55). $devolucao: finalizar e escolher a locação valem também na devolução gerada.
     */
    public static function trava(Contexto $contexto, string $nota, bool $devolucao = false): ?string
    {
        $n = self::nota($contexto, $nota);
        return is_string($n) ? $n : self::transmitida($n) ?? match (true) {
            (string) $n['T007_Flag_Travar_Nota'] === 'S' => 'Esta nota já foi finalizada, não pode ser alterada.',
            (string) $n['T007_Flag_Analise_Credito'] === '1' => 'Esta nota está aguardando a liberação do crédito.',
            (string) $n['T007_Flag_Analise_Credito'] === '2' => 'Esta nota já foi liberada pela análise de crédito, não pode ser alterada.',
            // A devolução gerada amarra o item ao de origem (GeracaoDaDevolucao), e a nota da D.I., ao dela (Imp\Di\Nota): mexer aqui soltaria os dois.
            !$devolucao && (int) ($n['Devolvidos'] ?? 0) > 0 => 'A nota de devolução ou de importação ainda se altera em Notas Fiscais, no sistema antigo.',
            default => null,
        };
    }

    /** @return array<string, mixed>|string a nota da empresa, com o andamento na Sefaz, ou por que não se leu */
    public static function nota(Contexto $contexto, string $nota): array|string
    {
        // Autorizada no portal mesmo que o protocolo não tenha voltado (configuracoes/T007.php).
        $linhas = !ctype_digit($nota) ? array() : $contexto->banco?->consultar(
            'SELECT T007_Flag_ACP, T007_Flag_Cancelada, T007_Flag_Inutilizado, T007_Numero_Protocolo_Nfe, T007_Numero_Recibo_Nfe, T007_Chave_Acesso_Nfe,'
            . ' T007_Flag_Travar_Nota, T007_Flag_Analise_Credito, T007_Flag_Denegado, T007_Numero_Nota_Fiscal, T007_T005_Id, T007_Numero_Protocolo_Cancelamento_Nfe, T007_Protocolo_Inutilizacao,'
            . ' T007_TX_Resposta_Codigo, T007_TX_Resposta_Extra, T007_TX_Timestamp_Envio_Sefaz,'
            . " (SELECT COUNT(*) FROM T127 WHERE T127_T007_Id = T007_Id AND T127_Codigo_Retorno IN ('539', '204', '635')) AS NoPortal,"
            . " (SELECT COUNT(*) FROM T008 WHERE T008_T007_Id = T007_Id AND T008_Flag_Calculo_Manual = 'S') AS Devolvidos"
            . ' FROM T007 WHERE T007_Id = ? AND T007_C004_Id = ?',
            array($nota, $contexto->empresa)
        );
        if (!is_array($linhas)) {
            return Acoes::FALHA;
        }
        return $linhas[0] ?? 'Nota não encontrada.';
    }

    /** Por que a nota já não é só da casa: foi à Sefaz, ou não é a NF-e desta tela. Null = ainda não transmitida. */
    public static function transmitida(array $n): ?string
    {
        $tem = static fn (string $coluna): bool => trim((string) ($n[$coluna] ?? '')) !== '';
        return match (true) {
            (string) $n['T007_Flag_ACP'] !== '6' => 'Esta tela só altera NF-e (modelo 55).',
            (string) $n['T007_Flag_Cancelada'] === 'S' => 'Esta nota está cancelada, não pode ser alterada.',
            (string) $n['T007_Flag_Inutilizado'] === 'S' => 'Esta nota está inutilizada, não pode ser alterada.',
            (string) ($n['T007_Flag_Denegado'] ?? '') === 'S' => 'Esta NF-e foi denegada pela Sefaz, não pode ser alterada.',
            $tem('T007_Numero_Protocolo_Nfe') => 'Esta NF-e tem protocolo de autorização, não pode ser alterada.',
            $tem('T007_Numero_Recibo_Nfe') => 'Esta NF-e tem recibo, não pode ser alterada.',
            $tem('T007_Chave_Acesso_Nfe') => 'Esta NF-e tem chave de acesso, não pode ser alterada.',
            (int) $n['NoPortal'] > 0 => 'Esta NF-e já está autorizada no portal, não pode ser alterada.',
            default => null,
        };
    }

    /**
     * O primeiro comando de toda gravação na nota: trava a linha e falha, desfazendo o resto, se ela foi finalizada ou excluída
     * depois que trava() a leu aberta.
     */
    public static function aindaAberta(string $nota): string
    {
        return "BEGIN NOT ATOMIC DECLARE travada VARCHAR(1) DEFAULT 'S'; SELECT IFNULL(T007_Flag_Travar_Nota, 'N') INTO travada FROM T007 WHERE T007_Id = " . Literal::texto($nota) . ' FOR UPDATE;'
            . " IF travada = 'S' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'nota finalizada ou excluida'; END IF; END";
    }

    /**
     * A trava da aba (item, parcela, referência). Na edição vale a nota gravada, e o envio não a troca:
     * pela rota direta da aba, ele levaria o registro a uma nota travada ou de outra empresa.
     */
    public static function travaDaAba(Contexto $contexto, Pedido $pedido, string $coluna, string $gravada): ?string
    {
        $enviada = self::valor($pedido->campos, $coluna);
        if ((string) $pedido->acaoId === '') {
            return self::trava($contexto, $enviada);
        }
        return $enviada !== '' && $enviada !== $gravada ? 'O registro é de outra nota.' : self::trava($contexto, $gravada);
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
        // Outro cliente, outra UF: o destino da operação volta a sair do cadastro.
        if ($campo === 'T007_D024_Id') {
            $limpos['T007_Flag_Destino_Operacao'] = '';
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
        if ($erros === array() && (string) $pedido->acaoId === '' && $contexto->banco !== null && CabecalhoDaNota::numeraAoIncluir($contexto)) {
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

    /** O cabeçalho novo refaz as cópias e os totais; o imposto dos itens espera o Atualizar alíquotas. */
    public function depoisDeAlterar(Contexto $contexto, string $id): array|false
    {
        $copias = $contexto->banco === null ? false : CabecalhoDaNota::atualizar($contexto->banco, $id, $contexto->empresa);
        $totais = $contexto->banco === null ? '' : ItensDaNota::totalizar($contexto->banco, $id);
        return $copias === false || is_string($totais) ? false : array(self::aindaAberta($id), $copias, ...$totais);
    }

    private static function valor(array $campos, string $campo): string
    {
        return is_scalar($campos[$campo] ?? null) ? trim((string) $campos[$campo]) : '';
    }
}
