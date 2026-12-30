<?php

namespace Fx\Prog\Est\Emails;

use Fx\Dominio\Email\Estrutura;
use Fx\Framework\Contexto;

/**
 * Um e-mail da T139: o cabeçalho (sistema/comunicacaoEmail.php:635-641), o corpo guardado em
 * T139_Mensagem_Corpo (402-412) e os nomes dos anexos (448-493). O corpo é HTML de fora: o front o mostra
 * isolado (iframe com sandbox). Na caixa do usuário, o id negativo é um envio do framework (Grade::enviados).
 * Com o recebimento ligado, abrir e baixar buscam no servidor o que falta (Recebimento).
 */
final class Leitura
{
    public const SEM_CORPO = 'O conteúdo desta mensagem não está disponível.';
    public const SEM_ARQUIVO = 'O arquivo deste anexo não está gravado no sistema.';
    private const NAO_ACHADO = 'E-mail não encontrado.';
    private const FALHA = 'Não foi possível ler o e-mail.';

    /** O e-mail do usuário da sessão. */
    public static function doUsuario(Contexto $contexto, array $dados): ?array
    {
        $id = (string) ($dados['id'] ?? '');
        if (str_starts_with($id, '-')) {
            return self::doFramework($contexto, substr($id, 1));
        }
        return self::ler($contexto, $dados, 'T139_C007_Id', (string) (int) $contexto->usuario);
    }

    /** O e-mail do fornecedor aberto, na lista filha; null sem o fornecedor. */
    public static function doFornecedor(Contexto $contexto, array $dados): ?array
    {
        $fornecedor = (string) ($dados['fornecedor'] ?? '');
        return ctype_digit($fornecedor) ? self::ler($contexto, $dados, 'T139_D024_Id', $fornecedor) : null;
    }

    /** Abrir: a leitura, e a mensagem fica lida (etc006/form.php:25). */
    public static function abrir(Contexto $contexto, string $id): array
    {
        $lida = self::doUsuario($contexto, array('id' => $id));
        if (!isset($lida['email'])) {
            return array('ok' => false, 'geral' => $lida['erro'] ?? self::NAO_ACHADO);
        }
        if ($lida['email']['corpo'] === '' && ctype_digit($id) && Recebimento::ligado($contexto)) {
            $motivo = Recebimento::completar($contexto, $id);
            $lida = $motivo === '' ? self::doUsuario($contexto, array('id' => $id)) : $lida;
            if (!isset($lida['email'])) {
                return array('ok' => false, 'geral' => $lida['erro'] ?? self::NAO_ACHADO);
            }
            $lida['email']['aviso'] = trim($lida['email']['aviso'] . ' ' . $motivo);
        }
        $marcou = ctype_digit($id)
            ? $contexto->banco->executar('UPDATE T139 SET T139_Flag_Lido = 1 WHERE T139_Id = ? AND T139_C007_Id = ?', array($id, $contexto->usuario))
            : Estrutura::executar($contexto->banco, 'UPDATE fx_email_envio SET lido = 1 WHERE id = ? AND usuario = ?', array(substr($id, 1), $contexto->usuario));
        if ($marcou === false) {
            return array('ok' => false, 'geral' => 'Não foi possível marcar o e-mail como lido.');
        }
        return array('ok' => true, 'chave' => $id, 'email' => $lida['email']);
    }

    /**
     * O anexo gravado em {dados}/anexosEmail/{T139_Id}-{número} (etc006/form.php:1110-1115 e form_func-ajax.php:25).
     * O número tem de estar nos anexos da mensagem do usuário. O do recebido está no servidor de e-mail; do envio
     * do framework só há o nome.
     */
    public static function anexo(Contexto $contexto, string $id, string $numero): array
    {
        $lida = self::doUsuario($contexto, array('id' => $id));
        if (!isset($lida['email'])) {
            return array('ok' => false, 'geral' => $lida['erro'] ?? self::NAO_ACHADO);
        }
        $nome = array_column($lida['email']['anexos'], 'nome', 'id')[$numero] ?? null;
        $caminho = $contexto->dados . '/anexosEmail/' . $id . '-' . $numero;
        $conteudo = $nome !== null && ctype_digit($id) && ctype_digit($numero) && $contexto->dados !== '' && is_file($caminho) ? file_get_contents($caminho) : false;
        $motivo = '';
        if ($conteudo === false && $nome !== null && ctype_digit($id) && Recebimento::ligado($contexto)) {
            $doServidor = Recebimento::anexo($contexto, $id, $numero);
            $conteudo = $doServidor['conteudo'] ?? false;
            $motivo = $doServidor['motivo'] ?? '';
        }
        if ($conteudo === false) {
            return array('ok' => false, 'geral' => trim(self::SEM_ARQUIVO . ' ' . $motivo));
        }
        return array('ok' => true, 'chave' => $id, 'arquivo' => array('nome' => $nome, 'tipo' => 'application/octet-stream', 'conteudo' => $conteudo));
    }

    /**
     * O corpo em linhas de texto, para o inspetor.
     *
     * @return list<string>
     */
    public static function linhas(string $corpo): array
    {
        $texto = preg_replace(array('~<(style|script|head)\b.*?</\1>~is', '~<br\b[^>]*>|</(?:p|div|tr|li|h[1-6])>~i'), array('', "\n"), $corpo) ?? $corpo;
        $texto = str_replace("\u{A0}", ' ', html_entity_decode(strip_tags($texto), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        return array_values(array_filter(array_map('trim', explode("\n", $texto)), static fn (string $linha): bool => $linha !== ''));
    }

    /** O envio aceito do usuário (fx_email_envio): o texto gravado é simples, e dos anexos só há os nomes. */
    private static function doFramework(Contexto $contexto, string $id): ?array
    {
        if (!ctype_digit($id)) {
            return null;
        }
        $linhas = $contexto->banco?->consultar(
            'SELECT assunto, remetente, para, cc, cco, criado_em, texto, anexos, documento FROM fx_email_envio WHERE id = ? AND usuario = ? AND enviado = 1',
            array($id, $contexto->usuario)
        );
        if (!is_array($linhas)) {
            return array('erro' => self::FALHA);
        }
        if ($linhas === array()) {
            return null;
        }
        $linha = $linhas[0];
        return self::montar(
            array($linha['assunto'], $linha['remetente'], $linha['para'], $linha['cc'], $linha['cco'], $linha['criado_em'], $linha['documento']),
            nl2br(htmlspecialchars((string) $linha['texto']), false),
            explode(', ', (string) $linha['anexos'])
        );
    }

    /**
     * $dono é uma das colunas fixas acima, nunca valor de fora.
     *
     * @return array{email: array<string, mixed>}|array{erro: string}|null null se o e-mail não existe ou não é dele
     */
    private static function ler(Contexto $contexto, array $dados, string $dono, string $valor): ?array
    {
        $id = (string) ($dados['id'] ?? '');
        if (!ctype_digit($id)) {
            return null;
        }
        $linhas = $contexto->banco?->consultar(
            'SELECT T139_Titulo, T139_De, T139_Para, T139_Cc, T139_Cco, T139_Data_Hora, T139_Mensagem_Corpo, T139_Estrutura, ' . Grade::DOCUMENTO
            . ' FROM T139 LEFT JOIN T007 ON T007_Id = T139_T007_Id'
            . ' WHERE T139_Id = ? AND ' . $dono . ' = ?',
            array($id, $valor)
        );
        if (!is_array($linhas)) {
            return array('erro' => self::FALHA);
        }
        if ($linhas === array()) {
            return null;
        }
        $linha = $linhas[0];
        return self::montar(
            array($linha['T139_Titulo'], $linha['T139_De'], $linha['T139_Para'], $linha['T139_Cc'], $linha['T139_Cco'], $linha['T139_Data_Hora'], $linha['Documento']),
            (string) $linha['T139_Mensagem_Corpo'],
            self::anexos((string) $linha['T139_Estrutura'])
        );
    }

    /**
     * @param list<mixed> $cabecalho título, de, para, cc, cco, data e documento
     * @param array<int, string> $anexos o número do anexo na mensagem => o nome
     */
    private static function montar(array $cabecalho, string $corpo, array $anexos): array
    {
        $email = array_combine(array('titulo', 'de', 'para', 'cc', 'cco', 'data', 'documento'), array_map('strval', $cabecalho));
        $lista = array();
        foreach ($anexos as $numero => $nome) {
            $nome = self::nomeDoAnexo($nome);
            if ($nome !== '') {
                $lista[] = array('id' => (string) $numero, 'nome' => $nome);
            }
        }
        return array('email' => $email + array('corpo' => $corpo, 'aviso' => trim($corpo) === '' ? self::SEM_CORPO : '', 'anexos' => $lista));
    }

    /** O nome vem de quem mandou: sem caractere de controle nem separador de pasta. */
    public static function nomeDoAnexo(string $nome): string
    {
        return trim(str_replace(array('/', '\\'), '-', preg_replace('/[\x00-\x1F\x7F]/', '', $nome) ?? ''));
    }

    public static function ehParte(mixed $parte): bool
    {
        return is_string($parte) && preg_match('/^[1-9]\d{0,3}(\.[1-9]\d{0,3})*$/D', $parte) === 1;
    }

    /**
     * A parte MIME do anexo $numero: a que o Recebimento gravou, ou a posição na estrutura do Hardness
     * (comunicacaoEmail.php:508-548). null se não há.
     */
    public static function parte(string $estrutura, string $numero): ?string
    {
        if (!ctype_digit($numero)) {
            return null;
        }
        $lida = @unserialize($estrutura, array('allowed_classes' => array('stdClass')));
        if ($lida instanceof \stdClass) {
            return (array) ($lida->parts ?? array()) === array() ? '1' : (string) ((int) $numero + 2);
        }
        $parte = is_array($lida) && is_array($lida['partes'] ?? null) ? ($lida['partes'][$numero] ?? null) : null;
        return self::ehParte($parte) ? $parte : null;
    }

    /**
     * Os nomes em T139_Estrutura, pelo número que o download do legado usa (comunicacaoEmail.php:448-493): a lista
     * do e-mail enviado (anexosManual) ou a estrutura do imap_fetchstructure do recebido, sem a primeira parte e
     * sem os inline. A cotação e a ordem gravam texto na coluna: não há anexo.
     *
     * @return array<int, string>
     */
    private static function anexos(string $estrutura): array
    {
        $lida = @unserialize($estrutura, array('allowed_classes' => array('stdClass')));
        if (is_array($lida)) {
            return array_map('strval', (array) ($lida['anexosManual'] ?? array()));
        }
        if (!$lida instanceof \stdClass) {
            return array();
        }
        $partes = (array) ($lida->parts ?? array());
        $partes = $partes !== array() ? array_slice($partes, 1) : (strtolower((string) ($lida->disposition ?? '')) === 'attachment' ? array($lida) : array());
        $nomes = array();
        foreach ($partes as $numero => $parte) {
            if (strtolower((string) ($parte->disposition ?? '')) === 'inline') {
                continue;
            }
            $campos = is_array($parte->parameters ?? null) ? $parte->parameters : ($parte->dparameters ?? null);
            $campo = !is_array($campos) ? null : (strtolower((string) ($campos[0]->attribute ?? '')) === 'charset' ? $campos[1] ?? null : $campos[0] ?? null);
            $nome = (string) ($campo->value ?? '');
            // O nome já em UTF-8 vem sem codificação, e mb_decode_mimeheader trocaria os acentos por ?.
            $nomes[$numero] = str_contains($nome, '=?') ? mb_decode_mimeheader($nome) : $nome;
        }
        return $nomes;
    }
}
