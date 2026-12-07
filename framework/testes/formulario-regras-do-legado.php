<?php

// Ticket 28: as regras do restricaoIncluirUpdate que o construtor diz (bibliotecas/restricoes.php):
// mais de uma por campo, naoSelecionado, maiorQueZero e o existe:<coluna> (rVerificaFK) ao gravar.

namespace {
    if (PHP_SAPI !== 'cli') {
        exit(1);
    }

    require_once dirname(__DIR__) . '/autoload.php';
    require_once __DIR__ . '/apoio/teste-de-tela.php';
}

namespace Fx\Prog\Tst\Tst010 {

    use Fx\Framework\Construtor\Formulario as Construtor;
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
            return 'Produtos';
        }
    }

    final class Formulario implements Parte
    {
        public function definicao(Contexto $contexto): Definicao
        {
            return Construtor::de('X010', 'X010_Id')
                ->texto('X010_Nome', 'Nome')
                ->texto('X010_X003_Id', 'Grupo')
                ->obrigatorio('X010_X003_Id')
                ->existe('X010_X003_Id', 'X003_Id')
                ->definicao();
        }
    }
}

namespace {

    use Fx\Framework\Construtor\Formulario;
    use Fx\Framework\Formulario\Validacao;

    $campos = Formulario::de('X', 'X_Id')
        ->cnpj('X_Cnpj', 'CNPJ')
        ->obrigatorio('X_Cnpj')
        ->escolha('X_Tipo', 'Tipo', array('0' => 'Nenhum', '7' => 'Sete'))
        ->validar('X_Tipo', 'naoSelecionado')
        ->valor('X_Peso', 'Peso', 3)
        ->validar('X_Peso', 'maiorQueZero')
        ->definicao()
        ->campos;
    exigir($campos['X_Cnpj']['validacao'] === array('naoVazio', 'cnpj'), 'obrigatorio vem antes e nao apaga a regra do tipo: ' . json_encode($campos['X_Cnpj']['validacao']));

    $erros = static fn (array $enviados): array => Validacao::erros($campos, $enviados);
    exigir(($erros(array('X_Cnpj' => '', 'X_Tipo' => '7', 'X_Peso' => '1'))['X_Cnpj'] ?? '') === 'Preencha o campo.', 'o CNPJ obrigatorio recusa o vazio');
    exigir(isset($erros(array('X_Cnpj' => '11.222.333/0001-80', 'X_Tipo' => '7', 'X_Peso' => '1'))['X_Cnpj']), 'e continua conferindo os digitos');
    exigir($erros(array('X_Cnpj' => '11222333000181', 'X_Tipo' => '7', 'X_Peso' => '1,5')) === array(), 'o que passa em todas grava');
    exigir(($erros(array('X_Cnpj' => '11222333000181', 'X_Tipo' => '0', 'X_Peso' => '1'))['X_Tipo'] ?? '') === 'Selecione um valor.', 'naoSelecionado: o 0 e nenhum');
    exigir(($erros(array('X_Cnpj' => '11222333000181', 'X_Tipo' => '', 'X_Peso' => '1'))['X_Tipo'] ?? '') === 'Selecione um valor.', 'naoSelecionado: vazio tambem');
    foreach (array('0', '0,000', '', 'abc', '-1') as $peso) {
        exigir(($erros(array('X_Cnpj' => '11222333000181', 'X_Tipo' => '7', 'X_Peso' => $peso))['X_Peso'] ?? '') === 'Tem que ser um número maior que zero.', "maiorQueZero recusa '{$peso}'");
    }
    exigir(!isset($erros(array('X_Cnpj' => '11222333000181', 'X_Tipo' => '7', 'X_Peso' => '1.234,567'))['X_Peso']), 'maiorQueZero le o numero com milhar e virgula');
    exigir(Validacao::existe(array('validacao' => array('naoVazio', 'existe:D003_Id'))) === 'D003_Id', 'a coluna do existe');
    exigir(Validacao::existe(array('validacao' => 'existe:1; DROP')) === null, 'coluna que nao e identificador nao vale');

    // existe:<coluna>: o id tem de estar na tabela da coluna, conferido ao gravar.
    $banco = static fn (string $id = '4'): BancoFalso => (new BancoFalso(array(), $id))
        ->quando(static fn (string $sql): bool => str_contains($sql, "FROM X003 WHERE X003_Id = '3'"), array(array('X003_Id' => '3')));
    [, $resposta, $gravou] = pedirJson('tst', 'tst010', 'form', post: array('X010_Nome' => 'a', 'X010_X003_Id' => '3'), envio: true, permissoes: array(5), banco: $banco());
    exigir(($resposta['ok'] ?? false) === true && str_contains($gravou->passos[0] ?? '', 'INSERT INTO X010'), 'o id que existe grava: ' . json_encode($resposta));
    exigir(in_array("SELECT X003_Id FROM X003 WHERE X003_Id = '3' LIMIT 1", $gravou->consultas, true), 'confere na tabela da coluna');
    [, $resposta, $recusou] = pedirJson('tst', 'tst010', 'form', post: array('X010_Nome' => 'a', 'X010_X003_Id' => '9'), envio: true, permissoes: array(5), banco: $banco());
    exigir(($resposta['erros']['X010_X003_Id'] ?? '') === 'A entrada (9) não existe na tabela (X003).' && $recusou->passos === array(), 'o id que nao existe nao grava: ' . json_encode($resposta));
    [, $resposta] = pedirJson('tst', 'tst010', 'form', post: array('X010_Nome' => 'a', 'X010_X003_Id' => ''), envio: true, permissoes: array(5), banco: $banco());
    exigir(($resposta['erros']['X010_X003_Id'] ?? '') === 'Preencha o campo.', 'vazio cai no obrigatorio, antes da base');

    [, $ficha] = pedirJson('tst', 'tst010', 'form', permissoes: array(5), banco: $banco());
    exigir((array_column($ficha['campos'], null, 'id')['X010_X003_Id']['obrigatorio'] ?? false) === true, 'o contrato marca obrigatorio com mais de uma regra');

    echo "ok\n";
}
