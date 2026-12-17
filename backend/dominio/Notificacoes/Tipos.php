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
    public const PEDIDO_DEVOLVIDO = 'pedido_devolvido';
    // As filas (Filas): cada documento na fila vira uma notificação para quem tem a permissão.
    public const FILA_CREDITO = 'fila_credito';
    public const FILA_ORCAMENTO = 'fila_orcamento';
    public const FILA_PEDIDO = 'fila_pedido';
    public const FILA_EMITIR = 'fila_emitir';
    public const FILA_COLETA = 'fila_coleta';

    public const APROVACOES = 'aprovacoes';
    public const ESTOQUE = 'estoque';
    public const CREDITO = 'credito';
    public const EXPEDICAO = 'expedicao';

    public const ASSUNTOS = array(
        self::APROVACOES => 'Aprovações',
        self::ESTOQUE => 'Estoque',
        self::CREDITO => 'Crédito',
        self::EXPEDICAO => 'Expedição',
    );

    /**
     * tela: o aviso na tela vem ligado de fábrica; windows: a notificação do Windows também.
     * permissao: a C029 de quem recebe (filas); quem não tem nem vê o tipo nas preferências.
     *
     * @var array<string, array{assunto: string, tom: string, rotulo: string, quem: string, tela: bool, windows: bool, permissao?: int}>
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
        self::PEDIDO_DEVOLVIDO => array('assunto' => self::EXPEDICAO, 'tom' => 'ng', 'rotulo' => 'Pedido devolvido pelo financeiro ou almoxarifado', 'quem' => 'vendedor do pedido', 'tela' => true, 'windows' => true),
        self::FILA_CREDITO => array('assunto' => self::CREDITO, 'tom' => 'ac', 'rotulo' => 'Pedido entrou na análise de crédito', 'quem' => 'análise de crédito', 'tela' => true, 'windows' => true, 'permissao' => 39),
        self::FILA_ORCAMENTO => array('assunto' => self::APROVACOES, 'tom' => 'ac', 'rotulo' => 'Orçamento aguardando aprovação (da minha alçada)', 'quem' => 'análise de orçamento', 'tela' => true, 'windows' => true, 'permissao' => 18),
        self::FILA_PEDIDO => array('assunto' => self::APROVACOES, 'tom' => 'ac', 'rotulo' => 'Pedido aguardando aprovação (da minha alçada)', 'quem' => 'análise de pedido', 'tela' => true, 'windows' => true, 'permissao' => 99),
        self::FILA_EMITIR => array('assunto' => self::EXPEDICAO, 'tom' => 'ac', 'rotulo' => 'Pedido pronto para emitir NF-e', 'quem' => 'quem emite NF-e', 'tela' => true, 'windows' => false, 'permissao' => 17),
        self::FILA_COLETA => array('assunto' => self::EXPEDICAO, 'tom' => 'mu', 'rotulo' => 'Pedido com NF-e autorizada, aguardando coleta', 'quem' => 'expedição', 'tela' => false, 'windows' => false, 'permissao' => 20),
    );

    public static function existe(string $tipo): bool
    {
        return isset(self::LISTA[$tipo]);
    }

    /** O tipo vale para esta sessão: o evento pessoal sempre; a fila, com a permissão dela. */
    public static function paraQuemPode(string $tipo, callable $pode): bool
    {
        $permissao = self::LISTA[$tipo]['permissao'] ?? 0;
        return $permissao === 0 || $pode($permissao);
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
