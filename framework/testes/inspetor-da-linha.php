<?php

// O inspetor da bancada (ADR 0049): GET {rota}inspetor/{chave}/ só responde pelo registro que a
// lista da pessoa mostra (o filtro da grade e Regras::pertence), e devolve o que a tela dá dele.

namespace {
    if (PHP_SAPI !== 'cli') {
        exit(1);
    }

    require_once dirname(__DIR__) . '/autoload.php';
    require_once __DIR__ . '/apoio/teste-de-tela.php';
}

namespace Fx\Prog\Tst\Tst049 {

    use Fx\Framework\Construtor\Grade as Construtor;
    use Fx\Framework\Contexto;
    use Fx\Framework\Definicao;
    use Fx\Framework\Tela\Base;
    use Fx\Framework\Tela\Parte;
    use Fx\Framework\Tela\Regras as RegrasBase;

    final class Tela extends Base
    {
        public function permissao(): ?int
        {
            return 5;
        }

        public function titulo(): string
        {
            return 'Lista com inspetor';
        }

        public function inspetor(Contexto $contexto, string $chave, string $aba): ?array
        {
            return array('cabecalho' => array('titulo' => 'Registro ' . $chave, 'resumo' => array(array('rotulo' => 'Aba', 'valor' => $aba)), 'selos' => array()));
        }
    }

    final class Grade implements Parte
    {
        public function definicao(Contexto $contexto): Definicao
        {
            return Construtor::de('X049')->coluna('X049_Id', 'Código', array('chavePrimaria' => true))->definicao();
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

    $achado = (new BancoFalso())->quando('SELECT', array(array('X049_Id' => '2')));
    [$status, $dados] = pedirJson('tst', 'tst049', 'inspetor/2', permissoes: array(5), banco: $achado);
    exigir($status === 200, 'o registro da lista abre no inspetor: ' . $status);
    exigir(($dados['chave'] ?? '') === '2' && ($dados['cabecalho']['titulo'] ?? '') === 'Registro 2', 'o inspetor traz o que a tela dá do registro');

    [$status] = pedirJson('tst', 'tst049', 'inspetor/2', permissoes: array(5), banco: new BancoFalso());
    exigir($status === 404, 'o registro fora do filtro da grade não abre');

    $impar = (new BancoFalso())->quando('SELECT', array(array('X049_Id' => '3')));
    [$status] = pedirJson('tst', 'tst049', 'inspetor/3', permissoes: array(5), banco: $impar);
    exigir($status === 404, 'o registro que a tela diz não ser dela não abre');

    [$status] = pedirJson('tst', 'tst049', 'inspetor/2', permissoes: array(), banco: $achado);
    exigir($status === 403, 'sem a C029 da tela o inspetor não abre');

    echo "ok\n";
}
