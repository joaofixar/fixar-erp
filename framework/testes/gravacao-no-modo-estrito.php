<?php

// O modo estrito do MariaDB (Formulario\Colunas): vazio em data ou número vira NULL, padrão ou 0, e a
// inclusão leva a coluna obrigatória sem padrão que a ficha não tem.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once __DIR__ . '/apoio/teste-de-tela.php';

use Fx\Framework\Construtor\Formulario;
use Fx\Framework\Formulario\Colunas;
use Fx\Framework\Formulario\Tabelas;

$banco = (new BancoFalso())->quando('SHOW COLUMNS FROM D024', array(
    array('Field' => 'D024_Id', 'Type' => 'int(10) unsigned', 'Null' => 'NO', 'Default' => null, 'Extra' => 'auto_increment'),
    array('Field' => 'D024_Nome_Empresa', 'Type' => 'varchar(100)', 'Null' => 'YES', 'Default' => null, 'Extra' => ''),
    array('Field' => 'D024_Data_Fundacao', 'Type' => 'date', 'Null' => 'YES', 'Default' => null, 'Extra' => ''),
    array('Field' => 'D024_D046_Id', 'Type' => 'int(11)', 'Null' => 'YES', 'Default' => null, 'Extra' => ''),
    array('Field' => 'D024_D021_Id', 'Type' => 'int(11)', 'Null' => 'NO', 'Default' => '0', 'Extra' => ''),
    array('Field' => 'D024_Flag_Tipo_Origem', 'Type' => 'int(2)', 'Null' => 'NO', 'Default' => null, 'Extra' => ''),
    array('Field' => 'D024_Obs', 'Type' => 'text', 'Null' => 'NO', 'Default' => null, 'Extra' => ''),
));
Colunas::esquecer();
Colunas::carregar($banco, 'D024');
$pares = Colunas::ajustar('D024', array(
    'D024_Nome_Empresa' => "''", 'D024_Data_Fundacao' => "''", 'D024_D046_Id' => "''", 'D024_D021_Id' => "''",
), true);
exigir($pares['D024_Nome_Empresa'] === "''", 'texto vazio segue vazio');
exigir($pares['D024_Data_Fundacao'] === 'NULL' && $pares['D024_D046_Id'] === 'NULL', 'data e numero vazios viram NULL');
exigir($pares['D024_D021_Id'] === '0', 'numero sem NULL recebe o padrao');
exigir(($pares['D024_Flag_Tipo_Origem'] ?? '') === '0' && ($pares['D024_Obs'] ?? '') === "''", 'a inclusao leva a obrigatoria sem padrao: ' . json_encode($pares));
exigir(!isset($pares['D024_Id']), 'a chave automatica fica fora');

$alterando = Colunas::ajustar('D024', array('D024_Data_Fundacao' => "'2026-01-02'"), false);
exigir($alterando === array('D024_Data_Fundacao' => "'2026-01-02'"), 'a alteracao nao ganha coluna e o preenchido nao muda');
exigir(Colunas::ajustar('T999', array('x' => "''"), true) === array('x' => "''"), 'tabela nao lida nao muda');

// A auxiliar e a ligada passam pelo mesmo ajuste.
$ficha = Formulario::de('D001', 'D001_Id')->texto('D001_Descricao_Produto', 'Descrição')->data('D001A_Validade', 'Validade')
    ->ligada('D049', 'D049_D001_Id = {chave}')->valor('D049_Peso', 'Peso')->definicao();
$banco = (new BancoFalso())
    ->quando('SHOW COLUMNS FROM D001A', array(array('Field' => 'D001A_Validade', 'Type' => 'date', 'Null' => 'YES', 'Default' => null, 'Extra' => '')))
    ->quando('SHOW COLUMNS FROM D049', array(array('Field' => 'D049_Peso', 'Type' => 'decimal(10,3)', 'Null' => 'NO', 'Default' => '0.000', 'Extra' => '')));
Tabelas::carregar($banco, $ficha);
$outras = Tabelas::gravacoes($ficha, array('D001A_Validade' => '', 'D049_Peso' => ''), '5', false, 3);
exigir(str_contains($outras['auxiliar'][0]['sql'], "VALUES ('5', NULL)"), 'a data vazia da auxiliar vira NULL: ' . $outras['auxiliar'][0]['sql']);
exigir(str_contains($outras['ligadas'][0]['sql'], 'D049_Peso = 0.000'), 'o número vazio da ligada recebe o padrão: ' . $outras['ligadas'][0]['sql']);
Colunas::esquecer();

echo "A gravação passa no modo estrito.\n";
