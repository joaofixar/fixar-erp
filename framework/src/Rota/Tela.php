<?php

namespace Fx\Framework\Rota;

use Fx\Framework\Arquivo\Armazenador;
use Fx\Framework\Banco\Conexao;
use Fx\Framework\Consulta;
use Fx\Framework\Contexto;
use Fx\Framework\Pilha;
use Fx\Framework\Servico\Entrega;
use Fx\Framework\Servico\Json;
use Fx\Framework\Tela\Base;

/**
 * /fx/{modulo}/{tela}/: acha a tela em backend/prog/{modulo}/{tela}/ e entrega ao serviço.
 * Não conhece nenhuma tela.
 *
 * O mesmo endereço responde de dois jeitos (docs/adr/0020). Com $formato 'json', os dados da tela
 * (Servico\Json), e 401 no lugar do desvio para o login: quem pede dado não pode receber a página
 * de login como resposta. Sem $formato, o nó em que o desktop novo monta a tela (a janela do
 * Hardness que abre /fx/ pelo menu recebe só isso).
 */
final class Tela
{
    public const SEM_PERMISSAO = Base::SEM_PERMISSAO;
    public const SEM_SESSAO = 'A sessão terminou. Entre de novo para continuar.';
    public const TIPO_JSON = 'application/json; charset=utf-8';
    public const TIPO_CSV = 'text/csv; charset=utf-8';

    public static function atender(
        bool $temEmpresa,
        ?Conexao $banco = null,
        string $caminho = '',
        string $query = '',
        array $post = array(),
        array $permissoes = array(),
        string $modulo = '',
        string $tela = '',
        string $diretorioPilha = '',
        int $perfil = 0,
        int $usuario = 0,
        // C031, empresaAtual e usuarioAtual da sessão; e o ip da auditoria.
        array $hardness = array(),
        string $formato = '',
        bool $envio = false,
        // Os arquivos enviados, pelo id do campo, já conferidos pelo PHP.
        array $arquivos = array(),
        // A pasta da pessoa para os arquivos que os comandos devolvem (Servico\Entrega).
        string $diretorioEntregas = '',
        // A pasta de dados da base (dados_usuarios/{base}), onde ficam os arquivos dos registros.
        string $diretorioDados = '',
        // O bucket privado do ERP (Arquivo\R2 pelas FX_R2_*); null sem ele.
        ?Armazenador $armazenador = null,
    ): array {
        $json = $formato === 'json';
        if (!$temEmpresa) {
            return $json ? self::dados(Json::erro(401, self::SEM_SESSAO)) : self::pagina(302, '', '/login');
        }
        $classe = self::classe($modulo, $tela);
        if ($classe === null) {
            return $json ? self::dados(Json::erro(404, 'Tela não encontrada.')) : self::pagina(404, '');
        }
        /** @var Base $instancia */
        $instancia = new $classe();
        $contexto = new Contexto(
            camadas: self::camadas($diretorioPilha, $perfil, $usuario),
            banco: $banco,
            permissoes: $permissoes,
            empresa: (int) ($hardness['empresaAtual'] ?? 0),
            usuario: $usuario > 0 ? $usuario : (int) ($hardness['usuarioAtual'] ?? 0),
            perfil: $perfil,
            configuracoes: is_array($hardness['C031'] ?? null) ? $hardness['C031'] : array(),
            ip: (string) ($hardness['ip'] ?? ''),
            dados: $diretorioDados,
            entregas: $diretorioEntregas,
            alcada: (int) ($hardness['nivelAlcada'] ?? 0),
            armazenador: $armazenador,
        );
        // A conexão é só deste pedido (Banco\Configuracao): o limite não passa para outra tela.
        if ($instancia->tempoLimite() > 0) {
            $banco?->executar('SET SESSION max_statement_time = ' . $instancia->tempoLimite());
        }
        $caminhoLimpo = trim($caminho, '/');
        // O arquivo de um comando sai uma vez, com o próprio tipo; a chave só vale na pasta da pessoa.
        if (preg_match('#(?:^|/)arquivo/([a-f0-9]{32})$#', $caminhoLimpo, $entrega) === 1) {
            return self::entrega($instancia, $contexto, $entrega[1]);
        }
        // csv e pdf são arquivo, não JSON. Na lista filha, a tela é a mesma Filha que Json::filha monta.
        $telaDoArquivo = $instancia;
        if (preg_match('#^filha/([^/]+)/([^/]+)/(csv|pdf)$#', $caminhoLimpo, $daFilha) === 1) {
            $resolvida = Json::filhaDoArquivo($instancia, $contexto, $daFilha[1], rawurldecode($daFilha[2]));
            if (is_array($resolvida)) {
                return array(
                    'status' => $resolvida['status'],
                    'destino' => '',
                    'corpo' => $resolvida['corpo'],
                    'tipo' => $daFilha[3] === 'csv' ? self::TIPO_CSV : 'text/plain; charset=utf-8',
                );
            }
            $telaDoArquivo = $resolvida;
            $caminhoLimpo = $daFilha[3];
        }
        // O CSV é arquivo, não JSON: sai com o próprio tipo, peça ou não o formato json.
        if ($caminhoLimpo === 'csv' || preg_match('#^lista/([^/]+)/csv$#', $caminhoLimpo, $aba) === 1) {
            $csv = Json::csv($telaDoArquivo, $contexto, $query, $aba[1] ?? '');
            return array('status' => $csv['status'], 'destino' => '', 'corpo' => $csv['corpo'], 'tipo' => self::TIPO_CSV);
        }
        if ($caminhoLimpo === 'pdf' || preg_match('#^lista/([^/]+)/pdf$#', $caminhoLimpo, $aba) === 1) {
            $pdf = Json::pdf($telaDoArquivo, $contexto, $query, $aba[1] ?? '');
            if ($pdf['status'] !== 200) {
                return array('status' => $pdf['status'], 'destino' => '', 'corpo' => $pdf['corpo'], 'tipo' => 'text/plain; charset=utf-8');
            }
            return array('status' => 200, 'destino' => '', 'corpo' => $pdf['corpo'], 'tipo' => 'application/pdf', 'disposicao' => Entrega::disposicao($pdf['titulo'] . '.pdf', 'application/pdf'));
        }
        if ($json) {
            return self::dados(Json::atender($instancia, $contexto, $caminhoLimpo, $query, $post, $envio, $arquivos));
        }
        return self::pagina(200, self::noDoReact($instancia, $contexto, $caminhoLimpo, $query));
    }

    /** Fx\Prog\{Modulo}\{Tela}\Tela, se existir e for uma tela. */
    public static function classe(string $modulo, string $tela): ?string
    {
        if (preg_match('/^[a-z][a-z0-9]*$/', $modulo) !== 1 || preg_match('/^[a-z][a-z0-9]*$/', $tela) !== 1) {
            return null;
        }
        $classe = 'Fx\\Prog\\' . ucfirst($modulo) . '\\' . ucfirst($tela) . '\\Tela';
        return class_exists($classe) && is_subclass_of($classe, Base::class) ? $classe : null;
    }

    private static function identificador(string $valor): string
    {
        return preg_match('/^[A-Za-z0-9_-]{1,80}$/', $valor) === 1 ? $valor : '';
    }

    private static function camadas(string $diretorio, int $perfil, int $usuario): array
    {
        if ($diretorio === '' || !is_dir($diretorio)) {
            return array();
        }
        return Pilha::doDiretorio($diretorio, $perfil, $usuario);
    }

    private static function entrega(Base $tela, Contexto $contexto, string $chave): array
    {
        $permissao = $tela->permissao();
        if ($permissao !== null && !$contexto->pode($permissao)) {
            return self::pagina(403, Json::SEM_ACESSO);
        }
        foreach ($tela->tambemExige() as $outra) {
            if (!$contexto->pode($outra)) {
                return self::pagina(403, Json::SEM_ACESSO);
            }
        }
        $uma = $tela->ouExige();
        if ($uma !== array()) {
            $tem = false;
            foreach ($uma as $outra) {
                if ($contexto->pode($outra)) {
                    $tem = true;
                    break;
                }
            }
            if (!$tem) {
                return self::pagina(403, Json::SEM_ACESSO);
            }
        }
        $arquivo = Entrega::tirar($contexto->entregas, $chave);
        if ($arquivo === null) {
            return self::pagina(404, 'O arquivo não existe mais. Peça de novo.');
        }
        return array(
            'status' => 200,
            'destino' => '',
            'corpo' => $arquivo['conteudo'],
            'tipo' => $arquivo['tipo'],
            'disposicao' => Entrega::disposicao($arquivo['nome'], $arquivo['tipo']),
        );
    }

    private static function pagina(int $status, string $corpo, string $destino = ''): array
    {
        return array('status' => $status, 'destino' => $destino, 'corpo' => $corpo);
    }

    /**
     * @param array{status: int, dados: array} $resposta
     */
    private static function dados(array $resposta): array
    {
        $corpo = json_encode($resposta['dados'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        return array(
            'status' => $resposta['status'],
            'destino' => '',
            'corpo' => $corpo === false ? '{"erro":"Resposta ilegível."}' : $corpo,
            'tipo' => self::TIPO_JSON,
        );
    }

    /**
     * O nó em que o desktop monta a tela (frontend/src/telas.tsx). ficha/?acaoId= abre o registro
     * em aba própria; sem acaoId é a inclusão. A tela com registro (Base::registro) abre nele.
     */
    private static function noDoReact(Base $tela, Contexto $contexto, string $caminho, string $query): string
    {
        $atributos = ' data-fx-tela="' . htmlspecialchars($tela->rota(), ENT_QUOTES) . '"';
        $registro = $tela->registro($contexto);
        if ($tela->desenho() === 'livre') {
            // O desenho livre de um registro só (a janela do usuário) recebe a chave dele.
            $doRegistro = $registro === null ? '' : ' data-fx-ficha="' . htmlspecialchars(self::identificador($registro), ENT_QUOTES) . '"';
            return '<div' . $atributos . ' data-fx-livre=""' . $doRegistro . '></div>';
        }
        if ($registro !== null) {
            // A tela do registro da sessão abre só nele, sem lista, seja qual for o acaoId.
            $atributos .= ' data-fx-ficha="' . htmlspecialchars(self::identificador($registro), ENT_QUOTES) . '"';
        } elseif ($caminho === 'ficha' || str_starts_with($caminho, 'ficha/')) {
            $atributos .= ' data-fx-ficha="' . htmlspecialchars(self::identificador(Consulta::valor($query, 'acaoId')), ENT_QUOTES) . '"';
        }
        return '<div' . $atributos . '></div>';
    }
}
