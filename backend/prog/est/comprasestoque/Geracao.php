<?php

namespace Fx\Prog\Est\Comprasestoque;

use Fx\Framework\Contexto;
use Fx\Framework\Literal;
use Fx\Prog\Est\Cotacoes\Gerar;

/**
 * Calcular, marcar e gerar a cotação ou a OC (est009/grid_func-ajax.php:267, 469, 876 e 1045, e
 * EST015::gerarCotacaoEstoqueAutomatica, EST015.php:9329).
 *
 * shortcut: o reprocesso do CAD002 (grid_func-ajax.php:495) marca o produto para o processo
 * automático, como a nota recebida. A OC reusa Cotacoes\Gerar. O GET_LOCK do grupo da cotação
 * (EST015.php:9384) e o aviso de quantidade maior que o pedido (grid_func-ajax.php:937) ficam de
 * fora. O item da cotação leva código, descrição, quantidade e custo (EST015.php:9479).
 */
final class Geracao
{
    public const NENHUM = 'Nenhum produto foi selecionado';
    public const SEM_ESTOQUE = 'ERRO! Não foi encontrado produtos para processar! Informe suporte técnico';
    public const SEM_FORNECEDOR = 'Existe um produto sem fornecedor.';
    public const SEM_FORNECEDORES = 'Existem %d produtos sem fornecedor.';
    public const LEITURA = 'Não foi possível ler os produtos marcados.';

    /** @param list<string> $produtos @return array{ok: bool, geral?: string} */
    public static function calcular(Contexto $contexto, array $produtos): array
    {
        $ids = self::ids($produtos);
        if ($ids === array() || $contexto->banco === null) {
            return array('ok' => false, 'geral' => self::SEM_ESTOQUE);
        }
        if (!$contexto->banco->iniciar()) {
            return array('ok' => false, 'geral' => self::SEM_ESTOQUE);
        }
        foreach ($ids as $id) {
            $extensao = $contexto->banco->consultar(
                "SELECT 'fx_estoque_ext' AS fx_origem, D009A_Id FROM D009A WHERE D009A_D009_Id = " . $id
            );
            if ($extensao === false) {
                $contexto->banco->desfazer();
                return array('ok' => false, 'geral' => self::SEM_ESTOQUE);
            }
            $existe = isset($extensao[0]['D009A_Id']) ? (string) $extensao[0]['D009A_Id'] : '';
            $sql = $existe !== ''
                ? "UPDATE D009A SET D009A_Flag_Atualizar_Estoque = 'S' WHERE D009A_Id = " . $existe
                : "INSERT INTO D009A (D009A_D009_Id, D009A_Flag_Atualizar_Estoque) VALUES (" . $id . ", 'S')";
            if ($contexto->banco->executar($sql) === false) {
                $contexto->banco->desfazer();
                return array('ok' => false, 'geral' => self::SEM_ESTOQUE);
            }
        }
        if (!$contexto->banco->confirmar()) {
            $contexto->banco->desfazer();
            return array('ok' => false, 'geral' => self::SEM_ESTOQUE);
        }
        return array('ok' => true, 'geral' => 'Estoque atualizado com sucesso! (' . count($ids) . ' itens) ');
    }

    /**
     * @param list<string> $ids
     * @return array{ok: bool, geral?: string}
     */
    public static function marcar(Contexto $contexto, string $campo, string $valor, array $ids): array
    {
        $ids = self::ids($ids);
        $valor = $valor === 'S' ? 'S' : 'N';
        if ($ids === array() || $contexto->banco === null || !in_array($campo, array('cotar', 'comprar', 'nao'), true)) {
            return array('ok' => false, 'geral' => self::NENHUM);
        }
        $lista = implode(', ', $ids);
        if ($campo === 'nao') {
            // A grade marca o D009; o legado grava o D049 do produto (EST009.php:50).
            $sql = "UPDATE D049 JOIN D009 ON D009_D049_Id = D049_Id SET D049_Flag_Nao_Comprar = '" . $valor
                . "' WHERE D009_Id IN (" . $lista . ') AND D009_C004_Id = ' . $contexto->empresa;
        } elseif ($campo === 'comprar') {
            $sql = "UPDATE D009 SET D009_Flag_Comprar = '" . $valor . "' WHERE D009_Id IN (" . $lista . ') AND D009_C004_Id = ' . $contexto->empresa;
        } else {
            $sql = "UPDATE D009 SET D009_Flag_Cotar = '" . $valor . "', D009_C007_Id_Comprar = " . $contexto->usuario
                . ' WHERE D009_Id IN (' . $lista . ') AND D009_C004_Id = ' . $contexto->empresa;
        }
        if ($contexto->banco->executar($sql) === false) {
            return array('ok' => false, 'geral' => self::NENHUM);
        }
        return array('ok' => true);
    }

    /** @return array{ok: bool, geral?: string, confirmar?: string, chave?: string} */
    public static function cotacao(Contexto $contexto, string $confirmado): array
    {
        $grupos = self::grupos($contexto, 'cotacao');
        if (isset($grupos['geral'])) {
            return array('ok' => false, 'geral' => (string) $grupos['geral']);
        }
        if ($confirmado !== 'S') {
            return array('ok' => false, 'confirmar' => self::aviso($grupos, ' produtos'));
        }
        $banco = $contexto->banco;
        if ($banco === null || !$banco->iniciar()) {
            return array('ok' => false, 'geral' => self::NENHUM);
        }
        $grupo = self::proximoGrupo($contexto);
        if ($grupo === null) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => self::LEITURA);
        }
        $st = $contexto->configuracao('comprasCalcularST') === 'S' ? 'S' : 'N';
        $ipi = $contexto->configuracao('comprasCalcularIPI') === 'S' ? 'S' : 'N';
        $icms = $contexto->configuracao('comprasCalcularICMS') === 'S' ? 'S' : 'N';
        $primeira = '';
        foreach ($grupos as $grupoFornecedor) {
            if (!is_array($grupoFornecedor) || !isset($grupoFornecedor['ids'])) {
                continue;
            }
            $ids = $grupoFornecedor['ids'];
            if ($ids === array()) {
                continue;
            }
            $contatos = $banco->consultar(
                "SELECT 'fx_cotar_contato' AS fx_origem, T218_D013_Id FROM T218"
                . ' WHERE T218_C007_Id_Vendedor_Interno = ' . $contexto->usuario
                . ' AND T218_D024_Id = ' . (int) $grupoFornecedor['id']
                . ' AND T218_D013_Id > 0 ORDER BY T218_Id DESC LIMIT 1'
            );
            if ($contatos === false) {
                $banco->desfazer();
                return array('ok' => false, 'geral' => self::LEITURA);
            }
            $contato = isset($contatos[0]['T218_D013_Id']) ? (int) $contatos[0]['T218_D013_Id'] : 0;
            $cotacao = self::inserir($banco, 'T218', array(
                'T218_D024_Id' => (string) $grupoFornecedor['id'],
                'T218_C004_Id' => (string) $contexto->empresa,
                'T218_D013_Id' => $contato > 0 ? (string) $contato : '0',
                'T218_C007_Id_Vendedor_Interno' => (string) $contexto->usuario,
                'T218_Data_Emissao' => 'CURDATE()',
                'T218_Flag_Acp' => '6',
                'T218_Grupo' => (string) $grupo,
                'T218_Flag_Calcular_ST' => $st,
                'T218_Flag_Calcular_IPI' => $ipi,
                'T218_Flag_Calcular_ICMS' => $icms,
            ));
            if ($cotacao === false) {
                $banco->desfazer();
                return array('ok' => false, 'geral' => self::NENHUM);
            }
            $primeira = $primeira === '' ? $cotacao : $primeira;
            if ($banco->executar('INSERT INTO T218A (T218A_T218_Id, T218A_Hora_Emissao) VALUES (' . $cotacao . ', CURTIME())') === false) {
                $banco->desfazer();
                return array('ok' => false, 'geral' => self::NENHUM);
            }
            $itens = $banco->consultar(
                "SELECT 'fx_cotar_itens' AS fx_origem, D001_Codigo_Produto, D001_Descricao_Produto, D009_Quantidade_Comprar,"
                . ' D009_Quantidade_Comprar_Calculada, D009_Id, D041_Valor_Base, D009_C004_Id, D005_Id, D037_Id, D083_Codigo_Produto_Fornecedor'
                . ' FROM D009 LEFT JOIN D049 ON D049_Id = D009_D049_Id LEFT JOIN D001 ON D001_Id = D049_D001_Id'
                . ' LEFT JOIN D037 ON D037_Id = D001_D037_Id LEFT JOIN D005 ON D005_Id = D001_D005_Id'
                . ' LEFT JOIN D041 ON D041_D049_Id = D049_Id LEFT JOIN D083 ON D083_D001_Id = D001_Id AND D083_D024_Id = ' . (int) $grupoFornecedor['id']
                . ' WHERE D009_Id IN (' . implode(', ', $ids) . ') GROUP BY D009_Id'
            );
            // Sem item, a cotação sairia vazia.
            if ($itens === false || $itens === array()) {
                $banco->desfazer();
                return array('ok' => false, 'geral' => self::LEITURA);
            }
            $item = 1;
            foreach ($itens as $linha) {
                $quantidade = (float) ($linha['D009_Quantidade_Comprar'] ?? 0);
                if ($quantidade <= 0) {
                    $quantidade = (float) ($linha['D009_Quantidade_Comprar_Calculada'] ?? 0);
                }
                if ($quantidade < 0) {
                    $quantidade = 0;
                }
                $gravado = self::inserir($banco, 'T219', array(
                    'T219_T218_Id' => $cotacao,
                    'T219_C004_Id' => (string) ($linha['D009_C004_Id'] ?? $contexto->empresa),
                    'T219_Codigo_Produto' => (string) ($linha['D001_Codigo_Produto'] ?? ''),
                    'T219_Codigo_Substituto' => (string) ($linha['D083_Codigo_Produto_Fornecedor'] ?? ''),
                    'T219_Descricao_Produto' => (string) ($linha['D001_Descricao_Produto'] ?? ''),
                    'T219_Quantidade' => (string) $quantidade,
                    'T219_Valor_Custo_Unitario' => (string) ($linha['D041_Valor_Base'] ?? ''),
                    'T219_D009_Id' => (string) ($linha['D009_Id'] ?? ''),
                    'T219_Item' => (string) $item,
                    'T219_D037_Id' => (string) ($linha['D037_Id'] ?? ''),
                    'T219_D005_Id' => (string) ($linha['D005_Id'] ?? ''),
                ));
                if ($gravado === false) {
                    $banco->desfazer();
                    return array('ok' => false, 'geral' => self::NENHUM);
                }
                $produto = (string) ($linha['D009_Id'] ?? '');
                if (ctype_digit($produto) && $banco->executar(
                    "UPDATE D009 SET D009_Flag_Cotar = 'N', D009_C007_Id_Comprar = '0' WHERE D009_Id = " . $produto
                ) === false) {
                    $banco->desfazer();
                    return array('ok' => false, 'geral' => self::NENHUM);
                }
                $item++;
            }
        }
        if (!$banco->confirmar()) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => self::NENHUM);
        }
        return array('ok' => true, 'chave' => $primeira);
    }

    /** @return array{ok: bool, geral?: string, confirmar?: string, chave?: string, abrir?: array{chave: string, titulo: string, rota: string}} */
    public static function ordem(Contexto $contexto, string $confirmado): array
    {
        $grupos = self::grupos($contexto, 'ordem');
        if (isset($grupos['geral'])) {
            return array('ok' => false, 'geral' => (string) $grupos['geral']);
        }
        if ($confirmado !== 'S') {
            return array('ok' => false, 'confirmar' => self::aviso($grupos, ' produto(s)'));
        }
        $ultima = array('ok' => false, 'geral' => self::NENHUM);
        foreach ($grupos as $grupoFornecedor) {
            if (!is_array($grupoFornecedor) || !isset($grupoFornecedor['cotacao'])) {
                continue;
            }
            $ultima = Gerar::executar($contexto, (string) $grupoFornecedor['cotacao'], array('confirmado' => 'S'));
            if (($ultima['ok'] ?? false) !== true) {
                return $ultima;
            }
        }
        return $ultima;
    }

    /**
     * @return list<array{id: string, nome: string, total: string, ids?: list<string>, cotacao?: string}>|array{geral: string}
     */
    private static function grupos(Contexto $contexto, string $tipo): array
    {
        if ($contexto->banco === null) {
            return array('geral' => self::NENHUM);
        }
        if ($tipo === 'ordem') {
            $linhas = $contexto->banco->consultar(
                "SELECT 'fx_oc_estoque' AS fx_origem, D024_Id, D024_Nome_Empresa, COUNT(T006_Id) AS total, T218_Id FROM T006"
                . ' LEFT JOIN T219 ON T006_T219_Id = T219_Id LEFT JOIN T218 ON T218_Id = T219_T218_Id'
                . ' LEFT JOIN D024 ON D024_Id = T218_D024_Id'
                . " WHERE T006_T219_Id > 0 AND T219_Flag_Comprar = 'S' AND T218_C004_Id = " . $contexto->empresa
                . ' GROUP BY D024_Id, T218_Id'
            );
        } else {
            $linhas = $contexto->banco->consultar(
                "SELECT 'fx_cotar_estoque' AS fx_origem, fornecedor.D024_Id, fornecedor.D024_Nome_Empresa,"
                . ' GROUP_CONCAT(DISTINCT D009_Id) AS D009_Ids, COUNT(DISTINCT D009_Id) AS total FROM D009'
                . ' LEFT JOIN D049 ON D049_Id = D009_D049_Id LEFT JOIN D001 ON D001_Id = D049_D001_Id'
                . ' LEFT JOIN T241 ON T241_D001_Id = D001_Id LEFT JOIN D024 AS fornecedor ON fornecedor.D024_Id = T241_D024_Id'
                . " WHERE D009_Flag_Cotar = 'S' AND D009_C004_Id = " . $contexto->empresa
                . ' AND D009_C007_Id_Comprar = ' . $contexto->usuario . ' GROUP BY fornecedor.D024_Id'
            );
        }
        if ($linhas === false) {
            return array('geral' => self::LEITURA);
        }
        if ($linhas === array()) {
            return array('geral' => self::NENHUM);
        }
        $sem = 0;
        $grupos = array();
        foreach ($linhas as $linha) {
            if ((int) ($linha['D024_Id'] ?? 0) <= 0) {
                $sem += (int) ($linha['total'] ?? 0);
                continue;
            }
            if ($tipo === 'ordem') {
                $grupos[] = array(
                    'id' => (string) $linha['D024_Id'],
                    'nome' => (string) ($linha['D024_Nome_Empresa'] ?? ''),
                    'total' => (string) ($linha['total'] ?? '0'),
                    'cotacao' => (string) ($linha['T218_Id'] ?? ''),
                );
                continue;
            }
            $ids = array_values(array_filter(array_map('trim', explode(',', (string) ($linha['D009_Ids'] ?? ''))), static fn (string $id): bool => ctype_digit($id)));
            $grupos[] = array(
                'id' => (string) $linha['D024_Id'],
                'nome' => (string) ($linha['D024_Nome_Empresa'] ?? ''),
                'total' => (string) count($ids),
                'ids' => $ids,
            );
        }
        if ($sem > 0) {
            return array('geral' => $sem === 1 ? self::SEM_FORNECEDOR : sprintf(self::SEM_FORNECEDORES, $sem));
        }
        return $grupos === array() ? array('geral' => self::NENHUM) : $grupos;
    }

    /**
     * O legado avisa "ordem de compra" também na cotação (grid_func-ajax.php:1084). $sufixo é
     * " produtos" na cotação e " produto(s)" na OC.
     *
     * @param list<array{nome: string, total: string}> $grupos
     */
    private static function aviso(array $grupos, string $sufixo): string
    {
        $nomes = array();
        foreach ($grupos as $grupo) {
            if (!is_array($grupo) || !isset($grupo['nome'])) {
                continue;
            }
            $nomes[] = $grupo['nome'] . ' ' . $grupo['total'] . $sufixo;
        }
        $quantidade = count($nomes);
        $cabeca = $quantidade > 1
            ? 'Serão geradas ' . $quantidade . ' ordens de compra para os fornecedores: '
            : 'Será gerada uma ordem de compra para o fornecedor: ';
        return $cabeca . implode('; ', $nomes);
    }

    private static function proximoGrupo(Contexto $contexto): ?int
    {
        $linhas = $contexto->banco?->consultar("SELECT 'fx_cotar_grupo' AS fx_origem, COALESCE(MAX(T218_Grupo), 0) + 1 AS proximo FROM T218");
        if (!is_array($linhas)) {
            return null;
        }
        $proximo = isset($linhas[0]['proximo']) ? (int) $linhas[0]['proximo'] : 0;
        return $proximo > 0 ? $proximo : 1;
    }

    /** @param list<string> $ids @return list<string> */
    private static function ids(array $ids): array
    {
        $limpos = array();
        foreach ($ids as $id) {
            $id = (string) $id;
            if (ctype_digit($id)) {
                $limpos[] = $id;
            }
        }
        return array_values(array_unique($limpos));
    }

    /** @param array<string, string> $campos */
    private static function inserir(\Fx\Framework\Banco\Conexao $banco, string $tabela, array $campos): string|false
    {
        $colunas = array();
        $valores = array();
        foreach ($campos as $coluna => $valor) {
            $colunas[] = $coluna;
            $valores[] = in_array($valor, array('CURDATE()', 'CURTIME()'), true) ? $valor : Literal::texto($valor);
        }
        $id = $banco->executar('INSERT INTO ' . $tabela . ' (' . implode(', ', $colunas) . ') VALUES (' . implode(', ', $valores) . ')');
        return $id === false ? false : (string) $id;
    }
}
