<?php

namespace Fx\Prog\Est\Conhecimentos;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;

/**
 * Conhecimentos de transporte (est005 do Hardness, menu Estoque > Conhecimentos [22]). A lista, a
 * ficha, o XML e o pagar. O menu abre esta tela (Estoque > Conhecimentos).
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // backend/menu/entradas.php: Estoque > Conhecimentos [22].
        return 22;
    }

    public function nome(): string
    {
        return 'Conhecimentos';
    }

    public function titulo(): string
    {
        return 'Conhecimento';
    }

    public function edicao(): string
    {
        return 'ficha';
    }

    /** As notas do conhecimento (est005GridCadastroNotasRelacionadas) ao lado da ficha. */
    public function filhas(): array
    {
        return array(
            'notas' => array('rotulo' => 'Notas', 'tela' => 'est/conhecimentosnotas', 'coluna' => 'T085_T084_Id', 'edicao' => 'aoLado'),
        );
    }

    public function comandos(Contexto $contexto, ?string $acaoId): array
    {
        if ($acaoId === null || !$this->regras()->pertence($contexto, $acaoId)) {
            return array();
        }
        return array(
            array('nome' => 'pagar', 'rotulo' => 'Gerar contas a pagar'),
            array('nome' => 'pisCofins', 'rotulo' => 'Atualizar PIS e COFINS'),
            array('nome' => 'cancelar', 'rotulo' => 'Cancelar'),
            array('nome' => 'excluir', 'rotulo' => 'Excluir', 'perigo' => true),
            array('nome' => 'abrir', 'rotulo' => 'Abrir XML', 'arquivo' => true),
        );
    }

    /** est005FormImportarXML: só o XML do CT-e. */
    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        if ($aba !== '') {
            return array();
        }
        return array(array(
            'nome' => 'importarXml',
            'rotulo' => 'Importar XML',
            'onde' => 'lista',
            'campos' => array(
                array('id' => 'xml', 'rotulo' => 'Arquivo', 'tipo' => 'arquivo', 'extensoes' => array('xml')),
            ),
        ));
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        if ($nome === 'importarXml') {
            $arquivo = $dados['xml'] ?? array();
            return Importar::receber($contexto, is_array($arquivo) ? $arquivo : array());
        }
        $id = (string) ($dados['chave'] ?? '');
        return match ($nome) {
            'pagar' => Escrita::pagar($contexto, $id),
            'pisCofins' => Escrita::pisCofins($contexto, $id),
            'cancelar' => Escrita::cancelar($contexto, $id),
            'excluir' => Escrita::excluir($contexto, $id),
            'abrir' => Importar::abrir($contexto, $id),
            default => null,
        };
    }
}
