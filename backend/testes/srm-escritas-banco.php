<?php

// As gravações do S.R.M. contra um MariaDB de verdade, com os gatilhos e as rotinas do Hardness: cotação de
// estoque e de emergência, a OC, a OT, a loja, a OP, a montagem, as parcelas, a importação entre OCs, o CFOP e as alíquotas,
// o CT-e com o contas a pagar e a conta do lançamento na projeção. Em cada uma, a falha no meio desfaz tudo.
// Só roda com FX_BANCO_TESTE apontando para o socket de uma base de teste (descartável).

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$socket = (string) getenv('FX_BANCO_TESTE');
if ($socket === '') {
    echo "pulado (sem FX_BANCO_TESTE)\n";
    exit(0);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Framework\Banco\Conexao;
use Fx\Framework\Banco\Mysqli;

const ID = 990100;      // a empresa da sessão, a pessoa e os cadastros comuns
const ORIGEM = 990101;  // a empresa de onde sai a transferência
const F1 = 990111;
const F2 = 990112;
const CLIENTE = 990113;
const P1 = 990121;      // comprado, do F1
const P2 = 990122;      // comprado, do F2, sem NCM, sem unidade e sem tabela de preço
const P3 = 990123;      // produzido, do F1, com o P4 na engenharia
const P4 = 990124;
const P2_ORIGEM = 990125; // o P2 na outra empresa
const COMPRA = 990131;
const VENDA = 990132;
const FRETE = 990133;
const LONGO = 'FAB-1234567890-ABCDEFGHI-XYZ'; // 28: cabe na D083, não cabe na T219 (25) nem na T225 (18)

/** O banco de verdade que recusa, a partir da n-ésima, a consulta ou o comando com o trecho. */
final class Recusa implements Conexao
{
    public bool $recusou = false;

    public function __construct(private Conexao $banco, private string $trecho, private int $vez = 1)
    {
    }

    private function recusa(string $sql): bool
    {
        if (!str_contains($sql, $this->trecho) || --$this->vez > 0) {
            return false;
        }
        return $this->recusou = true;
    }

    public function consultar(string $sql, array $valores = array()): array|false
    {
        return $this->recusa($sql) ? false : $this->banco->consultar($sql, $valores);
    }

    public function executar(string $sql, array $valores = array()): string|false
    {
        return $this->recusa($sql) ? false : $this->banco->executar($sql, $valores);
    }

    public function erro(): string
    {
        return $this->banco->erro();
    }

    public function iniciar(): bool
    {
        return $this->banco->iniciar();
    }

    public function confirmar(): bool
    {
        return $this->banco->confirmar();
    }

    public function desfazer(): bool
    {
        return $this->banco->desfazer();
    }
}

$conectar = static function (string $charset, string $modo) use ($socket): \mysqli {
    $conexao = new \mysqli('localhost', (string) (getenv('FX_BANCO_USUARIO') ?: 'root'), (string) getenv('FX_BANCO_SENHA'), (string) (getenv('FX_BANCO_NOME') ?: 'fixar'), 0, $socket);
    $conexao->set_charset($charset);
    $conexao->query("SET SESSION sql_mode = '" . $modo . "'");
    return $conexao;
};
// $cru monta e confere por fora: só vê o que foi confirmado. $banco é a conexão da tela (Configuracao::conectar).
$cru = $conectar('utf8mb4', '');
$banco = new Mysqli($conectar('utf8mb4', 'STRICT_TRANS_TABLES'));

$ids = static fn (string $sql): string => implode(', ', array_column($cru->query($sql)->fetch_all(MYSQLI_NUM), 0)) ?: '0';
$limpar = static function () use ($cru, $ids): void {
    $empresas = ID . ', ' . ORIGEM;
    $produtos = implode(', ', array(P1, P2, P3, P4, P2_ORIGEM));
    $pessoas = F1 . ', ' . F2 . ', ' . CLIENTE . ', ' . $ids("SELECT D024_Id FROM D024 WHERE D024_Cnpj = '99.888.777/0001-66'");
    $cotacoes = $ids('SELECT T218_Id FROM T218 WHERE T218_C004_Id IN (' . $empresas . ')');
    $ordens = $ids('SELECT T224_Id FROM T224 WHERE T224_C004_Id IN (' . $empresas . ')');
    $itens = $ids('SELECT T225_Id FROM T225 WHERE T225_T224_Id IN (' . $ordens . ')');
    $ops = $ids('SELECT T255_Id FROM T255 WHERE T255_C004_Id IN (' . $empresas . ')');
    $daOp = $ids('SELECT T256_Id FROM T256 WHERE T256_T255_Id IN (' . $ops . ')');
    $ctes = $ids('SELECT T084_Id FROM T084 WHERE T084_C004_Id IN (' . $empresas . ')');
    foreach (array(
        'T261' => 'T256_Id IN (' . $daOp . ')', 'T256A' => 'T256_Id IN (' . $daOp . ')', 'T256' => 'Id IN (' . $daOp . ')', 'T255A' => 'T255_Id IN (' . $ops . ')', 'T255' => 'Id IN (' . $ops . ')',
        'T204' => 'T225_Id IN (' . $itens . ')', 'T202' => 'T219_Id IN (SELECT T219_Id FROM T219 WHERE T219_T218_Id IN (' . $cotacoes . '))', 'T225A' => 'T225_Id IN (' . $itens . ')', 'T225' => 'Id IN (' . $itens . ')',
        'T226' => 'T224_Id IN (' . $ordens . ')', 'T228' => 'T224_Id IN (' . $ordens . ')', 'T224A' => 'T224_Id IN (' . $ordens . ')', 'T224' => 'Id IN (' . $ordens . ')',
        'T220' => 'T218_Id IN (' . $cotacoes . ')', 'T219A' => 'T219_Id IN (SELECT T219_Id FROM T219 WHERE T219_T218_Id IN (' . $cotacoes . '))', 'T219' => 'T218_Id IN (' . $cotacoes . ')', 'T218A' => 'T218_Id IN (' . $cotacoes . ')', 'T218' => 'Id IN (' . $cotacoes . ')',
        'T186' => 'T001_Id IN (SELECT T001_Id FROM T001 WHERE T001_C004_Id IN (' . $empresas . '))', 'T001' => 'C004_Id IN (' . $empresas . ')',
        'T006' => 'C004_Id IN (' . $empresas . ')', 'T005' => 'C004_Id IN (' . $empresas . ')', 'T004' => 'C004_Id IN (' . $empresas . ')', 'T003' => 'C004_Id IN (' . $empresas . ')',
        'T066' => 'D009_Id IN (' . $produtos . ')', 'D004' => 'C004_Id = ' . ID, 'D146' => 'Id = ' . ID, 'T241' => 'D001_Id IN (' . $produtos . ')', 'D083' => 'D001_Id IN (' . $produtos . ')', 'D074' => 'D001_Id IN (' . $produtos . ')',
        'T071' => 'D009_Id IN (' . $produtos . ')', 'T048' => 'C004_Id IN (' . $empresas . ')', 'T047' => 'C004_Id IN (' . $empresas . ')', 'D042' => 'D049_Id IN (' . $produtos . ')', 'D041' => 'D049_Id IN (' . $produtos . ')', 'D009A' => 'D009_Id IN (' . $produtos . ')', 'D009' => 'Id IN (' . $produtos . ')', 'D049' => 'Id IN (' . $produtos . ')', 'D001A' => 'D001_Id IN (' . $produtos . ')', 'D001' => 'Id IN (' . $produtos . ')',
        'T085' => 'T084_Id IN (' . $ctes . ')', 'T084A' => 'T084_Id IN (' . $ctes . ')', 'T084' => 'Id IN (' . $ctes . ')', 'T013' => 'C004_Id = ' . ID, 'T015' => 'C004_Id = ' . ID, 'T019' => 'C004_Id = ' . ID, 'T018' => 'C004_Id = ' . ID,
        'D022' => "Cnpj = '99.888.777/0001-66'", 'D024' => 'Id IN (' . $pessoas . ')', 'D145' => 'Id = ' . ID, 'D149' => 'Id = ' . ID, 'D006' => 'Id IN (' . COMPRA . ', ' . VENDA . ', ' . FRETE . ')', 'D059' => 'Id = ' . ID,
        'D014' => 'Id IN (' . ID . ', ' . ORIGEM . ')', 'D073' => 'Id = ' . ID, 'D005' => 'Id = ' . ID, 'D037' => 'Id = ' . ID, 'D053' => 'C004_Id = ' . ID, 'D020' => 'Id = ' . ID, 'D018' => 'Id = ' . ID, 'C007' => 'Id = ' . ID, 'C004' => 'Id IN (' . $empresas . ')',
        'T162' => 'C007_Id = ' . ID,
    ) as $tabela => $onde) {
        $cru->query('DELETE FROM ' . $tabela . ' WHERE ' . $tabela . '_' . $onde);
        exigir($cru->errno === 0, 'limpar ' . $tabela . ': ' . $cru->error);
    }
};
$por = static function (string $tabela, array $linha) use ($cru): int {
    $cru->execute_query('INSERT INTO ' . $tabela . ' (' . implode(', ', array_map(static fn (string $c): string => $tabela . '_' . $c, array_keys($linha))) . ') VALUES ('
        . implode(', ', array_fill(0, count($linha), '?')) . ')', array_map('strval', array_values($linha)));
    exigir($cru->errno === 0, 'fixture ' . $tabela . ': ' . $cru->error);
    return (int) $cru->insert_id;
};
$todos = static function (string $sql) use ($cru): array {
    $resultado = $cru->query($sql);
    exigir($resultado !== false, 'conferência: ' . $cru->error . ' | ' . $sql);
    return $resultado->fetch_all(MYSQLI_ASSOC);
};
$um = static fn (string $sql): array => $todos($sql)[0] ?? array();
$roda = static function (string $sql) use ($cru): void {
    exigir($cru->query($sql) !== false, 'preparo: ' . $cru->error . ' | ' . $sql);
};
// Compara as colunas pedidas: número como número, o resto como texto.
$confere = static function (array $linha, array $esperado, string $caso): void {
    foreach ($esperado as $coluna => $valor) {
        $veio = $linha[$coluna] ?? null;
        exigir(is_int($valor) || is_float($valor) ? $veio !== null && abs((float) $veio - $valor) < 0.0001 : $veio === $valor, $caso . ', ' . $coluna . ': veio ' . json_encode($veio) . ', esperado ' . json_encode($valor));
    }
};
$foto = static fn (): string => json_encode($todos('CHECKSUM TABLE T218, T218A, T219, T219A, T220, T047, T048, T071, T224, T224A, T225, T225A, T226, T228, T001, T186, T255, T255A, T256, T256A, T261, T006, T004, D009, D009A,'
    . ' T066, T241, T084, T084A, T085, T015, T018, T019, D022, D024, T162'));

$C031 = array_fill_keys(array('desabilitarCompraEmergencia', 'desabilitarCotacaoEmergencia', 'desabilitarProducaoEmergencia'), 'N')
    + array_fill_keys(array('comprasCalcularST', 'comprasCalcularIPI', 'comprasCalcularICMS', 'gerarPagarAutoAoImportarCTe'), 'S') + array('diasGerarDataVencimento' => '10');
$pede = static fn (string $tela, string $caminho, array $post, ?Conexao $por = null, string $modulo = 'est', array $mais = array()): array => pedirJson(
    $modulo, $tela, $caminho, post: $post, envio: true, permissoes: array(22, 94, 95, 150, 171, 173, 181), banco: $por ?? $banco, hardness: array('empresaAtual' => ID, 'C031' => $mais + $C031), usuario: ID
)[1];
$passa = static function (string $caso, array $resposta) use ($banco): array {
    exigir(($resposta['ok'] ?? false) === true, $caso . ': ' . json_encode($resposta, JSON_UNESCAPED_UNICODE) . ' ' . $banco->erro());
    return $resposta;
};
/** Recusa cada trecho, na vez dada, e exige que a base fique como estava. */
$desfaz = static function (string $caso, array $trechos, \Closure $pedido) use ($banco, $foto): void {
    $antes = $foto();
    foreach ($trechos as $trecho => $vez) {
        $falho = new Recusa($banco, $trecho, $vez);
        $resposta = $pedido($falho);
        exigir($falho->recusou, $caso . ': o pedido não chegou a ' . $trecho . ' (' . $vez . '): ' . json_encode($resposta, JSON_UNESCAPED_UNICODE) . ' ' . $banco->erro());
        exigir(($resposta['ok'] ?? null) === false && $foto() === $antes, $caso . ': a falha em ' . $trecho . ' (' . $vez . ') não desfez tudo: ' . json_encode($resposta, JSON_UNESCAPED_UNICODE));
    }
};

$limpar();
register_shutdown_function($limpar);

// Os cadastros.
foreach (array(ID => '11.222.333/0001-81', ORIGEM => '11.222.333/0002-62') as $empresa => $cnpj) {
    $por('C004', array('Id' => $empresa, 'D018_Id' => ID, 'D020_Id' => ID, 'D024_Id' => $empresa === ID ? CLIENTE : F2, 'Nome_Empresa' => 'EMPRESA ' . $empresa, 'Cnpj' => $cnpj, 'Flag_Ativo' => 'S',
        'Casas_Decimais_Preco' => 2, 'Percentual_PIS' => 1.65, 'Percentual_COFINS' => 7.6, 'Codigo_Regime_Tributario' => 3));
}
$por('C007', array('Id' => ID, 'Login' => 'fxprova', 'Nome' => 'PROVA', 'Primeiro_Nome' => 'PROVA'));
$por('D018', array('Id' => ID, 'UF' => 'SP', 'Codigo_IBGE' => 35));
$por('D020', array('Id' => ID, 'D018_Id' => ID, 'Nome_Cidade' => 'SÃO PAULO', 'Codigo_IBGE' => '3550308'));
$por('D053', array('D018_Id' => ID, 'C004_Id' => ID, 'Aliquota_ICMS_Compra' => 12));
foreach (array(F1 => '55.444.333/0001-22', F2 => '66.555.444/0001-33', CLIENTE => '77.666.555/0001-44') as $pessoa => $cnpj) {
    $por('D024', array('Id' => $pessoa, 'D018_Id' => ID, 'D020_Id' => ID, 'Nome_Empresa' => 'PESSOA ' . $pessoa, 'Cnpj' => $cnpj, 'Flag_Pessoa_Fisica_Juridica' => 'J', 'Flag_Ativo' => 'S', 'Flag_Revenda_Consumidor' => 'R'));
}
$por('D037', array('Id' => ID, 'Unidade' => 'PC'));
$por('D005', array('Id' => ID, 'Classificacao_Fiscal' => '84818099', 'Flag_Ativo' => 'S'));
$por('D149', array('Id' => ID, 'D005_Id' => ID, 'C004_Id' => ID, 'Aliquota_PIS' => 2, 'Aliquota_COFINS' => 9));
$por('D059', array('Id' => ID, 'Codigo_ST' => '00'));
$por('D073', array('Id' => ID));
foreach (array(ID => 990141, ORIGEM => 990142) as $conta => $grupo) {
    $por('D014', array('Id' => $conta, 'D032_Id' => $grupo, 'SubConta' => 'CONTA ' . $conta, 'Flag_Tipo' => 'PG'));
}
$cfop = array('D059_Id' => ID, 'Flag_Inativo' => 'N', 'Flag_Isento_ICMS' => 'N');
$por('D006', $cfop + array('Id' => COMPRA, 'Codigo_CFOP' => '1.102', 'Flag_Entrada_Saida' => 'E', 'Flag_Venda_Compra_Outros' => 'C', 'Situacao_Tributaria_PIS' => '50', 'Situacao_Tributaria_COFINS' => '50', 'Observacao' => 'Compra'));
$por('D006', $cfop + array('Id' => VENDA, 'Codigo_CFOP' => '5.102', 'Flag_Entrada_Saida' => 'S', 'Flag_Venda_Compra_Outros' => 'V', 'Flag_Estoque' => 'D'));
$por('D006', $cfop + array('Id' => FRETE, 'C004_Id' => ID, 'Codigo_CFOP' => '1.353', 'Codigo_CFOP_Contra_Partida' => '9.753', 'Flag_Entrada_Saida' => 'E', 'Flag_Venda_Compra_Outros' => 'TR', 'Flag_Gera_Contas' => 'P', 'D014_Id' => ID, 'D073_Id' => ID));
$por('D145', array('Id' => ID, 'D006_Id' => COMPRA, 'C004_Id' => ID));
foreach (array(P1 => 'CP', P2 => 'CP', P3 => 'PD', P4 => 'CP') as $produto => $tipo) {
    $por('D001', array('Id' => $produto, 'Codigo_Produto' => 'FX-' . $produto, 'Descricao_Produto' => 'Peça de aço ' . $produto, 'Peso_Unitario_Kg' => 0.5) + ($produto === P2 ? array() : array('D005_Id' => ID, 'D037_Id' => ID)));
    $por('D049', array('Id' => $produto, 'D001_Id' => $produto, 'Flag_Tipo' => $tipo, 'Origem_Mercadoria' => '0', 'Flag_Nacional_Importado' => 'N'));
    $por('D009', array('Id' => $produto, 'D049_Id' => $produto, 'D001_Id' => $produto, 'C004_Id' => ID, 'Quantidade_Estoque' => 40));
    $por('T241', array('D001_Id' => $produto, 'D024_Id' => $produto === P2 ? F2 : F1));
}
$por('D009', array('Id' => P2_ORIGEM, 'D049_Id' => P2, 'D001_Id' => P2, 'C004_Id' => ORIGEM, 'Quantidade_Estoque' => 50));
// O gatilho só calcula o saldo líquido ao alterar.
$roda('UPDATE D009 SET D009_Quantidade_Estoque = 41 WHERE D009_Id IN (' . implode(', ', array(P1, P2, P3, P4, P2_ORIGEM)) . ')');
$roda('UPDATE D009 SET D009_Quantidade_Comprar = 12 WHERE D009_Id = ' . P1);
$roda('UPDATE D009 SET D009_Quantidade_Comprar_Calculada = 7.5 WHERE D009_Id = ' . P2);
$por('D041', array('D049_Id' => P1, 'Valor_Base' => 8.5));
$por('D083', array('D001_Id' => P1, 'D049_Id' => P1, 'D024_Id' => F1, 'Codigo_Produto_Fornecedor' => LONGO));
$por('D074', array('D001_Id' => P3, 'D001_Id_Composicao' => P4, 'Quantidade' => 2));

// 1. Cotação de estoque: uma por fornecedor.
$passa('marcar para cotar', $pede('comprasestoque', 'comando/marcar', array('campo' => 'cotar', 'valor' => 'S', 'chaves' => array((string) P1, (string) P2))));
exigir(isset($pede('comprasestoque', 'comando/cotacao', array())['confirmar']), 'a cotação de estoque pergunta antes');
$cotar = static fn (?Conexao $por = null): array => $pede('comprasestoque', 'comando/cotacao', array('confirmado' => 'S'), $por);
$desfaz('cotação de estoque', array('fx_cotar_itens' => 2, 'INSERT INTO T219' => 2, 'UPDATE D009 SET D009_Flag_Cotar' => 2), $cotar);
$passa('cotação de estoque', $cotar());
$cotacoes = $todos('SELECT * FROM T218 JOIN T218A ON T218A_T218_Id = T218_Id JOIN T219 ON T219_T218_Id = T218_Id WHERE T218_C004_Id = ' . ID . ' ORDER BY T218_D024_Id');
exigir(count($cotacoes) === 2 && $cotacoes[0]['T218_Grupo'] === $cotacoes[1]['T218_Grupo'] && $cotacoes[0]['T218_Id'] !== $cotacoes[1]['T218_Id'], 'duas cotações, um grupo: ' . count($cotacoes));
// O custo da tabela (D041) dura até a totalização, que o refaz a partir do preço, ainda zero: no Hardness é igual.
$confere($cotacoes[0], array('T218_D024_Id' => F1, 'T218_C007_Id_Vendedor_Interno' => ID, 'T218_Data_Emissao' => date('Y-m-d'), 'T218_Flag_Acp' => '6', 'T218_Flag_Calcular_ICMS' => 'S', 'T219_D009_Id' => P1,
    'T219_Quantidade' => 12, 'T219_Valor_Custo_Unitario' => 0, 'T219_Codigo_Substituto' => substr(LONGO, 0, 25), 'T219_Descricao_Produto' => 'Peça de aço ' . P1, 'T219_D005_Id' => ID, 'T219_D037_Id' => ID, 'T219_Item' => 1), 'a cotação do F1');
$confere($cotacoes[1], array('T218_D024_Id' => F2, 'T219_D009_Id' => P2, 'T219_Quantidade' => 7.5, 'T219_Valor_Custo_Unitario' => 0, 'T219_D005_Id' => 0, 'T219_D037_Id' => 0), 'a cotação do F2, com o produto incompleto');
$confere($um('SELECT D009_Flag_Cotar, D009_C007_Id_Comprar FROM D009 WHERE D009_Id = ' . P1), array('D009_Flag_Cotar' => 'N', 'D009_C007_Id_Comprar' => 0), 'a marca sai');

// 2. Emergência: os pedidos.
$por('T005', array('Id' => ID, 'C004_Id' => ID, 'D024_Id' => CLIENTE, 'Data_Emissao' => date('Y-m-d'), 'Flag_Status' => 0, 'C007_Id_Vendedor_Interno' => ID));
$pedido = static fn (int $id, int $produto, float $quantidade, array $mais = array()): int => $por('T006', $mais + array('Id' => $id, 'T005_Id' => ID, 'C004_Id' => ID, 'D009_Id' => $produto, 'D006_Id' => VENDA, 'D024_Id' => CLIENTE,
    'Quantidade' => $quantidade, 'Codigo_Produto' => 'FX-' . $produto, 'Descricao_Produto' => 'Peça de aço ' . $produto, 'Valor_Preco_Sem_Desconto_Unitario' => 20, 'Valor_Preco_Unitario' => 19, 'Valor_Custo_Unitario' => 11, 'Quantidade_Estoque' => 0)
    + ($produto === P2 ? array() : array('D005_Id' => ID, 'D037_Id' => ID)));
$pedido(990201, P1, 10, array('Quantidade_Estoque' => 2));
$pedido(990202, P2, 3);
$pedido(990203, P3, 5);
$marcar = static fn (array $itens, string $tela = 'comprasemergencia'): array => $passa('marcar', $pede($tela, 'comando/marcar', array('valor' => 'S', 'chaves' => array_map('strval', $itens))));
$marcar(array(990201, 990202, 990203));
$emergencia = static fn (?Conexao $por = null): array => $pede('comprasemergencia', 'comando/cotacaoAutomatica', array('confirmado' => 'S'), $por);
$desfaz('cotação de emergência', array('fx_ped_comp' => 1, 'INSERT INTO T219' => 3, 'INSERT INTO T218A' => 2), $emergencia);
$passa('cotação de emergência', $emergencia());
$itemDe = static fn (int $t006): array => $um('SELECT * FROM T219 JOIN T218 ON T218_Id = T219_T218_Id WHERE T219_T006_Id = ' . $t006);
$confere($itemDe(990201), array('T218_D024_Id' => F1, 'T219_D009_Id' => P1, 'T219_Quantidade' => 8, 'T219_Valor_Custo_Unitario' => 0, 'T219_Codigo_Substituto' => substr(LONGO, 0, 25)), 'o que falta do pedido');
$confere($itemDe(990202), array('T218_D024_Id' => F2, 'T219_D009_Id' => P2, 'T219_Quantidade' => 3), 'o do outro fornecedor');
$confere($itemDe(990203), array('T218_D024_Id' => F1, 'T219_D009_Id' => P4, 'T219_Quantidade' => 10, 'T219_Valor_Custo_Unitario' => 0), 'o produzido cota o componente');
exigir($itemDe(990201)['T218_Id'] === $itemDe(990203)['T218_Id'], 'os dois do F1 na mesma cotação');

// A manual põe o item numa cotação que já existe; a do orçamento segue o mesmo caminho pela T004.
$pedido(990204, P1, 4);
$pedido(990205, P1, 6);
$marcar(array(990204));
$manual = static fn (?Conexao $por = null): array => $pede('comprasemergencia', 'comando/cotacaoManual', array('confirmado' => 'S', 'cotacao' => $cotacoes[0]['T218_Id']), $por);
$por('T218', array('Id' => ORIGEM, 'C004_Id' => ORIGEM, 'D024_Id' => F1));
$deOutra = $pede('comprasemergencia', 'comando/cotacaoManual', array('confirmado' => 'S', 'cotacao' => (string) ORIGEM));
exigir(($deOutra['ok'] ?? null) === false && $um('SELECT COUNT(*) AS n FROM T219 WHERE T219_T218_Id = ' . ORIGEM)['n'] == 0, 'a manual não entra na cotação de outra empresa: ' . json_encode($deOutra));
$desfaz('cotação manual', array('INSERT INTO T219' => 1), $manual);
$passa('cotação manual', $manual());
$confere($itemDe(990204), array('T218_Id' => (int) $cotacoes[0]['T218_Id'], 'T219_Quantidade' => 4), 'a manual');
$marcar(array(990205));
$passa('cotação manual, outra', $manual());
$por('T003', array('Id' => ID, 'C004_Id' => ID, 'D024_Id' => CLIENTE, 'Flag_Status_Orcamento' => 'P', 'Data_Emissao' => date('Y-m-d')));
$por('T004', array('Id' => ID, 'T003_Id' => ID, 'C004_Id' => ID, 'D009_Id' => P2, 'D006_Id' => VENDA, 'Flag_Comprar' => 'S', 'Quantidade' => 2, 'Codigo_Produto' => 'FX-' . P2, 'Valor_Preco_Sem_Desconto_Unitario' => 15));
$marcar(array(ID), 'cotacaoemergencia');
$orcamento = static fn (?Conexao $por = null): array => $pede('cotacaoemergencia', 'comando/cotacaoAutomatica', array('confirmado' => 'S'), $por);
$desfaz('cotação do orçamento', array('INSERT INTO T219' => 1), $orcamento);
$passa('cotação do orçamento', $orcamento());
$confere($um('SELECT * FROM T219 WHERE T219_T004_Id = ' . ID), array('T219_D009_Id' => P2, 'T219_Quantidade' => 2, 'T219_Valor_Custo_Unitario' => 0, 'T219_Flag_Origem_Produto' => '0', 'T219_D005_Id' => 0), 'o item do orçamento');

// 3. A OC, uma por fornecedor. O comprador já escolheu o fornecedor e preencheu o preço e o fiscal na cotação.
$escolher = static function (int $t006, float $preco) use ($roda): void {
    $roda("UPDATE T219 JOIN T006 ON T006_Id = T219_T006_Id SET T006_T219_Id = T219_Id, T219_Flag_Comprar = 'S', T219_D006_Id = " . COMPRA . ', T219_D005_Id = ' . ID . ", T219_Flag_Origem_Produto = '0',"
        . ' T219_Valor_Preco_Unitario = ' . $preco . ', T219_Valor_Preco_Sem_Desconto_Unitario = ' . $preco . ' WHERE T219_T006_Id = ' . $t006);
};
foreach (array(990201 => 10, 990202 => 7, 990203 => 2.5, 990204 => 9) as $t006 => $preco) {
    $escolher($t006, $preco);
}
$por('T220', array('T218_Id' => $itemDe(990201)['T218_Id'], 'Numero_Parcela' => 1, 'Prazos_Dias' => 30, 'Valor_Parcela' => 105));
$por('T202', array('T219_Id' => $itemDe(990201)['T219_Id'], 'Descricao' => 'Embalagem', 'Valor_Unitario' => 3));
$ordem = static fn (?Conexao $por = null, string $existente = ''): array => $pede('comprasemergencia', 'comando/ordemCompra', array('aba' => 'comprar', 'confirmado' => 'S', 'ordem' => $existente), $por);
$estoque = array_column($todos('SELECT D009_Id, D009_Quantidade_Estoque_Liquido AS q FROM D009 WHERE D009_C004_Id = ' . ID), 'q', 'D009_Id');
$desfaz('ordem de compra', array('INSERT INTO T225 ' => 3, 'INSERT INTO T226' => 1, 'T225_Gravar_Totalizacao' => 4, 'T224_Gravar_Totalizacao_3' => 3, 'fx_oc_novos' => 1, 'SELECT T224_Grupo' => 1, 'SELECT T225_Id FROM T225' => 1,
    'fx_verificar_oc' => 2, 'fx_venda_oc' => 1, 'fx_fiscal_oc' => 1, 'fx_documento_oc' => 1), $ordem);
$passa('ordem de compra', $ordem());
$ordens = $todos('SELECT * FROM T224 JOIN T224A ON T224A_T224_Id = T224_Id WHERE T224_C004_Id = ' . ID . ' ORDER BY T224_D024_Id');
exigir(count($ordens) === 2 && $ordens[0]['T224_Grupo'] === $ordens[1]['T224_Grupo'], 'uma OC por fornecedor, um grupo: ' . count($ordens));
$confere($ordens[0], array('T224_D024_Id' => F1, 'T224_Flag_Status' => 0, 'T224_Data_Emissao' => date('Y-m-d'), 'T224_Flag_Revenda_Consumidor' => 'R', 'T224_Prazos_Pagamentos' => '30', 'T224_Valor_Total_Produtos' => 141, 'T224_Valor_Total_Agregados' => 3, 'T224_Valor_Total' => 144), 'a OC do F1');
$confere($ordens[1], array('T224_D024_Id' => F2, 'T224_Valor_Total_Produtos' => 21, 'T224_Valor_Total' => 21), 'a OC do F2');
$confere($um('SELECT COUNT(*) AS n, MAX(T228_Descricao) AS d, MAX(T228_C007_Id) AS u FROM T228 WHERE T228_T224_Id = ' . $ordens[0]['T224_Id']), array('n' => 1, 'd' => 'Pedido Gerado', 'u' => ID), 'o histórico');
$confere($um('SELECT * FROM T226 WHERE T226_T224_Id = ' . $ordens[0]['T224_Id']), array('T226_Prazos_Dias' => 30, 'T226_Valor_Parcela' => 105), 'a parcela');
// O pedido aponta para a OC pelo item cotado (T006_T219_Id = T225_T219_Id); a T006_T225_Id é só da transferência (EST016.php:5741).
$itemOc = static fn (int $t006): array => $um('SELECT T225.*, T219_Flag_Comprar, T218_Flag_Perdido FROM T006 JOIN T225 ON T225_T219_Id = T006_T219_Id JOIN T219 ON T219_Id = T225_T219_Id JOIN T218 ON T218_Id = T219_T218_Id WHERE T006_Id = ' . $t006);
foreach (array(990201 => array(0, P1, 8, 10, 80), 990203 => array(0, P4, 10, 2.5, 25), 990204 => array(0, P1, 4, 9, 36), 990202 => array(1, P2, 3, 7, 21)) as $t006 => [$qual, $produto, $quantidade, $preco, $total]) {
    $confere($itemOc($t006), array('T225_T224_Id' => (int) $ordens[$qual]['T224_Id'], 'T225_D009_Id' => $produto, 'T225_Quantidade' => $quantidade, 'T225_Valor_Preco_Unitario' => $preco, 'T225_Valor_Preco_Sem_Desconto_Unitario' => $preco,
        'T225_Valor_Total_Preco' => $total, 'T225_D006_Id' => COMPRA, 'T225_D005_Id' => ID, 'T225_Classificacao_Fiscal' => '84818099', 'T225_Quantidade_Estoque' => (float) $estoque[$produto],
        'T219_Flag_Comprar' => 'N', 'T218_Flag_Perdido' => 'F'), 'o item da OC do pedido ' . $t006);
}
$confere($um('SELECT D009_Quantidade_OC FROM D009 WHERE D009_Id = ' . P1), array('D009_Quantidade_OC' => 12), 'o gatilho soma o que foi comprado');

// Numa OC que já existe.
$escolher(990205, 5);
$existente = static fn (?Conexao $por = null): array => $ordem($por, $ordens[0]['T224_Id']);
$desfaz('item numa OC que existe', array('INSERT INTO T225 ' => 1, "SET T219_Flag_Comprar = 'N'" => 1, 'T224_Gravar_Totalizacao_3' => 1), $existente);
$passa('item numa OC que existe', $existente());
$confere($itemOc(990205), array('T225_T224_Id' => (int) $ordens[0]['T224_Id'], 'T225_Quantidade' => 6, 'T225_Valor_Total_Preco' => 30, 'T225_Codigo_Substituto' => substr(LONGO, 0, 18), 'T225_Quantidade_Estoque' => (float) $estoque[P1], 'T219_Flag_Comprar' => 'N'), 'o item incluído');
$confere($um('SELECT * FROM T224 WHERE T224_Id = ' . $ordens[0]['T224_Id']), array('T224_Valor_Total_Produtos' => 171, 'T224_Valor_Total' => 174), 'o total com o item novo');

// 4. A transferência: o pedido aponta para o item da OT.
$pedido(990206, P2, 4);
$marcar(array(990206));
$transferir = static fn (?Conexao $por = null): array => $pede('comprasemergencia', 'comando/transferencia', array('confirmado' => 'S', 'empresa' => (string) ORIGEM), $por);
$desfaz('transferência', array('INSERT INTO T225 ' => 1, 'UPDATE T006 SET T006_T225_Id' => 1, 'UPDATE D009' => 1), $transferir);
$ot = $passa('transferência', $transferir())['chave'];
$confere($um('SELECT * FROM T006 JOIN T225 ON T225_Id = T006_T225_Id JOIN T224 ON T224_Id = T225_T224_Id WHERE T006_Id = 990206'), array('T224_Id' => (int) $ot, 'T224_Flag_Tipo' => '2', 'T224_D024_Id' => F2, 'T224_C004_Id' => ID,
    'T225_D009_Id' => P2, 'T225_Quantidade' => 4, 'T225_Flag_Origem_Produto' => '0', 'T225_Descricao_Produto' => 'Peça de aço ' . P2, 'T006_Flag_Gerar_Cotacao' => 'N'), 'a OT e o vínculo');

// 5. Recuperar loja: a saída da LOJA e a entrada na locação do pedido.
$por('D146', array('Id' => ID, 'Descricao' => 'LOJA'));
$por('D004', array('Id' => ID, 'C004_Id' => ID, 'Local' => 'LOJA', 'D146_Id' => ID));
$por('D004', array('Id' => ORIGEM, 'C004_Id' => ID, 'Local' => 'A-01'));
$por('T066', array('Id' => ID, 'D004_Id' => ID, 'D009_Id' => P1, 'Quantidade_Estoque' => 9));
$por('T066', array('Id' => ORIGEM, 'D004_Id' => ORIGEM, 'D009_Id' => P1, 'Quantidade_Estoque' => 0));
$roda('UPDATE D009 SET D009_Quantidade_Estoque = 40 WHERE D009_Id = ' . P1);
$pedido(990207, P1, 5, array('T066_Id' => ORIGEM));
$marcar(array(990207));
$loja = static fn (?Conexao $por = null): array => $pede('comprasemergencia', 'comando/loja', array(), $por);
$desfaz('loja', array('INSERT INTO T001' => 2, 'INSERT INTO T186' => 2, 'UPDATE T006' => 1), $loja);
$passa('loja', $loja());
$movimentos = $todos('SELECT * FROM T001 JOIN T186 ON T186_T001_Id = T001_Id WHERE T001_T006_Id = 990207 ORDER BY T001_Id');
exigir(count($movimentos) === 2, 'dois movimentos: ' . count($movimentos));
$comum = array('T001_D009_Id' => P1, 'T001_C004_Id' => ID, 'T001_Quantidade' => 5, 'T001_Valor_Custo_Unitario' => 11, 'T001_Descricao_Operacao' => 'Transferência loja', 'T186_Quantidade' => 5);
$confere($movimentos[0], $comum + array('T001_Flag_Operacao' => 'S', 'T001_T066_Id' => ID, 'T001_D004_Id' => ID, 'T186_T066_Id' => ID), 'a saída da loja');
$confere($movimentos[1], $comum + array('T001_Flag_Operacao' => 'E', 'T001_T066_Id' => ORIGEM, 'T001_D004_Id' => ORIGEM, 'T186_T066_Id' => ORIGEM), 'a entrada na locação');

// 6. A ordem de produção.
$pedido(990208, P3, 6, array('Quantidade_Estoque' => 1));
$marcar(array(990208), 'producaoemergencia');
$produzir = static fn (?Conexao $por = null): array => $pede('producaoemergencia', 'comando/ordemProducao', array('confirmado' => 'S'), $por);
$desfaz('ordem de produção', array('INSERT INTO T256A' => 1, 'fx_op_ja' => 1, 'INSERT INTO T261' => 1), $produzir);
$op = $passa('ordem de produção', $produzir())['chave'];
$confere($um('SELECT * FROM T255 JOIN T255A ON T255A_T255_Id = T255_Id JOIN T256 ON T256_T255_Id = T255_Id JOIN T256A ON T256A_T256_Id = T256_Id JOIN T261 ON T261_T256_Id = T256_Id WHERE T255_Id = ' . (int) $op), array('T255_C004_Id' => ID, 'T255_C007_Id' => ID,
    'T255_Quantidade' => 5, 'T256_D009_Id' => P3, 'T256_T006_Id' => 990208, 'T256_Quantidade' => 5, 'T256_Quantidade_Saldo' => 5, 'T261_D001_Id_Composicao' => P4, 'T261_Quantidade' => 2, 'T261_T006_Id' => 990208), 'a OP');

// 7. CFOP e alíquotas da OC.
$itemP1 = $itemOc(990201)['T225_Id'];
$roda('UPDATE T225 SET T225_D006_Id = ' . VENDA . ' WHERE T225_Id = ' . $itemP1);
$recalcular = static fn (?Conexao $por = null): array => $pede('ordens', 'filha/produtos/' . $ordens[0]['T224_Id'] . '/comando/recalcularImpostos', array('chaves' => array($itemP1)), $por);
$desfaz('CFOP e alíquotas', array('INSERT INTO T225A' => 1, 'T225_Gravar_Totalizacao' => 1, 'T225_Item' => 1), $recalcular);
$passa('CFOP e alíquotas', $recalcular());
exigir(array_column($todos('SELECT T225_Item FROM T225 WHERE T225_T224_Id = ' . $ordens[0]['T224_Id'] . ' ORDER BY T225_Item'), 'T225_Item') == array(1, 2, 3, 4), 'os itens renumerados');
$confere($um('SELECT * FROM T225 WHERE T225_Id = ' . $itemP1), array('T225_D006_Id' => COMPRA, 'T225_Aliquota_ICMS' => 12, 'T225_Aliquota_PIS' => 2, 'T225_Aliquota_COFINS' => 9), 'as alíquotas na primeira vez');
// No MariaDB 11.8 o UPDATE com JOIN usa os valores da linha de antes: na T225_Gravar_Totalizacao a base de ICMS sai numa
// chamada e o ICMS na seguinte, e o valor de PIS e COFINS (a base é atribuída duas vezes) nem sai: por isso repete e não os confere.
$passa('CFOP e alíquotas, de novo', $recalcular());
$passa('CFOP e alíquotas, a terceira', $recalcular());
// A base leva os 3,00 de embalagem (D006_Flag_Somar_Despesas_Base_ST, S por padrão).
$confere($um('SELECT * FROM T225 JOIN T225A ON T225A_T225_Id = T225_Id WHERE T225_Id = ' . $itemP1), array('T225_D006_Id' => COMPRA, 'T225_Aliquota_ICMS' => 12, 'T225_Valor_Base_ICMS' => 83, 'T225_Valor_ICMS' => 9.96, 'T225_Aliquota_PIS' => 2,
    'T225_Situacao_Tributaria_PIS' => '50', 'T225_Aliquota_COFINS' => 9, 'T225_D059_Id' => ID, 'T225_Flag_Situacao_Tributaria' => '000', 'T225_Peso_Unitario' => 0.5), 'as alíquotas do item');
$confere($um('SELECT * FROM T224 WHERE T224_Id = ' . $ordens[0]['T224_Id']), array('T224_Aliquota_ICMS' => 12, 'T224_Valor_Total_ICMS' => 9.96, 'T224_Valor_Total' => 174), 'o ICMS na OC');

// O item digitado na OC e a aprovação também gravam a T225 com o saldo da D009, que o gatilho dela altera.
$digitar = static fn (?Conexao $por = null): array => $pede('ordens', 'filha/produtos/' . $ordens[1]['T224_Id'] . '/form', array('T225_D009_Id' => (string) P1, 'T225_Descricao_Produto' => 'Peça', 'T225_Quantidade' => '2,000',
    'T225_D037_Id' => (string) ID, 'T225_Valor_Preco_Unitario' => '5,0000', 'T225_D005_Id' => (string) ID, 'T225_D006_Id' => (string) COMPRA, 'T225_Flag_Origem_Produto' => '0'), $por);
$desfaz('item digitado', array('T225_Item = 9999' => 1, 'T224_Gravar_Totalizacao_3' => 1), $digitar);
$passa('item digitado', $digitar());
$confere($um('SELECT * FROM T225 WHERE T225_D009_Id = ' . P1 . ' AND T225_T224_Id = ' . $ordens[1]['T224_Id']), array('T225_Quantidade' => 2, 'T225_Valor_Total_Preco' => 10, 'T225_Codigo_Produto' => 'FX-' . P1,
    'T225_Quantidade_Estoque' => (float) $um('SELECT D009_Quantidade_Estoque_Liquido AS q FROM D009 WHERE D009_Id = ' . P1)['q'], 'T225_Peso_Unitario' => 0.5), 'o item digitado');
$roda("UPDATE C007 SET C007_Alcada_OC_Empresa_Grupo = 'E', C007_Valor_Maximo_OC = 9999, C007_Valor_Maximo_OC_Mes = 9999, C007_Valor_Maximo_OC_Fornecedor = 9999, C007_Valor_Maximo_OC_Dia = 9999 WHERE C007_Id = " . ID);
$roda("UPDATE T224 SET T224_Flag_Status = '1' WHERE T224_Id = " . $ordens[1]['T224_Id']);
$aprovar = static fn (?Conexao $por = null): array => $pede('ordemanalise', 'comando/aprovar', array('chaves' => array($ordens[1]['T224_Id'])), $por);
// A alçada é recalculada e gravada antes, fora da transação, como ao abrir a análise (Alcada::aplicar): sai da comparação.
$aprovar(new Recusa($banco, 'T225_Liberou_Alcada_Saldo_Futuro'));
$desfaz('aprovar a OC', array('T225_Liberou_Alcada_Saldo_Futuro' => 1), $aprovar);
$passa('aprovar a OC', $aprovar());
foreach ($todos('SELECT * FROM T225 JOIN T224 ON T224_Id = T225_T224_Id JOIN D009 ON D009_Id = T225_D009_Id WHERE T224_Id = ' . $ordens[1]['T224_Id']) as $linha) {
    $confere($linha, array('T224_Flag_Status' => 3, 'T224_Liberou_Alcada_C007_Id' => ID, 'T225_Liberou_Alcada_Saldo_Futuro' => $linha['D009_Quantidade_Estoque_Liquido'] - $linha['T225_Quantidade']), 'a OC aprovada');
}

// 8. O CT-e, com a transportadora que ainda não existe e o endereço mais longo que o cadastro.
$chaveNfe = str_repeat('3526', 11);
$por('T013', array('Id' => ID, 'C004_Id' => ID, 'D024_Id' => F1, 'Numero_Nota_Fiscal' => '4321', 'Valor_Total' => 800, 'Chave_Acesso_Nfe' => $chaveNfe, 'Flag_Cancelada' => 'N'));
$rua = 'Avenida Marginal da Rodovia dos Bandeirantes Oeste';
$bairro = 'Distrito Industrial Engenheiro São José';
$fantasia = 'Transportadora Rápida do Interior Paulista e Região Norte';
$xml = '<?xml version="1.0" encoding="UTF-8"?><cteProc><CTe><infCte><ide><CFOP>9753</CFOP><mod>57</mod><serie>1</serie><nCT>8812</nCT><dhEmi>' . date('Y-m-d') . 'T10:00:00-03:00</dhEmi><tpCTe>0</tpCTe><toma3><toma>3</toma></toma3></ide>'
    . '<emit><CNPJ>99888777000166</CNPJ><IE>123456</IE><xNome>TRANSPORTADORA RÁPIDA LTDA</xNome><xFant>' . $fantasia . '</xFant><enderEmit><xLgr>' . $rua . '</xLgr><nro>100</nro><xBairro>' . $bairro . '</xBairro><cMun>3550308</cMun><xMun>SÃO PAULO</xMun><CEP>01001000</CEP><UF>SP</UF></enderEmit></emit>'
    . '<rem><CNPJ>55444333000122</CNPJ><xNome>PESSOA</xNome></rem><dest><CNPJ>11222333000181</CNPJ><xNome>EMPRESA</xNome></dest><vPrest><vTPrest>100.00</vTPrest></vPrest>'
    . '<imp><ICMS><ICMS00><vBC>100.00</vBC><pICMS>12.00</pICMS><vICMS>12.00</vICMS></ICMS00></ICMS></imp><infCTeNorm><infCarga><infQ><tpMed>PESO REAL</tpMed><qCarga>12.5000</qCarga></infQ></infCarga><infDoc><infNFe><chave>' . $chaveNfe . '</chave></infNFe></infDoc></infCTeNorm>'
    . '</infCte></CTe><protCTe><infProt><chCTe>35261199888777000166570010000088121000088120</chCTe><nProt>135260000000099</nProt></infProt></protCTe></cteProc>';
$arquivo = tempnam(sys_get_temp_dir(), 'cte');
file_put_contents($arquivo, $xml);
$importar = static fn (?Conexao $por = null, string $pagar = 'S'): array => pedirJson('est', 'conhecimentos', 'comando/importarXml', envio: true, permissoes: array(22), banco: $por ?? $banco,
    hardness: array('empresaAtual' => ID, 'C031' => array('gerarPagarAutoAoImportarCTe' => $pagar) + $C031), usuario: ID, arquivos: array('xml' => array('nome' => 'cte.xml', 'origem' => $arquivo)))[1];
$desfaz('importar o CT-e', array('INSERT INTO D024' => 1, 'INSERT INTO T084A' => 1, 'INSERT INTO T085' => 1, 'fx_cte_titulo' => 1, 'INSERT INTO T015' => 1), $importar);
$cte = $passa('importar o CT-e', $importar(null, 'N'))['chave'];
$confere($um('SELECT * FROM T084 JOIN T084A ON T084A_T084_Id = T084_Id JOIN T085 ON T085_T084_Id = T084_Id JOIN D022 ON D022_Id = T084_D022_Id WHERE T084_Id = ' . (int) $cte), array('T084_C004_Id' => ID, 'T084_D024_Id' => F1, 'T084_D006_Id' => FRETE, 'T084_D073_Id' => ID,
    'T084_Tipo_Nota' => 'RECEBIDA', 'T084_Numero_Conhecimento' => '8812', 'T084_Data_Emissao' => date('Y-m-d'), 'T084_Data_Vencimento' => date('Y-m-d', strtotime(date('Y-m-d') . ' + 10 days')), 'T084_Valor_Conhecimento' => 100, 'T084_Valor_ICMS' => 12,
    'T084_Chave_Acesso_Cte' => '35261199888777000166570010000088121000088120', 'T084_Emitente_Rua' => $rua, 'T084_Remetente_CNPJ' => '55444333000122', 'T084_D020_Id_Origem' => ID, 'T084A_Flag_Empresa_Tomadora' => 'S', 'T084A_Peso_Real' => 12.5,
    'T085_T013_Id' => ID, 'T085_Numero_Nota_Fiscal' => '4321', 'T085_Valor_Total_Nota' => 800, 'T085_Chave_Acesso_Nfe' => $chaveNfe, 'D022_Nome_Empresa' => 'TRANSPORTADORA RÁPIDA LTDA', 'D022_Endereco' => mb_substr($rua, 0, 40), 'D022_Bairro' => mb_substr($bairro, 0, 25)), 'o conhecimento');
$transportadora = $um("SELECT * FROM D024 WHERE D024_Cnpj = '99.888.777/0001-66'");
$confere($transportadora, array('D024_Nome_Fantasia' => mb_substr($fantasia, 0, 50), 'D024_Endereco' => mb_substr($rua, 0, 40), 'D024_D020_Id' => ID, 'D024_Flag_Fornecedor' => 'S', 'D024_Data_Cadastro' => date('Y-m-d')), 'a transportadora como fornecedor');
$repetido = $importar();
exigir(($repetido['ok'] ?? null) === false && str_contains((string) ($repetido['geral'] ?? ''), 'já foi lançado'), 'o mesmo XML não entra duas vezes: ' . json_encode($repetido));

$noCte = static fn (string $nome): \Closure => static fn (?Conexao $por = null): array => $pede('conhecimentos', 'comando/' . $nome, array('chave' => $cte), $por);
$desfaz('pagar o CT-e', array('INSERT INTO T015' => 1), $noCte('pagar'));
$passa('pagar o CT-e', $noCte('pagar')());
$confere($um('SELECT * FROM T015 WHERE T015_T084_Id = ' . (int) $cte), array('T015_D024_Id' => (int) $transportadora['D024_Id'], 'T015_C004_Id' => ID, 'T015_D014_Id' => ID, 'T015_D032_Id' => 990141, 'T015_D073_Id' => ID, 'T015_Numero_Documento' => '8812',
    'T015_Valor_Duplicata' => 100, 'T015_Valor_Total' => 100, 'T015_Valor_Saldo' => 100, 'T015_Valor_Original' => 100, 'T015_Data_Pagamento' => '0000-00-00', 'T015_Data_Emissao' => date('Y-m-d'), 'T015_Flag_Cancelada' => 'N'), 'o título');
exigir(($noCte('pagar')()['ok'] ?? null) === false && (int) $um('SELECT COUNT(*) AS n FROM T015 WHERE T015_C004_Id = ' . ID)['n'] === 1, 'o segundo título não sai');

// O cancelamento pede o título e as notas cancelados antes.
exigir(($noCte('cancelar')()['ok'] ?? null) === false, 'com título aberto não cancela');
$roda("UPDATE T015 SET T015_Flag_Cancelada = 'S' WHERE T015_C004_Id = " . ID);
exigir(($noCte('cancelar')()['ok'] ?? null) === false, 'com nota não cancela');
$roda("UPDATE T013 SET T013_Flag_Cancelada = 'S' WHERE T013_Id = " . ID);
$roda("UPDATE T084 SET T084_Flag_Fechado = 'S' WHERE T084_Id = " . (int) $cte);
$desfaz('cancelar o CT-e', array('UPDATE T015' => 1), $noCte('cancelar'));
$passa('cancelar o CT-e', $noCte('cancelar')());
$confere($um('SELECT * FROM T084 JOIN T015 ON T015_T084_Id = T084_Id WHERE T084_Id = ' . (int) $cte), array('T084_Flag_Cancelado' => 'S', 'T015_Flag_Cancelada' => 'S', 'T015_Valor_Duplicata' => 0, 'T015_Valor_Total' => 0, 'T015_Valor_Saldo' => 0, 'T015_Data_Pagamento' => date('Y-m-d')), 'o cancelado');

// Com a C031 ligada, o título nasce na importação.
$roda('DELETE T084, T084A, T085 FROM T084 JOIN T084A ON T084A_T084_Id = T084_Id JOIN T085 ON T085_T084_Id = T084_Id WHERE T084_Id = ' . (int) $cte);
$roda("UPDATE T013 SET T013_Flag_Cancelada = 'N' WHERE T013_Id = " . ID);
$cte = $passa('importar já com o título', $importar())['chave'];
$confere($um('SELECT * FROM T015 WHERE T015_T084_Id = ' . (int) $cte), array('T015_Valor_Total' => 100, 'T015_D014_Id' => ID, 'T015_Flag_Cancelada' => 'N'), 'o título da importação');
unlink($arquivo);

// 9. A conta de um lançamento na projeção.
[$ano, $mes] = explode('-', date('Y-m'));
$lancamento = $por('T019', array('C004_Id' => ID, 'D014_Id' => ID, 'Data_Lancamento' => date('Y-m-d'), 'Valor_Lancamento' => -250, 'Conciliado' => 0));
$por('T018', array('C004_Id' => ID, 'D014_Id' => ID, 'Ano' => $ano, 'Mes' => $mes, 'Valor' => 1000));
$trocar = static fn (?Conexao $por = null): array => $pede('projecaolancamentos', 'celula', array('chave' => (string) $lancamento, 'campo' => 'T019_D014_Id', 'valor' => (string) ORIGEM), $por, 'fin');
$desfaz('trocar a conta', array('INSERT INTO T018' => 1, 'UPDATE T019 INNER JOIN T018' => 1, 'UPDATE T018 SET' => 1), $trocar);
$passa('trocar a conta', $trocar());
$confere($um('SELECT * FROM T019 JOIN T018 ON T018_Id = T019_T018_Id WHERE T019_Id = ' . $lancamento), array('T019_D014_Id' => ORIGEM, 'T019_D032_Id' => 990142, 'T018_D014_Id' => ORIGEM, 'T018_C004_Id' => ID, 'T018_Ano' => $ano, 'T018_Mes' => $mes,
    'T018_Valor' => 0, 'T018_Valor_Pago' => 250, 'T018_Valor_Recebido' => 0, 'T018_Valor_Pagar' => 0, 'T018_Valor_Saldo' => -250), 'a projeção da conta nova');
$confere($um('SELECT * FROM T018 WHERE T018_C004_Id = ' . ID . ' AND T018_D014_Id = ' . ID), array('T018_Valor' => 1000), 'a conta antiga fica');

// 10. O fiscal do que foi gerado: o item da cotação do F1 já nasce com CFOP e alíquotas; o do F2, sem NCM, também fica gravado.
$fiscal = $um('SELECT * FROM T219 WHERE T219_Id = ' . (int) $cotacoes[0]['T219_Id']);
$confere($fiscal, array('T219_D006_Id' => COMPRA, 'T219_Aliquota_ICMS' => 12, 'T219_Aliquota_PIS' => 2, 'T219_Aliquota_COFINS' => 9), 'o fiscal da cotação de estoque');

// 11. Do estoque para uma cotação que já existe, com a quantidade digitada na lista.
$comprar = static function (int $produto, string $quantidade) use ($pede, $passa): void {
    $passa('quantidade a comprar', $pede('comprasestoque', 'celula', array('chave' => (string) $produto, 'campo' => 'D009_Quantidade_Comprar', 'valor' => $quantidade)));
    $passa('marcar', $pede('comprasestoque', 'comando/marcar', array('campo' => 'cotar', 'valor' => 'S', 'chaves' => array((string) $produto))));
};
$comprar(P1, '3,50');
exigir(isset($pede('comprasestoque', 'comando/naCotacao', array('confirmado' => 'S', 'cotacao' => (string) ORIGEM))['erros']['cotacao']), 'a cotação de outra empresa não recebe');
$nova = (string) $por('T218', array('C004_Id' => ID, 'D024_Id' => F1, 'Data_Emissao' => date('Y-m-d'), 'Valor_Total' => 100, 'Flag_Calcular_ICMS' => 'S', 'Flag_Revenda_Consumidor' => 'R'));
$incluir = static fn (?Conexao $por = null): array => $pede('comprasestoque', 'comando/naCotacao', array('confirmado' => 'S', 'cotacao' => $nova), $por);
$desfaz('incluir na cotação', array('INSERT INTO T219' => 1, 'UPDATE D009 SET D009_Flag_Cotar' => 1), $incluir);
exigir(!isset($passa('incluir na cotação', $incluir())['mensagem']), 'sem aviso do fiscal');
$confere($um('SELECT * FROM T219 WHERE T219_T218_Id = ' . $nova), array('T219_D009_Id' => P1, 'T219_Quantidade' => 3.5, 'T219_Flag_Origem_Produto' => '0', 'T219_D006_Id' => COMPRA, 'T219_Item' => 1), 'o item incluído na cotação');

// 12. A OT do estoque: sem quantidade não sai; a que sai não aponta para pedido nenhum.
$comprar(P2, '0,00');
exigir(str_contains((string) ($pede('comprasestoque', 'comando/transferencia', array('confirmado' => 'S', 'empresa' => (string) ORIGEM))['geral'] ?? ''), 'Quantidade Comprar'), 'sem quantidade não transfere');
$comprar(P2, '6,00');
$transferirEstoque = static fn (?Conexao $por = null): array => $pede('comprasestoque', 'comando/transferencia', array('confirmado' => 'S', 'empresa' => (string) ORIGEM), $por);
$desfaz('OT do estoque', array('INSERT INTO T225 ' => 1, 'UPDATE D009' => 1), $transferirEstoque);
$otEstoque = $passa('OT do estoque', $transferirEstoque())['chave'];
$confere($um('SELECT * FROM T224 JOIN T225 ON T225_T224_Id = T224_Id WHERE T224_Id = ' . (int) $otEstoque), array('T224_Flag_Tipo' => '2', 'T224_D024_Id' => F2, 'T225_D009_Id' => P2, 'T225_Quantidade' => 6, 'T225_D006_Id' => COMPRA), 'a OT do estoque');

// 13. As montagens, do estoque e do pedido.
$por('D042', array('D049_Id' => P3, 'D049_Id_Itens' => P4, 'C004_Id' => ID, 'Quantidade' => 2));
$comprar(P3, '4,00');
$montar = static fn (?Conexao $por = null): array => $pede('comprasestoque', 'comando/montagem', array('confirmado' => 'S'), $por);
$desfaz('montagem do estoque', array('INSERT INTO T048' => 1, 'INSERT INTO T071' => 1, 'UPDATE D009' => 1), $montar);
$passa('montagem do estoque', $montar());
$montagem = $um("SELECT * FROM T047 JOIN T048 ON T048_T047_Id = T047_Id JOIN T071 ON T071_T048_Id = T048_Id JOIN D009 ON D009_Id = T048_D049_Id WHERE T047_Observacao = 'MONTAGEM ESTOQUE' AND T047_C004_Id = " . ID);
$confere($montagem, array('T047_C007_Id' => ID, 'T048_D049_Id' => P3, 'T048_Quantidade' => 4, 'T048_Codigo_Produto' => 'FX-' . P3, 'T071_D009_Id' => P4, 'T071_Quantidade' => 2, 'D009_Flag_Cotar' => 'N', 'D009_Quantidade_Comprar' => 0), 'a montagem');
$roda("UPDATE D049 SET D049_Flag_Tipo = 'MT' WHERE D049_Id = " . P3);
// Dos 10, 1 já está no estoque e 4 estão na montagem de cima: faltam 5.
$pedido(990209, P3, 10, array('Quantidade_Estoque' => 1, 'Flag_Gerar_Cotacao' => 'S', 'C007_Id_Comprador' => ID));
$emergenciaMontar = static fn (?Conexao $por = null): array => $pede('montagensemergencia', 'comando/montagem', array('confirmado' => 'S'), $por, 'est', array('desabilitarMontagemEmergencia' => 'N'));
$resposta = $emergenciaMontar();
exigir(($resposta['ok'] ?? null) === true, 'montagem da emergência: ' . json_encode($resposta, JSON_UNESCAPED_UNICODE) . ' ' . $banco->erro());
$confere($um("SELECT * FROM T047 JOIN T048 ON T048_T047_Id = T047_Id WHERE T047_Observacao = 'Montagem de emergência' AND T047_C004_Id = " . ID), array('T048_D049_Id' => P3, 'T048_Quantidade' => 5), 'a montagem do pedido');

// 14. As parcelas da cotação: a primeira com o total, a segunda 30 dias depois, e a alteração que refaz o resto.
$roda('UPDATE T218 SET T218_Valor_Total = 100 WHERE T218_Id = ' . $nova);
$C029 = static fn (string $tela, string $caminho, array $post, ?Conexao $por = null): array => pedirJson('est', $tela, $caminho, post: $post, envio: true, permissoes: array(22, 170, 171), banco: $por ?? $banco, hardness: array('empresaAtual' => ID, 'C031' => $C031), usuario: ID)[1];
$parcela = static fn (array $dados, ?Conexao $por = null): array => $C029('cotacoes', 'comando/adicionarParcela', $dados + array('chave' => $nova), $por);
$passa('a primeira parcela', $parcela(array('primeiroTipo' => 'Prazo', 'primeiro' => '10', 'portador' => '')));
$passa('a segunda parcela', $parcela(array('diasTipo' => 'I', 'dias' => '30')));
$passa('a terceira parcela', $parcela(array('diasTipo' => 'F', 'dias' => '31')));
$parcelas = static fn (): array => $todos('SELECT * FROM T220 WHERE T220_T218_Id = ' . $nova . ' ORDER BY T220_Numero_Parcela');
$dia = static fn (string $quando): string => date('Y-m-d', strtotime($quando));
[$p1, $p2, $p3] = $parcelas();
$confere($p1, array('T220_Prazos_Dias' => 10, 'T220_Data_Vencimento' => $dia('+10 days'), 'T220_Valor_Parcela' => 100), 'a parcela 1');
$confere($p2, array('T220_Numero_Parcela' => 2, 'T220_Prazos_Dias' => 40, 'T220_Data_Vencimento' => $dia('+40 days'), 'T220_Valor_Parcela' => 0), 'a parcela 2');
exigir($p3['T220_Data_Vencimento'] === date('Y-m-t', strtotime(substr($p2['T220_Data_Vencimento'], 0, 8) . '01 +1 month')), 'o dia 31 cai no fim do mês seguinte: ' . $p3['T220_Data_Vencimento']);
$mudar = static fn (array $p, string $campo, string $valor, ?Conexao $por = null): array => $C029('cotacoes', 'filha/parcelas/' . $nova . '/celula', array('chave' => $p['T220_Id'], 'campo' => $campo, 'valor' => $valor), $por);
$desfaz('o valor da parcela', array('UPDATE T220 SET T220_Valor_Parcela' => 2), static fn (?Conexao $por = null): array => $mudar($p1, 'T220_Valor_Parcela', '33,33', $por));
$passa('o valor da parcela', $mudar($p1, 'T220_Valor_Parcela', '33,33'));
exigir(array_map('floatval', array_column($parcelas(), 'T220_Valor_Parcela')) === array(33.33, 33.33, 33.34), 'o resto vai para as seguintes: ' . json_encode(array_column($parcelas(), 'T220_Valor_Parcela')));
exigir(($mudar($p1, 'T220_Valor_Parcela', '100,01')['ok'] ?? null) === false, 'não gera parcela negativa');
$passa('o prazo da parcela', $mudar($p2, 'T220_Prazos_Dias', '45'));
$confere($parcelas()[1], array('T220_Data_Vencimento' => $dia('+45 days')), 'o prazo refaz o vencimento');
$passa('o vencimento da parcela', $mudar($p2, 'T220_Data_Vencimento', date('d/m/Y', strtotime('+90 days'))));
$confere($parcelas()[1], array('T220_Prazos_Dias' => 90), 'o vencimento refaz o prazo');

// 15. Importar os itens de outra OC.
$oc = static fn (array $mais = array()): string => (string) $por('T224', $mais + array('C004_Id' => ID, 'D024_Id' => F1, 'D006_Id' => COMPRA, 'Data_Emissao' => date('Y-m-d'), 'Flag_Status' => '0', 'Flag_Tipo' => '1'));
$destino = $oc();
$origemOc = $oc();
$por('T225', array('T224_Id' => $origemOc, 'C004_Id' => ID, 'D009_Id' => P1, 'Codigo_Produto' => 'FX-' . P1, 'Quantidade' => 2, 'Valor_Preco_Unitario' => 5, 'Valor_Preco_Sem_Desconto_Unitario' => 5, 'D006_Id' => COMPRA));
$importarOc = static fn (string $de, string $confirmado = 'S', ?Conexao $por = null): array => $C029('ordens', 'comando/importar', array('chave' => $destino, 'origem' => $de, 'confirmado' => $confirmado), $por);
exigir(isset($importarOc($destino)['erros']['origem']), 'ela mesma não');
exigir(str_contains((string) ($importarOc($oc(array('D024_Id' => F2)))['geral'] ?? ''), 'Clientes diferentes'), 'de outro fornecedor não');
exigir(isset($importarOc($origemOc, '')['confirmar']), 'importar pergunta antes');
$desfaz('importar da OC', array('UPDATE T225 SET T225_T224_Id' => 1, 'T224_Gravar_Totalizacao_3' => 2), static fn (?Conexao $por = null): array => $importarOc($origemOc, 'S', $por));
$passa('importar da OC', $importarOc($origemOc));
$confere($um('SELECT * FROM T225 WHERE T225_T224_Id = ' . $destino), array('T225_Numero_Pedido_Venda' => substr($origemOc, 0, 6), 'T225_Quantidade' => 2), 'o item importado');
$confere($um('SELECT COUNT(*) AS n FROM T225 WHERE T225_T224_Id = ' . $origemOc), array('n' => 0), 'a origem fica vazia');
$passa('a parcela da OC', $C029('ordens', 'comando/adicionarParcela', array('chave' => $destino, 'primeiroTipo' => 'Prazo', 'primeiro' => '15')));
$confere($um('SELECT * FROM T224 WHERE T224_Id = ' . $destino), array('T224_Prazos_Pagamentos' => '15 dias'), 'o texto dos prazos da OC');

// 16. O PIS e a COFINS do conhecimento: sem o ICMS na base do PIS, com a redução na da COFINS.
$roda("UPDATE D006 SET D006_Flag_Deduz_ICMS_Base_PIS = 'S', D006_Percentual_Reducao_COFINS = 50, D006_Aliquota_COFINS = 3 WHERE D006_Id = " . FRETE);
$passa('PIS e COFINS do CT-e', $pede('conhecimentos', 'comando/pisCofins', array('chave' => $cte)));
$confere($um('SELECT * FROM T084 WHERE T084_Id = ' . (int) $cte), array('T084_Valor_Base_PIS' => 88, 'T084_Aliquota_PIS' => 1.65, 'T084_Valor_PIS' => 1.45, 'T084_Valor_Base_COFINS' => 50, 'T084_Aliquota_COFINS' => 3, 'T084_Valor_COFINS' => 1.5), 'o PIS e a COFINS do conhecimento');

echo "ok\n";
