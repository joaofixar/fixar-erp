<?php
/** Teste isolado da seleção por emissão, sem conexão com banco. */
namespace hardness;
if (PHP_SAPI !== 'cli') { exit; }
require_once __DIR__ . '/../../hardness/class/DanfeModelo.php';

class ConfigDanfeDataTeste
{
    public $data = '';
    public function ini($nome) { return $nome === 'danfeRTCDataInicio' ? $this->data : null; }
}

$g['conf'] = new ConfigDanfeDataTeste();
$_SERVER['HTTP_HOST'] = 'erp.exemplo.com';
$nota = array('T007_Flag_ACP' => '6', 'T007_Versao_NFe' => '4.00',
    'C004_Flag_Usar_DANFE_RTC' => 'S', 'C004_Tipo_DANFE' => 'V');
$checks = 0;
function conferirDataDanfe($nota, $esperado)
{
    global $checks;
    $checks++;
    if (DanfeModelo::resolver($nota) !== $esperado) {
        throw new \RuntimeException('Seleção incorreta: ' . json_encode($nota));
    }
}

conferirDataDanfe($nota + array('T007_Data_Emissao' => '2026-11-30'), 'V');
conferirDataDanfe($nota, 'V');
$g['conf']->data = '2026-12-01';
foreach (array('2026-11-30' => 'A', '2026-12-01' => 'V', '2026-12-02' => 'V',
    '2026-12-01 00:00:00' => 'V', '' => 'A') as $emissao => $esperado) {
    conferirDataDanfe($nota + array('T007_Data_Emissao' => $emissao), $esperado);
}
conferirDataDanfe($nota, 'A');
conferirDataDanfe($nota + array('T007_Data_Emissao' => '2026-11-30', 'T007A_Tipo_DANFE' => 'H'), 'A');
conferirDataDanfe($nota + array('T007_Data_Emissao' => '2026-12-01', 'T007A_Tipo_DANFE' => 'H'), 'H');
conferirDataDanfe($nota + array('T007_Data_Emissao' => '2026-12-01', 'T007A_Tipo_DANFE' => 'A'), 'A');
$nota['C004_Flag_Usar_DANFE_RTC'] = 'N';
conferirDataDanfe($nota + array('T007_Data_Emissao' => '2026-12-01'), 'A');
$nota['C004_Flag_Usar_DANFE_RTC'] = 'S';
$nota['C004_Tipo_DANFE'] = 'H';
conferirDataDanfe($nota + array('T007_Data_Emissao' => '2026-12-01'), 'H');
$g['conf']->data = '2027-01-15';
conferirDataDanfe($nota + array('T007_Data_Emissao' => '2027-01-14'), 'A');
conferirDataDanfe($nota + array('T007_Data_Emissao' => '2027-01-15'), 'H');
$nota['T007_Flag_ACP'] = '8';
conferirDataDanfe($nota + array('T007_Data_Emissao' => '2027-01-15'), 'A');
$nota['T007_Flag_ACP'] = '6';
$nota['T007_Versao_NFe'] = '3.10';
conferirDataDanfe($nota + array('T007_Data_Emissao' => '2027-01-15'), 'A');

// Reproduz imprimir_danfe.php: há confUsuario, mas não existe $g['conf'].
unset($g['conf']);
$nota['T007_Versao_NFe'] = '4.00';
$nota['C004_Tipo_DANFE'] = 'V';
$raiz = sys_get_temp_dir() . '/danfe-data-' . bin2hex(random_bytes(8));
$pasta = $raiz . '/dados_usuarios/cliente/personalizacaoConf';
mkdir($pasta, 0700, true);
$arquivo = $pasta . '/GLOBAL-ini.php';
$confUsuario = array('pathRaiz' => $raiz . '/', 'dbDatabase' => 'cliente');
try {
    file_put_contents($arquivo, "<?php \$conf['ini']['danfeRTCDataInicio'] = '2026-12-01';\n");
    conferirDataDanfe($nota + array('T007_Data_Emissao' => '2026-11-30'), 'A');
    conferirDataDanfe($nota + array('T007_Data_Emissao' => '2026-12-01'), 'V');
    conferirDataDanfe($nota + array('T007_Data_Emissao' => '2026-12-02'), 'V');
    conferirDataDanfe($nota + array('T007_Data_Emissao' => '2026-11-30', 'T007A_Tipo_DANFE' => 'H'), 'A');
    // Um confSistema existente sem o valor não pode impedir a leitura da personalização.
    $g['conf'] = new ConfigDanfeDataTeste();
    conferirDataDanfe($nota + array('T007_Data_Emissao' => '2026-11-30'), 'A');
    conferirDataDanfe($nota + array('T007_Data_Emissao' => '2026-12-01'), 'V');
    $g['conf']->data = '.ini não encontrado (verifique: _GLOBAL.php)';
    conferirDataDanfe($nota + array('T007_Data_Emissao' => '2026-11-30'), 'A');
    unset($g['conf']);
    // Produção usa e018; localhost usa o nome da pasta do cliente.
    rename($raiz . '/dados_usuarios/cliente', $raiz . '/dados_usuarios/e018');
    $confUsuario['dbDatabase'] = 'e018';
    try {
        conferirDataDanfe($nota + array('T007_Data_Emissao' => '2026-11-30'), 'A');
        conferirDataDanfe($nota + array('T007_Data_Emissao' => '2026-12-01'), 'V');
    } finally {
        rename($raiz . '/dados_usuarios/e018', $raiz . '/dados_usuarios/cliente');
        $confUsuario['dbDatabase'] = 'cliente';
    }
    file_put_contents($arquivo, "<?php \$conf['ini']['danfeRTCDataInicio'] = '2027-01-15';\n");
    conferirDataDanfe($nota + array('T007_Data_Emissao' => '2027-01-14'), 'A');
    conferirDataDanfe($nota + array('T007_Data_Emissao' => '2027-01-15'), 'V');
    file_put_contents($arquivo, "<?php \$conf['ini']['danfeRTCDataInicio'] = '';\n");
    conferirDataDanfe($nota + array('T007_Data_Emissao' => '2026-11-30'), 'V');
    unlink($arquivo);
    conferirDataDanfe($nota + array('T007_Data_Emissao' => '2026-11-30'), 'V');
} finally {
    if (is_file($arquivo)) { unlink($arquivo); }
    rmdir($pasta);
    rmdir(dirname($pasta));
    rmdir($raiz . '/dados_usuarios');
    rmdir($raiz);
}
echo "OK: {$checks} verificações da data inicial do DANFE RTC.\n";
