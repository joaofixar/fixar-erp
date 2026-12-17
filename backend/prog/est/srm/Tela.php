<?php

namespace Fx\Prog\Est\Srm;

use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Busca;
use Fx\Framework\Tela\Base;
use Fx\Prog\Cad\D024\Inspecao;
use Fx\Prog\Cad\D024\Papel;

/**
 * S.R.M. no desktop novo (srm001 do Hardness, menu Estoque > S.R.M. [181]). A lista principal é a
 * de fornecedores (Grade.php). A faixa e o menu abrem as telas de compra daqui.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // backend/menu/entradas.php: Estoque > S.R.M. [181].
        return 181;
    }

    /** O primeiro item da faixa; a aba do shell leva o nome da entrada do menu (docs/adr/0030). */
    public function nome(): string
    {
        return 'Fornecedores';
    }

    /**
     * As listas da visão do fornecedor (srm001TabPrincipalCliente, tab.php:90-140), servidas em
     * filha/{nome}/{fornecedor}/. Migram uma a uma; cada uma só aparece com a C029 da tela.
     */
    public function filhas(): array
    {
        return array(
            'notas' => array('rotulo' => 'Notas Recebidas', 'tela' => 'est/notasdofornecedor', 'coluna' => 'T013_D024_Id'),
            'produtosdasnotas' => array('rotulo' => 'Produtos das notas', 'tela' => 'est/produtosdasnotasdofornecedor', 'coluna' => 'T013_D024_Id'),
            'xml' => array('rotulo' => 'Recebidas por e-mail', 'tela' => 'est/notasxml', 'coluna' => 'T139_D024_Id'),
            'cotacoes' => array('rotulo' => 'Cotações', 'tela' => 'est/cotacoesdofornecedor', 'coluna' => 'T218_D024_Id'),
            'produtosdascotacoes' => array('rotulo' => 'Produtos das cotações', 'tela' => 'est/produtosdascotacoesdofornecedor', 'coluna' => 'T218_D024_Id'),
            'ordens' => array('rotulo' => 'Ordens', 'tela' => 'est/ordensdofornecedor', 'coluna' => 'T224_D024_Id'),
            'produtosdasordens' => array('rotulo' => 'Produtos das ordens', 'tela' => 'est/produtosdasordensdofornecedor', 'coluna' => 'T224_D024_Id'),
            'conhecimentos' => array('rotulo' => 'Conhecimentos', 'tela' => 'est/conhecimentosdofornecedor', 'coluna' => 'T084_D024_Id'),
            // srm002GridContasPagarFornecedor: a grade do Pagar com o fornecedor (srm002/grid.php:56).
            'pagar' => array('rotulo' => 'Pagar', 'tela' => 'est/pagar', 'coluna' => 'T015_D024_Id'),
            'emails' => array('rotulo' => 'E-mail', 'tela' => 'est/emailsdofornecedor', 'coluna' => 'T139_D024_Id'),
        );
    }

    public function abasDaLista(): array
    {
        return array(
            'cotacoes' => array('rotulo' => 'Cotação Compra', 'tela' => 'est/cotacoes'),
            // Não é aba no legado: abria pela notificação (NOTIFICACOES.php:812), que não migrou.
            'analisecotacoes' => array('rotulo' => 'Análise de Cotação', 'tela' => 'est/cotacoesanalise'),
            'ordens' => array('rotulo' => 'Ordem Compra', 'tela' => 'est/ordens'),
            // A fila da análise de OC é menu à parte no legado (menu.php:39); aqui também fica na faixa.
            'analiseordens' => array('rotulo' => 'Análise de OC', 'tela' => 'est/ordemanalise'),
            'notas' => array('rotulo' => 'Notas Fiscais Recebidas', 'tela' => 'est/notasrecebidas'),
            // Com a C029 94 ou a 95 (srm001/tab.php:55); quem só tem a 95 abre a emergência.
            'comprasestoque' => array('rotulo' => 'Compras Estoque/Emergência', 'tela' => array('est/comprasestoque', 'est/emergencia', 'est/comprasemergencia')),
            'emails' => array('rotulo' => 'Email', 'tela' => 'est/emails'),
            'pagar' => array('rotulo' => 'Pagar', 'tela' => 'est/pagar'),
            'conhecimentos' => array('rotulo' => 'Conhecimentos', 'tela' => 'est/conhecimentos'),
        );
    }

    public function titulo(): string
    {
        return 'Fornecedor';
    }

    /**
     * A linha abre a visão do fornecedor (srm001ContentPrincipalSRM) na ficha genérica do modelo F
     * (ADR 0057): os dados do cadastro só para ler (Formulario) e as listas do fornecedor nas abas
     * (filhas()). Na lista, o inspetor mostra CADASTRO e FINANCEIRO e o painel os títulos a pagar.
     */
    public function edicao(): string
    {
        return 'ficha';
    }

    public function cabecalho(Contexto $contexto, array $valores, ?string $acaoId): array
    {
        $fornecedor = $acaoId === null ? null : Fornecedor::cabecalho($contexto, array('id' => $acaoId));
        if ($fornecedor === null || isset($fornecedor['erro'])) {
            return array();
        }
        $resumo = array();
        foreach (array(
            $fornecedor['documento']['tipo'] => $fornecedor['documento']['numero'],
            'Cidade' => trim($fornecedor['cidade'], '/'),
            'Telefone' => $fornecedor['telefone'],
            'Contato' => $fornecedor['contato'],
        ) as $rotulo => $valor) {
            if (trim((string) $valor) !== '') {
                $resumo[] = array('rotulo' => (string) $rotulo, 'valor' => (string) $valor);
            }
        }
        return array(
            'titulo' => $fornecedor['razao'] !== '' ? $fornecedor['razao'] : $fornecedor['fantasia'],
            'resumo' => $resumo,
            'selos' => array(),
        );
    }

    public function inspetor(Contexto $contexto, string $chave, string $aba): ?array
    {
        if ($aba !== '') {
            return null;
        }
        $proprio = Inspecao::daPessoa($contexto, Papel::fornecedor(), $chave);
        return $proprio === null ? null : array('cabecalho' => $this->cabecalho($contexto, array(), $chave)) + $proprio;
    }

    public function consulta(string $nome, Contexto $contexto, array $dados): ?array
    {
        return match ($nome) {
            'fornecedor' => self::comListas(Fornecedor::cabecalho($contexto, $dados), $contexto),
            'recentes' => Fornecedor::recentes($contexto),
            default => null,
        };
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        return match ($nome) {
            'lembrar' => Fornecedor::lembrar($contexto, $dados),
            'esquecer' => Fornecedor::esquecer($contexto, $dados),
            default => null,
        };
    }

    /** O cabeçalho do fornecedor com as rotas das listas que a pessoa pode abrir. */
    private function comListas(?array $cabecalho, Contexto $contexto): ?array
    {
        if ($cabecalho === null || isset($cabecalho['erro'])) {
            return $cabecalho;
        }
        $listas = array();
        foreach ($this->filhas() as $nome => $filha) {
            $permissao = Busca::tela($filha['tela'])?->permissao();
            if ($permissao === null || $contexto->pode($permissao)) {
                $listas[] = array('id' => $nome, 'rotulo' => $filha['rotulo'], 'rota' => $this->rota() . 'filha/' . $nome . '/' . rawurlencode($cabecalho['id']) . '/');
            }
        }
        return $cabecalho + array('listas' => $listas);
    }
}
