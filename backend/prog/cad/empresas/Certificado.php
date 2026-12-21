<?php

namespace Fx\Prog\Cad\Empresas;

use Fx\Framework\Banco\Conexao;
use Fx\Framework\Contexto;

/**
 * O certificado digital A1 da empresa, como o cad031 recebe (prog/cad/cad031/form.php:453-490 e
 * 657-690): o .pfx só entra se a senha o abre; fica em base64 na C004_Certificado_Digital, com a
 * senha, e em dados_usuarios/{base}/nfe/cert/ como {id}.pfx, {id}_key.pem, {id}.pem e
 * {id}_cert.pem, que o Hardness ainda lê. A NF-e do framework lê a C004 (Fiscal\Nfe\Autorizacao).
 *
 * Os arquivos entram com nome temporário e só tomam o lugar dos antigos depois do UPDATE, para o
 * disco e a C004 não ficarem com certificados diferentes; as chaves ficam 0600.
 *
 * Baixar devolve o .pfx guardado pela entrega de uso único da tela; o legado o servia por URL fixa
 * da pasta de dados (form.php:424).
 */
final class Certificado
{
    public const ENVIAR = 'certificado';
    public const BAIXAR = 'baixarCertificado';
    public const FORMATO = 'O arquivo deve ser no formato PFX.';
    public const SENHA_INVALIDA = 'Senha do certificado é inválida!';
    public const NAO_GRAVOU = 'O certificado não foi gravado. Tente de novo.';
    public const SEM_CERTIFICADO = 'Esta empresa não tem certificado guardado.';
    public const NAO_ACHADA = 'Empresa não encontrada.';
    public const TAMANHO_MAXIMO = 1024 * 1024;

    public static function comandos(int $permissao): array
    {
        return array(
            array('nome' => self::ENVIAR, 'rotulo' => 'Enviar certificado', 'permissao' => $permissao,
                'descricao' => 'Troca o certificado digital A1 (.pfx) da empresa. A senha tem de abrir o arquivo.',
                'campos' => array(
                    array('id' => 'certificado', 'rotulo' => 'Certificado (.pfx)', 'tipo' => 'arquivo', 'extensoes' => array('pfx'), 'obrigatorio' => true),
                    array('id' => 'senha', 'rotulo' => 'Senha do certificado', 'tipo' => 'texto', 'segredo' => true, 'obrigatorio' => true),
                )),
            array('nome' => self::BAIXAR, 'rotulo' => 'Baixar certificado', 'permissao' => $permissao, 'arquivo' => true),
        );
    }

    /** @param array<string, mixed> $dados o envio, com o arquivo {nome, origem} que a rota conferiu */
    public static function receber(Contexto $contexto, Conexao $banco, string $id, array $dados): array
    {
        if (!self::existe($banco, $id)) {
            return array('ok' => false, 'geral' => self::NAO_ACHADA);
        }
        $arquivo = is_array($dados['certificado'] ?? null) ? $dados['certificado'] : array();
        $origem = (string) ($arquivo['origem'] ?? '');
        // A extensão a rota já conferiu (Json::conferirArquivos); aqui o tamanho e o conteúdo.
        $pfx = is_file($origem) && (int) filesize($origem) <= self::TAMANHO_MAXIMO ? file_get_contents($origem) : false;
        if (!is_string($pfx) || $pfx === '') {
            return array('ok' => false, 'erros' => array('certificado' => self::FORMATO));
        }
        $senha = (string) ($dados['senha'] ?? '');
        $partes = array();
        if (!@openssl_pkcs12_read($pfx, $partes, $senha) || empty($partes['pkey'])) {
            return array('ok' => false, 'erros' => array('senha' => self::SENHA_INVALIDA));
        }
        $pasta = rtrim($contexto->dados, "/\\") . '/nfe/cert';
        if ($contexto->dados === '' || !(is_dir($pasta) || mkdir($pasta, 0770, true))) {
            return array('ok' => false, 'geral' => self::NAO_GRAVOU);
        }
        // nome => [conteúdo, permissão]
        $arquivos = array(
            "{$id}.pfx" => array($pfx, 0600),
            "{$id}_key.pem" => array((string) $partes['pkey'], 0600),
            "{$id}.pem" => array((string) $partes['pkey'], 0600),
            "{$id}_cert.pem" => array((string) $partes['cert'], 0640),
        );
        $temporarios = array();
        foreach ($arquivos as $nome => [$conteudo, $modo]) {
            $temporario = $pasta . '/' . $nome . '.' . bin2hex(random_bytes(4)) . '.tmp';
            $temporarios[$nome] = $temporario;
            if (file_put_contents($temporario, $conteudo) === false || !chmod($temporario, $modo)) {
                self::apagar($temporarios);
                return array('ok' => false, 'geral' => self::NAO_GRAVOU);
            }
        }
        $gravou = $banco->executar(
            'UPDATE C004 SET C004_Certificado_Digital = ?, C004_Senha_Certificados = ?, C004_Localizacao_Certificados = ? WHERE C004_Id = ?',
            array(base64_encode($pfx), $senha, str_replace('\\', '/', (string) realpath($pasta)) . '/', $id)
        );
        if ($gravou === false) {
            self::apagar($temporarios);
            return array('ok' => false, 'geral' => self::NAO_GRAVOU);
        }
        foreach ($temporarios as $nome => $temporario) {
            rename($temporario, $pasta . '/' . $nome);
        }
        return array('ok' => true, 'chave' => $id);
    }

    private static function existe(Conexao $banco, string $id): bool
    {
        $linhas = $banco->consultar('SELECT C004_Id AS id FROM C004 WHERE C004_Id = ?', array($id));
        return is_array($linhas) && $linhas !== array();
    }

    /** @param array<string, string> $temporarios */
    private static function apagar(array $temporarios): void
    {
        foreach ($temporarios as $temporario) {
            if (is_file($temporario)) {
                unlink($temporario);
            }
        }
    }

    public static function baixar(Conexao $banco, string $id): array
    {
        $linhas = $banco->consultar('SELECT C004_Certificado_Digital AS pfx FROM C004 WHERE C004_Id = ?', array($id));
        $pfx = is_array($linhas) && isset($linhas[0]['pfx']) ? base64_decode((string) $linhas[0]['pfx'], true) : false;
        if ($pfx === false || $pfx === '') {
            return array('ok' => false, 'geral' => self::SEM_CERTIFICADO);
        }
        return array('ok' => true, 'chave' => $id, 'arquivo' => array('nome' => "{$id}.pfx", 'tipo' => 'application/x-pkcs12', 'conteudo' => $pfx));
    }
}
