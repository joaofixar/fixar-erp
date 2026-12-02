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
    }
}

if (!function_exists('hardness\\gBotaoAuditoria')) {
    function gBotaoAuditoria($from): void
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

if (!function_exists('hardness\\unique')) {
    function unique(): string
    {
        return 'fx';
    }
}
