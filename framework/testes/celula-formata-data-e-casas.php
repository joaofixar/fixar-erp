<?php

// A célula da lista: data ISO vira dd/mm/aaaa e a coluna com colunaCasasDecimais sai em 1.234,56,
// como no legado. O SQL fica com o número cru, e a ordenação continua numérica.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';

use Fx\Framework\Grade\Celula;
use Fx\Framework\Grade\Csv;

function exigir($ok, $mensagem)
{
    if (!$ok) {
        fwrite(STDERR, "FALHOU: {$mensagem}\n");
        exit(1);
    }
}

$linha = array('Data' => '2026-12-08', 'Valor' => '1234.5', 'Texto' => 'ABC', 'Vazio' => null, 'Total' => '7');
exigir(Celula::texto(array('colunaValor' => 'Data'), $linha) === '08/12/2026', 'data ISO vira dd/mm/aaaa');
$horas = array('Meia' => '2026-12-16 00:00:00', 'Hora' => '2026-12-16 16:20:11', 'Zero' => '0000-00-00 00:00:00', 'ZeroData' => '0000-00-00');
exigir(Celula::texto(array('colunaValor' => 'Meia'), $horas) === '16/12/2026', 'data e hora a meia-noite fica so a data');
exigir(Celula::texto(array('colunaValor' => 'Hora'), $horas) === '16/12/2026 16:20', 'data e hora vira dd/mm/aaaa hh:mm');
exigir(Celula::texto(array('colunaValor' => 'Zero'), $horas) === '', 'data e hora zerada sai vazia');
exigir(Celula::texto(array('colunaValor' => 'ZeroData'), $horas) === '', 'data zerada sai vazia');
exigir(Celula::texto(array('colunaValor' => 'Valor', 'colunaCasasDecimais' => 2), $linha) === '1.234,50', 'duas casas no formato brasileiro');
exigir(Celula::texto(array('colunaValor' => 'Valor', 'colunaCasasDecimais' => '0'), $linha) === '1.235', 'sem casas arredonda');
exigir(Celula::texto(array('colunaValor' => 'Valor'), $linha) === '1234.5', 'sem colunaCasasDecimais fica como veio');
exigir(Celula::texto(array('colunaValor' => 'Texto', 'colunaCasasDecimais' => 2), $linha) === 'ABC', 'o que nao e numero fica como veio');
exigir(Celula::texto(array('colunaValor' => 'Vazio', 'colunaCasasDecimais' => 2), $linha) === '', 'vazio fica vazio');
exigir(Celula::texto(array('colunaValor' => 'SUM(x) as Total', 'colunaCasasDecimais' => 2), $linha) === '7,00', 'o apelido tambem formata');

// O CSV le a coluna com apelido pelo apelido, como a celula, mas deixa o valor cru (sem formatar).
$colunas = array(
    array('colunaValor' => 'Data', 'colunaTitulo' => 'Data'),
    array('colunaValor' => "CASE X WHEN 'S' THEN 'Sim' END AS fx_flag", 'colunaTitulo' => 'Flag'),
    array('colunaValor' => 'SUM(x) as Total', 'colunaTitulo' => 'Total', 'colunaCasasDecimais' => 2),
);
$csv = Csv::montar($colunas, array(array('Data' => '2026-12-08', 'fx_flag' => 'Sim', 'Total' => '7')));
exigir($csv === "Data,Flag,Total\n2026-12-08,Sim,7", 'o csv acha a coluna pelo apelido: ' . json_encode($csv));

echo "ok\n";
