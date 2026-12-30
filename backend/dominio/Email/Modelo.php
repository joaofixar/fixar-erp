<?php

declare(strict_types=1);

namespace Fx\Dominio\Email;

use Fx\Framework\Contexto;

/**
 * O e-mail de um tipo de documento (docs/adr/0062). Cada documento sabe montar o seu: quem
 * recebe, o assunto, o texto, o resumo que vai no corpo e os anexos. O envio (Envio) é um só para
 * todos: confere, junta o layout do FX, manda e registra no histórico. No Hardness era o
 * contrário: a tela etc006 testava qual id tinha chegado e chamava o montarEmail de cada classe.
 *
 * O rascunho:
 *  - documento: o código de transação ("VEN 174688"), que o histórico e o cabeçalho mostram;
 *  - titulo: como o documento se chama na janela ("Orçamento 174688");
 *  - cliente: o D024_Id, para a carteira do vendedor (vazio quando não há cliente);
 *  - empresa: o nome da empresa emitente, no cabeçalho do e-mail;
 *  - para, cc: os destinatários padrão, que a pessoa pode mudar na janela;
 *  - assunto, texto: idem; o texto é simples (parágrafos), o layout põe no tema;
 *  - resumo: rótulo e valor, a faixa de dados do documento no corpo;
 *  - itens: a tabela opcional (colunas, índices das colunas numéricas, linhas);
 *  - anexos: os nomes dos arquivos que vão junto (gerados só no envio);
 *  - avisos: o que a janela precisa dizer antes de enviar (o PDF ainda não existe etc.);
 *  - cabecalhos: opcional, os da mensagem que o carteiro leva (o fio, na resposta).
 *
 * @phpstan-type Rascunho array{documento: string, titulo: string, cliente: string, empresa: string,
 *     para: list<string>, cc: list<string>, assunto: string, texto: string,
 *     resumo: list<array{rotulo: string, valor: string}>,
 *     itens: array{colunas: list<string>, numericas: list<int>, linhas: list<list<string>>}|null,
 *     anexos: list<string>, avisos: list<string>, cabecalhos?: array<string, string>}
 * @phpstan-type Anexo array{nome: string, conteudo: string, tipo: string}
 */
interface Modelo
{
    /** A chave do modelo na rota e no histórico ("orcamento"). */
    public function chave(): string;

    /** As C029 de quem pode enviar; basta uma. */
    public function permissoes(): array;

    /**
     * O e-mail padrão do documento, ou o motivo de não haver (não achado, de outra empresa, sem dado).
     *
     * @return Rascunho|string
     */
    public function rascunho(Contexto $contexto, int $id): array|string;

    /**
     * A caixa que envia, ou null quando não há caixa completa.
     *
     * @return array{endereco: string, nome: string, usuario: string, senha: string, servidor: string,
     *     porta: int, seguranca: string, assinatura: string}|null
     */
    public function remetente(Contexto $contexto): ?array;

    /**
     * Os anexos, gerados na hora do envio, ou o motivo de não sair.
     *
     * @return list<Anexo>|string
     */
    public function anexos(Contexto $contexto, int $id): array|string;

    /** Depois do envio aceito: a marca que o documento guarda (T007_Data_Envio_Email etc.). */
    public function enviado(Contexto $contexto, int $id): void;
}
