<?php

namespace Fx\Framework\Seguranca;

use Fx\Framework\Banco\Conexao;
use Fx\Framework\Literal;

/**
 * A sessão do usuário: empresa, usuário, perfil e alçada, o instante em que abriu e o limite
 * de inatividade. doLegado lê o que a porta gravou. entrar abre a sessão de um
 * usuário comum sem chamar código do Hardness (ADR 0021, ADR 0027). Com a empresa informada,
 * entra nela; sem empresa, na primeira ligação ativa. empresas lista as ativas, na mesma ordem,
 * sem abrir sessão. trocarEmpresa devolve outra sessão na empresa pedida, com o perfil da ligação.
 * chaves devolve o que o login atual grava, para a tela do legado ler a mesma empresa, o mesmo
 * usuário e o mesmo perfil.
 */
final readonly class Sessao
{
    /** Segundos sem atividade até a sessão vencer, quando a conta não gravou outro limite. */
    private const LIMITE_PADRAO = 2400;

    /**
     * @param array<string, string> $cadastro nome, cargo, horas e empresa já carregados
     */
    private function __construct(
        public int $empresa,
        public int $usuario,
        public int $perfil,
        public int $alcada,
        private int $abertaEm,
        private int $limite,
        private array $cadastro = array(),
    ) {
    }

    /**
     * Abre a sessão do usuário comum. A alçada fica zero: a entrada do login atual não grava
     * a alçada numérica que doLegado lê. O instante é unix; a hora sai no fuso do PHP do ERP
     * (America/Fortaleza), o mesmo relógio de date() no login. Sem empresa, entra na primeira
     * ligação ativa. Com empresa, só entra se ela estiver nessa lista.
     */
    public static function entrar(
        Conexao $conexao,
        string $login,
        string $senha,
        int $instante,
        string $ip,
        ?int $empresa = null,
    ): self|Recusa {
        $conferido = self::conferido($conexao, $login, $senha, $instante, $ip);
        if ($conferido instanceof Recusa) {
            return $conferido;
        }
        $ligacao = self::ligacaoPedida($conferido['ativas'], $empresa);
        if (!is_array($ligacao)) {
            return new Recusa('Você não tem acesso a esta empresa.');
        }
        $usuario = $conferido['usuario'];
        $conexao->executar(
            'UPDATE C007 SET C007_Ultimo_Acesso = NOW() WHERE C007_Id = ' . (int) $usuario['C007_Id']
        );
        // Com a fonte própria: último acesso nela também, e a senha antiga em base64 vira bcrypt no
        // primeiro login que confere.
        $fonte = Acesso::fonte($conexao);
        if ($fonte !== null) {
            $fonte->entrou($conexao, (int) $usuario['C007_Id'], Senha::ehHash((string) ($usuario['C007_Senha'] ?? '')) ? null : Senha::hash($senha));
        }
        return new self(
            (int) $ligacao['C019_C004_Id'],
            (int) $usuario['C007_Id'],
            (int) $ligacao['C019_C021_Id'],
            0,
            $instante,
            self::limiteDaConta($usuario),
            self::cadastro($usuario, $ligacao),
        );
    }

    /**
     * As empresas ativas, na ordem em que entrar escolheria a primeira. A página pergunta
     * quando há mais de uma. Não abre sessão e não registra o acesso.
     *
     * @return list<array{id: int, nome: string}>|Recusa
     */
    public static function empresas(Conexao $conexao, string $login, string $senha, int $instante, string $ip): array|Recusa
    {
        $conferido = self::conferido($conexao, $login, $senha, $instante, $ip);
        if ($conferido instanceof Recusa) {
            return $conferido;
        }
        $lista = array();
        foreach ($conferido['ativas'] as $ligacao) {
            $id = (int) $ligacao['C019_C004_Id'];
            $nome = trim((string) ($ligacao['C004_Nome_Empresa'] ?? ''));
            $lista[] = array('id' => $id, 'nome' => $nome !== '' ? $nome : (string) $id);
        }
        return $lista;
    }

    /**
     * Senha, empresa, dia, horário, IP, ausente e dispositivo. A mesma ordem de entrar, sem gravar o acesso.
     *
     * @return array{usuario: array<string, mixed>, ativas: list<array<string, mixed>>}|Recusa
     */
    private static function conferido(Conexao $conexao, string $login, string $senha, int $instante, string $ip): array|Recusa
    {
        if ($login === 'root' || substr($login, 0, 5) === 'hard_') {
            return new Recusa('Login ou senha inválidos.');
        }
        $fonte = Acesso::fonte($conexao);
        if ($fonte !== null) {
            $usuario = $fonte->conta($conexao, $login);
        } else {
            $usuarios = $conexao->consultar(
                'SELECT C007_Id, C007_Senha, C007_Ativo, C007_IP_Acesso, C007_Acesso_Hora_Inicio, C007_Acesso_Hora_Fim,'
                . ' C007_Acesso_Dias_Nao_Uteis, C007_D206_Id, C007_Nome, C007_Primeiro_Nome, C007_Flag_Vendedor,'
                . ' C007_Cargo, C007_Usuario_Suporte FROM C007 WHERE C007_Login = '
                . Literal::texto($login) . ' LIMIT 1'
            );
            $usuario = is_array($usuarios) ? ($usuarios[0] ?? null) : null;
        }
        // A conta 63 entra como as outras, com a própria senha; a senha mestre do legado não vale aqui (ADR 0036).
        if (
            !is_array($usuario)
            || (string) ($usuario['C007_Ativo'] ?? '') !== 'S'
            || !Senha::confere($senha, (string) ($usuario['C007_Senha'] ?? ''))
        ) {
            return new Recusa('Login ou senha inválidos.');
        }
        $ligacoes = $fonte !== null ? $fonte->ligacoes($conexao, (int) $usuario['C007_Id']) : $conexao->consultar(
            'SELECT C019_C004_Id, C019_C021_Id, C019_Ordem_Empresa, C004_Id, C004_Ordem_Empresa, C004_Flag_Ativo,'
            . ' C004_Nome_Empresa, C004_Caminho_Sistema, C004_Banco_Configuracao'
            . ' FROM C019 LEFT JOIN C004 ON C004_Id = C019_C004_Id WHERE C019_C007_Id = '
            . (int) $usuario['C007_Id']
        );
        $ativas = self::ativasOrdenadas(is_array($ligacoes) ? $ligacoes : array());
        if ($ativas === array()) {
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
        // Sempre na C007: as tabelas próprias não têm estas marcas, e a ficha do usuário grava nela.
        $marcas = $conexao->consultar('SELECT C007_Flag_Ausente, C007_Dispositivo_Acesso FROM C007 WHERE C007_Id = ?', array((int) $usuario['C007_Id']));
        if (!is_array($marcas) || !isset($marcas[0])) {
            return new Recusa('Não foi possível entrar.');
        }
        if ((string) ($marcas[0]['C007_Flag_Ausente'] ?? '') === 'S') {
            return new Recusa('Usuário marcado como ausente. Fale com a gerência.');
        }
        // 0 todos, 1 desktop, 2 móvel.
        if ((int) ($marcas[0]['C007_Dispositivo_Acesso'] ?? 0) === 2) {
            return new Recusa('Acesso não liberado neste dispositivo. Fale com a gerência.');
        }
        return array('usuario' => $usuario, 'ativas' => $ativas);
    }

    /**
     * A empresa pedida, entre as ativas. Sem pedido, a primeira da ordem.
     *
     * @param list<array<string, mixed>> $ativas
     * @return array<string, mixed>|null
     */
    private static function ligacaoPedida(array $ativas, ?int $empresa): ?array
    {
        if ($empresa === null) {
            return $ativas[0] ?? null;
        }
        foreach ($ativas as $ligacao) {
            if ((int) ($ligacao['C019_C004_Id'] ?? 0) === $empresa) {
                return $ligacao;
            }
        }
        return null;
    }

    /**
     * O que a entrada já carregou do usuário e da empresa, para as chaves do legado.
     *
     * @param array<string, mixed> $usuario
     * @param array<string, mixed> $ligacao
     * @return array<string, string>
     */
    private static function cadastro(array $usuario, array $ligacao): array
    {
        return array(
            'C007_Nome' => (string) ($usuario['C007_Nome'] ?? ''),
            'C007_Primeiro_Nome' => (string) ($usuario['C007_Primeiro_Nome'] ?? ''),
            'C007_Flag_Vendedor' => (string) ($usuario['C007_Flag_Vendedor'] ?? ''),
            'C007_Cargo' => (string) ($usuario['C007_Cargo'] ?? ''),
            'C007_Usuario_Suporte' => (string) ($usuario['C007_Usuario_Suporte'] ?? ''),
            'C007_Acesso_Hora_Inicio' => (string) ($usuario['C007_Acesso_Hora_Inicio'] ?? ''),
            'C007_Acesso_Hora_Fim' => (string) ($usuario['C007_Acesso_Hora_Fim'] ?? ''),
            'C004_Nome_Empresa' => (string) ($ligacao['C004_Nome_Empresa'] ?? ''),
            'C004_Caminho_Sistema' => (string) ($ligacao['C004_Caminho_Sistema'] ?? ''),
            'C004_Banco_Configuracao' => (string) ($ligacao['C004_Banco_Configuracao'] ?? ''),
        );
    }

    /**
     * As ligações com empresa ativa, na ordem da entrada. Se alguma ordem de ligação é maior
     * que zero, vale essa ordem e depois o id da empresa. Senão, a ordem da empresa e depois o id.
     *
     * @param list<array<string, mixed>> $ligacoes
     * @return list<array<string, mixed>>
     */
    private static function ativasOrdenadas(array $ligacoes): array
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
            return array();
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
        return $ativas;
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

    /**
     * A regra de inatividade do Hardness (verificaUsuarioAtivo) nas rotas do fx. Antes elas só
     * liam a sessão: quem trabalhava só nas telas novas não renovava o relógio, e o Hardness
     * derrubava a sessão no pedido seguinte; e a sessão vencida seguia valendo no fx.
     * Vigente: o relógio (Data_Hora_Login) vai para agora e devolve true. Vencida, ou sem
     * relógio: as chaves saem e devolve false, e a rota responde 401 (ou desvia para o login).
     * Sem empresa na sessão não há o que conferir: devolve false sem mexer.
     *
     * @param array<string, mixed> $sessao o $_SESSION do Hardness
     */
    public static function manterNoLegado(array &$sessao, int $instante): bool
    {
        if ((int) ($sessao['Empresa_Atual'] ?? 0) <= 0) {
            return false;
        }
        $aberta = $sessao['Data_Hora_Login'] ?? null;
        $limite = (int) ($sessao['tempoDeslogarInatividade'] ?? 0);
        if ($limite <= 0) {
            $limite = self::LIMITE_PADRAO;
        }
        if (!is_numeric($aberta) || ($instante - (int) $aberta) > $limite) {
            $sessao = array();
            return false;
        }
        $sessao['Data_Hora_Login'] = $instante;
        return true;
    }

    public function temEmpresa(): bool
    {
        return $this->empresa > 0;
    }

    /**
     * As chaves que o login atual grava na entrada, mais nivelAlcadaUsuarioSistema.
     * A alçada numérica não é gravada nessa entrada: sai a da sessão, zero hoje.
     * Banco_Dados no login é o dbDatabase do confUsuario; esta classe não tem essa configuração.
     *
     * @return array<string, string|int|null>
     */
    public function chaves(): array
    {
        $cargo = $this->cadastro['C007_Cargo'] ?? '';
        if ($cargo !== '') {
            $cargo = '  -   (  ' . $cargo . '  )';
        }
        $inicio = $this->cadastro['C007_Acesso_Hora_Inicio'] ?? '';
        $fim = $this->cadastro['C007_Acesso_Hora_Fim'] ?? '';
        if ($inicio === '' || $fim === '') {
            $inicio = null;
            $fim = null;
        }
        $vendedor = $this->cadastro['C007_Flag_Vendedor'] ?? '';
        return array(
            'Modulo_NFe' => 'S',
            'Usuario_Atual' => (string) $this->usuario,
            'Nome_Usuario' => $this->cadastro['C007_Nome'] ?? '',
            'Primeiro_Nome_Usuario' => $this->cadastro['C007_Primeiro_Nome'] ?? '',
            'Alcada_Usuario' => $vendedor,
            'Cargo_Usuario' => $cargo,
            'Perfil_Usuario' => (string) $this->perfil,
            'Empresa_Atual' => (string) $this->empresa,
            'Empresa_Logada' => (string) $this->empresa,
            'Nome_Empresa_Atual' => $this->cadastro['C004_Nome_Empresa'] ?? '',
            'Banco_Dados' => '',
            'sb' => '',
            'nWidth_Padrao' => '',
            'nHeight_Padrao' => '',
            'Pasta_Empresa' => $this->cadastro['C004_Caminho_Sistema'] ?? '',
            'cBd_Configuracao' => $this->cadastro['C004_Banco_Configuracao'] ?? '',
            'Usuario_Suporte' => $this->cadastro['C007_Usuario_Suporte'] ?? '',
            'User_Suport' => '',
            'Usuario_Contador' => '',
            'Empresa_Usuaria' => '',
            'Data_Hora_Login' => $this->abertaEm,
            'Cliente_Atual' => null,
            'Cliente_Atual_Contato' => null,
            'Usuario_Alcada' => $vendedor,
            'Acesso_Hora_Inicio' => $inicio,
            'Acesso_Hora_Fim' => $fim,
            'URL_Historico' => '',
            'URL_Tipo_Historico' => '',
            'URL_Descricao_Historico' => '',
            'URL_Entidade_Principal' => '',
            'Pagina_Monta_Consulta' => '',
            'Chave_Pagina_Monta_Consulta' => '',
            'PaginaQueIniciou' => '',
            'nivelAlcadaUsuarioSistema' => $this->alcada,
        );
    }

    /**
     * Copia as chaves do login para a sessão do Hardness. O nome do banco vem de quem conecta:
     * esta classe não o tem. O limite de inatividade fica na chave que o shell lê.
     *
     * @param array<string, mixed> $sessao
     */
    public function gravarNa(array &$sessao, string $banco): void
    {
        foreach ($this->chaves() as $chave => $valor) {
            $sessao[$chave] = $valor;
        }
        if ($banco !== '') {
            $sessao['Banco_Dados'] = $banco;
        }
        $sessao['tempoDeslogarInatividade'] = $this->limite;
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
            $this->cadastro,
        );
    }

    /**
     * Outra sessão na empresa pedida. A rota empresa do legado grava Empresa_Atual e, quando
     * o perfil muda, Perfil_Usuario com o C021 da ligação C019. Nome, pasta e banco passam
     * a ser os dessa empresa. O instante, o limite e o horário de origem ficam. Sem ligação,
     * a origem não muda.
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
            $this->cadastroDaEmpresa($ligacao),
        );
    }

    /**
     * A empresa da ligação substitui nome, pasta e banco. O usuário do cadastro fica.
     *
     * @param array<string, mixed> $ligacao
     * @return array<string, string>
     */
    private function cadastroDaEmpresa(array $ligacao): array
    {
        $cadastro = $this->cadastro;
        $cadastro['C004_Nome_Empresa'] = (string) ($ligacao['C004_Nome_Empresa'] ?? '');
        $cadastro['C004_Caminho_Sistema'] = (string) ($ligacao['C004_Caminho_Sistema'] ?? '');
        $cadastro['C004_Banco_Configuracao'] = (string) ($ligacao['C004_Banco_Configuracao'] ?? '');
        return $cadastro;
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
        $fonte = Acesso::fonte($conexao);
        if ($fonte !== null) {
            foreach ($fonte->ligacoes($conexao, $this->usuario) as $linha) {
                if ((int) ($linha['C019_C004_Id'] ?? 0) === $empresa) {
                    return $linha;
                }
            }
            return null;
        }
        $linhas = $conexao->consultar(
            'SELECT C019_C004_Id, C019_C021_Id, C021_Id, C004_Nome_Empresa, C004_Caminho_Sistema,'
            . ' C004_Banco_Configuracao FROM C019'
            . ' LEFT JOIN C021 ON C021_Id = C019_C021_Id'
            . ' LEFT JOIN C004 ON C004_Id = C019_C004_Id WHERE C019_C007_Id = ' . $this->usuario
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
