<?php

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';

use Fx\Framework\Definicao;
use Fx\Framework\Formulario\Gravacao;
use Fx\Framework\Grade\Filtro;
use Fx\Framework\Grade\Sql;
use Fx\Framework\Html\Fragmento;
use Fx\Framework\Pedido;
use Fx\Framework\Resposta;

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

$sql = Sql::montar($grade, "D024_Flag_Cliente = 'S'");
exigir(!str_contains($sql, '--'), 'o comentario sai do sql: ' . $sql);
exigir(
    preg_match("/where D024_Flag_Ativo='S' AND D024_Flag_Cliente = 'S'\s+GROUP BY D024_Id$/", $sql) === 1,
    'o filtro entra antes do group by real: ' . $sql
);

$html = Fragmento::grade($grade, new Resposta('', array(), array()), new Pedido('/fx/cad/cad001/', array('D024_Flag_Cliente' => 'S')));
exigir(str_contains($html, '<select name="D024_Flag_Cliente" class='), 'filtro select vira select');
exigir(str_contains($html, '<option value="S" selected>Sim</option>'), 'o valor do filtro fica escolhido');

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

$edicao = Fragmento::formulario(new Resposta('', array(
    array('id' => 'D024_Observacoes', 'type' => 'textarea', 'label' => 'Obs'),
    array('id' => 'D024_Cnpj', 'type' => 'cnpj', 'label' => 'CNPJ', 'readonly' => true),
    array('id' => 'buttonSearchCep1', 'type' => 'button', 'label' => ''),
), array()), new Pedido('/fx/cad/cad001/form/', array(), array('D024_Observacoes' => 'a<b')), true);
exigir(str_contains($edicao, '<textarea name="D024_Observacoes" class="formInput ui-state-default ui-corner-all">a&lt;b</textarea>'), 'textarea vira textarea escapado');
exigir(str_contains($edicao, 'name="D024_Cnpj" value="" class="formInput ui-state-default ui-corner-all" readonly'), 'campo readonly aparece travado');
exigir(!str_contains($edicao, 'buttonSearchCep1'), 'botao do legado nao aparece');

// O ERP roda jQuery 1.6.2: .on() não existe e derruba o script inteiro.
$comandos = Fragmento::comandos(array(array('acao' => 'abrir', 'quando' => 'clique', 'rota' => '/fx/x/', 'titulo' => 'X')), new Pedido('/fx/x/'));
foreach (array('grade' => $html, 'formulario' => $edicao, 'clique' => $comandos) as $nome => $fragmento) {
    exigir(!str_contains($fragmento, '.on('), "o script da {$nome} nao usa .on()");
}

// Depois de gravar: fecha a própria janela (não há dialog() solto) e atualiza a grade que a abriu.
$fecho = Fragmento::comandos(array(array('acao' => 'fechar')), new Pedido('/fx/x/'));
exigir(str_contains($fecho, ".closest('.ui-dialog-content').dialog('close')"), 'fecha a janela da resposta: ' . $fecho);
exigir(!str_contains($fecho, "<script>dialog("), 'nao chama dialog() solto');
exigir(str_contains($comandos, "jQuery(this).closest('.ui-dialog-content').attr('id')"), 'a janela abre com a grade como pai');
$filha = Fragmento::formulario(new Resposta('', array(), array()), new Pedido('/fx/x/form/', divId: 'grade1'), true);
exigir(str_contains($filha, 'name="divIdParent" value="grade1"'), 'o formulario devolve o pai na gravacao');
