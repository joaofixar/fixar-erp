<?php

// A fila de transmissão da NF-e pelo framework (sped-nfe, ADR 0045). Atende uma nota de
// global.Q001 desta base por volta e sai; o laço do serviço nfe (infra/docker/php/fila-nfe.sh)
// chama de novo. Roda no contêiner nfe, com as variáveis FX_DB_*.
//
//   php /backend/ferramentas/fila-nfe.php [pasta dos dados da base]
//
// Saída 0: atendeu uma nota ou a fila está vazia. Saída 3: a primeira nota da fila é de um tipo
// que o sistema novo ainda não monta (NFC-e, exportação com registro...): fica na fila para o emissor do legado.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';

use Fx\Dominio\Fiscal\Nfe\Autorizacao;
use Fx\Dominio\Fiscal\Nfe\PortaDaSefaz;
use Fx\Dominio\Fiscal\Nfe\ResponsavelTecnico;
use Fx\Dominio\Fiscal\Nfe\Sefaz;
use Fx\Dominio\Fiscal\Nfe\XmlDaNota;
use Fx\Framework\Banco\Configuracao;

$banco = Configuracao::doAmbiente(getenv())?->conectar();
if ($banco === null) {
    fwrite(STDERR, "nfe: sem conexão; confira as variáveis FX_DB_*.\n");
    exit(1);
}
$base = (string) ($banco->consultar('SELECT DATABASE() AS Base')[0]['Base'] ?? '');
$pasta = rtrim((string) ($argv[1] ?? ('/var/www/html/hardness3/dados_usuarios/' . $base)), '/') . '/nfe';

$fila = $banco->consultar('SELECT Q001_Id, Q001_T007_Id FROM `global`.`Q001` WHERE Q001_Database = ? ORDER BY Q001_Id LIMIT 1', array($base));
if ($fila === false) {
    fwrite(STDERR, "nfe: não leu a fila global.Q001.\n");
    exit(1);
}
if ($fila === array()) {
    exit(0);
}
$nota = (string) (int) $fila[0]['Q001_T007_Id'];

$responsavel = ResponsavelTecnico::doAmbiente(getenv());
$previa = XmlDaNota::montar($banco, $nota, $responsavel);
if (is_string($previa) && str_contains($previa, XmlDaNota::NAO_ATENDE)) {
    echo "nfe: nota {$nota} fica com o emissor do legado: {$previa}\n";
    exit(3);
}

$banco->executar('DELETE FROM `global`.`Q001` WHERE Q001_Id = ?', array((string) $fila[0]['Q001_Id']));
$porta = static fn (array $empresa): PortaDaSefaz => new PortaDaSefaz(Sefaz::ferramentas($empresa, $empresa['pfx'], $empresa['senha']));
try {
    $resultado = Autorizacao::transmitir($banco, $nota, $porta, $pasta, $responsavel);
} catch (\Throwable $e) {
    $banco->executar("UPDATE T007 SET T007_TX_Resposta_Codigo = 122, T007_TX_Mensagem = ?, T007_TX_Flag_Erro = '1' WHERE T007_Id = ?",
        array(mb_substr('Falha inesperada na transmissão: ' . $e->getMessage(), 0, 250), $nota));
    fwrite(STDERR, "nfe: nota {$nota}: " . $e->getMessage() . "\n");
    exit(1);
}
echo 'nfe: nota ' . $nota . ': ' . $resultado['mensagem'] . "\n";
exit(0);
