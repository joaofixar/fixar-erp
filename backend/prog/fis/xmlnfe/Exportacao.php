<?php

namespace Fx\Prog\Fis\Xmlnfe;

use Fx\Dominio\Fiscal\ExportacaoXml;
use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;

/**
 * As telas de exportação de XML (fis007 e est018 do legado): a lista dos documentos da empresa e o
 * comando Exportar XML, que pede o período e devolve o zip. Quem exporta é Fiscal\ExportacaoXml.
 */
abstract class Exportacao extends Base
{
    public const EXPORTAR = 'exportar';

    /** Os campos da janela depois do período e da empresa. */
    abstract protected function campos(Contexto $contexto): array;

    abstract protected function exportar(ExportacaoXml $exportacao, array $dados): array;

    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        if ($aba !== '') {
            return array();
        }
        $empresas = array('' => '');
        foreach ($contexto->banco?->consultar('SELECT C004_Id AS id, C004_Nome_Abreviado AS nome FROM C004 ORDER BY C004_Nome_Abreviado') ?: array() as $linha) {
            $empresas[(string) $linha['id']] = (string) $linha['nome'];
        }
        return array(array(
            'nome' => self::EXPORTAR,
            'rotulo' => 'Exportar XML',
            'onde' => 'lista',
            'arquivo' => true,
            'campos' => array_merge(array(
                array('id' => 'inicio', 'rotulo' => 'Data inicial', 'tipo' => 'data', 'obrigatorio' => true),
                array('id' => 'fim', 'rotulo' => 'Data final', 'tipo' => 'data', 'obrigatorio' => true),
                array('id' => 'empresa', 'rotulo' => 'Empresa', 'tipo' => 'escolha', 'opcoes' => $empresas, 'valor' => (string) $contexto->empresa, 'obrigatorio' => true),
            ), $this->campos($contexto)),
        ));
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        if ($nome !== self::EXPORTAR) {
            return null;
        }
        if ($contexto->banco === null || $contexto->dados === '') {
            return array('ok' => false, 'geral' => 'A base não tem pasta de dados.');
        }
        return $this->exportar(new ExportacaoXml($contexto->banco, ExportacaoXml::pastaDoLegado($contexto->dados)), $dados);
    }

    /** Sim e não, com o não primeiro, como o checkbox desmarcado do legado. */
    protected static function simNao(string $id, string $rotulo): array
    {
        return array('id' => $id, 'rotulo' => $rotulo, 'tipo' => 'escolha', 'opcoes' => array('N' => 'Não', 'S' => 'Sim'), 'valor' => 'N');
    }
}
