<?php

namespace Fx\Prog\Imp\Didespesas;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;

/**
 * As despesas da D.I. (T168, imp003GridDespesasNovo e imp003FormDespesas, src/hardness3/prog/imp/imp003): lista filha
 * de imp/di, com o pacote pronto e a confirmação dos valores pagos.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 49;
    }

    public function nome(): string
    {
        return 'Despesas';
    }

    public function titulo(): string
    {
        return 'Nova despesa';
    }

    public function tituloEditar(): string
    {
        return 'Despesa da D.I.';
    }

    public function exclui(): bool
    {
        return true;
    }

    /** imp003GridDocumentosDespesa (grid.php:931-1003). */
    public function filhas(): array
    {
        return array('documentos' => array('rotulo' => 'Documentos', 'tela' => 'imp/didespesadocumentos', 'coluna' => 'T155_T168_Id'));
    }

    /** Os botões da grade (grid.php:1283-1287); as perguntas que o Hardness faz antes viram campos. */
    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        return array(
            array('nome' => 'pacote', 'rotulo' => 'Incluir pacote', 'onde' => 'lista', 'campos' => array(
                array('id' => 'pacote', 'rotulo' => 'Pacote', 'tipo' => 'escolha', 'opcoes' => Lancamento::pacotes($contexto), 'obrigatorio' => true),
                array('id' => 'anteriores', 'rotulo' => 'Despesas já lançadas', 'tipo' => 'escolha', 'opcoes' => array('manter' => 'Manter', 'excluir' => 'Excluir todas'), 'valor' => 'manter'),
            )),
            array('nome' => 'confirmar', 'rotulo' => 'Confirmar valores', 'onde' => 'lista', 'campos' => array(
                array('id' => 'confirmadas', 'rotulo' => 'Despesas já confirmadas', 'tipo' => 'escolha', 'opcoes' => array('manter' => 'Manter o confirmado', 'trocar' => 'Trocar pelo valor lançado'), 'valor' => 'manter'),
            )),
        );
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        $di = (string) ($dados['pai'] ?? '');
        return match ($nome) {
            'pacote' => Lancamento::pacote($contexto, $di, (string) ($dados['pacote'] ?? ''), ($dados['anteriores'] ?? '') === 'excluir', ($dados['confirmado'] ?? '') === 'S'),
            'confirmar' => Lancamento::confirmar($contexto, $di, ($dados['confirmadas'] ?? '') === 'trocar'),
            default => null,
        };
    }
}
