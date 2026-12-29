<?php

// Toda coluna do Hardness que as telas do fluxo de vendas e do S.R.M. citam existe na fotografia do banco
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
// CREATE TABLE e o nome novo do Alterar_Campo (T323 da carta de correção, T149_D009_Id).
preg_match_all('/^\s*([CDT][0-9]{3}A?_[A-Za-z0-9_]+)\s+/m', $estrutura, $nasTabelas);
preg_match_all('/Alterar_Campo(?:_Tabela)?\(\s*["\'][^"\']+["\']\s*,\s*["\']([A-Za-z0-9_]+)["\']/', $estrutura, $renomeadas);
preg_match_all('/Alterar_Campo_Tabela\(\s*["\'][^"\']+["\']\s*,\s*["\'][^"\']+["\']\s*,\s*["\']([A-Za-z0-9_]+)["\']/', $estrutura, $renomeadasNaTabela);
$existe = array_change_key_case(array_flip(array_merge(
    $colunas[1], $tabelas[1], $criadas[1], $criadasEmLista[1], $nasTabelas[1], $renomeadas[1], $renomeadasNaTabela[1]
)), CASE_LOWER);

// Funções do banco e apelidos que o código cria (AS ...) ou recebe no envio.
$fora = array_change_key_case(array_flip(array(
    'D137_Quantidade_Regras', 'T005_Status_Pedido', 'D013_Ativo', 'D024_Id_Novo', 'D001_Flag_Origem_Produto',
    'D009_Quantidade_OC_3', 'D148_Id_Redespacho', 'D088_Com_Aliquota', 'D088_Sem_Aliquota', 'D088_Codigo_ST_Sem_Aliquota',
    // Rotinas do banco; e a coluna em outra caixa (o MariaDB não diferencia).
    'D009_IPI_3', 'T006_Gravar_Totalizacao_4', 'D018_Uf',
    // NF-e do framework (ADR 0044): rotinas da totalização e apelidos dos modelos [CAMPO] e do destino.
    'T007_Gravar_Totalizacao_4', 'T008_Gravar_Totalizacao_4', 'D009_Custo_Unitario', 'T008_BC_ICMS_ST_Compra', 'T008_Valor_ICMS_ST_Compra',
    'T007_BC_ICMS_ST_Compra', 'T007_Valor_ICMS_ST_Compra', 'T007_Valor_Total_Diferimento', 'D024_D018_UF',
    'T002_Baixar_Titulo', 'T002_Gravar_Totalizacao', 'D001_reprocessa_historico', 'D009_Quantidade_Pedido_Por_Locacao', 'T005_Gravar_Totalizacao_4', 'D009_Saldo_OE', 'T055_Gravar_Totalizacao', 'T055_Gravar_Saldo_Disponivel', 'T055_trigger_apos_alteracao', 'T055_Valor_Total_Custo_Reais', 'T295_Status_Pedido',
    // S.R.M.: rotinas, apelidos do SELECT e nomes que só aparecem em comentário.
    'T013_Gravar_Totalizacao', 'T014_Gravar_Totalizacao', 'T014_Gravar_Totalizacao_Custo', 'T128_Gravar_Totalizacao',
    'T218_Gravar_Totalizacao_3', 'T219_Gravar_Totalizacao', 'T224_Gravar_Totalizacao_3', 'T224_Status_Pedido', 'T224_Prazos',
    'T225_Gravar_Totalizacao', 'T225_Quantidade_Pendente', 'T225_Quantidade_Pendente_3', 'T129_Quantidade_Pendente_3',
    'T008_Quantidade_Falta_Lancar', 'T014_Quantidade_Falta_Lancar', 'T006_Quantidade_Pedidos',
    'D009_IPI_compra', 'D009_D005_Id', 'D009_IPI', 'D009_Classificacao_Fiscal', 'D009_Preco_Unitario', 'D009_Origem_Preco', 'D009_IPV_ICMS',
    'D145_Quantidade_Regras', 'D009_Ids', 'D006_Id_Info', 'D005_Id_Info', 'D004_Destino',
    'T293_Status_Pedido', 'T293_Gravar_Totalizacao', 'T294_Gravar_Saldo_Disponivel', 'T295_Gravar_Totalizacao', 'T296_Gravar_Totalizacao', 'T296_Gravar_Saldo_Disponivel', 'T296_trigger_apos_alteracao',
    'T224_Prazo', 'T224_Forma_Pagamento', 'T224_Valor_ST', 'T225_Valor_ST',
    'T189_T225_Id', 'T224_C007_Id', 'T218_C007_Id', 'T224_Prazos_Entregas',
    // O Hardness lê; a fotografia não tem. Confirmar na produção (ticket 31).
    'T148_T230_Id', 'T149_T230_Id', 'T146_T223_Id', 'T152_T223_Id',
)), CASE_LOWER);

$pastas = array('ven/crm', 'ven/pdv', 'ven/analiseorcamento', 'ven/analisepedido', 'fin/analisecredito', 'ven/condicoes', 'est/expedicao', 'cad/d024', 'cad/clientes', 'imp/di', 'imp/diprodutos', 'imp/didespesas', 'imp/dilis', 'imp/dichecklist', 'imp/didocumentos', 'imp/didespesadocumentos', 'imp/diemails', 'imp/dipagar', 'imp/direceber', 'imp/clientesdadi', 'imp/produtosdadi', 'imp/produtosdoxml', 'imp/fornecedoresdadi', 'imp/po', 'imp/poprodutos', 'imp/podespesas', 'imp/poanalise', 'imp/gerardi', 'imp/quotation', 'imp/quotationprodutos', 'imp/quotationdespesas', 'imp/quotationoc', 'imp/quotationgrupo', 'imp/gerarpo', 'imp/compras', 'imp/cotacaoemergencia', 'imp/comprasemergencia', 'imp/emergencia', 'imp/montagensemergencia', 'imp/cotando');
foreach (glob($raiz . '/backend/prog/est/*', GLOB_ONLYDIR) ?: array() as $pasta) {
    $pastas[] = 'est/' . basename($pasta);
}
$pastas = array_values(array_unique($pastas));
$faltam = array();
$arquivos = array_merge(glob($raiz . '/backend/dominio/Fiscal/*.php') ?: array(), glob($raiz . '/backend/dominio/Fiscal/Nfe/*.php') ?: array(), glob($raiz . '/backend/dominio/Vendas/*.php') ?: array(), glob($raiz . '/backend/dominio/Financeiro/*.php') ?: array(), glob($raiz . '/backend/dominio/Estoque/*.php') ?: array(), glob($raiz . '/backend/dominio/Compras/*.php') ?: array(), glob($raiz . '/backend/dominio/Comex/*.php') ?: array());
foreach ($pastas as $pasta) {
    $arquivos = array_merge($arquivos, glob($raiz . '/backend/prog/' . $pasta . '/*.php') ?: array());
}
foreach ($arquivos as $arquivo) {
    $codigo = (string) file_get_contents($arquivo);
    preg_match_all('/\b[CDT][0-9]{3}A?_[A-Za-z0-9_]+\b/', $codigo, $achados);
    foreach (array_unique($achados[0]) as $nome) {
        // Prefixo montado no código ('T008_Valor_' . $imposto): confere-se pelo teste com banco.
        if (!isset($existe[strtolower($nome)]) && !isset($fora[strtolower($nome)]) && !str_ends_with($nome, '_')) {
            $faltam[] = basename(dirname($arquivo)) . '/' . basename($arquivo) . ': ' . $nome;
        }
    }
}
if ($faltam !== array()) {
    fwrite(STDERR, "FALHOU: colunas que a fotografia não tem:\n" . implode("\n", $faltam) . "\n");
    exit(1);
}
echo "ok\n";
