<?php

// A carta de correção (Fx\Dominio\Fiscal\Nfe\CartaDeCorrecao, hardness/carta_correcao) com a base e a
// Sefaz de mentira: a carta nova e a reaproveitada, a T200, a recusa da Sefaz e o limite de 20.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Dominio\Fiscal\Nfe\CartaDeCorrecao;
use Fx\Dominio\Fiscal\Nfe\PortaDaSefaz;

$chave = '42261211222333000144550010000045211000045210';
$nota = static fn (array $troca = array()): array => array($troca + array(
    'T007_Id' => '50', 'T007_Flag_ACP' => '6', 'T007_Flag_Cancelada' => 'N', 'T007_Numero_Nota_Fiscal' => '4521',
    'T007_Numero_Protocolo_Nfe' => '142260000000001', 'T007_Chave_Acesso_Nfe' => $chave, 'T007_Ambiente_NFe' => '1',
    'T007_Empresa_Usuaria_Uf' => 'SC', 'C004_Nome_Empresa' => 'Fixar', 'C004_Cnpj' => '11.222.333/0001-44',
    'C004_Certificado_Digital' => base64_encode('pfx'), 'C004_Senha_Certificados' => 'x', 'C004_Flag_Tipo_Preenchimento_Reforma_Tributaria' => '0',
));
$banco = static fn (array $linha, array $cartas = array()): BancoFalso => (new BancoFalso(array(), '31'))
    ->quando('FROM T007 LEFT JOIN C004', $linha)
    ->quando('FROM T199 WHERE', $cartas);
$retorno = static fn (string $cStat, string $motivo = 'Evento registrado e vinculado a NF-e'): string => '<retEnvEvento xmlns="http://www.portalfiscal.inf.br/nfe" versao="1.00">'
    . '<cStat>128</cStat><xMotivo>Lote de Evento Processado</xMotivo><retEvento versao="1.00"><infEvento><cStat>' . $cStat . '</cStat><xMotivo>' . $motivo
    . '</xMotivo><nProt>142260000000777</nProt><dhRegEvento>2026-12-21T12:00:00-03:00</dhRegEvento></infEvento></retEvento></retEnvEvento>';
$porta = static function (string $resposta, ?array &$pedido = null): Closure {
    return static function (array $empresa) use ($resposta, &$pedido): PortaDaSefaz {
        return new class ($resposta, $pedido) extends PortaDaSefaz {
            public function __construct(private string $resposta, private ?array &$pedido)
            {
                parent::__construct();
            }
            public function corrigir(string $chave, string $correcao, int $sequencial): array
            {
                $this->pedido = array($chave, $correcao, $sequencial);
                return array('pedido' => '<envEvento/>', 'resposta' => $this->resposta);
            }
        };
    };
};
$naoChama = static function (array $empresa): PortaDaSefaz {
    falhar('não devia ir à Sefaz');
};
$texto = 'Endereço de entrega: Rua das Flores, 120';

// Carta nova com o próximo sequencial (já há a 1, enviada); aceita, vai para a T200 e para a pasta do legado.
$pasta = sys_get_temp_dir() . '/fx-cce-' . getmypid();
$b = $banco($nota(), array(array('T199_Id' => '30', 'T199_Sequencial_Evento' => '1', 'T199_Flag_Enviado' => 'S')));
$feito = CartaDeCorrecao::enviar($b, '50', 7, $texto, $porta($retorno('135'), $pedido), $pasta);
exigir($feito === array('ok' => true, 'mensagem' => 'Carta de correção 2 da nota 4521 aceita, protocolo 142260000000777.'), 'aceita: ' . json_encode($feito));
exigir($pedido === array($chave, 'Endereco de entrega: Rua das Flores, 120', 2), 'o evento: ' . json_encode($pedido));
$passos = implode("\n", $b->passos);
exigir(str_contains($passos, "VALUES ('50', '7', NOW(), '2', 'Endereco de entrega: Rua das Flores, 120', 'N')"), 'a carta na T199: ' . $passos);
exigir(str_contains($passos, "INSERT INTO T200") && str_contains($passos, "'135', 'Evento registrado e vinculado a NF-e'"), 'a resposta na T200');
exigir(str_contains($passos, "UPDATE T199 SET T199_Flag_Enviado = 'S' WHERE T199_Id = '31'"), 'a carta enviada');
$arquivo = $pasta . '/xml/cce/autorizado/ID110110' . $chave . '02_1.xml';
exigir(is_file($arquivo), 'o XML onde o legado grava');
@unlink($arquivo);

// A carta que ficou sem enviar é reaproveitada, com o mesmo sequencial; a recusa fica na T200.
$b = $banco($nota(), array(array('T199_Id' => '30', 'T199_Sequencial_Evento' => '3', 'T199_Flag_Enviado' => 'N')));
$feito = CartaDeCorrecao::enviar($b, '50', 7, $texto, $porta($retorno('494', 'Rejeicao: Chave de Acesso inexistente'), $pedido), '');
exigir($feito['ok'] === false && str_contains($feito['mensagem'], 'recusou a carta de correção: 494'), 'recusa: ' . json_encode($feito));
exigir($pedido[2] === 3, 'mesmo sequencial');
$passos = implode("\n", $b->passos);
exigir(str_contains($passos, "UPDATE T199 SET T199_Correcao = 'Endereco de entrega: Rua das Flores, 120', T199_C007_Id = '7'")
    && !str_contains($passos, 'INSERT INTO T199') && str_contains($passos, "'494'") && !str_contains($passos, "T199_Flag_Enviado = 'S'"), 'reaproveita e registra: ' . $passos);

// As recusas antes da Sefaz.
$vinte = array(array('T199_Id' => '30', 'T199_Sequencial_Evento' => '20', 'T199_Flag_Enviado' => 'S'));
$recusas = array(
    array($nota(array('T007_Flag_Cancelada' => 'S')), array(), $texto, CartaDeCorrecao::CANCELADA),
    array($nota(array('T007_Numero_Protocolo_Nfe' => '')), array(), $texto, CartaDeCorrecao::SO_NFE),
    array($nota(array('T007_Flag_ACP' => '8')), array(), $texto, CartaDeCorrecao::SO_NFE),
    array($nota(), array(), 'curto', CartaDeCorrecao::TEXTO),
    array($nota(), array(), str_repeat('a', 1001), CartaDeCorrecao::TEXTO),
    array($nota(array('C004_Certificado_Digital' => '')), array(), $texto, Fx\Dominio\Fiscal\Nfe\Autorizacao::SEM_CERTIFICADO),
    array($nota(), $vinte, $texto, CartaDeCorrecao::LIMITE),
);
foreach ($recusas as [$linha, $cartas, $correcao, $esperado]) {
    $b = $banco($linha, $cartas);
    $feito = CartaDeCorrecao::enviar($b, '50', 7, $correcao, $naoChama, '');
    exigir($feito === array('ok' => false, 'mensagem' => $esperado) && $b->passos === array(), 'recusa ' . $esperado . ': ' . json_encode($feito));
}

echo "ok\n";
