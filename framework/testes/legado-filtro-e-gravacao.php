<?php

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';

use Fx\Framework\Definicao;
use Fx\Framework\Formulario\Gravacao;
use Fx\Framework\Grade\Filtro;
use Fx\Framework\Grade\Sql;

function falhar($mensagem)
{
    fwrite(STDERR, "FALHOU: {$mensagem}\n");
    exit(1);
}

function exigir($ok, $mensagem)
{
    if (!$ok) {
        falhar($mensagem);
    }
}

// Comentários do extra (como no cad001) não recebem o filtro.
$extra = "-- JOIN\nleft join D020 on D020_Id=D024_D020_Id\n-- WHERE\nwhere D024_Flag_Ativo='S'\n-- GROUP BY\nGROUP BY D024_Id";
$grade = Definicao::grade(array(array('colunaValor' => 'D024_Id')), 'D024', $extra, array(
    'D024_Nome_Empresa, D024_Nome_Fantasia' => array('titulo' => 'Cliente', 'tipo' => 'texto'),
    'D024_Id' => array('titulo' => 'Código', 'tipo' => 'Numero'),
    'D024_Flag_Cliente' => array('titulo' => 'Cliente?', 'tipo' => 'select', 'select' => array(
        array('title' => 'TODOS', 'value' => ''),
        array('title' => 'Sim', 'value' => 'S'),
    )),
));

$where = Filtro::where($grade, array(
    'D024_Nome_Empresa, D024_Nome_Fantasia' => 'acme',
    'D024_Id' => '7',
    'D024_Flag_Cliente' => 'S',
));
exigir(
    $where === "(D024_Nome_Empresa LIKE '%acme%' OR D024_Nome_Fantasia LIKE '%acme%') AND D024_Id = 7 AND D024_Flag_Cliente = 'S'",
    'filtro de varias colunas, numero em qualquer caixa e select por igualdade: ' . $where
);
exigir(Filtro::where($grade, array('D024_Flag_Cliente' => '')) === '', 'select em todos nao filtra');
exigir(Filtro::where($grade, array('D024_Nome_Empresa, D024_Nome_Fantasia; DROP' => 'x')) === '', 'nome fora da definicao nao entra');

// Expressão como campo de filtro: a vírgula de fora dos parênteses separa as colunas, a de dentro não.
// O [[VIRGULA]] do legado também vale.
$expressoes = Definicao::grade(array(array('colunaValor' => 'T224_Id')), 'T224', '', array(
    "(SELECT GROUP_CONCAT(T013_Numero, ',') FROM T013 WHERE T013_T224_Id = T224_Id), T224_Id" => array('titulo' => 'NF', 'tipo' => 'texto'),
    'datediff(curdate()[[VIRGULA]]D009_Data_Ultima_Venda)' => array('titulo' => 'Dias', 'tipo' => 'numero'),
    'D009_Id; DROP TABLE D009' => array('titulo' => 'Ruim', 'tipo' => 'texto'),
    'D009_Id -- x' => array('titulo' => 'Comentario', 'tipo' => 'texto'),
));
$where = Filtro::where($expressoes, array("(SELECT GROUP_CONCAT(T013_Numero, ',') FROM T013 WHERE T013_T224_Id = T224_Id), T224_Id" => '55'));
exigir($where === "((SELECT GROUP_CONCAT(T013_Numero, ',') FROM T013 WHERE T013_T224_Id = T224_Id) LIKE '%55%' OR T224_Id LIKE '%55%')", 'subconsulta como filtro: ' . $where);
$where = Filtro::where($expressoes, array('datediff(curdate()[[VIRGULA]]D009_Data_Ultima_Venda)' => '30'));
exigir($where === 'datediff(curdate(),D009_Data_Ultima_Venda) = 30', 'funcao como filtro: ' . $where);
exigir(Filtro::where($expressoes, array('D009_Id; DROP TABLE D009' => 'x', 'D009_Id -- x' => 'x')) === '', 'ponto e virgula e comentario nao entram');

$sql = Sql::montar($grade, "D024_Flag_Cliente = 'S'");
exigir(!str_contains($sql, '--'), 'o comentario sai do sql: ' . $sql);
exigir(
    preg_match("/where D024_Flag_Ativo='S' AND D024_Flag_Cliente = 'S'\s+GROUP BY D024_Id$/", $sql) === 1,
    'o filtro entra antes do group by real: ' . $sql
);

// Gravação como o gerarSQLInsert/Update do legado.
$form = Definicao::formulario('D024', 'D024_Id', array(
    'D024_Nome_Empresa' => array('type' => 'text'),
    'D024_Web_Site' => array('type' => 'text', 'uppercase' => false),
    'D024_Observacoes' => array('type' => 'textarea'),
    'D024_Cep' => array('type' => 'cep'),
    'D024_Cnpj' => array('type' => 'cnpj', 'readonly' => true),
    'D024_D046_Id' => array('type' => 'select', 'disabled' => true),
    'buttonSearchCep1' => array('type' => 'button', 'reject' => true),
    'D024A_D031_Id' => array('type' => 'select'),
));
$insert = Gravacao::sql($form, array(
    'D024_Nome_Empresa' => 'ação ltda',
    'D024_Web_Site' => 'www.Exemplo.com',
    'D024_Observacoes' => 'linha',
    'D024_Cep' => '01310-100',
    'D024_Cnpj' => '00.000.000/0001-00',
    'D024_D046_Id' => '3',
    'buttonSearchCep1' => 'Buscar',
    'D024A_D031_Id' => '5',
), null);
exigir(
    $insert === "INSERT INTO D024 (D024_Nome_Empresa, D024_Web_Site, D024_Observacoes, D024_Cep) VALUES ('AÇÃO LTDA', 'www.Exemplo.com', 'LINHA', '01310100')",
    'maiusculas, uppercase, cep sem hifen e campos bloqueados fora: ' . $insert
);
