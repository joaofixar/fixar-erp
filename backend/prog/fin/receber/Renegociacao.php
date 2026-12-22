<?php

namespace Fx\Prog\Fin\Receber;

use Fx\Framework\Banco\Conexao;
use Fx\Framework\Contexto;
use Fx\Prog\Ven\Crm\Carteira;

/**
 * Renegociar títulos em aberto de um mesmo cliente/fornecedor: agrupar (vários em um), dividir
 * (um em vários) e reparcelar (vários em vários), num comando só. Porta FIN001::fin001reparcelar
 * (FIN001.php:2703) e FIN002::fin002reparcelar (FIN002.php:1743), sem a grade de trabalho
 * T180/T197: as parcelas saem iguais do saldo somado, a última leva os centavos, e acréscimo e
 * desconto se repartem do mesmo jeito em T020/T033.
 * Os títulos de origem ficam presos ao último novo (Id_Agrupado), quitados na data de hoje
 * (no pagar também cancelados, como o legado), e o histórico vai para T166/T244 (receber) ou
 * T196/T248 (pagar), que o legado lê.
 * Diferença: o boleto (T117) do portador com boleto não é gerado; emite-se pelo legado.
 */
final class Renegociacao
{
    public const MAXIMO_PARCELAS = 60;

    public const FALHA = 'Não foi possível renegociar. Nada foi alterado.';

    private const LADOS = array(
        'receber' => array(
            't' => 'T002', 'portador' => 'D027', 'data' => 'T002_Data_Recebimento', 'acrescimo' => 'T020',
            'historico' => 'T166', 'ligacao' => 'T244',
        ),
        'pagar' => array(
            't' => 'T015', 'portador' => 'D031', 'data' => 'T015_Data_Pagamento', 'acrescimo' => 'T033',
            'historico' => 'T196', 'ligacao' => 'T248',
        ),
    );

    public static function campos(Contexto $contexto, string $lado): array
    {
        $portadores = $lado === 'receber' ? Baixa::portadores($contexto) : \Fx\Prog\Fin\Pagar\Pagamento::portadores($contexto);
        return array(
            array('id' => 'parcelas', 'rotulo' => 'Parcelas', 'tipo' => 'inteiro', 'valor' => '1', 'obrigatorio' => true),
            array('id' => 'vencimento', 'rotulo' => 'Primeiro vencimento', 'tipo' => 'data', 'valor' => date('d/m/Y', strtotime('+30 days')), 'obrigatorio' => true),
            array('id' => 'intervalo', 'rotulo' => 'Dias entre parcelas', 'tipo' => 'inteiro', 'valor' => '30', 'obrigatorio' => true),
            array('id' => 'portador', 'rotulo' => 'Portador', 'tipo' => 'escolha', 'valor' => '', 'opcoes' => array('' => 'O do primeiro título') + $portadores),
            array('id' => 'acrescimo', 'rotulo' => 'Acréscimo total', 'tipo' => 'valor', 'valor' => ''),
            array('id' => 'desconto', 'rotulo' => 'Desconto total', 'tipo' => 'valor', 'valor' => ''),
        );
    }

    /** Parcelas iguais de $total; a última fica com a diferença dos centavos. @return list<float> */
    public static function repartir(float $total, int $parcelas): array
    {
        $cada = floor($total / $parcelas * 100) / 100;
        $saida = array_fill(0, $parcelas, $cada);
        $saida[$parcelas - 1] = round($total - $cada * ($parcelas - 1), 2);
        return $saida;
    }

    /**
     * O Simular da Cobranças antiga (fin001Simular, grid.php:2925): as parcelas que o renegociar
     * geraria, com as mesmas recusas, sem transação, sem trava e sem escrita.
     * @param list<string> $ids
     */
    public static function simular(Contexto $contexto, string $lado, array $ids, array $dados): array
    {
        $pedido = self::formulario($contexto, $lado, $ids, $dados);
        if (isset($pedido['ok'])) {
            return $pedido;
        }
        if ($contexto->banco === null) {
            return array('ok' => false, 'geral' => self::FALHA);
        }
        $plano = self::plano($contexto, $contexto->banco, $lado, $pedido, false);
        if (isset($plano['ok'])) {
            return $plano;
        }
        $quantos = count($plano['valores']);
        $linhas = array();
        $soma = 0.0;
        foreach ($plano['valores'] as $i => $valor) {
            $final = round($valor + $plano['acrescimos'][$i] - $plano['descontos'][$i], 2);
            $soma += $final;
            $linhas[] = ($i + 1) . '/' . $quantos . ' · ' . date('d/m/Y', strtotime($plano['vencimentos'][$i])) . ' · ' . number_format($final, 2, ',', '.');
        }
        $titulos = count($plano['titulos']);
        return array(
            'ok' => true,
            'chave' => (string) $plano['titulos'][0]['Id'],
            'mensagem' => 'Simulação; nada foi gravado. ' . $titulos . ($titulos === 1 ? ' título de ' : ' títulos de ') . trim((string) $plano['titulos'][0]['Nome'])
                . ', saldo ' . number_format($plano['total'], 2, ',', '.') . ', em ' . $quantos . ($quantos === 1 ? ' parcela:' : ' parcelas:') . "\n"
                . implode("\n", $linhas) . "\nTotal " . number_format($soma, 2, ',', '.'),
        );
    }

    /** @param list<string> $ids */
    public static function renegociar(Contexto $contexto, string $lado, array $ids, array $dados): array
    {
        $pedido = self::formulario($contexto, $lado, $ids, $dados);
        if (isset($pedido['ok'])) {
            return $pedido;
        }
        $db = $contexto->banco;
        if ($db === null || !$db->iniciar()) {
            return array('ok' => false, 'geral' => self::FALHA);
        }
        $plano = self::plano($contexto, $db, $lado, $pedido, true);
        if (isset($plano['ok'])) {
            $db->desfazer();
            return $plano;
        }
        $l = self::LADOS[$lado];
        $t = $l['t'];
        ['titulos' => $titulos, 'pessoa' => $pessoa, 'total' => $total, 'portador' => $portador, 'valores' => $valores, 'acrescimos' => $acrescimos, 'descontos' => $descontos] = $plano;
        $parcelas = count($valores);
        $primeiro = $titulos[0];
        $duplicatas = implode(',', array_map(static fn (array $x): string => trim((string) $x['Duplicata']), $titulos));
        $base = trim((string) $primeiro['Documento']) !== '' ? trim((string) $primeiro['Documento']) : (string) $primeiro['Id'];
        $novos = array();
        foreach ($valores as $i => $valor) {
            // FIN001.php:2770: uma parcela é "AG" mais as duplicatas; várias, o documento com A, B, C...
            $duplicata = $parcelas === 1 ? 'AG ' . $duplicatas : $base . ($i >= 26 ? chr(64 + intdiv($i, 26)) : '') . chr(65 + $i % 26);
            $dataParcela = $plano['vencimentos'][$i];
            $id = self::inserir($db, $lado, $primeiro, $portador, Baixa::cabido($duplicata, 255), $parcelas === 1 ? $duplicatas : $base, $dataParcela, $valor, $i + 1, $parcelas, $duplicatas);
            if ($id === null) {
                return self::desfazer($db, self::FALHA);
            }
            foreach (array(array($acrescimos[$i], 'Acréscimo reparcelamento', 'C'), array($descontos[$i], 'Desconto reparcelamento', 'D')) as [$quanto, $historico, $flag]) {
                if ($quanto > 0 && $db->executar(
                    'INSERT INTO ' . $l['acrescimo'] . ' (' . $l['acrescimo'] . '_' . $t . '_Id, ' . $l['acrescimo'] . '_C004_Id, ' . $l['acrescimo'] . '_Data_Lancamento, '
                    . $l['acrescimo'] . '_Historico, ' . $l['acrescimo'] . '_Valor, ' . $l['acrescimo'] . '_Flag_Deb_Cred) VALUES (?, ?, CURDATE(), ?, ?, ?)',
                    array($id, $primeiro['Empresa'], $historico, number_format($quanto, 2, '.', ''), $flag),
                ) === false) {
                    return self::desfazer($db, self::FALHA);
                }
            }
            if ($db->executar('CALL ' . $t . '_Gravar_Totalizacao(?)', array($id)) === false) {
                return self::desfazer($db, self::FALHA);
            }
            $novos[] = array('id' => $id, 'duplicata' => $duplicata, 'vencimento' => $dataParcela, 'valor' => $valor);
        }
        $linha = static fn (string $id, string $dup, string $venc, float $valor): string => $id . ';' . $dup . ';' . date('Y-m-d') . ';' . $venc . ';' . number_format($valor, 2, '.', '') . ';' . PHP_EOL;
        $geradores = implode('', array_map(static fn (array $x): string => $linha((string) $x['Id'], trim((string) $x['Duplicata']), '', (float) $x['Saldo']), $titulos));
        $gerados = implode('', array_map(static fn (array $x): string => $linha($x['id'], $x['duplicata'], $x['vencimento'], $x['valor']), $novos));
        $h = $l['historico'];
        $historico = $db->executar(
            'INSERT INTO ' . $h . ' (' . $h . '_D024_Id, ' . $h . '_C004_Id, ' . $h . '_Data_Emissao, ' . $h . '_Valor_Total, ' . $h . '_Titulos_Geradores, ' . $h . '_Titulos_Gerados, ' . $h . '_C007_Id, ' . $h . "_Tipo) VALUES (?, ?, CURDATE(), ?, ?, ?, ?, 'R')",
            array($pessoa, $primeiro['Empresa'], number_format($total, 2, '.', ''), $geradores, $gerados, $contexto->usuario),
        );
        if ($historico === false || $historico === '') {
            return self::desfazer($db, self::FALHA);
        }
        $ultimo = end($novos)['id'];
        $novasDuplicatas = implode(',', array_column($novos, 'duplicata'));
        $marca = $lado === 'receber'
            ? "UPDATE T002 SET T002_Data_Recebimento = CURDATE(), T002_T002_Id_Agrupado = ?, T002_Observacao_2 = ?, T002_Observacao_Reparcelamento = ? WHERE T002_Id = ?"
            : "UPDATE T015 SET T015_Flag_Cancelada = 'S', T015_Data_Pagamento = CURDATE(), T015_T015_Id_Agrupado = ?, T015_Observacao_2 = ?, T015_Observacao_Reparcelamento = ? WHERE T015_Id = ?";
        $ligacao = $l['ligacao'];
        foreach (array_merge(array_map(static fn (array $x): string => (string) $x['Id'], $titulos), array_column($novos, 'id')) as $id) {
            if ($db->executar('INSERT INTO ' . $ligacao . ' (' . $ligacao . '_' . $t . '_Id, ' . $ligacao . '_' . $h . '_Id) VALUES (?, ?)', array($id, $historico)) === false) {
                return self::desfazer($db, self::FALHA);
            }
        }
        foreach ($titulos as $titulo) {
            if ($db->executar($marca, array($ultimo, '*** REPARCELADO ' . Baixa::cabido($novasDuplicatas, 200) . ' ***', Baixa::cabido($novasDuplicatas, 2000), $titulo['Id'])) === false) {
                return self::desfazer($db, self::FALHA);
            }
        }
        if (!$db->confirmar()) {
            return self::desfazer($db, self::FALHA);
        }
        $quantos = count($novos);
        return array('ok' => true, 'chave' => $novos[0]['id'], 'mensagem' => count($titulos) . ($quantos === 1 ? ' título agrupado em 1.' : ' título(s) renegociado(s) em ' . $quantos . ' parcelas.'));
    }

    /** Os dados do formulário conferidos, ou a recusa campo a campo. */
    private static function formulario(Contexto $contexto, string $lado, array $ids, array $dados): array
    {
        $texto = static fn (string $chave): string => trim((string) ($dados[$chave] ?? ''));
        $erros = array();
        $parcelas = ctype_digit($texto('parcelas')) ? (int) $texto('parcelas') : 0;
        if ($parcelas < 1 || $parcelas > self::MAXIMO_PARCELAS) {
            $erros['parcelas'] = 'De 1 a ' . self::MAXIMO_PARCELAS . ' parcelas.';
        }
        $intervalo = ctype_digit($texto('intervalo')) ? (int) $texto('intervalo') : -1;
        if ($intervalo < 1 || $intervalo > 365) {
            $erros['intervalo'] = 'De 1 a 365 dias.';
        }
        $vencimento = Baixa::dataIso($texto('vencimento'));
        if (!Baixa::dataValida($vencimento)) {
            $erros['vencimento'] = Baixa::DATA;
        }
        $acrescimo = Baixa::numero($texto('acrescimo'));
        $desconto = Baixa::numero($texto('desconto'));
        if ($acrescimo === null || $acrescimo < 0) {
            $erros['acrescimo'] = 'Valor inválido.';
        }
        if ($desconto === null || $desconto < 0) {
            $erros['desconto'] = 'Valor inválido.';
        }
        $portador = $texto('portador');
        $portadores = $lado === 'receber' ? Baixa::portadores($contexto) : \Fx\Prog\Fin\Pagar\Pagamento::portadores($contexto);
        if ($portador !== '' && !isset($portadores[$portador])) {
            $erros['portador'] = Baixa::SEM_PORTADOR;
        }
        $ids = array_values(array_unique(array_filter(array_map('strval', $ids), 'ctype_digit')));
        if ($ids === array()) {
            return array('ok' => false, 'geral' => 'Marque os títulos para renegociar.');
        }
        if ($erros !== array()) {
            return array('ok' => false, 'erros' => $erros);
        }
        return array('ids' => $ids, 'parcelas' => $parcelas, 'intervalo' => $intervalo, 'vencimento' => $vencimento, 'acrescimo' => (float) $acrescimo, 'desconto' => (float) $desconto, 'portador' => $portador);
    }

    /**
     * Os títulos lidos e as parcelas calculadas, ou a recusa. travar: o renegociar lê com FOR
     * UPDATE dentro da transação; o simular só lê.
     */
    private static function plano(Contexto $contexto, Conexao $db, string $lado, array $pedido, bool $travar): array
    {
        $l = self::LADOS[$lado];
        $t = $l['t'];
        ['ids' => $ids, 'parcelas' => $parcelas, 'portador' => $portador] = $pedido;
        $empresa = $lado === 'pagar' ? \Fx\Prog\Fin\Pagar\Titulos::daEmpresa($contexto) : 'T002_C004_Id = ' . $contexto->empresa;
        $nota = $lado === 'receber' ? ', T007_Numero_Protocolo_Nfe AS Protocolo, T007_Flag_ACP AS Acp, T007_Numero_Nota_Fiscal AS Nota' : '';
        $titulos = $db->consultar(
            'SELECT ' . $t . '_Id AS Id, ' . $t . '_D024_Id AS Pessoa, ' . $t . '_C004_Id AS Empresa, ' . $t . '_D014_Id AS Plano, ' . $t . '_D032_Id AS Grupo,'
            . ' ' . $t . '_' . $l['portador'] . '_Id AS Portador, ' . $t . '_Numero_Duplicata AS Duplicata, ' . $t . '_Numero_Documento AS Documento,'
            . ' ' . $t . '_T007_Id AS NotaId, ' . $t . '_Valor_Saldo AS Saldo, D024_Nome_Empresa AS Nome'
            . ($lado === 'pagar' ? ', T015_D073_Id AS Centro' : ', T002_Percentual_Comissao AS Comissao') . $nota
            . ' FROM ' . $t . ' LEFT JOIN D024 ON D024_Id = ' . $t . '_D024_Id' . ($lado === 'receber' ? ' LEFT JOIN T007 ON T007_Id = T002_T007_Id' : '')
            . ' WHERE ' . $t . '_Id IN (' . implode(', ', $ids) . ') AND ' . $empresa
            . " AND (" . $l['data'] . " IS NULL OR " . $l['data'] . " = '0000-00-00') AND IFNULL(" . $t . "_Flag_Cancelada, 'N') <> 'S'"
            . ' AND IFNULL(' . $t . '_' . $t . '_Id_Agrupado, 0) <= 0 ORDER BY ' . $t . '_Data_Vencimento, ' . $t . '_Id' . ($travar ? ' FOR UPDATE' : '')
        );
        $titulos = is_array($titulos) ? $titulos : array();
        if (count($titulos) !== count($ids)) {
            return self::recusa('Algum título marcado já foi quitado, cancelado ou renegociado.');
        }
        $pessoa = (string) $titulos[0]['Pessoa'];
        foreach ($titulos as $titulo) {
            if ((string) $titulo['Pessoa'] !== $pessoa) {
                return self::recusa('Só se renegociam juntos títulos do mesmo ' . ($lado === 'receber' ? 'cliente.' : 'fornecedor.'));
            }
            // FIN001.php:2724: nota sem autorização não se renegocia.
            if ($lado === 'receber' && (int) ($titulo['NotaId'] ?? 0) > 0 && trim((string) ($titulo['Protocolo'] ?? '')) === '' && in_array((string) ($titulo['Acp'] ?? ''), array('6', '8'), true)) {
                return self::recusa('A nota ' . $titulo['Nota'] . ' do título ' . $titulo['Duplicata'] . ' não tem protocolo de autorização.');
            }
        }
        if ($lado === 'receber' && !Carteira::cliente($contexto, $pessoa)) {
            return self::recusa(Carteira::FORA);
        }
        $total = round(array_sum(array_map(static fn (array $x): float => (float) $x['Saldo'], $titulos)), 2);
        if ($total <= 0) {
            return self::recusa('Os títulos marcados não têm saldo.');
        }
        $primeiro = $titulos[0];
        $portador = $portador !== '' ? $portador : (string) $primeiro['Portador'];
        if (!ctype_digit($portador) || (int) $portador <= 0) {
            return self::recusa(Baixa::SEM_PORTADOR, array('portador' => Baixa::SEM_PORTADOR));
        }
        $valores = self::repartir($total, $parcelas);
        return array(
            'titulos' => $titulos, 'pessoa' => $pessoa, 'total' => $total, 'portador' => $portador, 'valores' => $valores,
            'acrescimos' => self::repartir($pedido['acrescimo'], $parcelas), 'descontos' => self::repartir($pedido['desconto'], $parcelas),
            'vencimentos' => array_map(static fn (int $i): string => date('Y-m-d', strtotime($pedido['vencimento'] . ' +' . ($pedido['intervalo'] * $i) . ' days')), array_keys($valores)),
        );
    }

    private static function inserir(Conexao $db, string $lado, array $primeiro, string $portador, string $duplicata, string $documento, string $vencimento, float $valor, int $parcela, int $parcelas, string $origem): ?string
    {
        $quanto = number_format($valor, 2, '.', '');
        if ($lado === 'receber') {
            $comissao = (float) ($primeiro['Comissao'] ?? 0);
            $id = $db->executar(
                'INSERT INTO T002 (T002_D024_Id, T002_C004_Id, T002_D027_Id, T002_D014_Id, T002_D032_Id, T002_Nome_Cliente, T002_Numero_Duplicata, T002_Numero_Documento,'
                . ' T002_Data_Emissao, T002_Data_Vencimento, T002_Data_Vencimento_Original, T002_Valor_Duplicata, T002_Valor_Original, T002_Data_Lancamento, T002_Hora_Lancamento,'
                . ' T002_Numero_Parcela, T002_Total_Parcelas, T002_Observacao_2, T002_T007_Id, T002_Flag_Agrupado_Reparcelado, T002_Observacao_Reparcelamento,'
                . " T002_Percentual_Comissao, T002_Valor_Comissao) VALUES (?, ?, ?, ?, ?, ?, ?, ?, CURDATE(), ?, ?, ?, ?, CURDATE(), CURTIME(), ?, ?, '*** REPARCELAMENTO ***', ?, 'S', ?, ?, ?)",
                array(
                    $primeiro['Pessoa'], $primeiro['Empresa'], $portador, $primeiro['Plano'], $primeiro['Grupo'], Baixa::cabido((string) $primeiro['Nome'], 100), $duplicata,
                    Baixa::cabido($documento, 2000), $vencimento, $vencimento, $quanto, $quanto, $parcela, $parcelas, $primeiro['NotaId'], Baixa::cabido($origem, 2000),
                    number_format($comissao, 2, '.', ''), number_format($valor * $comissao / 100, 2, '.', ''),
                ),
            );
        } else {
            $id = $db->executar(
                'INSERT INTO T015 (T015_D024_Id, T015_C004_Id, T015_D031_Id, T015_D014_Id, T015_D032_Id, T015_D073_Id, T015_Nome_Cliente, T015_Numero_Duplicata, T015_Numero_Documento,'
                . ' T015_Data_Emissao, T015_Data_Vencimento, T015_Data_Vencimento_Original, T015_Valor_Duplicata, T015_Valor_Original, T015_Data_Lancamento, T015_Hora_Lancamento,'
                . " T015_Numero_Parcela, T015_Total_Parcelas, T015_Observacao_2, T015_Observacao_Reparcelamento, T015_Codigo_Barras)"
                . " VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, CURDATE(), ?, ?, ?, ?, CURDATE(), CURTIME(), ?, ?, '*** REPARCELAMENTO ***', ?, '')",
                array(
                    $primeiro['Pessoa'], $primeiro['Empresa'], $portador, $primeiro['Plano'], $primeiro['Grupo'], $primeiro['Centro'], Baixa::cabido((string) $primeiro['Nome'], 100),
                    $duplicata, Baixa::cabido($documento, 2000), $vencimento, $vencimento, $quanto, $quanto, $parcela, $parcelas, Baixa::cabido($origem, 2000),
                ),
            );
        }
        if ($id === false || $id === '') {
            error_log('[fx financeiro] o banco recusou a parcela: ' . $db->erro());
            return null;
        }
        return (string) $id;
    }

    private static function desfazer(Conexao $db, string $mensagem): array
    {
        $db->desfazer();
        return self::recusa($mensagem);
    }

    private static function recusa(string $mensagem, array $erros = array()): array
    {
        return $erros !== array() ? array('ok' => false, 'geral' => $mensagem, 'erros' => $erros) : array('ok' => false, 'geral' => $mensagem);
    }
}
