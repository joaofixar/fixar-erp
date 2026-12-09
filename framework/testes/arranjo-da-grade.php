<?php

// O arranjo da grade (docs/adr/0023, docs/adr/0024): ordem das linhas, ordem das colunas,
// colunas escondidas, a largura das colunas e a coluna congelada, uma linha por usuário
// e por lista. A lista já chega com ele, cada mudança grava à parte, e o CSV sai como
// a grade da pessoa. Congelar não muda a ordem das colunas nem o CSV.

namespace {
    if (PHP_SAPI !== 'cli') {
        exit(1);
    }

    require_once dirname(__DIR__) . '/autoload.php';
    require_once __DIR__ . '/apoio/teste-de-tela.php';
}

namespace Fx\Prog\Tst\Tst020 {

    use Fx\Framework\Construtor\Formulario as ConstrutorFormulario;
    use Fx\Framework\Construtor\Grade as Construtor;
    use Fx\Framework\Contexto;
    use Fx\Framework\Definicao;
    use Fx\Framework\Tela\Base;
    use Fx\Framework\Tela\Parte;

    final class Tela extends Base
    {
        public static bool $obrigatorio = false;

        public function permissao(): ?int
        {
            return 20;
        }

        public function titulo(): string
        {
            return 'Lista com arranjo';
        }

        public function abasDaLista(): array
        {
            return array('inativas' => 'Inativas');
        }

        public function gradeDaAba(string $nome, Contexto $contexto): ?Definicao
        {
            return $nome === 'inativas' ? (new Grade())->definicao($contexto) : null;
        }

        public function filhas(): array
        {
            return array(
                'contatos' => array('rotulo' => 'Contatos', 'tela' => 'tst/tst022', 'coluna' => 'X022_X020_Id'),
            );
        }
    }

    final class Grade implements Parte
    {
        public function definicao(Contexto $contexto): Definicao
        {
            $grade = Construtor::de('X020')
                ->coluna('X020_Id', 'Código', array('chavePrimaria' => true))
                ->coluna('X020_Nome', 'Nome', array('colunaOrdenar' => false))
                ->coluna('X020_Valor', 'Valor', array('colunaTotal' => true, 'tipo' => 'numero'))
                ->oculta('X020_Cor')
                ->coluna('X020_Cidade', 'Cidade')
                ->filtro('X020_Nome', 'Nome')
                ->ordenar('X020_Id');
            return (Tela::$obrigatorio ? $grade->filtroObrigatorio() : $grade)->definicao();
        }
    }

    final class Formulario implements Parte
    {
        public function definicao(Contexto $contexto): Definicao
        {
            return ConstrutorFormulario::de('X020', 'X020_Id')->texto('X020_Nome', 'Nome')->definicao();
        }
    }
}

namespace Fx\Prog\Tst\Tst022 {

    use Fx\Framework\Construtor\Formulario as ConstrutorFormulario;
    use Fx\Framework\Construtor\Grade as Construtor;
    use Fx\Framework\Contexto;
    use Fx\Framework\Definicao;
    use Fx\Framework\Tela\Base;
    use Fx\Framework\Tela\Parte;

    final class Tela extends Base
    {
        public function permissao(): ?int
        {
            return 22;
        }

        public function titulo(): string
        {
            return 'Contatos';
        }
    }

    final class Grade implements Parte
    {
        public function definicao(Contexto $contexto): Definicao
        {
            return Construtor::de('X022')
                ->coluna('X022_Id', 'Código', array('chavePrimaria' => true))
                ->coluna('X022_Nome', 'Nome')
                ->ordenar('X022_Id')
                ->definicao();
        }
    }

    final class Formulario implements Parte
    {
        public function definicao(Contexto $contexto): Definicao
        {
            return ConstrutorFormulario::de('X022', 'X022_Id')
                ->texto('X022_X020_Id', 'Lista')
                ->texto('X022_Nome', 'Nome')
                ->definicao();
        }
    }
}

namespace {

    use Fx\Framework\Rota\Tela as Rota;
    use Fx\Prog\Tst\Tst020\Tela;

    $linha = array(
        'X020_Id' => '1', 'X020_Nome' => 'Ana', 'X020_Valor' => '10', 'X020_Cor' => 'vermelho', 'X020_Cidade' => 'Poa',
    );
    // Nome não está no corpo: entra no fim, visível. Saiu não é coluna. Valor fica escondido e continua ordenando.
    $gravado = array(
        'ordem' => '-X020_Valor',
        'colunas' => '["X020_Cidade","X020_Id","X020_Valor","Saiu"]',
        'escondidas' => '["X020_Valor"]',
    );
    $bancoDaLista = static function (array $arranjo = array(), array $linhas = array()) use ($linha): BancoFalso {
        $banco = (new BancoFalso())
            ->quando('fx_totais', array(array('fx_total_0' => '10')))
            ->quando('COUNT(*)', array(array('n' => (string) max(1, count($linhas)))))
            ->quando('FROM X022', array(array('X022_Id' => '8', 'X022_Nome' => 'Jose')))
            ->quando('FROM X020', static fn (string $sql): array => str_contains($sql, "X020_Id = '5'") || str_contains($sql, "X020_Id = '9'")
                ? array(array('X020_Id' => '5', 'X020_Nome' => 'ACME'))
                : ($linhas === array() ? array($linha) : $linhas));
        if ($arranjo !== array()) {
            $banco->quando('fx_arranjo_grade', static function (string $sql) use ($arranjo): array {
                if (str_contains($sql, 'usuario_id = 7') && !str_contains($sql, '/lista/inativas/') && !str_contains($sql, '/fx/tst/tst022/')) {
                    return array($arranjo);
                }
                if (str_contains($sql, 'usuario_id = 7') && str_contains($sql, '/lista/inativas/')) {
                    return array(array(
                        'ordem' => 'X020_Cidade',
                        'colunas' => '["X020_Cidade","X020_Id","X020_Nome","X020_Valor"]',
                        'escondidas' => '[]',
                        'larguras' => '{"X020_Cidade":220}',
                        'congelada' => 'X020_Cidade',
                    ));
                }
                if (str_contains($sql, '/fx/tst/tst022/')) {
                    return array(array(
                        'ordem' => '-X022_Nome',
                        'colunas' => '["X022_Nome","X022_Id"]',
                        'escondidas' => '[]',
                        'larguras' => '{"X022_Nome":200}',
                        'congelada' => 'X022_Nome',
                    ));
                }
                return array();
            });
        } else {
            $banco->quando('fx_arranjo_grade', array());
        }
        return $banco;
    };

    $pedir = static function (string $caminho = '', string $query = '', array $post = array(), bool $envio = false, ?BancoFalso $banco = null, int $usuario = 7, array $permissoes = array(20, 22), int $empresa = 3) use ($bancoDaLista): array {
        return pedirJson(
            'tst',
            'tst020',
            $caminho,
            $query,
            $post,
            $envio,
            $permissoes,
            $banco ?? $bancoDaLista(),
            array('empresaAtual' => $empresa),
            $usuario,
        );
    };

    // Sem linha gravada, a resposta não traz arranjo e a ordem das linhas é a da tela.
    $banco = $bancoDaLista();
    [$status, $lista] = $pedir('', '', array(), false, $banco);
    exigir($status === 200 && !isset($lista['arranjo']), 'sem arranjo a lista nao traz arranjo: ' . json_encode($lista['arranjo'] ?? null));
    exigir(!isset($lista['ordem']) && str_contains($banco->ultima('LIMIT'), 'ORDER BY X020_Id'), 'sem arranjo vale a ordem da tela');
    exigir(array_column($lista['colunas'], 'id') === array('X020_Id', 'X020_Nome', 'X020_Valor', 'X020_Cidade'), 'as colunas seguem a ordem da tela');
    exigir(!in_array('X020_Cor', array_column($lista['colunas'], 'id'), true), 'a coluna que a tela oculta nao vem');

    // Com arranjo: as células continuam na ordem da tela, a escondida continua na resposta,
    // a que saiu sai, a nova entra no fim visível, e a ordem das linhas é a gravada.
    $banco = $bancoDaLista($gravado);
    [$status, $lista] = $pedir('', '', array(), false, $banco);
    exigir($status === 200, 'a lista com arranjo abre');
    exigir(array_column($lista['colunas'], 'id') === array('X020_Id', 'X020_Nome', 'X020_Valor', 'X020_Cidade'), 'o json das colunas continua na ordem da tela');
    exigir(($lista['linhas'][0]['celulas'] ?? null) === array('1', 'Ana', '10', 'Poa'), 'uma celula por coluna, na ordem da tela');
    exigir(($lista['ordem'] ?? '') === '-X020_Valor' && ($lista['arranjo']['ordem'] ?? '') === '-X020_Valor', 'a resposta diz a ordem das linhas em uso');
    exigir(str_contains($banco->ultima('LIMIT'), 'ORDER BY 3 DESC'), 'a ordem gravada ordena, e esconder a coluna nao tira essa ordem: ' . $banco->ultima('LIMIT'));
    exigir(($lista['arranjo']['colunas'] ?? null) === array('X020_Cidade', 'X020_Id', 'X020_Valor', 'X020_Nome'), 'a que saiu sai e a nova entra no fim: ' . json_encode($lista['arranjo']['colunas'] ?? null));
    exigir(($lista['arranjo']['escondidas'] ?? null) === array('X020_Valor'), 'a escondida fica no arranjo');
    $valor = array_column($lista['colunas'], null, 'id')['X020_Valor'] ?? array();
    exigir(isset($valor['total']) && in_array('X020_Valor', array_column($lista['colunas'], 'id'), true), 'a coluna escondida continua na resposta, com o total');

    // O pedido traz ordem: ela vale. A que não ordena cai na do arranjo, que é uma coluna só.
    $banco = $bancoDaLista($gravado);
    [, $lista] = $pedir('', 'ordem=X020_Cidade', array(), false, $banco);
    exigir(($lista['ordem'] ?? '') === 'X020_Cidade' && ($lista['arranjo']['ordem'] ?? '') === 'X020_Cidade', 'a ordem do pedido e a que vale');
    exigir(str_contains($banco->ultima('LIMIT'), 'ORDER BY 5 ASC'), 'a cidade ordena pela posicao dela');
    exigir(($lista['arranjo']['colunas'] ?? null) === array('X020_Cidade', 'X020_Id', 'X020_Valor', 'X020_Nome'), 'a ordem do pedido nao mexe nas colunas');
    $banco = $bancoDaLista($gravado);
    [, $lista] = $pedir('', 'ordem=X020_Nome,X020_Cidade', array(), false, $banco);
    exigir(($lista['ordem'] ?? '') === '-X020_Valor', 'ordem que nao e uma coluna ordenavel cai na do arranjo');

    // Coluna que a tela deixou de ordenar: a lista abre na ordem da tela.
    $banco = $bancoDaLista(array('ordem' => 'X020_Nome', 'colunas' => '["X020_Id","X020_Nome","X020_Valor","X020_Cidade"]', 'escondidas' => '[]'));
    [$status, $lista] = $pedir('', '', array(), false, $banco);
    exigir($status === 200 && !isset($lista['ordem']) && !isset($lista['arranjo']['ordem']), 'ordem numa coluna que nao ordena volta ao padrao');
    exigir(str_contains($banco->ultima('LIMIT'), 'ORDER BY X020_Id LIMIT'), 'e a lista abre na ordem da tela');

    // A empresa não entra na chave: a mesma conta, noutra empresa, lê a mesma linha.
    $numa = $bancoDaLista($gravado);
    $outra = $bancoDaLista($gravado);
    $pedir('', '', array(), false, $numa, 7, array(20, 22), 3);
    $pedir('', '', array(), false, $outra, 7, array(20, 22), 9);
    $sqlEmpresa = $numa->ultima('fx_arranjo_grade');
    exigir($sqlEmpresa !== '' && $sqlEmpresa === $outra->ultima('fx_arranjo_grade'), 'a empresa nao muda a leitura: ' . $sqlEmpresa);
    exigir(!str_contains($sqlEmpresa, 'empresa') && str_contains($sqlEmpresa, 'usuario_id = 7') && str_contains($sqlEmpresa, '/fx/tst/tst020/'), 'a chave e usuario e lista: ' . $sqlEmpresa);

    // Outra conta não vê este arranjo, e a gravação é na conta da sessão.
    $banco = $bancoDaLista($gravado);
    [, $lista] = $pedir('', '', array(), false, $banco, 8);
    exigir(!isset($lista['arranjo']) && str_contains($banco->ultima('fx_arranjo_grade'), 'usuario_id = 8'), 'a conta de outro nao ve este arranjo');
    [$status, $gravou, $banco] = $pedir('', '', array(
        'ordem' => 'X020_Cidade',
        'colunas' => array('X020_Cidade', 'X020_Id', 'Saiu'),
        'escondidas' => array('X020_Id', 'Fantasma'),
        'usuario_id' => '99',
    ), true, $bancoDaLista(), 7);
    exigir($status === 200 && ($gravou['ok'] ?? false) === true, 'grava: ' . json_encode($gravou));
    $sql = implode("\n", $banco->passos);
    exigir(str_contains($sql, 'usuario_id') && str_contains($sql, '7') && !str_contains($sql, '99'), 'grava na conta da sessao, nao na que o corpo pede: ' . $sql);
    exigir(str_contains($sql, '/fx/tst/tst020/') && !str_contains($sql, 'empresa'), 'a chave gravada e a lista, sem empresa: ' . $sql);
    exigir(str_contains($sql, '["X020_Cidade","X020_Id","X020_Nome","X020_Valor"]'), 'a nova entra no fim e o que nao e coluna sai: ' . $sql);
    exigir(str_contains($sql, '["X020_Id"]'), 'a escondida fica guardada: ' . $sql);

    // A última gravação substitui a anterior, na mesma conta e na mesma lista.
    $banco = $bancoDaLista();
    $pedir('', '', array('ordem' => 'X020_Cidade', 'colunas' => array('X020_Id', 'X020_Nome', 'X020_Valor', 'X020_Cidade')), true, $banco);
    $pedir('', '', array('ordem' => '-X020_Cidade', 'colunas' => array('X020_Cidade', 'X020_Id', 'X020_Nome', 'X020_Valor')), true, $banco);
    exigir(count($banco->passos) === 2 && str_contains($banco->passos[1], '-X020_Cidade') && str_contains($banco->passos[1], 'ON DUPLICATE KEY UPDATE'), 'a gravacao seguinte fica no lugar da anterior: ' . ($banco->passos[1] ?? ''));
    exigir(str_contains($banco->passos[0], '/fx/tst/tst020/') && str_contains($banco->passos[1], '/fx/tst/tst020/') && str_contains($banco->passos[1], 'usuario_id'), 'as duas gravacoes sao da mesma lista e da mesma conta');

    // Esconder a última coluna visível é recusado e a linha não muda.
    $banco = $bancoDaLista();
    [$status, $recusa] = $pedir('', '', array(
        'colunas' => array('X020_Id', 'X020_Nome', 'X020_Valor', 'X020_Cidade'),
        'escondidas' => array('X020_Id', 'X020_Nome', 'X020_Valor', 'X020_Cidade'),
    ), true, $banco);
    exigir($status === 200 && ($recusa['ok'] ?? true) === false && ($recusa['geral'] ?? '') !== '' && $banco->passos === array(), 'esconder a ultima nao grava: ' . json_encode($recusa));

    // Ordem que não é coluna ordenável é descartada.
    [, , $banco] = $pedir('', '', array('ordem' => 'X020_Nome', 'colunas' => array('X020_Id', 'X020_Nome', 'X020_Valor', 'X020_Cidade')), true, $bancoDaLista());
    exigir(str_contains($banco->passos[0] ?? '', "''") && !str_contains($banco->passos[0] ?? '', 'X020_Nome\''), 'ordem que nao ordena nao fica gravada: ' . ($banco->passos[0] ?? ''));

    // Restaurar apaga a linha.
    [, $apagou, $banco] = $pedir('', '', array('restaurar' => '1'), true, $bancoDaLista());
    exigir(($apagou['ok'] ?? false) === true && str_contains($banco->passos[0] ?? '', 'DELETE FROM fx_arranjo_grade') && str_contains($banco->passos[0] ?? '', 'usuario_id = 7'), 'restaurar apaga o arranjo desta conta: ' . ($banco->passos[0] ?? ''));

    // A aba tem o arranjo dela. A principal não usa o da aba.
    $banco = $bancoDaLista($gravado);
    [, $aba] = $pedir('lista/inativas', '', array(), false, $banco);
    exigir(($aba['ordem'] ?? '') === 'X020_Cidade' && str_contains($banco->ultima('fx_arranjo_grade'), '/fx/tst/tst020/lista/inativas/'), 'a aba le o arranjo dela: ' . $banco->ultima('fx_arranjo_grade'));
    [, , $banco] = $pedir('lista/inativas', '', array('ordem' => 'X020_Id', 'colunas' => array('X020_Id', 'X020_Cidade', 'X020_Nome', 'X020_Valor')), true);
    exigir(str_contains($banco->passos[0] ?? '', '/fx/tst/tst020/lista/inativas/'), 'a aba grava na chave dela: ' . ($banco->passos[0] ?? ''));

    // A lista filha usa a rota dela, sem o registro pai, em qualquer pai. Não herda a do pai.
    $banco = $bancoDaLista($gravado);
    [$status, $filha] = $pedir('filha/contatos/5', '', array(), false, $banco);
    exigir($status === 200 && ($filha['arranjo']['colunas'] ?? null) === array('X022_Nome', 'X022_Id'), 'a filha tem o arranjo dela: ' . json_encode($filha['arranjo'] ?? null));
    $leituraDo5 = $banco->ultima('fx_arranjo_grade');
    [, $filha9] = $pedir('filha/contatos/9', '', array(), false, $banco);
    exigir($banco->ultima('fx_arranjo_grade') === $leituraDo5 && !str_contains($leituraDo5, 'filha/contatos') && str_contains($leituraDo5, '/fx/tst/tst022/'), 'qualquer pai le a mesma lista filha: ' . $leituraDo5);
    exigir(($filha9['arranjo']['ordem'] ?? '') === '-X022_Nome', 'o segundo pai ve o mesmo arranjo');
    [, $pai] = $pedir('', '', array(), false, $banco);
    exigir(($pai['arranjo']['colunas'][0] ?? '') === 'X020_Cidade', 'o pai continua com o arranjo dele');
    [, $gravou, $banco] = $pedir('filha/contatos/5', '', array('ordem' => 'X022_Id', 'colunas' => array('X022_Id', 'X022_Nome')), true, $bancoDaLista());
    exigir(str_contains($banco->passos[0] ?? '', '/fx/tst/tst022/') && !str_contains($banco->passos[0] ?? '', 'filha/contatos/5'), 'a filha grava pela rota dela: ' . ($banco->passos[0] ?? ''));
    exigir(($gravou['ok'] ?? false) === true && !isset($gravou['atualizarPai']), 'gravar o arranjo da filha nao recarrega o pai');

    // Filtro obrigatório: só a marca, sem frase. As colunas e o arranjo vêm mesmo sem linhas.
    Tela::$obrigatorio = true;
    $banco = $bancoDaLista($gravado);
    [$status, $lista] = $pedir('', '', array(), false, $banco);
    exigir($status === 200 && ($lista['pedeFiltro'] ?? null) === true && !is_string($lista['pedeFiltro'] ?? null), 'pede filtro e uma marca, sem frase');
    exigir($lista['linhas'] === array() && $banco->ultima('FROM X020') === '' && array_column($lista['colunas'], 'id') !== array(), 'sem filtro nao consulta a lista, e os titulos vem');
    exigir(($lista['arranjo']['colunas'][0] ?? '') === 'X020_Cidade', 'da para arranjar antes de filtrar');
    Tela::$obrigatorio = false;

    // CSV: colunas visíveis, na ordem da pessoa, na ordem das linhas dela, inteiro, sem paginar.
    $csv = static function (BancoFalso $banco, string $caminho, string $query, int $usuario = 7) : array {
        return Rota::atender(
            true,
            $banco,
            $caminho,
            $query,
            permissoes: array(20, 22),
            modulo: 'tst',
            tela: 'tst020',
            usuario: $usuario,
            hardness: array('empresaAtual' => 3),
        );
    };
    $banco = $bancoDaLista($gravado);
    $resposta = $csv($banco, 'csv', '');
    exigir($resposta['status'] === 200 && $resposta['tipo'] === Rota::TIPO_CSV, 'o csv sai como csv');
    exigir($resposta['corpo'] === "Cidade,Código,Nome\nPoa,1,Ana", 'o csv traz so as visiveis, na ordem da pessoa: ' . $resposta['corpo']);
    $consulta = $banco->ultima('ORDER BY 3 DESC');
    exigir($consulta !== '' && !str_contains($consulta, 'LIMIT'), 'o csv nao pagina e segue a ordem das linhas: ' . $consulta);
    $banco = $bancoDaLista($gravado);
    $alheio = $csv($banco, 'csv', '', 8);
    exigir(str_starts_with($alheio['corpo'], "Código,Nome,Valor,Cidade\n"), 'o csv de outra conta segue a tela: ' . $alheio['corpo']);
    Tela::$obrigatorio = true;
    $banco = $bancoDaLista($gravado);
    $resposta = $csv($banco, 'csv', '');
    exigir($resposta['status'] === 200 && str_starts_with($resposta['corpo'], 'Cidade,'), 'o filtro obrigatorio nao trava o csv');
    Tela::$obrigatorio = false;
    $banco = $bancoDaLista($gravado);
    $daAba = $csv($banco, 'lista/inativas/csv', '');
    exigir(str_starts_with($daAba['corpo'], "Cidade,Código,Nome,Valor\n") && str_contains($banco->ultima('fx_arranjo_grade'), '/lista/inativas/'), 'o csv da aba usa o arranjo dela: ' . $daAba['corpo']);

    // Quem não abre a lista não lê nem grava o arranjo. Sem sessão, a recusa é a da lista.
    exigir($pedir('', '', array(), false, $bancoDaLista(), 7, array())[0] === 403, 'sem a C029 nao le o arranjo');
    exigir($pedir('', '', array('restaurar' => '1'), true, $bancoDaLista(), 7, array())[0] === 403, 'sem a C029 nao grava o arranjo');
    $semLista = Rota::atender(false, new BancoFalso(), '', '', modulo: 'tst', tela: 'tst020', formato: 'json');
    $semGravar = Rota::atender(false, new BancoFalso(), '', '', array('restaurar' => '1'), modulo: 'tst', tela: 'tst020', formato: 'json', envio: true);
    exigir($semLista['status'] === 401 && $semGravar['status'] === 401 && $semLista['corpo'] === $semGravar['corpo'], 'sem sessao, ler e gravar recusam como a lista');

    // A terceira ativação grava a ordem vazia. A lista e o CSV voltam à ordem da tela,
    // e a ordem das colunas e as escondidas ficam.
    $semOrdem = array(
        'ordem' => '',
        'colunas' => '["X020_Cidade","X020_Id","X020_Valor","X020_Nome"]',
        'escondidas' => '["X020_Valor"]',
    );
    $banco = $bancoDaLista($semOrdem);
    [, $lista] = $pedir('', '', array(), false, $banco);
    exigir(!isset($lista['ordem']) && !isset($lista['arranjo']['ordem']), 'ordem vazia nao vem no json: ' . json_encode($lista['ordem'] ?? null));
    exigir(str_contains($banco->ultima('LIMIT'), 'ORDER BY X020_Id LIMIT'), 'sem ordem da pessoa a lista abre na ordem da tela: ' . $banco->ultima('LIMIT'));
    exigir(($lista['arranjo']['colunas'] ?? null) === array('X020_Cidade', 'X020_Id', 'X020_Valor', 'X020_Nome'), 'a ordem das colunas fica');
    exigir(($lista['arranjo']['escondidas'] ?? null) === array('X020_Valor'), 'a coluna escondida fica');
    $banco = $bancoDaLista($semOrdem);
    $resposta = $csv($banco, 'csv', '');
    exigir($resposta['corpo'] === "Cidade,Código,Nome\nPoa,1,Ana", 'sem ordem da pessoa o csv sai na ordem da tela e nas colunas da pessoa: ' . $resposta['corpo']);
    exigir(str_contains($banco->ultima('ORDER BY X020_Id'), 'ORDER BY X020_Id') && !str_contains($banco->ultima('ORDER BY X020_Id'), 'LIMIT'), 'o csv nao pagina e nao usa ordem de coluna: ' . $banco->ultima('ORDER BY X020_Id'));

    // A crescente gravada, igual à da tela, continua na resposta: o ícone aparece.
    $banco = $bancoDaLista(array('ordem' => 'X020_Id', 'colunas' => '["X020_Id","X020_Nome","X020_Valor","X020_Cidade"]', 'escondidas' => '[]'));
    [, $lista] = $pedir('', '', array(), false, $banco);
    exigir(($lista['ordem'] ?? '') === 'X020_Id' && str_contains($banco->ultima('LIMIT'), 'ORDER BY 1 ASC'), 'a ordem da pessoa vale mesmo quando coincide com a da tela: ' . $banco->ultima('LIMIT'));

    // ordem= vazio nesta resposta pede a ordem da tela, mesmo com outra gravada.
    $banco = $bancoDaLista($gravado);
    [, $lista] = $pedir('', 'ordem=', array(), false, $banco);
    exigir(!isset($lista['ordem']) && !isset($lista['arranjo']['ordem']), 'ordem vazia no pedido devolve a ordem da tela: ' . json_encode($lista['ordem'] ?? null));
    exigir(str_contains($banco->ultima('LIMIT'), 'ORDER BY X020_Id LIMIT'), 'e o sql e o da tela: ' . $banco->ultima('LIMIT'));
    exigir(($lista['arranjo']['colunas'] ?? null) === array('X020_Cidade', 'X020_Id', 'X020_Valor', 'X020_Nome'), 'pedir a ordem da tela nao mexe nas colunas');
    exigir(($lista['arranjo']['escondidas'] ?? null) === array('X020_Valor'), 'pedir a ordem da tela nao mexe nas escondidas');

    // Gravar sem ordem apaga a ordem e preserva colunas e escondidas. A gravação seguinte vale.
    $banco = $bancoDaLista();
    $pedir('', '', array('ordem' => '-X020_Cidade', 'colunas' => array('X020_Cidade', 'X020_Id', 'X020_Nome', 'X020_Valor'), 'escondidas' => array('X020_Id')), true, $banco);
    $pedir('', '', array('colunas' => array('X020_Cidade', 'X020_Id', 'X020_Nome', 'X020_Valor'), 'escondidas' => array('X020_Id')), true, $banco);
    $ultima = $banco->passos[1] ?? '';
    exigir(str_contains($ultima, ", ''") && !str_contains($ultima, '-X020_Cidade'), 'a terceira ativacao grava a ordem vazia: ' . $ultima);
    exigir(str_contains($ultima, '["X020_Cidade","X020_Id","X020_Nome","X020_Valor"]') && str_contains($ultima, '["X020_Id"]'), 'e nao mexe nas colunas nem nas escondidas: ' . $ultima);

    // Esconder, mostrar, mover e restaurar: o json da lista, o csv e o que foi gravado.
    // A coluna que a tela declara oculta não entra em nenhum dos três.
    [$status, $gravou, $banco] = $pedir('', '', array(
        'ordem' => '-X020_Valor',
        'colunas' => array('X020_Cidade', 'X020_Id', 'X020_Valor', 'X020_Nome'),
        'escondidas' => array('X020_Valor'),
    ), true, $bancoDaLista());
    $sql = $banco->passos[0] ?? '';
    exigir($status === 200 && ($gravou['ok'] ?? false) === true, 'esconder grava: ' . json_encode($gravou));
    exigir(str_contains($sql, '["X020_Cidade","X020_Id","X020_Valor","X020_Nome"]') && str_contains($sql, '["X020_Valor"]'), 'esconder guarda a coluna no lugar e na lista de escondidas: ' . $sql);
    $escondida = array(
        'ordem' => '-X020_Valor',
        'colunas' => '["X020_Cidade","X020_Id","X020_Valor","X020_Nome"]',
        'escondidas' => '["X020_Valor"]',
    );
    $banco = $bancoDaLista($escondida);
    [, $lista] = $pedir('', '', array(), false, $banco);
    exigir(array_column($lista['colunas'], 'id') === array('X020_Id', 'X020_Nome', 'X020_Valor', 'X020_Cidade'), 'esconder nao tira a coluna do json');
    exigir(!in_array('X020_Cor', array_column($lista['colunas'], 'id'), true), 'a coluna oculta da tela continua de fora');
    exigir(($lista['linhas'][0]['celulas'] ?? null) === array('1', 'Ana', '10', 'Poa'), 'a celula da escondida continua na resposta');
    exigir(($lista['arranjo']['escondidas'] ?? null) === array('X020_Valor') && ($lista['arranjo']['colunas'][2] ?? '') === 'X020_Valor', 'a escondida fica no lugar dela no arranjo');
    $banco = $bancoDaLista($escondida);
    $resposta = $csv($banco, 'csv', '');
    exigir($resposta['corpo'] === "Cidade,Código,Nome\nPoa,1,Ana", 'o csv de quem escondeu nao traz a coluna: ' . $resposta['corpo']);

    [$status, $gravou, $banco] = $pedir('', '', array(
        'ordem' => '-X020_Valor',
        'colunas' => array('X020_Cidade', 'X020_Id', 'X020_Valor', 'X020_Nome'),
    ), true, $bancoDaLista());
    $sql = $banco->passos[0] ?? '';
    exigir($status === 200 && ($gravou['ok'] ?? false) === true && str_contains($sql, '[]') && !str_contains($sql, '["X020_Valor"]'), 'mostrar tira a coluna das escondidas e a deixa no lugar: ' . $sql);
    $mostrada = array(
        'ordem' => '-X020_Valor',
        'colunas' => '["X020_Cidade","X020_Id","X020_Valor","X020_Nome"]',
        'escondidas' => '[]',
    );
    $banco = $bancoDaLista($mostrada);
    [, $lista] = $pedir('', '', array(), false, $banco);
    exigir(($lista['arranjo']['escondidas'] ?? null) === array() && ($lista['arranjo']['colunas'] ?? null) === array('X020_Cidade', 'X020_Id', 'X020_Valor', 'X020_Nome'), 'mostrar devolve a coluna ao lugar no json');
    $banco = $bancoDaLista($mostrada);
    $resposta = $csv($banco, 'csv', '');
    exigir($resposta['corpo'] === "Cidade,Código,Valor,Nome\nPoa,1,10,Ana", 'o csv de quem mostrou traz a coluna no lugar: ' . $resposta['corpo']);

    [$status, $gravou, $banco] = $pedir('', '', array(
        'ordem' => '-X020_Valor',
        'colunas' => array('X020_Id', 'X020_Cidade', 'X020_Valor', 'X020_Nome'),
        'escondidas' => array('X020_Valor'),
    ), true, $bancoDaLista());
    $sql = $banco->passos[0] ?? '';
    exigir($status === 200 && ($gravou['ok'] ?? false) === true && str_contains($sql, '["X020_Id","X020_Cidade","X020_Valor","X020_Nome"]'), 'mover grava a ordem nova, com a escondida no lugar: ' . $sql);
    $movida = array(
        'ordem' => '-X020_Valor',
        'colunas' => '["X020_Id","X020_Cidade","X020_Valor","X020_Nome"]',
        'escondidas' => '["X020_Valor"]',
    );
    $banco = $bancoDaLista($movida);
    [, $lista] = $pedir('', '', array(), false, $banco);
    exigir(($lista['arranjo']['colunas'] ?? null) === array('X020_Id', 'X020_Cidade', 'X020_Valor', 'X020_Nome'), 'o json fica com a ordem movida');
    $banco = $bancoDaLista($movida);
    $resposta = $csv($banco, 'csv', '');
    exigir($resposta['corpo'] === "Código,Cidade,Nome\n1,Poa,Ana", 'o csv pula a escondida e segue a ordem movida: ' . $resposta['corpo']);

    // Soltar o título entre duas colunas: a mesma ordem do mover, pulando a escondida.
    // Código sai da frente e cai depois de Cidade; Valor continua escondido no lugar dela.
    [$status, $gravou, $banco] = $pedir('', '', array(
        'ordem' => '-X020_Valor',
        'colunas' => array('X020_Nome', 'X020_Cidade', 'X020_Valor', 'X020_Id'),
        'escondidas' => array('X020_Valor'),
    ), true, $bancoDaLista());
    $sql = $banco->passos[0] ?? '';
    exigir($status === 200 && ($gravou['ok'] ?? false) === true && str_contains($sql, '["X020_Nome","X020_Cidade","X020_Valor","X020_Id"]'), 'soltar grava a ordem, com a escondida no lugar: ' . $sql);
    $solta = array(
        'ordem' => '-X020_Valor',
        'colunas' => '["X020_Nome","X020_Cidade","X020_Valor","X020_Id"]',
        'escondidas' => '["X020_Valor"]',
    );
    $banco = $bancoDaLista($solta);
    [, $lista] = $pedir('', '', array(), false, $banco);
    exigir(($lista['arranjo']['colunas'] ?? null) === array('X020_Nome', 'X020_Cidade', 'X020_Valor', 'X020_Id'), 'abrir de novo mostra a ordem solta: ' . json_encode($lista['arranjo']['colunas'] ?? null));
    exigir(($lista['arranjo']['escondidas'] ?? null) === array('X020_Valor'), 'a escondida continua no lugar dela');
    $banco = $bancoDaLista($solta);
    $resposta = $csv($banco, 'csv', '');
    exigir($resposta['corpo'] === "Nome,Cidade,Código\nAna,Poa,1", 'o csv segue a ordem solta e pula a escondida: ' . $resposta['corpo']);
    $banco = $bancoDaLista($solta);
    [, $alheia] = $pedir('', '', array(), false, $banco, 8);
    exigir(!isset($alheia['arranjo']) && str_contains($banco->ultima('fx_arranjo_grade'), 'usuario_id = 8'), 'outra conta nao ve a ordem solta');
    $banco = $bancoDaLista($solta);
    [, $aba] = $pedir('lista/inativas', '', array(), false, $banco);
    exigir(($aba['arranjo']['colunas'][0] ?? '') === 'X020_Cidade', 'a aba nao usa a ordem solta da principal: ' . json_encode($aba['arranjo']['colunas'] ?? null));
    [, , $banco] = $pedir('lista/inativas', '', array(
        'colunas' => array('X020_Id', 'X020_Nome', 'X020_Cidade', 'X020_Valor'),
        'escondidas' => array('X020_Valor'),
    ), true, $bancoDaLista());
    exigir(str_contains($banco->passos[0] ?? '', '/fx/tst/tst020/lista/inativas/') && str_contains($banco->passos[0] ?? '', '["X020_Id","X020_Nome","X020_Cidade","X020_Valor"]'), 'a aba grava a ordem solta na chave dela: ' . ($banco->passos[0] ?? ''));
    $banco = $bancoDaLista($solta);
    [, $filha] = $pedir('filha/contatos/5', '', array(), false, $banco);
    exigir(($filha['arranjo']['colunas'] ?? null) === array('X022_Nome', 'X022_Id'), 'a filha nao usa a ordem solta do pai: ' . json_encode($filha['arranjo']['colunas'] ?? null));

    [$status, $apagou, $banco] = $pedir('', '', array('restaurar' => '1'), true, $bancoDaLista($movida));
    exigir($status === 200 && ($apagou['ok'] ?? false) === true && str_contains($banco->passos[0] ?? '', 'DELETE FROM fx_arranjo_grade'), 'restaurar apaga o que esconder e mover gravaram: ' . ($banco->passos[0] ?? ''));
    $banco = $bancoDaLista();
    [, $lista] = $pedir('', '', array(), false, $banco);
    exigir(!isset($lista['arranjo']) && array_column($lista['colunas'], 'id') === array('X020_Id', 'X020_Nome', 'X020_Valor', 'X020_Cidade'), 'depois de restaurar o json volta ao padrao da tela');
    $banco = $bancoDaLista();
    $resposta = $csv($banco, 'csv', '');
    exigir($resposta['corpo'] === "Código,Nome,Valor,Cidade\n1,Ana,10,Poa", 'o csv restaurado e o da tela: ' . $resposta['corpo']);

    // A gravação que a base recusa volta erro e não deixa passo.
    $falha = $bancoDaLista();
    $falha->recusar = array('INSERT INTO fx_arranjo_grade');
    [$status, $erro] = $pedir('', '', array('colunas' => array('X020_Id', 'X020_Nome', 'X020_Valor', 'X020_Cidade')), true, $falha);
    exigir($status === 500 && ($erro['erro'] ?? '') !== '' && $falha->passos === array(), 'falha ao gravar: ' . json_encode($erro));

    // A largura é só da coluna que a pessoa ajustou. As outras, inclusive a estreita, não entram.
    // Esconder guarda a largura. Coluna que saiu da tela leva a largura; coluna nova entra sem.
    // O CSV não muda. Restaurar apaga. Outra conta, outra aba e a lista filha não usam esta.
    [$status, $gravou, $banco] = $pedir('', '', array(
        'colunas' => array('X020_Id', 'X020_Nome', 'X020_Valor', 'X020_Cidade'),
        'escondidas' => array(),
        'larguras' => array('X020_Id' => '80', 'X020_Nome' => '240'),
    ), true, $bancoDaLista());
    $sql = $banco->passos[0] ?? '';
    exigir($status === 200 && ($gravou['ok'] ?? false) === true, 'a largura grava: ' . json_encode($gravou));
    exigir(str_contains($sql, '{"X020_Id":80,"X020_Nome":240}'), 'grava so a coluna ajustada, na ordem da tela: ' . $sql);
    $comLargura = array(
        'ordem' => '',
        'colunas' => '["X020_Id","X020_Nome","X020_Valor","X020_Cidade"]',
        'escondidas' => '[]',
        'larguras' => '{"X020_Id":80,"X020_Nome":240}',
    );
    $banco = $bancoDaLista($comLargura);
    [, $lista] = $pedir('', '', array(), false, $banco);
    exigir(($lista['arranjo']['larguras'] ?? null) === array('X020_Id' => 80, 'X020_Nome' => 240), 'abrir de novo traz as larguras: ' . json_encode($lista['arranjo']['larguras'] ?? null));
    $banco = $bancoDaLista($comLargura);
    $resposta = $csv($banco, 'csv', '');
    exigir($resposta['corpo'] === "Código,Nome,Valor,Cidade\n1,Ana,10,Poa", 'o csv nao muda por causa da largura: ' . $resposta['corpo']);

    [$status, $gravou, $banco] = $pedir('', '', array(
        'ordem' => '-X020_Valor',
        'colunas' => array('X020_Cidade', 'X020_Id', 'X020_Valor', 'X020_Nome'),
        'escondidas' => array('X020_Nome'),
        'larguras' => array('X020_Nome' => '240'),
    ), true, $bancoDaLista());
    $sql = $banco->passos[0] ?? '';
    exigir($status === 200 && ($gravou['ok'] ?? false) === true && str_contains($sql, '{"X020_Nome":240}') && str_contains($sql, '["X020_Nome"]'), 'esconder guarda a largura: ' . $sql);
    $escondidaComLargura = array(
        'ordem' => '-X020_Valor',
        'colunas' => '["X020_Cidade","X020_Id","X020_Valor","X020_Nome"]',
        'escondidas' => '["X020_Nome"]',
        'larguras' => '{"X020_Nome":240}',
    );
    $banco = $bancoDaLista($escondidaComLargura);
    [, $lista] = $pedir('', '', array(), false, $banco);
    exigir(($lista['arranjo']['larguras'] ?? null) === array('X020_Nome' => 240) && ($lista['arranjo']['escondidas'] ?? null) === array('X020_Nome'), 'a escondida volta com a largura: ' . json_encode($lista['arranjo'] ?? null));
    $banco = $bancoDaLista($escondidaComLargura);
    $resposta = $csv($banco, 'csv', '');
    exigir($resposta['corpo'] === "Cidade,Código,Valor\nPoa,1,10", 'o csv da escondida com largura continua sem ela: ' . $resposta['corpo']);

    [$status, $gravou, $banco] = $pedir('', '', array(
        'colunas' => array('X020_Id', 'X020_Nome', 'X020_Valor', 'X020_Cidade'),
        'larguras' => array(
            'X020_Nome' => '240',
            'Saiu' => '300',
            'X020_Cor' => '90',
            'X020_Valor' => '0',
            'X020_Cidade' => '12.5',
            'X020_Id' => '-8',
        ),
    ), true, $bancoDaLista());
    $sql = $banco->passos[0] ?? '';
    exigir($status === 200 && ($gravou['ok'] ?? false) === true && str_contains($sql, '{"X020_Nome":240}'), 'largura invalida ou de coluna que a tela nao tem sai: ' . $sql);
    exigir(!str_contains($sql, 'Saiu') && !str_contains($sql, 'X020_Cor') && !str_contains($sql, '12.5') && !str_contains($sql, '-8'), 'o que saiu nao fica no sql: ' . $sql);

    $saiu = array(
        'ordem' => '-X020_Valor',
        'colunas' => '["X020_Cidade","X020_Id","X020_Valor","Saiu"]',
        'escondidas' => '["X020_Valor"]',
        'larguras' => '{"Saiu":300,"X020_Valor":160}',
    );
    $banco = $bancoDaLista($saiu);
    [, $lista] = $pedir('', '', array(), false, $banco);
    exigir(in_array('X020_Nome', $lista['arranjo']['colunas'] ?? array(), true), 'a coluna nova entra');
    exigir(($lista['arranjo']['larguras'] ?? null) === array('X020_Valor' => 160), 'a que saiu leva a largura e a nova entra sem: ' . json_encode($lista['arranjo']['larguras'] ?? null));

    $semLargura = array(
        'ordem' => '',
        'colunas' => '["X020_Id","X020_Nome","X020_Valor","X020_Cidade"]',
        'escondidas' => '[]',
        'larguras' => '{}',
    );
    $banco = $bancoDaLista($semLargura);
    [, $lista] = $pedir('', '', array(), false, $banco);
    exigir(isset($lista['arranjo']) && !isset($lista['arranjo']['larguras']), 'mapa vazio nao vem no json: ' . json_encode($lista['arranjo'] ?? null));

    [$status, $apagou, $banco] = $pedir('', '', array('restaurar' => '1'), true, $bancoDaLista($comLargura));
    exigir($status === 200 && ($apagou['ok'] ?? false) === true && str_contains($banco->passos[0] ?? '', 'DELETE FROM fx_arranjo_grade'), 'restaurar apaga as larguras com o arranjo: ' . ($banco->passos[0] ?? ''));
    $banco = $bancoDaLista();
    [, $lista] = $pedir('', '', array(), false, $banco);
    exigir(!isset($lista['arranjo']), 'depois de restaurar nao ha largura');

    $numa = $bancoDaLista($comLargura);
    $outra = $bancoDaLista($comLargura);
    [, $listaNuma] = $pedir('', '', array(), false, $numa, 7, array(20, 22), 3);
    [, $listaOutra] = $pedir('', '', array(), false, $outra, 7, array(20, 22), 1);
    exigir(($listaNuma['arranjo']['larguras'] ?? null) === array('X020_Id' => 80, 'X020_Nome' => 240), 'a largura volta na empresa');
    exigir(($listaOutra['arranjo']['larguras'] ?? null) === ($listaNuma['arranjo']['larguras'] ?? null) && $numa->ultima('fx_arranjo_grade') === $outra->ultima('fx_arranjo_grade'), 'outra empresa le a mesma largura: ' . $outra->ultima('fx_arranjo_grade'));
    $banco = $bancoDaLista($comLargura);
    [, $alheia] = $pedir('', '', array(), false, $banco, 8);
    exigir(!isset($alheia['arranjo']) && str_contains($banco->ultima('fx_arranjo_grade'), 'usuario_id = 8'), 'outra conta nao ve a largura');

    $banco = $bancoDaLista($comLargura);
    [, $aba] = $pedir('lista/inativas', '', array(), false, $banco);
    exigir(($aba['arranjo']['larguras'] ?? null) === array('X020_Cidade' => 220), 'a aba tem a largura dela: ' . json_encode($aba['arranjo']['larguras'] ?? null));
    [, $principal] = $pedir('', '', array(), false, $banco);
    exigir(($principal['arranjo']['larguras'] ?? null) === array('X020_Id' => 80, 'X020_Nome' => 240), 'a principal nao usa a largura da aba');
    $banco = $bancoDaLista($comLargura);
    [, $filha] = $pedir('filha/contatos/5', '', array(), false, $banco);
    [, $filha9] = $pedir('filha/contatos/9', '', array(), false, $banco);
    exigir(($filha['arranjo']['larguras'] ?? null) === array('X022_Nome' => 200) && ($filha9['arranjo']['larguras'] ?? null) === array('X022_Nome' => 200), 'qualquer pai le a largura da filha');
    [, $pai] = $pedir('', '', array(), false, $banco);
    exigir(($pai['arranjo']['larguras']['X020_Nome'] ?? null) === 240 && !isset($pai['arranjo']['larguras']['X022_Nome']), 'o pai nao usa a largura da filha');

    $banco = $bancoDaLista();
    $pedir('', '', array(
        'colunas' => array('X020_Id', 'X020_Nome', 'X020_Valor', 'X020_Cidade'),
        'larguras' => array('X020_Nome' => '200'),
    ), true, $banco);
    $pedir('', '', array(
        'colunas' => array('X020_Id', 'X020_Nome', 'X020_Valor', 'X020_Cidade'),
        'larguras' => array('X020_Nome' => '360'),
    ), true, $banco);
    $ultima = $banco->passos[1] ?? '';
    exigir(str_contains($ultima, '{"X020_Nome":360}') && str_contains($ultima, 'larguras = VALUES(larguras)'), 'vale a ultima largura gravada: ' . $ultima);

    $falha = $bancoDaLista();
    $falha->recusar = array('INSERT INTO fx_arranjo_grade');
    [$status, $erro] = $pedir('', '', array(
        'colunas' => array('X020_Id', 'X020_Nome', 'X020_Valor', 'X020_Cidade'),
        'larguras' => array('X020_Nome' => '240'),
    ), true, $falha);
    exigir($status === 500 && ($erro['erro'] ?? '') !== '' && $falha->passos === array(), 'falha ao gravar a largura: ' . json_encode($erro));
    exigir($pedir('', '', array('larguras' => array('X020_Nome' => '240')), true, $bancoDaLista(), 7, array())[0] === 403, 'sem a C029 nao grava a largura');
    $semLista = Rota::atender(false, new BancoFalso(), '', '', modulo: 'tst', tela: 'tst020', formato: 'json');
    $semGravar = Rota::atender(false, new BancoFalso(), '', '', array('larguras' => array('X020_Nome' => '240')), modulo: 'tst', tela: 'tst020', formato: 'json', envio: true);
    exigir($semLista['status'] === 401 && $semGravar['status'] === 401 && $semLista['corpo'] === $semGravar['corpo'], 'sem sessao, gravar a largura recusa como a lista');

    // A coluna congelada é uma só, no arranjo. Congelar não muda a ordem das colunas.
    // O CSV segue essa ordem. Esconder guarda. A que saiu leva o congelamento, e a nova
    // não nasce presa. Restaurar solta. Outra conta não vê; outra empresa, a aba e a filha seguem a linha.
    [$status, $gravou, $banco] = $pedir('', '', array(
        'colunas' => array('X020_Id', 'X020_Nome', 'X020_Valor', 'X020_Cidade'),
        'escondidas' => array(),
        'congelada' => 'X020_Nome',
    ), true, $bancoDaLista());
    $sql = $banco->passos[0] ?? '';
    exigir($status === 200 && ($gravou['ok'] ?? false) === true, 'a coluna congelada grava: ' . json_encode($gravou));
    exigir(str_contains($sql, '["X020_Id","X020_Nome","X020_Valor","X020_Cidade"]'), 'congelar nao muda a ordem: ' . $sql);
    exigir(str_contains($sql, "'X020_Nome')") && str_contains($sql, 'congelada = VALUES(congelada)'), 'grava uma coluna: ' . $sql);
    $comCongelada = array(
        'ordem' => '',
        'colunas' => '["X020_Id","X020_Nome","X020_Valor","X020_Cidade"]',
        'escondidas' => '[]',
        'larguras' => '{}',
        'congelada' => 'X020_Nome',
    );
    $banco = $bancoDaLista($comCongelada);
    [, $lista] = $pedir('', '', array(), false, $banco);
    exigir(($lista['arranjo']['colunas'] ?? null) === array('X020_Id', 'X020_Nome', 'X020_Valor', 'X020_Cidade'), 'a ordem gravada continua a mesma');
    exigir(($lista['arranjo']['congelada'] ?? null) === 'X020_Nome', 'abrir de novo traz a coluna congelada: ' . json_encode($lista['arranjo'] ?? null));
    $banco = $bancoDaLista($comCongelada);
    $resposta = $csv($banco, 'csv', '');
    exigir($resposta['corpo'] === "Código,Nome,Valor,Cidade\n1,Ana,10,Poa", 'o csv nao muda por causa da coluna congelada: ' . $resposta['corpo']);

    $banco = $bancoDaLista();
    $pedir('', '', array(
        'colunas' => array('X020_Id', 'X020_Nome', 'X020_Valor', 'X020_Cidade'),
        'congelada' => 'X020_Nome',
    ), true, $banco);
    $pedir('', '', array(
        'colunas' => array('X020_Id', 'X020_Nome', 'X020_Valor', 'X020_Cidade'),
        'congelada' => 'X020_Cidade',
    ), true, $banco);
    $ultima = $banco->passos[1] ?? '';
    exigir(str_contains($ultima, "'X020_Cidade')") && !str_contains($ultima, "'X020_Nome')"), 'congelar outra substitui: ' . $ultima);
    $pedir('', '', array(
        'colunas' => array('X020_Id', 'X020_Nome', 'X020_Valor', 'X020_Cidade'),
    ), true, $banco);
    $solta = $banco->passos[2] ?? '';
    exigir(str_contains($solta, "'{}', '')") && str_contains($solta, 'congelada = VALUES(congelada)'), 'gravar sem o campo solta: ' . $solta);

    [$status, $gravou, $banco] = $pedir('', '', array(
        'colunas' => array('X020_Id', 'X020_Nome', 'X020_Valor', 'X020_Cidade'),
        'escondidas' => array('X020_Nome'),
        'congelada' => 'X020_Nome',
    ), true, $bancoDaLista());
    $sql = $banco->passos[0] ?? '';
    exigir($status === 200 && ($gravou['ok'] ?? false) === true && str_contains($sql, '["X020_Nome"]') && str_contains($sql, "'X020_Nome')"), 'esconder guarda o congelamento: ' . $sql);
    $escondidaPresa = array(
        'ordem' => '',
        'colunas' => '["X020_Id","X020_Nome","X020_Valor","X020_Cidade"]',
        'escondidas' => '["X020_Nome"]',
        'congelada' => 'X020_Nome',
    );
    $banco = $bancoDaLista($escondidaPresa);
    [, $lista] = $pedir('', '', array(), false, $banco);
    exigir(($lista['arranjo']['congelada'] ?? null) === 'X020_Nome' && ($lista['arranjo']['escondidas'] ?? null) === array('X020_Nome'), 'a escondida volta presa: ' . json_encode($lista['arranjo'] ?? null));
    $banco = $bancoDaLista($escondidaPresa);
    $resposta = $csv($banco, 'csv', '');
    exigir($resposta['corpo'] === "Código,Valor,Cidade\n1,10,Poa", 'o csv da escondida presa continua sem ela: ' . $resposta['corpo']);

    [$status, $gravou, $banco] = $pedir('', '', array(
        'colunas' => array('X020_Id', 'X020_Nome', 'X020_Valor', 'X020_Cidade'),
        'congelada' => 'Saiu',
    ), true, $bancoDaLista());
    $sql = $banco->passos[0] ?? '';
    exigir($status === 200 && ($gravou['ok'] ?? false) === true && !str_contains($sql, 'Saiu'), 'coluna que a tela nao tem nao congela: ' . $sql);
    $saiu = array(
        'ordem' => '',
        'colunas' => '["X020_Cidade","X020_Id","X020_Valor","Saiu"]',
        'escondidas' => '[]',
        'congelada' => 'Saiu',
    );
    $banco = $bancoDaLista($saiu);
    [, $lista] = $pedir('', '', array(), false, $banco);
    exigir(in_array('X020_Nome', $lista['arranjo']['colunas'] ?? array(), true), 'a coluna nova entra');
    exigir(!isset($lista['arranjo']['congelada']), 'a que saiu leva o congelamento e a nova nao nasce presa: ' . json_encode($lista['arranjo'] ?? null));

    $semPresa = array(
        'ordem' => '',
        'colunas' => '["X020_Id","X020_Nome","X020_Valor","X020_Cidade"]',
        'escondidas' => '[]',
        'congelada' => '',
    );
    $banco = $bancoDaLista($semPresa);
    [, $lista] = $pedir('', '', array(), false, $banco);
    exigir(isset($lista['arranjo']) && !isset($lista['arranjo']['congelada']), 'vazia nao vem no json: ' . json_encode($lista['arranjo'] ?? null));

    [$status, $apagou, $banco] = $pedir('', '', array('restaurar' => '1'), true, $bancoDaLista($comCongelada));
    exigir($status === 200 && ($apagou['ok'] ?? false) === true && str_contains($banco->passos[0] ?? '', 'DELETE FROM fx_arranjo_grade'), 'restaurar solta a coluna congelada com o arranjo: ' . ($banco->passos[0] ?? ''));
    $banco = $bancoDaLista();
    [, $lista] = $pedir('', '', array(), false, $banco);
    exigir(!isset($lista['arranjo']), 'depois de restaurar nao ha coluna congelada');

    $numa = $bancoDaLista($comCongelada);
    $outra = $bancoDaLista($comCongelada);
    [, $listaNuma] = $pedir('', '', array(), false, $numa, 7, array(20, 22), 3);
    [, $listaOutra] = $pedir('', '', array(), false, $outra, 7, array(20, 22), 1);
    exigir(($listaNuma['arranjo']['congelada'] ?? null) === 'X020_Nome', 'a coluna congelada volta na empresa');
    exigir(($listaOutra['arranjo']['congelada'] ?? null) === 'X020_Nome' && $numa->ultima('fx_arranjo_grade') === $outra->ultima('fx_arranjo_grade'), 'outra empresa le a mesma coluna congelada: ' . $outra->ultima('fx_arranjo_grade'));
    $banco = $bancoDaLista($comCongelada);
    [, $alheia] = $pedir('', '', array(), false, $banco, 8);
    exigir(!isset($alheia['arranjo']) && str_contains($banco->ultima('fx_arranjo_grade'), 'usuario_id = 8'), 'outra conta nao ve a coluna congelada');

    $banco = $bancoDaLista($comCongelada);
    [, $aba] = $pedir('lista/inativas', '', array(), false, $banco);
    exigir(($aba['arranjo']['congelada'] ?? null) === 'X020_Cidade', 'a aba tem a coluna congelada dela: ' . json_encode($aba['arranjo']['congelada'] ?? null));
    [, $principal] = $pedir('', '', array(), false, $banco);
    exigir(($principal['arranjo']['congelada'] ?? null) === 'X020_Nome', 'a principal nao usa a coluna congelada da aba');
    $banco = $bancoDaLista($comCongelada);
    [, $filha] = $pedir('filha/contatos/5', '', array(), false, $banco);
    [, $filha9] = $pedir('filha/contatos/9', '', array(), false, $banco);
    exigir(($filha['arranjo']['congelada'] ?? null) === 'X022_Nome' && ($filha9['arranjo']['congelada'] ?? null) === 'X022_Nome', 'qualquer pai le a coluna congelada da filha');
    [, $pai] = $pedir('', '', array(), false, $banco);
    exigir(($pai['arranjo']['congelada'] ?? null) === 'X020_Nome', 'o pai nao usa a coluna congelada da filha');

    $falha = $bancoDaLista();
    $falha->recusar = array('INSERT INTO fx_arranjo_grade');
    [$status, $erro] = $pedir('', '', array(
        'colunas' => array('X020_Id', 'X020_Nome', 'X020_Valor', 'X020_Cidade'),
        'congelada' => 'X020_Nome',
    ), true, $falha);
    exigir($status === 500 && ($erro['erro'] ?? '') !== '' && $falha->passos === array(), 'falha ao gravar a coluna congelada: ' . json_encode($erro));
    exigir($pedir('', '', array('congelada' => 'X020_Nome', 'colunas' => array('X020_Id', 'X020_Nome', 'X020_Valor', 'X020_Cidade')), true, $bancoDaLista(), 7, array())[0] === 403, 'sem a C029 nao grava a coluna congelada');
    $semLista = Rota::atender(false, new BancoFalso(), '', '', modulo: 'tst', tela: 'tst020', formato: 'json');
    $semGravar = Rota::atender(false, new BancoFalso(), '', '', array('congelada' => 'X020_Nome'), modulo: 'tst', tela: 'tst020', formato: 'json', envio: true);
    exigir($semLista['status'] === 401 && $semGravar['status'] === 401 && $semLista['corpo'] === $semGravar['corpo'], 'sem sessao, gravar a coluna congelada recusa como a lista');

    echo "ok\n";
}
