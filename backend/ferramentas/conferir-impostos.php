<?php

// Confere o cálculo de impostos novo (Fx\Dominio\Fiscal) com o que o legado gravou nos itens.
// Só lê: abre a sessão em transação somente leitura e não grava nada. Roda no contêiner web, que
// tem as variáveis FX_DB_*:
//
//   php /backend/ferramentas/conferir-impostos.php [quantos documentos, padrão 30] [orcamento|pedido|ambos]
//
// Para cada item dos documentos mais recentes, lista as colunas em que a conta nova difere da gravada.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';

use Fx\Dominio\Fiscal\ImpostosDosItens;
use Fx\Framework\Banco\Configuracao;

$quantos = max(1, (int) ($argv[1] ?? 30));
$tipos = match ($argv[2] ?? 'ambos') {
    'orcamento' => array('orcamento'),
    'pedido' => array('pedido'),
    default => array('orcamento', 'pedido'),
};
$config = Configuracao::doAmbiente(getenv());
$banco = $config?->conectar();
if ($banco === null) {
    fwrite(STDERR, "Sem conexão: confira as variáveis FX_DB_*.\n");
    exit(1);
}
$banco->executar('SET SESSION TRANSACTION READ ONLY');
$banco->iniciar();

// Coluna gravada no item => chave do cálculo.
$colunas = array(
    'Aliquota_ICMS' => 'Aliquota_ICMS', 'Percentual_Reducao_ICMS' => 'Percentual_Reducao_ICMS', 'Aliquota_ICMS_Oculto' => 'Aliquota_ICMS_Oculto',
    'Aliquota_IPI' => 'Aliquota_IPI', 'Percentual_Reducao_IPI' => 'Percentual_Reducao_IPI', 'Situacao_Tributaria_IPI' => 'Situacao_Tributaria_IPI',
    'Flag_ST' => 'Flag_ST', 'ST_VA' => 'ST_VA', 'ICMS_Inter_Estadual' => 'ICMS_Inter_Estadual', 'ST_ICMS_Interno' => 'ST_ICMS_Interno',
    'Percentual_Reducao_ICMS_ST' => 'Percentual_Reducao_ICMS_ST', 'Flag_Situacao_Tributaria' => 'Flag_Situacao_Tributaria',
    'Aliquota_PIS' => 'Aliquota_PIS', 'Situacao_Tributaria_PIS' => 'Situacao_Tributaria_PIS', 'Flag_Isento_PIS' => 'Flag_Isento_PIS',
    'Aliquota_COFINS' => 'Aliquota_COFINS', 'Situacao_Tributaria_COFINS' => 'Situacao_Tributaria_COFINS', 'Flag_Isento_COFINS' => 'Flag_Isento_COFINS',
    'Aliquota_ICMS_Credito' => 'Aliquota_ICMS_Credito', 'Percentual_Partilha_ICMS_Destino' => 'Percentual_Partilha_ICMS_Destino',
    'Percentual_Trib_Federal' => 'Percentual_Trib_Federal', 'Percentual_Trib_Estadual' => 'Percentual_Trib_Estadual',
    'UF_ICMS_Substituicao_Devido' => 'UF_ICMS_Substituicao_Devido', 'Flag_Origem_Produto' => null,
);
$extras = array('Percentual_FCP' => 'Percentual_FCP', 'Classificacao_Tributaria_CBS_IBS' => 'Classificacao_Tributaria_CBS_IBS', 'Aliquota_CBS' => 'Aliquota_CBS');

$itens = 0;
$diferentes = 0;
foreach ($tipos as $tipo) {
    $doc = $tipo === 'pedido' ? 'T005' : 'T003';
    $item = $tipo === 'pedido' ? 'T006' : 'T004';
    $documentos = $banco->consultar('SELECT ' . $doc . '_Id AS id FROM ' . $doc . ' WHERE EXISTS (SELECT 1 FROM ' . $item . ' WHERE ' . $item . '_' . $doc . '_Id = ' . $doc . '_Id)'
        . ' ORDER BY ' . $doc . '_Id DESC LIMIT ' . $quantos) ?: array();
    foreach ($documentos as $documento) {
        $id = (string) $documento['id'];
        $calculo = ImpostosDosItens::calcular($banco, $tipo, $id);
        if (!is_array($calculo)) {
            echo $tipo . ' ' . $id . ': ' . ($calculo ?? 'não recalcula (devolução)') . "\n";
            continue;
        }
        foreach ($calculo as $linha) {
            $itemId = (string) $linha['item']['id'];
            $gravado = $banco->consultar('SELECT * FROM ' . $item . ' LEFT JOIN ' . $item . 'A ON ' . $item . 'A_' . $item . '_Id = ' . $item . '_Id WHERE ' . $item . '_Id = ?', array($itemId))[0] ?? array();
            $itens++;
            $falas = array();
            foreach ($colunas as $coluna => $chave) {
                $novo = $chave === null ? $linha['origem'] : $linha['impostos'][$chave];
                $velho = $gravado[$item . '_' . $coluna] ?? null;
                if (!igual($novo, $velho)) {
                    $falas[] = $coluna . ' ' . var_export($velho, true) . ' -> ' . var_export($novo, true);
                }
            }
            foreach ($extras as $coluna => $chave) {
                $velho = $gravado[$item . 'A_' . $coluna] ?? null;
                if (!igual($linha['impostos'][$chave], $velho)) {
                    $falas[] = $coluna . ' ' . var_export($velho, true) . ' -> ' . var_export($linha['impostos'][$chave], true);
                }
            }
            if ($falas !== array()) {
                $diferentes++;
                echo $tipo . ' ' . $id . ' item ' . $itemId . ': ' . implode('; ', $falas) . "\n";
            }
        }
    }
}
$banco->desfazer();
echo "\n" . $itens . ' itens conferidos, ' . $diferentes . " com diferença.\n";

function igual(mixed $novo, mixed $velho): bool
{
    if (is_numeric($novo) && is_numeric($velho)) {
        return abs((float) $novo - (float) $velho) < 0.006;
    }
    $a = trim((string) $novo);
    $b = trim((string) $velho);
    // Vazio, NULL e zero valem o mesmo nas colunas de código.
    return $a === $b || (in_array($a, array('', '0'), true) && in_array($b, array('', '0'), true));
}
