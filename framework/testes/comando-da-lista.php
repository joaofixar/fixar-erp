<?php

// O comando da lista: a lista leva os comandos da aba, e a rota confere a C029 do comando e cada
// chave marcada (Regras::pertence) antes de a tela agir.

namespace {
    if (PHP_SAPI !== 'cli') {
        exit(1);
    }

    // A tela de teste estende o framework: o autoload vem antes dela.
    require_once dirname(__DIR__) . '/autoload.php';
    require_once __DIR__ . '/apoio/teste-de-tela.php';
}

namespace Fx\Prog\Tst\Tst003 {

    use Fx\Framework\Construtor\Grade as Construtor;
    use Fx\Framework\Contexto;
    use Fx\Framework\Definicao;
    use Fx\Framework\Tela\Base;
    use Fx\Framework\Tela\Parte;
    use Fx\Framework\Tela\Regras as RegrasBase;

    final class Tela extends Base
    {
        /** @var list<array> o que chegou a comando() */
        public static array $recebidos = array();

        public function permissao(): ?int
        {
            return 5;
        }

        public function titulo(): string
        {
            return 'Lista com comandos';
        }

        public function abasDaLista(): array
        {
            return array('outra' => 'Outra');
        }

        public function gradeDaAba(string $nome, Contexto $contexto): ?Definicao
        {
            return (new Grade())->definicao($contexto);
        }

        public function comandosDaLista(Contexto $contexto, string $aba): array
        {
            if ($aba === 'outra') {
                return array(array('nome' => 'devolver', 'rotulo' => 'Devolver', 'onde' => 'selecao'));
            }
            return array(
                array('nome' => 'marcar', 'rotulo' => 'Marcar', 'onde' => 'selecao', 'perigo' => true),
                array('nome' => 'recalcular', 'rotulo' => 'Recalcular', 'onde' => 'lista', 'permissao' => 9),
            );
        }

        public function comando(string $nome, Contexto $contexto, array $dados): ?array
        {
            self::$recebidos[] = array($nome, $dados);
            return array('ok' => true, 'chave' => '');
        }
    }

    final class Grade implements Parte
    {
        public function definicao(Contexto $contexto): Definicao
        {
            return Construtor::de('X003')->coluna('X003_Id', 'Código', array('chavePrimaria' => true))->definicao();
        }
    }

    final class Regras extends RegrasBase
    {
        // Só as chaves pares são desta tela.
        public function pertence(Contexto $contexto, string $id): bool
        {
            return ctype_digit($id) && (int) $id % 2 === 0;
        }
    }
}

namespace {

    use Fx\Framework\Json\Desenho;
    use Fx\Framework\Servico\Gravacao;
    use Fx\Framework\Servico\Json;
    use Fx\Prog\Tst\Tst003\Tela;

    $banco = (new BancoFalso())->quando('SELECT', array(array('X003_Id' => '2')));
    [$status, $lista] = pedirJson('tst', 'tst003', permissoes: array(5), banco: $banco);
    exigir($status === 200, 'a lista abre');
    exigir(array_column($lista['comandos'] ?? array(), 'onde', 'nome') === array('marcar' => 'selecao', 'recalcular' => 'lista'), 'a lista leva os comandos com onde valem');
    exigir(($lista['comandos'][0]['perigo'] ?? false) === true, 'o comando perigoso se diz perigoso');
    exigir(($lista['comandos'][1]['permitido']['permitido'] ?? true) === false, 'sem a C029 do comando ele vem desabilitado');

    [, $aba] = pedirJson('tst', 'tst003', 'lista/outra', permissoes: array(5), banco: $banco);
    exigir(array_column($aba['comandos'] ?? array(), 'nome') === array('devolver'), 'a aba leva os comandos dela');

    $comandar = static function (string $nome, array $post, array $permissoes = array(5)): array {
        Tela::$recebidos = array();
        [$status, $resposta] = pedirJson('tst', 'tst003', 'comando/' . $nome, post: $post, envio: true, permissoes: $permissoes);
        return array($status, $resposta, Tela::$recebidos);
    };

    [, $resposta, $recebidos] = $comandar('marcar', array('chaves' => array('2', '4', '2')));
    exigir(($resposta['ok'] ?? false) === true && ($recebidos[0][1]['chaves'] ?? null) === array('2', '4'), 'as chaves desta tela chegam ao comando, sem repetir');

    [, $resposta, $recebidos] = $comandar('marcar', array('chaves' => array('2', '3')));
    exigir(($resposta['geral'] ?? '') === Gravacao::FORA_DA_TELA && $recebidos === array(), 'uma chave de fora recusa tudo, antes da tela');

    [, $resposta, $recebidos] = $comandar('marcar', array());
    exigir(($resposta['geral'] ?? '') === Json::SEM_SELECAO && $recebidos === array(), 'sem linha marcada nao chega a tela');

    [, $resposta, $recebidos] = $comandar('marcar', array('chaves' => '2'));
    exigir(($resposta['geral'] ?? '') === Json::SEM_SELECAO && $recebidos === array(), 'chaves que nao sao lista nao chegam a tela');

    [, $resposta, $recebidos] = $comandar('recalcular', array());
    exigir(($resposta['geral'] ?? '') === Desenho::SEM_PERMISSAO_DO_COMANDO && $recebidos === array(), 'sem a C029 do comando nao chega a tela');

    [, $resposta, $recebidos] = $comandar('recalcular', array(), array(5, 9));
    exigir(($resposta['ok'] ?? false) === true && count($recebidos) === 1, 'com a C029 o comando da lista chega a tela');

    [, $resposta, $recebidos] = $comandar('devolver', array('aba' => 'outra', 'chaves' => array('3')));
    exigir(($resposta['geral'] ?? '') === Gravacao::FORA_DA_TELA, 'o comando da aba confere as chaves');

    [$status] = $comandar('marcar', array('chaves' => array('2')), array());
    exigir($status === 403, 'sem a C029 da tela nem o comando abre');

    echo "ok\n";
}
