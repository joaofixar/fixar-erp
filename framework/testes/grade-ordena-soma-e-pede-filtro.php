<?php

// Ticket 13: a lista ordena pela coluna, soma as colunas de total, pede filtro antes de consultar
// e sai inteira em CSV.

namespace {
    if (PHP_SAPI !== 'cli') {
        exit(1);
    }

    require_once dirname(__DIR__) . '/autoload.php';
    require_once __DIR__ . '/apoio/teste-de-tela.php';
}

namespace Fx\Prog\Tst\Tst006 {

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
            return 5;
        }

        public function titulo(): string
        {
            return 'Lista com totais';
        }
    }

    final class Grade implements Parte
    {
        public function definicao(Contexto $contexto): Definicao
        {
            $grade = Construtor::de('X006')
                ->coluna('X006_Id', 'Código', array('chavePrimaria' => true))
                ->coluna('X006_Nome', 'Nome', array('colunaOrdenar' => false))
                ->coluna('X006_Valor*X006_Qtd as Total', 'Total', array('colunaTotal' => true))
                ->coluna('X006_Peso', 'Peso', array('colunaTotal' => 'S', 'colunaCasasDecimais' => '3'))
                ->filtro('X006_Nome', 'Nome')
                ->ordenar('X006_Id DESC');
            return (Tela::$obrigatorio ? $grade->filtroObrigatorio() : $grade)->definicao();
        }
    }
}

namespace {

    use Fx\Framework\Definicao;
    use Fx\Framework\Grade\Sql;
    use Fx\Framework\Rota\Tela as Rota;
    use Fx\Prog\Tst\Tst006\Tela;

    // SQL: a ordem vai pela posição da coluna no SELECT e troca o ORDER BY da tela.
    $definicao = (new Fx\Prog\Tst\Tst006\Grade())->definicao(new Fx\Framework\Contexto());
    // A coluna de valor soma sem dizer (ADR 0049); a que diz false, a formatada pelo banco e o percentual sem tipo, não.
    exigir(Sql::totaliza(array('colunaValor' => 'X_Valor', 'tipo' => 'numero', 'colunaCasasDecimais' => 2)), 'a coluna de valor soma por padrao');
    exigir(!Sql::totaliza(array('colunaValor' => 'X_Valor', 'tipo' => 'numero', 'colunaCasasDecimais' => 2, 'colunaTotal' => false)), 'a tela desliga a soma');
    exigir(!Sql::totaliza(array('colunaValor' => "FORMAT(X_Valor, 2, 'de_DE') as V", 'tipo' => 'numero', 'colunaCasasDecimais' => 2)), 'a coluna formatada pelo banco nao soma');
    exigir(!Sql::totaliza(array('colunaValor' => 'X_Aliquota', 'colunaCasasDecimais' => 2)), 'o percentual sem tipo numero nao soma');
    exigir(Sql::ordem($definicao, 'Total') === '3 ASC', 'o apelido ordena pela posicao: ' . Sql::ordem($definicao, 'Total'));
    exigir(Sql::ordem($definicao, '-X006_Id') === '1 DESC', 'o menos e decrescente');
    exigir(Sql::ordem($definicao, 'X006_Nome') === '', 'colunaOrdenar false nao ordena');
    exigir(Sql::ordem($definicao, "1; DROP TABLE X") === '', 'o que nao e coluna nao entra');
    exigir(
        Sql::montar($definicao, "X006_Nome LIKE '%a%'", '3 DESC') === "SELECT X006_Id, X006_Nome, X006_Valor*X006_Qtd as Total, X006_Peso FROM X006\nWHERE X006_Nome LIKE '%a%'\nORDER BY 3 DESC",
        'a ordem escolhida troca a da tela: ' . Sql::montar($definicao, "X006_Nome LIKE '%a%'", '3 DESC')
    );
    $comGrupo = Definicao::grade(array(array('colunaValor' => 'A')), 'T', "GROUP BY A\nHAVING COUNT(*) > 1");
    exigir(Sql::montar($comGrupo, '', '1 ASC') === "SELECT A FROM T\nGROUP BY A\nHAVING COUNT(*) > 1\nORDER BY 1 ASC", 'sem ORDER BY na tela a ordem vai no fim');
    exigir(
        Sql::totais($definicao, '') === 'SELECT SUM(fx_total_0) AS fx_total_0, SUM(fx_total_1) AS fx_total_1 FROM (SELECT X006_Id, X006_Nome, X006_Valor*X006_Qtd as Total, X006_Peso, X006_Valor*X006_Qtd AS fx_total_0, X006_Peso AS fx_total_1 FROM X006'
            . "\nORDER BY X006_Id DESC) fx_totais",
        'os totais somam com o mesmo filtro, sem paginar: ' . Sql::totais($definicao, '')
    );
    exigir(Sql::totais(Definicao::grade(array(array('colunaValor' => 'A')), 'T'), '') === '', 'sem coluna de total nao ha soma');

    // A lista em JSON: ordem, colunas ordenaveis e o total no rodape.
    $banco = (new BancoFalso())
        ->quando('fx_totais', array(array('fx_total_0' => '1234.5', 'fx_total_1' => '2')))
        ->quando('COUNT(*)', array(array('n' => '2')))
        ->quando('SELECT', array(array('X006_Id' => '1', 'X006_Nome' => 'a', 'Total' => '10', 'X006_Peso' => '1')));
    [$status, $lista] = pedirJson('tst', 'tst006', '', 'ordem=-Total', permissoes: array(5), banco: $banco);
    exigir($status === 200, 'a lista abre');
    exigir(str_contains($banco->ultima('LIMIT'), "ORDER BY 3 DESC LIMIT 0, 20"), 'a pagina vem na ordem pedida: ' . $banco->ultima('LIMIT'));
    exigir(($lista['ordem'] ?? '') === '-Total', 'a lista diz a ordem em que veio');
    $colunas = array_column($lista['colunas'], null, 'id');
    exigir(($colunas['X006_Id']['ordenavel'] ?? false) === true && !isset($colunas['X006_Nome']['ordenavel']), 'a lista diz quais colunas ordenam');
    exigir(($colunas['Total']['total'] ?? '') === '1.234,50' && ($colunas['X006_Peso']['total'] ?? '') === '2,000', 'o total vem com as casas da coluna, como a celula');
    exigir(!isset($colunas['X006_Id']['total']) && !isset($lista['pedeFiltro']), 'so as colunas de total somam, e a lista nao pede filtro');

    [, $lista] = pedirJson('tst', 'tst006', '', 'ordem=X006_Nome', permissoes: array(5), banco: $banco);
    exigir(!isset($lista['ordem']) && str_contains($banco->ultima('LIMIT'), 'ORDER BY X006_Id DESC LIMIT'), 'coluna que nao ordena fica na ordem da tela');

    $falha = (new BancoFalso())->quando('fx_totais', static fn (): array => array())->quando('SELECT', array());
    [$status, $lista] = pedirJson('tst', 'tst006', '', '', permissoes: array(5), banco: $falha);
    exigir($status === 200 && !isset(array_column($lista['colunas'], null, 'id')['Total']['total']), 'sem a soma a lista abre sem o rodape');

    // Filtro obrigatório: a lista só marca que pede filtro. A frase não vem, e os títulos ficam.
    Tela::$obrigatorio = true;
    $banco = (new BancoFalso())->quando('SELECT', array(array('X006_Id' => '1')));
    [$status, $lista] = pedirJson('tst', 'tst006', '', '', permissoes: array(5), banco: $banco);
    $corpo = json_encode($lista, JSON_UNESCAPED_UNICODE);
    exigir($status === 200 && ($lista['pedeFiltro'] ?? null) === true, 'sem filtro a lista pede filtro, e a marca nao e texto: ' . $corpo);
    exigir(!str_contains((string) $corpo, 'Por favor, utilize o filtro.'), 'a frase da tela nao volta no json: ' . $corpo);
    exigir(
        $banco->ultima('FROM X006') === '' && $lista['linhas'] === array() && $lista['total'] === 0
            && array_column($lista['colunas'], 'rotulo') === array('Código', 'Nome', 'Total', 'Peso'),
        'nao consulta, e os titulos vem mesmo sem linhas: ' . $corpo
    );
    [, $lista] = pedirJson('tst', 'tst006', '', 'X006_Nome=ana', permissoes: array(5), banco: $banco);
    exigir(!isset($lista['pedeFiltro']) && count($lista['linhas']) === 1, 'com filtro a lista consulta e a marca sai');

    // CSV: a lista inteira, na ordem pedida, com o proprio tipo; o filtro obrigatorio nao vale (como o legado).
    $csv = static function (string $caminho, string $query, array $permissoes = array(5)) use (&$banco): array {
        return Rota::atender(
            true,
            $banco,
            $caminho,
            $query,
            permissoes: $permissoes,
            modulo: 'tst',
            tela: 'tst006',
            hardness: array('empresaAtual' => 3),
        );
    };
    $banco->consultas = array();
    $resposta = $csv('csv', 'ordem=-X006_Id');
    exigir($resposta['status'] === 200 && $resposta['tipo'] === Rota::TIPO_CSV, 'o csv sai como csv');
    exigir(str_starts_with($resposta['corpo'], "Código,Nome,Total,Peso\n1,"), 'o csv traz titulos e linhas: ' . $resposta['corpo']);
    $consulta = $banco->ultima('ORDER BY 1 DESC');
    exigir($consulta !== '' && !str_contains($consulta, 'LIMIT'), 'o csv nao pagina e segue a ordem: ' . $consulta);
    exigir($csv('csv', '', array())['status'] === 403, 'sem a C029 da tela nao ha csv');
    exigir($csv('lista/nada/csv', '')['status'] === 404, 'aba que nao existe nao tem csv');

    // PDF (ticket 29): a mesma lista, com o TCPDF; o cabecalho das colunas repete a cada pagina.
    $banco->consultas = array();
    $resposta = $csv('pdf', 'ordem=-X006_Id');
    exigir($resposta['status'] === 200 && $resposta['tipo'] === 'application/pdf' && str_starts_with($resposta['corpo'], '%PDF-'), 'o pdf sai como pdf');
    exigir(str_starts_with($resposta['disposicao'] ?? '', 'inline; filename="'), 'o pdf abre no navegador: ' . ($resposta['disposicao'] ?? ''));
    $consulta = $banco->ultima('ORDER BY 1 DESC');
    exigir($consulta !== '' && !str_contains($consulta, 'LIMIT'), 'o pdf nao pagina e segue a ordem: ' . $consulta);
    $paginas = static fn (string $pdf): int => (int) preg_match_all('#/Type /Page\b(?!s)#', $pdf);
    exigir($paginas($resposta['corpo']) === 1, 'uma linha cabe numa pagina');
    $muitas = array();
    for ($i = 1; $i <= 100; $i++) {
        $muitas[] = array('X006_Id' => (string) $i, 'X006_Nome' => 'Nome ' . $i);
    }
    $banco = (new BancoFalso())->quando('SELECT', $muitas);
    $total = $paginas($csv('pdf', '')['corpo']);
    exigir($total >= 3, '100 linhas pedem paginas: ' . $total);
    exigir($csv('pdf', '', array())['status'] === 403 && $csv('lista/nada/pdf', '')['status'] === 404, 'sem a C029 ou sem a aba nao ha pdf');

    echo "ok\n";
}
