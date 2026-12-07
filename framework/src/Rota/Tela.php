<?php

namespace Fx\Framework\Rota;

use Fx\Framework\Banco\Conexao;
use Fx\Framework\Consulta;
use Fx\Framework\Contexto;
use Fx\Framework\Pilha;
use Fx\Framework\Servico\Entrega;
use Fx\Framework\Servico\Grade;
use Fx\Framework\Servico\Gravacao;
use Fx\Framework\Servico\Json;
use Fx\Framework\Tela\Base;

/**
 * /fx/{modulo}/{tela}/[form/]: acha a tela em backend/prog/{modulo}/{tela}/ e entrega ao serviço.
 * Não conhece nenhuma tela.
 *
 * O mesmo endereço responde de dois jeitos (docs/adr/0020). Sem $formato, o HTML que a janela do
 * Hardness recebe; para a tela de desenho 'react', esse HTML é só o nó em que o desktop novo a
 * monta. Com $formato 'json', os dados da tela (Servico\Json), e 401 no lugar do desvio para o
 * login: quem pede dado não pode receber a página de login como resposta.
 */
final class Tela
{
    public const SEM_PERMISSAO = Base::SEM_PERMISSAO;
    public const SEM_SESSAO = 'A sessão terminou. Entre de novo para continuar.';
    public const TIPO_JSON = 'application/json; charset=utf-8';
    public const TIPO_CSV = 'text/csv; charset=utf-8';

    public static function atender(
        bool $temEmpresa,
        ?string $raiz = null,
        ?Conexao $banco = null,
        string $caminho = '',
        string $query = '',
        array $post = array(),
        bool $gravar = false,
        ?array $arquivo = null,
        string $diretorioArquivo = '',
        array $permissoes = array(),
        ?string $preCadastro = null,
        string $divId = '',
        string $divPai = '',
        string $modulo = 'cad',
        string $tela = 'cad007',
        string $arquivoFiltro = '',
        string $diretorioPilha = '',
        int $perfil = 0,
        int $usuario = 0,
        // O que o legado lê do $g: C031, empresaAtual, usuarioAtual; e o ip da auditoria.
        array $hardness = array(),
        string $formato = '',
        bool $envio = false,
        // Os arquivos enviados aos comandos JSON, pelo id do campo, já conferidos pelo PHP.
        array $arquivos = array(),
        // A pasta da pessoa para os arquivos que os comandos devolvem (Servico\Entrega).
        string $diretorioEntregas = '',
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
            preCadastro: $preCadastro,
            empresa: (int) ($hardness['empresaAtual'] ?? 0),
            usuario: $usuario > 0 ? $usuario : (int) ($hardness['usuarioAtual'] ?? 0),
            perfil: $perfil,
            configuracoes: is_array($hardness['C031'] ?? null) ? $hardness['C031'] : array(),
            ip: (string) ($hardness['ip'] ?? ''),
            raiz: $raiz,
            entregas: $diretorioEntregas,
        );
        $caminhoLimpo = trim($caminho, '/');
        // O arquivo de um comando sai uma vez, com o próprio tipo; a chave só vale na pasta da pessoa.
        if (preg_match('#(?:^|/)arquivo/([a-f0-9]{32})$#', $caminhoLimpo, $entrega) === 1) {
            return self::entrega($instancia, $contexto, $entrega[1]);
        }
        // O CSV é arquivo, não JSON: sai com o próprio tipo, peça ou não o formato json.
        if ($caminhoLimpo === 'csv' || preg_match('#^lista/([^/]+)/csv$#', $caminhoLimpo, $aba) === 1) {
            $csv = Json::csv($instancia, $contexto, $query, $aba[1] ?? '');
            return array('status' => $csv['status'], 'destino' => '', 'corpo' => $csv['corpo'], 'tipo' => self::TIPO_CSV);
        }
        if ($json) {
            return self::dados(Json::atender($instancia, $contexto, $caminhoLimpo, $query, $post, $envio, $arquivos));
        }
        if (in_array($instancia->desenho(), array('react', 'livre'), true)) {
            return self::pagina(200, self::noDoReact($instancia, $caminhoLimpo, $query));
        }
        if ($caminhoLimpo === 'form' || str_starts_with($caminhoLimpo, 'form/')) {
            $definicao = $instancia->formulario($contexto);
            if ($definicao === null) {
                return self::pagina(404, '');
            }
            return self::pagina(200, Gravacao::atender(
                $instancia,
                $definicao,
                $contexto,
                $query,
                $post,
                $gravar,
                $arquivo,
                $diretorioArquivo,
                $divPai !== '' ? $divPai : $divId,
            ));
        }
        $definicao = $instancia->grade($contexto);
        if ($definicao === null) {
            return self::pagina(404, '');
        }
        return self::pagina(200, Grade::abrir($instancia, $definicao, $contexto, $query, $divId, $arquivoFiltro));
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

    public static function filtro(string $query, array $definidos): array
    {
        return Consulta::filtro($query, $definidos);
    }

    public static function consulta(string $query, string $chave): string
    {
        return Consulta::valor($query, $chave);
    }

    public static function identificador(string $valor): string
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
     * em aba própria; sem acaoId é a inclusão.
     */
    private static function noDoReact(Base $tela, string $caminho, string $query): string
    {
        $atributos = ' data-fx-tela="' . htmlspecialchars($tela->rota(), ENT_QUOTES) . '"';
        if ($tela->desenho() === 'livre') {
            return '<div' . $atributos . ' data-fx-livre=""></div>';
        }
        if ($caminho === 'ficha' || str_starts_with($caminho, 'ficha/')) {
            $atributos .= ' data-fx-ficha="' . htmlspecialchars(self::identificador(Consulta::valor($query, 'acaoId')), ENT_QUOTES) . '"';
        }
        return '<div' . $atributos . '></div>';
    }
}
