<?php

namespace Fx\Dominio\Notificacoes;

/**
 * Os avisos que o sistema manda (docs/adr/0060): o assunto (o filtro do painel do sino), o tom
 * (a cor do ícone), o rótulo e quem recebe, que a janela de preferências mostra.
 */
final class Tipos
{
    public const ORCAMENTO_APROVADO = 'orcamento_aprovado';
    public const ORCAMENTO_NEGADO = 'orcamento_negado';
    public const PEDIDO_APROVADO = 'pedido_aprovado';
    public const PEDIDO_NEGADO = 'pedido_negado';
    public const CREDITO_LIBERADO = 'credito_liberado';
    public const CREDITO_NEGADO = 'credito_negado';
    public const ESTOQUE_CHEGOU = 'estoque_chegou';
    public const ESTOQUE_PARCIAL = 'estoque_parcial';

    public const APROVACOES = 'aprovacoes';
    public const ESTOQUE = 'estoque';
    public const CREDITO = 'credito';

    public const ASSUNTOS = array(
        self::APROVACOES => 'Aprovações',
        self::ESTOQUE => 'Estoque',
        self::CREDITO => 'Crédito',
    );

    /**
     * tela: o aviso na tela vem ligado de fábrica; windows: a notificação do Windows também.
     *
     * @var array<string, array{assunto: string, tom: string, rotulo: string, quem: string, tela: bool, windows: bool}>
     */
    public const LISTA = array(
        self::ORCAMENTO_APROVADO => array('assunto' => self::APROVACOES, 'tom' => 'ok', 'rotulo' => 'Orçamento aprovado', 'quem' => 'vendedor do orçamento', 'tela' => true, 'windows' => true),
        self::ORCAMENTO_NEGADO => array('assunto' => self::APROVACOES, 'tom' => 'ng', 'rotulo' => 'Orçamento negado (com o motivo)', 'quem' => 'vendedor do orçamento', 'tela' => true, 'windows' => true),
        self::PEDIDO_APROVADO => array('assunto' => self::APROVACOES, 'tom' => 'ok', 'rotulo' => 'Pedido aprovado na análise comercial', 'quem' => 'vendedor do pedido', 'tela' => true, 'windows' => true),
        self::PEDIDO_NEGADO => array('assunto' => self::APROVACOES, 'tom' => 'ng', 'rotulo' => 'Pedido negado na análise comercial', 'quem' => 'vendedor do pedido', 'tela' => true, 'windows' => true),
        self::ESTOQUE_CHEGOU => array('assunto' => self::ESTOQUE, 'tom' => 'ac', 'rotulo' => 'Entrou estoque para o meu pedido', 'quem' => 'vendedor do pedido', 'tela' => true, 'windows' => true),
        self::ESTOQUE_PARCIAL => array('assunto' => self::ESTOQUE, 'tom' => 'at', 'rotulo' => 'Estoque parcial (parte dos itens)', 'quem' => 'vendedor do pedido', 'tela' => false, 'windows' => false),
        self::CREDITO_LIBERADO => array('assunto' => self::CREDITO, 'tom' => 'ok', 'rotulo' => 'Crédito liberado', 'quem' => 'vendedor do pedido', 'tela' => true, 'windows' => false),
        self::CREDITO_NEGADO => array('assunto' => self::CREDITO, 'tom' => 'ng', 'rotulo' => 'Crédito negado (com o motivo)', 'quem' => 'vendedor do pedido', 'tela' => true, 'windows' => true),
    );

    public static function existe(string $tipo): bool
    {
        return isset(self::LISTA[$tipo]);
    }

    public static function assunto(string $tipo): string
    {
        return self::LISTA[$tipo]['assunto'] ?? '';
    }

    /** @return list<string> */
    public static function doAssunto(string $assunto): array
    {
        return array_keys(array_filter(self::LISTA, static fn (array $tipo): bool => $tipo['assunto'] === $assunto));
    }
}
