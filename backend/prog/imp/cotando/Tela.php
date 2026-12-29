<?php

namespace Fx\Prog\Imp\Cotando;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;
use Fx\Prog\Imp\Compras\Gerar;
use Fx\Prog\Imp\Gerarpo\Formulario;
use Fx\Prog\Imp\Gerarpo\Tela as GerarPo;

/**
 * Compras de emergência já cotadas (est019GridComprasEmergenciaCotando, est019/grid.php:2254-2587), com a PO direto delas,
 * pela geração da imp/gerarpo. Diferenças: uma linha por item de Quotation, e não por pedido, que escondia o segundo
 * fornecedor; e o item com saldo continua depois da PO parcial.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 259;
    }

    public function titulo(): string
    {
        return 'Quantidade para a PO';
    }

    public function inclui(): bool
    {
        return false;
    }

    public function formulario(Contexto $contexto): ?Definicao
    {
        return (new Formulario())->definicao($contexto);
    }

    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        return array(...(new GerarPo())->comandosDaLista($contexto, $aba), Gerar::ATUALIZAR);
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        if (!Regras::deEmergencia($contexto, Gerar::chaves($dados))) {
            return array('ok' => false, 'geral' => Gerar::SAIU);
        }
        return $nome === 'calcular' ? Gerar::calcular($contexto, 'T294', Gerar::chaves($dados)) : (new GerarPo())->comando($nome, $contexto, $dados);
    }
}
