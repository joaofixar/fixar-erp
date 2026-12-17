<?php

namespace Fx\Prog\Cad\Usuarios;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * Os usuários ativos (C007), legado cad030GridUsuarios (prog/cad/cad030/grid.php:12-147). A conta 63
 * nunca aparece (ADR 0027); o legado a mostrava para a própria 63 (grid.php:14-16).
 */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return self::base('S')
            ->juntar('LEFT JOIN (SELECT C007_Id AS fx_substituto_id, C007_Primeiro_Nome AS fx_substituto FROM C007) substituto ON substituto.fx_substituto_id = C007.C007_Id_Vendedor_Substituto')
            ->coluna('fx_substituto', 'Substituto')
            ->coluna('C007_Data_Alteracao_Senha', 'Alteração senha', array('tipo' => 'data'))
            // As equipes de vendas (fx_equipe, ADR 0061); vazias antes da virada.
            ->coluna("(SELECT GROUP_CONCAT(CONCAT(e.nome, IF(m.papel = 'responsavel', ' (resp.)', '')) ORDER BY e.nome SEPARATOR '; ') FROM fx_equipe_membro m JOIN fx_equipe e ON e.id = m.equipe WHERE m.usuario = C007.C007_Id) AS fx_equipes", 'Equipes')
            ->coluna('C007_Ultimo_Acesso', 'Último acesso', array('tipo' => 'data'))
            ->filtro('C007_Primeiro_Nome', 'Usuário')
            ->filtro('fx_supervisor', 'Supervisor')
            ->filtroEscolha('C007_Flag_Vendedor', 'Tipo', array('N' => 'Normal', 'V' => 'Vendedor', 'C' => 'Comprador', 'S' => 'Supervisor', 'D' => 'Diretoria (importado)'), 'Todos')
            ->definicao();
    }

    /**
     * O comum às duas listas (grid.php:17-31 e 630-648). O supervisor e o substituto são outra C007:
     * entram como tabela derivada, com nomes fx_, para a C007 da lista não ficar ambígua.
     */
    public static function base(string $ativo): Construtor
    {
        return Construtor::de('C007')
            ->juntar('LEFT JOIN (SELECT C007_Id AS fx_supervisor_id, C007_Primeiro_Nome AS fx_supervisor FROM C007) supervisor ON supervisor.fx_supervisor_id = C007.C007_C007_Id')
            ->coluna('C007_Id', 'Id', array('chavePrimaria' => true))
            ->coluna('C007_Primeiro_Nome', 'Usuário', array('titulo' => true))
            ->coluna('C007_Nome', 'Nome completo')
            // campoTipoUsuario (grid_func-callback.php:8-25).
            ->coluna("CASE C007_Flag_Vendedor WHEN 'S' THEN 'SUPERVISOR' WHEN 'V' THEN 'VENDEDOR' WHEN 'D' THEN 'DIRETORIA (IMPORTADO)' WHEN 'N' THEN 'NORMAL' WHEN 'C' THEN 'COMPRADOR' ELSE '' END AS fx_tipo", 'Tipo')
            // validaCampoPerfil (grid_func-callback.php:27-34): empresa - perfil de cada C019. A C004 e a
            // C021 têm collations diferentes (cp1250, latin1): sem o CONVERT o CONCAT falha.
            ->coluna("(SELECT GROUP_CONCAT(CONCAT(CONVERT(IFNULL(C004_Nome_Abreviado, '') USING utf8mb4), ' - ', CONVERT(IFNULL(C021_Nome_Perfil, '') USING utf8mb4)) SEPARATOR '; ') FROM C019 LEFT JOIN C021 ON C021_Id = C019_C021_Id LEFT JOIN C004 ON C004_Id = C019_C004_Id WHERE C019_C007_Id = C007.C007_Id) AS fx_perfis", 'Empresa - Perfil')
            ->coluna('fx_supervisor', 'Supervisor')
            ->onde("C007.C007_Ativo = '" . ($ativo === 'S' ? 'S' : 'N') . "'")
            ->onde("C007.C007_Id <> 63");
    }
}
