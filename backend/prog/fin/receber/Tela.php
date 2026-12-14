<?php

namespace Fx\Prog\Fin\Receber;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;
use Fx\Prog\Ven\Crm\Analise;

/**
 * Contas a Receber no desktop novo (o fin001 do Hardness, menu Financeiro [35]). A lista se
 * divide em filas pela situação do título; o clique abre a janela livre do título
 * (frontend/src/desktop/livres/fin/receber.tsx), que fala pela consulta "titulo".
 */
final class Tela extends Base
{
    public const ABAS = array(
        'vencidos' => 'Vencidos',
        'cobranca' => 'Cobrança',
        'perdidos' => 'Perdidos',
        'recebidos' => 'Recebidos',
        'todos' => 'Todos',
    );

    public function permissao(): ?int
    {
        // menu.php: Financeiro > Contas a Receber [35].
        return 35;
    }

    public function nome(): string
    {
        return 'Em aberto';
    }

    public function titulo(): string
    {
        return 'Título a receber';
    }

    public function tituloEditar(): string
    {
        return 'Título a receber';
    }

    public function edicao(): string
    {
        return 'livre';
    }

    /** Nesta fatia a tela só consulta: o título nasce na nota ou no legado. */
    public function inclui(): bool
    {
        return false;
    }

    public function abasDaLista(): array
    {
        return self::ABAS;
    }

    public function gradeDaAba(string $nome, Contexto $contexto): ?Definicao
    {
        return isset(self::ABAS[$nome]) ? Grade::daFila($contexto, $nome) : null;
    }

    /**
     * titulo: o título para a janela livre. documento e arquivo: o pedido de origem na janela do
     * C.R.M., só para leitura, pelo mesmo caminho das análises (Ven\Crm\Analise).
     */
    public function consulta(string $nome, Contexto $contexto, array $dados): ?array
    {
        if ($nome === 'documento' || $nome === 'arquivo') {
            // Daqui só se abre o pedido de origem, nunca um orçamento.
            if ($nome === 'documento' && ($dados['tipo'] ?? '') !== 'pedido') {
                return array('erro' => 'Do Contas a Receber só se abre o pedido.');
            }
            return Analise::consulta($nome, $contexto, $dados);
        }
        if ($nome !== 'titulo') {
            return null;
        }
        return Titulos::janela($contexto, (string) ($dados['id'] ?? '')) ?? array('erro' => 'Título não encontrado nesta empresa.');
    }
}
