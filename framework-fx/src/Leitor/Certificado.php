<?php

namespace Fx\Framework\Leitor;

use Fx\Framework\Definicao;
use Fx\Framework\Regra\Certificado as RegraCertificado;

final class Certificado
{
    public static function grade(?string $raiz = null): Definicao
    {
        $capturado = self::executar($raiz, 'prog/cad/cad007/grid.php', 'cad007grid01');
        $extra = str_replace("\r\n", "\n", (string) ($capturado['extra'] ?? ''));
        $extra = str_replace("\r", "\n", $extra);
        $definicao = Definicao::grade(
            is_array($capturado['grid'] ?? null) ? $capturado['grid'] : array(),
            (string) ($capturado['from'] ?? ''),
            $extra,
            is_array($capturado['gridFiltro'] ?? null) ? $capturado['gridFiltro'] : array(),
        );
        $definicao->comandos = array(
            array(
                'acao' => 'abrir',
                'quando' => 'incluir',
                'titulo' => 'Certificados',
                'rota' => '/cad/cad007/content/cad007content02/',
                'tamanho' => array(520, 280),
            ),
            array(
                'acao' => 'abrir',
                'quando' => 'clique',
                'titulo' => 'Editar Certificado',
                'rota' => '/cad/cad007/content/cad007content02Editar/',
                'tamanho' => array(1200, 700),
            ),
        );
        $definicao->callbacks = array(
            'campoExclusao' => array(Celulas::class, 'exclusao'),
            'abrirCertificado' => array(Celulas::class, 'abrir'),
        );
        return $definicao;
    }

    public static function formulario(?string $raiz = null): Definicao
    {
        $capturado = self::executar($raiz, 'prog/cad/cad007/form.php', 'cad007form01');
        $form = $capturado['form'] ?? null;
        $abas = (is_object($form) && isset($form->formArray['campos']) && is_array($form->formArray['campos']))
            ? $form->formArray['campos']
            : array();
        $campos = array();
        foreach ($abas as $lista) {
            if (!is_array($lista)) {
                continue;
            }
            foreach ($lista as $id => $campo) {
                if (is_array($campo)) {
                    $campos[$id] = $campo;
                }
            }
        }
        self::aplicarTipoData($raiz, $campos);
        $definicao = Definicao::formulario(
            (string) ($capturado['form_tabela'] ?? ''),
            (string) ($capturado['form_campo_pk'] ?? ''),
            $campos,
        );
        $definicao->travar = array(RegraCertificado::class, 'recusa');
        $definicao->comandos = array(
            array('acao' => 'fechar'),
            array('acao' => 'atualizar', 'alvo' => 'pai'),
        );
        return $definicao;
    }

    public static function abas(?string $acaoId, ?string $raiz = null): array
    {
        $GLOBALS['fx_tabs_list'] = array();
        self::executar($raiz, 'prog/cad/cad007/tab.php', 'cad007tab02', $acaoId);
        $lista = $GLOBALS['fx_tabs_list'];
        $filhas = array();
        if (is_array($lista)) {
            foreach ($lista as $aba) {
                if (!is_array($aba)) {
                    continue;
                }
                $filhas[] = array(
                    'rota' => (string) ($aba[1] ?? ''),
                    'titulo' => (string) ($aba[2] ?? ''),
                );
            }
        }
        return array(
            array(
                'acao' => 'abas',
                'filhas' => $filhas,
            ),
        );
    }

    private static function aplicarTipoData(?string $raiz, array &$campos): void
    {
        $conf = array();
        $caminho = self::raiz($raiz) . '/configuracoes/T140.php';
        if (!is_file($caminho)) {
            return;
        }
        include $caminho;
        if (!isset($conf['camposTipo']) || !is_array($conf['camposTipo'])) {
            return;
        }
        foreach ($conf['camposTipo'] as $campo => $tipos) {
            if (isset($campos[$campo]) && in_array('data', (array) $tipos, true)) {
                $campos[$campo]['validacao'] = 'data';
            }
        }
    }

    private static function executar(?string $raiz, string $arquivo, string $case, ?string $acaoId = null): array
    {
        require_once __DIR__ . '/Stubs.php';
        $g = array(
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
                public function gerarSQLGrid(mixed ...$argumentos): array
                {
                    return array('', array());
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
        $form = null;
        $form_tabela = null;
        $form_campo_pk = null;
        $tabsList = array();
        $diretorio = getcwd();
        $base = self::raiz($raiz);
        chdir($base);
        ob_start();
        try {
            include $arquivo;
        } finally {
            ob_end_clean();
            if ($diretorio !== false) {
                chdir($diretorio);
            }
        }
        return compact('grid', 'from', 'extra', 'gridFiltro', 'form', 'form_tabela', 'form_campo_pk');
    }

    private static function raiz(?string $raiz): string
    {
        if ($raiz !== null && $raiz !== '') {
            return $raiz;
        }
        return dirname(__DIR__, 3) . '/src/hardness3';
    }
}
