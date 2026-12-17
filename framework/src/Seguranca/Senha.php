<?php

namespace Fx\Framework\Seguranca;

/**
 * A política de senha do usuário (C007), a mesma do SegurancaSenha do Hardness
 * (src/hardness3/bibliotecas/segurancaSenha.php). A senha guardada é bcrypt; a antiga, em base64,
 * ainda confere e vira bcrypt quando sai do histórico. Não grava: devolve as colunas para quem grava.
 */
final class Senha
{
    public const TAMANHO_MINIMO = 8;
    public const TAMANHO_MAXIMO = 20;
    public const REPETIDA = 'A nova senha não pode ser igual à atual ou a uma das três senhas anteriores.';
    public const CONFIRMACAO = 'A confirmação da nova senha não confere.';
    public const ATUAL_ERRADA = 'A senha atual informada não confere.';

    /** As colunas que guardam a senha e o histórico; nunca saem numa resposta. */
    public const COLUNAS = array('C007_Senha', 'C007_Senha_Anterior_1', 'C007_Senha_Anterior_2', 'C007_Senha_Anterior_3');

    /** A informada bate com a guardada: bcrypt, ou base64 na senha antiga (segurancaSenha.php:40-44). */
    public static function confere(string $informada, string $guardada): bool
    {
        if ($informada === '' || $guardada === '') {
            return false;
        }
        if (self::ehHash($guardada)) {
            return password_verify($informada, $guardada);
        }
        return hash_equals($guardada, base64_encode($informada));
    }

    /**
     * Os erros da senha nova contra a política (segurancaSenha.php:46-55). Lista vazia = aceita.
     *
     * @return list<string>
     */
    public static function erros(string $nova): array
    {
        $erros = array();
        // strlen, como o legado: conta bytes, então acento pesa dois.
        if (strlen($nova) < self::TAMANHO_MINIMO || strlen($nova) > self::TAMANHO_MAXIMO) {
            $erros[] = 'A senha deve ter entre 8 e 20 caracteres.';
        }
        if (preg_match('/[A-Z]/', $nova) !== 1) {
            $erros[] = 'A senha deve conter ao menos uma letra maiúscula.';
        }
        if (preg_match('/[a-z]/', $nova) !== 1) {
            $erros[] = 'A senha deve conter ao menos uma letra minúscula.';
        }
        if (preg_match('/[0-9]/', $nova) !== 1) {
            $erros[] = 'A senha deve conter ao menos um número.';
        }
        return $erros;
    }

    /**
     * Os erros da troca: confirmação, política e histórico (senha.php:55-62 e
     * segurancaSenha.php:64-73). Com $atual, a troca é da própria pessoa e confere a atual; sem,
     * é a administrativa.
     *
     * @param array<string, mixed> $usuario a linha da C007, com as COLUNAS
     * @return list<string>
     */
    public static function errosDaTroca(string $nova, string $confirmacao, array $usuario, ?string $atual = null): array
    {
        $erros = array();
        if ($atual !== null && !self::confere($atual, (string) ($usuario['C007_Senha'] ?? ''))) {
            $erros[] = self::ATUAL_ERRADA;
        }
        if ($nova !== $confirmacao) {
            $erros[] = self::CONFIRMACAO;
        }
        $erros = array_merge($erros, self::erros($nova));
        foreach (self::COLUNAS as $coluna) {
            if (self::confere($nova, (string) ($usuario[$coluna] ?? ''))) {
                $erros[] = self::REPETIDA;
                break;
            }
        }
        return $erros;
    }

    /**
     * As colunas que a troca grava: o hash novo, o histórico girado (a atual em base64 vira
     * bcrypt) e a data (segurancaSenha.php:84-87).
     *
     * @param array<string, mixed> $usuario a linha da C007, com as COLUNAS
     * @return array<string, ?string>
     */
    public static function gravacao(string $nova, array $usuario, \DateTimeImmutable $hoje): array
    {
        $anterior = static fn (string $coluna): ?string => ($usuario[$coluna] ?? '') === '' ? null : (string) $usuario[$coluna];
        return array(
            'C007_Senha' => self::hash($nova),
            'C007_Senha_Anterior_1' => self::emHash((string) ($usuario['C007_Senha'] ?? '')),
            'C007_Senha_Anterior_2' => $anterior('C007_Senha_Anterior_1'),
            'C007_Senha_Anterior_3' => $anterior('C007_Senha_Anterior_2'),
            'C007_Data_Alteracao_Senha' => $hoje->format('Y-m-d'),
        );
    }

    public static function hash(string $senha): string
    {
        return password_hash($senha, PASSWORD_BCRYPT);
    }

    /**
     * Quando a senha vence (segurancaSenha.php:18-33): antes da data marco, o prazo inicial conta
     * dela; depois, o prazo conta da última troca. Null quando a política não está configurada.
     */
    public static function vencimento(string $alteracao, string $marco, int $prazoDias, int $prazoInicialDias): ?\DateTimeImmutable
    {
        $marcoData = \DateTimeImmutable::createFromFormat('!Y-m-d', trim($marco));
        if ($alteracao === '' || $prazoDias < 1 || $prazoInicialDias < 1 || $marcoData === false || $marcoData->format('Y-m-d') !== trim($marco)) {
            return null;
        }
        try {
            $alterada = (new \DateTimeImmutable($alteracao))->setTime(0, 0);
        } catch (\Exception) {
            return null;
        }
        return $alterada < $marcoData
            ? $marcoData->modify('+' . $prazoInicialDias . ' days')
            : $alterada->modify('+' . $prazoDias . ' days');
    }

    /** A guardada já é bcrypt (ou outro hash do password_hash); false para a antiga em base64. */
    public static function ehHash(string $guardada): bool
    {
        return !empty(password_get_info($guardada)['algo']);
    }

    /** A guardada em bcrypt: a antiga em base64 vira hash da senha original; vazia ou inválida, null. */
    private static function emHash(string $guardada): ?string
    {
        if ($guardada === '') {
            return null;
        }
        if (self::ehHash($guardada)) {
            return $guardada;
        }
        $original = base64_decode($guardada, true);
        return $original === false ? null : self::hash($original);
    }
}
