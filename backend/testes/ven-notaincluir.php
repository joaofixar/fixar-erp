<?php

// Nota sem pedido: o Incluir da lista nova grava o cabeçalho (incluirNota, VEN003.php:7464).
// Ticket 01 de .scratch/incluir-nota: só NF-e modelo 55, da empresa da sessão.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

// O cadastro responde pelo id: cliente 55, de SC como a empresa; 56, do Paraná; 57, do exterior.
$banco = static function (array $destinatario = array(), string $ultimo = '4521'): BancoFalso {
    $falso = new BancoFalso(id: '900');
    return $falso
        ->quando('FROM T007 JOIN D024', array($destinatario + array(
            'T007_D024_Id' => '55', 'T007_C007_Id_Vendedor_Interno' => '7', 'D024_Flag_Pessoa_Fisica_Juridica' => 'J', 'D024_Cnpj' => '11.222.333/0001-44',
            'D024_Cpf' => '', 'D024_D018_Id' => '24', 'D024_D018_UF' => 'SC', 'C004_D018_Id' => '24',
        )))
        ->quando('SELECT C020_NFe_SCAN_Ativado', array(array('C020_NFe_SCAN_Ativado' => 'N')))
        ->quando('AS Ultimo', array(array('Ultimo' => $ultimo, 'C004_Ultimo_Numero_Serie_NFE' => '1', 'C004_Ultimo_Numero_Serie_NFCE' => '1')))
        ->quando("T007_Numero_Nota_Fiscal = '4521'", array(array('T007_Id' => '800')))
        ->quando("D024_Id = '99'", array())
        ->quando('FROM D024', array(array('D024_Id' => '55', 'D024_Nome_Empresa' => 'ACO FORTE')))
        ->quando('FROM D022', array(array('D022_Id' => '12', 'D022_Nome_Empresa' => 'RODOVIA')));
};
$nota = array(
    'T007_D024_Id' => '55', 'T007_Data_Emissao' => '28/12/2026', 'T007_Hora_Emissao' => '10:30', 'T007_Data_Saida' => '29/12/2026', 'T007_Hora_Saida' => '08:00',
    'T007_Flag_Entrada_Saida' => 'S', 'T007_Flag_Finalidade_NFe' => '1', 'T007_Flag_Indicador_Presenca' => '3', 'T007_Flag_Frete' => '1',
    'T007_D022_Id' => '12', 'T007_Transportadora_Placa_Veiculo' => 'abc-1d23', 'T007_Estado_Veiculo' => 'SC', 'T007_Valor_Frete' => '150,00',
    'T007_Observacao_Nota_Fiscal_1' => 'entregar cedo', 'T007_Observacao_Nota_Fiscal_2' => 'portao 2', 'T007_C007_Id_Vendedor_Interno' => '7',
);
$incluir = static fn (array $campos, ?BancoFalso $falso = null, array $permissoes = array(16), array $c031 = array(), string $query = ''): array
    => pedirJson('ven', 'notas', 'form', $query, $campos, true, $permissoes, $falso ?? $banco(), array('C031' => $c031));
// O que ficou gravado: os comandos confirmados, ou '' quando nada foi confirmado.
$gravado = static fn (BancoFalso $falso): string => in_array('COMMIT', $falso->passos, true) ? implode("\n", $falso->passos) : '';

// O Incluir na lista e o formulário em branco, com a C029 16.
[, $lista] = pedirJson('ven', 'notas', '', 'pagina=1', permissoes: array(16));
exigir($lista['semIncluir'] === false && $lista['incluir']['permitido'] === true, 'o Incluir na lista: ' . json_encode($lista['incluir'] ?? null));
[$status, $ficha] = pedirJson('ven', 'notas', 'form', permissoes: array(16), banco: $banco());
$campos = array_column($ficha['campos'] ?? array(), null, 'id');
exigir($status === 200 && $ficha['gravar']['permitido'] === true, 'a ficha em branco grava: ' . $status);
exigir($campos['T007_Data_Emissao']['valor'] === date('d/m/Y') && $campos['T007_Flag_Finalidade_NFe']['valor'] === '1', 'a emissao nasce hoje e a finalidade, normal');
exigir(($campos['T007_D024_Id']['obrigatorio'] ?? false) && ($campos['T007_Data_Emissao']['obrigatorio'] ?? false), 'cliente e emissao obrigatorios');
foreach (array('T007_Flag_ACP', 'T007_Numero_Nota_Fiscal', 'T007_Serie', 'T007_Valor_Total', 'T007_Chave_Acesso_Nfe', 'T007_Numero_Protocolo_Nfe') as $id) {
    exigir(($campos[$id]['somenteLeitura'] ?? false) === true, 'nao se digita ' . $id);
}

// Sem a permissão, nem o formulário nem a gravação.
[$status] = pedirJson('ven', 'notas', 'form', permissoes: array(17), banco: $banco());
exigir($status === 403, 'sem a C029 16 a ficha nao abre: ' . $status);
[$status, , $falso] = $incluir($nota, null, array(17));
exigir($status === 403 && $falso->passos === array(), 'sem a C029 16 nao grava: ' . $status);

// O cabeçalho inteiro, na empresa da sessão.
[$status, $r, $falso] = $incluir($nota, $banco(), array(16), array('exibirNoDanfeValorTribTransp' => 'S', 'utilizaUnidadeConversaoVenda' => 'S'));
exigir($status === 200 && ($r['ok'] ?? false) === true && (string) $r['chave'] === '900', 'inclui e devolve a nota: ' . json_encode($r));
$sql = $gravado($falso);
foreach (array("'2026-12-28'", "'2026-12-29'", "'10:30:00'", "'ABC1D23'", "'150.00'", "'ENTREGAR CEDO'", "'PORTAO 2'",
    "T007_C004_Id = '3'", "T007_Flag_ACP = '6'", "T007_Cliente_CNPJ_CPF = '11.222.333/0001-44'", "T007_Flag_Destino_Operacao = '1'",
    'T007_Cliente_Razao = D024_Nome_Empresa', 'T007_Empresa_Usuaria_Cnpj = C004_Cnpj', "T007_Flag_Trib_Transparencia = 'S'", 'INSERT INTO T007A', 'INSERT INTO D085') as $trecho) {
    exigir(str_contains($sql, $trecho), 'grava ' . $trecho . ': ' . $sql);
}
exigir(!str_contains($sql, 'UPDATE C004'), 'sem a configuracao, o numero sai na finalizacao');

// O navegador não escolhe a empresa, o modelo nem o número.
[, , $falso] = $incluir(array('T007_C004_Id' => '9', 'T007_Flag_ACP' => '8', 'T007_Numero_Nota_Fiscal' => '77777') + $nota);
$sql = $gravado($falso);
exigir($sql !== '' && !str_contains($sql, '77777') && str_contains($sql, "T007_Flag_ACP = '6'") && !str_contains($sql, "'8'") && !str_contains($sql, "'9'"), 'so NF-e da empresa da sessao: ' . $sql);

// O destino da operação sai da UF, salvo o escolhido.
foreach (array(array('D024_D018_Id' => '16', 'D024_D018_UF' => 'PR'), array('D024_D018_Id' => '28', 'D024_D018_UF' => 'EX')) as $n => $uf) {
    [, , $falso] = $incluir($nota, $banco($uf));
    exigir(str_contains($gravado($falso), "T007_Flag_Destino_Operacao = '" . ($n + 2) . "'"), 'destino ' . $uf['D024_D018_UF']);
}
[, , $falso] = $incluir(array('T007_Flag_Destino_Operacao' => '1') + $nota, $banco(array('T007_Flag_Destino_Operacao' => '1', 'D024_D018_Id' => '16', 'D024_D018_UF' => 'PR')));
exigir(!str_contains($gravado($falso), "T007_Flag_Destino_Operacao = '2'"), 'vale o destino escolhido');
// Pessoa física leva o CPF; estrangeiro, nenhum documento (VEN003.php:7704).
[, , $falso] = $incluir($nota, $banco(array('D024_Flag_Pessoa_Fisica_Juridica' => 'F', 'D024_Cpf' => '111.222.333-96')));
exigir(str_contains($gravado($falso), "T007_Cliente_CNPJ_CPF = '111.222.333-96'"), 'o CPF da pessoa fisica');
[, , $falso] = $incluir($nota, $banco(array('D024_Flag_Pessoa_Fisica_Juridica' => 'I')));
exigir(str_contains($gravado($falso), "T007_Cliente_CNPJ_CPF = ''"), 'o estrangeiro sem documento');

// As recusas: o campo que acusa, e nada gravado.
$recusas = array(
    'sem cliente' => array(array('T007_D024_Id' => ''), 'T007_D024_Id'),
    'cliente que nao existe' => array(array('T007_D024_Id' => '99'), 'T007_D024_Id'),
    'sem emissao' => array(array('T007_Data_Emissao' => ''), 'T007_Data_Emissao'),
    'sem presenca' => array(array('T007_Flag_Indicador_Presenca' => ''), 'T007_Flag_Indicador_Presenca'),
    'finalidade inventada' => array(array('T007_Flag_Finalidade_NFe' => '7'), 'T007_Flag_Finalidade_NFe'),
    'credito sem tipo' => array(array('T007_Flag_Finalidade_NFe' => '5', 'T007_Flag_Entrada_Saida' => 'E'), 'T007A_Tipo_NF_Credito'),
    'credito com o tipo do debito' => array(array('T007_Flag_Finalidade_NFe' => '5', 'T007_Flag_Entrada_Saida' => 'E', 'T007A_Tipo_NF_Debito' => '04'), 'T007A_Tipo_NF_Credito'),
    'credito de saida' => array(array('T007_Flag_Finalidade_NFe' => '5', 'T007A_Tipo_NF_Credito' => '01'), 'T007_Flag_Entrada_Saida'),
    'debito sem tipo' => array(array('T007_Flag_Finalidade_NFe' => '6'), 'T007A_Tipo_NF_Debito'),
    'debito de entrada' => array(array('T007_Flag_Finalidade_NFe' => '6', 'T007_Flag_Entrada_Saida' => 'E', 'T007A_Tipo_NF_Debito' => '04'), 'T007_Flag_Entrada_Saida'),
    'placa curta' => array(array('T007_Transportadora_Placa_Veiculo' => 'AB1'), 'T007_Transportadora_Placa_Veiculo'),
    'placa sem UF' => array(array('T007_Estado_Veiculo' => ''), 'T007_Estado_Veiculo'),
    'placa sem transportadora' => array(array('T007_D022_Id' => ''), 'T007_Transportadora_Placa_Veiculo'),
    'volumes com letra' => array(array('T007_Quantidade_Volumes' => 'dois'), 'T007_Quantidade_Volumes'),
    'observacao fiscal longa' => array(array('T007_Observacao_Nota_Fiscal_1' => str_repeat('A', 2001)), 'T007_Observacao_Nota_Fiscal_1'),
);
if ((int) date('Y') < 2029) {
    $recusas['credito 02 antes de 2029'] = array(array('T007_Flag_Finalidade_NFe' => '5', 'T007_Flag_Entrada_Saida' => 'E', 'T007A_Tipo_NF_Credito' => '02'), 'T007A_Tipo_NF_Credito');
}
foreach ($recusas as $caso => [$muda, $campo]) {
    [, $r, $falso] = $incluir($muda + $nota);
    exigir(($r['ok'] ?? null) === false && isset($r['erros'][$campo]) && $falso->passos === array(), $caso . ': ' . json_encode($r));
}

// Com o tipo certo, crédito e débito gravam só o tipo da finalidade.
[, $r, $falso] = $incluir(array('T007_Flag_Finalidade_NFe' => '6', 'T007A_Tipo_NF_Debito' => '04', 'T007A_Tipo_NF_Credito' => '01') + $nota);
$sql = $gravado($falso);
exigir(($r['ok'] ?? null) === true && str_contains($sql, 'T007A_Tipo_NF_Debito') && !str_contains($sql, 'T007A_Tipo_NF_Credito'), 'a nota de debito: ' . $sql);

// C031 inserirNumeroNFeIncluir: o número e a série já na inclusão; numeração furada recusa.
[, $r, $falso] = $incluir($nota, $banco(), array(16), array('inserirNumeroNFeIncluir' => 'S'));
$sql = $gravado($falso);
exigir(($r['ok'] ?? null) === true && str_contains($sql, "T007_Numero_Nota_Fiscal = '4522'") && str_contains($sql, "C004_Ultimo_Numero_Nota_Fiscal_Eletronica = '4522'"), 'numera ao incluir: ' . $sql);
$ordem = array_keys(array_filter($falso->consultas, static fn (string $c): bool => str_contains($c, 'FOR UPDATE') || str_contains($c, 'FROM T007 JOIN D024')));
exigir(count($ordem) === 2 && str_contains($falso->consultas[$ordem[0]], 'FOR UPDATE'), 'trava a empresa antes de ler: senao o numero lido e o antigo');
[, $r, $falso] = $incluir($nota, $banco(array(), '4600'), array(16), array('inserirNumeroNFeIncluir' => 'S'));
exigir(($r['ok'] ?? null) === false && str_contains((string) ($r['geral'] ?? ''), 'Falta NFe com Nº 4600') && $falso->passos === array(), 'a numeracao furada recusa: ' . json_encode($r));

// Falha no meio: nada fica gravado.
$quebra = $banco();
$quebra->recusar = array('INSERT INTO T007A');
[, $r, $falso] = $incluir($nota, $quebra);
exigir(($r['ok'] ?? null) === false && $gravado($falso) === '' && in_array('ROLLBACK', $falso->passos, true), 'a falha desfaz: ' . json_encode($r));

// A nota transmitida é só consulta; a de outra empresa nem abre.
$existente = (new BancoFalso())
    ->quando('AS NoPortal', array(array('T007_Flag_ACP' => '6', 'T007_Flag_Cancelada' => 'N', 'T007_Flag_Inutilizado' => 'N', 'T007_Numero_Protocolo_Nfe' => '142260000000001',
        'T007_Numero_Recibo_Nfe' => '', 'T007_Chave_Acesso_Nfe' => '', 'T007_Flag_Travar_Nota' => 'S', 'T007_Flag_Analise_Credito' => '0', 'NoPortal' => '0')))
    ->quando('AS Cartas', array(array('T007_Numero_Nota_Fiscal' => '4521', 'T007_Valor_Total' => '1500', 'T007_Flag_ACP' => '6', 'T007_Numero_Protocolo_Nfe' => '',
        'D024_Nome_Empresa' => 'ACO FORTE', 'D024_Cnpj' => '11.222.333/0001-44', 'D024_Cpf' => '', 'Cartas' => '0')))
    ->quando("T007_C004_Id = '3'", array(array('T007_Id' => '1')))
    ->quando('FROM T007', array(array('T007_Id' => '1', 'T007_Flag_ACP' => '6', 'T007_D024_Id' => '55')));
[, $ficha] = pedirJson('ven', 'notas', 'form', 'acaoId=1', permissoes: array(16), banco: $existente);
exigir(array_filter($ficha['campos'], static fn (array $c): bool => ($c['somenteLeitura'] ?? false) !== true) === array(), 'a ficha da nota transmitida fica travada');
[, $r, $falso] = $incluir($nota, $existente, query: 'acaoId=1');
exigir(($r['ok'] ?? null) !== true && $falso->passos === array(), 'a nota transmitida nao se altera: ' . json_encode($r));
$outra = (new BancoFalso())->quando("T007_C004_Id = '3'", array());
[$status] = pedirJson('ven', 'notas', 'form', 'acaoId=2', permissoes: array(16), banco: $outra);
exigir($status === 404, 'a nota de outra empresa nao abre: ' . $status);
[, $r, $falso] = $incluir($nota, $outra, query: 'acaoId=2');
exigir(($r['ok'] ?? null) !== true && $falso->passos === array(), 'nem grava na de outra empresa: ' . json_encode($r));

echo "ok\n";
