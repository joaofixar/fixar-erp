<?php

namespace Fx\Prog\Cad\Perfilacessos;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Literal;
use Fx\Framework\Tela\Parte;

/**
 * As opções do menu (C029) com a caixa do perfil (C030), legado cad032GridAcessos
 * (prog/cad/cad032/grid.php:166-247). Só serve como filha da ficha do perfil (cad/perfis).
 */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return self::doTipo('M', $contexto);
    }

    /** $tipo: C029_Flag_Tipo, M nas opções do menu e A nas ações (tab.php:37-38). */
    public static function doTipo(string $tipo, Contexto $contexto): Definicao
    {
        $grade = Construtor::de('C029')
            ->marcacao('C030_Acesso_Liberado', 'Liberado', 'C030', 'C030_C029_Id', 'C030_C021_Id', array('C030_Id_Perfil'))
            ->coluna('C029_Id', 'Código', array('chavePrimaria' => true))
            ->coluna('C029_Grupo', 'Módulo')
            ->coluna('C029_Descricao_Acesso', 'Opção', array('titulo' => true))
            ->filtro('C029_Id', 'Código', 'numero')
            ->filtro('C029_Grupo', 'Módulo')
            ->filtro('C029_Descricao_Acesso', 'Opção')
            ->onde('C029_Flag_Tipo = ' . Literal::texto($tipo))
            ->ordenar('C029_Grupo, C029_Id');
        // grid.php:181: com o sistema por módulos, só os módulos contratados da empresa (C004_Modulos).
        if ($contexto->configuracao('tipoSistema') === 'M') {
            $grade->onde('C029_Flag_Modulo IN (' . implode(', ', self::modulos($contexto)) . ')');
        }
        return $grade->definicao();
    }

    /** @return non-empty-list<string> os módulos da empresa, só números; nenhum vira 0, como no legado. */
    private static function modulos(Contexto $contexto): array
    {
        $linhas = $contexto->banco?->consultar('SELECT C004_Modulos FROM C004 WHERE C004_Id = ?', array((string) $contexto->empresa));
        $modulos = array();
        foreach (explode(',', (string) (is_array($linhas) ? ($linhas[0]['C004_Modulos'] ?? '') : '')) as $modulo) {
            if (ctype_digit(trim($modulo))) {
                $modulos[] = trim($modulo);
            }
        }
        return $modulos === array() ? array('0') : $modulos;
    }
}
