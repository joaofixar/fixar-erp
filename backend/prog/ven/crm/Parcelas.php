<?php

namespace Fx\Prog\Ven\Crm;

use Fx\Dominio\Acesso\Visibilidade;
use Fx\Framework\Contexto;

/**
 * As parcelas do orçamento (T089) e do pedido (T090). Nascem da condição gravada no
 * cabeçalho, no formato da faixa (docs/adr/0021): "28" ou "28/35/42". "A combinar" apaga
 * a lista (VEN001.php atualizarParcelas, por volta da linha 6111). Sem juros na Empresa,
 * a soma é o total (atualizarParcelas, 6148-6177).
 */
final class Parcelas
{
    public const A_COMBINAR = 'a combinar';
    public const NEGATIVO = 'O prazo digitado não pode ser negativo.';
    public const ANTES = 'A data do 1º vencimento não pode ser menor que a data de emissão.';
    public const FORA_DE_ORDEM = 'Prazo digitado não pode ser menor que os prazos anteriores e nem maior que prazos posteriores.';
    public const VALOR_NEGATIVO = 'O valor inserido irá gerar parcelas negativas... Favor alterar novamente';
    public const SO_VALOR = 'Vendedor altera só o valor da parcela. Prazo e vencimento seguem a condição de pagamento.';

    /**
     * Os SQL que trocam as parcelas do documento pela condição. $total e $emissao (Y-m-d)
     * são os do cabeçalho que acabou de ser gravado.
     *
     * @return list<string>|string os SQL, ou a recusa
     */
    public static function aplicar(Contexto $contexto, string $tabela, string $colunaPai, string $id, string $condicao, string $emissao, float $total, string $portador = ''): array|string
    {
        if (self::aCombinar($condicao)) {
            return array('DELETE FROM ' . $tabela . ' WHERE ' . $colunaPai . ' = ' . $id);
        }
        $prazos = self::prazos($condicao);
        if ($prazos === null) {
            return 'Selecione um valor.';
        }
        $valores = self::valores($contexto, $total, count($prazos));
        $sql = array('DELETE FROM ' . $tabela . ' WHERE ' . $colunaPai . ' = ' . $id);
        $portadorSql = $portador !== '' ? $portador : 'NULL';
        foreach ($prazos as $indice => $prazo) {
            $vencimento = self::somarDias($emissao, $prazo);
            // O portador é o do documento: a parcela não tem instrumento próprio.
            $sql[] = 'INSERT INTO ' . $tabela . ' ('
                . $colunaPai . ', ' . $tabela . '_D027_Id, ' . $tabela . '_Numero_Parcela, ' . $tabela . '_Prazos_Dias, '
                . $tabela . '_Data_Vencimento, ' . $tabela . '_Valor_Parcela) VALUES ('
                . $id . ', ' . $portadorSql . ', ' . ($indice + 1) . ', ' . Apoio::texto((string) $prazo) . ', '
                . Apoio::texto($vencimento) . ', ' . $valores[$indice] . ')';
        }
        return $sql;
    }

    /**
     * O total que as parcelas dividem: o do documento ou, quando o documento usa o total da Reforma
     * como valor comercial (NF-e/NFC-e com T00xA_Flag_Usar_Total_Reforma = S), o total RT
     * (VEN001::totalParcelasDocumento). Pede o JOIN da tabela estendida.
     */
    public static function totalComercialSql(string $pai): string
    {
        return 'CASE WHEN ' . $pai . "_Flag_ACP IN ('6', '8') AND " . $pai . "A_Flag_Usar_Total_Reforma = 'S'"
            . ' THEN ' . $pai . 'A_Valor_Total_Reforma ELSE ' . $pai . '_Valor_Total END';
    }

    /** O total comercial já gravado; sem total RT em uso, o $total que o cabeçalho acabou de fazer. */
    public static function totalComercial(Contexto $contexto, string $pai, string $id, float $total): float
    {
        if ($id === '' || $contexto->banco === null) {
            return $total;
        }
        $linhas = $contexto->banco->consultar(
            'SELECT ' . $pai . 'A_Valor_Total_Reforma AS rt FROM ' . $pai . ' INNER JOIN ' . $pai . 'A ON ' . $pai . 'A_' . $pai . '_Id = ' . $pai . '_Id'
            . ' WHERE ' . $pai . '_Id = ' . $id . ' AND ' . $pai . "_Flag_ACP IN ('6', '8') AND " . $pai . "A_Flag_Usar_Total_Reforma = 'S'"
        );
        return is_array($linhas) && isset($linhas[0]['rt']) ? (float) $linhas[0]['rt'] : $total;
    }

    /** O portador do documento em cada parcela já gravada, sem refazer prazo nem valor. */
    public static function aplicarPortador(string $tabela, string $colunaPai, string $id, string $portador): string
    {
        $valor = $portador !== '' ? $portador : 'NULL';
        return 'UPDATE ' . $tabela . ' SET ' . $tabela . '_D027_Id = ' . $valor . ' WHERE ' . $colunaPai . ' = ' . $id;
    }

    public static function aCombinar(string $condicao): bool
    {
        return mb_strtolower(trim($condicao)) === self::A_COMBINAR;
    }

    /** @return list<int>|null */
    public static function prazos(string $condicao): ?array
    {
        $partes = array_values(array_filter(array_map('trim', explode('/', $condicao)), static fn (string $parte): bool => $parte !== ''));
        if ($partes === array()) {
            return null;
        }
        $prazos = array();
        foreach ($partes as $parte) {
            if (!ctype_digit($parte)) {
                return null;
            }
            $prazos[] = (int) $parte;
        }
        return $prazos;
    }

    /**
     * Sem juros (taxa vazia ou zero, ou as parcelas cabem nas isentas), divide o total em
     * centavos e a sobra fica na primeira. Com juros da Empresa, cada parcela cresce como
     * o Hardness pede antes de gravar (atualizarParcelas, 6157-6166): simples ou composto.
     *
     * @return list<string>
     */
    public static function valores(Contexto $contexto, float $total, int $quantas): array
    {
        $centavos = (int) round($total * 100);
        $juros = self::juros($contexto, $quantas);
        if ($juros > 0) {
            $comJuros = (int) round($centavos * $juros);
            $centavos = $comJuros;
        }
        $base = intdiv($centavos, $quantas);
        $sobra = $centavos - ($base * $quantas);
        $valores = array();
        for ($i = 0; $i < $quantas; $i++) {
            $valores[] = number_format(($base + ($i === 0 ? $sobra : 0)) / 100, 2, '.', '');
        }
        return $valores;
    }

    /** Fator sobre o total (1 = sem juros). */
    private static function juros(Contexto $contexto, int $quantas): float
    {
        $banco = $contexto->banco;
        if ($banco === null || $contexto->empresa <= 0) {
            return 0.0;
        }
        // C004_Tipo_Juros, C004_Taxa_Juros, C004_Parcelas_Isentas_Juros (VEN001.php:6150).
        $linhas = $banco->consultar(
            'SELECT C004_Tipo_Juros, C004_Taxa_Juros, C004_Parcelas_Isentas_Juros FROM C004 WHERE C004_Id = ' . $contexto->empresa
        );
        if (!is_array($linhas) || !isset($linhas[0])) {
            return 0.0;
        }
        $taxa = (float) ($linhas[0]['C004_Taxa_Juros'] ?? 0);
        $isentas = (int) ($linhas[0]['C004_Parcelas_Isentas_Juros'] ?? 0);
        if ($taxa <= 0 || $quantas <= $isentas) {
            return 0.0;
        }
        $tipo = (string) ($linhas[0]['C004_Tipo_Juros'] ?? '');
        if ($tipo === 'C') {
            return (1 + $taxa / 100) ** $quantas;
        }
        if ($tipo === 'S') {
            return 1 + ($taxa / 100) * $quantas;
        }
        return 0.0;
    }

    /**
     * O vendedor de fato (C007_Flag_Vendedor = 'V') não mexe em prazo nem vencimento: só no
     * valor. Decisão do Jhon (14/12/2026); o Hardness deixava qualquer um editar.
     */
    public static function soValor(Contexto $contexto): bool
    {
        if ($contexto->banco === null || $contexto->usuario <= 0) {
            return false;
        }
        return Visibilidade::vendedorDeFato($contexto->banco, (int) $contexto->usuario);
    }

    /**
     * As parcelas que a condição $dados['condicao'] daria, sem gravar: a aba mostra a grade
     * assim que a condição muda, antes do Gravar. Usa o total e a emissão gravados.
     *
     * @return array{parcelas: list<array{numero: string, prazo: string, vencimento: string, valor: string}>, prazoMedio: string}|array{erro: string}|null
     */
    public static function previa(Contexto $contexto, array $dados): ?array
    {
        $banco = $contexto->banco;
        $id = Apoio::id((string) ($dados['id'] ?? ''));
        $tipo = (string) ($dados['tipo'] ?? '');
        if ($banco === null) {
            return array('erro' => Apoio::FALHA);
        }
        if ($id === '' || ($tipo !== 'orcamento' && $tipo !== 'pedido')) {
            return null;
        }
        $pai = $tipo === 'pedido' ? 'T005' : 'T003';
        $docs = $banco->consultar(
            'SELECT ' . $pai . '_C004_Id, ' . $pai . '_Data_Emissao, ' . self::totalComercialSql($pai) . ' AS ' . $pai . '_Valor_Total'
            . ' FROM ' . $pai . ' LEFT JOIN ' . $pai . 'A ON ' . $pai . 'A_' . $pai . '_Id = ' . $pai . '_Id WHERE ' . $pai . '_Id = ' . $id
        );
        if ($docs === false) {
            return array('erro' => Apoio::FALHA);
        }
        if (!isset($docs[0]) || (string) ($docs[0][$pai . '_C004_Id'] ?? '') !== (string) $contexto->empresa) {
            return null;
        }
        $condicao = (string) ($dados['condicao'] ?? '');
        if (self::aCombinar($condicao)) {
            return array('parcelas' => array(), 'prazoMedio' => '');
        }
        $prazos = self::prazos($condicao);
        if ($prazos === null) {
            return array('erro' => 'Selecione um valor.');
        }
        $emissao = substr((string) ($docs[0][$pai . '_Data_Emissao'] ?? ''), 0, 10);
        if ($emissao === '' || $emissao === '0000-00-00') {
            $emissao = date('Y-m-d');
        }
        $valores = self::valores($contexto, (float) ($docs[0][$pai . '_Valor_Total'] ?? 0), count($prazos));
        $parcelas = array();
        foreach ($prazos as $indice => $prazo) {
            $vencimento = \DateTime::createFromFormat('!Y-m-d', self::somarDias($emissao, $prazo));
            $parcelas[] = array(
                'numero' => (string) ($indice + 1),
                'prazo' => (string) $prazo,
                'vencimento' => $vencimento instanceof \DateTime ? $vencimento->format('d/m/Y') : '',
                'valor' => number_format((float) $valores[$indice], 2, ',', '.'),
            );
        }
        return array('parcelas' => $parcelas, 'prazoMedio' => (string) (int) round(array_sum($prazos) / count($prazos)));
    }

    /**
     * As parcelas acompanham o total do documento, como o legado faz ao gravar (VEN001::atualizarParcelas
     * com T00x_Valor_Total, impostos inclusos): mesmos prazos e portador, valores refeitos. O navegador
     * chama depois de mexer num item e de recalcular as alíquotas, quando o total já é o final.
     */
    public static function recalcular(Contexto $contexto, array $dados): array
    {
        $banco = $contexto->banco;
        $id = Apoio::id((string) ($dados['chave'] ?? ''));
        $pedido = ($dados['tipo'] ?? '') === 'pedido';
        if ($banco === null) {
            return Apoio::geral(Apoio::FALHA);
        }
        if ($id === '') {
            return Apoio::geral(Apoio::NAO_ACHADO);
        }
        $pai = $pedido ? 'T005' : 'T003';
        $tabela = $pedido ? 'T090' : 'T089';
        $coluna = $tabela . '_' . $pai . '_Id';
        $docs = $banco->consultar(
            'SELECT ' . $pai . '_C004_Id, ' . $pai . '_Data_Emissao, ' . self::totalComercialSql($pai) . ' AS ' . $pai . '_Valor_Total'
            . ' FROM ' . $pai . ' LEFT JOIN ' . $pai . 'A ON ' . $pai . 'A_' . $pai . '_Id = ' . $pai . '_Id WHERE ' . $pai . '_Id = ' . $id
        );
        if ($docs === false) {
            return Apoio::geral(Apoio::FALHA);
        }
        if (!isset($docs[0]) || (string) ($docs[0][$pai . '_C004_Id'] ?? '') !== (string) $contexto->empresa) {
            return Apoio::geral(Apoio::NAO_ACHADO);
        }
        $linhas = $banco->consultar(
            'SELECT ' . $tabela . '_Prazos_Dias AS prazo, ' . $tabela . '_D027_Id AS portador, ' . $tabela . '_Valor_Parcela AS valor'
            . ' FROM ' . $tabela . ' WHERE ' . $coluna . ' = ' . $id . ' ORDER BY ' . $tabela . '_Numero_Parcela'
        );
        if ($linhas === false) {
            return Apoio::geral(Apoio::FALHA);
        }
        $prazos = array();
        $soma = 0.0;
        foreach ($linhas as $linha) {
            $prazos[] = trim((string) ($linha['prazo'] ?? ''));
            $soma += (float) ($linha['valor'] ?? 0);
        }
        $total = round((float) ($docs[0][$pai . '_Valor_Total'] ?? 0), 2);
        // Sem parcela (a combinar) ou já no total: nada a refazer.
        if ($prazos === array() || abs(round($soma, 2) - $total) < 0.005) {
            return Apoio::ok($id);
        }
        $emissao = substr((string) ($docs[0][$pai . '_Data_Emissao'] ?? ''), 0, 10);
        if ($emissao === '' || $emissao === '0000-00-00') {
            $emissao = date('Y-m-d');
        }
        $portador = Apoio::id((string) ($linhas[0]['portador'] ?? ''));
        $passos = self::aplicar($contexto, $tabela, $coluna, $id, implode('/', $prazos), $emissao, $total, $portador);
        if (is_string($passos)) {
            return Apoio::geral($passos);
        }
        [, $gravou] = Apoio::gravar($banco, $passos);
        if ($gravou === null) {
            return Apoio::geral(Apoio::FALHA);
        }
        return Apoio::ok($id);
    }

    public static function editar(Contexto $contexto, array $dados): array
    {
        if ((array_key_exists('prazo', $dados) || array_key_exists('vencimento', $dados)) && self::soValor($contexto)) {
            return Apoio::geral(self::SO_VALOR);
        }
        $banco = $contexto->banco;
        $chave = Apoio::id($dados['chave'] ?? '');
        $numero = Apoio::id((string) ($dados['numero'] ?? ''));
        if ($banco === null || $chave === '' || $numero === '') {
            return Apoio::geral(Apoio::NAO_ACHADO);
        }
        $pedido = ($dados['tipo'] ?? '') === 'pedido';
        $tabela = $pedido ? 'T090' : 'T089';
        $pai = $pedido ? 'T005' : 'T003';
        $coluna = $tabela . '_' . $pai . '_Id';
        $extra = $pedido ? ', T005_Flag_Status, T005_Nome_Status' : '';
        $docs = $banco->consultar(
            'SELECT ' . $pai . '_Id, ' . $pai . '_C004_Id, ' . $pai . '_Data_Emissao' . $extra . ' FROM ' . $pai . ' WHERE ' . $pai . '_Id = ' . $chave
        );
        if ($docs === false) {
            return Apoio::geral(Apoio::FALHA);
        }
        if (!isset($docs[0]) || (string) ($docs[0][$pai . '_C004_Id'] ?? '') !== (string) $contexto->empresa) {
            return Apoio::geral(Apoio::NAO_ACHADO);
        }
        if ($pedido) {
            $flag = (string) ($docs[0]['T005_Flag_Status'] ?? '');
            $nome = (string) ($docs[0]['T005_Nome_Status'] ?? '');
            if (!($flag === '0' || ($flag === '' && $nome === 'Pendente'))) {
                return Apoio::geral(Apoio::PEDIDO_FECHADO);
            }
        } else {
            $pedidos = $banco->consultar(
                'SELECT T005_Id, T005_Flag_Status FROM T005 WHERE T005_T003_Id = ' . $chave . " AND T005_Flag_Status != '8'"
            );
            if ($pedidos === false) {
                return Apoio::geral(Apoio::FALHA);
            }
            $pedidos = array_values(array_filter(
                $pedidos,
                static fn (array $linha): bool => (string) ($linha['T005_Flag_Status'] ?? '') !== '8'
            ));
            if ($pedidos !== array()) {
                return Apoio::geral(Apoio::JA_GEROU);
            }
        }
        $linhas = $banco->consultar(
            'SELECT ' . $tabela . '_Id, ' . $tabela . '_Numero_Parcela, ' . $tabela . '_Prazos_Dias, '
            . $tabela . '_Data_Vencimento, ' . $tabela . '_Valor_Parcela'
            . ' FROM ' . $tabela . ' WHERE ' . $coluna . ' = ' . $chave
            . ' ORDER BY ' . $tabela . '_Numero_Parcela, ' . $tabela . '_Id'
        );
        if ($linhas === false) {
            return Apoio::geral(Apoio::FALHA);
        }
        $indice = null;
        foreach ($linhas as $i => $linha) {
            if ((string) ($linha[$tabela . '_Numero_Parcela'] ?? '') === $numero) {
                $indice = $i;
            }
        }
        if ($indice === null) {
            return Apoio::geral(Apoio::NAO_ACHADO);
        }
        $emissao = substr((string) ($docs[0][$pai . '_Data_Emissao'] ?? ''), 0, 10);
        if (array_key_exists('valor', $dados)) {
            $valor = Apoio::decimal((string) $dados['valor']);
            if ($valor === null || (float) $valor < 0) {
                return Apoio::erros(array('valor' => self::VALOR_NEGATIVO));
            }
            $soma = 0.0;
            foreach ($linhas as $linha) {
                $soma += (float) ($linha[$tabela . '_Valor_Parcela'] ?? 0);
            }
            $antes = 0.0;
            for ($i = 0; $i <= $indice; $i++) {
                $antes += $i === $indice ? (float) $valor : (float) ($linhas[$i][$tabela . '_Valor_Parcela'] ?? 0);
            }
            $restante = round($soma - $antes, 2);
            $seguintes = count($linhas) - $indice - 1;
            if ($seguintes > 0 && $restante < 0) {
                return Apoio::erros(array('valor' => self::VALOR_NEGATIVO));
            }
            $linhas[$indice][$tabela . '_Valor_Parcela'] = $valor;
            if ($seguintes > 0) {
                $centavos = (int) round($restante * 100);
                $base = intdiv($centavos, $seguintes);
                $sobra = $centavos - ($base * $seguintes);
                for ($i = 0; $i < $seguintes; $i++) {
                    $linhas[$indice + 1 + $i][$tabela . '_Valor_Parcela'] = number_format(($base + ($i === 0 ? $sobra : 0)) / 100, 2, '.', '');
                }
            }
        }
        if (array_key_exists('prazo', $dados)) {
            $prazo = trim((string) $dados['prazo']);
            if ($prazo === '' || !ctype_digit($prazo)) {
                return Apoio::erros(array('prazo' => self::NEGATIVO));
            }
            $dias = (int) $prazo;
            $anterior = $indice > 0 ? (int) ($linhas[$indice - 1][$tabela . '_Prazos_Dias'] ?? 0) : null;
            $posterior = isset($linhas[$indice + 1]) ? (int) ($linhas[$indice + 1][$tabela . '_Prazos_Dias'] ?? 0) : null;
            if (($anterior !== null && $dias < $anterior) || ($posterior !== null && $dias > $posterior)) {
                return Apoio::erros(array('prazo' => self::FORA_DE_ORDEM));
            }
            $linhas[$indice][$tabela . '_Prazos_Dias'] = (string) $dias;
            $linhas[$indice][$tabela . '_Data_Vencimento'] = self::somarDias($emissao, $dias);
        }
        if (array_key_exists('vencimento', $dados)) {
            $data = self::data((string) $dados['vencimento']);
            if ($data === null) {
                return Apoio::erros(array('vencimento' => 'Tem que ser uma data no formato: DD/MM/AAAA.'));
            }
            if ($emissao !== '' && $data < $emissao) {
                return Apoio::erros(array('vencimento' => self::ANTES));
            }
            $linhas[$indice][$tabela . '_Data_Vencimento'] = $data;
        }
        $passos = array();
        foreach ($linhas as $linha) {
            $id = Apoio::id((string) ($linha[$tabela . '_Id'] ?? ''));
            if ($id === '') {
                continue;
            }
            $passos[] = 'UPDATE ' . $tabela . ' SET '
                . $tabela . '_Prazos_Dias = ' . Apoio::texto((string) ($linha[$tabela . '_Prazos_Dias'] ?? '')) . ', '
                . $tabela . '_Data_Vencimento = ' . Apoio::texto((string) ($linha[$tabela . '_Data_Vencimento'] ?? '')) . ', '
                . $tabela . '_Valor_Parcela = ' . number_format((float) ($linha[$tabela . '_Valor_Parcela'] ?? 0), 2, '.', '')
                . ' WHERE ' . $tabela . '_Id = ' . $id . ' AND ' . $coluna . ' = ' . $chave;
        }
        [, $gravou] = Apoio::gravar($banco, $passos);
        return $gravou === null ? Apoio::geral(Apoio::FALHA) : Apoio::ok($chave);
    }

    private static function data(string $valor): ?string
    {
        $texto = trim($valor);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $texto) === 1) {
            return $texto;
        }
        $data = \DateTime::createFromFormat('!d/m/Y', $texto);
        return $data instanceof \DateTime && $data->format('d/m/Y') === $texto ? $data->format('Y-m-d') : null;
    }

    public static function somarDias(string $emissao, int $dias): string
    {
        $data = \DateTime::createFromFormat('!Y-m-d', $emissao) ?: new \DateTime('today');
        if ($dias !== 0) {
            $data->modify(($dias > 0 ? '+' : '') . $dias . ' days');
        }
        return $data->format('Y-m-d');
    }
}
