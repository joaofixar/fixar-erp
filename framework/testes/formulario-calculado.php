<?php

// O formulário calculado pelo servidor: ao sair do campo que 'calcula', POST form/calcular/ devolve
// o que Regras::calcular trocou; a gravação refaz a conta e não confia no navegador.

namespace {
    if (PHP_SAPI !== 'cli') {
        exit(1);
    }

    // A tela de teste estende o framework: o autoload vem antes dela.
    require_once dirname(__DIR__) . '/autoload.php';
    require_once __DIR__ . '/apoio/teste-de-tela.php';
}

namespace Fx\Prog\Tst\Tst004 {

    use Fx\Framework\Construtor\Formulario as Construtor;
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
            return 'Formulário calculado';
        }

        public function desenho(): string
        {
            return 'react';
        }
    }

    final class Formulario implements Parte
    {
        public function definicao(Contexto $contexto): Definicao
        {
            return Construtor::de('X004', 'X004_Id')
                ->texto('X004_Nome', 'Nome', array('calcula' => true))
                ->texto('X004_Fantasia', 'Fantasia')
                ->texto('X004_Trava', 'Trava', array('readonly' => true))
                ->obrigatorio('X004_Fantasia')
                ->definicao();
        }
    }

    final class Regras extends RegrasBase
    {
        /** @var list<string> o $campo de cada chamada */
        public static array $campos = array();

        public function pertence(Contexto $contexto, string $id): bool
        {
            return $id === '2';
        }

        public function calcular(Contexto $contexto, array $valores, string $campo): array
        {
            self::$campos[] = $campo;
            $saida = array('X004_Trava' => 'X', 'X004_Fora' => 'Y');
            if (($valores['X004_Fantasia'] ?? '') === '') {
                $saida['X004_Fantasia'] = (string) ($valores['X004_Nome'] ?? '');
            }
            return array('valores' => $saida, 'aviso' => $campo === '' ? '' : 'Calculado.');
        }
    }
}

namespace {

    use Fx\Framework\Servico\Gravacao;
    use Fx\Prog\Tst\Tst004\Regras;

    [$status, $ficha] = pedirJson('tst', 'tst004', 'form', permissoes: array(5));
    $porId = array_column($ficha['campos'] ?? array(), null, 'id');
    exigir($status === 200 && ($porId['X004_Nome']['calcula'] ?? false) === true, 'o campo que calcula se diz no contrato');
    exigir(!isset($porId['X004_Fantasia']['calcula']), 'o que nao calcula nao leva a marca');

    $calcular = static function (array $post, array $permissoes = array(5)): array {
        Regras::$campos = array();
        [$status, $resposta] = pedirJson('tst', 'tst004', 'form/calcular', post: $post, envio: true, permissoes: $permissoes);
        return array($status, $resposta);
    };

    [$status, $resposta] = $calcular(array('campo' => 'X004_Nome', 'X004_Nome' => 'ACME', 'X004_Fantasia' => ''));
    exigir($status === 200 && ($resposta['valores'] ?? null) === array('X004_Fantasia' => 'ACME'), 'devolve o que a regra trocou, so em campo da tela que se edita');
    exigir(($resposta['aviso'] ?? '') === 'Calculado.' && Regras::$campos === array('X004_Nome'), 'leva o aviso e diz a regra de onde a pessoa saiu');

    [, $resposta] = $calcular(array('campo' => 'X004_Nome', 'X004_Nome' => 'ACME', 'X004_Fantasia' => 'JA TEM'));
    exigir(($resposta['valores'] ?? null) === array(), 'nada a trocar, valores vazio');

    [$status] = $calcular(array('campo' => 'X004_Fantasia', 'X004_Fantasia' => ''));
    exigir($status === 404 && Regras::$campos === array(), 'campo que nao calcula nao chega a regra');

    [, $resposta] = $calcular(array('campo' => 'X004_Nome', 'acaoId' => '3', 'X004_Nome' => 'ACME', 'X004_Fantasia' => ''));
    exigir(($resposta['aviso'] ?? '') === Gravacao::FORA_DA_TELA && Regras::$campos === array(), 'registro de fora nao calcula');

    [$status] = $calcular(array('campo' => 'X004_Nome'), array());
    exigir($status === 403, 'sem a C029 da tela nao calcula');

    Regras::$campos = array();
    [$status, $resposta, $banco] = pedirJson('tst', 'tst004', 'form', post: array('X004_Nome' => 'ACME', 'X004_Fantasia' => '', 'X004_Trava' => 'Z'), envio: true, permissoes: array(5), banco: new BancoFalso(array(), '9'));
    exigir(($resposta['ok'] ?? false) === true && Regras::$campos === array(''), 'a gravacao calcula de novo, sem campo de origem');
    $insert = (string) ($banco->passos[0] ?? '');
    exigir(str_starts_with($insert, 'INSERT INTO X004 ') && substr_count($insert, "'ACME'") === 2, 'o calculado entra no INSERT e passa pelo obrigatorio');
    exigir(!str_contains($insert, "'X'") && !str_contains($insert, "'Y'"), 'somente leitura e campo de fora nao sao gravados pelo calculo');

    echo "ok\n";
}
