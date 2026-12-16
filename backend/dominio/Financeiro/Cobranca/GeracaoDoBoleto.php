<?php

namespace Fx\Dominio\Financeiro\Cobranca;

use Fx\Framework\Banco\Conexao;

/**
 * Gera o boleto (T117) de um título a receber: FIN005::gerarBoleto (bibliotecas/classes/FIN005.php:68)
 * mais o hardness/boleto/include/gerar_{banco}.php, que montava o código de barras, a linha digitável
 * e o nosso número. Um boleto por título (o legado juntava num boleto só os títulos marcados do
 * mesmo cliente; aqui o agrupar fica para a renegociação).
 *
 * Por título, na transação de quem chama: trava a D007, tira a próxima sequência do nosso número
 * (D007_Nosso_Numero; no BB e no Santander ela guarda o último usado, no Itaú o próximo, como no
 * legado) pulando a que já existir na T117 da conta, grava a T117 com barras e linha, a mensagem de
 * juros e multa na T117A, e no título o boleto, a conta, o vencimento anterior no histórico
 * (T002_Data_Vencimento_1..5) e o "enviar ao banco" para a próxima remessa quando a cobrança é
 * registrada.
 */
final class GeracaoDoBoleto
{
    public const SEM_CONTA = 'Conta de cobrança não encontrada nesta empresa.';
    public const BANCO_SEM_BOLETO = 'O sistema ainda não gera boleto do banco ';
    public const SEM_TIPO = 'Defina na conta se a cobrança é com ou sem registro.';
    public const TITULO = 'O título não está aberto, já tem boleto ou não tem saldo.';

    /**
     * Gera os boletos numa transação própria.
     *
     * @param list<string> $titulos ids da T002
     * @return array{ok: bool, boletos?: list<string>, erro?: string}
     */
    public static function gerar(Conexao $db, int $empresa, string $conta, array $titulos): array
    {
        if (!$db->iniciar()) {
            return array('ok' => false, 'erro' => 'Não foi possível gerar o boleto.');
        }
        $boletos = array();
        foreach ($titulos as $titulo) {
            $gerado = self::gerarNaTransacao($db, $empresa, $conta, (string) $titulo);
            if (is_string($gerado) && !ctype_digit($gerado)) {
                $db->desfazer();
                return array('ok' => false, 'erro' => 'Título ' . $titulo . ': ' . $gerado);
            }
            $boletos[] = (string) $gerado;
        }
        if (!$db->confirmar()) {
            $db->desfazer();
            return array('ok' => false, 'erro' => 'Não foi possível gerar o boleto.');
        }
        return array('ok' => true, 'boletos' => $boletos);
    }

    /**
     * Gera o boleto de um título dentro da transação de quem chama (a NF-e usa assim).
     * Devolve o T117_Id, ou a mensagem do que impediu.
     */
    public static function gerarNaTransacao(Conexao $db, int $empresa, string $conta, string $titulo): string
    {
        if (!ctype_digit($titulo) || !ctype_digit($conta)) {
            return self::TITULO;
        }
        $linhas = $db->consultar(Conta::SQL . ' AND D007_C004_Id = ? FOR UPDATE', array($conta, $empresa));
        if (!is_array($linhas) || !isset($linhas[0])) {
            return self::SEM_CONTA;
        }
        $dados = Conta::daLinha($linhas[0]);
        $banco = Bancos::do($dados->banco);
        if ($banco === null) {
            return self::BANCO_SEM_BOLETO . $dados->banco . '.';
        }
        $problema = $banco->problemaNaConta($dados);
        if ($problema !== null) {
            return $problema;
        }
        if (!in_array($dados->tipoRegistro, array('1', '2'), true)) {
            return self::SEM_TIPO;
        }
        $t = $db->consultar(
            'SELECT T002_Id, T002_D024_Id, T002_Valor_Saldo, T002_Data_Vencimento, T002_Data_Vencimento_1, T002_Data_Vencimento_2,'
            . ' T002_Data_Vencimento_3, T002_Data_Vencimento_4, T002_Data_Vencimento_5 FROM T002 LEFT JOIN T117 ON T117_Id = T002_T117_Id'
            . " WHERE T002_Id = ? AND T002_C004_Id = ? AND IFNULL(T002_Flag_Cancelada, 'N') <> 'S'"
            . " AND (T002_Data_Recebimento IS NULL OR T002_Data_Recebimento = '0000-00-00') AND IFNULL(T002_T002_Id_Agrupado, 0) <= 0"
            . " AND (T117_Id IS NULL OR T117_Flag_Cancelado = 'S') AND T002_Valor_Saldo > 0 FOR UPDATE",
            array($titulo, $empresa),
        );
        if (!is_array($t) || !isset($t[0])) {
            return self::TITULO;
        }
        $t = $t[0];
        $vencimento = (string) $t['T002_Data_Vencimento'];
        $valor = round((float) $t['T002_Valor_Saldo'], 2);

        // A sequência livre: o legado só conferia uma vez; aqui pula até achar uma que não exista.
        $itau = $dados->banco === '341';
        $atual = (int) ($dados->nossoNumero === '' ? '0' : $dados->nossoNumero);
        $sequencia = $itau ? max(1, $atual) : $atual + 1;
        for ($tentativa = 0; ; $tentativa++) {
            $nosso = $banco->nossoNumero($dados, (string) $sequencia);
            $existe = $db->consultar('SELECT 1 FROM T117 WHERE T117_D007_Id = ? AND T117_Nosso_Numero = ? LIMIT 1', array($conta, $nosso));
            if ($existe === false) {
                return 'Não foi possível conferir o nosso número.';
            }
            if ($existe === array()) {
                break;
            }
            if ($tentativa > 1000) {
                return 'Não há nosso número livre perto de ' . $sequencia . '. Confira o Nosso Número da conta.';
            }
            $sequencia++;
        }
        $barras = CodigoDeBarras::barras($dados->banco, $vencimento, $valor, $banco->campoLivre($dados, (string) $sequencia));
        $comRegistro = $dados->tipoRegistro === '1';
        $layout = $linhas[0]['D007_Flag_Layout'] ?? '';
        $id = $db->executar(
            'INSERT INTO T117 (T117_C004_Id, T117_D024_Id, T117_D007_Id, T117_Data_Emissao, T117_Data_Vencimento, T117_Valor_Total,'
            . ' T117_Percentual_Juros_Dia, T117_Percentual_Multa, T117_Instrucoes, T117_Nosso_Numero, T117_Flag_Layout, T117_Flag_Com_Registro,'
            . ' T117_Codigo_Cedente, T117_Aceite, T117_Especie, T117_Especie_Documento, T117_Uso_Banco, T117_Codigo_Barras, T117_Linha_Digitavel,'
            . " T117_Flag_Enviar_Remessa, T117_T002_Id, T117_Flag_Cancelado) VALUES (?, ?, ?, CURDATE(), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'N')",
            array(
                $empresa, (string) $t['T002_D024_Id'], $conta, $vencimento, number_format($valor, 2, '.', ''),
                number_format($dados->jurosDia, 2, '.', ''), number_format($dados->multa, 2, '.', ''), self::cabido($dados->instrucoes, 65535),
                $nosso, (string) $layout !== '2' ? 'S' : 'N', $comRegistro ? 'S' : 'N',
                min((int) ($dados->codigoCedente !== '' ? $dados->codigoCedente : (string) $t['T002_D024_Id']), 2147483647),
                $dados->aceite, self::cabido($dados->especie, 30), self::cabido($dados->especieDocumento, 30),
                self::cabido(trim((string) ($linhas[0]['D007_Uso_Banco'] ?? '')), 30), $barras, CodigoDeBarras::linhaDigitavel($barras),
                $comRegistro ? 'S' : 'N', $titulo,
            ),
        );
        if ($id === false || $id === '0') {
            return 'Não foi possível gravar o boleto.';
        }
        $historico = '';
        foreach (array(1, 2, 3, 4, 5) as $n) {
            $anterior = $t['T002_Data_Vencimento_' . $n] ?? null;
            if ($anterior === null || $anterior === '' || $anterior === '0000-00-00') {
                $historico = 'T002_Data_Vencimento_' . $n . ' = T002_Data_Vencimento, ';
                break;
            }
        }
        $passos = array(
            array('INSERT INTO T117A (T117A_T117_Id, T117A_Mensagem_Juros_Multa) VALUES (?, ?)', array($id, self::mensagemDeJurosEMulta($dados, $valor))),
            array('UPDATE T002 SET ' . $historico . 'T002_T117_Id = ?, T002_D007_Id = ?' . ($comRegistro ? ", T002_Flag_Enviar_Banco = 'S'" : '') . ' WHERE T002_Id = ?', array($id, $conta, $titulo)),
            array('UPDATE D007 SET D007_Nosso_Numero = ? WHERE D007_Id = ?', array((string) ($itau ? $sequencia + 1 : $sequencia), $conta)),
        );
        foreach ($passos as [$sql, $valores]) {
            if ($db->executar($sql, $valores) === false) {
                error_log('[fx financeiro] boleto: o banco recusou: ' . $db->erro() . ' | ' . mb_substr($sql, 0, 200));
                return 'Não foi possível gravar o boleto.';
            }
        }
        return $id;
    }

    /**
     * A mensagem de juros e multa do boleto (prog/fin/fin005/form_func-ajax.php). O
     * D007_Percentual_Juros_Dia é, apesar do nome, ao mês. Com D007_Flag_Tipo_Multa 'P' sai em
     * percentual; senão em reais sobre o valor (juros do dia = % ao mês / 30). '' sem juros nem multa.
     */
    public static function mensagemDeJurosEMulta(Conta $conta, float $valor): string
    {
        $f = static fn (float $v): string => number_format($v, 2, ',', '.');
        $partes = array();
        if ($conta->tipoMulta === 'P') {
            if ($conta->multa > 0) {
                $partes[] = 'multa de ' . $f($conta->multa) . '%';
            }
            if ($conta->jurosDia > 0) {
                $partes[] = 'juros de ' . $f($conta->jurosDia) . '% ao mês';
            }
        } else {
            $multa = round(($conta->multa / 100) * $valor, 2);
            $juros = Cnab::jurosDoDia($conta->jurosDia, $valor);
            if ($multa > 0) {
                $partes[] = 'multa de R$ ' . $f($multa);
            }
            if ($juros > 0) {
                $partes[] = 'juros de R$ ' . $f($juros) . ' ao dia';
            }
        }
        return $partes === array() ? '' : 'Após o vencimento cobrar ' . implode(' e ', $partes) . '.';
    }

    private static function cabido(string $texto, int $largura): string
    {
        $latin1 = @iconv('UTF-8', 'ISO-8859-1//TRANSLIT//IGNORE', $texto);
        $limpo = $latin1 === false ? $texto : (string) iconv('ISO-8859-1', 'UTF-8', $latin1);
        return mb_substr(trim($limpo), 0, $largura);
    }
}
