<?php

namespace Fx\Dominio\Fiscal\Nfe;

use Fx\Framework\Banco\Conexao;
use NFePHP\NFe\Complements;

/**
 * Transmite uma NF-e e grava o retorno: monta (XmlDaNota), assina e valida, manda o lote síncrono,
 * consulta o recibo quando a UF responde assíncrono e, autorizada, guarda o XML com o protocolo
 * (nfeProc) em T007_Arquivo_XML e na pasta da empresa. Substitui as etapas 1 a 3 do
 * scripts/queueNF do legado (etapa1-gerarXml, etapa2-assinarXml, etapa3-enviarXml-sincrona).
 *
 * O andamento fica em T007_TX_Resposta_Codigo com os códigos do legado (scripts/queueNF/codigos.php),
 * que a aba Notas da Expedição já lê: 1 gerando, 3 transmitindo, 6 aguardando retorno, 9 autorizada,
 * 109 erro no XML, 107/121 certificado, 119 já autorizada, 202 recusa da Sefaz (cStat no Extra).
 */
final class Autorizacao
{
    public const AUTORIZADA = 9;
    /** Autorizada (100, 150) e denegada (110, 301, 302, 303): os que levam protocolo. */
    private const COM_PROTOCOLO = array('100', '150', '110', '301', '302', '303');
    private const DENEGADA = array('110', '301', '302', '303');
    private const DUPLICIDADE = array('204', '539');
    public const SEM_CERTIFICADO = 'Certificado digital não encontrado. Envie o .pfx no cadastro de Empresas.';

    /**
     * O que a porta da Sefaz recebe, da linha da T007 com a C004 (C004_Certificado_Digital,
     * C004_Senha_Certificados, C004_Nome_Empresa, C004_Cnpj, C004_Flag_Tipo_Preenchimento_Reforma_Tributaria,
     * T007_Empresa_Usuaria_Uf, T007_Ambiente_NFe e, na transmissão, ReferenciaPorItem). Null sem certificado.
     */
    public static function empresa(array $n): ?array
    {
        $pfx = base64_decode((string) $n['C004_Certificado_Digital'], true);
        if ($pfx === false || $pfx === '') {
            return null;
        }
        return array(
            'pfx' => $pfx, 'senha' => (string) $n['C004_Senha_Certificados'], 'razao' => (string) $n['C004_Nome_Empresa'],
            'uf' => (string) $n['T007_Empresa_Usuaria_Uf'], 'cnpj' => (string) $n['C004_Cnpj'],
            'ambiente' => (int) $n['T007_Ambiente_NFe'],
            // A referência por item da devolução só existe no esquema novo (XmlDaNota::montar).
            'reforma' => (string) $n['C004_Flag_Tipo_Preenchimento_Reforma_Tributaria'] === '1' || (int) ($n['ReferenciaPorItem'] ?? 0) === 1,
        );
    }

    /**
     * As recusas que não dizem que a nota ficou de fora: já existe lá (204, 539, 635), denegada (205, 301 a 303),
     * inutilizada (206), cancelada (218) e serviço que não chegou a olhá-la (656, 999, e tudo abaixo de 201).
     */
    private const SEM_CERTEZA = array(204, 205, 206, 218, 301, 302, 303, 539, 635, 656, 999);

    /**
     * @param \Closure(array): PortaDaSefaz $porta recebe a empresa (pfx, senha, uf...) e devolve a porta
     * @param string $pasta a pasta nfe da empresa (dados_usuarios/{base}/nfe); vazia = só no banco
     * @return array{ok: bool, codigo: int, mensagem: string}
     */
    public static function transmitir(Conexao $banco, string $nota, \Closure $porta, string $pasta, array $responsavel, int $esperaRecibo = 3): array
    {
        $linhas = $banco->consultar(
            'SELECT T007_Id, T007_Numero_Nota_Fiscal, T007_Serie, T007_Flag_ACP, T007_Flag_Cancelada, T007_Flag_Travar_Nota, T007_Numero_Protocolo_Nfe,'
            . ' T007_Chave_Acesso_Nfe, T007_Numero_Recibo_Nfe, T007_TX_Resposta_Extra, T007_Ambiente_NFe, C004_Id, C004_Nome_Empresa, C004_Cnpj, C004_Certificado_Digital,'
            . ' C004_Senha_Certificados, C004_Flag_Tipo_Preenchimento_Reforma_Tributaria, T007_Empresa_Usuaria_Uf,'
            . " EXISTS (SELECT 1 FROM T008 JOIN T008A ON T008A_T008_Id = T008_Id WHERE T008_T007_Id = T007_Id AND T008A_Chave_Acesso_DFe_Referenciado REGEXP '[0-9]') AS ReferenciaPorItem"
            . ' FROM T007 LEFT JOIN C004 ON C004_Id = T007_C004_Id WHERE T007_Id = ?',
            array($nota)
        );
        if ($linhas === false || !isset($linhas[0])) {
            return self::fim(false, 100, $linhas === false ? 'Não foi possível ler a nota.' : 'Nota fiscal não encontrada.');
        }
        $n = $linhas[0];
        if (trim((string) $n['T007_Numero_Protocolo_Nfe']) !== '') {
            return self::fim(false, 119, 'A nota já está autorizada.');
        }
        if ((string) $n['T007_Flag_Cancelada'] === 'S') {
            return self::fim(false, 106, 'A nota está cancelada e não pode ser transmitida.');
        }
        // Aberta depois de entrar na fila (Habilitar edição): o que está na nota ainda não é o que vai à Sefaz.
        if ((string) ($n['T007_Flag_Travar_Nota'] ?? '') === 'N') {
            return self::gravar($banco, $nota, 109, 'A nota está aberta para edição. Finalize antes de transmitir.');
        }
        // A chave rejeitada não existe na Sefaz. Sai antes de tudo: se este envio nem partir, ela não prende a nota.
        if (self::rejeitada($n)) {
            if ($banco->executar("UPDATE T007 SET T007_Chave_Acesso_Nfe = '', T007_Numero_Recibo_Nfe = '', T007_TX_Resposta_Extra = '' WHERE T007_Id = ?", array($nota)) === false) {
                return self::fim(false, 110, 'Não foi possível gravar a chave de acesso.');
            }
            $n['T007_Chave_Acesso_Nfe'] = $n['T007_Numero_Recibo_Nfe'] = '';
        }
        $empresa = self::empresa($n);
        if ($empresa === null) {
            return self::gravar($banco, $nota, 121, self::SEM_CERTIFICADO);
        }
        try {
            $sefaz = $porta($empresa);
        } catch (\Throwable $e) {
            return self::gravar($banco, $nota, 107, 'Certificado digital inválido ou senha errada: ' . $e->getMessage());
        }

        // Já foi e ficou sem resposta: o recibo ou a chave dizem o que aconteceu antes de mandar de novo.
        $chave = trim((string) $n['T007_Chave_Acesso_Nfe']);
        $assinado = self::lerAssinado($banco, $nota, $pasta, $chave);
        if ($chave !== '' && $assinado !== null) {
            $recibo = trim((string) $n['T007_Numero_Recibo_Nfe']);
            $consulta = self::perguntar(static fn (): string => $recibo !== '' ? $sefaz->consultarRecibo($recibo) : $sefaz->consultarChave($chave));
            if (is_string($consulta) && self::temProtocolo($consulta)) {
                return self::concluir($banco, $nota, $pasta, $chave, $assinado, $consulta);
            }
        }

        self::andamento($banco, $nota, 1);
        $xml = XmlDaNota::montar($banco, $nota, $responsavel);
        if (is_string($xml)) {
            return self::gravar($banco, $nota, 109, $xml);
        }
        try {
            $assinado = $sefaz->assinar($xml['xml']);
        } catch (\Throwable $e) {
            return self::gravar($banco, $nota, 109, 'XML fora do esquema da Sefaz: ' . $e->getMessage());
        }
        $chave = $xml['chave'];
        if ($banco->executar("UPDATE T007 SET T007_Chave_Acesso_Nfe = ?, T007_Numero_Recibo_Nfe = '', T007_Arquivo_XML_Temp = ? WHERE T007_Id = ?",
            array($chave, self::cabe($assinado), $nota)) === false) {
            return self::fim(false, 110, 'Não foi possível gravar a chave de acesso.');
        }
        self::guardar($pasta, 'assinado/NFe' . $chave . '.xml', $assinado);

        self::andamento($banco, $nota, 3);
        $resposta = self::perguntar(static fn (): string => $sefaz->enviar($assinado, substr(str_pad($nota, 15, '0', STR_PAD_LEFT), -15)));
        if (!is_string($resposta)) {
            return self::gravar($banco, $nota, 202, 'Sem resposta da Sefaz: ' . $resposta['erro'] . ' Use Transmitir para tentar de novo.');
        }
        $ret = self::ler($resposta);
        if ($ret['cStat'] === '103') {
            // Lote recebido, sem protocolo ainda (UF assíncrona): consulta o recibo.
            $banco->executar('UPDATE T007 SET T007_Numero_Recibo_Nfe = ? WHERE T007_Id = ?', array($ret['nRec'], $nota));
            self::andamento($banco, $nota, 6);
            for ($tentativa = 0; $tentativa < 5; $tentativa++) {
                if ($esperaRecibo > 0) {
                    sleep($esperaRecibo);
                }
                $consulta = self::perguntar(static fn (): string => $sefaz->consultarRecibo($ret['nRec']));
                if (is_string($consulta) && self::ler($consulta)['cStat'] !== '105') {
                    $resposta = $consulta;
                    break;
                }
            }
        }
        if (self::temProtocolo($resposta)) {
            return self::concluir($banco, $nota, $pasta, $chave, $assinado, $resposta);
        }
        $ret = self::ler($resposta);
        if (in_array($ret['cStat'], self::DUPLICIDADE, true)) {
            $consulta = self::perguntar(static fn (): string => $sefaz->consultarChave($chave));
            if (is_string($consulta) && self::temProtocolo($consulta)) {
                return self::concluir($banco, $nota, $pasta, $chave, $assinado, $consulta);
            }
        }
        if ($ret['cStat'] === '103' || $ret['cStat'] === '105') {
            return self::gravar($banco, $nota, 6, 'A Sefaz recebeu e ainda está processando. Use Transmitir em instantes para buscar o retorno.');
        }
        return self::gravar($banco, $nota, 202, $ret['xMotivo'], $ret['cStat']);
    }

    /** A Sefaz olhou o último envio e recusou: a chave gravada não existe lá. O Extra é o cStat desse envio. */
    public static function rejeitada(array $n): bool
    {
        $retorno = (int) ($n['T007_TX_Resposta_Extra'] ?? 0);
        return $retorno >= 201 && !in_array($retorno, self::SEM_CERTEZA, true);
    }

    /** Põe o protocolo na nota, grava o nfeProc e o estado final. */
    private static function concluir(Conexao $banco, string $nota, string $pasta, string $chave, string $assinado, string $resposta): array
    {
        $prot = self::ler($resposta, true);
        try {
            $proc = Complements::toAuthorize($assinado, $resposta);
        } catch (\Throwable $e) {
            return self::gravar($banco, $nota, 116, 'A Sefaz respondeu, mas o protocolo não confere com a nota: ' . $e->getMessage());
        }
        if (in_array($prot['cStat'], self::DENEGADA, true)) {
            // Denegada: o número foi usado e a nota não vale. O cancelamento dos efeitos fica com quem decide.
            $banco->executar("UPDATE T007 SET T007_Flag_Denegado = 'S', T007_Arquivo_XML = ? WHERE T007_Id = ?", array(self::cabe($proc), $nota));
            self::guardar($pasta, 'denegado/NFe' . $chave . '-procNFe.xml', $proc);
            return self::gravar($banco, $nota, 202, $prot['xMotivo'], $prot['cStat']);
        }
        $quando = str_replace('T', ' ', substr($prot['dhRecbto'], 0, 19));
        if ($banco->executar(
            "UPDATE T007 SET T007_Numero_Protocolo_Nfe = ?, T007_Data_Hora_Protocolo_Nfe = ?, T007_Arquivo_XML = ?, T007_TX_Resposta_Codigo = 9,"
            . " T007_TX_Resposta_Extra = '', T007_TX_Retorno_Sefaz = ?, T007_TX_Flag_Erro = '0' WHERE T007_Id = ?",
            array($prot['nProt'], $quando, self::cabe($proc), $prot['cStat'] . ' - ' . $prot['xMotivo'], $nota)
        ) === false) {
            return self::fim(false, 115, 'A NF-e foi autorizada (protocolo ' . $prot['nProt'] . '), mas não foi possível gravar o retorno na nota.');
        }
        self::guardar($pasta, 'autorizado/NFe' . $chave . '-procNFe.xml', $proc);
        return self::fim(true, self::AUTORIZADA, 'NF-e autorizada, protocolo ' . $prot['nProt'] . '.');
    }

    /** @return array{cStat: string, xMotivo: string, nRec: string, nProt: string, dhRecbto: string} do protNFe quando $protocolo */
    private static function ler(string $xml, bool $protocolo = false): array
    {
        $dom = new \DOMDocument();
        $dom->loadXML($xml);
        $raiz = $protocolo ? ($dom->getElementsByTagName('infProt')->item(0) ?? $dom) : $dom;
        $valor = static function (string $tag) use ($raiz): string {
            $no = $raiz->getElementsByTagName($tag)->item(0);
            return $no === null ? '' : trim((string) $no->nodeValue);
        };
        return array('cStat' => $valor('cStat'), 'xMotivo' => $valor('xMotivo'), 'nRec' => $valor('nRec'), 'nProt' => $valor('nProt'),
            'dhRecbto' => $valor('dhRecbto'));
    }

    private static function temProtocolo(string $xml): bool
    {
        return in_array(self::ler($xml, true)['cStat'], self::COM_PROTOCOLO, true) && str_contains($xml, 'protNFe');
    }

    /** @return string|array{erro: string} */
    private static function perguntar(\Closure $pergunta): string|array
    {
        try {
            return $pergunta();
        } catch (\Throwable $e) {
            return array('erro' => $e->getMessage());
        }
    }

    private static function lerAssinado(Conexao $banco, string $nota, string $pasta, string $chave): ?string
    {
        if ($chave === '') {
            return null;
        }
        $linhas = $banco->consultar('SELECT T007_Arquivo_XML_Temp FROM T007 WHERE T007_Id = ?', array($nota));
        $xml = is_array($linhas) ? trim((string) ($linhas[0]['T007_Arquivo_XML_Temp'] ?? '')) : '';
        if ($xml === '' && $pasta !== '' && is_file($pasta . '/xml/assinado/NFe' . $chave . '.xml')) {
            $xml = (string) file_get_contents($pasta . '/xml/assinado/NFe' . $chave . '.xml');
        }
        return str_contains($xml, '<Signature') ? $xml : null;
    }

    /** A coluna é TEXT (64 KB): nota grande fica só no arquivo. */
    private static function cabe(string $xml): string
    {
        return strlen($xml) <= 65535 ? $xml : '';
    }

    private static function guardar(string $pasta, string $arquivo, string $xml): void
    {
        if ($pasta === '') {
            return;
        }
        $caminho = rtrim($pasta, '/') . '/xml/' . $arquivo;
        if (!is_dir(dirname($caminho))) {
            @mkdir(dirname($caminho), 0775, true);
        }
        @file_put_contents($caminho, $xml);
    }

    private static function andamento(Conexao $banco, string $nota, int $codigo): void
    {
        $banco->executar('UPDATE T007 SET T007_TX_Resposta_Codigo = ?, T007_TX_Timestamp_Envio_Sefaz = NOW() WHERE T007_Id = ?', array((string) $codigo, $nota));
    }

    private static function gravar(Conexao $banco, string $nota, int $codigo, string $mensagem, string $extra = ''): array
    {
        $banco->executar(
            "UPDATE T007 SET T007_TX_Resposta_Codigo = ?, T007_TX_Resposta_Extra = ?, T007_TX_Retorno_Sefaz = ?, T007_TX_Mensagem = ?,"
            . " T007_TX_Flag_Erro = IF(? >= 100, '1', T007_TX_Flag_Erro) WHERE T007_Id = ?",
            array((string) $codigo, $extra, mb_substr($mensagem, 0, 250), mb_substr($mensagem, 0, 250), (string) $codigo, $nota)
        );
        return self::fim(false, $codigo, $extra !== '' ? $extra . ' - ' . $mensagem : $mensagem);
    }

    private static function fim(bool $ok, int $codigo, string $mensagem): array
    {
        return array('ok' => $ok, 'codigo' => $codigo, 'mensagem' => $mensagem);
    }
}
