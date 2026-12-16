<?php

namespace Fx\Dominio\Financeiro\Cobranca;

use Fx\Dominio\Financeiro\Cobranca\Remessa\BancoDoBrasil240;
use Fx\Dominio\Financeiro\Cobranca\Remessa\BancoDoBrasil400;
use Fx\Dominio\Financeiro\Cobranca\Remessa\Itau400;
use Fx\Dominio\Financeiro\Cobranca\Remessa\LayoutDeRemessa;
use Fx\Dominio\Financeiro\Cobranca\Remessa\Santander400;
use Fx\Framework\Banco\Conexao;

/**
 * Gera o arquivo de remessa de uma conta: FIN001::gerarRemessaBancaria (FIN001.php:1004) mais o
 * começo e o fim de cada layouts_remessa/{banco}/remessa_*.php (a seleção, as conferências do
 * cadastro do cliente, a T035 e a marca nos títulos). O texto sai dos layouts nativos (Remessa\*),
 * iguais ao legado byte a byte.
 *
 * Entram os títulos da empresa com boleto ativo desta conta, abertos, sem remessa e marcados para
 * enviar ao banco (T002_Flag_Enviar_Banco = 'S'). Numa transação: a T035 com o conteúdo, o nome
 * (ddmmaa + número do dia, como o legado), e nos títulos a remessa e o "enviar" desligado. O BB 240
 * avança o sequencial da conta (D007_Numero_Sequencial_Remessa).
 */
final class GeracaoDaRemessa
{
    public const NADA = 'Nenhum boleto desta conta está esperando remessa.';

    /** Os títulos que esperam remessa, sem o recorte da conta (WHERE do FIN001.php:1008). */
    public const ESPERANDO = "T002_Flag_Enviar_Banco = 'S' AND IFNULL(T002_Flag_Cancelada, 'N') <> 'S' AND IFNULL(T002_T035_Id, 0) <= 0"
        . " AND IFNULL(T002_T002_Id_Agrupado, 0) <= 0 AND (T002_Data_Recebimento IS NULL OR T002_Data_Recebimento = '0000-00-00')"
        . " AND IFNULL(T002_T117_Id, 0) > 0 AND T117_Id IS NOT NULL AND IFNULL(T117_Flag_Cancelado, 'N') <> 'S'";

    /** O layout da conta, ou null quando o sistema ainda não gera remessa dela. */
    public static function layout(Conta $conta): ?LayoutDeRemessa
    {
        return match ($conta->banco . '/' . $conta->layout) {
            '341/400' => new Itau400(),
            '033/400' => new Santander400(),
            '001/400' => strlen($conta->convenio) === 7 ? new BancoDoBrasil400() : null,
            '001/240' => new BancoDoBrasil240(),
            default => null,
        };
    }

    /**
     * @return array{ok: bool, remessa?: string, nome?: string, conteudo?: string, titulos?: int, total?: float, erro?: string}
     */
    public static function gerar(Conexao $db, int $empresa, string $conta, \DateTimeImmutable $hoje): array
    {
        $erro = static fn (string $m): array => array('ok' => false, 'erro' => $m);
        if (!ctype_digit($conta)) {
            return $erro('Escolha a conta.');
        }
        $linhaConta = $db->consultar(
            'SELECT D007.*, D062_Numero_Banco, D062_Nome_Banco, C004.* FROM D007 LEFT JOIN D062 ON D062_Id = D007_D062_Id'
            . ' LEFT JOIN C004 ON C004_Id = D007_C004_Id WHERE D007_Id = ? AND D007_C004_Id = ?',
            array($conta, $empresa),
        );
        if (!is_array($linhaConta) || !isset($linhaConta[0])) {
            return $erro(GeracaoDoBoleto::SEM_CONTA);
        }
        $linhaConta = $linhaConta[0];
        $dados = Conta::daLinha($linhaConta);
        if (($linhaConta['D007_Flag_Ativo'] ?? 'S') === 'N') {
            return $erro('A conta ' . trim((string) $linhaConta['D007_Nome_Banco']) . ' está inativa.');
        }
        if ($dados->tipoRegistro !== '1') {
            return $erro('A remessa é só da cobrança com registro; ajuste o tipo de registro da conta.');
        }
        $layout = self::layout($dados);
        if ($layout === null) {
            return $erro('O sistema ainda não gera remessa do banco ' . $dados->banco . ' em CNAB ' . $dados->layout
                . ($dados->banco === '001' && $dados->layout === '400' ? ' com convênio de ' . strlen($dados->convenio) . ' dígitos' : '') . '.');
        }
        $problema = $layout->problemaNaConta($linhaConta);
        if ($problema !== null) {
            return $erro($problema);
        }
        $boletos = $db->consultar(
            'SELECT T002.*, T117.*, D024.*, D020.*, D018.*, T007_Id, T007_Numero_Protocolo_Nfe, T007_Numero_Nota_Fiscal, T007_Flag_ACP FROM T002'
            . ' JOIN T117 ON T117_Id = T002_T117_Id LEFT JOIN D024 ON D024_Id = T002_D024_Id LEFT JOIN D020 ON D020_Id = D024_D020_Id'
            . ' LEFT JOIN D018 ON D018_Id = D020_D018_Id LEFT JOIN T007 ON T007_Id = T002_T007_Id'
            . ' WHERE ' . self::ESPERANDO . ' AND T002_C004_Id = ? AND T117_D007_Id = ? ORDER BY T117_Id',
            array($empresa, $conta),
        );
        if ($boletos === false) {
            return $erro('Não foi possível ler os boletos.');
        }
        if ($boletos === array()) {
            return $erro(self::NADA);
        }
        $problemas = self::conferir($boletos);
        if ($problemas !== array()) {
            return $erro(implode("\n", $problemas));
        }
        if (!$db->iniciar()) {
            return $erro('Não foi possível gravar a remessa.');
        }
        $doDia = $db->consultar('SELECT COUNT(*) AS n FROM T035 WHERE T035_Data_Processamento >= ? AND T035_Data_Processamento < ? + INTERVAL 1 DAY', array($hoje->format('Y-m-d'), $hoje->format('Y-m-d')));
        $numero = (is_array($doDia) && isset($doDia[0]) ? (int) $doDia[0]['n'] : 0) + 1;
        $nome = $hoje->format('dmy') . str_pad((string) $numero, 2, '0', STR_PAD_LEFT);
        $total = round(array_sum(array_map(static fn (array $b): float => (float) $b['T117_Valor_Total'], $boletos)), 2);
        $id = $db->executar(
            'INSERT INTO T035 (T035_D007_Id, T035_C004_Id, T035_D062_Id, T035_Data_Processamento, T035_Nome_Arquivo, T035_Numero_Titulos, T035_Total_Remessa) VALUES (?, ?, ?, ?, ?, ?, ?)',
            array($conta, $empresa, $linhaConta['D007_D062_Id'] ?? null, $hoje->format('Y-m-d H:i:s'), $nome, count($boletos), number_format($total, 2, '.', '')),
        );
        if ($id === false || $id === '0') {
            $db->desfazer();
            return $erro('Não foi possível gravar a remessa.');
        }
        try {
            $conteudo = $layout->gerar($linhaConta, $boletos, (int) $id, $hoje);
        } catch (CampoGrande $e) {
            $db->desfazer();
            return $erro('Um campo não cabe no layout do banco: ' . $e->getMessage());
        }
        $passos = array(
            array('UPDATE T035 SET T035_Conteudo_Arquivo = ?, T035_Sequencial_Remessa = ? WHERE T035_Id = ?', array(
                $conteudo, $layout->avancaSequencialDaConta() ? $dados->sequencialRemessa + 1 : (int) $id, $id,
            )),
        );
        foreach ($boletos as $b) {
            $passos[] = array("UPDATE T002 SET T002_Flag_Enviar_Banco = 'N', T002_T035_Id = ? WHERE T002_Id = ?", array($id, $b['T002_Id']));
            $passos[] = array('UPDATE T117 SET T117_T035_Id = ? WHERE T117_Id = ?', array($id, $b['T117_Id']));
        }
        if ($layout->avancaSequencialDaConta()) {
            $passos[] = array('UPDATE D007 SET D007_Numero_Sequencial_Remessa = ? WHERE D007_Id = ?', array($dados->sequencialRemessa + 1, $conta));
        }
        foreach ($passos as [$sql, $valores]) {
            if ($db->executar($sql, $valores) === false) {
                $db->desfazer();
                return $erro('Não foi possível gravar a remessa.');
            }
        }
        if (!$db->confirmar()) {
            $db->desfazer();
            return $erro('Não foi possível gravar a remessa.');
        }
        return array('ok' => true, 'remessa' => $id, 'nome' => $nome, 'conteudo' => $conteudo, 'titulos' => count($boletos), 'total' => $total);
    }

    /**
     * As conferências do legado antes de gerar: linha digitável sem valor, nota sem autorização,
     * nosso número repetido e cliente sem CPF/CNPJ, endereço, bairro, CEP ou cidade.
     *
     * @param list<array<string, mixed>> $boletos
     * @return list<string>
     */
    public static function conferir(array $boletos): array
    {
        $problemas = array();
        $nossos = array();
        foreach ($boletos as $b) {
            $v = static fn (string $k): string => trim((string) ($b[$k] ?? ''));
            $titulo = $v('T002_Numero_Duplicata') !== '' ? $v('T002_Numero_Duplicata') : $v('T002_Id');
            $cliente = $v('D024_Nome_Empresa') !== '' ? $v('D024_Nome_Empresa') : 'do título ' . $titulo;
            if (str_ends_with($v('T117_Linha_Digitavel'), '0000000000')) {
                $problemas[] = 'O boleto do título ' . $titulo . ' está com a linha digitável sem valor.';
            }
            if ((int) ($b['T002_T007_Id'] ?? 0) > 0 && $v('T007_Numero_Protocolo_Nfe') === '' && in_array($v('T007_Flag_ACP'), array('6', '8'), true)) {
                $problemas[] = 'A nota ' . $v('T007_Numero_Nota_Fiscal') . ' do título ' . $titulo . ' ainda não foi autorizada.';
            }
            $nossos[$v('T117_Nosso_Numero')][] = $titulo;
            $digitos = static fn (string $k): string => (string) preg_replace('/\D/', '', $v($k));
            $pessoa = $v('D024_Flag_Pessoa_Fisica_Juridica');
            $faltas = array();
            if ($pessoa === 'F' && $digitos('D024_Cpf') === '') {
                $faltas[] = 'CPF';
            }
            if ($pessoa === 'J' && $digitos('D024_Cnpj') === '') {
                $faltas[] = 'CNPJ';
            }
            foreach (array('D024_Endereco' => 'endereço', 'D024_Bairro' => 'bairro', 'D024_Cep' => 'CEP', 'D020_Nome_Cidade' => 'cidade') as $coluna => $nome) {
                if ($v($coluna) === '' || ($coluna === 'D024_Cep' && $digitos($coluna) === '')) {
                    $faltas[] = $nome;
                }
            }
            if ($faltas !== array()) {
                $problemas[] = 'Cliente ' . $cliente . ' está sem ' . implode(', ', $faltas) . '.';
            }
        }
        foreach ($nossos as $nosso => $titulos) {
            if (count($titulos) > 1) {
                $problemas[] = 'O nosso número ' . $nosso . ' se repete nos títulos ' . implode(', ', $titulos) . '.';
            }
        }
        return array_values(array_unique($problemas));
    }
}
