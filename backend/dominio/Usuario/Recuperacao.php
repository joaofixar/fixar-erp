<?php

declare(strict_types=1);

namespace Fx\Dominio\Usuario;

use Closure;
use Fx\Dominio\Acesso\Estrutura;
use Fx\Dominio\Email\Caixa;
use Fx\Dominio\Email\Carteiro;
use Fx\Dominio\Email\Layout;
use Fx\Framework\Banco\Conexao;
use Fx\Framework\Contexto;
use Fx\Framework\Seguranca\Senha;
use Fx\Framework\Seguranca\TrocaDeSenha;

/**
 * Esqueci a senha (docs/adr/0072), no lugar de outros/login/esqueci_senha.php e redefinir_senha.php do
 * Hardness. O link leva um token aleatório que vale 30 minutos e um uso; o banco guarda só o resumo dele.
 * A troca é a do framework (TrocaDeSenha). O e-mail sai pela caixa da NF-e de uma empresa da pessoa e fica
 * fora do histórico de envios, que guardaria o link.
 */
final class Recuperacao
{
    /** A resposta do pedido, sempre a mesma: não diz se o login existe. */
    public const RESPOSTA = 'Se o login estiver correto e tiver e-mail cadastrado, enviaremos as instruções. Se não chegar, fale com a T.I.';
    public const LINK = 'Este link não vale mais. Peça outro em "Esqueceu a senha?".';
    public const TROCADA = 'Senha alterada. Entre com a senha nova.';
    private const MINUTOS = 30;

    /**
     * Manda o link. O retorno é para o log, nunca para a tela.
     *
     * @param string $url o endereço do sistema (FX_URL); nunca o do pedido, que quem pede escolhe
     * @param Closure(array, array): ?string|null $carteiro os testes trocam
     * @return string|null null quando enviou; o motivo quando não
     */
    public static function pedir(Conexao $banco, string $login, int $instante, string $url, ?Closure $carteiro = null): ?string
    {
        $login = trim($login);
        if ($login === '') {
            return 'login vazio';
        }
        $url = rtrim(trim($url), '/');
        if (preg_match('~^(?:https://[a-z0-9.-]+|http://localhost)(?::\d+)?$~i', $url) !== 1) {
            return 'FX_URL ausente ou inválida';
        }
        $linhas = $banco->consultar("SELECT C007_Id, C007_Login, C007_Senha, C007_Email FROM C007 WHERE C007_Login = ? AND C007_Ativo = 'S' LIMIT 2", array($login));
        if (!is_array($linhas) || count($linhas) !== 1) {
            return 'login não encontrado, inativo ou repetido';
        }
        $id = (int) $linhas[0]['C007_Id'];
        // O login do banco, não o digitado: a comparação dele ignora acento e caixa.
        $doBanco = strtolower(trim((string) $linhas[0]['C007_Login']));
        if ($doBanco === 'root' || str_starts_with($doBanco, 'hard_')) {
            return 'usuário ' . $id . ' é do fornecedor';
        }
        // A carga deixa a senha vazia até a T.I. definir: por aqui ninguém define a primeira.
        if ((string) ($linhas[0]['C007_Senha'] ?? '') === '') {
            return 'usuário ' . $id . ' sem senha definida';
        }
        $token = bin2hex(random_bytes(32));
        $link = $url . '/login/#redefinir=' . $token;
        $carta = self::carta($banco, $id, 'Redefinição de senha', "Recebemos um pedido para redefinir a sua senha. Abra o link para escolher a nova:\n\n" . $link
            . "\n\nO link vale " . self::MINUTOS . ' minutos e só uma vez. Se você não pediu, ignore este e-mail: a sua senha continua a mesma.', $link);
        if (is_string($carta)) {
            return $carta;
        }
        if (!Estrutura::garantir($banco) || !$banco->iniciar()) {
            return 'não foi possível gravar o link do usuário ' . $id;
        }
        if ($banco->executar('DELETE FROM fx_senha_recuperacao WHERE usuario = ? AND usada_em IS NULL', array($id)) === false
            || $banco->executar('INSERT INTO fx_senha_recuperacao (usuario, resumo, conta, vence_em) VALUES (?, ?, ?, ?)',
                array($id, hash('sha256', $token), self::conta($linhas[0], $token), date('Y-m-d H:i:s', $instante + self::MINUTOS * 60))) === false
            || !$banco->confirmar()) {
            $banco->desfazer();
            return 'não foi possível gravar o link do usuário ' . $id;
        }
        $erro = ($carteiro ?? Carteiro::smtp(...))(...$carta);
        return $erro === null ? null : 'o e-mail do usuário ' . $id . ' não saiu: ' . $erro;
    }

    /**
     * Troca a senha pelo link. O dono é o do link. A senha recusada não gasta o link: a pessoa corrige na página.
     *
     * @param array<string, mixed> $dados token, nova e confirmacao
     * @return array{ok: true, usuario: int}|array{ok: false, link?: false, geral?: string, erros?: array<string, string>}
     */
    public static function redefinir(Conexao $banco, array $dados, int $instante, string $ip): array
    {
        $recusa = array('ok' => false, 'link' => false, 'geral' => self::LINK);
        $token = $dados['token'] ?? null;
        if (!is_string($token) || preg_match('/^[a-f0-9]{64}$/D', $token) !== 1) {
            return $recusa;
        }
        $link = self::vigente($banco, $token, $instante);
        if ($link === null) {
            return $recusa;
        }
        $usuario = (int) $link['usuario'];
        $gastar = static function () use ($banco, $token, $instante, $usuario): ?string {
            // De novo, com a trava: dois envios do mesmo link não passam os dois.
            $link = self::vigente($banco, $token, $instante, ' FOR UPDATE');
            if ($link === null) {
                return self::LINK;
            }
            return $banco->executar('UPDATE fx_senha_recuperacao SET usada_em = ? WHERE id = ?', array(date('Y-m-d H:i:s', $instante), $link['id'])) !== false
                && $banco->executar('DELETE FROM fx_senha_recuperacao WHERE usuario = ? AND usada_em IS NULL', array($usuario)) !== false
                ? null : TrocaDeSenha::FALHA;
        };
        $contexto = new Contexto(banco: $banco, usuario: $usuario, ip: $ip);
        $r = TrocaDeSenha::executar($contexto, (string) $usuario, $dados, false, (new \DateTimeImmutable('@' . $instante))->setTimezone(new \DateTimeZone(date_default_timezone_get())), $gastar, 'recuperação');
        if ($r['ok']) {
            return array('ok' => true, 'usuario' => $usuario);
        }
        return ($r['geral'] ?? '') === self::LINK ? $recusa : $r;
    }

    /** O aviso de que a senha mudou, sem a senha. false quando não saiu (o motivo vai para o log). */
    public static function avisar(Conexao $banco, int $usuario, ?Closure $carteiro = null): bool
    {
        $carta = self::carta($banco, $usuario, 'Senha alterada', "A sua senha de acesso ao sistema foi alterada.\n\nSe não foi você, fale com a T.I. agora.");
        $erro = is_string($carta) ? $carta : ($carteiro ?? Carteiro::smtp(...))(...$carta);
        if ($erro !== null) {
            error_log('fx senha: aviso da troca do usuário ' . $usuario . ' não saiu: ' . $erro);
        }
        return $erro === null;
    }

    /** @return array<string, mixed>|null o link que ainda vale, de uma conta ativa que não mudou desde o pedido */
    private static function vigente(Conexao $banco, string $token, int $instante, string $trava = ''): ?array
    {
        $linhas = $banco->consultar('SELECT id, usuario, conta, vence_em, usada_em FROM fx_senha_recuperacao WHERE resumo = ?' . $trava, array(hash('sha256', $token)));
        $link = is_array($linhas) ? ($linhas[0] ?? null) : null;
        if ($link === null || $link['usada_em'] !== null || (string) $link['vence_em'] < date('Y-m-d H:i:s', $instante)) {
            return null;
        }
        $linhas = $banco->consultar("SELECT C007_Senha, C007_Email FROM C007 WHERE C007_Id = ? AND C007_Ativo = 'S'" . $trava, array($link['usuario']));
        $conta = is_array($linhas) ? ($linhas[0] ?? null) : null;
        return $conta !== null && (string) ($conta['C007_Senha'] ?? '') !== '' && hash_equals((string) $link['conta'], self::conta($conta, $token)) ? $link : null;
    }

    /**
     * A senha e o e-mail da conta no pedido: trocados por outro caminho, o link morre. Com o token de chave,
     * que o banco não tem, a linha não ajuda a descobrir a senha.
     *
     * @param array<string, mixed> $c007
     */
    private static function conta(array $c007, string $token): string
    {
        return hash_hmac('sha256', $c007['C007_Senha'] . '|' . $c007['C007_Email'], $token);
    }

    /**
     * A caixa e a mensagem, prontas para o carteiro, ou o motivo de não dar para mandar.
     *
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}|string
     */
    private static function carta(Conexao $banco, int $usuario, string $titulo, string $texto, string $link = ''): array|string
    {
        $pessoa = $banco->consultar('SELECT C007_Login, C007_Nome, C007_Primeiro_Nome, C007_Email FROM C007 WHERE C007_Id = ?', array($usuario));
        $para = is_array($pessoa) ? trim((string) ($pessoa[0]['C007_Email'] ?? '')) : '';
        if (!filter_var($para, FILTER_VALIDATE_EMAIL)) {
            return 'usuário ' . $usuario . ' sem e-mail válido';
        }
        $empresas = $banco->consultar(
            "SELECT C004_Id, C004_Nome_Empresa FROM C019 JOIN C004 ON C004_Id = C019_C004_Id WHERE C019_C007_Id = ? AND C004_Flag_Ativo = 'S'"
            . ' ORDER BY C019_Ordem_Empresa, C004_Ordem_Empresa, C004_Id',
            array($usuario)
        );
        foreach (is_array($empresas) ? $empresas : array() as $empresa) {
            $linhas = $banco->consultar(
                'SELECT C031_Campo, C031_Valor FROM C031 WHERE C031_C004_Id = ? AND C031_Campo IN (' . implode(', ', array_fill(0, count(Caixa::CHAVES_NFE), '?')) . ')',
                array($empresa['C004_Id'], ...Caixa::CHAVES_NFE)
            );
            $caixa = Caixa::daNfe($banco, array_column(is_array($linhas) ? $linhas : array(), 'C031_Valor', 'C031_Campo'), 0);
            if ($caixa === null) {
                continue;
            }
            $nome = trim((string) $empresa['C004_Nome_Empresa']);
            $rascunho = array('documento' => (string) $pessoa[0]['C007_Login'], 'titulo' => $titulo, 'empresa' => $nome, 'resumo' => array(), 'itens' => null, 'anexos' => array());
            $texto = 'Olá, ' . (trim((string) $pessoa[0]['C007_Primeiro_Nome']) ?: trim((string) $pessoa[0]['C007_Nome'])) . ".\n\n" . $texto;
            $html = Layout::html($rascunho, $texto, '');
            return array(array('nome' => $nome ?: $caixa['nome']) + $caixa, array(
                'para' => array($para),
                'cc' => array(),
                'cco' => array(),
                'assunto' => $titulo,
                // O link é só endereço e hexadecimal: igual escapado ou não.
                'html' => $link === '' ? $html : str_replace($link, '<a href="' . $link . '">' . $link . '</a>', $html),
                'texto' => Layout::texto($rascunho, $texto, ''),
                'anexos' => array(),
            ));
        }
        return 'nenhuma empresa do usuário ' . $usuario . ' tem a caixa da NF-e configurada';
    }
}
