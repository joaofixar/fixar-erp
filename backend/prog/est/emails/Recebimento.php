<?php

namespace Fx\Prog\Est\Emails;

use Fx\Dominio\Email\Caixa;
use Fx\Dominio\Email\CaixaRemota;
use Fx\Dominio\Email\Enderecos;
use Fx\Dominio\Email\Provedor;
use Fx\Framework\Contexto;
use Fx\Prog\Ven\Crm\Apoio;

/**
 * O que vem do servidor de e-mail com recebimentoEmail = S: as mensagens novas (atualizarEmails,
 * src/hardness3/sistema/comunicacaoEmail.php:213-361), o corpo que a T139 não tem (402-441) e o anexo (503-622).
 * A mensagem é de fora: o texto entra cortado na coluna, e da estrutura só se gravam nomes, partes e o fio.
 * Diferenças: a data vem para o fuso daqui; o número do orçamento ou pedido do assunto só entra se existir.
 */
final class Recebimento
{
    public const SEM_LEITOR = 'O servidor do ERP ainda não tem leitor de caixa de entrada (IMAP).';
    public const SEM_CAIXA = 'Sua caixa de e-mail não está configurada. Configure em Meu usuário para receber.';
    public const EM_ANDAMENTO = 'A busca de mensagens desta caixa já está em andamento.';
    public const SUMIU = 'A mensagem não está mais no servidor de e-mail.';
    public const FALHA = 'Não foi possível ler a caixa no servidor de e-mail. ';
    private const NAO_GRAVOU = 'Não foi possível gravar a mensagem recebida.';
    /** As últimas mensagens que cada busca confere (comunicacaoEmail.php:228). */
    private const QUANTAS = 101;
    private const SEM_ASSUNTO = '(sem assunto)';

    /** @var \Closure(array{usuario: string, senha: string, servidor: string, porta: int, pasta: string}): CaixaRemota|null conecta; null = não há leitor */
    public static ?\Closure $servidor = null;

    public static function ligado(Contexto $contexto): bool
    {
        return $contexto->configuracao('recebimentoEmail') === 'S';
    }

    /** @return array<string, mixed> */
    public static function comando(): array
    {
        return array('nome' => 'buscar', 'rotulo' => 'Buscar mensagens novas', 'onde' => 'lista')
            + (self::$servidor === null ? array('motivo' => self::SEM_LEITOR) : array());
    }

    /** As mensagens novas entram na T139; as que já entraram ficam se a busca parar no meio. */
    public static function buscar(Contexto $contexto): array
    {
        $banco = $contexto->banco;
        $trava = 'fx_email_recebimento_' . $contexto->usuario;
        try {
            $remota = self::conectar($contexto);
            // Duas buscas juntas gravariam a mesma mensagem duas vezes: a T139 não tem chave única.
            $livre = $banco->consultar('SELECT GET_LOCK(?, 0) AS ok', array($trava));
            if ((string) ($livre[0]['ok'] ?? '') !== '1') {
                return self::recusa(self::EM_ANDAMENTO);
            }
            try {
                $novas = self::gravarNovas($contexto, $remota);
            } finally {
                $banco->consultar('SELECT RELEASE_LOCK(?)', array($trava));
            }
        } catch (\RuntimeException $falha) {
            return self::recusa($falha->getMessage());
        }
        return array('ok' => true, 'chave' => '', 'mensagem' => match ($novas) {
            0 => 'Nenhum e-mail novo.',
            1 => 'Entrou 1 e-mail novo.',
            default => "Entraram {$novas} e-mails novos.",
        });
    }

    /** Grava o corpo que falta na mensagem recebida do usuário. Devolve o motivo quando não deu, ou ''. */
    public static function completar(Contexto $contexto, string $id): string
    {
        try {
            $gravada = self::gravada($contexto, $id);
            if ($gravada === null) {
                return '';
            }
            $mensagem = self::mesma(self::conectar($contexto), $gravada);
        } catch (\RuntimeException $falha) {
            return $falha->getMessage();
        }
        // A estrutura que o Hardness gravou fica: o número do anexo é a posição nela.
        $gravou = $contexto->banco->executar(
            "UPDATE T139 SET T139_Mensagem_Corpo = ?, T139_Estrutura = IF(IFNULL(T139_Estrutura, '') = '', ?, T139_Estrutura) WHERE T139_Id = ? AND T139_C007_Id = ?",
            array(self::corpo($mensagem), self::estrutura($mensagem), $id, $contexto->usuario)
        );
        return $gravou === false ? self::NAO_GRAVOU : '';
    }

    /** O conteúdo do anexo no servidor, ou a recusa em 'motivo' ('' se a mensagem não é recebida). */
    public static function anexo(Contexto $contexto, string $id, string $numero): array
    {
        try {
            $gravada = self::gravada($contexto, $id);
            $parte = $gravada === null ? null : Leitura::parte((string) $gravada['T139_Estrutura'], $numero);
            if ($parte === null) {
                return array('motivo' => '');
            }
            $remota = self::conectar($contexto);
            self::mesma($remota, $gravada);
            $conteudo = self::ler(static fn (): ?string => $remota->anexo((int) $gravada['T139_Uid'], $parte));
        } catch (\RuntimeException $falha) {
            return array('motivo' => $falha->getMessage());
        }
        return $conteudo === null ? array('motivo' => self::SUMIU) : array('conteudo' => $conteudo);
    }

    /** @return array<string, mixed>|null null se a mensagem não veio do servidor */
    private static function gravada(Contexto $contexto, string $id): ?array
    {
        $linhas = $contexto->banco?->consultar(
            "SELECT T139_Uid, T139_Titulo, T139_Estrutura FROM T139 WHERE T139_Id = ? AND T139_C007_Id = ? AND T139_Pasta = 'E' AND T139_Uid > 0",
            array($id, $contexto->usuario)
        );
        return is_array($linhas) ? ($linhas[0] ?? null) : null;
    }

    /**
     * A mensagem do servidor, se ainda é a gravada: o UID recomeça quando a caixa muda de provedor, e o mesmo
     * número passa a ser outra mensagem. O assunto compara só por letras e números, que o latin1 não troca.
     */
    private static function mesma(CaixaRemota $remota, array $gravada): array
    {
        $mensagem = self::ler(static fn (): ?array => $remota->mensagem((int) $gravada['T139_Uid']));
        $limpo = static fn (string $titulo): string => preg_replace('/[^A-Za-z0-9]/', '', $titulo) ?? '';
        if ($mensagem === null || $limpo(self::titulo($mensagem)) !== $limpo((string) $gravada['T139_Titulo'])) {
            throw new \RuntimeException(self::SUMIU);
        }
        return $mensagem;
    }

    private static function conectar(Contexto $contexto): CaixaRemota
    {
        $conectar = self::$servidor ?? throw new \RuntimeException(self::SEM_LEITOR);
        $caixa = $contexto->banco === null ? null : Caixa::doUsuario($contexto->banco, $contexto->usuario);
        if ($caixa === null) {
            throw new \RuntimeException(self::SEM_CAIXA);
        }
        $linhas = $contexto->banco->consultar('SELECT C007_Email_Pasta_Entrada FROM C007 WHERE C007_Id = ?', array($contexto->usuario));
        $provedor = Provedor::doAmbiente(getenv());
        $conta = array(
            'usuario' => $caixa['usuario'],
            'senha' => $caixa['senha'],
            'servidor' => $provedor->imapServidor,
            'porta' => $provedor->imapPorta,
            'pasta' => trim((string) ($linhas[0]['C007_Email_Pasta_Entrada'] ?? '')) ?: 'INBOX',
        );
        return self::ler(static fn (): CaixaRemota => $conectar($conta));
    }

    /** O que se pede ao servidor, com a falha dele dita como falha de leitura. */
    private static function ler(\Closure $pedido): mixed
    {
        try {
            return $pedido();
        } catch (\RuntimeException $falha) {
            throw new \RuntimeException(self::FALHA . $falha->getMessage(), 0, $falha);
        }
    }

    private static function gravarNovas(Contexto $contexto, CaixaRemota $remota): int
    {
        $uids = self::ler(static fn (): array => $remota->recentes(self::QUANTAS));
        if ($uids === array()) {
            return 0;
        }
        $linhas = $contexto->banco->consultar(
            'SELECT T139_Uid FROM T139 WHERE T139_C007_Id = ? AND T139_Uid IN (' . implode(', ', array_fill(0, count($uids), '?')) . ')',
            array($contexto->usuario, ...$uids)
        );
        if (!is_array($linhas)) {
            throw new \RuntimeException('Não foi possível conferir as mensagens já gravadas.');
        }
        $novas = 0;
        foreach (array_diff($uids, array_map('intval', array_column($linhas, 'T139_Uid'))) as $uid) {
            $mensagem = self::ler(static fn (): ?array => $remota->mensagem($uid));
            if ($mensagem === null) {
                continue;
            }
            if (!self::inserir($contexto, $uid, $mensagem)) {
                throw new \RuntimeException(self::NAO_GRAVOU);
            }
            $novas++;
        }
        return $novas;
    }

    private static function inserir(Contexto $contexto, int $uid, array $mensagem): bool
    {
        $titulo = self::titulo($mensagem);
        $cliente = null;
        $documentos = array('T003' => null, 'T005' => null);
        foreach (array('T003' => '/amento.*\[([0-9]+)\]/Uis', 'T005' => '/edido.*\[([0-9]+)\]/Uis') as $tabela => $padrao) {
            $linhas = preg_match($padrao, $titulo, $achado) === 1
                ? $contexto->banco->consultar("SELECT {$tabela}_D024_Id AS cliente FROM {$tabela} WHERE {$tabela}_Id = ?", array($achado[1]))
                : array();
            if (is_array($linhas) && isset($linhas[0])) {
                $documentos[$tabela] = $achado[1];
                $cliente = $linhas[0]['cliente'] ?: $cliente;
            }
        }
        // verificarWhitelist (comunicacaoEmail.php:894-977): o endereço, e depois o domínio.
        $de = Enderecos::ler((string) $mensagem['de'])[0] ?? '';
        $permitido = $de === '' ? array() : $contexto->banco->consultar(
            "SELECT T258_D024_Id FROM T258 WHERE T258_Registro IN (?, ?) ORDER BY T258_Registro LIKE '%@%' DESC LIMIT 1",
            array($de, substr($de, (int) strrpos($de, '@') + 1))
        );
        $permitido = is_array($permitido) ? ($permitido[0] ?? null) : null;
        $cliente = ($permitido['T258_D024_Id'] ?? null) ?: $cliente;
        $temXml = preg_grep('/\.xml$/i', array_column($mensagem['anexos'], 'nome')) !== array();
        return $contexto->banco->executar(
            'INSERT INTO T139 (T139_Pasta, T139_Uid, T139_Titulo, T139_De, T139_Para, T139_Data_Hora, T139_T003_Id, T139_T005_Id, T139_D024_Id,'
            . ' T139_Mensagem_Corpo, T139_Estrutura, T139_Flag_Tem_Xml, T139_Flag_Spam, T139_C007_Id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            array(
                'E', $uid, $titulo, Apoio::cabido((string) $mensagem['de'], 255), Apoio::cabido((string) $mensagem['para'], 255), self::data((string) $mensagem['data']),
                $documentos['T003'], $documentos['T005'], $cliente, self::corpo($mensagem), self::estrutura($mensagem),
                $temXml ? 'S' : 'N', $cliente === null && $permitido === null ? 'S' : 'N', $contexto->usuario,
            )
        ) !== false;
    }

    private static function titulo(array $mensagem): string
    {
        return Apoio::cabido((string) $mensagem['assunto'], 255) ?: self::SEM_ASSUNTO;
    }

    private static function data(string $cabecalho): string
    {
        try {
            $data = (new \DateTimeImmutable($cabecalho))->setTimezone(new \DateTimeZone(date_default_timezone_get()))->format('Y-m-d H:i:s');
        } catch (\Exception) {
            $data = '';
        }
        return strlen($data) === 19 ? $data : date('Y-m-d H:i:s');
    }

    /** O HTML, ou o texto simples escapado. O que a T139 (latin1) não guarda vira entidade. */
    private static function corpo(array $mensagem): string
    {
        $html = trim((string) $mensagem['html']) !== '' ? (string) $mensagem['html'] : nl2br(htmlspecialchars((string) $mensagem['texto'], ENT_QUOTES | ENT_SUBSTITUTE), false);
        $html = mb_encode_numericentity(mb_scrub($html, 'UTF-8'), array(0x80, 0x9F, 0, 0x1FFFFF, 0x100, 0x10FFFF, 0, 0x1FFFFF), 'UTF-8');
        // A mensagem vazia não volta ao servidor a cada abertura (comunicacaoEmail.php:431).
        return trim($html) === '' ? '<br />' : $html;
    }

    /** No formato de anexosManual e threadHeaders, que o Hardness também lê, mais a parte MIME de cada anexo. */
    private static function estrutura(array $mensagem): string
    {
        $anexos = array_values(array_filter($mensagem['anexos'], static fn (array $anexo): bool => Leitura::ehParte($anexo['parte'])));
        $fio = static fn (string $campo): string => preg_match_all('/<[\x21-\x3B\x3D\x3F-\x7E]+>/', (string) $mensagem[$campo], $ids) ? implode(' ', $ids[0]) : '';
        return serialize(array(
            'anexosManual' => array_map(static fn (array $anexo): string => Leitura::nomeDoAnexo(Apoio::cabido($anexo['nome'], 255)) ?: 'anexo', $anexos),
            'partes' => array_column($anexos, 'parte'),
            'threadHeaders' => array('message_id' => $fio('message_id'), 'references' => $fio('references'), 'in_reply_to' => $fio('in_reply_to')),
        ));
    }

    private static function recusa(string $frase): array
    {
        return array('ok' => false, 'geral' => $frase);
    }
}
