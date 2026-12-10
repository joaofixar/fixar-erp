<?php

// Ticket 23: a ficha leva listas de outra tela presas ao registro (Contatos do cliente). A filha
// responde pela rota do pai, filha/{nome}/{chave}/, recortada pelo registro: só vê, grava e
// exclui o que é dele.

namespace {
    if (PHP_SAPI !== 'cli') {
        exit(1);
    }

    require_once dirname(__DIR__) . '/autoload.php';
    require_once __DIR__ . '/apoio/teste-de-tela.php';
}

// O pai: o cliente, com a lista de contatos.
namespace Fx\Prog\Tst\Tst011 {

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
            return 11;
        }

        public function titulo(): string
        {
            return 'Clientes';
        }

        public function filhas(): array
        {
            return array(
                'contatos' => array('rotulo' => 'Contatos', 'tela' => 'tst/tst012', 'coluna' => 'X012_X011_Id'),
                'sumida' => array('rotulo' => 'Sumida', 'tela' => 'tst/nada', 'coluna' => 'X_Id'),
            );
        }
    }

    final class Grade implements Parte
    {
        public function definicao(Contexto $contexto): Definicao
        {
            return ConstrutorGrade::de('X011')->coluna('X011_Id', 'Código', array('chavePrimaria' => true))->definicao();
        }
    }

    final class Formulario implements Parte
    {
        public function definicao(Contexto $contexto): Definicao
        {
            return ConstrutorFormulario::de('X011', 'X011_Id')->texto('X011_Nome', 'Nome')->definicao();
        }
    }
}

// A filha: uma tela comum, que não sabe de pai.
namespace Fx\Prog\Tst\Tst012 {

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
            return 12;
        }

        public function titulo(): string
        {
            return 'Contatos';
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
            return ConstrutorGrade::de('X012')
                ->coluna('X012_Id', 'Código', array('chavePrimaria' => true))
                ->coluna('X012_Nome', 'Nome')
                ->onde("X012_Ativo = 'S'")
                ->filtro('X012_Nome', 'Nome')
                ->definicao();
        }
    }

    final class Formulario implements Parte
    {
        public function definicao(Contexto $contexto): Definicao
        {
            return ConstrutorFormulario::de('X012', 'X012_Id')
                ->texto('X012_X011_Id', 'Cliente')
                ->texto('X012_Nome', 'Nome')
                ->definicao();
        }
    }
}

namespace {

    use Fx\Framework\Rota\Tela as Rota;
    use Fx\Framework\Servico\Gravacao;

    // Cliente 5 existe; contato 20 é do 5, contato 21 é do 6.
    $banco = static fn (string $id = '1'): BancoFalso => (new BancoFalso(array(), $id))
        ->quando('FROM X011', static fn (string $sql): array => str_contains($sql, "X011_Id = '5'") ? array(array('X011_Id' => '5', 'X011_Nome' => 'ACME')) : array())
        ->quando("AND X012_X011_Id = '5' LIMIT 1", static fn (string $sql): array => str_contains($sql, "X012_Id = '20'") ? array(array('1' => '1')) : array())
        ->quando('FROM X012', static fn (string $sql): array => str_contains($sql, "X012_Id = '21'")
            ? array(array('X012_Id' => '21', 'X012_X011_Id' => '6', 'X012_Nome' => 'OUTRO', 'X012_Ativo' => 'S'))
            : array(array('X012_Id' => '20', 'X012_X011_Id' => '5', 'X012_Nome' => 'JOSE', 'X012_Ativo' => 'S')));
    $todas = array(11, 12);

    // A ficha do pai diz as listas, com a rota já presa ao registro; a tela que não existe não vai.
    [$status, $ficha] = pedirJson('tst', 'tst011', 'form', 'acaoId=5', permissoes: $todas, banco: $banco());
    exigir($status === 200, 'a ficha abre');
    exigir(($ficha['filhas'] ?? null) === array(array('id' => 'contatos', 'rotulo' => 'Contatos', 'rota' => '/fx/tst/tst011/filha/contatos/5/', 'habilitada' => true, 'edicao' => 'janela')), 'a ficha leva a lista filha: ' . json_encode($ficha['filhas'] ?? null));
    [, $ficha] = pedirJson('tst', 'tst011', 'form', permissoes: $todas, banco: $banco());
    exigir(($ficha['filhas'][0]['habilitada'] ?? null) === false && ($ficha['filhas'][0]['rota'] ?? null) === '', 'na inclusao a lista existe, desabilitada');
    [, $ficha] = pedirJson('tst', 'tst011', 'form', 'acaoId=5', permissoes: array(11), banco: $banco());
    exigir(!isset($ficha['filhas']), 'quem nao abre a filha nao a ve');

    // A lista da filha: só as linhas do pai, dentro do extra da filha.
    $lista = $banco();
    [$status, $dados] = pedirJson('tst', 'tst011', 'filha/contatos/5', permissoes: $todas, banco: $lista);
    exigir($status === 200, 'a lista filha abre: ' . json_encode($dados));
    exigir(str_contains($lista->ultima('LIMIT'), "WHERE X012_Ativo = 'S' AND X012_X011_Id = '5'"), 'o vinculo entra no WHERE: ' . $lista->ultima('LIMIT'));

    // O que não é do pai, ou o pai que não existe, não abre.
    exigir(pedirJson('tst', 'tst011', 'filha/contatos/6', permissoes: $todas, banco: $banco())[0] === 404, 'pai que nao existe');
    exigir(pedirJson('tst', 'tst011', 'filha/nada/5', permissoes: $todas, banco: $banco())[0] === 404, 'filha que a tela nao declara');
    exigir(pedirJson('tst', 'tst011', 'filha/sumida/5', permissoes: $todas, banco: $banco())[0] === 404, 'filha cuja tela nao existe');
    exigir(pedirJson('tst', 'tst011', 'filha/contatos/5/filha/contatos/5', permissoes: $todas, banco: $banco())[0] === 404, 'a filha nao tem filhas');
    exigir(pedirJson('tst', 'tst011', 'filha/contatos/5', permissoes: array(11), banco: $banco())[0] === 403, 'sem a C029 da filha');
    exigir(pedirJson('tst', 'tst011', 'filha/contatos/5', permissoes: array(12), banco: $banco())[0] === 403, 'sem a C029 do pai');
    [$status, $form] = pedirJson('tst', 'tst011', 'filha/contatos/5/form', 'acaoId=20', permissoes: $todas, banco: $banco());
    exigir($status === 200 && $form['chave'] === '20', 'o contato do pai abre');
    exigir(pedirJson('tst', 'tst011', 'filha/contatos/5/form', 'acaoId=21', permissoes: $todas, banco: $banco())[0] === 404, 'o contato de outro pai nao abre');

    // Na inclusão o pai vem oculto, com a chave da rota.
    [, $form] = pedirJson('tst', 'tst011', 'filha/contatos/5/form', permissoes: $todas, banco: $banco());
    $campo = array_column($form['campos'], null, 'id')['X012_X011_Id'] ?? array();
    exigir(($campo['tipo'] ?? '') === 'oculto' && ($campo['valor'] ?? '') === '5', 'o pai vai oculto: ' . json_encode($campo));

    // Gravar: a coluna do pai é a da rota, o que vier no envio não vale.
    [, $resposta, $gravou] = pedirJson('tst', 'tst011', 'filha/contatos/5/form', post: array('X012_X011_Id' => '6', 'X012_Nome' => 'MARIA'), envio: true, permissoes: $todas, banco: $banco('30'));
    exigir(($resposta['ok'] ?? false) === true, 'grava: ' . json_encode($resposta));
    exigir(str_contains($gravou->passos[0] ?? '', "'5'") && !str_contains($gravou->passos[0] ?? '', "'6'"), 'grava com o pai da rota: ' . ($gravou->passos[0] ?? ''));
    [, $resposta, $recusou] = pedirJson('tst', 'tst011', 'filha/contatos/5/form', 'acaoId=21', post: array('X012_Nome' => 'X'), envio: true, permissoes: $todas, banco: $banco());
    exigir(($resposta['ok'] ?? true) === false && $recusou->passos === array(), 'nao altera o contato de outro pai: ' . json_encode($resposta));

    // Excluir o de outro pai é recusado antes de olhar as dependências.
    [, $resposta, $recusou] = pedirJson('tst', 'tst011', 'filha/contatos/5/comando/excluir', post: array('chave' => '21'), envio: true, permissoes: $todas, banco: $banco());
    exigir(($resposta['ok'] ?? true) === false && ($resposta['geral'] ?? '') === Gravacao::FORA_DA_TELA && $recusou->passos === array(), 'nao exclui o contato de outro pai: ' . json_encode($resposta));

    // CSV e PDF: o arquivo da tela filha, recortado pelo pai, com o filtro e a ordem do pedido.
    $arquivo = static function (string $caminho, string $query = '', array $permissoes = array(11, 12), ?BancoFalso $banco = null): array {
        return Rota::atender(
            true,
            $banco ?? (new BancoFalso(array(), '1'))
                ->quando('FROM X011', static fn (string $sql): array => str_contains($sql, "X011_Id = '5'") ? array(array('X011_Id' => '5', 'X011_Nome' => 'ACME')) : array())
                ->quando('FROM X012', static fn (): array => array(array('X012_Id' => '20', 'X012_X011_Id' => '5', 'X012_Nome' => 'JOSE', 'X012_Ativo' => 'S'))),
            $caminho,
            $query,
            permissoes: $permissoes,
            modulo: 'tst',
            tela: 'tst011',
            hardness: array('empresaAtual' => 3),
        );
    };
    $pedido = 'X012_Nome=jose&ordem=-X012_Nome';
    $bancoDoArquivo = (new BancoFalso(array(), '1'))
        ->quando('FROM X011', static fn (string $sql): array => str_contains($sql, "X011_Id = '5'") ? array(array('X011_Id' => '5')) : array())
        ->quando('FROM X012', static fn (): array => array(array('X012_Id' => '20', 'X012_X011_Id' => '5', 'X012_Nome' => 'JOSE', 'X012_Ativo' => 'S')));
    $csv = $arquivo('filha/contatos/5/csv', $pedido, $todas, $bancoDoArquivo);
    exigir($csv['status'] === 200 && ($csv['tipo'] ?? '') === Rota::TIPO_CSV, 'o csv da filha sai como csv: ' . ($csv['tipo'] ?? ''));
    exigir($csv['corpo'] === "Código,Nome\n20,JOSE", 'o csv da filha traz as linhas dela: ' . $csv['corpo']);
    $consulta = $bancoDoArquivo->ultima('ORDER BY 2 DESC');
    exigir(
        $consulta !== '' && str_contains($consulta, "X012_X011_Id = '5'") && str_contains($consulta, "X012_Nome LIKE '%jose%'") && !str_contains($consulta, 'LIMIT'),
        'o csv da filha recorta, filtra e nao pagina: ' . $consulta
    );
    $pdf = $arquivo('filha/contatos/5/pdf', $pedido, $todas, $bancoDoArquivo);
    exigir($pdf['status'] === 200 && ($pdf['tipo'] ?? '') === 'application/pdf' && str_starts_with($pdf['corpo'], '%PDF-'), 'o pdf da filha sai como pdf');
    exigir(str_contains($pdf['disposicao'] ?? '', 'Contatos.pdf'), 'o pdf e da tela filha: ' . ($pdf['disposicao'] ?? ''));
    exigir(str_contains($bancoDoArquivo->ultima('ORDER BY 2 DESC'), "X012_X011_Id = '5'") && !str_contains($bancoDoArquivo->ultima('ORDER BY 2 DESC'), 'LIMIT'), 'o pdf da filha tambem recorta');
    exigir($arquivo('filha/contatos/5/csv', '', array(12))['status'] === 403, 'sem a C029 do pai nao ha csv');
    exigir($arquivo('filha/contatos/5/pdf', '', array(11))['status'] === 403, 'sem a C029 da filha nao ha pdf');
    exigir($arquivo('filha/contatos/6/csv')['status'] === 404 && $arquivo('filha/nada/5/csv')['status'] === 404, 'pai ou filha que nao existe nao tem arquivo');
    $principal = $arquivo('csv');
    exigir($principal['status'] === 200 && ($principal['tipo'] ?? '') === Rota::TIPO_CSV && $principal['corpo'] === 'Código', 'o csv da lista principal continua o da tela: ' . $principal['corpo']);

    echo "ok\n";
}
