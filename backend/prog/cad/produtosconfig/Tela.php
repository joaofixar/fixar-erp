<?php

namespace Fx\Prog\Cad\Produtosconfig;

use Fx\Framework\Contexto;
use Fx\Framework\Literal;
use Fx\Framework\Servico\Importacao;
use Fx\Framework\Tela\Base;

/**
 * Configuração > Produtos (prog/cad/cad023, tab.php). A lista própria é a dos Departamentos (C008,
 * cad023GridTipos); as outras abas abrem a tela de cada cadastro. Das importações, só a de
 * departamentos veio (ticket 33); as outras cinco, Tipos Agregados, Tipos Serviços, Outros
 * Estoques e Embalagens ficaram fora do lote 3.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // backend/menu/entradas.php: Configuração > Produtos [63].
        return 63;
    }

    public function titulo(): string
    {
        return 'Configuração de Produtos';
    }

    public function nome(): string
    {
        return 'Departamentos';
    }

    public function tituloEditar(): string
    {
        return 'Departamento';
    }

    public function exclui(): bool
    {
        return true;
    }

    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        if ($aba !== '') {
            return array();
        }
        return array(array(
            'nome' => 'importar',
            'rotulo' => 'Importar CSV',
            'onde' => 'lista',
            // O layout do cad023ManualCSVDepartamentos (prog/cad/cad023/outro.php:6).
            'descricao' => 'Uma coluna, com o título Departamento na primeira linha e um departamento por linha.',
            'campos' => array(array('id' => 'csv', 'rotulo' => 'Arquivo', 'tipo' => 'arquivo', 'extensoes' => array('csv'))),
        ));
    }

    /**
     * CAD023::importarCSVDepartamentos (bibliotecas/classes/CAD023.php:13): o departamento que já
     * existe na C008 recusa o arquivo inteiro; sem erro, entra tudo numa transação.
     */
    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        if ($nome !== 'importar') {
            return null;
        }
        $lido = Importacao::ler($dados['csv']['origem'], array('Departamento'));
        $erros = $lido['erros'];
        $comandos = array();
        foreach ($lido['linhas'] as $linha) {
            $departamento = $linha['valores']['Departamento'];
            // CAD023.php:84 e 142: a linha sem departamento é pulada.
            if ($departamento === '') {
                continue;
            }
            if ($contexto->banco->consultar('SELECT C008_Id FROM C008 WHERE C008_Tipo = ' . Literal::texto($departamento)) !== array()) {
                $erros[] = array('linha' => $linha['linha'], 'mensagem' => 'Departamento ' . $departamento . ' já está cadastrado.');
            }
            $comandos[] = 'INSERT INTO C008 (C008_Tipo) VALUES (' . Literal::texto($departamento) . ')';
        }
        if ($erros !== array()) {
            return Importacao::recusa($erros);
        }
        $falha = Importacao::gravar($contexto->banco, $comandos);
        return $falha === null ? array('ok' => true, 'chave' => '') : array('ok' => false, 'geral' => $falha);
    }

    public function abasDaLista(): array
    {
        return array(
            'setores' => array('rotulo' => 'Setores', 'tela' => 'cad/setores'),
            'grupos' => array('rotulo' => 'Grupos', 'tela' => 'cad/gruposproduto'),
            'subgrupos' => array('rotulo' => 'Sub-Grupos', 'tela' => 'cad/subgrupos'),
            'aplicacoes' => array('rotulo' => 'Aplicações', 'tela' => 'cad/aplicacoes'),
            'unidades' => array('rotulo' => 'Unidades', 'tela' => 'cad/unidades'),
            'marcas' => array('rotulo' => 'Marcas', 'tela' => 'cad/marcas'),
            'locacoes' => array('rotulo' => 'Locações', 'tela' => 'cad/locacoes'),
        );
    }
}
