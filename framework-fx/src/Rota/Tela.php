<?php

namespace Fx\Framework\Rota;

use Fx\Framework\Banco\Conexao;
use Fx\Framework\Consulta;
use Fx\Framework\Contexto;
use Fx\Framework\Pilha;
use Fx\Framework\Servico\Grade;
use Fx\Framework\Servico\Gravacao;
use Fx\Framework\Tela\Base;

/**
 * /fx/{modulo}/{tela}/[form/]: acha a tela em framework-fx/prog/{modulo}/{tela}/ e entrega ao serviço.
 * Não conhece nenhuma tela.
 */
final class Tela
{
    public const SEM_PERMISSAO = Base::SEM_PERMISSAO;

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
    ): array {
        if (!$temEmpresa) {
            return self::pagina(302, '', '/login');
        }
        $classe = self::classe($modulo, $tela);
        if ($classe === null) {
            return self::pagina(404, '');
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
        );
        $caminhoLimpo = trim($caminho, '/');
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

    private static function pagina(int $status, string $corpo, string $destino = ''): array
    {
        return array('status' => $status, 'destino' => $destino, 'corpo' => $corpo);
    }
}
