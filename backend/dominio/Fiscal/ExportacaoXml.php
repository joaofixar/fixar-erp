<?php

namespace Fx\Dominio\Fiscal;

use Fx\Framework\Banco\Conexao;
use Fx\Framework\Literal;

/**
 * As exportações de XML do período num zip: NF-e emitidas e recebidas (FIS007) e CT-e recebidos e
 * emitidos (EST018). Reescrito de src/hardness3/bibliotecas/classes/FIS007.php e EST018.php, que não
 * são chamadas (ADR 0021). Os XML são os que o emissor do legado gravou na pasta de dados dele.
 *
 * Cada método recebe o que a janela do comando enviou e devolve a resposta do comando: o zip em
 * 'arquivo', ou os erros por campo, ou o erro geral. O zip não leva o que faltou: a lista vai num
 * erros.txt dentro dele, porque a resposta com arquivo não tem aviso.
 */
final class ExportacaoXml
{
    /** @param string $pasta A pasta de dados do legado (dados_usuarios/{base}), onde ficam nfe/ e cte/. */
    public function __construct(private Conexao $banco, private string $pasta)
    {
    }

    /**
     * A pasta de dados do legado a partir da do framework: o conf.php do legado troca hardness3 por
     * hardness no caminho (src/hardness3/scripts/auditoriaCampo.php:53, a mesma regra do conf.php).
     */
    public static function pastaDoLegado(string $dados): string
    {
        return str_replace('hardness3', 'hardness', $dados);
    }

    /** FIS007::exportarXMLNfe (FIS007.php:14-229): as NF-e e NFC-e autorizadas, e o XML do cancelamento. */
    public function nfe(array $dados): array
    {
        $periodo = self::periodo($dados);
        if (isset($periodo['erros'])) {
            return array('ok' => false, 'erros' => $periodo['erros']);
        }
        [$inicio, $fim, $empresa] = $periodo;
        $sql = 'SELECT T007_Codigo_CFOP AS cfop, T007_Flag_ACP AS acp, T007_Data_Emissao AS emissao,'
            . ' T007_Numero_Protocolo_Nfe AS protocolo, T007_Flag_SCAN AS scan, T007_Numero_Nota_Fiscal AS numero,'
            . ' T007_Numero_Protocolo_Cancelamento_Nfe AS cancelamento, T007_Chave_Acesso_Nfe AS chave'
            . ' FROM T007 LEFT JOIN D024 ON D024_Id = T007_D024_Id'
            . ' WHERE T007_C004_Id = ' . $empresa
            . ' AND T007_Data_Emissao >= ' . Literal::texto($inicio) . ' AND T007_Data_Emissao <= ' . Literal::texto($fim)
            . " AND IFNULL(T007_Numero_Protocolo_Nfe, '') != '' AND T007_Flag_ACP IN ('6', '8')";
        if (self::chave($dados, 'cliente') !== '') {
            $sql .= ' AND T007_D024_Id = ' . self::chave($dados, 'cliente');
        }
        $uf = '';
        if (self::chave($dados, 'uf') !== '') {
            $sql .= ' AND D024_D018_Id = ' . self::chave($dados, 'uf');
            $uf = (string) ($this->banco->consultar('SELECT D018_Uf AS uf FROM D018 WHERE D018_Id = ' . self::chave($dados, 'uf'))[0]['uf'] ?? '');
        }
        if (($dados['canceladas'] ?? '') !== 'S') {
            $sql .= " AND T007_Flag_Cancelada != 'S'";
        }
        $notas = $this->banco->consultar($sql . ' ORDER BY T007_Codigo_CFOP, T007_Data_Emissao, T007_Numero_Nota_Fiscal');
        if (!is_array($notas) || $notas === array()) {
            return array('ok' => false, 'geral' => 'Não há notas no período.');
        }
        $separar = ($dados['separar'] ?? '') === 'S';
        $itens = array();
        foreach ($notas as $nota) {
            $pasta = 'XML/' . ($separar ? str_replace('.', '', (string) $nota['cfop']) . '/' : '');
            $nome = ($nota['acp'] === '6' ? 'NFe_' : 'NFCe_') . ($nota['scan'] === 'S' ? 'SCAN_' : '') . $nota['numero'];
            $itens[] = array(
                'origens' => array('nfe/xml/autorizado/' . substr((string) $nota['emissao'], 0, 7) . '/' . $nota['protocolo'] . '.xml'),
                'destino' => $pasta . $nome . '.xml',
                'falta' => 'XML não existe: NF ' . $nota['numero'] . ', protocolo ' . $nota['protocolo'] . '.',
            );
            if ((string) $nota['cancelamento'] !== '') {
                // FIS007.php:171-176: o evento de cancelamento (110111, sequência 01) quando não há o antigo.
                $itens[] = array(
                    'origens' => array('nfe/xml/autorizado/ID' . $nota['cancelamento'] . '.xml', 'nfe/xml/cancelado/ID110111' . $nota['chave'] . '01.xml'),
                    'destino' => $pasta . $nome . '_Cancelada.xml',
                    'falta' => 'XML de cancelamento não existe: NF ' . $nota['numero'] . ', protocolo ' . $nota['protocolo'] . '.',
                );
            }
        }
        return $this->pacote($itens, self::nome($inicio, $fim) . '_Empresa_' . $empresa . '_UF_' . $uf . '.zip', false);
    }

    /** FIS007::exportarXMLNfeEntrada (FIS007.php:256-407): as notas de entrada com protocolo. */
    public function nfeEntrada(array $dados): array
    {
        $periodo = self::periodo($dados);
        if (isset($periodo['erros'])) {
            return array('ok' => false, 'erros' => $periodo['erros']);
        }
        [$inicio, $fim, $empresa] = $periodo;
        // shortcut: T013_Data_Entrada é datetime e o legado compara com a data, então o último dia só entra até 00:00; corrigir se o dono pedir.
        $notas = $this->banco->consultar('SELECT T013_Codigo_CFOP AS cfop, T013_Numero_Nota_Fiscal AS numero, T013_Numero_Protocolo_Nfe AS protocolo'
            . ' FROM T013 WHERE T013_C004_Id = ' . $empresa
            . ' AND T013_Data_Entrada >= ' . Literal::texto($inicio) . ' AND T013_Data_Entrada <= ' . Literal::texto($fim)
            . " AND IFNULL(T013_Numero_Protocolo_Nfe, '') != ''"
            . ' ORDER BY T013_Codigo_CFOP, T013_Data_Entrada, T013_Numero_Nota_Fiscal');
        if (!is_array($notas) || $notas === array()) {
            return array('ok' => false, 'geral' => 'Não há notas no período.');
        }
        $separar = ($dados['separar'] ?? '') === 'S';
        $itens = array();
        foreach ($notas as $nota) {
            $itens[] = array(
                'origens' => array('nfe/xml/recebido/' . $nota['protocolo'] . '.xml'),
                'destino' => 'XML/' . ($separar ? str_replace('.', '', (string) $nota['cfop']) . '/' : '') . 'NFe_' . $nota['numero'] . '.xml',
                'falta' => 'XML não existe: NF ' . $nota['numero'] . ', protocolo ' . $nota['protocolo'] . '.',
            );
        }
        return $this->pacote($itens, self::nome($inicio, $fim) . '_Empresa_' . $empresa . '.zip', false);
    }

    /**
     * EST018::exportarXMLConhecimentos e exportarXMLConhecimentosEmitidos (EST018.php:14-146 e
     * 150-286). Pela data de emissão (data = 1, o padrão) ou de lançamento. Como no legado, um XML
     * que falta recusa o pacote inteiro (EST018.php:118 e 255).
     */
    public function cte(array $dados, bool $emitidos): array
    {
        $periodo = self::periodo($dados);
        if (isset($periodo['erros'])) {
            return array('ok' => false, 'erros' => $periodo['erros']);
        }
        [$inicio, $fim, $empresa] = $periodo;
        $data = ($dados['data'] ?? '1') === '2' ? 'T084_Data_Lancamento' : 'T084_Data_Emissao';
        $sql = 'SELECT T084_Numero_Protocolo_Cte AS protocolo, T084_Chave_Acesso_Cte AS chave, T084_Numero_Conhecimento AS numero, T084_Data_Emissao AS emissao'
            . ' FROM T084 WHERE T084_C004_Id = ' . $empresa
            . ($emitidos ? " AND T084_Flag_Entrada_Saida = 'S'" : " AND T084_Flag_Entrada_Saida != 'S'")
            . ' AND ' . $data . ' >= ' . Literal::texto($inicio) . ' AND ' . $data . ' <= ' . Literal::texto($fim)
            . " AND IFNULL(T084_Numero_Protocolo_Cte, '') != ''";
        // O campo Transportadora está comentado no formulário dos emitidos (prog/est/est018/form.php:180).
        if (!$emitidos && self::chave($dados, 'transportadora') !== '') {
            $sql .= ' AND T084_D022_Id = ' . self::chave($dados, 'transportadora');
        }
        $conhecimentos = $this->banco->consultar($sql . ' ORDER BY T084_Id, T084_Data_Emissao');
        if (!is_array($conhecimentos) || $conhecimentos === array()) {
            return array('ok' => false, 'geral' => 'Não há conhecimentos no período.');
        }
        $itens = array();
        foreach ($conhecimentos as $cte) {
            $itens[] = array(
                'origens' => array($emitidos
                    ? 'cte/xml/autorizado/' . substr((string) $cte['emissao'], 0, 7) . '/' . $cte['protocolo'] . '.xml'
                    : 'cte/xml/recebido/' . $cte['chave'] . '-' . $cte['protocolo'] . '.xml'),
                'destino' => $cte['numero'] . '.xml',
                'falta' => 'XML não existe: conhecimento ' . $cte['numero'] . ', protocolo ' . $cte['protocolo'] . '.',
            );
        }
        return $this->pacote($itens, self::nome($inicio, $fim) . '_Conhecimentos_Empresa_' . $empresa . '.zip', true);
    }

    /**
     * As conferências comuns (FIS007.php:44-58): as duas datas, a ordem delas e a empresa.
     *
     * @return array{0: string, 1: string, 2: string}|array{erros: array<string, string>}
     */
    private static function periodo(array $dados): array
    {
        $erros = array();
        $inicio = self::data($dados['inicio'] ?? '');
        $fim = self::data($dados['fim'] ?? '');
        if ($inicio === '') {
            $erros['inicio'] = 'Informe a data inicial.';
        }
        if ($fim === '') {
            $erros['fim'] = 'Informe a data final.';
        } elseif ($inicio !== '' && $fim < $inicio) {
            $erros['fim'] = 'A data final é menor que a inicial.';
        }
        $empresa = self::chave($dados, 'empresa');
        if ($empresa === '') {
            $erros['empresa'] = 'Selecione a empresa.';
        }
        return $erros === array() ? array($inicio, $fim, $empresa) : array('erros' => $erros);
    }

    /** A data ISO que o campo envia, conferida; vazio se não é data. */
    private static function data(mixed $valor): string
    {
        return is_string($valor) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $valor, $partes) === 1
            && checkdate((int) $partes[2], (int) $partes[3], (int) $partes[1]) ? $valor : '';
    }

    /** O id escolhido num campo; vazio se não é um número maior que zero (o "> 0" do legado). */
    private static function chave(array $dados, string $campo): string
    {
        $valor = (string) ($dados[$campo] ?? '');
        return ctype_digit($valor) && (int) $valor > 0 ? (string) (int) $valor : '';
    }

    /** O começo do nome do zip, como o legado: 01_03_2026_a_31_03_2026. */
    private static function nome(string $inicio, string $fim): string
    {
        return implode('_', array_reverse(explode('-', $inicio))) . '_a_' . implode('_', array_reverse(explode('-', $fim)));
    }

    /**
     * O zip com o XML de cada item: a primeira origem que existe, no destino dado. Nenhum XML achado
     * é erro (o "Erro! Por favor, contato o suporte técnico" do legado).
     *
     * @param list<array{origens: list<string>, destino: string, falta: string}> $itens
     */
    private function pacote(array $itens, string $nome, bool $faltaRecusa): array
    {
        $raiz = rtrim($this->pasta, '/\\') . '/';
        $achados = array();
        $faltas = array();
        foreach ($itens as $item) {
            $origem = null;
            foreach ($item['origens'] as $caminho) {
                if (is_file($raiz . $caminho)) {
                    $origem = $raiz . $caminho;
                    break;
                }
            }
            if ($origem === null) {
                $faltas[] = $item['falta'];
            } else {
                $achados[$item['destino']] = $origem;
            }
        }
        if ($achados === array() || ($faltaRecusa && $faltas !== array())) {
            return array('ok' => false, 'geral' => ($achados === array() ? 'Nenhum XML do período foi achado.' : 'Faltam XML, e o arquivo não foi gerado.') . "\n" . implode("\n", $faltas));
        }
        $temporario = tempnam(sys_get_temp_dir(), 'fx');
        $zip = new \ZipArchive();
        if ($temporario === false || $zip->open($temporario, \ZipArchive::OVERWRITE) !== true) {
            return array('ok' => false, 'geral' => 'Não foi possível montar o zip.');
        }
        foreach ($achados as $destino => $origem) {
            $zip->addFile($origem, $destino);
        }
        if ($faltas !== array()) {
            $zip->addFromString('erros.txt', implode("\r\n", $faltas));
        }
        $zip->close();
        $conteudo = (string) file_get_contents($temporario);
        unlink($temporario);
        return array('ok' => true, 'chave' => '', 'arquivo' => array('nome' => $nome, 'tipo' => 'application/zip', 'conteudo' => $conteudo));
    }
}
