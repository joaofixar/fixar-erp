<?php

namespace Fx\Prog\Fin\Boletos;

use Fx\Dominio\Financeiro\Cobranca\PdfDoBoleto;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;

/**
 * Boletos e CNAB no desktop novo, sem o legado (ADR 0062): a lista dos boletos em filas pela
 * situação, a remessa de cada conta, o retorno que baixa os pagos, a impressão e o e-mail. O boleto
 * nasce do título (Gerar boleto no Contas a Receber, ou a NF-e pelo portador que emite boleto).
 */
final class Tela extends Base
{
    public const ABAS = array(
        'nobanco' => 'No banco',
        'pagos' => 'Pagos',
        'cancelados' => 'Cancelados',
        'todos' => 'Todos',
    );

    public function permissao(): ?int
    {
        return Comandos::PERMISSAO;
    }

    public function nome(): string
    {
        return 'A enviar';
    }

    public function titulo(): string
    {
        return 'Boleto';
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

    /** O boleto no inspetor da bancada: BOLETO, PAGADOR e a linha digitável. */
    public function inspetor(Contexto $contexto, string $chave, string $aba): ?array
    {
        if ($contexto->banco === null) {
            return null;
        }
        $d = PdfDoBoleto::dados($contexto->banco, $contexto->empresa, $chave);
        if ($d === null) {
            return null;
        }
        return array('secoes' => array(
            array('titulo' => 'Boleto', 'linhas' => array_values(array_filter(array(
                array('rotulo' => 'Banco', 'valor' => $d['bancoComDv'] . ' ' . $d['nomeBanco']),
                array('rotulo' => 'Nosso número', 'valor' => $d['nossoNumero']),
                $d['documento'] !== '' ? array('rotulo' => 'Duplicata', 'valor' => $d['documento']) : null,
                array('rotulo' => 'Vencimento', 'valor' => $d['vencimento']),
                array('rotulo' => 'Valor', 'valor' => 'R$ ' . $d['valor'], 'destaque' => true),
                $d['cancelado'] ? array('rotulo' => 'Situação', 'valor' => 'Cancelado', 'tom' => 'perigo') : null,
            )))),
            array('titulo' => 'Pagador', 'linhas' => array_values(array_filter(array(
                array('rotulo' => 'Nome', 'valor' => $d['pagador']),
                $d['documentoPagador'] !== '' ? array('rotulo' => 'CPF/CNPJ', 'valor' => $d['documentoPagador']) : null,
                $d['enderecoPagador'] !== '' ? array('rotulo' => 'Endereço', 'valor' => $d['enderecoPagador']) : null,
                $d['cidadePagador'] !== '' ? array('rotulo' => 'Cidade', 'valor' => $d['cidadePagador']) : null,
            )))),
            array('titulo' => 'Linha digitável', 'linhas' => array(array('rotulo' => 'Linha', 'valor' => $d['linha']))),
        ));
    }

    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        return array_merge(Comandos::daSelecao(), Comandos::daLista($contexto));
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        return Comandos::executar($nome, $contexto, $dados);
    }
}
