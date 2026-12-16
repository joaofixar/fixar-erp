<?php

namespace Fx\Framework\Rota;

/**
 * O Ir para do topo da bancada (GET /fx/ir/?q=VEN 174688, ADR 0048). Recebe as entradas do menu
 * que o perfil vê e devolve para onde ir: a tela (e a aba da lista), o registro, a ação do legado,
 * ou os candidatos quando o texto não é um código. Não conhece nenhuma tela: quem acha o registro
 * é $achar, que chama Base::registroDoNumero da tela.
 */
final class Ir
{
    public const DESCONHECIDO = 'Não há tela com o código %s.';
    public const SEM_REGISTRO = '%s %s não existe, ou não está entre os que você vê.';
    public const SEM_NUMERO = 'Esta tela ainda é do sistema antigo e não abre registro pelo número.';
    public const VAZIO = 'Digite o código da tela, e o número para abrir um registro.';
    private const CANDIDATOS = 8;

    /**
     * @param list<array<string, mixed>> $entradas as do perfil (menu.php, fxEntradasDoPerfil), na ordem do menu
     * @param callable(string, string, string): ?string $achar tela 'modulo/tela', número, aba => chave ou null
     * @return array{status: int, dados: array<string, mixed>}
     */
    public static function resolver(array $entradas, string $pedido, callable $achar): array
    {
        $pedido = trim(preg_replace('/\s+/u', ' ', $pedido) ?? $pedido);
        if ($pedido === '') {
            return self::erro(400, self::VAZIO);
        }
        if (preg_match('/^([A-Za-z][A-Za-z0-9_]{1,19})(?: (\S+))?$/', $pedido, $partes) === 1) {
            $codigo = strtoupper($partes[1]);
            $numero = $partes[2] ?? '';
            $achada = self::pelaChave($entradas, $codigo);
            if ($achada !== null) {
                return self::destino($achada[0], $achada[1], $codigo, $numero, $achar);
            }
        }
        $candidatos = self::candidatos($entradas, $pedido);
        if ($candidatos === array()) {
            return self::erro(404, sprintf(self::DESCONHECIDO, strtoupper(strtok($pedido, ' ') ?: $pedido)));
        }
        return array('status' => 200, 'dados' => array('candidatos' => $candidatos));
    }

    /** O nome como a pessoa lê, sem o recuo da fonte (&nbsp;&nbsp;> Certificados). */
    public static function nome(string $nome): string
    {
        return trim(ltrim(trim(html_entity_decode($nome, ENT_QUOTES, 'UTF-8'), " \u{a0}"), '> '));
    }

    /**
     * A entrada do código e a aba que ele abre. O código e os sinônimos da fonte vêm antes do menuId
     * da ação do legado: FIN001 abre o Contas a Receber novo, que o declara, e não o antigo.
     *
     * @return array{0: array<string, mixed>, 1: string}|null
     */
    private static function pelaChave(array $entradas, string $codigo): ?array
    {
        foreach ($entradas as $entrada) {
            if (strtoupper((string) ($entrada['codigo'] ?? '')) === $codigo) {
                return array($entrada, '');
            }
            foreach ((array) ($entrada['codigosDasAbas'] ?? array()) as $daAba => $aba) {
                if (strtoupper((string) $daAba) === $codigo) {
                    return array($entrada, (string) $aba);
                }
            }
            foreach ((array) ($entrada['sinonimos'] ?? array()) as $sinonimo) {
                if (strtoupper((string) $sinonimo) === $codigo) {
                    return array($entrada, '');
                }
            }
        }
        foreach ($entradas as $entrada) {
            if (preg_match("/menuId\\('([A-Za-z0-9_]+)'\\)/", (string) ($entrada['legado'] ?? ''), $menuId) === 1
                && strtoupper($menuId[1]) === $codigo) {
                return array($entrada, '');
            }
        }
        return null;
    }

    private static function destino(array $entrada, string $aba, string $digitado, string $numero, callable $achar): array
    {
        $dados = array(
            'codigo' => (string) ($entrada['codigo'] ?? $digitado),
            'nome' => self::nome((string) $entrada['nome']),
            'grupo' => (string) $entrada['grupo'],
        );
        if (!isset($entrada['tela'])) {
            $dados['acao'] = (string) ($entrada['legado'] ?? '');
            if ($numero !== '') {
                $dados['aviso'] = self::SEM_NUMERO;
            }
            return array('status' => 200, 'dados' => $dados);
        }
        $dados['tela'] = (string) $entrada['tela'];
        $dados['cheia'] = !empty($entrada['cheia']);
        if ($aba !== '') {
            $dados['aba'] = $aba;
        }
        if ($numero === '') {
            return array('status' => 200, 'dados' => $dados);
        }
        $chave = $achar($dados['tela'], $numero, $aba);
        if ($chave === null || $chave === '') {
            return self::erro(404, sprintf(self::SEM_REGISTRO, $digitado, $numero));
        }
        $dados['chave'] = $chave;
        return array('status' => 200, 'dados' => $dados);
    }

    /** As entradas cujo código começa pelo texto, depois as que o têm no nome, sem acento. */
    private static function candidatos(array $entradas, string $pedido): array
    {
        $prefixo = strtoupper($pedido);
        $procurado = self::dobrar($pedido);
        $peloCodigo = array();
        $peloNome = array();
        foreach ($entradas as $entrada) {
            $codigo = (string) ($entrada['codigo'] ?? '');
            $nome = self::nome((string) $entrada['nome']);
            $item = array('codigo' => $codigo, 'nome' => $nome, 'grupo' => (string) $entrada['grupo']);
            if ($codigo !== '' && str_starts_with($codigo, $prefixo)) {
                $peloCodigo[] = $item;
            } elseif (str_contains(self::dobrar($nome), $procurado)) {
                $peloNome[] = $item;
            }
        }
        return array_slice(array_merge($peloCodigo, $peloNome), 0, self::CANDIDATOS);
    }

    private static function dobrar(string $texto): string
    {
        $sem = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $texto);
        return strtolower(str_replace('.', '', $sem === false ? $texto : $sem));
    }

    private static function erro(int $status, string $mensagem): array
    {
        return array('status' => $status, 'dados' => array('erro' => $mensagem));
    }
}
