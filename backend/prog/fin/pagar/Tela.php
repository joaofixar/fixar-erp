<?php

namespace Fx\Prog\Fin\Pagar;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Grade\Procura;
use Fx\Framework\Json\Desenho;
use Fx\Framework\Tela\Base;

/**
 * Contas a Pagar no desktop novo (o fin002 do Hardness, menu Financeiro [36]). Mesma forma do
 * Contas a Receber: filas pela situação e a janela livre do título
 * (frontend/src/desktop/livres/fin/receber.tsx, que lê o tipo "pagar").
 */
final class Tela extends Base
{
    public const ABAS = array(
        'vencidos' => 'Vencidos',
        'hoje' => 'Vence hoje',
        'pagos' => 'Pagos',
        'todos' => 'Todos',
    );

    public function permissao(): ?int
    {
        return Comandos::PERMISSAO;
    }

    public function nome(): string
    {
        return 'Em aberto';
    }

    public function titulo(): string
    {
        return 'Título a pagar';
    }

    public function tituloEditar(): string
    {
        return 'Título a pagar';
    }

    /**
     * No Ir para ("PAG A23363A") o número é o do título ou a duplicata, em qualquer fila
     * (a principal só tem os em aberto). O recorte da empresa e da carteira é o da grade.
     */
    public function registroDoNumero(Contexto $contexto, string $numero, string $aba): ?string
    {
        $todos = Grade::daFila($contexto, 'todos');
        return Procura::chave($contexto, $todos, $numero)
            ?? Procura::chave($contexto, $todos, $numero, 'T015_Numero_Duplicata');
    }

    public function edicao(): string
    {
        return 'livre';
    }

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

    public function consulta(string $nome, Contexto $contexto, array $dados): ?array
    {
        if ($nome !== 'titulo') {
            return null;
        }
        $id = (string) ($dados['id'] ?? '');
        $janela = Titulos::janela($contexto, $id);
        if ($janela === null) {
            return array('erro' => 'Título não encontrado.');
        }
        $janela['comandos'] = Desenho::comandos($this->comandos($contexto, $id), $contexto);
        return $janela;
    }

    /** Pagar no aberto, Estornar no que tem pago, Excluir no que não tem lançamento nem nota. */
    public function comandos(Contexto $contexto, ?string $acaoId): array
    {
        $titulo = $acaoId === null ? null : Titulos::titulo($contexto, $acaoId);
        if ($titulo === null || (int) ($titulo['T015_T015_Id_Agrupado'] ?? 0) > 0) {
            return array();
        }
        $comandos = array();
        if (($titulo['T015_Data_Pagamento'] ?? null) === null) {
            $comandos[] = Comandos::baixarTitulo($contexto, $titulo);
        }
        if ((float) ($titulo['T015_Valor_Pago'] ?? 0) > 0) {
            $comandos[] = Comandos::estornar($contexto);
        }
        $comandos[] = Comandos::alterarTitulo($contexto, $titulo);
        if ((int) ($titulo['Lancamentos'] ?? 0) === 0 && (float) ($titulo['T015_Valor_Pago'] ?? 0) <= 0 && (int) ($titulo['T015_T013_Id'] ?? 0) <= 0 && (int) ($titulo['T015_T007_Id'] ?? 0) <= 0) {
            $comandos[] = Comandos::excluir();
        }
        return $comandos;
    }

    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        $comandos = in_array($aba, array('', 'vencidos', 'hoje', 'todos'), true) ? array(Comandos::baixarMarcados($contexto), Comandos::renegociar($contexto)) : array();
        $comandos[] = Comandos::incluirTitulo($contexto);
        return $comandos;
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        return Comandos::executar($nome, $contexto, $dados);
    }
}
