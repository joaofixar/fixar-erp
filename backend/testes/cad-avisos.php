<?php

// Os avisos da área de trabalho (C032), legado cad031 (cad031GridAvisosIndex, cad031FormAvisosIndex,
// cad031FormAvisosImagem e cad031GridAvisosPerfil): a lista das ativas e das inativas, a ficha com o
// texto e a imagem, e os perfis (C036) que veem cada aviso, que o shell lê (publico/area.php).

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Prog\Cad\Avisoperfis\Regras as Perfis;

foreach (array('avisos', 'avisosinativos', 'avisoperfis') as $tela) {
    [$status] = pedirJson('cad', $tela, permissoes: array());
    exigir($status === 403, "sem a C029 57, {$tela} recusa");
}

[$status, $lista, $banco] = pedirJson('cad', 'avisos', permissoes: array(57));
exigir($status === 200 && array_column($lista['colunas'], 'rotulo') === array('Id', 'Descrição'), 'a lista dos avisos (a imagem o legado esconde): ' . json_encode(array_column($lista['colunas'] ?? array(), 'rotulo')));
exigir(str_contains($banco->ultima('FROM C032'), "C032_Flag_Ativo = 'S'"), 'a aba Avisos lista os ativos');
exigir(!isset($lista['abas']), 'Avisos é aba da tela de Empresas, não outro contêiner');
[, , $banco] = pedirJson('cad', 'avisosinativos', permissoes: array(57));
exigir(str_contains($banco->ultima('FROM C032'), "C032_Flag_Ativo = 'N'"), 'a aba Avisos inativos lista os inativos');

$aviso = static fn (): BancoFalso => (new BancoFalso(array(array('C032_Id' => '4', 'existe' => '1'))))
    ->quando('FROM C032', array(array('C032_Id' => '4', 'C032_Descricao' => 'NATAL', 'C032_Aviso' => '<p>Boas festas</p>', 'C032_Flag_Ativo' => 'S', 'C032_Imagem' => 'natal.png')))
    ->quando('FROM C036', array(array('C036_Id' => '7', 'C036_C032_Id' => '4', 'C004_Nome_Abreviado' => 'FIXAR', 'C021_Nome_Perfil' => 'VENDAS', 'C007_Nome' => '', 'C036_Data_Inicial' => '2026-12-01', 'C036_Data_Final' => '2026-12-31')));
[$status, $ficha] = pedirJson('cad', 'avisos', 'form', query: 'acaoId=4', permissoes: array(57), banco: $aviso());
$tipos = array_column($ficha['campos'] ?? array(), 'tipo', 'id');
exigir($status === 200 && ($tipos['C032_Aviso'] ?? null) === 'html' && ($tipos['C032_Imagem'] ?? null) === 'arquivo' && isset($tipos['C032_Descricao'], $tipos['C032_Flag_Ativo']), 'a ficha do aviso: descrição, ativo, texto formatado e imagem: ' . json_encode($tipos));
exigir(($ficha['filhas'][0]['rota'] ?? '') === '/fx/cad/avisos/filha/perfis/4/', 'a ficha leva os perfis do aviso: ' . json_encode($ficha['filhas'] ?? null));

$emUso = $aviso()->quando('INFORMATION_SCHEMA', array(array('TABLE_NAME' => 'C036', 'COLUMN_NAME' => 'C036_C032_Id', 'TABLE_COMMENT' => '')));
[, $r, $banco] = pedirJson('cad', 'avisos', 'comando/excluir', post: array('chave' => '4', 'confirmado' => 'S'), envio: true, permissoes: array(57), banco: $emUso);
exigir(($r['ok'] ?? null) !== true && !in_array('DELETE FROM C032 WHERE C032_Id = 4', $banco->passos, true), 'aviso com perfis não se exclui: ' . json_encode($r));

// A imagem vai para dados_usuarios/{base}/imagens/avisos/{nome enviado}, de onde o shell a serve.
$pasta = sys_get_temp_dir() . '/fx-avisos-' . getmypid();
@mkdir($pasta, 0777, true);
file_put_contents($pasta . '/fundo.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='));
$campos = array('C032_Descricao' => 'natal', 'C032_Aviso' => '<p>Boas festas</p><script>x()</script>', 'C032_Flag_Ativo' => 'S');
[, $r, $banco] = pedirJson('cad', 'avisos', 'form', post: $campos, envio: true, permissoes: array(57), banco: $aviso(),
    arquivos: array('C032_Imagem' => array('nome' => '../fundo.png', 'origem' => $pasta . '/fundo.png')), dados: $pasta . '/dados');
$insert = $banco->passos[0] ?? '';
exigir(($r['ok'] ?? null) === true && str_contains($insert, '<p>Boas festas</p>') && !str_contains($insert, '<script') && str_contains($insert, "'fundo.png'"), 'inclui o aviso com o HTML limpo e o nome da imagem: ' . json_encode(array($r, $banco->passos)));
exigir(is_file($pasta . '/dados/imagens/avisos/fundo.png'), 'a imagem fica em imagens/avisos/{nome}, sem sair da pasta');
[, $r] = pedirJson('cad', 'avisos', 'form', post: $campos, envio: true, permissoes: array(57), banco: $aviso(),
    arquivos: array('C032_Imagem' => array('nome' => 'fundo.php', 'origem' => $pasta . '/fundo.png')), dados: $pasta . '/dados');
exigir(($r['ok'] ?? null) !== true && !is_file($pasta . '/dados/imagens/avisos/fundo.php'), 'só imagem entra: ' . json_encode($r));

// Os perfis: empresa, perfil, usuário e período (vazio vale para todos, como o filtro do shell).
[$status, $perfis, $banco] = pedirJson('cad', 'avisos', 'filha/perfis/4', permissoes: array(57), banco: $aviso());
exigir($status === 200 && str_contains($banco->ultima('FROM C036'), "C036_C032_Id = '4'") && array_column($perfis['colunas'], 'rotulo') === array('Id', 'Empresa', 'Perfil', 'Usuário', 'Data inicial', 'Data final'), 'os perfis do aviso: ' . json_encode(array_column($perfis['colunas'] ?? array(), 'rotulo')));
[, $r, $banco] = pedirJson('cad', 'avisos', 'filha/perfis/4/form', post: array('C036_C021_Id' => '2', 'C036_C004_Id' => '', 'C036_C007_Id' => '', 'C036_Data_Inicial' => '2026-12-01', 'C036_Data_Final' => '', 'C036_C032_Id' => '99'), envio: true, permissoes: array(57), banco: $aviso());
$insert = $banco->passos[0] ?? '';
exigir(($r['ok'] ?? null) === true && str_contains($insert, "'4'") && !str_contains($insert, "'99'") && str_contains($insert, "'2'"), 'inclui o perfil no aviso da ficha: ' . json_encode(array($r, $banco->passos)));
[, $r, $banco] = pedirJson('cad', 'avisoperfis', 'form', post: array('C036_C021_Id' => '2'), envio: true, permissoes: array(57));
exigir(($r['geral'] ?? '') === Perfis::SEM_AVISO && $banco->passos === array(), 'sozinha, a tela não grava perfil sem aviso: ' . json_encode($r));
[, $r, $banco] = pedirJson('cad', 'avisos', 'filha/perfis/4/comando/excluir', post: array('chave' => '7', 'confirmado' => 'S'), envio: true, permissoes: array(57), banco: $aviso());
exigir(($r['ok'] ?? null) === true && in_array('DELETE FROM C036 WHERE C036_Id = 7', $banco->passos, true), 'exclui o perfil: ' . json_encode($r));

array_map('unlink', glob($pasta . '/dados/imagens/avisos/*') ?: array());
@unlink($pasta . '/fundo.png');
echo "ok\n";
