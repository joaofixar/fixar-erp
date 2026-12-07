<?php

// Ticket 19: os itens do pedido são a lista filha (ticket 23) editada ao lado. Como no legado
// (ven001/form.php:1044, 1203, 1581), cada item grava sozinho depois do cabeçalho; o que muda
// o pedido (o total) roda nas Regras do item, na mesma transação, e a resposta manda a ficha do
// pedido se recarregar.

namespace {
    if (PHP_SAPI !== 'cli') {
        exit(1);
    }

    require_once dirname(__DIR__) . '/autoload.php';
    require_once __DIR__ . '/apoio/teste-de-tela.php';
}

namespace Fx\Prog\Tst\Tst013 {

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
            return 13;
        }

        public function titulo(): string
        {
            return 'Pedidos';
        }

        public function filhas(): array
        {
            return array('itens' => array('rotulo' => 'Itens', 'tela' => 'tst/tst014', 'coluna' => 'X014_X013_Id', 'edicao' => 'aoLado'));
        }
    }

    final class Grade implements Parte
    {
        public function definicao(Contexto $contexto): Definicao
        {
            return ConstrutorGrade::de('X013')->coluna('X013_Id', 'Pedido', array('chavePrimaria' => true))->definicao();
        }
    }

    final class Formulario implements Parte
    {
        public function definicao(Contexto $contexto): Definicao
        {
            return ConstrutorFormulario::de('X013', 'X013_Id')->texto('X013_Total', 'Total', array('readonly' => true))->definicao();
        }
    }
}

namespace Fx\Prog\Tst\Tst014 {

    use Fx\Framework\Construtor\Formulario as ConstrutorFormulario;
    use Fx\Framework\Construtor\Grade as ConstrutorGrade;
    use Fx\Framework\Contexto;
    use Fx\Framework\Definicao;
    use Fx\Framework\Literal;
    use Fx\Framework\Tela\Base;
    use Fx\Framework\Tela\Parte;
    use Fx\Framework\Tela\Regras as Base_;

    final class Tela extends Base
    {
        public function permissao(): ?int
        {
            return 14;
        }

        public function titulo(): string
        {
            return 'Item';
        }

        public function exclui(): bool
        {
            return true;
        }
    }

    final class Grade implements Parte
    {
        public function definicao(Contexto $contexto): Definicao
        {
            return ConstrutorGrade::de('X014')->coluna('X014_Id', 'Item', array('chavePrimaria' => true))->coluna('X014_Valor', 'Valor')->definicao();
        }
    }

    final class Formulario implements Parte
    {
        public function definicao(Contexto $contexto): Definicao
        {
            return ConstrutorFormulario::de('X014', 'X014_Id')->texto('X014_X013_Id', 'Pedido')->texto('X014_Valor', 'Valor')->definicao();
        }
    }

    /** O total do pedido é a soma dos itens: refeito a cada item gravado ou excluído. */
    final class Regras extends Base_
    {
        public function depoisDeIncluir(Contexto $contexto, string $id): array
        {
            return array(self::total('(SELECT X014_X013_Id FROM X014 WHERE X014_Id = ' . Literal::texto($id) . ')'));
        }

        public function depoisDeAlterar(Contexto $contexto, string $id): array
        {
            return $this->depoisDeIncluir($contexto, $id);
        }

        public function depoisDeExcluir(Contexto $contexto, string $id, array $registro): array
        {
            return array(self::total(Literal::texto((string) ($registro['X014_X013_Id'] ?? ''))));
        }

        private static function total(string $pedido): string
        {
            return 'UPDATE X013 SET X013_Total = (SELECT SUM(X014_Valor) FROM X014 WHERE X014_X013_Id = ' . $pedido . ') WHERE X013_Id = ' . $pedido;
        }
    }
}

namespace {

    use Fx\Framework\Servico\Exclusao;

    // Pedido 5 com o item 20.
    $banco = static fn (string $id = '1'): BancoFalso => (new BancoFalso(array(), $id))
        ->quando('FROM X013', array(array('X013_Id' => '5', 'X013_Total' => '10.00')))
        ->quando("AND X014_X013_Id = '5' LIMIT 1", array(array('1' => '1')))
        ->quando('FROM X014', array(array('X014_Id' => '20', 'X014_X013_Id' => '5', 'X014_Valor' => '10.00')));
    $todas = array(13, 14);

    // A ficha do pedido diz que os itens se editam ao lado.
    [, $ficha] = pedirJson('tst', 'tst013', 'form', 'acaoId=5', permissoes: $todas, banco: $banco());
    exigir(($ficha['filhas'][0]['edicao'] ?? '') === 'aoLado' && ($ficha['filhas'][0]['rota'] ?? '') === '/fx/tst/tst013/filha/itens/5/', 'os itens vao ao lado: ' . json_encode($ficha['filhas'] ?? null));

    // Incluir um item grava o item, refaz o total do pedido e pede para recarregar a ficha.
    [, $resposta, $gravou] = pedirJson('tst', 'tst013', 'filha/itens/5/form', post: array('X014_Valor' => '7.50'), envio: true, permissoes: $todas, banco: $banco('21'));
    exigir(($resposta['ok'] ?? false) === true && ($resposta['chave'] ?? '') === '21' && ($resposta['atualizarPai'] ?? false) === true, 'o item grava e o pai se recarrega: ' . json_encode($resposta));
    $insert = $gravou->passos[0] ?? '';
    exigir(str_contains($insert, 'INSERT INTO X014') && str_contains($insert, "'5'"), 'o item leva o pedido: ' . $insert);
    $total = implode("\n", $gravou->passos);
    exigir(str_contains($total, "UPDATE X013 SET X013_Total") && strpos($total, 'UPDATE X013') > strpos($total, 'INSERT INTO X014') && strpos($total, 'UPDATE X013') < strpos($total, 'COMMIT'), 'o total refeito na mesma transacao: ' . $total);

    // A recusa não manda recarregar.
    [, $resposta] = pedirJson('tst', 'tst013', 'filha/itens/5/form', 'acaoId=99', post: array('X014_Valor' => '1'), envio: true, permissoes: $todas, banco: (new BancoFalso())->quando('FROM X013', array(array('X013_Id' => '5'))));
    exigir(($resposta['ok'] ?? true) === false && !isset($resposta['atualizarPai']), 'sem gravar, nada a recarregar: ' . json_encode($resposta));

    // Excluir o item refaz o total pelo pedido da linha apagada, na mesma transação.
    $exclusao = $banco()->quando('information_schema', array());
    [, $resposta, $excluiu] = pedirJson('tst', 'tst013', 'filha/itens/5/comando/' . Exclusao::NOME, post: array('chave' => '20', 'confirmado' => 'S'), envio: true, permissoes: $todas, banco: $exclusao);
    exigir(($resposta['ok'] ?? false) === true && ($resposta['atualizarPai'] ?? false) === true, 'excluiu e o pai se recarrega: ' . json_encode($resposta));
    $passos = implode("\n", $excluiu->passos);
    exigir(str_contains($passos, "DELETE FROM X014 WHERE X014_Id = 20\nUPDATE X013 SET X013_Total = (SELECT SUM(X014_Valor) FROM X014 WHERE X014_X013_Id = '5') WHERE X013_Id = '5'\nCOMMIT"), 'o total depois do DELETE, antes do COMMIT: ' . $passos);

    // A tela que não é filha não manda recarregar pai nenhum.
    [, $resposta] = pedirJson('tst', 'tst014', 'form', post: array('X014_X013_Id' => '5', 'X014_Valor' => '1'), envio: true, permissoes: $todas, banco: $banco('22'));
    exigir(($resposta['ok'] ?? false) === true && !isset($resposta['atualizarPai']), 'fora da filha nao ha pai: ' . json_encode($resposta));

    echo "ok\n";
}
