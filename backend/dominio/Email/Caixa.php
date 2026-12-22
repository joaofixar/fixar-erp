<?php

declare(strict_types=1);

namespace Fx\Dominio\Email;

use Fx\Framework\Banco\Conexao;

/**
 * A caixa que envia. A de cada pessoa fica no usuário (C007); a NF-e pode ter uma caixa própria na
 * configuração (C031 NFe_Email e NFe_Email_SMTP_*). Delas vêm o endereço e a senha; o servidor, a porta
 * e a segurança são os do ambiente (Provedor, ADR 0070), e os gravados não contam. Uma caixa só vale
 * com endereço válido e senha.
 *
 * @phpstan-type Remetente array{endereco: string, nome: string, usuario: string, senha: string,
 *     servidor: string, porta: int, seguranca: string, assinatura: string}
 */
final class Caixa
{
    public const SEM_CAIXA = 'Sem caixa de e-mail para enviar: configure a sua em Meu usuário.';

    /** As chaves da C031 que a caixa da NF-e lê. */
    public const CHAVES_NFE = array('NFe_Email', 'NFe_Email_SMTP_Usuario', 'NFe_Email_SMTP_Senha');

    /**
     * A caixa de quem está na sessão, ou null. A assinatura vai junto.
     *
     * @return Remetente|null
     */
    public static function doUsuario(Conexao $banco, int $usuario): ?array
    {
        $pessoa = self::pessoa($banco, $usuario);
        return self::completa($pessoa, (string) ($pessoa['C007_Email_Assinatura'] ?? ''));
    }

    /**
     * A caixa da NF-e na configuração; incompleta, a de quem envia. A assinatura é sempre a da pessoa.
     *
     * @param array<string, string> $c031
     * @return Remetente|null
     */
    public static function daNfe(Conexao $banco, array $c031, int $usuario): ?array
    {
        $pessoa = self::pessoa($banco, $usuario);
        $assinatura = (string) ($pessoa['C007_Email_Assinatura'] ?? '');
        $daEmpresa = array(
            'C007_Email' => $c031['NFe_Email'] ?? '',
            'C007_Primeiro_Nome' => 'NFe',
            'C007_Email_SMTP_Usuario' => $c031['NFe_Email_SMTP_Usuario'] ?? '',
            'C007_Email_SMTP_Senha' => $c031['NFe_Email_SMTP_Senha'] ?? '',
        );
        return self::completa($daEmpresa, $assinatura) ?? self::completa($pessoa, $assinatura);
    }

    /** @return array<string, mixed> */
    private static function pessoa(Conexao $banco, int $usuario): array
    {
        if ($usuario <= 0) {
            return array();
        }
        $linhas = $banco->consultar(
            'SELECT C007_Email, C007_Primeiro_Nome, C007_Email_SMTP_Usuario, C007_Email_SMTP_Senha,'
            . ' C007_Email_Assinatura FROM C007 WHERE C007_Id = ?',
            array($usuario)
        );
        return is_array($linhas) && isset($linhas[0]) ? $linhas[0] : array();
    }

    /**
     * @param array<string, mixed> $c
     * @return Remetente|null
     */
    private static function completa(array $c, string $assinatura): ?array
    {
        $endereco = strtolower(trim((string) ($c['C007_Email'] ?? '')));
        $senha = (string) ($c['C007_Email_SMTP_Senha'] ?? '');
        if (!filter_var($endereco, FILTER_VALIDATE_EMAIL) || $senha === '') {
            return null;
        }
        $provedor = Provedor::doAmbiente(getenv());
        return array(
            'endereco' => $endereco,
            'nome' => trim((string) ($c['C007_Primeiro_Nome'] ?? '')) ?: $endereco,
            'usuario' => trim((string) ($c['C007_Email_SMTP_Usuario'] ?? '')) ?: $endereco,
            'senha' => $senha,
            'servidor' => $provedor->smtpServidor,
            'porta' => $provedor->smtpPorta,
            'seguranca' => $provedor->smtpSeguranca,
            'assinatura' => self::assinatura($assinatura),
        );
    }

    /** A assinatura vazia do editor (só um <br> ou <p></p>) não conta. */
    private static function assinatura(string $html): string
    {
        $texto = trim(strip_tags($html, '<img>'));
        return $texto === '' ? '' : trim($html);
    }
}
