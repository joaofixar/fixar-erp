<?php

namespace Fx\Prog\Cad\Cad007;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Leitor\Programa;
use Fx\Framework\Tela\Parte;

/**
 * O cad007form01 do form.php, com a validação de data da configuracoes/T140.php.
 */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        $definicao = Construtor::doLegado('prog/cad/cad007/form.php', 'cad007form01', $contexto)->definicao();
        foreach (self::camposData($contexto) as $campo) {
            if (isset($definicao->campos[$campo])) {
                $definicao->campos[$campo]['validacao'] = 'data';
            }
        }
        return $definicao;
    }

    /** @return list<string> os campos que a camposTipo da T140 marca como data */
    private static function camposData(Contexto $contexto): array
    {
        $caminho = Programa::raiz($contexto->raiz) . '/configuracoes/T140.php';
        if (!is_file($caminho)) {
            return array();
        }
        $conf = array();
        include $caminho;
        $datas = array();
        foreach (is_array($conf['camposTipo'] ?? null) ? $conf['camposTipo'] : array() as $campo => $tipos) {
            if (in_array('data', (array) $tipos, true)) {
                $datas[] = (string) $campo;
            }
        }
        return $datas;
    }
}
