<?php

// A célula editável da grade (docs/adr/0025, ticket 38): a lista diz quais colunas editam, a célula
// grava pelo caminho da ficha só com aquele campo, e o editar todos refaz a consulta no servidor e
// grava tudo ou nada.

namespace {
    if (PHP_SAPI !== 'cli') {
        exit(1);
    }

    // A tela de teste estende o framework: o autoload vem antes dela.
    require_once dirname(__DIR__) . '/autoload.php';
    require_once __DIR__ . '/apoio/teste-de-tela.php';
}

namespace Fx\Prog\Tst\Tst017 {

    use Fx\Framework\Construtor\Formulario as ConstrutorFormulario;
    use Fx\Framework\Construtor\Grade as ConstrutorGrade;
    use Fx\Framework\Contexto;
    use Fx\Framework\Definicao;
    use Fx\Framework\Pedido;
    use Fx\Framework\Tela\Base;
    use Fx\Framework\Tela\Parte;
    use Fx\Framework\Tela\Regras as RegrasBase;

    final class Tela extends Base
    {
        public function permissao(): ?int
        {
            return 17;
        }

        public function titulo(): string
        {
            return 'Alíquotas';
        }

        public function abasDaLista(): array
        {
            // 'ponte' é outra tela: a aba só leva a rota dela.
            return array('outra' => 'Outra', 'ponte' => array('rotulo' => 'Ponte', 'tela' => 'tst/tst017p'));
        }

        public function gradeDaAba(string $nome, Contexto $contexto): ?Definicao
        {
            return (new Grade())->definicao($contexto);
        }
    }

    final class Grade implements Parte
    {
        public function definicao(Contexto $contexto): Definicao
        {
            return ConstrutorGrade::de('X017')
                ->coluna('X017_Id', 'Id', array('chavePrimaria' => true))
                ->coluna('X017_Nome', 'Nome', array('colunaEditar' => true, 'colunaEditarTodos' => true))
                ->coluna('X017_Sigla', 'Sigla', array('colunaEditar' => true))
                ->coluna('X017_Valor', 'Valor', array('colunaCasasDecimais' => 2, 'colunaEditar' => true, 'colunaEditarTodos' => true))
                // Marcada, mas sem campo na ficha: não edita.
                ->coluna('X017_Sem', 'Sem campo', array('colunaEditar' => true))
                ->coluna('X017_Fixo', 'Fixo')
                ->filtro('X017_Nome', 'Nome')
                ->definicao();
        }
    }

    final class Formulario implements Parte
    {
        public function definicao(Contexto $contexto): Definicao
        {
            return ConstrutorFormulario::de('X017', 'X017_Id')
                ->texto('X017_Nome', 'Nome')
                ->texto('X017_Sigla', 'Sigla', array('uppercase' => false))
                ->valor('X017_Valor', 'Valor', 2)
                ->texto('X017_Fixo', 'Fixo')
                // Obrigatório que a grade não mostra: a célula grava sem ele.
                ->texto('X017_Outro', 'Outro')
                ->obrigatorio('X017_Nome')
                ->obrigatorio('X017_Outro')
                ->definicao();
        }
    }

    final class Regras extends RegrasBase
    {
        // As chaves pares são desta tela; a 8 está travada.
        public function pertence(Contexto $contexto, string $id): bool
        {
            return ctype_digit($id) && (int) $id % 2 === 0;
        }

        public function recusa(Contexto $contexto, Pedido $pedido): ?string
        {
            // Não inclui: a célula, que é alteração, edita assim mesmo.
            if ($pedido->acaoId === null || $pedido->acaoId === '') {
                return 'Não inclui.';
            }
            return $pedido->acaoId === '8' ? 'Registro travado.' : null;
        }

        public function erros(Contexto $contexto, Pedido $pedido): array
        {
            $valor = (string) ($pedido->campos['X017_Valor'] ?? '0');
            return (float) str_replace(array('.', ','), array('', '.'), $valor) > 1000 ? array('X017_Valor' => 'Valor alto.') : array();
        }

        public function depoisDeAlterar(Contexto $contexto, string $id): array
        {
            return array("UPDATE X017 SET X017_Mudou = 1 WHERE X017_Id = '{$id}'");
        }
    }
}

namespace Fx\Prog\Tst\Tst017p {

    // O destino da aba 'ponte', com a C029 dele.
    final class Tela extends \Fx\Framework\Tela\Base
    {
        public function permissao(): ?int
        {
            return 170;
        }

        public function titulo(): string
        {
            return 'Ponte';
        }
    }
}

namespace {

    use Fx\Framework\Servico\Edicao;
    use Fx\Framework\Servico\Gravacao;

    $linhas = array(
        array('X017_Id' => '2', 'X017_Nome' => 'A', 'X017_Sigla' => 'a', 'X017_Valor' => '10.00', 'X017_Sem' => '', 'X017_Fixo' => '', 'X017_Outro' => ''),
        array('X017_Id' => '4', 'X017_Nome' => 'B', 'X017_Sigla' => 'b', 'X017_Valor' => '20.00', 'X017_Sem' => '', 'X017_Fixo' => '', 'X017_Outro' => ''),
    );
    $banco = static fn (array $linhas): BancoFalso => (new BancoFalso($linhas))
        ->quando('SELECT X017_Valor FROM X017 WHERE', array(array('X017_Valor' => '12.50')))
        ->quando('COUNT(*)', array(array('n' => count($linhas))));
    $gravou = static fn (BancoFalso $banco): array => array_values(array_filter($banco->passos, static fn (string $passo): bool => !str_starts_with($passo, 'INSERT INTO T162')));
    $auditou = static fn (BancoFalso $banco): int => count(array_filter($banco->passos, static fn (string $passo): bool => str_starts_with($passo, 'INSERT INTO T162')));

    // A lista diz quais colunas editam, com o tipo da ficha.
    [$status, $lista] = pedirJson('tst', 'tst017', permissoes: array(17), banco: $banco($linhas));
    $editaveis = array_column(array_filter($lista['colunas'] ?? array(), static fn (array $coluna): bool => isset($coluna['editavel'])), 'editavel', 'id');
    exigir($status === 200 && array_keys($editaveis) === array('X017_Nome', 'X017_Sigla', 'X017_Valor'), 'so editam as colunas marcadas que sao campo da ficha: ' . json_encode($editaveis));
    exigir($editaveis['X017_Valor'] === array('tipo' => 'valor', 'casas' => 2, 'todos' => true), 'o valor leva as casas e o editar todos: ' . json_encode($editaveis['X017_Valor']));
    exigir($editaveis['X017_Nome'] === array('tipo' => 'texto', 'maiusculas' => true, 'todos' => true), 'o texto leva as maiusculas: ' . json_encode($editaveis['X017_Nome']));
    exigir($editaveis['X017_Sigla'] === array('tipo' => 'texto', 'todos' => false), 'a sigla edita sem o todos e sem maiusculas: ' . json_encode($editaveis['X017_Sigla']));
    [, $aba] = pedirJson('tst', 'tst017', 'lista/outra', permissoes: array(17), banco: $banco($linhas));
    exigir(isset(array_column($aba['colunas'] ?? array(), 'editavel', 'id')['X017_Valor']), 'a aba tambem diz quais colunas editam');

    // A aba de outra tela leva a rota de lá; sem a C029 do destino, some. A lista dela não é daqui.
    [, $comPonte] = pedirJson('tst', 'tst017', permissoes: array(17, 170), banco: $banco($linhas));
    exigir(($comPonte['abas'] ?? array()) === array(array('id' => '', 'rotulo' => 'Alíquotas'), array('id' => 'outra', 'rotulo' => 'Outra'), array('id' => 'ponte', 'rotulo' => 'Ponte', 'rota' => '/fx/tst/tst017p/')), 'a aba ponte leva a rota do destino: ' . json_encode($comPonte['abas'] ?? null));
    exigir(array_column($lista['abas'] ?? array(), 'id') === array('', 'outra'), 'sem a C029 do destino, a aba ponte some: ' . json_encode($lista['abas'] ?? null));
    [$status] = pedirJson('tst', 'tst017', 'lista/ponte', permissoes: array(17, 170), banco: $banco($linhas));
    exigir($status === 404, 'a lista da aba ponte nao se pede aqui: ' . $status);

    // Uma célula: o caminho da ficha, só com o campo.
    $celula = static function (array $post, string $caminho = 'celula') use ($banco, $linhas): array {
        $falso = $banco($linhas);
        [$status, $resposta] = pedirJson('tst', 'tst017', $caminho, post: $post, envio: true, permissoes: array(17), banco: $falso);
        return array($status, $resposta, $falso);
    };
    [$status, $resposta, $falso] = $celula(array('chave' => '2', 'campo' => 'X017_Valor', 'valor' => '12,5'));
    exigir($status === 200 && $resposta === array('ok' => true, 'chave' => '2', 'celula' => '12,50'), 'a celula grava e devolve o texto da lista: ' . json_encode($resposta));
    exigir($gravou($falso) === array("UPDATE X017 SET X017_Valor = '12.50' WHERE X017_Id = '2'", "UPDATE X017 SET X017_Mudou = 1 WHERE X017_Id = '2'", 'COMMIT'), 'grava so o campo, com o gatilho, sem pedir o obrigatorio que a grade nao mostra: ' . implode(' | ', $falso->passos));
    exigir($auditou($falso) === 1 && array_search('COMMIT', $falso->passos, true) < count($falso->passos) - 1, 'a T162 vem depois do commit');

    [, $resposta, $falso] = $celula(array('chave' => '3', 'campo' => 'X017_Valor', 'valor' => '1'));
    exigir($resposta === array('ok' => false, 'erro' => Gravacao::FORA_DA_TELA) && $falso->passos === array(), 'registro de fora da tela nao grava: ' . json_encode($resposta));
    [, $resposta, $falso] = $celula(array('chave' => '8', 'campo' => 'X017_Valor', 'valor' => '1'));
    exigir($resposta === array('ok' => false, 'erro' => 'Registro travado.') && $falso->passos === array(), 'a recusa da tela vale na celula: ' . json_encode($resposta));
    [, $resposta, $falso] = $celula(array('chave' => '2', 'campo' => 'X017_Nome', 'valor' => ''));
    exigir(($resposta['ok'] ?? null) === false && $resposta['erro'] !== '' && $falso->passos === array(), 'a validacao do campo vale na celula: ' . json_encode($resposta));
    [, $resposta, $falso] = $celula(array('chave' => '2', 'campo' => 'X017_Valor', 'valor' => '2000'));
    exigir($resposta === array('ok' => false, 'erro' => 'Valor alto.') && $falso->passos === array(), 'Regras::erros vale na celula: ' . json_encode($resposta));
    [, $resposta, $falso] = $celula(array('chave' => '2', 'campo' => 'X017_Sigla', 'valor' => 'ab'));
    exigir(($resposta['ok'] ?? null) === true && $gravou($falso)[0] === "UPDATE X017 SET X017_Sigla = 'ab' WHERE X017_Id = '2'", 'o uppercase da ficha vale na celula');
    foreach (array('X017_Fixo', 'X017_Sem', 'X017_Outro', 'X017_Id', 'X017_Valor; DROP', '') as $campo) {
        [$status, , $falso] = $celula(array('chave' => '2', 'campo' => $campo, 'valor' => '1'));
        exigir($status === 404 && $falso->passos === array(), "campo que a grade nao libera nao grava ({$campo})");
    }
    [$status, , $falso] = $celula(array('chave' => '', 'campo' => 'X017_Valor', 'valor' => '1'));
    exigir($status === 404 && $falso->passos === array(), 'sem chave a celula nao inclui');
    [, $resposta] = $celula(array('chave' => '4', 'campo' => 'X017_Valor', 'valor' => '3'), 'lista/outra/celula');
    exigir(($resposta['ok'] ?? null) === true, 'a aba grava a celula');
    [$status] = pedirJson('tst', 'tst017', 'celula', post: array('chave' => '2', 'campo' => 'X017_Valor', 'valor' => '1'), envio: true, permissoes: array());
    exigir($status === 403, 'sem a C029 da tela a celula nao abre');

    // Editar todos: as linhas da lista com o filtro, cada uma pelo caminho da célula, tudo ou nada.
    $todos = static function (array $post, array $linhas, string $query = '') use ($banco): array {
        $falso = $banco($linhas);
        [$status, $resposta] = pedirJson('tst', 'tst017', 'coluna', query: $query, post: $post, envio: true, permissoes: array(17), banco: $falso);
        return array($status, $resposta, $falso);
    };
    [$status, $resposta, $falso] = $todos(array('campo' => 'X017_Valor', 'modo' => 'acrescimo', 'valor' => '10'), $linhas, 'X017_Nome=AB');
    exigir($status === 200 && $resposta === array('ok' => true, 'alteradas' => 2), 'o acrescimo altera as linhas: ' . json_encode($resposta));
    exigir(str_contains($falso->ultima('SELECT X017_Id'), 'AB') && !str_contains($falso->ultima('SELECT X017_Id'), 'LIMIT'), 'a consulta e a da lista, com o filtro e sem paginar: ' . $falso->ultima('SELECT X017_Id'));
    exigir($gravou($falso) === array(
        "UPDATE X017 SET X017_Valor = '11.00' WHERE X017_Id = '2'", "UPDATE X017 SET X017_Mudou = 1 WHERE X017_Id = '2'",
        "UPDATE X017 SET X017_Valor = '22.00' WHERE X017_Id = '4'", "UPDATE X017 SET X017_Mudou = 1 WHERE X017_Id = '4'",
        'COMMIT',
    ), 'cada linha grava com o gatilho, e um commit so: ' . implode(' | ', $falso->passos));
    exigir($auditou($falso) === 2 && str_starts_with(end($falso->passos), 'INSERT INTO T162'), 'uma T162 por linha, depois do commit');
    [, $resposta, $falso] = $todos(array('campo' => 'X017_Valor', 'modo' => 'desconto', 'valor' => '50'), $linhas);
    exigir($resposta['ok'] === true && $gravou($falso)[0] === "UPDATE X017 SET X017_Valor = '5.00' WHERE X017_Id = '2'", 'o desconto tira o percentual');
    [, $resposta, $falso] = $todos(array('campo' => 'X017_Nome', 'modo' => 'valor', 'valor' => 'z'), $linhas);
    exigir($resposta['ok'] === true && $gravou($falso)[0] === "UPDATE X017 SET X017_Nome = 'Z' WHERE X017_Id = '2'", 'o valor vai igual para todas');

    $comFora = array_merge($linhas, array(array('X017_Id' => '3', 'X017_Valor' => '1.00'), array('X017_Id' => '8', 'X017_Valor' => '1.00')));
    [, $resposta, $falso] = $todos(array('campo' => 'X017_Valor', 'modo' => 'valor', 'valor' => '7'), $comFora);
    exigir($resposta === array('ok' => false, 'recusadas' => array(array('chave' => '3', 'erro' => Gravacao::FORA_DA_TELA), array('chave' => '8', 'erro' => 'Registro travado.'))), 'as recusadas voltam com o motivo: ' . json_encode($resposta));
    exigir(end($falso->passos) === 'ROLLBACK' && !in_array('COMMIT', $falso->passos, true) && $auditou($falso) === 0, 'uma recusada desfaz todas, sem auditoria: ' . implode(' | ', $falso->passos));

    [, $resposta, $falso] = $todos(array('campo' => 'X017_Nome', 'modo' => 'desconto', 'valor' => '10'), $linhas);
    exigir($resposta === array('ok' => false, 'erro' => Edicao::MODO_SO_EM_VALOR) && $falso->passos === array(), 'desconto so em valor');
    [, $resposta, $falso] = $todos(array('campo' => 'X017_Valor', 'modo' => 'acrescimo', 'valor' => 'x'), $linhas);
    exigir($resposta === array('ok' => false, 'erro' => Edicao::SEM_PERCENTUAL) && $falso->passos === array(), 'percentual que nao e numero nao grava');
    foreach (array(array('campo' => 'X017_Sigla', 'modo' => 'valor'), array('campo' => 'X017_Valor', 'modo' => 'formula')) as $post) {
        [$status, , $falso] = $todos($post + array('valor' => '1'), $linhas);
        exigir($status === 404 && $falso->passos === array(), 'sem editar todos na coluna, ou modo que nao existe, nao grava: ' . json_encode($post));
    }
    [$status, , $falso] = $todos(array('campo' => 'X017_Valor', 'modo' => 'valor', 'valor' => '1', 'sql' => 'DELETE FROM X017'), $linhas);
    exigir($status === 200 && !str_contains(implode(' ', $falso->consultas) . implode(' ', $falso->passos), 'DELETE'), 'SQL que vem no envio e ignorado');

    echo "ok\n";
}
