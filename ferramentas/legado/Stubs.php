<?php

namespace hardness;

if (!class_exists(Botoes::class, false)) {
    class Botoes
    {
        public static function processar($botoes, $tipo = 'geral', $id = '')
        {
            return '';
        }
    }
}

if (!class_exists(Formulario::class, false)) {
    class Formulario
    {
        public array $formArray = array();

        public function __construct(public string $nome = '')
        {
        }

        public function definirFormularioArray(array $formArray): void
        {
            $this->formArray = $formArray;
        }

        public function processarFormulario($tabela = '', $camposIndividuais = false)
        {
            return false;
        }

        public function formularioID(): string
        {
            return '';
        }

        // Nada foi enviado na captura: campoValorEnviado, campoSetarValor e afins não têm efeito.
        public function __call(string $metodo, array $argumentos): mixed
        {
            return null;
        }
    }
}

if (!function_exists('hardness\\gBotaoAuditoria')) {
    function gBotaoAuditoria($from): void
    {
    }
}

// No legado só escreve o script dos botões anterior/próximo da janela.
if (!function_exists('hardness\\gHabilitaNavegacao')) {
    function gHabilitaNavegacao(...$argumentos): void
    {
    }
}

if (!function_exists('hardness\\gGeraCamposForm')) {
    function gGeraCamposForm(...$argumentos): array
    {
        return array('table' => '', 'pagina' => '');
    }
}

if (!function_exists('hardness\\gProcessaTabs')) {
    function gProcessaTabs($tabsList, &$tabs = null): string
    {
        $GLOBALS['fx_tabs_list'] = $tabsList;
        return '';
    }
}

// A classe do legado (CAD001_) vira a classe final (CAD001) sem personalização.
if (!function_exists('hardness\\definirClasse')) {
    function definirClasse($nome): void
    {
        $final = 'hardness\\' . $nome;
        if (!class_exists($final, false) && class_exists($final . '_', false)) {
            class_alias($final . '_', $final);
        }
    }
}

// A captura só lê a definição: consulta nenhuma chega ao banco.
if (!function_exists('hardness\\mysql_query')) {
    function mysql_query(...$argumentos)
    {
        return false;
    }
}

if (!function_exists('hardness\\mysqli_query')) {
    function mysqli_query(...$argumentos)
    {
        return false;
    }
}

if (!function_exists('hardness\\mysql_fetch_array')) {
    function mysql_fetch_array(...$argumentos)
    {
        return false;
    }
}

if (!function_exists('hardness\\mysql_fetch_assoc')) {
    function mysql_fetch_assoc(...$argumentos)
    {
        return false;
    }
}

if (!function_exists('hardness\\mysql_fetch_row')) {
    function mysql_fetch_row(...$argumentos)
    {
        return false;
    }
}

if (!function_exists('hardness\\mysql_num_rows')) {
    function mysql_num_rows(...$argumentos): int
    {
        return 0;
    }
}

if (!function_exists('hardness\\mysql_real_escape_string')) {
    function mysql_real_escape_string($valor, ...$argumentos): string
    {
        return addslashes((string) $valor);
    }
}

// Devolve a declaração do select; o fx consulta as opções depois (Formulario\Opcoes).
if (!function_exists('hardness\\gGeraSelect')) {
    function gGeraSelect($tabela, $campoId, $campoTxt, $sqlExtra = '', $first = false, ...$argumentos): array
    {
        return array('fxOpcoes' => array(
            'tabela' => (string) $tabela,
            'id' => (string) $campoId,
            'texto' => (string) $campoTxt,
            'extra' => (string) $sqlExtra,
            'primeira' => (bool) $first,
        ));
    }
}

if (!function_exists('hardness\\unique')) {
    function unique(): string
    {
        return 'fx';
    }
}

// A lista de produtos escolhe o modelo (e-Commerce) por esta função. Fora do modelo, vale a grade padrão.
if (!function_exists('hardness\\modoModelo')) {
    function modoModelo(...$argumentos): bool
    {
        return false;
    }
}
