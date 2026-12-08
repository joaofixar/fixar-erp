<?php

// A ficha lê e grava a auxiliar e as tabelas ligadas (docs/adr/0026, ticket 40): leitura por LEFT
// JOIN com a primeira linha, auxiliar por ON DUPLICATE KEY UPDATE, ligada por UPDATE em todas as
// linhas da ligação, só com o que veio; na inclusão, os gatilhos criam as ligadas antes do UPDATE.

namespace {
    if (PHP_SAPI !== 'cli') {
        exit(1);
    }

    require_once dirname(__DIR__) . '/autoload.php';
    require_once __DIR__ . '/apoio/teste-de-tela.php';
}

namespace Fx\Prog\Tst\Tst018 {

    use Fx\Framework\Construtor\Formulario as ConstrutorFormulario;
    use Fx\Framework\Construtor\Grade as ConstrutorGrade;
    use Fx\Framework\Contexto;
    use Fx\Framework\Definicao;
    use Fx\Framework\Tela\Base;
    use Fx\Framework\Tela\Parte;
    use Fx\Framework\Tela\Regras as RegrasBase;

    final class Tela extends Base
    {
        public function permissao(): ?int
        {
            return 18;
        }

        public function titulo(): string
        {
            return 'Produto de teste';
        }
    }

    final class Grade implements Parte
    {
        public function definicao(Contexto $contexto): Definicao
        {
            return ConstrutorGrade::de('X018')
                ->juntar('left join X019 on X019_X018_Id=X018_Id')
                ->coluna('X018_Id', 'Id', array('chavePrimaria' => true))
                ->coluna('X019_Preco', 'Preço', array('colunaEditar' => true))
                ->coluna('X018A_Cor', 'Cor', array('colunaEditar' => true))
                ->coluna('Conta', 'Conta', array('colunaEditar' => true))
                ->definicao();
        }
    }

    final class Formulario implements Parte
    {
        public function definicao(Contexto $contexto): Definicao
        {
            return ConstrutorFormulario::de('X018', 'X018_Id')
                ->ligada('X019', 'X019_X018_Id = {chave}')
                ->ligada('X020', 'X020_X019_Id = X019_Id AND X020_C004_Id = {empresa}')
                ->texto('X018_Nome', 'Nome')
                ->texto('X018A_Cor', 'Cor')
                ->valor('X019_Preco', 'Preço')
                ->texto('X019_Travado', 'Travado', array('readonly' => true))
                ->valor('X020_Saldo', 'Saldo')
                ->texto('X020A_Extra', 'Extra')
                // De nenhuma tabela: a tela mostra, não lê nem grava.
                ->valor('Conta', 'Conta', 2, array('readonly' => true))
                ->campo('divId', 'hidden', '')
                ->definicao();
        }
    }

    final class Regras extends RegrasBase
    {
        public function depoisDeIncluir(Contexto $contexto, string $id): array
        {
            return array("INSERT INTO X019 (X019_X018_Id) VALUES ('{$id}')");
        }

        public function depoisDeAlterar(Contexto $contexto, string $id): array
        {
            return array("UPDATE X018 SET X018_Mudou = 1 WHERE X018_Id = '{$id}'");
        }
    }
}

namespace {

    $semAuditoria = static fn (BancoFalso $banco): array => array_values(array_filter($banco->passos, static fn (string $passo): bool => !str_starts_with($passo, 'INSERT INTO T162')));
    $auditadas = static function (BancoFalso $banco): array {
        $tabelas = array();
        foreach ($banco->passos as $passo) {
            if (str_starts_with($passo, 'INSERT INTO T162') && preg_match("/, '(X0\\d\\dA?)', /", $passo, $tabela) === 1) {
                $tabelas[] = $tabela[1];
            }
        }
        return $tabelas;
    };

    // Leitura: um SELECT com a auxiliar e as ligadas em LEFT JOIN, na ordem, e a primeira linha.
    $banco = (new BancoFalso())->quando('FROM X018 LEFT JOIN', array(array('X018_Nome' => 'A', 'X018A_Cor' => 'AZUL', 'X019_Preco' => '10.50', 'X019_Travado' => 'T', 'X020_Saldo' => '3.00', 'X020A_Extra' => 'E')));
    [$status, $ficha] = pedirJson('tst', 'tst018', 'form', query: 'acaoId=5', permissoes: array(18), banco: $banco);
    $sql = $banco->ultima('FROM X018');
    exigir($status === 200, 'a ficha abre: ' . $status . ' ' . $sql);
    exigir(str_contains($sql, "FROM X018 LEFT JOIN X018A ON X018A_X018_Id = X018_Id LEFT JOIN X019 ON X019_X018_Id = X018_Id LEFT JOIN X020 ON X020_X019_Id = X019_Id AND X020_C004_Id = '3' LEFT JOIN X020A ON X020A_X020_Id = X020_Id WHERE X018_Id = '5' ORDER BY X018A_Id, X019_Id, X020_Id, X020A_Id LIMIT 1"), 'a leitura junta as tabelas na ordem: ' . $sql);
    exigir(!str_contains($sql, 'Conta') && !str_contains($sql, 'divId'), 'campo de nenhuma tabela fica fora do SELECT: ' . $sql);
    $valores = array_column($ficha['campos'] ?? array(), 'valor', 'id');
    exigir($valores['X019_Preco'] === '10,50' && $valores['X018A_Cor'] === 'AZUL' && $valores['X020A_Extra'] === 'E', 'a ficha mostra os valores das outras tabelas: ' . json_encode($valores));

    // Alteração: principal, auxiliar, ligadas na ordem, e depois o gatilho. Só o que veio e não é travado.
    $tudo = array('X018_Nome' => 'b', 'X018A_Cor' => 'verde', 'X019_Preco' => '12,00', 'X019_Travado' => 'X', 'X020_Saldo' => '4,00', 'X020A_Extra' => 'f', 'Conta' => '9');
    [, $resposta, $banco] = pedirJson('tst', 'tst018', 'form', query: 'acaoId=5', post: $tudo, envio: true, permissoes: array(18));
    exigir(($resposta['ok'] ?? null) === true, 'altera: ' . json_encode($resposta));
    exigir($semAuditoria($banco) === array(
        "UPDATE X018 SET X018_Nome = 'B' WHERE X018_Id = '5'",
        "INSERT INTO X018A (X018A_X018_Id, X018A_Cor) VALUES ('5', 'VERDE') ON DUPLICATE KEY UPDATE X018A_Cor = VALUES(X018A_Cor)",
        "UPDATE X018 INNER JOIN X019 ON X019_X018_Id = X018_Id SET X019_Preco = '12.00' WHERE X018_Id = '5'",
        "UPDATE X018 INNER JOIN X019 ON X019_X018_Id = X018_Id INNER JOIN X020 ON X020_X019_Id = X019_Id AND X020_C004_Id = '3' SET X020_Saldo = '4.00' WHERE X018_Id = '5'",
        "INSERT INTO X020A (X020A_X020_Id) SELECT X020_Id FROM X018 INNER JOIN X019 ON X019_X018_Id = X018_Id INNER JOIN X020 ON X020_X019_Id = X019_Id AND X020_C004_Id = '3' LEFT JOIN X020A ON X020A_X020_Id = X020_Id WHERE X018_Id = '5' AND X020A_Id IS NULL",
        "UPDATE X018 INNER JOIN X019 ON X019_X018_Id = X018_Id INNER JOIN X020 ON X020_X019_Id = X019_Id AND X020_C004_Id = '3' INNER JOIN X020A ON X020A_X020_Id = X020_Id SET X020A_Extra = 'F' WHERE X018_Id = '5'",
        "UPDATE X018 SET X018_Mudou = 1 WHERE X018_Id = '5'",
        'COMMIT',
    ), 'a alteracao grava cada tabela na ordem: ' . implode("\n", $semAuditoria($banco)));

    // Auditoria: uma linha por linha alterada de cada tabela, depois do commit.
    $linha = static fn (string $tabela): array => array(array($tabela . '_Id' => '7', $tabela . '_Valor' => 'x'));
    $comLinhas = (new BancoFalso())->quando('SELECT X018A.*', $linha('X018A'))->quando('SELECT * FROM X018A', $linha('X018A'))->quando('SELECT X019.*', $linha('X019'))->quando('SELECT X020.*', $linha('X020'))->quando('SELECT X020A.*', $linha('X020A'));
    [, , $banco] = pedirJson('tst', 'tst018', 'form', query: 'acaoId=5', post: $tudo, envio: true, permissoes: array(18), banco: $comLinhas);
    exigir($auditadas($banco) === array('X018', 'X018A', 'X019', 'X020', 'X020A'), 'a T162 leva cada tabela gravada: ' . json_encode($auditadas($banco)));

    // Inclusão: a principal, a auxiliar só com o preenchido, o gatilho cria a ligada, e só então o UPDATE dela.
    [, $resposta, $banco] = pedirJson('tst', 'tst018', 'form', post: array('X018A_Cor' => '') + $tudo, envio: true, permissoes: array(18), banco: new BancoFalso(array(), '9'));
    $passos = $semAuditoria($banco);
    exigir(($resposta['ok'] ?? null) === true && str_starts_with($passos[0], 'INSERT INTO X018 (X018_Nome)') && $passos[1] === "INSERT INTO X019 (X019_X018_Id) VALUES ('9')" && str_contains($passos[2], 'SET X019_Preco') && end($passos) === 'COMMIT', 'na inclusao o gatilho vem antes das ligadas e a auxiliar vazia nao grava: ' . implode("\n", $passos));

    // Só campo de outra tabela: a principal passa sem mudar nada.
    [, $resposta, $banco] = pedirJson('tst', 'tst018', 'form', query: 'acaoId=5', post: array('X019_Preco' => '1,00'), envio: true, permissoes: array(18));
    exigir(($resposta['ok'] ?? null) === true && $semAuditoria($banco)[0] === "UPDATE X018 SET X018_Id = X018_Id WHERE X018_Id = '5'", 'so a ligada: ' . implode("\n", $banco->passos));

    // Uma tabela falha: nada grava.
    $falha = new BancoFalso();
    $falha->recusar = array('SET X020_Saldo');
    [, $resposta, $banco] = pedirJson('tst', 'tst018', 'form', query: 'acaoId=5', post: $tudo, envio: true, permissoes: array(18), banco: $falha);
    exigir(($resposta['ok'] ?? null) === false && end($banco->passos) === 'ROLLBACK' && !in_array('COMMIT', $banco->passos, true), 'a falha numa ligada desfaz tudo: ' . implode("\n", $banco->passos));

    // A célula: a coluna da ligada e a da auxiliar editam; a de nenhuma tabela, não.
    [, $lista] = pedirJson('tst', 'tst018', permissoes: array(18), banco: (new BancoFalso())->quando('COUNT(*)', array(array('n' => 0))));
    $editaveis = array_keys(array_column(array_filter($lista['colunas'] ?? array(), static fn (array $coluna): bool => isset($coluna['editavel'])), 'editavel', 'id'));
    exigir($editaveis === array('X019_Preco', 'X018A_Cor'), 'editam a ligada e a auxiliar: ' . json_encode($editaveis));
    [, $resposta, $banco] = pedirJson('tst', 'tst018', 'celula', post: array('chave' => '5', 'campo' => 'X019_Preco', 'valor' => '2,00'), envio: true, permissoes: array(18), banco: (new BancoFalso())->quando('SELECT X019_Preco', array(array('X019_Preco' => '2.00'))));
    exigir(($resposta['ok'] ?? null) === true && in_array("UPDATE X018 INNER JOIN X019 ON X019_X018_Id = X018_Id SET X019_Preco = '2.00' WHERE X018_Id = '5'", $banco->passos, true), 'a celula grava a ligada: ' . json_encode($resposta) . implode("\n", $banco->passos));

    echo "ok\n";
}
