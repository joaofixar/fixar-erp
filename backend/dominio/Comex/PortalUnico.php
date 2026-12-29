<?php

namespace Fx\Dominio\Comex;

use Closure;
use DomainException;
use Fx\Framework\Contexto;
use NFePHP\Common\Certificate;
use NFePHP\Common\Exception\CertificateException;

/**
 * As consultas da DUIMP e do catálogo de produtos no Portal Único do Siscomex (webservices/duimp/apiDuimp.php). Só
 * consulta: registrar a DUIMP fica fora do sistema.
 *
 * O acesso é a chave da C031 (Opções > Comex > Duimp), como no Hardness, e a conexão apresenta o certificado A1 da
 * empresa (C004), que lá não ia. O teste troca o pedido HTTP pelo $transporte.
 */
final class PortalUnico
{
    public const SEM_ACESSO = 'Falta configurar o acesso à DUIMP (perfil, Client ID e Client Secret do ambiente) em Configurações > Opções > Comex > Duimp.';
    public const SEM_CERTIFICADO = 'A empresa não tem certificado digital guardado. Envie o certificado A1 na ficha da empresa.';
    public const CERTIFICADO_NAO_ABRE = 'O certificado digital da empresa não abre com a senha guardada. Envie-o de novo na ficha da empresa.';
    public const CERTIFICADO_VENCIDO = 'O certificado digital da empresa venceu. Envie o novo na ficha da empresa.';

    private const HOSTS = array('PRODUCAO' => 'https://portalunico.siscomex.gov.br', 'HOMOLOGACAO' => 'https://val.portalunico.siscomex.gov.br');
    /** Segundos que o token guardado vale (apiDuimp.php:6). Dentro da consulta, quem decide é a recusa do portal. */
    private const TOKEN = 50;

    private string $token = '';
    private string $csrf = '';

    /**
     * @param array{ambiente: string, perfil: string, id: string, segredo: string} $acesso
     * @param array{certificado: string, chave: string} $pem
     * @param Closure(string, string, list<string>, array{certificado: string, chave: string}): array{status: int, cabecalhos: array<string, string>, corpo: string} $transporte status 0 = sem resposta, com o motivo no corpo
     */
    private function __construct(private readonly array $acesso, private readonly array $pem, private readonly string $arquivo, private readonly Closure $transporte)
    {
        $guardado = is_file($arquivo) ? json_decode((string) file_get_contents($arquivo), true) : null;
        if (is_array($guardado) && ($guardado['acesso'] ?? '') === $this->marca() && time() - (int) ($guardado['em'] ?? 0) < self::TOKEN) {
            $this->token = (string) ($guardado['token'] ?? '');
            $this->csrf = (string) ($guardado['csrf'] ?? '');
        }
    }

    public static function ambiente(Contexto $contexto): string
    {
        return strtoupper(trim($contexto->configuracao('duimpAmbiente'))) === 'PRODUCAO' ? 'PRODUCAO' : 'HOMOLOGACAO';
    }

    public static function configurado(Contexto $contexto): bool
    {
        return !in_array('', self::acesso($contexto), true);
    }

    /** @param string $pasta onde o token fica entre um pedido e outro */
    public static function abrir(Contexto $contexto, string $pasta, ?Closure $transporte = null): self
    {
        if (!self::configurado($contexto)) {
            throw new DomainException(self::SEM_ACESSO);
        }
        $linhas = $contexto->banco?->consultar("SELECT 'fx_di_duimp_certificado' AS fx_origem, C004_Certificado_Digital, C004_Senha_Certificados FROM C004 WHERE C004_Id = ?", array($contexto->empresa));
        $pfx = is_array($linhas) ? base64_decode((string) ($linhas[0]['C004_Certificado_Digital'] ?? ''), true) : '';
        if ($pfx === false || $pfx === '') {
            throw new DomainException(self::SEM_CERTIFICADO);
        }
        try {
            $certificado = Certificate::readPfx($pfx, (string) $linhas[0]['C004_Senha_Certificados']);
        } catch (CertificateException) {
            throw new DomainException(self::CERTIFICADO_NAO_ABRE);
        }
        if ($certificado->isExpired()) {
            throw new DomainException(self::CERTIFICADO_VENCIDO);
        }
        $pem = array('certificado' => $certificado->publicKey . $certificado->chainKeys, 'chave' => (string) $certificado->privateKey);
        return new self(self::acesso($contexto), $pem, $pasta . '/token-' . $contexto->empresa . '.json', $transporte ?? self::curl(...));
    }

    public function versoes(string $duimp): array
    {
        return $this->consultar('duimp-api', '/ext/duimp/' . rawurlencode($duimp) . '/versoes');
    }

    public function duimp(string $duimp, int $versao): array
    {
        return $this->consultar('duimp-api', '/ext/duimp/' . rawurlencode($duimp) . '/' . $versao);
    }

    public function itens(string $duimp, int $versao): array
    {
        return $this->consultar('duimp-api', '/ext/duimp/' . rawurlencode($duimp) . '/' . $versao . '/itens');
    }

    public function item(string $duimp, int $versao, int $item): array
    {
        return $this->consultar('duimp-api', '/ext/duimp/' . rawurlencode($duimp) . '/' . $versao . '/itens/' . $item);
    }

    /** Vazio quando o catálogo não tem o produto. */
    public function produto(string $responsavel, string $codigo, string $versao): array
    {
        return $this->consultar('catp', '/ext/produto?' . http_build_query(array('cpfCnpjRaiz' => $responsavel, 'codigo' => $codigo, 'versao' => $versao)), false);
    }

    /** Grava só para o dono e troca de uma vez: a consulta interrompida não deixa arquivo pela metade. */
    public static function guardar(string $arquivo, array $dados): bool
    {
        $pasta = dirname($arquivo);
        if (!is_dir($pasta) && !@mkdir($pasta, 0770, true) && !is_dir($pasta)) {
            return false;
        }
        $temporario = tempnam($pasta, 'fx');
        if ($temporario !== false && file_put_contents($temporario, json_encode($dados, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE)) !== false && rename($temporario, $arquivo)) {
            return true;
        }
        if ($temporario !== false) {
            @unlink($temporario);
        }
        return false;
    }

    private function consultar(string $servico, string $caminho, bool $exige = true): array
    {
        $entrou = $this->token === '' || $this->csrf === '';
        if ($entrou) {
            $this->autenticar();
        }
        $resposta = $this->pedir('GET', $servico, $caminho);
        if (!$entrou && self::semAcesso($resposta)) {
            $this->autenticar();
            $resposta = $this->pedir('GET', $servico, $caminho);
        }
        $dados = json_decode($resposta['corpo'], true);
        if ($resposta['status'] < 200 || $resposta['status'] > 299) {
            throw new DomainException($this->motivo($resposta));
        }
        if ($exige && (!is_array($dados) || $dados === array())) {
            throw new DomainException('O Portal Único respondeu sem os dados.');
        }
        return is_array($dados) ? $dados : array();
    }

    private function autenticar(): void
    {
        $this->token = $this->csrf = '';
        $resposta = $this->pedir('POST', 'portal', '/autenticar/chave-acesso');
        if ($resposta['status'] < 200 || $resposta['status'] > 299) {
            throw new DomainException($this->motivo($resposta));
        }
        if ($this->token === '' || $this->csrf === '') {
            throw new DomainException('O Portal Único não devolveu o token de acesso.');
        }
    }

    private function pedir(string $metodo, string $servico, string $caminho): array
    {
        $cabecalhos = array('Accept: application/json', 'Role-Type: ' . $this->acesso['perfil'], 'Client-Id: ' . $this->acesso['id'], 'Client-Secret: ' . $this->acesso['segredo']);
        if ($this->token !== '') {
            array_push($cabecalhos, 'Authorization: ' . $this->token, 'X-CSRF-Token: ' . $this->csrf);
        }
        $resposta = ($this->transporte)($metodo, self::HOSTS[$this->acesso['ambiente']] . '/' . $servico . '/api' . $caminho, $cabecalhos, $this->pem);
        // O portal renova os dois a cada resposta.
        $this->token = ($resposta['cabecalhos']['set-token'] ?? '') ?: $this->token;
        $this->csrf = ($resposta['cabecalhos']['x-csrf-token'] ?? '') ?: $this->csrf;
        if ($this->token !== '' && $this->csrf !== '') {
            self::guardar($this->arquivo, array('acesso' => $this->marca(), 'token' => $this->token, 'csrf' => $this->csrf, 'em' => time()));
        }
        return $resposta;
    }

    /** O token venceu ou foi recusado (deveRenovarToken, apiDuimp.php:348-370). */
    private static function semAcesso(array $resposta): bool
    {
        return in_array($resposta['status'], array(401, 403), true)
            || ($resposta['status'] === 422 && preg_match('/token|autentica|csrf|opera.*autorizad/is', $resposta['corpo']) === 1);
    }

    /** O motivo do portal, sem o que é segredo: ele pode devolver o que recebeu. */
    private function motivo(array $resposta): string
    {
        if ($resposta['status'] === 0) {
            $texto = 'O Portal Único não respondeu: ' . $resposta['corpo'];
        } else {
            $dados = json_decode($resposta['corpo'], true);
            $campos = is_array($dados) ? array_filter(array_intersect_key($dados, array_flip(array('message', 'mensagem', 'detail', 'error', 'descricao'))), 'is_string') : array();
            $texto = 'O Portal Único respondeu HTTP ' . $resposta['status'] . '. ' . (reset($campos) ?: '');
        }
        $segredos = array_filter(array($this->acesso['id'], $this->acesso['segredo'], $this->token, $this->csrf));
        return mb_substr(trim(str_replace($segredos, '***', $texto)), 0, 400);
    }

    /** O acesso de que o token veio: trocar a chave ou o ambiente não aproveita o antigo. */
    private function marca(): string
    {
        return hash('sha256', implode('|', $this->acesso));
    }

    /** @return array{ambiente: string, perfil: string, id: string, segredo: string} */
    private static function acesso(Contexto $contexto): array
    {
        $ambiente = self::ambiente($contexto);
        $sufixo = $ambiente === 'PRODUCAO' ? 'Producao' : 'Homologacao';
        return array('ambiente' => $ambiente) + array_map(static fn (string $chave): string => trim($contexto->configuracao($chave)), array('perfil' => 'duimpPerfil', 'id' => 'duimpClientId' . $sufixo, 'segredo' => 'duimpClientSecret' . $sufixo));
    }

    private static function curl(string $metodo, string $url, array $cabecalhos, array $pem): array
    {
        // A Base local desliga a saída de propósito (infra/docker/php/php.ini).
        if (!function_exists('curl_exec')) {
            return array('status' => 0, 'cabecalhos' => array(), 'corpo' => 'este servidor não faz chamadas para fora.');
        }
        $recebidos = array();
        $pedido = curl_init($url);
        curl_setopt_array($pedido, array(
            CURLOPT_CUSTOMREQUEST => $metodo,
            CURLOPT_HTTPHEADER => $metodo === 'POST' ? array(...$cabecalhos, 'Content-Length: 0') : $cabecalhos,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => 60,
            // Da memória: a chave privada não passa por arquivo.
            CURLOPT_SSLCERT_BLOB => $pem['certificado'],
            CURLOPT_SSLKEY_BLOB => $pem['chave'],
            CURLOPT_HEADERFUNCTION => static function ($pedido, string $linha) use (&$recebidos): int {
                [$nome, $valor] = explode(':', $linha, 2) + array('', '');
                $recebidos[strtolower(trim($nome))] = trim($valor);
                return strlen($linha);
            },
        ));
        $corpo = curl_exec($pedido);
        return is_string($corpo)
            ? array('status' => (int) curl_getinfo($pedido, CURLINFO_RESPONSE_CODE), 'cabecalhos' => $recebidos, 'corpo' => $corpo)
            : array('status' => 0, 'cabecalhos' => array(), 'corpo' => curl_error($pedido));
    }
}
