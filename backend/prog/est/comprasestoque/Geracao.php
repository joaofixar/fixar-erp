<?php

namespace Fx\Prog\Est\Comprasestoque;

use Fx\Dominio\Estoque\Recalculo;
use Fx\Framework\Contexto;
use Fx\Framework\Literal;
use Fx\Prog\Est\Comprasemergencia\Ordem;

/**
 * Calcular, marcar e gerar a cotação ou a OC (est009/grid_func-ajax.php:267, 469, 876 e 1045, e
 * EST015::gerarCotacaoEstoqueAutomatica, EST015.php:9329).
 *
 * shortcut: o Calcular deixa os preços para o processo automático (Fx\Dominio\Estoque\Recalculo).
 * A OC é a da aba Comprar (Comprasemergencia\Ordem). O GET_LOCK do grupo da cotação (EST015.php:9384) fica de fora. O item da cotação leva código, descrição, quantidade e custo (EST015.php:9479).
 */
final class Geracao
{
    public const NENHUM = 'Nenhum produto foi selecionado';
    public const SEM_ESTOQUE = 'ERRO! Não foi encontrado produtos para processar! Informe suporte técnico';
    public const SEM_FORNECEDOR = 'Existe um produto sem fornecedor.';
    public const SEM_FORNECEDORES = 'Existem %d produtos sem fornecedor.';
    public const LEITURA = 'Não foi possível ler os produtos marcados.';
    public const RECALCULO = 'Não foi possível recalcular o produto.';
    /** O servidor web desiste em 300 s (nginx.conf, fastcgi_read_timeout). */
    private const SEGUNDOS = 240;

    /**
     * Recalcula na hora, um produto por transação: a falha num deles não desfaz os outros (grid_func-ajax.php:469-512).
     *
     * @param list<string> $produtos
     * @return array{ok: bool, geral?: string}
     */
    public static function calcular(Contexto $contexto, array $produtos): array
    {
        $ids = self::ids($produtos);
        $banco = $contexto->banco;
        if ($ids === array() || $banco === null) {
            return array('ok' => false, 'geral' => self::SEM_ESTOQUE);
        }
        $daEmpresa = $banco->consultar(
            "SELECT 'fx_calcular_produtos' AS fx_origem, D009_Id, D001_Codigo_Produto FROM D009 LEFT JOIN D049 ON D049_Id = D009_D049_Id LEFT JOIN D001 ON D001_Id = D049_D001_Id"
            . ' WHERE D009_Id IN (' . implode(', ', $ids) . ') AND D009_C004_Id = ? ORDER BY D009_Id',
            array((string) $contexto->empresa)
        );
        if ($daEmpresa === false) {
            return array('ok' => false, 'geral' => self::LEITURA);
        }
        if ($daEmpresa === array()) {
            return array('ok' => false, 'geral' => self::SEM_ESTOQUE);
        }
        set_time_limit(0);
        $limite = time() + self::SEGUNDOS;
        $feitos = 0;
        $falhas = array();
        foreach ($daEmpresa as $p) {
            if (time() >= $limite) {
                break;
            }
            $erro = self::recalcular($contexto, (string) $p['D009_Id']);
            if ($erro === null) {
                $feitos++;
            } else {
                $falhas[] = $p['D001_Codigo_Produto'] . ': ' . $erro;
            }
        }
        $texto = $feitos . ($feitos === 1 ? ' produto recalculado.' : ' produtos recalculados.');
        $fora = count($ids) - count($daEmpresa);
        if ($fora > 0) {
            $texto .= ' ' . $fora . ($fora === 1 ? ' não encontrado' : ' não encontrados') . ' nesta empresa.';
        }
        $faltam = count($daEmpresa) - $feitos - count($falhas);
        if ($faltam > 0) {
            $texto .= ' O tempo acabou e ' . $faltam . ($faltam === 1 ? ' ficou' : ' ficaram') . ' sem recalcular: marque menos produtos por vez.';
        }
        // Com algum gravado é ok, para a lista mostrar o saldo novo; o texto diz o que falhou.
        return array('ok' => $feitos > 0, 'geral' => trim($texto . ' ' . implode(' ', $falhas)));
    }

    /** Um produto, numa transação; o deadlock com uma venda ou outro recálculo tenta de novo. */
    private static function recalcular(Contexto $contexto, string $produto): ?string
    {
        $banco = $contexto->banco;
        for ($vez = 1; ; $vez++) {
            $pedidos = Recalculo::pedidosEmAberto($banco, $produto);
            if ($pedidos === false || !$banco->iniciar()) {
                return self::RECALCULO;
            }
            $erro = Recalculo::travar($banco, $produto, $pedidos) ? Recalculo::produto($banco, $contexto, $produto) : self::RECALCULO;
            if ($erro === null && $banco->confirmar()) {
                return null;
            }
            $deadlock = str_contains($banco->erro(), 'Deadlock');
            $banco->desfazer();
            if (!$deadlock || $vez === 3) {
                return $erro ?? self::RECALCULO;
            }
        }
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
        $grupos = self::grupos($contexto);
        if (isset($grupos['geral'])) {
            return array('ok' => false, 'geral' => (string) $grupos['geral']);
        }
        if ($confirmado !== 'S') {
            return array('ok' => false, 'confirmar' => self::aviso($grupos));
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
                    // A D083 guarda 30 caracteres e a T219, 25.
                    'T219_Codigo_Substituto' => mb_substr((string) ($linha['D083_Codigo_Produto_Fornecedor'] ?? ''), 0, 25),
                    'T219_Descricao_Produto' => (string) ($linha['D001_Descricao_Produto'] ?? ''),
                    'T219_Quantidade' => (string) $quantidade,
                    'T219_Valor_Custo_Unitario' => (string) ($linha['D041_Valor_Base'] ?? '0'),
                    'T219_D009_Id' => (string) ($linha['D009_Id'] ?? ''),
                    'T219_Item' => (string) $item,
                    'T219_D037_Id' => (string) ($linha['D037_Id'] ?? '0'),
                    'T219_D005_Id' => (string) ($linha['D005_Id'] ?? '0'),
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
        return Ordem::executar($contexto, $confirmado);
    }

    /**
     * @return list<array{id: string, nome: string, total: string, ids: list<string>}>|array{geral: string}
     */
    private static function grupos(Contexto $contexto): array
    {
        if ($contexto->banco === null) {
            return array('geral' => self::NENHUM);
        }
        $linhas = $contexto->banco->consultar(
            "SELECT 'fx_cotar_estoque' AS fx_origem, fornecedor.D024_Id, fornecedor.D024_Nome_Empresa,"
            . ' GROUP_CONCAT(DISTINCT D009_Id) AS D009_Ids, COUNT(DISTINCT D009_Id) AS total FROM D009'
            . ' LEFT JOIN D049 ON D049_Id = D009_D049_Id LEFT JOIN D001 ON D001_Id = D049_D001_Id'
            . ' LEFT JOIN T241 ON T241_D001_Id = D001_Id LEFT JOIN D024 AS fornecedor ON fornecedor.D024_Id = T241_D024_Id'
            . " WHERE D009_Flag_Cotar = 'S' AND D009_C004_Id = " . $contexto->empresa
            . ' AND D009_C007_Id_Comprar = ' . $contexto->usuario . ' GROUP BY fornecedor.D024_Id'
        );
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
     * O legado avisa "ordem de compra" também na cotação (grid_func-ajax.php:1084).
     *
     * @param list<array{nome: string, total: string}> $grupos
     */
    private static function aviso(array $grupos): string
    {
        $nomes = array();
        foreach ($grupos as $grupo) {
            if (!is_array($grupo) || !isset($grupo['nome'])) {
                continue;
            }
            $nomes[] = $grupo['nome'] . ' ' . $grupo['total'] . ' produtos';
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
