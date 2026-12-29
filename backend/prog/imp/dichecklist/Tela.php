<?php

namespace Fx\Prog\Imp\Dichecklist;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;
use Fx\Prog\Imp\Di\Regras as DaDi;

/**
 * O checklist da D.I. (T161, imp003GridCheckList, src/hardness3/prog/imp/imp003/grid.php:1007-1117): os itens do cadastro
 * (D122), com o feito, a data e a observação. Lista filha de imp/di.
 *
 * Diferença: o Hardness cria as linhas que faltam ao abrir a aba (insereRegistrosT161, IMP003.php:54-77); aqui a D.I.
 * nasce com elas, e Trazer itens completa a D.I. antiga ou o item novo do cadastro.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 49;
    }

    public function nome(): string
    {
        return 'Checklist';
    }

    public function titulo(): string
    {
        return 'Item do checklist';
    }

    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        return array(array('nome' => 'trazer', 'rotulo' => 'Trazer itens', 'onde' => 'lista', 'descricao' => 'Inclui os itens do cadastro do checklist que faltam nesta D.I. Os que já estão nela não mudam.'));
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        if ($nome !== 'trazer') {
            return null;
        }
        $di = (string) ($dados['pai'] ?? '');
        if (!(new DaDi())->pertence($contexto, $di)) {
            return array('ok' => false, 'geral' => DaDi::SEM_DI);
        }
        return $contexto->banco?->executar(Regras::trazer($di)) === false
            ? array('ok' => false, 'geral' => 'Não foi possível gravar na base local.')
            : array('ok' => true, 'chave' => '');
    }
}
