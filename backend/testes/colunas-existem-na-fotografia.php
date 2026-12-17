<?php

// Toda coluna do Hardness que as telas do fluxo de vendas citam existe na fotografia do banco
// (infra/banco/fotografia.sql), e as do domínio fiscal. Os testes com BancoFalso aceitam qualquer coluna: a
// D001_Flag_Origem_Produto, que não existe, passou neles e só caiu na produção (14/12/2026).

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$raiz = dirname(__DIR__, 2);
$fotografia = (string) file_get_contents($raiz . '/infra/banco/fotografia.sql');
preg_match_all('/^\s+`([A-Za-z0-9_]+)`\s/m', $fotografia, $colunas);
preg_match_all('/CREATE TABLE `([A-Za-z0-9_]+)`/', $fotografia, $tabelas);
// As colunas que o atualizacaoBase.php cria na subida (infra/banco/aplicar-estrutura-ausente.sh) também contam:
// a fotografia não ganha coluna nova, porque os INSERT dela não nomeiam as colunas.
$estrutura = (string) file_get_contents($raiz . '/src/hardness3/scripts/atualizacaoBase.php');
preg_match_all('/Criar_Campo\(\s*["\']([A-Za-z0-9_]+)["\']/', $estrutura, $criadas);
preg_match_all('/^\s*["\']([CDT][0-9]{3}A?_[A-Za-z0-9_]+)["\']\s*=>/m', $estrutura, $criadasEmLista);
$existe = array_flip(array_merge($colunas[1], $tabelas[1], $criadas[1], $criadasEmLista[1]));

// Funções do banco e apelidos que o código cria (AS ...) ou recebe no envio.
$fora = array_flip(array(
    'D137_Quantidade_Regras', 'T005_Status_Pedido', 'D013_Ativo', 'D024_Id_Novo', 'D001_Flag_Origem_Produto',
    'D009_Quantidade_OC_3', 'D148_Id_Redespacho', 'D088_Com_Aliquota', 'D088_Sem_Aliquota', 'D088_Codigo_ST_Sem_Aliquota',
    // Rotinas do banco; e a coluna em outra caixa (o MariaDB não diferencia).
    'D009_IPI_3', 'T006_Gravar_Totalizacao_4', 'D018_Uf',
    // NF-e do framework (ADR 0044): rotinas da totalização e apelidos dos modelos [CAMPO] e do destino.
    'T007_Gravar_Totalizacao_4', 'T008_Gravar_Totalizacao_4', 'D009_Custo_Unitario', 'T008_BC_ICMS_ST_Compra', 'T008_Valor_ICMS_ST_Compra',
    'T007_BC_ICMS_ST_Compra', 'T007_Valor_ICMS_ST_Compra', 'T007_Valor_Total_Diferimento', 'D024_D018_UF',
    'T002_Baixar_Titulo', 'T002_Gravar_Totalizacao', 'D001_reprocessa_historico', 'D009_Quantidade_Pedido_Por_Locacao', 'T005_Gravar_Totalizacao_4',
));

$pastas = array('ven/crm', 'ven/analiseorcamento', 'ven/analisepedido', 'fin/analisecredito', 'ven/condicoes', 'est/expedicao', 'cad/d024', 'cad/clientes');
$faltam = array();
$arquivos = array_merge(glob($raiz . '/backend/dominio/Fiscal/*.php') ?: array(), glob($raiz . '/backend/dominio/Fiscal/Nfe/*.php') ?: array(), glob($raiz . '/backend/dominio/Vendas/*.php') ?: array(), glob($raiz . '/backend/dominio/Financeiro/*.php') ?: array(), glob($raiz . '/backend/dominio/Estoque/*.php') ?: array());
foreach ($pastas as $pasta) {
    $arquivos = array_merge($arquivos, glob($raiz . '/backend/prog/' . $pasta . '/*.php') ?: array());
}
foreach ($arquivos as $arquivo) {
    $codigo = (string) file_get_contents($arquivo);
    preg_match_all('/\b[CDT][0-9]{3}A?_[A-Za-z0-9_]+\b/', $codigo, $achados);
    foreach (array_unique($achados[0]) as $nome) {
        // Prefixo montado no código ('T008_Valor_' . $imposto): confere-se pelo teste com banco.
        if (!isset($existe[$nome]) && !isset($fora[$nome]) && !str_ends_with($nome, '_')) {
            $faltam[] = basename(dirname($arquivo)) . '/' . basename($arquivo) . ': ' . $nome;
        }
    }
}
if ($faltam !== array()) {
    fwrite(STDERR, "FALHOU: colunas que a fotografia não tem:\n" . implode("\n", $faltam) . "\n");
    exit(1);
}
echo "ok\n";
