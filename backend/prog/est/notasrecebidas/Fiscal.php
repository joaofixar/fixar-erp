<?php

namespace Fx\Prog\Est\Notasrecebidas;

use Fx\Framework\Banco\Conexao;
use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Formulario\Arquivo;
use Fx\Framework\Formulario\Auditoria;
use Fx\Framework\Literal;

/**
 * Carta de correção (T323, form.php:2143), observações (T297), obrigações (T298), CIAP (T316),
 * locação (EST004.php:9093) e o recebimento do WMS (form_func-ajax.php:596). O HTTP do WMS fica
 * em $envio; o teste troca o envio e não abre a rede.
 */
final class Fiscal
{
    public const NOTA = 'Nota fiscal de entrada não encontrada.';
    public const ARQUIVO = 'Selecione o arquivo da carta de correção.';
    public const FORMATO = 'O arquivo deve estar no formato XML ou PDF.';
    public const GRAVAR = 'Não foi possível gravar o arquivo da carta de correção.';
    public const REGISTRO = 'Não foi possível registrar o anexo da carta de correção.';
    public const NAO_LOCALIZADO = 'Anexo não localizado.';
    public const NAO_EXCLUIU = 'Não foi possível excluir o registro do anexo.';
    public const ARQUIVO_FICOU = 'O registro foi excluído, mas não foi possível remover o arquivo do servidor.';
    public const XML_AUSENTE = 'Carta de correção em XML não localizada.';
    public const CAMINHO = 'Caminho do arquivo inválido.';
    public const XML_FORA = 'Arquivo XML da carta de correção não localizado.';
    public const XML_INVALIDO = 'O XML da carta de correção é inválido.';
    public const SEM_TEXTO = 'O XML não possui o texto da correção.';
    public const FORA_DA_NOTA = 'A observação e o item precisam ser desta nota.';
    public const SEM_ATIVO = 'Escolha um item de ativo desta nota para o CIAP.';
    public const LOCACAO_OK = 'Foram preenchidas as locações de todos os produtos!';
    public const LOCACAO_TODAS = 'Todos produtos estão com locação.';
    public const WMS_OK = 'Nota enviada para WMS com sucesso!';
    public const WMS_CANCELOU = 'Nota cancelada no WMS com sucesso!';
    public const WMS_NOTA = 'Nota não encontrada, ou tipo de documento não confere com NF-e';

    private const PREFIXO = 'nfe/anexos/recebido/cce/';

    /** @var null|\Closure(array<string, mixed>): string vazio quando o WMS aceita */
    public static ?\Closure $envio = null;

    public static function cartas(Contexto $contexto): Definicao
    {
        return Construtor::de('T323')
            ->juntar('LEFT JOIN C007 ON C007_Id = T323_C007_Id')
            ->ordenar('T323_Data_Hora_Inclusao DESC, T323_Id DESC')
            ->coluna('T323_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('T323_Nome_Original', 'Arquivo', array('titulo' => true))
            ->coluna('T323_Tipo_Arquivo', 'Tipo')
            ->coluna('T323_Data_Hora_Inclusao', 'Incluído em')
            ->coluna('C007_Primeiro_Nome', 'Usuário')
            ->definicao();
    }

    public static function observacoes(Contexto $contexto): Definicao
    {
        return Construtor::de('T297')
            ->juntar('LEFT JOIN D188 ON D188_Id = T297_D188_Id')
            ->coluna('T297_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('D188_Codigo_Observacao', 'Código')
            ->coluna('D188_Descricao_Observacao', 'Descrição')
            ->coluna('T297_Descricao_Complementar_Observacao', 'Descrição complementar', array('titulo' => true))
            ->definicao();
    }

    public static function obrigacoes(Contexto $contexto): Definicao
    {
        return Construtor::de('T298')
            ->juntar('LEFT JOIN T297 ON T297_Id = T298_T297_Id')
            ->juntar('LEFT JOIN D189 ON D189_Id = T298_D189_Id')
            ->juntar('LEFT JOIN D188 ON D188_Id = T297_D188_Id')
            ->juntar('LEFT JOIN T014 ON T014_Id = T298_T014_Id')
            ->coluna('T298_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('D188_Codigo_Observacao', 'Código obs')
            ->coluna('T014_Descricao_Produto', 'Descrição produto', array('titulo' => true))
            ->coluna('D189_Codigo_Ajuste', 'Código ajuste')
            ->coluna('T298_Descricao_Complementar_Ajuste', 'Descrição complementar')
            ->coluna('T298_Valor_ICMS', 'Valor de ICMS', array('tipo' => 'numero', 'colunaCasasDecimais' => '2'))
            ->definicao();
    }

    public static function ciap(Contexto $contexto): Definicao
    {
        return Construtor::de('T316')
            ->juntar('LEFT JOIN T014 ON T014_Id = T316_T014_Id')
            ->juntar('LEFT JOIN D009 ON D009_Id = T014_D009_Id')
            ->juntar('LEFT JOIN D049 ON D049_Id = D009_D049_Id')
            ->juntar('LEFT JOIN D001 ON D001_Id = D049_D001_Id')
            ->coluna('T316_Id', 'Id', array('chavePrimaria' => true))
            ->coluna('D001_Codigo_Produto', 'Código')
            ->coluna('T316_Codigo_Produto_CIAP', 'Código escrituração')
            ->coluna('T316_Descricao_Utilizacao_Bem', 'Descrição utilização bem', array('titulo' => true))
            ->coluna('T316_Numero_Parcelas_Apropriacao', 'Nº parcelas')
            ->definicao();
    }

    /**
     * @param array{nome?: string, origem?: string} $arquivo
     * @return array{ok: bool, chave?: string, geral?: string}
     */
    public static function anexar(Contexto $contexto, string $nota, array $arquivo): array
    {
        if (!(new Regras())->pertence($contexto, $nota)) {
            return array('ok' => false, 'geral' => self::NOTA);
        }
        $nome = (string) ($arquivo['nome'] ?? '');
        $origem = (string) ($arquivo['origem'] ?? '');
        if ($nome === '' || !is_file($origem)) {
            return array('ok' => false, 'geral' => self::ARQUIVO);
        }
        $extensao = strtolower(pathinfo($nome, PATHINFO_EXTENSION));
        if (!in_array($extensao, array('xml', 'pdf'), true)) {
            return array('ok' => false, 'geral' => self::FORMATO);
        }
        $gravado = str_replace('.', '', uniqid('T323_', true)) . '.' . $extensao;
        $relativo = self::PREFIXO . 'T013_' . $nota . '/' . $gravado;
        $destino = rtrim($contexto->dados, "/\\") . '/' . $relativo;
        if (!Arquivo::guardar($origem, $destino)) {
            return array('ok' => false, 'geral' => self::GRAVAR);
        }
        $campos = array(
            'T323_T013_Id' => $nota,
            'T323_Tipo_Arquivo' => strtoupper($extensao),
            'T323_Nome_Original' => basename($nome),
            'T323_Nome_Arquivo' => $gravado,
            'T323_Caminho_Arquivo' => $relativo,
            'T323_Tamanho_Arquivo' => (string) filesize($destino),
            'T323_C007_Id' => (string) $contexto->usuario,
        );
        $banco = $contexto->banco;
        if ($banco === null || !$banco->iniciar()) {
            @unlink($destino);
            return array('ok' => false, 'geral' => self::REGISTRO);
        }
        $id = self::inserir($banco, 'T323', $campos);
        if ($id === false || !$banco->confirmar()) {
            $banco->desfazer();
            @unlink($destino);
            return array('ok' => false, 'geral' => self::REGISTRO);
        }
        self::auditar($contexto, 'I', 'T323', $id, 'anexar carta ' . $nota);
        return array('ok' => true, 'chave' => $id);
    }

    /**
     * PDF devolve o arquivo; XML monta o PDF da carta (EST004.php:10629).
     *
     * @return array{ok: bool, geral?: string, arquivo?: array{nome: string, tipo: string, conteudo: string}}
     */
    public static function abrir(Contexto $contexto, string $nota, string $id): array
    {
        $registro = self::carta($contexto, $nota, $id);
        if ($registro === null) {
            return array('ok' => false, 'geral' => self::NAO_LOCALIZADO);
        }
        $caminho = self::caminho($contexto, (string) $registro['T323_Caminho_Arquivo']);
        if ($caminho === null || !is_file($caminho)) {
            return array('ok' => false, 'geral' => 'Arquivo não localizado.');
        }
        if ((string) $registro['T323_Tipo_Arquivo'] === 'PDF') {
            $conteudo = file_get_contents($caminho);
            return $conteudo === false ? array('ok' => false, 'geral' => 'Arquivo não localizado.') : array('ok' => true, 'arquivo' => array(
                'nome' => (string) $registro['T323_Nome_Original'],
                'tipo' => 'application/pdf',
                'conteudo' => $conteudo,
            ));
        }
        $pdf = self::pdf($registro, $caminho);
        if (is_string($pdf)) {
            return array('ok' => false, 'geral' => $pdf);
        }
        return array('ok' => true, 'arquivo' => array('nome' => $pdf['nome'], 'tipo' => 'application/pdf', 'conteudo' => $pdf['conteudo']));
    }

    /** @return array{ok: bool, geral?: string} */
    public static function excluirCarta(Contexto $contexto, string $nota, string $id): array
    {
        $registro = self::carta($contexto, $nota, $id);
        if ($registro === null) {
            return array('ok' => false, 'geral' => self::NAO_LOCALIZADO);
        }
        $caminho = self::caminho($contexto, (string) $registro['T323_Caminho_Arquivo']);
        $banco = $contexto->banco;
        if ($banco === null || $banco->executar('DELETE FROM T323 WHERE T323_Id = ' . $id) === false) {
            return array('ok' => false, 'geral' => self::NAO_EXCLUIU);
        }
        self::auditar($contexto, 'D', 'T323', $id, 'excluir carta ' . $nota);
        if ($caminho !== null && is_file($caminho) && !@unlink($caminho)) {
            return array('ok' => false, 'geral' => self::ARQUIVO_FICOU);
        }
        return array('ok' => true);
    }

    /** @param array<string, string> $dados @return array{ok: bool, chave?: string, geral?: string} */
    public static function incluirObservacao(Contexto $contexto, string $nota, array $dados): array
    {
        if (!(new Regras())->pertence($contexto, $nota)) {
            return array('ok' => false, 'geral' => self::NOTA);
        }
        return self::gravarLinha($contexto, 'T297', array(
            'T297_T013_Id' => $nota,
            'T297_D188_Id' => (string) ($dados['observacao'] ?? ''),
            'T297_Descricao_Complementar_Observacao' => (string) ($dados['descricao'] ?? ''),
        ));
    }

    /** @return array{ok: bool, geral?: string} */
    public static function excluirObservacao(Contexto $contexto, string $nota, string $id): array
    {
        return self::excluirLinha($contexto, 'T297', 'T297_Id', 'T297_T013_Id', $nota, $id, 'fx_obs');
    }

    /** @param array<string, string> $dados @return array{ok: bool, chave?: string, geral?: string} */
    public static function incluirObrigacao(Contexto $contexto, string $nota, array $dados): array
    {
        if (!(new Regras())->pertence($contexto, $nota)) {
            return array('ok' => false, 'geral' => self::NOTA);
        }
        // form.php:1855: a observação e o item saem da própria nota. O item é opcional.
        $item = (string) ($dados['item'] ?? '');
        $daNota = Nota::linhas($contexto->banco, "SELECT 'fx_obr_nota' AS fx_origem, T297_Id FROM T297 WHERE T297_Id = ? AND T297_T013_Id = ?"
            . ' AND (? = 0 OR EXISTS (SELECT 1 FROM T014 WHERE T014_Id = ? AND T014_T013_Id = ?))',
            array((int) ($dados['observacao'] ?? 0), (int) $nota, (int) $item, (int) $item, (int) $nota));
        if ($daNota === array()) {
            return array('ok' => false, 'geral' => self::FORA_DA_NOTA);
        }
        return self::gravarLinha($contexto, 'T298', array(
            'T298_T297_Id' => (string) ($dados['observacao'] ?? ''),
            'T298_D189_Id' => (string) ($dados['ajuste'] ?? ''),
            'T298_T014_Id' => $item,
            'T298_Descricao_Complementar_Ajuste' => (string) ($dados['descricao'] ?? ''),
            'T298_Valor_Base_ICMS' => (string) ($dados['base'] ?? '0'),
            'T298_Aliquota_ICMS' => (string) ($dados['aliquota'] ?? '0'),
            'T298_Valor_ICMS' => (string) ($dados['icms'] ?? '0'),
            'T298_Outros_Valores' => (string) ($dados['outros'] ?? '0'),
        ));
    }

    /** @return array{ok: bool, geral?: string} */
    public static function excluirObrigacao(Contexto $contexto, string $nota, string $id): array
    {
        return self::excluirLinha($contexto, 'T298', 'T298_Id', 'T297_T013_Id', $nota, $id, 'fx_obr', 'INNER JOIN T297 ON T297_Id = T298_T297_Id');
    }

    /** @param array<string, string> $dados @return array{ok: bool, chave?: string, geral?: string} */
    public static function incluirCiap(Contexto $contexto, string $nota, array $dados): array
    {
        if (!(new Regras())->pertence($contexto, $nota) || $contexto->banco === null) {
            return array('ok' => false, 'geral' => self::NOTA);
        }
        // form.php:2011: só item de ativo (D001_Flag_Tipo_Item 08) da própria nota.
        $ativo = Nota::linhas($contexto->banco,
            "SELECT 'fx_ciap_ativo' AS fx_origem, T014_Id, D001_Codigo_Produto FROM T014"
            . ' LEFT JOIN D009 ON D009_Id = T014_D009_Id LEFT JOIN D049 ON D049_Id = D009_D049_Id'
            . ' LEFT JOIN D001 ON D001_Id = D049_D001_Id WHERE T014_Id = ? AND T014_T013_Id = ?'
            . " AND D001_Flag_Tipo_Item = '08'",
            array((int) ($dados['item'] ?? 0), (int) $nota)
        );
        if ($ativo === array()) {
            return array('ok' => false, 'geral' => self::SEM_ATIVO);
        }
        return self::gravarLinha($contexto, 'T316', array(
            'T316_T014_Id' => (string) $ativo[0]['T014_Id'],
            // form.php:2067: sem código de escrituração, vale o do produto.
            'T316_Codigo_Produto_CIAP' => trim((string) ($dados['codigo'] ?? '')) !== '' ? (string) $dados['codigo'] : (string) ($ativo[0]['D001_Codigo_Produto'] ?? ''),
            'T316_Descricao_Utilizacao_Bem' => (string) ($dados['descricao'] ?? ''),
            'T316_Data_Inicio_Apropriacao_Credito' => (string) ($dados['inicio'] ?? ''),
            'T316_Numero_Parcelas_Apropriacao' => (string) ($dados['parcelas'] ?? ''),
            'T316_Flag_Ativo_Baixado' => 'N',
        ));
    }

    /** @return array{ok: bool, geral?: string} */
    public static function excluirCiap(Contexto $contexto, string $nota, string $id): array
    {
        return self::excluirLinha($contexto, 'T316', 'T316_Id', 'T014_T013_Id', $nota, $id, 'fx_ciap', 'INNER JOIN T014 ON T014_Id = T316_T014_Id');
    }

    /** @return array{ok: bool, geral?: string} */
    public static function locacao(Contexto $contexto, string $nota): array
    {
        if (!(new Regras())->pertence($contexto, $nota) || $contexto->banco === null) {
            return array('ok' => false, 'geral' => self::NOTA);
        }
        $linhas = $contexto->banco->consultar(
            "SELECT 'fx_locacao' AS fx_origem, D004_Id, COUNT(DISTINCT T066_Id) AS variasLocacoes, D001_Codigo_Produto,"
            . ' T066_Id, T014_Id, D001_Id FROM T014 LEFT JOIN D009 ON T014_D009_Id = D009_Id'
            . ' LEFT JOIN D049 ON D009_D049_Id = D049_Id LEFT JOIN D001 ON D049_D001_Id = D001_Id'
            . ' LEFT JOIN T066 ON T066_D009_Id = D009_Id LEFT JOIN D004 ON D004_Id = T066_D004_Id'
            . ' WHERE T014_T013_Id = ' . $nota . ' AND D009_Id IS NOT NULL AND IFNULL(T014_T066_Id, 0) <= 0 GROUP BY T014_Id, D001_Id'
        );
        if (!is_array($linhas)) {
            return array('ok' => false, 'geral' => Nota::LEITURA);
        }
        if ($linhas === array()) {
            return array('ok' => false, 'geral' => self::LOCACAO_TODAS);
        }
        $erros = '';
        $vistos = array();
        $cont = 0;
        $banco = $contexto->banco;
        if (!$banco->iniciar()) {
            return array('ok' => false, 'geral' => Nota::FALHA);
        }
        foreach ($linhas as $item) {
            $erro = '';
            $varias = (int) ($item['variasLocacoes'] ?? 0);
            if ($varias > 1) {
                $erro = 'O Produto ' . $item['D001_Codigo_Produto'] . ' possui mais de uma locação, necessário selecionar manualmente.';
            } elseif (($item['T066_Id'] ?? null) === null || (string) $item['T066_Id'] === '') {
                $erro = 'O Produto ' . $item['D001_Codigo_Produto'] . ' não possui locação, necessário cadastrar locação.';
            } elseif ($varias === 1 && (int) $item['T066_Id'] > 0) {
                if ($banco->executar('UPDATE T014 SET T014_T066_Id = ' . (int) $item['T066_Id'] . ', T014_D004_Id = ' . (int) $item['D004_Id'] . ' WHERE T014_Id = ' . (int) $item['T014_Id']) === false) {
                    $banco->desfazer();
                    return array('ok' => false, 'geral' => 'Erro: Não foi possível preencher locações');
                }
                $cont++;
            }
            $produto = (string) ($item['D001_Id'] ?? '');
            if ($erro !== '' && !in_array($produto, $vistos, true)) {
                $erros .= $erro;
                $vistos[] = $produto;
            }
        }
        if (!$banco->confirmar()) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => Nota::FALHA);
        }
        if ($erros !== '') {
            return array('ok' => false, 'geral' => 'Locações preenchidas: ' . $cont . ' ' . $erros);
        }
        return array('ok' => true, 'geral' => self::LOCACAO_OK);
    }

    /** @return array{ok: bool, geral?: string} */
    public static function enviarWms(Contexto $contexto, string $nota): array
    {
        $payload = self::recebimento($contexto, $nota);
        if (is_string($payload)) {
            return array('ok' => false, 'geral' => $payload);
        }
        $erro = self::postar($payload);
        return $erro === '' ? array('ok' => true, 'geral' => self::WMS_OK) : array('ok' => false, 'geral' => $erro);
    }

    /** @return array{ok: bool, geral?: string} */
    public static function cancelarWms(Contexto $contexto, string $nota): array
    {
        if (!(new Regras())->pertence($contexto, $nota) || $contexto->banco === null || !ctype_digit($nota)) {
            return array('ok' => false, 'geral' => '[cancelarRecebimento] Nota não encontrada: ' . $nota);
        }
        $linhas = $contexto->banco->consultar(
            "SELECT 'fx_wms_nota' AS fx_origem, T013_Id AS erpId, T013_C004_Id AS empresa FROM T013 WHERE T013_Id = " . $nota
        );
        $notaLinha = is_array($linhas) ? ($linhas[0] ?? null) : null;
        if (!is_array($notaLinha)) {
            return array('ok' => false, 'geral' => '[cancelarRecebimento] Nota não encontrada: ' . $nota);
        }
        $erro = self::postar(array(
            'operacao' => 'UPDATE',
            'erpId' => (string) $notaLinha['erpId'],
            'empresa' => (string) $notaLinha['empresa'],
            'tipo' => 'C',
        ));
        return $erro === '' ? array('ok' => true, 'geral' => self::WMS_CANCELOU) : array('ok' => false, 'geral' => $erro);
    }

    /** @return array<string, mixed>|string */
    private static function recebimento(Contexto $contexto, string $nota): array|string
    {
        if (!(new Regras())->pertence($contexto, $nota) || $contexto->banco === null || !ctype_digit($nota)) {
            return self::WMS_NOTA . ': ' . $nota;
        }
        $linhas = $contexto->banco->consultar(
            "SELECT 'fx_wms_nota' AS fx_origem, T013_Id AS erpId, T013_Numero_Nota_Fiscal AS documento,"
            . ' T013_D024_Id AS erpIdPessoa, T013_C004_Id AS empresa FROM T013 WHERE T013_Id = ' . $nota
            . " AND (T013_Tipo = '1' OR T013_Tipo = '2')"
        );
        $cabecalho = is_array($linhas) ? ($linhas[0] ?? null) : null;
        if (!is_array($cabecalho)) {
            return self::WMS_NOTA . ': ' . $nota;
        }
        $itens = $contexto->banco->consultar(
            "SELECT 'fx_wms_itens' AS fx_origem, D001_Codigo_Produto AS codigoReduzido, T014_Quantidade AS quantidade,"
            . ' D001_Id AS erpId FROM T014 LEFT JOIN D009 ON D009_Id = T014_D009_Id'
            . ' LEFT JOIN D049 ON D049_Id = D009_D049_Id LEFT JOIN D001 ON D001_Id = D049_D001_Id'
            . ' WHERE T014_T013_Id = ' . $nota
        );
        $lista = array();
        foreach (is_array($itens) ? $itens : array() as $item) {
            $lista[] = array(
                'codigoReduzido' => (string) ($item['codigoReduzido'] ?? ''),
                'erpId' => (string) ($item['erpId'] ?? ''),
                'quantidade' => (string) ($item['quantidade'] ?? ''),
            );
        }
        // shortcut: integrarPessoa (integracaoWMS.php:272) é outra chamada HTTP; o recebimento leva o fornecedor.
        return array(
            'operacao' => 'INSERT',
            'erpId' => (string) $cabecalho['erpId'],
            'empresa' => (string) ($cabecalho['empresa'] !== '' ? $cabecalho['empresa'] : '1'),
            'documento' => (string) $cabecalho['documento'],
            'codFornecedor' => (string) $cabecalho['erpIdPessoa'],
            'tipo' => 'N',
            'itensRecebimento' => $lista,
        );
    }

    /** @param array<string, mixed> $payload */
    private static function postar(array $payload): string
    {
        $envio = self::$envio ?? static fn (array $pedido): string => 'WMS não configurado.';
        return $envio($payload);
    }

    /** @return array<string, mixed>|null */
    private static function carta(Contexto $contexto, string $nota, string $id): ?array
    {
        if ($contexto->banco === null || !ctype_digit($id) || !(new Regras())->pertence($contexto, $nota)) {
            return null;
        }
        $linhas = $contexto->banco->consultar(
            "SELECT 'fx_carta' AS fx_origem, T323_Id, T323_Tipo_Arquivo, T323_Nome_Original, T323_Caminho_Arquivo,"
            . ' T013_Numero_Nota_Fiscal, T013_Chave_Acesso_Nfe, D024_Nome_Empresa, D024_Cnpj'
            . ' FROM T323 INNER JOIN T013 ON T013_Id = T323_T013_Id LEFT JOIN D024 ON D024_Id = T013_D024_Id'
            . ' WHERE T323_Id = ' . $id . ' AND T323_T013_Id = ' . $nota
        );
        return is_array($linhas) && isset($linhas[0]) ? $linhas[0] : null;
    }

    private static function caminho(Contexto $contexto, string $relativo): ?string
    {
        $relativo = ltrim(str_replace('\\', '/', $relativo), '/');
        if (!str_starts_with($relativo, self::PREFIXO) || str_contains($relativo, '..') || $contexto->dados === '') {
            return null;
        }
        return rtrim($contexto->dados, "/\\") . '/' . $relativo;
    }

    /**
     * shortcut: o miolo visual do TCPDF (EST004.php:10672) não entra; o PDF leva os mesmos campos.
     *
     * @param array<string, mixed> $registro
     * @return array{nome: string, conteudo: string}|string
     */
    private static function pdf(array $registro, string $caminho): array|string
    {
        if ((string) ($registro['T323_Tipo_Arquivo'] ?? '') !== 'XML') {
            return self::XML_AUSENTE;
        }
        $xml = file_get_contents($caminho);
        if ($xml === false) {
            return self::XML_FORA;
        }
        $xml = (string) preg_replace('/\(null\);\s*$/', '', $xml);
        $antes = libxml_use_internal_errors(true);
        $dom = new \DOMDocument();
        $valido = $dom->loadXML($xml, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($antes);
        if (!$valido) {
            return self::XML_INVALIDO;
        }
        $texto = '';
        $chave = '';
        $protocolo = '';
        foreach (array('xCorrecao' => 'texto', 'chNFe' => 'chave', 'nProt' => 'protocolo') as $tag => $destino) {
            $no = $dom->getElementsByTagName($tag)->item(0);
            $valor = $no ? trim($no->nodeValue) : '';
            if ($destino === 'texto') {
                $texto = $valor;
            } elseif ($destino === 'chave') {
                $chave = $valor;
            } else {
                $protocolo = $valor;
            }
        }
        if ($texto === '') {
            return self::SEM_TEXTO;
        }
        if ($chave === '') {
            $chave = (string) ($registro['T013_Chave_Acesso_Nfe'] ?? '');
        }
        $linha = 'CCe NF ' . ($registro['T013_Numero_Nota_Fiscal'] ?? '') . ' ' . $chave . ' ' . $protocolo . ' ' . $texto;
        $linha = str_replace(array('\\', '(', ')'), array('\\\\', '\\(', '\\)'), $linha);
        $stream = "BT /F1 12 Tf 72 720 Td (" . $linha . ") Tj ET";
        $conteudo = "%PDF-1.1\n"
            . "1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj\n"
            . "2 0 obj << /Type /Pages /Kids [3 0 R] /Count 1 >> endobj\n"
            . "3 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >> endobj\n"
            . '4 0 obj << /Length ' . strlen($stream) . " >> stream\n" . $stream . "\nendstream endobj\n"
            . "5 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> endobj\n"
            . "trailer << /Size 6 /Root 1 0 R >>\n%%EOF";
        $nome = 'CCe_' . preg_replace('/[^0-9A-Za-z_-]/', '', $chave) . '.pdf';
        return array('nome' => $nome, 'conteudo' => $conteudo);
    }

    /** @param array<string, string> $campos @return array{ok: bool, chave?: string, geral?: string} */
    private static function gravarLinha(Contexto $contexto, string $tabela, array $campos): array
    {
        $banco = $contexto->banco;
        if ($banco === null || !$banco->iniciar()) {
            return array('ok' => false, 'geral' => Nota::FALHA);
        }
        $id = self::inserir($banco, $tabela, $campos);
        if ($id === false || !$banco->confirmar()) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => Nota::FALHA);
        }
        self::auditar($contexto, 'I', $tabela, $id, 'incluir ' . $tabela);
        return array('ok' => true, 'chave' => $id);
    }

    /** @return array{ok: bool, geral?: string} */
    private static function excluirLinha(Contexto $contexto, string $tabela, string $chave, string $notaColuna, string $nota, string $id, string $marca, string $juncao = ''): array
    {
        if ($contexto->banco === null || !ctype_digit($id) || !(new Regras())->pertence($contexto, $nota)) {
            return array('ok' => false, 'geral' => self::NOTA);
        }
        $linhas = $contexto->banco->consultar(
            "SELECT '" . $marca . "' AS fx_origem, " . $chave . ' FROM ' . $tabela . ' ' . $juncao
            . ' WHERE ' . $chave . ' = ' . $id . ' AND ' . $notaColuna . ' = ' . $nota
        );
        if (!is_array($linhas) || !isset($linhas[0])) {
            return array('ok' => false, 'geral' => self::NAO_LOCALIZADO);
        }
        if ($contexto->banco->executar('DELETE FROM ' . $tabela . ' WHERE ' . $chave . ' = ' . $id) === false) {
            return array('ok' => false, 'geral' => self::NAO_EXCLUIU);
        }
        self::auditar($contexto, 'D', $tabela, $id, 'excluir ' . $tabela);
        return array('ok' => true);
    }

    /** @param array<string, string> $campos */
    private static function inserir(Conexao $banco, string $tabela, array $campos): string|false
    {
        $colunas = array();
        $valores = array();
        foreach ($campos as $coluna => $valor) {
            $colunas[] = $coluna;
            $valores[] = Literal::texto($valor);
        }
        $id = $banco->executar('INSERT INTO ' . $tabela . ' (' . implode(', ', $colunas) . ') VALUES (' . implode(', ', $valores) . ')');
        return $id === false ? false : (string) $id;
    }

    private static function auditar(Contexto $contexto, string $acao, string $tabela, string $id, string $query): void
    {
        $registro = Auditoria::sql($acao, $tabela, $id, array(), $query, $contexto->usuario, $contexto->ip);
        if ($registro !== '' && $contexto->banco !== null) {
            $contexto->banco->executar($registro);
        }
    }
}
