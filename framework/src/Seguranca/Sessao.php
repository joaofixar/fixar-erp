<?php

namespace Fx\Framework\Seguranca;

use Fx\Framework\Banco\Conexao;
use Fx\Framework\Literal;

/**
 * A sessão do usuário: empresa, usuário, perfil e alçada, o instante em que abriu e o limite
 * de inatividade. doLegado lê o que a porta do Hardness gravou. entrar abre a sessão de um
 * usuário comum sem chamar código do Hardness (ADR 0021, ADR 0027). trocarEmpresa devolve
 * outra sessão na empresa pedida, com o perfil da ligação.
 */
final readonly class Sessao
{
    /** Segundos sem atividade até a sessão vencer, quando a conta não gravou outro limite. */
    private const LIMITE_PADRAO = 2400;

    private function __construct(
        public int $empresa,
        public int $usuario,
        public int $perfil,
        public int $alcada,
        private int $abertaEm,
        private int $limite,
    ) {
    }

    /**
     * Abre a sessão do usuário comum. A alçada fica zero: a entrada do login atual não grava
     * a alçada numérica que doLegado lê. O instante é unix; a hora sai no fuso do PHP do ERP
     * (America/Fortaleza), o mesmo relógio de date() no login.
     */
    public static function entrar(Conexao $conexao, string $login, string $senha, int $instante, string $ip): self|Recusa
    {
        if ($login === 'root' || substr($login, 0, 5) === 'hard_') {
            return new Recusa('Login ou senha inválidos.');
        }
        $usuarios = $conexao->consultar(
            'SELECT C007_Id, C007_Senha, C007_Ativo, C007_IP_Acesso, C007_Acesso_Hora_Inicio, C007_Acesso_Hora_Fim,'
            . ' C007_Acesso_Dias_Nao_Uteis, C007_D206_Id FROM C007 WHERE C007_Login = '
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
        $quando = (new \DateTimeImmutable('@' . $instante))->setTimezone(new \DateTimeZone('America/Fortaleza'));
        if (!self::diaPermitido($conexao, $usuario, $quando)) {
            return new Recusa('Acesso não permitido neste dia.');
        }
        $hora = $quando->format('H:i:s');
        if (!self::horarioPermitido(
            (string) ($usuario['C007_Acesso_Hora_Inicio'] ?? ''),
            (string) ($usuario['C007_Acesso_Hora_Fim'] ?? ''),
            $hora
        )) {
            return new Recusa('Fora do horário de acesso.');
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
            $instante,
            self::limiteDaConta($usuario),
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
     * Conta com C007_Acesso_Dias_Nao_Uteis = N não entra no sábado, no domingo nem no feriado
     * do calendário dela (D206 ativo, D207 na data do instante). Sem calendário, só o fim de semana.
     *
     * @param array<string, mixed> $usuario
     */
    private static function diaPermitido(Conexao $conexao, array $usuario, \DateTimeImmutable $quando): bool
    {
        if ((string) ($usuario['C007_Acesso_Dias_Nao_Uteis'] ?? '') !== 'N') {
            return true;
        }
        $dia = (int) $quando->format('N');
        if ($dia === 6 || $dia === 7) {
            return false;
        }
        $calendario = (int) ($usuario['C007_D206_Id'] ?? 0);
        if ($calendario <= 0) {
            return true;
        }
        $feriados = $conexao->consultar(
            'SELECT D207_Data FROM D207 LEFT JOIN D206 ON D206_Id = D207_D206_Id WHERE D206_Id = '
            . $calendario
            . " AND D206_Flag_Ativo = 'S' AND D207_Data = "
            . Literal::texto($quando->format('Y-m-d'))
            . ' LIMIT 1'
        );
        return !is_array($feriados) || $feriados === array();
    }

    /**
     * Horário vazio, ou um lado em 00:00:00, não trava. Com os dois lados preenchidos,
     * a hora do instante precisa cair no intervalo, inclusive nas pontas, como o login atual.
     */
    private static function horarioPermitido(string $inicio, string $fim, string $hora): bool
    {
        if ($inicio === '' || $fim === '' || $inicio === '00:00:00' || $fim === '00:00:00') {
            return true;
        }
        return $hora >= $inicio && $hora <= $fim;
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

    /**
     * Lê as quatro chaves que a porta do Hardness gravou. O instante de abertura não vem
     * nessas chaves: o relógio fica em zero e o limite no padrão.
     *
     * @param array<string, mixed> $sessao o $_SESSION do Hardness
     */
    public static function doLegado(array $sessao): self
    {
        return new self(
            (int) ($sessao['Empresa_Atual'] ?? 0),
            (int) ($sessao['Usuario_Atual'] ?? 0),
            (int) ($sessao['Perfil_Usuario'] ?? 0),
            (int) ($sessao['nivelAlcadaUsuarioSistema'] ?? 0),
            0,
            self::LIMITE_PADRAO,
        );
    }

    public function temEmpresa(): bool
    {
        return $this->empresa > 0;
    }

    /**
     * O shell lê tempoDeslogarInatividade da sessão. C007 não tem essa coluna: o valor vem
     * na linha da conta quando foi gravado e é maior que zero. Senão, o padrão.
     *
     * @param array<string, mixed> $usuario
     */
    private static function limiteDaConta(array $usuario): int
    {
        $gravado = (int) ($usuario['tempoDeslogarInatividade'] ?? 0);
        if ($gravado > 0) {
            return $gravado;
        }
        return self::LIMITE_PADRAO;
    }

    /**
     * Ainda dentro do prazo de inatividade. No segundo do limite ainda vale;
     * o segundo seguinte, não. O mesmo corte de verificaUsuarioAtivo (diff > limite).
     */
    public function vigente(int $instante): bool
    {
        return ($instante - $this->abertaEm) <= $this->limite;
    }

    /** Outra sessão, com o mesmo conteúdo e o instante novo. A de origem não muda. */
    public function renovar(int $instante): self
    {
        return new self(
            $this->empresa,
            $this->usuario,
            $this->perfil,
            $this->alcada,
            $instante,
            $this->limite,
        );
    }

    /**
     * Outra sessão na empresa pedida. A rota empresa do legado grava Empresa_Atual e, quando
     * o perfil muda, Perfil_Usuario com o C021 da ligação C019. O instante, o limite e o
     * horário de origem ficam. Sem ligação, a origem não muda.
     */
    public function trocarEmpresa(Conexao $conexao, int $empresa): self|Recusa
    {
        $ligacao = $this->ligacaoComEmpresa($conexao, $empresa);
        if (!is_array($ligacao)) {
            return new Recusa('Você não tem acesso a esta empresa.');
        }
        return new self(
            (int) $ligacao['C019_C004_Id'],
            $this->usuario,
            self::perfilDaLigacao($ligacao),
            $this->alcada,
            $this->abertaEm,
            $this->limite,
        );
    }

    /**
     * A ligação deste usuário com a empresa. A consulta pode trazer as outras ligações;
     * vale a linha cujo id é o pedido. Sem essa linha, não há ligação.
     *
     * @return array<string, mixed>|null
     */
    private function ligacaoComEmpresa(Conexao $conexao, int $empresa): ?array
    {
        if ($empresa <= 0) {
            return null;
        }
        $linhas = $conexao->consultar(
            'SELECT C019_C004_Id, C019_C021_Id, C021_Id FROM C019'
            . ' LEFT JOIN C021 ON C021_Id = C019_C021_Id WHERE C019_C007_Id = ' . $this->usuario
            . ' AND C019_C004_Id = ' . $empresa
        );
        if (!is_array($linhas)) {
            return null;
        }
        foreach ($linhas as $linha) {
            if ((int) ($linha['C019_C004_Id'] ?? 0) === $empresa) {
                return $linha;
            }
        }
        return null;
    }

    /**
     * O perfil que a rota grava: o C021 da ligação. Sem a linha de perfil, o id que a ligação guarda.
     *
     * @param array<string, mixed> $ligacao
     */
    private static function perfilDaLigacao(array $ligacao): int
    {
        $peloPerfil = $ligacao['C021_Id'] ?? null;
        if ($peloPerfil !== null && $peloPerfil !== '') {
            return (int) $peloPerfil;
        }
        return (int) ($ligacao['C019_C021_Id'] ?? 0);
    }
}
