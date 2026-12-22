<?php

namespace Fx\Dominio\Financeiro;

use Fx\Framework\Banco\Conexao;

/**
 * O arquivo do Serasa Relato (Relato Comportamental de Negócios), portado do
 * FIN001::serasaRelatoNormal (src/hardness3/bibliotecas/classes/FIN001.php:4903-5083). O layout
 * do Serasa é o contrato: cada campo, cada espaço e o CRLF entre as linhas saem como no Hardness,
 * inclusive as correções que ele fazia para o Serasa aceitar o arquivo.
 *
 * Como o legado, lê os clientes e os títulos de todas as empresas; só o CNPJ do cabeçalho é o da
 * empresa da sessão. O legado não ordenava; aqui a ordem é a da chave, a que a base devolvia.
 */
final class SerasaRelato
{
    public const SEM_LANCAMENTOS = 'Sem lançamentos no período!';
    public const PERIODICIDADES = array('D' => 'Diário', 'S' => 'Semanal', 'M' => 'Mensal', 'Q' => 'Quinzenal');

    /**
     * A remessa normal de $inicio a $fim (Y-m-d). Devolve o arquivo, ou a mensagem quando não há o
     * que mandar.
     *
     * @return string|array{erro: string}
     */
    public static function remessaNormal(Conexao $db, string $empresa, string $inicio, string $fim, string $periodo): string|array
    {
        $cnpjDaEmpresa = $db->consultar('SELECT C004_Cnpj FROM C004 WHERE C004_Id = ?', array($empresa));
        $clientes = $db->consultar(
            'SELECT D024_Cnpj, D024_Data_Cadastro FROM D024 WHERE (D024_Data_Cadastro >= ? AND D024_Data_Cadastro <= ?) ORDER BY D024_Id',
            array($inicio, $fim),
        );
        $titulos = $db->consultar(
            'SELECT D024_Cnpj, T002_Numero_Duplicata, T002_Data_Emissao, T002_Valor_Duplicata, T002_Data_Vencimento, T002_Data_Recebimento, T002_Data_Exclusao'
            . ' FROM T002 LEFT JOIN D024 ON D024_Id = T002_D024_Id'
            . ' WHERE (T002_Data_Emissao >= ? AND T002_Data_Emissao <= ?) OR (T002_Data_Vencimento >= ? AND T002_Data_Vencimento <= ?)'
            . ' OR (T002_Data_Recebimento >= ? AND T002_Data_Recebimento <= ?) OR (T002_Data_Exclusao >= ? AND T002_Data_Exclusao <= ?)'
            . ' ORDER BY T002_Id',
            array($inicio, $fim, $inicio, $fim, $inicio, $fim, $inicio, $fim),
        );
        if (!is_array($cnpjDaEmpresa) || !is_array($clientes) || !is_array($titulos)) {
            return array('erro' => 'Não foi possível ler os títulos do período.');
        }
        // Sem o CNPJ da empresa o cabeçalho sairia curto, e o Serasa recusaria o arquivo inteiro.
        if (strlen(self::cnpj($cnpjDaEmpresa[0]['C004_Cnpj'] ?? '')) !== 14) {
            return array('erro' => 'A empresa da sessão não tem CNPJ cadastrado.');
        }
        if ($titulos === array()) {
            return array('erro' => self::SEM_LANCAMENTOS);
        }

        $header = '00' . 'RELATO COMP NEGOCIOS' . self::cnpj($cnpjDaEmpresa[0]['C004_Cnpj'] ?? '') . str_replace('-', '', $inicio) . str_replace('-', '', $fim) . $periodo
            . str_pad('', 15) . str_pad('', 3) . str_pad('', 29) . 'V.' . '01' . str_pad('', 26);

        $detalhe = array();
        // Tempo de relacionamento: os clientes (CNPJ) cadastrados no período.
        $tempoDeRelacionamento = 0;
        foreach ($clientes as $cliente) {
            $cnpj = self::cnpj($cliente['D024_Cnpj'] ?? '');
            if (strlen($cnpj) !== 14) {
                continue;
            }
            $cadastro = explode(' ', str_replace('-', '', (string) ($cliente['D024_Data_Cadastro'] ?? '')))[0];
            $detalhe[] = '01' . $cnpj . '01' . $cadastro . '2' . str_pad('', 38) . str_pad('', 34) . str_pad('', 1) . str_pad('', 30);
            $tempoDeRelacionamento++;
        }

        // Os títulos com emissão, vencimento, pagamento ou exclusão no período.
        $informados = 0;
        $numeros = array();
        foreach ($titulos as $titulo) {
            $cnpj = self::cnpj($titulo['D024_Cnpj'] ?? '');
            if (strlen($cnpj) !== 14) {
                continue;
            }
            $recebimento = (string) ($titulo['T002_Data_Recebimento'] ?? '');
            $pagamento = str_replace('-', '', $recebimento);
            // "DATA DE PAGAMENTO SUPERIOR A DATA FINAL (DT ATE) DA REMESSA": vai em branco.
            if ($pagamento === '00000000' || $pagamento === '' || $recebimento > $fim) {
                $pagamento = '        ';
            }
            $valor = str_replace('.', '', (string) ($titulo['T002_Valor_Duplicata'] ?? ''));
            // O título excluído vai com 9999999999999 no valor.
            $exclusao = str_replace('-', '', (string) ($titulo['T002_Data_Exclusao'] ?? ''));
            if ($exclusao !== '00000000' && $exclusao !== '') {
                $valor = '9999999999999';
            }
            // As dez primeiras posições do número, sem vírgula.
            $numero = str_pad(str_replace(',', '', substr((string) ($titulo['T002_Numero_Duplicata'] ?? ''), 0, 10)), 10);
            // "REGISTRO DE PAGTO INFORMADO EM DUPLICIDADE": o mesmo número vai uma vez só.
            if (isset($numeros[$numero])) {
                continue;
            }
            $numeros[$numero] = true;
            // "VALOR DO TITULO INVALIDO". O empty e o <= 0 em texto são os do legado ('000' fica fora).
            if (empty($valor) || $valor <= 0) {
                continue;
            }
            $informados++;
            $detalhe[] = '01' . $cnpj . '05' . $numero . str_pad(str_replace('-', '', (string) ($titulo['T002_Data_Emissao'] ?? '')), 8)
                . str_pad($valor, 13, '0', STR_PAD_LEFT) . str_pad(str_replace('-', '', (string) ($titulo['T002_Data_Vencimento'] ?? '')), 8)
                . str_pad($pagamento, 8) . str_pad('', 34) . str_pad('', 1) . str_pad('', 24) . str_pad('', 2) . str_pad('', 1) . str_pad('', 1) . str_pad('', 2);
        }

        // Nada passou pelos filtros: o legado entregava só cabeçalho e trailler; aqui avisa (ticket 09).
        if ($detalhe === array()) {
            return array('erro' => self::SEM_LANCAMENTOS);
        }

        $trailler = '99' . str_pad((string) $tempoDeRelacionamento, 11, '0', STR_PAD_LEFT) . str_pad('', 44) . str_pad((string) $informados, 11, '0', STR_PAD_LEFT)
            . str_pad('', 11) . str_pad('', 11) . str_pad('', 10) . str_pad('', 30);

        return $header . "\r\n" . implode("\r\n", $detalhe) . "\r\n" . $trailler;
    }

    /**
     * A resposta ao arquivo de conciliação que o Serasa devolve, portada do
     * FIN001::serasaRelatoConciliacao (src/hardness3/bibliotecas/classes/FIN001.php:5090-5149).
     * Cabeçalho e trailler voltam como vieram; em cada título, a data de pagamento (posições 58 a
     * 65) é a da base, ou branco quando não há título, ele está em aberto ou foi pago depois da
     * data final da última remessa (a do cabeçalho). Devolve o arquivo, ou o erro.
     *
     * @return string|array{erro: string}
     */
    public static function conciliacao(Conexao $db, string $arquivo): string|array
    {
        $linhas = explode("\n", $arquivo);
        $cabecalho = str_replace(array("\n", "\r"), '', $linhas[0]);
        $ultimaRemessa = substr($cabecalho, 44, 8);
        // O legado não conferia: um cabeçalho sem data parava o PHP no new DateTime.
        if (!str_starts_with($cabecalho, '00') || !preg_match('/^\d{8}$/', $ultimaRemessa) || !checkdate((int) substr($ultimaRemessa, 4, 2), (int) substr($ultimaRemessa, 6, 2), (int) substr($ultimaRemessa, 0, 4))) {
            return array('erro' => 'O arquivo não é uma conciliação do Relato: o cabeçalho não tem a data da última remessa.');
        }

        $retorno = '';
        $ultima = count($linhas) - 1;
        foreach ($linhas as $i => $linha) {
            $linha = str_replace(array("\n", "\r"), '', $linha);
            if ($i === 0) {
                $retorno .= $linha . "\r\n";
                continue;
            }
            // A última linha, e o trailler quando o arquivo termina em quebra de linha, vão sem CRLF.
            if ($i === $ultima || ($i === $ultima - 1 && str_starts_with($linha, '99'))) {
                $retorno .= $linha;
                continue;
            }

            $cnpj = substr($linha, 2, 14);
            $cnpj = substr($cnpj, 0, 2) . '.' . substr($cnpj, 2, 3) . '.' . substr($cnpj, 5, 3) . '/' . substr($cnpj, 8, 4) . '-' . substr($cnpj, 12, 2);
            $titulo = $db->consultar(
                'SELECT T002_Data_Recebimento FROM T002 LEFT JOIN D024 ON T002_D024_Id = D024_Id'
                . ' WHERE T002_Numero_Duplicata = ? AND D024_Cnpj = ? ORDER BY T002_Id LIMIT 1',
                array(trim(substr($linha, 18, 10)), $cnpj),
            );
            if (!is_array($titulo)) {
                return array('erro' => 'Não foi possível ler os títulos da conciliação.');
            }
            $recebimento = str_replace('-', '', (string) ($titulo[0]['T002_Data_Recebimento'] ?? ''));
            // "DT PAGTO (ARQ.CORRECAO) MAIOR DT ULTIMA REMESSA PRECESSADA": vai em branco.
            if ($recebimento === '00000000' || $recebimento === '' || substr($recebimento, 0, 8) > $ultimaRemessa) {
                $recebimento = '        ';
            }
            // O substr(…, 65, -1) do legado tira o último caractere da linha; fica igual ao que o Serasa já recebe.
            $retorno .= substr($linha, 0, 57) . $recebimento . substr($linha, 65, -1) . "\r\n";
        }
        return $retorno;
    }

    /** O CNPJ sem ponto, barra e traço, como o legado (o resto fica). */
    private static function cnpj(mixed $cnpj): string
    {
        return str_replace(array('.', '/', '-'), '', (string) $cnpj);
    }
}
