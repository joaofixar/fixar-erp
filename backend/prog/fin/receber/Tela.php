<?php

namespace Fx\Prog\Fin\Receber;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Grade\Procura;
use Fx\Framework\Json\Desenho;
use Fx\Framework\Tela\Base;
use Fx\Prog\Ven\Crm\Analise;
use Fx\Prog\Ven\Crm\Carteira;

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

    /**
     * No Ir para ("REC A23363A") o número é o do título ou a duplicata, em qualquer fila
     * (a principal só tem os em aberto). O recorte da empresa e da carteira é o da grade.
     */
    public function registroDoNumero(Contexto $contexto, string $numero, string $aba): ?string
    {
        $todos = Grade::daFila($contexto, 'todos');
        return Procura::chave($contexto, $todos, $numero)
            ?? Procura::chave($contexto, $todos, $numero, 'T002_Numero_Duplicata');
    }

    /** O título no inspetor da bancada: TÍTULO, SALDO, CLIENTE e os painéis MOVIMENTOS e COBRANÇA (ADR 0053). */
    public function inspetor(Contexto $contexto, string $chave, string $aba): ?array
    {
        $janela = Titulos::janela($contexto, $chave);
        if ($janela === null) {
            return null;
        }
        $inspecao = Inspecao::doTitulo($janela);
        $inspecao['tabelas'][] = Agenda::historico($contexto, $chave);
        return $inspecao;
    }

    /**
     * A faixa acima da lista: o que venceu, o que vence hoje, em 7 e em 30 dias, e o recebido no
     * mês, com o recorte da grade (empresa, cancelado, reparcelado, carteira do vendedor).
     */
    public function indicadores(Contexto $contexto, string $aba): array
    {
        $recorte = 'T002_C004_Id = ' . $contexto->empresa . " AND IFNULL(T002_Flag_Cancelada, 'N') <> 'S'";
        if ($contexto->configuracao('exibirTitulosReceberAgrupados') !== 'S') {
            $recorte .= ' AND (T002_T002_Id_Agrupado <= 0 OR T002_T002_Id_Agrupado IS NULL)';
        }
        $carteira = Carteira::filtro($contexto, 'T002_D024_Id');
        if ($carteira !== null) {
            $recorte .= ' AND ' . $carteira;
        }
        $aberto = Titulos::ABERTO . " AND IFNULL(T002_Flag_Status, '1') <> '2'";
        return Indicadores::calcular($contexto, 'T002', $recorte, $aberto, 'T002_Data_Vencimento', 'T002_Valor_Saldo', array(
            'baixa' => Titulos::RECEBIDO,
            'dataDaBaixa' => 'T002_Data_Recebimento',
            'valorDaBaixa' => 'T002_Valor_Recebido',
            'rotulo' => 'Recebido no mês',
            'aba' => 'recebidos',
        ));
    }

    public function edicao(): string
    {
        return 'livre';
    }

    /** O incluir à mão é o comando Incluir título da lista (Cadastro.php), não o formulário. */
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
        $id = (string) ($dados['id'] ?? '');
        $janela = Titulos::janela($contexto, $id);
        if ($janela === null) {
            return array('erro' => 'Título não encontrado nesta empresa.');
        }
        $janela['comandos'] = Desenho::comandos($this->comandos($contexto, $id), $contexto);
        // A agenda do título, a aba Cobrança da janela: as mesmas linhas da tabela do inspetor.
        $janela['cobranca'] = Agenda::historico($contexto, $id)['linhas'];
        return $janela;
    }

    /** Os comandos da janela do título: Baixar no aberto, Estornar no que tem recebido. */
    public function comandos(Contexto $contexto, ?string $acaoId): array
    {
        $titulo = $acaoId === null ? null : Titulos::titulo($contexto, $acaoId);
        if ($titulo === null) {
            return array();
        }
        $comandos = array();
        $reparcelado = (int) ($titulo['T002_T002_Id_Agrupado'] ?? 0) > 0;
        if (($titulo['T002_Data_Recebimento'] ?? null) === null && !$reparcelado) {
            $comandos[] = Comandos::baixarTitulo($contexto, $titulo);
        }
        // O estorno devolve ao banco do último lançamento: sem lançamento, fica no legado.
        if ((float) ($titulo['T002_Valor_Recebido'] ?? 0) > 0 && (int) ($titulo['Lancamentos'] ?? 0) > 0 && !$reparcelado) {
            $comandos[] = Comandos::estornar($contexto);
        }
        if (!$reparcelado) {
            $comandos[] = Comandos::alterarTitulo($contexto, $titulo);
        }
        // O legado só oferece o cancelar ao título sem lançamento (campoCancelarTituloReceber.php).
        if ((int) ($titulo['Lancamentos'] ?? 0) === 0 && (float) ($titulo['T002_Valor_Recebido'] ?? 0) <= 0 && !$reparcelado) {
            $comandos[] = Comandos::cancelar();
        }
        $comandos[] = Agenda::comando();
        return $comandos;
    }

    /** Baixar nas linhas marcadas das filas abertas: cada título recebe o saldo inteiro. */
    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        $comandos = in_array($aba, array('', 'vencidos', 'cobranca', 'perdidos', 'todos'), true) ? array(Comandos::baixarMarcados($contexto), Comandos::gerarBoletos($contexto), Comandos::renegociar($contexto), Comandos::simularRenegociacao($contexto)) : array();
        $comandos[] = Comandos::incluirTitulo($contexto);
        return $comandos;
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        return Comandos::executar($nome, $contexto, $dados);
    }
}
