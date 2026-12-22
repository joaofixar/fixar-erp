<?php

namespace Fx\Prog\Est\Expedicao;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;

/**
 * Expedição de mercadorias no desktop novo (o est002 do Hardness, menu Estoque > Expedição [20]).
 *
 * As abas seguem as etapas do pedido depois do Liberar para Expedição (docs/adr/0036), sem a
 * etapa Imprimir: Separação (status 1 e 2), Conferência (10), Emitir NF (3), Notas (4 com a NF-e
 * ainda sem autorização) e Aguardando coleta (4 com a NF-e autorizada).
 * Imprimir o pedido é um comando de qualquer aba, não uma etapa. A ficha mostra o pedido e os
 * itens, só para consulta, e os comandos da etapa: Separado, Conferido, Imprimir pedido.
 */
final class Tela extends Base
{
    public const ABAS = array(
        'conferencia' => 'Conferência',
        'emitir' => 'Emitir NF',
        // A nota gerada até a Sefaz autorizar (docs/adr/0040).
        'notas' => 'Notas',
        'coleta' => 'Aguardando coleta',
    );

    public function permissao(): ?int
    {
        // menu.php: Estoque > Expedição Mercadorias [20].
        return 20;
    }

    public function nome(): string
    {
        return 'Separação';
    }

    public function titulo(): string
    {
        return 'Pedido';
    }

    /** É uma fila: o pedido chega pelo Liberar para Expedição. */
    public function inclui(): bool
    {
        return false;
    }

    public function tituloEditar(): string
    {
        return 'Pedido';
    }

    public function edicao(): string
    {
        return 'ficha';
    }

    public function abasDaLista(): array
    {
        // O que o est002/tab.php ainda guardava, na mesma permissão 20. Cada uma é outra tela
        // porque grava outra tabela (T007, T005, T238, T268) ou lança o movimento do item.
        return self::ABAS + array(
            'coletados' => array('rotulo' => 'Coletados', 'tela' => 'est/coletados'),
            'divergencias' => array('rotulo' => 'Divergências', 'tela' => 'est/divergenciaspedido'),
            'geral' => array('rotulo' => 'Geral', 'tela' => 'est/geral'),
            'retornados' => array('rotulo' => 'Pedidos retornados', 'tela' => 'est/retornados'),
            'correios' => array('rotulo' => 'Correios', 'tela' => 'est/correios'),
        );
    }

    public function gradeDaAba(string $nome, Contexto $contexto): ?Definicao
    {
        return isset(self::ABAS[$nome]) ? Grade::daEtapa($contexto, $nome) : null;
    }

    public function filhas(): array
    {
        return array('itens' => array(
            'rotulo' => 'Itens',
            'tela' => 'est/expedicaoitens',
            'coluna' => 'T006_T005_Id',
        ));
    }

    public function cabecalho(Contexto $contexto, array $valores, ?string $acaoId): array
    {
        $pedido = $acaoId === null ? null : Acoes::pedido($contexto, $acaoId);
        if ($pedido === null) {
            return array();
        }
        return array(
            'titulo' => 'Pedido ' . $pedido['T005_Id'] . ' · ' . trim((string) ($pedido['D024_Nome_Fantasia'] ?? '')),
            'resumo' => array(
                array('rotulo' => 'Vendedor', 'valor' => trim((string) ($pedido['Vendedor'] ?? ''))),
                array('rotulo' => 'Transportadora', 'valor' => trim((string) ($pedido['D022_Nome_Empresa'] ?? ''))),
                array('rotulo' => 'Valor', 'valor' => number_format((float) ($pedido['T005_Valor_Total'] ?? 0), 2, ',', '.')),
            ),
            'selos' => array(Acoes::nomeDaEtapa((string) ($pedido['T005_Flag_Status'] ?? ''), (string) ($pedido['T005_Nome_Status'] ?? ''))),
        );
    }

    public function comandos(Contexto $contexto, ?string $acaoId): array
    {
        $pedido = $acaoId === null ? null : Acoes::pedido($contexto, $acaoId);
        if ($pedido === null) {
            return array();
        }
        return Acoes::daFicha($contexto, $pedido);
    }

    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        return Acoes::daLista($contexto, $aba);
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        return Acoes::executar($nome, $contexto, $dados);
    }
}
