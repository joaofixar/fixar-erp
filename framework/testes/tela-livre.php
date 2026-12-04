<?php

// A tela livre: desenho próprio no desktop novo, sem Grade nem Formulario. O HTML é só o nó em que
// o desktop a monta; os dados vêm por consulta() e comando(), com a C029 da tela.

namespace {
    if (PHP_SAPI !== 'cli') {
        exit(1);
    }

    // A tela de teste estende o framework: o autoload vem antes dela.
    require_once dirname(__DIR__) . '/autoload.php';
    require_once __DIR__ . '/apoio/teste-de-tela.php';
}

namespace Fx\Prog\Tst\Tst005 {

    use Fx\Framework\Contexto;
    use Fx\Framework\Tela\Base;

    final class Tela extends Base
    {
        public function permissao(): ?int
        {
            return 5;
        }

        public function titulo(): string
        {
            return 'Tela livre';
        }

        public function desenho(): string
        {
            return 'livre';
        }

        public function consulta(string $nome, Contexto $contexto, array $dados): ?array
        {
            return $nome === 'eco' ? array('valor' => (string) ($dados['valor'] ?? '')) : null;
        }
    }
}

namespace {

    use Fx\Framework\Rota\Tela as Rota;

    $html = Rota::atender(true, null, new BancoFalso(), permissoes: array(5), modulo: 'tst', tela: 'tst005');
    exigir($html['status'] === 200 && $html['corpo'] === '<div data-fx-tela="/fx/tst/tst005/" data-fx-livre=""></div>', 'o HTML e o no da tela livre: ' . $html['corpo']);

    [$status, $resposta] = pedirJson('tst', 'tst005', 'consulta/eco', 'valor=oi', permissoes: array(5));
    exigir($status === 200 && ($resposta['valor'] ?? '') === 'oi', 'a consulta responde');

    [$status] = pedirJson('tst', 'tst005', 'consulta/eco', 'valor=oi', permissoes: array());
    exigir($status === 403, 'sem a C029 nao le nada');

    [$status] = pedirJson('tst', 'tst005', permissoes: array(5));
    exigir($status === 404, 'a tela livre nao tem lista');
    [$status] = pedirJson('tst', 'tst005', 'form', permissoes: array(5));
    exigir($status === 404, 'nem formulario');

    echo "ok\n";
}
