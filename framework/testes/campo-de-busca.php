<?php

// Ticket 07: o campo de busca grava o id de um registro de outra tela do framework e mostra o
// nome dele; no filtro da lista, filtra pelo id escolhido.

namespace {
    if (PHP_SAPI !== 'cli') {
        exit(1);
    }

    require_once dirname(__DIR__) . '/autoload.php';
    require_once __DIR__ . '/apoio/teste-de-tela.php';
}

// A tela de destino: a grade dela é a grade de busca.
namespace Fx\Prog\Tst\Tst008 {

    use Fx\Framework\Construtor\Grade as Construtor;
    use Fx\Framework\Contexto;
    use Fx\Framework\Definicao;
    use Fx\Framework\Tela\Base;
    use Fx\Framework\Tela\Parte;

    final class Tela extends Base
    {
        public function permissao(): ?int
        {
            return 8;
        }

        public function titulo(): string
        {
            return 'Clientes';
        }
    }

    final class Grade implements Parte
    {
        public function definicao(Contexto $contexto): Definicao
        {
            return Construtor::de('X008')
                ->coluna('X008_Id', 'Código', array('chavePrimaria' => true))
                ->coluna('X008_Cidade', 'Cidade')
                ->coluna('X008_Nome', 'Nome', array('titulo' => true))
                ->onde("X008_Cliente = 'S'")
                ->filtroObrigatorio()
                ->definicao();
        }
    }
}

// Destino sem coluna 'titulo': o texto é a primeira coluna visível que não é a chave.
namespace Fx\Prog\Tst\Tst009 {

    use Fx\Framework\Construtor\Grade as Construtor;
    use Fx\Framework\Contexto;
    use Fx\Framework\Definicao;
    use Fx\Framework\Tela\Base;
    use Fx\Framework\Tela\Parte;

    final class Tela extends Base
    {
        public function permissao(): ?int
        {
            return 9;
        }

        public function titulo(): string
        {
            return 'Grupos';
        }
    }

    final class Grade implements Parte
    {
        public function definicao(Contexto $contexto): Definicao
        {
            return Construtor::de('X009')
                ->coluna('X009_Id', 'Id', array('chavePrimaria' => true))
                ->coluna('X009_Descricao', 'Descrição')
                ->definicao();
        }
    }
}

// A tela de origem: o pedido com o cliente.
namespace Fx\Prog\Tst\Tst007 {

    use Fx\Framework\Construtor\Formulario as ConstrutorFormulario;
    use Fx\Framework\Construtor\Grade as ConstrutorGrade;
    use Fx\Framework\Contexto;
    use Fx\Framework\Definicao;
    use Fx\Framework\Tela\Base;
    use Fx\Framework\Tela\Parte;

    final class Tela extends Base
    {
        public function permissao(): ?int
        {
            return 5;
        }

        public function titulo(): string
        {
            return 'Pedidos';
        }
    }

    final class Grade implements Parte
    {
        public function definicao(Contexto $contexto): Definicao
        {
            return ConstrutorGrade::de('X007')
                ->coluna('X007_Id', 'Pedido', array('chavePrimaria' => true))
                ->filtroBusca('X007_X008_Id', 'Cliente', 'cad/nada')
                ->filtroBusca('X007_X009_Id', 'Grupo', 'tst/tst009')
                ->definicao();
        }
    }

    final class Formulario implements Parte
    {
        public function definicao(Contexto $contexto): Definicao
        {
            return ConstrutorFormulario::de('X007', 'X007_Id')
                ->busca('X007_X008_Id', 'Cliente', 'tst/tst008')
                ->busca('X007_X009_Id', 'Grupo', '/fx/tst/tst009/')
                ->definicao();
        }
    }
}

namespace {

    use Fx\Framework\Contexto;
    use Fx\Framework\Formulario\Busca;

    $cliente = static fn (string $sql): array => str_contains($sql, "X008_Id = '9'") ? array(array('X008_Id' => '9', 'X008_Cidade' => 'Ijuí', 'X008_Nome' => 'ACME LTDA')) : array();
    $grupo = static fn (string $sql): array => str_contains($sql, "X009_Id = '3'") ? array(array('X009_Id' => '3', 'X009_Descricao' => 'PEÇAS')) : array();
    $banco = static fn (string $id = '1'): BancoFalso => (new BancoFalso(array(), $id))
        ->quando('FROM X008', $cliente)
        ->quando('FROM X009', $grupo)
        ->quando('FROM X007', array(array('X007_Id' => '1', 'X007_X008_Id' => '9', 'X007_X009_Id' => '77')));

    // O texto vem da grade da tela de destino: a chave, o extra dela e a coluna titulo.
    $contexto = new Contexto(banco: $banco());
    exigir(Busca::texto($contexto, 'tst/tst008', '9') === 'ACME LTDA', 'o texto e a coluna titulo do destino');
    $sql = $contexto->banco->ultima('FROM X008');
    exigir(str_contains($sql, "WHERE X008_Cliente = 'S' AND X008_Id = '9'") && str_ends_with($sql, 'LIMIT 0, 1'), 'um registro so, dentro do extra do destino, sem o filtro obrigatorio: ' . $sql);
    exigir(Busca::texto($contexto, '/fx/tst/tst009/', '3') === 'PEÇAS', 'sem titulo vale a primeira coluna visivel');
    exigir(Busca::texto($contexto, 'tst/tst008', "9' OR '1'='1") === null, 'o id entra como literal');
    exigir(Busca::texto($contexto, 'cad/nada', '9') === null && Busca::texto($contexto, '../x', '9') === null, 'rota que nao e tela do framework nao busca');
    exigir(Busca::rota('tst/tst008') === '/fx/tst/tst008/' && Busca::rota('cad/nada') === '', 'a rota sai como o desktop chama');

    // O formulario: o campo diz a rota de destino e traz o texto do que esta gravado.
    [$status, $ficha] = pedirJson('tst', 'tst007', 'form', 'acaoId=1', permissoes: array(5, 8, 9), banco: $banco());
    exigir($status === 200, 'o formulario abre');
    $campos = array_column($ficha['campos'], null, 'id');
    $clienteCampo = $campos['X007_X008_Id'] ?? array();
    exigir(($clienteCampo['tipo'] ?? '') === 'busca' && ($clienteCampo['busca']['rota'] ?? '') === '/fx/tst/tst008/', 'o campo e busca, com a rota de destino');
    exigir(($clienteCampo['valor'] ?? '') === '9' && ($clienteCampo['texto'] ?? '') === 'ACME LTDA', 'grava o id e mostra o nome');
    exigir(($campos['X007_X009_Id']['texto'] ?? '') === '77', 'o id que o destino nao tem aparece como esta');
    [, $ficha] = pedirJson('tst', 'tst007', 'form', permissoes: array(5), banco: $banco());
    exigir(!isset(array_column($ficha['campos'], null, 'id')['X007_X008_Id']['texto']), 'na inclusao o campo vem vazio, sem texto');

    // Gravar: so o id que a tela de destino tem.
    [, $resposta, $gravou] = pedirJson('tst', 'tst007', 'form', post: array('X007_X008_Id' => '9', 'X007_X009_Id' => '3'), envio: true, permissoes: array(5), banco: $banco('4'));
    exigir(($resposta['ok'] ?? false) === true, 'com ids do destino grava: ' . json_encode($resposta));
    exigir(str_contains($gravou->passos[0] ?? '', "(X007_X008_Id, X007_X009_Id) VALUES ('9', '3')"), 'grava os ids: ' . ($gravou->passos[0] ?? ''));
    [, $resposta, $recusou] = pedirJson('tst', 'tst007', 'form', post: array('X007_X008_Id' => '10', 'X007_X009_Id' => ''), envio: true, permissoes: array(5), banco: $banco('4'));
    exigir(($resposta['erros']['X007_X008_Id'] ?? '') === Busca::NAO_ACHADO && $recusou->passos === array(), 'id que o destino nao tem nao grava: ' . json_encode($resposta));

    // O filtro da lista: busca com a rota, e filtra pela igualdade do id.
    $lista = $banco()->quando('FROM X007', array());
    [, $dados] = pedirJson('tst', 'tst007', '', 'X007_X009_Id=3', permissoes: array(5, 9), banco: $lista);
    $filtros = array_column($dados['filtros'], null, 'id');
    exigir(($filtros['X007_X009_Id']['tipo'] ?? '') === 'busca' && ($filtros['X007_X009_Id']['busca']['rota'] ?? '') === '/fx/tst/tst009/', 'o filtro e busca, com a rota');
    exigir(($filtros['X007_X008_Id']['busca']['rota'] ?? null) === '', 'rota que nao existe vai vazia');
    exigir(str_contains($lista->ultima('LIMIT'), "WHERE X007_X009_Id = '3'"), 'filtra pelo id: ' . $lista->ultima('LIMIT'));

    // A lista do destino da o nome da linha, que a busca devolve ao campo de origem.
    [, $destino] = pedirJson('tst', 'tst009', '', permissoes: array(9), banco: (new BancoFalso())->quando('FROM X009', array(array('X009_Id' => '3', 'X009_Descricao' => 'PEÇAS'))));
    exigir(($destino['linhas'][0]['chave'] ?? '') === '3' && ($destino['linhas'][0]['titulo'] ?? '') === 'PEÇAS', 'a linha do destino tem chave e titulo');

    echo "ok\n";
}
