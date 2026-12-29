<?php

// A inutilização da faixa (Fx\Dominio\Fiscal\Nfe\Inutilizacao, hardness/inutilizar_nfe) com a base e a
// Sefaz de mentira: as recusas, o 102, o 563 com o protocolo no motivo e a gravação numa transação.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Dominio\Fiscal\Nfe\Inutilizacao;
use Fx\Dominio\Fiscal\Nfe\PortaDaSefaz;

$empresa = static fn (array $troca = array()): array => array($troca + array(
    'C004_Id' => '3', 'C004_Nome_Empresa' => 'Fixar', 'C004_Cnpj' => '11.222.333/0001-44', 'C004_Certificado_Digital' => base64_encode('pfx'),
    'C004_Senha_Certificados' => 'x', 'C004_Versao_NFe' => '4.00', 'C004_Flag_Tipo_Preenchimento_Reforma_Tributaria' => '0',
    'T007_Ambiente_NFe' => '1', 'T007_Empresa_Usuaria_Uf' => 'SC', 'D018_Codigo_IBGE' => '42',
));
// Última NF-e da série 1: 120. A 110 existe, não transmitida, com pedido e um produto.
$banco = static fn (array $c, array $faixa = array(array('T007_Id' => '70', 'T007_Numero_Nota_Fiscal' => '110', 'T007_T005_Id' => '900',
    'T007_Protocolo_Inutilizacao' => '', 'T007_Numero_Protocolo_Cancelamento_Nfe' => '', 'T007_Numero_Protocolo_Nfe' => ''))): BancoFalso => (new BancoFalso())
    ->quando('FROM C004 LEFT JOIN D020', $c)
    ->quando('AS Numero FROM T007 WHERE', array(array('Numero' => '120')))
    ->quando('T007_Numero_Nota_Fiscal BETWEEN', $faixa)
    ->quando('DISTINCT T008_D009_Id', array(array('T008_D009_Id' => '77')))
    ->quando('FROM D009 LEFT JOIN D009A', array(array('D009_Id' => '77', 'D009A_Id' => '0')))
    ->quando('T001_Id, T001_Quantidade', array());

$retorno = static fn (string $cStat, string $nProt = '', string $motivo = 'Inutilizacao de numero homologado'): string => '<retInutNFe xmlns="http://www.portalfiscal.inf.br/nfe" versao="4.00">'
    . '<infInut><tpAmb>1</tpAmb><cStat>' . $cStat . '</cStat><xMotivo>' . $motivo . '</xMotivo><dhRecbto>2026-12-21T11:00:00-03:00</dhRecbto>'
    . ($nProt !== '' ? '<nProt>' . $nProt . '</nProt>' : '') . '</infInut></retInutNFe>';
$porta = static function (string $resposta, ?array &$pedido = null): Closure {
    return static function (array $empresa) use ($resposta, &$pedido): PortaDaSefaz {
        exigir($empresa['pfx'] === 'pfx' && $empresa['uf'] === 'SC' && $empresa['ambiente'] === 1, 'a porta recebe a empresa: ' . json_encode(array_diff_key($empresa, array('pfx' => 1))));
        return new class ($resposta, $pedido) extends PortaDaSefaz {
            public function __construct(private string $resposta, private ?array &$pedido)
            {
                parent::__construct();
            }
            public function inutilizar(int $serie, int $inicial, int $final, string $justificativa): string
            {
                $this->pedido = array($serie, $inicial, $final, $justificativa);
                return $this->resposta;
            }
        };
    };
};
$naoChama = static function (array $empresa): PortaDaSefaz {
    falhar('não devia ir à Sefaz');
};
$justificativa = "Numeração pulada por falha\nno sistema";

// Homologada: cria os números que faltam, grava a faixa e desfaz a nota 110.
$b = $banco($empresa());
$feito = Inutilizacao::inutilizar($b, 3, 1, 109, 111, $justificativa, $porta($retorno('102', '142260000000500'), $pedido));
exigir($feito === array('ok' => true, 'mensagem' => 'Números 109 a 111 inutilizados na série 1, protocolo 142260000000500.'), 'homologada: ' . json_encode($feito));
exigir($pedido === array(1, 109, 111, 'Numeracao pulada por falha no sistema'), 'o pedido leva a faixa e a justificativa sem acento: ' . json_encode($pedido));
$passos = implode("\n", $b->passos);
exigir(substr_count($passos, 'INSERT INTO T007') === 2 && str_contains($passos, "'3', '109', '1', 'S', '11.222.333/0001-44', '42', '1', 'N'")
    && str_contains($passos, "'3', '111', '1'") && !str_contains($passos, "'3', '110', '1'"), 'cria só os números que faltam: ' . $passos);
foreach (array("T007_Flag_Inutilizado = 'S', T007_Versao_NFe = '4.00', T007_Protocolo_Inutilizacao = '142260000000500', T007_Data_Hora_Inutilizacao = '2026-12-21 11:00:00'",
    "T007_Numero_Nota_Fiscal BETWEEN '109' AND '111'", "T002_Observacao_2 = '*** NF INUTILIZADA ***'", "T015_Flag_Cancelada = 'S'",
    "T001_Flag_Operacao = 'C' WHERE T001_T007_Id = '70'", "T005_Flag_Status = '3'", "WHERE T005_Id = '900'") as $trecho) {
    exigir(str_contains($passos, $trecho), 'efeito: ' . $trecho);
}
$limpa = strpos($passos, 'SET T075_Data_Estoque = NULL');
exigir($limpa !== false && $limpa < strpos($passos, "T001_Flag_Operacao = 'C' WHERE"), 'a data de estoque da D.I. sai antes do histórico: ' . $passos);
exigir(end($b->passos) === 'COMMIT' && $b->ultima("D009_Id = '77'") !== '', 'reprocessa o estoque e confirma');

// 563 com o protocolo no motivo: a faixa que a Sefaz já tinha é gravada.
$b = $banco($empresa(), array());
$feito = Inutilizacao::inutilizar($b, 3, 1, 105, 105, $justificativa, $porta($retorno('563', '', 'Rejeicao: Ja existe pedido de inutilizacao com a mesma faixa [nProt:142260000000400]')));
exigir($feito['ok'] === true && str_contains($feito['mensagem'], 'Número 105 inutilizado') && str_contains($feito['mensagem'], '142260000000400'), '563: ' . json_encode($feito));

// A base falha: desfaz e diz que a Sefaz já inutilizou.
$b = $banco($empresa());
$b->recusar = array('UPDATE T002');
$feito = Inutilizacao::inutilizar($b, 3, 1, 110, 110, $justificativa, $porta($retorno('102', '142260000000500')));
exigir($feito['ok'] === false && str_contains($feito['mensagem'], 'inutilizada na Sefaz (protocolo 142260000000500)') && end($b->passos) === 'ROLLBACK', 'base falhou: ' . json_encode($feito));

// A Sefaz recusa: nada muda.
$b = $banco($empresa());
$feito = Inutilizacao::inutilizar($b, 3, 1, 110, 110, $justificativa, $porta($retorno('241', '', 'Rejeicao: Um numero da faixa ja foi utilizado')));
exigir($feito['ok'] === false && str_contains($feito['mensagem'], 'recusou a inutilização: 241') && $b->passos === array(), 'recusa da Sefaz: ' . json_encode($feito));

// As recusas antes da Sefaz.
$usada = static fn (string $coluna): array => array(array('T007_Id' => '70', 'T007_Numero_Nota_Fiscal' => '110', 'T007_T005_Id' => '0',
    'T007_Protocolo_Inutilizacao' => '', 'T007_Numero_Protocolo_Cancelamento_Nfe' => '', 'T007_Numero_Protocolo_Nfe' => '', $coluna => '1422'));
$recusas = array(
    array(0, 5, $justificativa, $banco($empresa()), Inutilizacao::FAIXA),
    array(8, 5, $justificativa, $banco($empresa()), Inutilizacao::FAIXA),
    array(5, 6, 'curta', $banco($empresa()), Inutilizacao::JUSTIFICATIVA),
    array(5, 6, $justificativa, $banco($empresa(array('C004_Cnpj' => ''))), Inutilizacao::SEM_CNPJ),
    array(5, 122, $justificativa, $banco($empresa()), Inutilizacao::ACIMA),
    array(5, 120, $justificativa, $banco($empresa()), 'A última NF-e emitida é o número 120'),
    array(110, 110, $justificativa, $banco($empresa(), $usada('T007_Protocolo_Inutilizacao')), 'NF-e 110 já foi inutilizada.'),
    array(110, 110, $justificativa, $banco($empresa(), $usada('T007_Numero_Protocolo_Cancelamento_Nfe')), 'NF-e 110 está cancelada.'),
    array(110, 110, $justificativa, $banco($empresa(), $usada('T007_Numero_Protocolo_Nfe')), 'NF-e 110 já foi enviada para a Sefaz.'),
    array(5, 6, $justificativa, $banco($empresa(array('C004_Certificado_Digital' => ''))), Fx\Dominio\Fiscal\Nfe\Autorizacao::SEM_CERTIFICADO),
);
foreach ($recusas as [$inicial, $final, $texto, $b, $esperado]) {
    $feito = Inutilizacao::inutilizar($b, 3, 1, $inicial, $final, $texto, $naoChama);
    exigir($feito['ok'] === false && str_contains($feito['mensagem'], $esperado) && $b->passos === array(), 'recusa ' . $esperado . ': ' . json_encode($feito));
}
// Em homologação a faixa pode chegar na última + 1.
$feito = Inutilizacao::inutilizar($banco($empresa(array('T007_Ambiente_NFe' => '2')), array()), 3, 1, 121, 121, $justificativa,
    static fn (array $e): PortaDaSefaz => $porta($retorno('102', '242260000000001'))(array('pfx' => 'pfx', 'uf' => 'SC', 'ambiente' => 1)));
exigir($feito['ok'] === true, 'homologação aceita a próxima: ' . json_encode($feito));

echo "ok\n";
