<?php

namespace Fx\Prog\Est\Emails;

use Fx\Dominio\Email\Caixa;
use Fx\Dominio\Email\Enderecos;
use Fx\Dominio\Email\Envio;
use Fx\Dominio\Email\Mensagem;
use Fx\Framework\Contexto;
use Fx\Framework\Grade\Celula;
use Fx\Prog\Etc\Email\Tela as TelaDeEnvio;

/**
 * Escrever pela caixa: o e-mail novo e a resposta (etc006FormEmailEnviar, src/hardness3/prog/etc/etc006/form.php:222-235),
 * pelo envio dos documentos (docs/adr/0062). O enviado fica em fx_email_envio, que a lista de enviados lê; a T139 não.
 * Diferenças: a mensagem respondida vai citada em texto, sem o HTML de fora; a que a própria pessoa enviou é
 * respondida para o destinatário, e não para ela mesma; a resposta leva os cabeçalhos do fio.
 */
final class Escrita
{
    public const SEM_MENSAGEM = 'Escreva a mensagem.';
    public const UMA_SO = 'Marque só uma mensagem para responder.';
    public const NAO_ACHADA = 'E-mail não encontrado.';
    private const FALHA = 'Não foi possível ler o e-mail.';
    /** Em bytes. O texto do histórico é um TEXT (64 KB), e estourá-lo deixaria o enviado fora da lista. */
    private const TETO_DA_CITACAO = 30000;

    /** O código do documento (Grade::DOCUMENTO) => a coluna do id na T139. */
    private const ID_NA_T139 = array('VEN' => 'T139_T003_Id', 'PED' => 'T139_T005_Id', 'NFE' => 'T139_T007_Id', 'COT' => 'T139_T218_Id', 'OC' => 'T139_T224_Id', 'DI' => 'T139_T075_Id');

    /** @var \Closure(array, array): ?string|null manda; devolve o erro ou null. Os testes trocam. */
    public static ?\Closure $carteiro = null;

    /** @return list<array<string, mixed>> */
    public static function comandos(Contexto $contexto): array
    {
        $campos = static fn (bool $nova): array => array(
            array('id' => 'para', 'rotulo' => 'Para', 'tipo' => 'texto', 'obrigatorio' => $nova),
            array('id' => 'cc', 'rotulo' => 'Cc', 'tipo' => 'texto'),
            array('id' => 'assunto', 'rotulo' => 'Assunto', 'tipo' => 'texto', 'obrigatorio' => $nova),
            array('id' => 'mensagem', 'rotulo' => 'Mensagem', 'tipo' => 'area', 'obrigatorio' => true),
        );
        $motivo = self::temCaixa($contexto) ? array() : array('motivo' => TelaDeEnvio::SEM_CAIXA);
        return array(
            array('nome' => 'novo', 'rotulo' => 'Novo e-mail', 'onde' => 'lista', 'campos' => $campos(true),
                'descricao' => 'Separe os endereços com ponto e vírgula.') + $motivo,
            array('nome' => 'responder', 'rotulo' => 'Responder', 'onde' => 'selecao', 'campos' => $campos(false),
                'descricao' => 'Em branco, Para é quem escreveu a mensagem (ou o destinatário, se foi você) e Assunto é o dela com Re:. A mensagem original vai citada no fim.') + $motivo,
        );
    }

    /** @param array<string, mixed> $dados */
    public static function novo(Contexto $contexto, array $dados): array
    {
        return self::enviar($contexto, $dados);
    }

    /** @param array<string, mixed> $dados com a mensagem marcada em 'chaves' */
    public static function responder(Contexto $contexto, array $dados): array
    {
        $chaves = (array) ($dados['chaves'] ?? array());
        if (count($chaves) !== 1) {
            return array('ok' => false, 'geral' => self::UMA_SO);
        }
        $id = (string) reset($chaves);
        // Só acha mensagem da própria caixa.
        $lida = Leitura::doUsuario($contexto, array('id' => $id));
        if (!isset($lida['email'])) {
            return array('ok' => false, 'geral' => $lida['erro'] ?? self::NAO_ACHADA);
        }
        $email = $lida['email'];
        $enviada = true;
        $cabecalhos = array();
        if (ctype_digit($id)) {
            $linhas = $contexto->banco?->consultar('SELECT T139_Pasta, T139_Estrutura, ' . implode(', ', self::ID_NA_T139) . ' FROM T139 WHERE T139_Id = ? AND T139_C007_Id = ?', array($id, $contexto->usuario));
            if (!is_array($linhas) || $linhas === array()) {
                return array('ok' => false, 'geral' => self::FALHA);
            }
            $enviada = $linhas[0]['T139_Pasta'] === 'S';
            $cabecalhos = self::fio((string) $linhas[0]['T139_Estrutura']);
            $documento = $linhas[0][self::ID_NA_T139[strstr($email['documento'], ' ', true)] ?? ''] ?? 0;
        } else {
            $linhas = $contexto->banco?->consultar('SELECT documento_id FROM fx_email_envio WHERE id = ? AND usuario = ?', array(substr($id, 1), $contexto->usuario));
            if (!is_array($linhas) || $linhas === array()) {
                return array('ok' => false, 'geral' => self::FALHA);
            }
            $documento = $linhas[0]['documento_id'] ?? 0;
        }
        $titulo = trim($email['titulo']);
        return self::enviar(
            $contexto,
            $dados,
            Enderecos::ler($enviada ? $email['para'] : $email['de']),
            preg_match('/^re:/i', $titulo) === 1 ? $titulo : 'Re: ' . $titulo,
            self::citacao($email),
            $email['documento'],
            (int) $documento,
            $cabecalhos
        );
    }

    /**
     * O que a pessoa digitou vale; em branco, o padrão da resposta.
     *
     * @param list<string> $para
     * @param array<string, string> $cabecalhos
     */
    private static function enviar(Contexto $contexto, array $dados, array $para = array(), string $assunto = '', string $citacao = '', string $documento = '', int $documentoId = 0, array $cabecalhos = array()): array
    {
        if (!self::temCaixa($contexto)) {
            return array('ok' => false, 'geral' => TelaDeEnvio::SEM_CAIXA);
        }
        $campo = static fn (string $nome): string => trim((string) ($dados[$nome] ?? ''));
        if ($campo('mensagem') === '') {
            return array('ok' => false, 'erros' => array('mensagem' => self::SEM_MENSAGEM));
        }
        $assunto = $campo('assunto') !== '' ? $campo('assunto') : $assunto;
        $texto = $campo('mensagem') . $citacao;
        $feito = Envio::enviar($contexto, new Mensagem($para, $assunto, $texto, $documento, $cabecalhos), $documentoId, array(
            'para' => $campo('para') !== '' ? $campo('para') : implode('; ', $para),
            'cc' => $campo('cc'),
            'assunto' => $assunto,
            'texto' => $texto,
        ), self::$carteiro);
        return $feito['ok'] === true ? array('ok' => true, 'chave' => '', 'mensagem' => $feito['mensagem']) : $feito;
    }

    private static function temCaixa(Contexto $contexto): bool
    {
        return $contexto->banco !== null && Caixa::doUsuario($contexto->banco, $contexto->usuario) !== null;
    }

    /**
     * A mensagem original em texto: o corpo é HTML de fora, e o layout escapa o que sai daqui.
     *
     * @param array<string, mixed> $email
     */
    private static function citacao(array $email): string
    {
        $linhas = Leitura::linhas($email['corpo']);
        if ($linhas === array()) {
            return '';
        }
        return "\n\n" . $email['de'] . ' escreveu em ' . Celula::texto(array('colunaValor' => 'data'), $email) . ":\n"
            . mb_strcut(implode("\n", $linhas), 0, self::TETO_DA_CITACAO, 'UTF-8');
    }

    /**
     * O In-Reply-To e o References, do Message-ID que o Hardness guarda no recebimento (comunicacaoEmail.php:298 e
     * 1177-1220). Só o que tem forma de Message-ID passa. A mensagem enviada não o tem: vale o Re:.
     *
     * @return array<string, string>
     */
    private static function fio(string $estrutura): array
    {
        $lida = @unserialize($estrutura, array('allowed_classes' => array('stdClass')));
        $fio = is_array($lida) ? ($lida['threadHeaders'] ?? array()) : ($lida->hardnessThreadHeaders ?? array());
        $ids = static fn (string $campo): array => is_array($fio) && preg_match_all('/<[^<>\s]+>/', (string) ($fio[$campo] ?? ''), $achados) ? $achados[0] : array();
        $id = $ids('message_id')[0] ?? '';
        return $id === '' ? array() : array('In-Reply-To' => $id, 'References' => implode(' ', array_unique(array(...$ids('references'), $id))));
    }
}
