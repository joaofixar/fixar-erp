<?php

namespace Fx\Dominio\Comex;

use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Auditoria;

/**
 * Gerar o documento seguinte com os itens marcados: a PO dos itens da Quotation (imp/gerarpo) e a D.I. dos itens da PO
 * (imp/gerardi). Confere, pergunta, e grava numa transação com a origem travada. O cabeçalho é o do documento mais antigo.
 */
abstract class Geracao
{
    public const NENHUM = 'Marque ao menos um item.';

    /** De onde saem os itens. As consultas são escritas com os nomes da PO. */
    protected const ORIGEM = Compra::Po;
    protected const DESTINO = 'D.I.';
    /** Tabela, coluna com a quantidade pedida, C029 e título da ficha do destino. */
    protected const TABELA = 'T075';
    protected const PEDIDA = 'T296_Quantidade_DI';
    protected const PERMISSAO = 49;
    protected const ROTA = '/fx/imp/di/';
    /** O que mais o filho lê do item e do documento. */
    protected const COLUNAS = '';

    public const FALHA = '';
    public const SEM_FORNECEDOR = '';
    public const FORNECEDORES = '';
    public const MOEDAS = '';

    /** @param array<string, mixed> $linha */
    abstract protected static function recusaDaOrigem(array $linha): ?string;

    /**
     * O que a pergunta avisa do cabeçalho e das despesas.
     *
     * @param non-empty-list<array<string, mixed>> $linhas
     * @param list<string> $origens
     */
    abstract protected static function aviso(array $linhas, array $origens): string;

    /**
     * @param non-empty-list<array<string, mixed>> $linhas
     * @return string|null o id gerado, ou null se algum passo falhou
     */
    abstract protected static function gravar(Contexto $contexto, array $linhas): ?string;

    /**
     * @param list<string> $itens ids dos itens da origem
     * @return array{ok: bool, geral?: string, confirmar?: string, chave?: string, mensagem?: string, abrir?: array{chave: string, titulo: string, rota: string}}
     */
    public static function executar(Contexto $contexto, array $itens, bool $confirmado): array
    {
        $banco = $contexto->banco;
        if ($banco === null) {
            return self::recusa(static::FALHA);
        }
        if (!$confirmado) {
            $linhas = self::conferir($contexto, $itens);
            return is_string($linhas) ? self::recusa($linhas) : array('ok' => false, 'confirmar' => self::pergunta($linhas));
        }
        if (!$banco->iniciar()) {
            return self::recusa(static::FALHA);
        }
        $linhas = self::conferir($contexto, $itens, ' FOR UPDATE');
        $novo = is_string($linhas) ? null : static::gravar($contexto, $linhas);
        if ($novo === null || !$banco->confirmar()) {
            $banco->desfazer();
            return self::recusa(is_string($linhas) ? $linhas : static::FALHA);
        }
        $ids = array_column($linhas, static::ORIGEM->traduzir('T296_Id'));
        $auditoria = Auditoria::sql('I', static::TABELA, $novo, array(), 'gerar ' . static::DESTINO . ' dos itens da ' . static::ORIGEM->nome() . ' ' . implode(', ', $ids), $contexto->usuario, $contexto->ip);
        if ($auditoria !== '') {
            $banco->executar($auditoria);
        }
        return array('ok' => true, 'chave' => (string) $ids[0], 'mensagem' => static::DESTINO . ' ' . $novo . ' gerada com ' . self::contagem($linhas) . '. Falta calcular.')
            // A ficha do destino pede a permissão dela.
            + ($contexto->pode(static::PERMISSAO) ? array('abrir' => array('chave' => $novo, 'titulo' => static::DESTINO, 'rota' => static::ROTA)) : array());
    }

    /**
     * Os itens com a quantidade que vai, ou a recusa. O saldo é o da linha travada.
     *
     * @param list<string> $itens
     * @return non-empty-list<array<string, mixed>>|string
     */
    protected static function conferir(Contexto $contexto, array $itens, string $trava = ''): array|string
    {
        if ($itens === array()) {
            return self::NENHUM;
        }
        $n = static::ORIGEM->traduzir(...);
        // Os cadastros em subconsulta: num JOIN, o FOR UPDATE travaria também o produto e o fornecedor.
        $linhas = $contexto->banco?->consultar(
            $n("SELECT 'fx_gerar_" . (static::ORIGEM === Compra::Po ? 'di' : 'po') . "' AS fx_origem, T296_Id, T296_Codigo_Produto, T296_Quantidade_Saldo, " . static::PEDIDA . ", IFNULL(T296_Flag_Finalizar_Compra, 'N') AS Encerrado,"
            . ' T295_Id, T295_Ordem_Compra, IFNULL(T295_D024_Id, 0) AS T295_D024_Id, IFNULL(T295_D044_Id, 0) AS T295_D044_Id, (SELECT D024_Nome_Empresa FROM D024 WHERE D024_Id = T295_D024_Id) AS Fornecedor') . static::COLUNAS
            . $n(' FROM T296 JOIN T295 ON T295_Id = T296_T295_Id WHERE T296_Id IN (' . implode(', ', array_fill(0, count($itens), '?')) . ') AND T295_C004_Id = ? ORDER BY T295_Id, T296_Id') . $trava,
            array(...$itens, $contexto->empresa)
        );
        if (!is_array($linhas) || $linhas === array() || count($linhas) !== count($itens)) {
            return static::FALHA;
        }
        foreach ($linhas as $i => $linha) {
            $recusa = static::recusaDaOrigem($linha);
            if ($recusa !== null) {
                return self::origem($linha) . ': ' . $recusa;
            }
            $saldo = (float) $linha[$n('T296_Quantidade_Saldo')];
            $pedida = (float) $linha[static::PEDIDA];
            $produto = self::origem($linha) . ', item ' . $linha[$n('T296_Codigo_Produto')] . ': ';
            if ($linha['Encerrado'] === 'S' || $saldo <= 0) {
                return $produto . 'não tem saldo para gerar a ' . static::DESTINO . (str_ends_with(static::DESTINO, '.') ? '' : '.');
            }
            if ($pedida > $saldo) {
                return $produto . 'a quantidade passa do saldo (' . self::numero($saldo) . ').';
            }
            $linhas[$i]['Quantidade'] = $pedida > 0 ? $linha[static::PEDIDA] : $linha[$n('T296_Quantidade_Saldo')];
        }
        if ((int) $linhas[0][$n('T295_D024_Id')] <= 0) {
            return static::SEM_FORNECEDOR;
        }
        return match (true) {
            count(array_unique(array_column($linhas, $n('T295_D024_Id')))) > 1 => static::FORNECEDORES,
            count(array_unique(array_column($linhas, $n('T295_D044_Id')))) > 1 => static::MOEDAS,
            default => $linhas,
        };
    }

    /** @param non-empty-list<array<string, mixed>> $linhas */
    private static function pergunta(array $linhas): string
    {
        $origens = array_values(array_unique(array_map(self::origem(...), $linhas)));
        $inteiros = array_filter($linhas, static fn (array $l): bool => (float) $l[static::PEDIDA] <= 0);
        $codigo = static::ORIGEM->traduzir('T296_Codigo_Produto');
        return 'Gerar a ' . static::DESTINO . ' de ' . $linhas[0]['Fornecedor'] . ' com ' . self::contagem($linhas) . ' (' . implode(', ', $origens) . ')?'
            . ($inteiros === array() ? '' : ' Sem quantidade informada, vai o saldo inteiro de: ' . implode(', ', array_map(static fn (array $l): string => $l[$codigo] . ' (' . self::numero((float) $l['Quantidade']) . ')', $inteiros)) . '.')
            . static::aviso($linhas, $origens);
    }

    /** @param array<string, mixed> $linha */
    protected static function origem(array $linha): string
    {
        return static::ORIGEM->nome() . ' ' . ((string) ($linha[static::ORIGEM->traduzir('T295_Ordem_Compra')] ?? '') ?: $linha[static::ORIGEM->traduzir('T295_Id')]);
    }

    /** @param list<string> $nomes */
    protected static function colunas(string $tabela, array $nomes): string
    {
        return $tabela . '_' . implode(', ' . $tabela . '_', $nomes);
    }

    /** @param array<mixed> $linhas */
    protected static function contagem(array $linhas): string
    {
        return count($linhas) . (count($linhas) === 1 ? ' item' : ' itens');
    }

    private static function numero(float $valor): string
    {
        return rtrim(rtrim(number_format($valor, 3, ',', '.'), '0'), ',');
    }

    /** @return array{ok: false, geral: string} */
    protected static function recusa(string $texto): array
    {
        return array('ok' => false, 'geral' => $texto);
    }
}
