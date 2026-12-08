<?php

namespace Fx\Framework\Seguranca;

use Fx\Framework\Banco\Conexao;
use Fx\Framework\Literal;

/**
 * A sessão do usuário: empresa, usuário, perfil e alçada.
 * doLegado lê o que a porta do Hardness gravou. entrar abre a sessão de um usuário comum
 * sem chamar código do Hardness (ADR 0021, ADR 0027).
 */
final readonly class Sessao
{
    private function __construct(
        public int $empresa,
        public int $usuario,
        public int $perfil,
        public int $alcada,
    ) {
    }

    /**
     * Abre a sessão do usuário comum. A alçada fica zero: a entrada do login atual não grava
     * a alçada numérica que doLegado lê.
     */
    public static function entrar(Conexao $conexao, string $login, string $senha, string $ip): self|Recusa
    {
        if ($login === 'root' || substr($login, 0, 5) === 'hard_') {
            return new Recusa('Login ou senha inválidos.');
        }
        $usuarios = $conexao->consultar(
            'SELECT C007_Id, C007_Senha, C007_Ativo, C007_IP_Acesso FROM C007 WHERE C007_Login = '
            . Literal::texto($login) . ' LIMIT 1'
        );
        $usuario = is_array($usuarios) ? ($usuarios[0] ?? null) : null;
        if (
            !is_array($usuario)
            || (string) ($usuario['C007_Ativo'] ?? '') !== 'S'
            || !self::senhaConfere($senha, (string) ($usuario['C007_Senha'] ?? ''))
        ) {
            return new Recusa('Login ou senha inválidos.');
        }
        $ligacoes = $conexao->consultar(
            'SELECT C019_C004_Id, C019_C021_Id, C019_Ordem_Empresa, C004_Id, C004_Ordem_Empresa, C004_Flag_Ativo'
            . ' FROM C019 LEFT JOIN C004 ON C004_Id = C019_C004_Id WHERE C019_C007_Id = '
            . (int) $usuario['C007_Id']
        );
        $ligacao = self::primeiraLigacao(is_array($ligacoes) ? $ligacoes : array());
        if (!is_array($ligacao)) {
            return new Recusa('Não há empresa ativa para este usuário.');
        }
        if (!self::ipPermitido((string) ($usuario['C007_IP_Acesso'] ?? ''), $ip)) {
            return new Recusa('Acesso não permitido deste endereço.');
        }
        $conexao->executar(
            'UPDATE C007 SET C007_Ultimo_Acesso = NOW() WHERE C007_Id = ' . (int) $usuario['C007_Id']
        );
        return new self(
            (int) $ligacao['C019_C004_Id'],
            (int) $usuario['C007_Id'],
            (int) $ligacao['C019_C021_Id'],
            0,
        );
    }

    /**
     * A primeira ligação com empresa ativa. Se alguma ordem de ligação é maior que zero,
     * vale essa ordem e depois o id da empresa. Senão, a ordem da empresa e depois o id.
     *
     * @param list<array<string, mixed>> $ligacoes
     * @return array<string, mixed>|null
     */
    private static function primeiraLigacao(array $ligacoes): ?array
    {
        $ativas = array();
        foreach ($ligacoes as $ligacao) {
            if ((string) ($ligacao['C004_Flag_Ativo'] ?? '') !== 'S') {
                continue;
            }
            if ((int) ($ligacao['C019_C004_Id'] ?? 0) <= 0) {
                continue;
            }
            $ativas[] = $ligacao;
        }
        if ($ativas === array()) {
            return null;
        }
        $pelaLigacao = false;
        foreach ($ativas as $ligacao) {
            if ((int) ($ligacao['C019_Ordem_Empresa'] ?? 0) > 0) {
                $pelaLigacao = true;
                break;
            }
        }
        usort($ativas, static function (array $a, array $b) use ($pelaLigacao): int {
            $chave = $pelaLigacao ? 'C019_Ordem_Empresa' : 'C004_Ordem_Empresa';
            $ordem = ((int) ($a[$chave] ?? 0)) <=> ((int) ($b[$chave] ?? 0));
            if ($ordem !== 0) {
                return $ordem;
            }
            return ((int) ($a['C004_Id'] ?? 0)) <=> ((int) ($b['C004_Id'] ?? 0));
        });
        return $ativas[0];
    }

    /**
     * A faixa vazia não trava. Com faixa, vale o mesmo critério do login atual:
     * o IP informado sem o último octeto precisa aparecer na faixa.
     */
    private static function ipPermitido(string $faixa, string $ip): bool
    {
        if (trim($faixa) === '') {
            return true;
        }
        $corte = strrpos($ip, '.');
        $origem = $corte === false ? $ip : substr($ip, 0, $corte);
        if ($origem === '') {
            return false;
        }
        $posicao = strpos(' ' . $faixa, $origem);
        return $posicao !== false && $posicao > 0;
    }

    private static function senhaConfere(string $informada, string $armazenada): bool
    {
        if ($informada === '' || $armazenada === '') {
            return false;
        }
        $info = password_get_info($armazenada);
        if (!empty($info['algo'])) {
            return password_verify($informada, $armazenada);
        }
        return hash_equals($armazenada, base64_encode($informada));
    }

    /** @param array<string, mixed> $sessao o $_SESSION do Hardness */
    public static function doLegado(array $sessao): self
    {
        return new self(
            (int) ($sessao['Empresa_Atual'] ?? 0),
            (int) ($sessao['Usuario_Atual'] ?? 0),
            (int) ($sessao['Perfil_Usuario'] ?? 0),
            (int) ($sessao['nivelAlcadaUsuarioSistema'] ?? 0),
        );
    }

    public function temEmpresa(): bool
    {
        return $this->empresa > 0;
    }
}
