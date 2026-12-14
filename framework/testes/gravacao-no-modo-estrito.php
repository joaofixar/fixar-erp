<?php

// O modo estrito do MariaDB (Formulario\Colunas): vazio em data ou número vira NULL, padrão ou 0, e a
// inclusão leva a coluna obrigatória sem padrão que a ficha não tem.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once __DIR__ . '/apoio/teste-de-tela.php';

use Fx\Framework\Formulario\Colunas;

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
Colunas::esquecer();

echo "A gravação passa no modo estrito.\n";
