<?php

// A configuração da empresa (C031) liga ou desliga uma tela, como as abas de emergência do S.R.M.
// (srm001/tab.php:132-150): desligada, a aba que aponta para ela some e a rota dela responde 404.

namespace {
    if (PHP_SAPI !== 'cli') {
        exit(1);
    }

    require_once dirname(__DIR__) . '/autoload.php';
    require_once __DIR__ . '/apoio/teste-de-tela.php';
}

// A tela com a aba que aponta para a outra.
namespace Fx\Prog\Tst\Tst030 {

    use Fx\Framework\Construtor\Grade as ConstrutorGrade;
    use Fx\Framework\Contexto;
    use Fx\Framework\Definicao;
    use Fx\Framework\Tela\Base;
    use Fx\Framework\Tela\Parte;

    final class Tela extends Base
    {
        public function permissao(): ?int
        {
            return 30;
        }

        public function titulo(): string
        {
            return 'Principal';
        }

        public function abasDaLista(): array
        {
            return array('outra' => array('rotulo' => 'Outra', 'tela' => 'tst/tst031'));
        }
    }

    final class Grade implements Parte
    {
        public function definicao(Contexto $contexto): Definicao
        {
            return ConstrutorGrade::de('X030')->coluna('X030_Id', 'Código', array('chavePrimaria' => true))->definicao();
        }
    }
}

// A tela que a configuração liga.
namespace Fx\Prog\Tst\Tst031 {

    use Fx\Framework\Construtor\Grade as ConstrutorGrade;
    use Fx\Framework\Contexto;
    use Fx\Framework\Definicao;
    use Fx\Framework\Tela\Base;
    use Fx\Framework\Tela\Parte;

    final class Tela extends Base
    {
        public function permissao(): ?int
        {
            return 31;
        }

        public function titulo(): string
        {
            return 'Outra';
        }

        public function ligada(Contexto $contexto): bool
        {
            return $contexto->configuracao('ligarOutra') === 'S';
        }
    }

    final class Grade implements Parte
    {
        public function definicao(Contexto $contexto): Definicao
        {
            return ConstrutorGrade::de('X031')->coluna('X031_Id', 'Código', array('chavePrimaria' => true))->definicao();
        }
    }
}

namespace {

    use Fx\Framework\Formulario\Busca;

    $ligada = array('C031' => array('ligarOutra' => 'S'));

    [, $lista] = pedirJson('tst', 'tst030', '', 'pagina=1', permissoes: array(30, 31), banco: new BancoFalso(), hardness: $ligada);
    exigir(array_column($lista['abas'] ?? array(), 'rota', 'id') === array('outra' => '/fx/tst/tst031/'), 'ligada, a aba aparece: ' . json_encode($lista['abas'] ?? null));
    [, $lista] = pedirJson('tst', 'tst030', '', 'pagina=1', permissoes: array(30, 31), banco: new BancoFalso());
    exigir(array_column($lista['abas'] ?? array(), 'rotulo') === array('Principal'), 'desligada, a aba some: ' . json_encode($lista['abas'] ?? null));

    [$status] = pedirJson('tst', 'tst031', '', 'pagina=1', permissoes: array(31), banco: new BancoFalso(), hardness: $ligada);
    exigir($status === 200, 'ligada, a tela abre: ' . $status);
    [$status] = pedirJson('tst', 'tst031', '', 'pagina=1', permissoes: array(31), banco: new BancoFalso());
    exigir($status === 404, 'desligada, a tela nao existe: ' . $status);
    [$status] = pedirJson('tst', 'tst031', '', 'pagina=1', permissoes: array(), banco: new BancoFalso());
    exigir($status === 403, 'sem a C029 continua 403: ' . $status);

    echo "ok\n";
}
