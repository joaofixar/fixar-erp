<?php

namespace Fx\Ferramentas\Legado;

/**
 * Roda um case de grid.php, form.php ou tab.php do Hardness com stubs no lugar do framework do
 * legado e devolve as variáveis que ele declara. Só para o gerador (ferramentas/tela): nenhuma
 * tela lê o legado em execução (docs/adr/0021).
 */
final class Programa
{
    /**
     * $hardness traz o que o legado lê do $g real: C031, empresaAtual, usuarioAtual e c029Ids.
     *
     * shortcut: programa que declara função no case (o grid.php do cad001 declara gridLinha) só é
     * capturado uma vez por processo; basta na web (uma captura por pedido), nos testes use outro processo.
     */
    public static function capturar(
        ?string $raiz,
        string $arquivo,
        string $case,
        ?string $acaoId = null,
        array $hardness = array(),
    ): array {
        require_once __DIR__ . '/Stubs.php';
        $g = $hardness + array(
            'C031' => array(),
            'empresaAtual' => 0,
            'usuarioAtual' => 0,
            'c029Ids' => array(),
        );
        $g += array(
            'r' => array(3 => $case),
            'r_' => $arquivo,
            'divId' => 'fx-div',
            'divIdRoot' => 'fx-raiz',
            'ui' => new class {
                public function gridFiltroExtra(mixed ...$argumentos): string
                {
                    $extra = $argumentos[2] ?? '';
                    return is_string($extra) ? $extra : '';
                }

                public function gridFiltroPrint(mixed $filtro): string
                {
                    return '';
                }

                public function grid(mixed $grid, mixed $dados): array
                {
                    return array('thead' => '', 'tbody' => '', 'tfoot' => '');
                }
            },
            'sqlAuto' => new class {
                public function gerarSQLGrid(mixed ...$argumentos): array|string
                {
                    // O sétimo argumento pede só o SQL, como string (cad002/grid.php:289).
                    if (($argumentos[6] ?? false) === true) {
                        return '';
                    }
                    return array('', array());
                }

                public function pegarSqlCampo(mixed ...$argumentos): string
                {
                    return '0';
                }
            },
            'smarty' => new class {
                public function assign(mixed ...$argumentos): void
                {
                }

                public function display(mixed $template): void
                {
                }

                public function fetch(mixed $template): string
                {
                    return '';
                }
            },
        );
        $r_acaoId = $acaoId;
        $_REQUEST['acaoId'] = $acaoId ?? '';
        unset($_REQUEST['tab']);
        $grid = null;
        $from = null;
        $extra = null;
        $gridFiltro = null;
        $filtroObrigatorio = null;
        $form = null;
        $form_tabela = null;
        $form_campo_pk = null;
        $form_editor = null;
        $tabsList = array();
        $diretorio = getcwd();
        $base = self::raiz($raiz);
        chdir($base);
        // O legado faz "global $g" dentro do case: o global precisa ser o $g da captura.
        $tinhaGlobal = array_key_exists('g', $GLOBALS);
        $globalAnterior = $tinhaGlobal ? $GLOBALS['g'] : null;
        $GLOBALS['g'] = $g;
        ob_start();
        try {
            include $arquivo;
        } finally {
            ob_end_clean();
            if ($tinhaGlobal) {
                $GLOBALS['g'] = $globalAnterior;
            } else {
                unset($GLOBALS['g']);
            }
            if ($diretorio !== false) {
                chdir($diretorio);
            }
        }
        return compact('grid', 'from', 'extra', 'gridFiltro', 'filtroObrigatorio', 'form', 'form_tabela', 'form_campo_pk', 'form_editor');
    }

    public static function raiz(?string $raiz): string
    {
        if ($raiz !== null && $raiz !== '') {
            return $raiz;
        }
        return dirname(__DIR__, 2) . '/src/hardness3';
    }

    public static function texto(string $valor): string
    {
        $valor = str_replace("\r\n", "\n", $valor);
        return str_replace("\r", "\n", $valor);
    }
}
