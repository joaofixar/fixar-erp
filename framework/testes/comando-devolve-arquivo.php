<?php

// Ticket 29: o comando devolve um arquivo. A resposta JSON leva só o nome e o endereço de uso
// único na rota da tela; o GET nesse endereço serve o arquivo uma vez, com a permissão da tela,
// e só na pasta da pessoa que pediu.

namespace {
    if (PHP_SAPI !== 'cli') {
        exit(1);
    }

    require_once dirname(__DIR__) . '/autoload.php';
    require_once __DIR__ . '/apoio/teste-de-tela.php';
}

namespace Fx\Prog\Tst\Tst016 {

    use Fx\Framework\Construtor\Grade as ConstrutorGrade;
    use Fx\Framework\Contexto;
    use Fx\Framework\Definicao;
    use Fx\Framework\Tela\Base;
    use Fx\Framework\Tela\Parte;

    final class Tela extends Base
    {
        public function permissao(): ?int
        {
            return 16;
        }

        public function titulo(): string
        {
            return 'Relatórios';
        }

        public function comandosDaLista(Contexto $contexto, string $aba): array
        {
            return array(
                array('nome' => 'imprimir', 'rotulo' => 'Imprimir', 'onde' => 'lista'),
                array('nome' => 'pagina', 'rotulo' => 'Página', 'onde' => 'lista'),
            );
        }

        public function comando(string $nome, Contexto $contexto, array $dados): ?array
        {
            return match ($nome) {
                'imprimir' => array('ok' => true, 'chave' => '', 'arquivo' => array('nome' => 'Relatório "março"/2026.pdf', 'tipo' => 'application/pdf', 'conteudo' => "%PDF-1.4\nfalso")),
                'pagina' => array('ok' => true, 'chave' => '', 'arquivo' => array('nome' => 'x.html', 'tipo' => 'text/html', 'conteudo' => '<script>alert(1)</script>')),
                default => null,
            };
        }
    }

    final class Grade implements Parte
    {
        public function definicao(Contexto $contexto): Definicao
        {
            return ConstrutorGrade::de('X016')->coluna('X016_Id', 'Id', array('chavePrimaria' => true))->definicao();
        }
    }
}

namespace {

    use Fx\Framework\Rota\Tela as Rota;
    use Fx\Framework\Servico\Json;

    $raiz = sys_get_temp_dir() . '/fx-entregas-' . getmypid();
    $pastaDo = static fn (int $usuario): string => $raiz . '/' . $usuario . '/entregas';
    $baixar = static fn (string $rota, array $permissoes = array(16), int $usuario = 7): array => Rota::atender(
        true,
        banco: new BancoFalso(),
        caminho: substr($rota, strlen('/fx/tst/tst016/')),
        permissoes: $permissoes,
        modulo: 'tst',
        tela: 'tst016',
        usuario: $usuario,
        diretorioEntregas: $pastaDo($usuario),
    );

    // O comando responde o endereço, não o conteúdo.
    [, $resposta] = pedirJson('tst', 'tst016', 'comando/imprimir', post: array('aba' => ''), envio: true, permissoes: array(16), entregas: $pastaDo(7));
    $rota = $resposta['arquivo']['rota'] ?? '';
    exigir(($resposta['ok'] ?? false) === true && preg_match('#^/fx/tst/tst016/arquivo/[a-f0-9]{32}/$#', $rota) === 1, 'o comando devolve o endereco: ' . json_encode($resposta));
    exigir(!str_contains(json_encode($resposta), 'PDF-1.4'), 'o conteudo nao vai no JSON');

    // Outra pessoa, ou quem não tem a C029 da tela, não abre.
    exigir($baixar($rota, array(16), 8)['status'] === 404, 'a chave nao vale na pasta de outro usuario');
    exigir($baixar($rota, array())['status'] === 403, 'sem a C029 da tela');

    // O dono abre uma vez: o PDF no navegador, com o nome sem barra nem aspas.
    $arquivo = $baixar($rota);
    exigir($arquivo['status'] === 200 && $arquivo['corpo'] === "%PDF-1.4\nfalso" && $arquivo['tipo'] === 'application/pdf', 'serve o arquivo: ' . json_encode($arquivo));
    exigir(str_starts_with($arquivo['disposicao'], 'inline; filename="Relat_rio_mar_o2026.pdf"; filename*=UTF-8\'\'Relat%C3%B3rio%20mar%C3%A7o2026.pdf'), 'o nome no cabecalho: ' . $arquivo['disposicao']);
    exigir($baixar($rota)['status'] === 404, 'a segunda vez nao serve');
    exigir(glob($pastaDo(7) . '/*') === array(), 'nada fica na pasta');

    // O tipo fora da lista sai como download genérico: a tela não serve HTML pela rota.
    [, $resposta] = pedirJson('tst', 'tst016', 'comando/pagina', post: array('aba' => ''), envio: true, permissoes: array(16), entregas: $pastaDo(7));
    $pagina = $baixar($resposta['arquivo']['rota']);
    exigir($pagina['tipo'] === 'application/octet-stream' && str_starts_with($pagina['disposicao'], 'attachment;'), 'html vira download: ' . json_encode($pagina));

    // Sem pasta, o comando não finge que entregou.
    [, $resposta] = pedirJson('tst', 'tst016', 'comando/imprimir', post: array('aba' => ''), envio: true, permissoes: array(16));
    exigir($resposta === array('ok' => false, 'geral' => Json::SEM_ENTREGA), 'sem pasta: ' . json_encode($resposta));

    // Chave que não existe, ou fora do formato, não acha.
    exigir($baixar('/fx/tst/tst016/arquivo/' . str_repeat('a', 32) . '/')['status'] === 404, 'chave inexistente');
    exigir(!isset($baixar('/fx/tst/tst016/arquivo/../../x/')['disposicao']), 'chave fora do formato nao e entrega');

    foreach (array(7, 8) as $usuario) {
        @rmdir($pastaDo($usuario));
        @rmdir($raiz . '/' . $usuario);
    }
    @rmdir($raiz);
    echo "ok\n";
}
