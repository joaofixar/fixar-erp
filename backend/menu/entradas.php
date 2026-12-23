<?php

// O menu do desktop (docs/adr/0024): a fonte única do menu que o Hardness desenha e da rota /fx/menu.
// Saiu do src/hardness3/bibliotecas/menu.php, na mesma ordem, sem as entradas comentadas.
// O que a Fixar não usa e as ferramentas só do usuário 63 saíram (ticket 01 de sistema-limpo).
//
// grupo, nome: onde a entrada aparece.
// c029: a permissão que a libera; uma lista libera com qualquer uma. Sem c029, aparece sempre.
// alcada / usuario: só para quem tem essa alçada, ou só para esse usuário.
// doVendedor: o vendedor de fato (C007_Flag_Vendedor 'V') só vê estas entradas, e só abre a tela delas
// (Jhon, 16/12: Cadastros > Clientes e Vendas > Orçamentos e Pedidos). Vale no menu, na árvore, no Ir para
// e na rota /fx/{modulo}/{tela}/ (fxTelaDoVendedor, em publico/menu.php).
// atalho: a tecla (F2, F3).
// codigo: o código de transação da tela (ADR 0048), três letras, único. É o que se digita no Ir para
// (F6): "VEN" abre a lista, "VEN 174688" abre o registro. A ação do legado aceita também o menuId dele
// (FIN001); sinonimos dá outros nomes à tela nova, e vence o menuId da entrada legada que ela substitui.
// codigosDasAbas: código => aba da lista que ele abre (ex.: XYZ => pedidos).
// tela: a tela do framework (modulo/tela), aberta do jeito padrão; cheia: abre ocupando a área.
// legado: a ação do Hardness, como estava. Migrar a tela é trocar legado por tela.

return array(
    array('grupo' => 'Cadastros', 'nome' => 'Clientes', 'codigo' => 'CLI', 'c029' => 1, 'doVendedor' => true, 'atalho' => 'F2', 'tela' => 'cad/clientes'),
    array('grupo' => 'Cadastros', 'nome' => 'Fornecedores', 'codigo' => 'FOR', 'c029' => 1, 'tela' => 'cad/fornecedores'),
    array('grupo' => 'Cadastros', 'nome' => 'Transportadoras', 'codigo' => 'TRA', 'c029' => 2, 'tela' => 'cad/transportadoras'),
    array('grupo' => 'Cadastros', 'nome' => 'Representantes', 'codigo' => 'REP', 'c029' => 3, 'tela' => 'cad/representantes'),
    array('grupo' => 'Cadastros', 'nome' => 'Agenda de Contatos', 'codigo' => 'AGE', 'c029' => 4, 'tela' => 'cad/agenda'),
    array('grupo' => 'Cadastros', 'nome' => 'Produtos', 'codigo' => 'PRO', 'c029' => 5, 'atalho' => 'F3', 'tela' => 'cad/produtos'),
    array('grupo' => 'Cadastros', 'nome' => 'Bancos/Caixas', 'codigo' => 'BAN', 'c029' => 8, 'tela' => 'cad/bancos'),
    array('grupo' => 'Cadastros', 'nome' => 'Centro de Custos', 'codigo' => 'CCU', 'c029' => 9, 'tela' => 'cad/cad015'),
    array('grupo' => 'Cadastros', 'nome' => 'Funcionários', 'codigo' => 'FUN', 'c029' => 10, 'tela' => 'cad/funcionarios'),
    array('grupo' => 'Cadastros', 'nome' => 'Plano de Contas', 'codigo' => 'PLA', 'c029' => 12, 'tela' => 'cad/plano'),
    array('grupo' => 'Cadastros', 'nome' => 'Cliente - Grupos', 'codigo' => 'GCL', 'c029' => 240, 'tela' => 'cad/grupos'),
    array('grupo' => 'Cadastros', 'nome' => '&nbsp;&nbsp;> Certificados', 'codigo' => 'CER', 'c029' => 7, 'tela' => 'cad/cad007'),
    array('grupo' => 'Vendas', 'nome' => 'Orçamentos', 'codigo' => 'VEN', 'sinonimos' => array('VEN001', 'ORC'), 'c029' => 14, 'doVendedor' => true, 'tela' => 'ven/crm', 'cheia' => true),
    array('grupo' => 'Vendas', 'nome' => 'Pedidos', 'codigo' => 'PED', 'sinonimos' => array('VEN002'), 'c029' => 14, 'doVendedor' => true, 'tela' => 'ven/pedidos', 'cheia' => true),
    array('grupo' => 'Vendas', 'nome' => 'Emails', 'codigo' => 'EML', 'c029' => 13, 'legado' => 'abrirJanela(event, \'etc006\', \'\', menuId(\'etc006\'), \'Emails\', \'Emails Recebidos/Enviados\', \'/etc/etc006/content/etc006ContentLeitura/\', \'\', \'full\', false, \'topleft\', false);'),
    array('grupo' => 'Vendas', 'nome' => 'Notas Fiscais', 'codigo' => 'NFS', 'c029' => 16, 'legado' => 'abrirJanela(event, \'ven003\', \'\', menuId(\'ven003\'), \'Notas Fiscais\', \'.:Notas Fiscais:.\', \'/ven/ven003/content/ven003ContentPrincipal/\', \'\', \'full\', false, \'topleft\', false);'),
    // Ao lado da antiga até a ficha e as ações migrarem (.scratch/vendas-notas); depois a NFS passa a abrir esta.
    array('grupo' => 'Vendas', 'nome' => 'Notas Fiscais (nova)', 'c029' => 16, 'tela' => 'ven/notas', 'cheia' => true),
    array('grupo' => 'Vendas', 'nome' => 'Emitir Notas Fiscais (Loja)', 'codigo' => 'NFL', 'c029' => 17, 'legado' => 'abrirJanela(event, \'ven012\', \'\', menuId(\'ven012\'), \'Gerar Notas Fiscais\', \'.:Gerar Notas Fiscais:.\', \'/ven/ven012/content/ven012ContentPrincipal/\', \'\', \'full\', false, \'topleft\', false);'),
    array('grupo' => 'Vendas', 'nome' => 'Análise de Orçamento', 'codigo' => 'AOR', 'c029' => 18, 'tela' => 'ven/analiseorcamento'),
    array('grupo' => 'Vendas', 'nome' => 'Análise de Pedido', 'codigo' => 'APE', 'c029' => 99, 'tela' => 'ven/analisepedido'),
    array('grupo' => 'Vendas', 'nome' => 'Nota de Devolução', 'codigo' => 'DEV', 'sinonimos' => array('VEN003DEVOLUCAO'), 'c029' => 179, 'tela' => 'ven/devolucaoemitidas', 'cheia' => true),
    array('grupo' => 'Estoque', 'nome' => 'S.R.M.', 'codigo' => 'SRM', 'sinonimos' => array('SRN'), 'c029' => 181, 'tela' => 'est/srm', 'cheia' => true),
    array('grupo' => 'Estoque', 'nome' => 'Estoque', 'codigo' => 'EST', 'c029' => 110, 'tela' => 'est/estoque', 'cheia' => true),
    array('grupo' => 'Estoque', 'nome' => 'Expedição (nova)', 'codigo' => 'EXP', 'sinonimos' => array('EST002', 'EXL'), 'codigosDasAbas' => array('EMI' => 'emitir', 'COL' => 'coleta'), 'c029' => 20, 'tela' => 'est/expedicao', 'cheia' => true),
    array('grupo' => 'Estoque', 'nome' => 'Notas Fiscais Recebidas', 'codigo' => 'NFR', 'sinonimos' => array('EST004'), 'c029' => 21, 'tela' => 'est/notasrecebidas', 'cheia' => true),
    array('grupo' => 'Estoque', 'nome' => 'Conhecimentos', 'codigo' => 'CTE', 'sinonimos' => array('EST005'), 'c029' => 22, 'tela' => 'est/conhecimentos', 'cheia' => true),
    array('grupo' => 'Estoque', 'nome' => 'RMA', 'codigo' => 'RMA', 'sinonimos' => array('EST011'), 'c029' => 98, 'tela' => 'est/rma', 'cheia' => true),
    array('grupo' => 'Estoque', 'nome' => 'Análise de Ordem de compra', 'codigo' => 'AOC', 'sinonimos' => array('EST016'), 'c029' => 173, 'tela' => 'est/ordemanalise'),
    array('grupo' => 'Estoque', 'nome' => 'Conferência Cega', 'codigo' => 'CCE', 'sinonimos' => array('CONFCEGA'), 'c029' => 20, 'tela' => 'est/conferenciacega'),
    array('grupo' => 'Financeiro', 'nome' => 'Contas a Receber (nova)', 'codigo' => 'REC', 'sinonimos' => array('FIN001', 'RCL', 'COB', 'FIN001_'), 'c029' => 35, 'tela' => 'fin/receber', 'cheia' => true),
    array('grupo' => 'Financeiro', 'nome' => 'Contas a Pagar (nova)', 'codigo' => 'PAG', 'sinonimos' => array('FIN002', 'PGL'), 'c029' => 36, 'tela' => 'fin/pagar', 'cheia' => true),
    array('grupo' => 'Financeiro', 'nome' => 'Boletos (nova)', 'codigo' => 'BOL', 'sinonimos' => array('FIN005', 'REMESSA', 'RETORNO', 'CNAB'), 'c029' => 35, 'tela' => 'fin/boletos', 'cheia' => true),
    array('grupo' => 'Financeiro', 'nome' => 'Caixa e Bancos (nova)', 'codigo' => 'CXA', 'sinonimos' => array('FIN003', 'CXL'), 'c029' => 37, 'tela' => 'fin/caixa', 'cheia' => true),
    array('grupo' => 'Financeiro', 'nome' => 'Análise de Crédito', 'codigo' => 'ACR', 'sinonimos' => array('FIN007'), 'codigosDasAbas' => array('ACN' => 'notas', 'FIN007NOTA' => 'notas'), 'c029' => 39, 'tela' => 'fin/analisecredito'),
    array('grupo' => 'Financeiro', 'nome' => 'Limite de Crédito (nova)', 'codigo' => 'LIM', 'c029' => 39, 'tela' => 'fin/limites', 'cheia' => true),
    array('grupo' => 'Financeiro', 'nome' => 'Projeção Orçamentária', 'codigo' => 'PRJ', 'sinonimos' => array('FIN009'), 'c029' => 150, 'tela' => 'fin/projecao', 'cheia' => true),
    array('grupo' => 'Financeiro', 'nome' => 'Créditos Troca', 'codigo' => 'CTR', 'sinonimos' => array('FIN001CREDITOTROCA'), 'c029' => 35, 'tela' => 'fin/creditostroca', 'cheia' => true),
    array('grupo' => 'Financeiro', 'nome' => 'Serasa - Relato', 'codigo' => 'SER', 'sinonimos' => array('FIN001SERASA'), 'c029' => 178, 'tela' => 'fin/serasa', 'cheia' => true),
    array('grupo' => 'Fiscal', 'nome' => 'CFOP', 'codigo' => 'CFO', 'c029' => 41, 'tela' => 'fis/cfop'),
    array('grupo' => 'Fiscal', 'nome' => 'NCM', 'codigo' => 'NCM', 'sinonimos' => array('FIS003'), 'c029' => 42, 'tela' => 'fis/ncm'),
    array('grupo' => 'Fiscal', 'nome' => 'ICMS', 'codigo' => 'ICM', 'c029' => 43, 'tela' => 'fis/icms'),
    array('grupo' => 'Fiscal', 'nome' => 'NCM por Grupo', 'codigo' => 'NCG', 'c029' => 44, 'tela' => 'fis/ncmgrupo'),
    array('grupo' => 'Fiscal', 'nome' => 'Simples Nacional', 'codigo' => 'SIM', 'c029' => 89, 'tela' => 'fis/simples'),
    array('grupo' => 'Fiscal', 'nome' => 'Simulador fiscal', 'codigo' => 'SIF', 'c029' => 41, 'tela' => 'fis/simulador', 'cheia' => true),
    array('grupo' => 'Fiscal', 'nome' => 'Cidades', 'codigo' => 'CID', 'c029' => 45, 'legado' => 'abrirJanela(event, divIdRootAberto(), \'\', menuId(\'fis005\'), \'Cidades\', \'.: Cidades :.\', \'/fis/fis005/content/fis005ContentPrincipal/\', \'\', [1000,600], false, false, \'center\');'),
    array('grupo' => 'Fiscal', 'nome' => 'Países', 'codigo' => 'PAI', 'c029' => 85, 'tela' => 'fis/paises'),
    array('grupo' => 'Fiscal', 'nome' => 'Exportar XML NF-e', 'codigo' => 'XNF', 'sinonimos' => array('FIS007'), 'c029' => 47, 'tela' => 'fis/xmlnfe'),
    array('grupo' => 'Fiscal', 'nome' => 'Exportar XML NF-e (Entrada)', 'codigo' => 'XNE', 'sinonimos' => array('FIS007_'), 'c029' => 167, 'tela' => 'fis/xmlnfeentrada'),
    array('grupo' => 'Fiscal', 'nome' => 'Exportar XML CT-e (Recebido)', 'codigo' => 'XCR', 'sinonimos' => array('EST018'), 'c029' => 48, 'tela' => 'est/xmlcte'),
    array('grupo' => 'Fiscal', 'nome' => 'Exportar XML CT-e (Emitido)', 'codigo' => 'XCE', 'sinonimos' => array('EST018_'), 'c029' => 297, 'tela' => 'est/xmlcteemitido'),
    array('grupo' => 'Fiscal', 'nome' => 'Exportação EBS', 'codigo' => 'EBS', 'c029' => 193, 'legado' => 'abrirJanela(event, divIdRootAberto(), \'\', menuId(\'ExpDadosPDV\'), \'Exportação EBS\', \'.: Exportação EBS :.\', \'/outros/layoutExportacao/content/uiUsuario/\', \'\', [400,200], false, false, \'center\');'),
    array('grupo' => 'Fiscal', 'nome' => 'SPED Contribuições', 'codigo' => 'SPC', 'c029' => 160, 'legado' => 'abrirJanela(event, divIdRootAberto(), \'\', menuId(\'fis011\'), \'SPED Contribuições\', \'.: SPED Contribuições :.\', \'/fis/fis011/content/fis011ContentPrincipal/\', \'\', [550,300], false, false, \'center\');'),
    array('grupo' => 'Fiscal', 'nome' => 'SPED Fiscal', 'codigo' => 'SPF', 'c029' => 174, 'legado' => 'abrirJanela(event, divIdRootAberto(), \'\', menuId(\'fis011_\'), \'SPED Fiscal\', \'.: SPED Fiscal :.\', \'/fis/fis011/content/fis011ContentSpedFiscal/\', \'\', [600,350], false, false, \'center\');'),
    array('grupo' => 'Fiscal', 'nome' => 'Outros', 'codigo' => 'TPR', 'c029' => 254, 'tela' => 'fis/tiposproduto'),
    array('grupo' => 'Comex', 'nome' => 'Importação', 'codigo' => 'IMP', 'c029' => 49, 'legado' => 'abrirJanela(event, \'imp003\', \'\', menuId(\'imp003\'), \'Declaração Importação\', \'.: Declaração de Importação :.\', \'/imp/imp003/content/imp003ContentDi/\', \'\', \'full\', false, \'topleft\', false);'),
    array('grupo' => 'Comex', 'nome' => 'Análise PO', 'codigo' => 'APO', 'c029' => 255, 'legado' => 'abrirJanela(event, divIdRootAberto(), \'\', menuId(\'imp003_\'), \'Análise PO\', \'.: Análise PO :.\', \'/imp/imp005/content/imp005ContentPrincipalAnalise/\', \'\', [1050,550], false, false, \'center\');'),
    array('grupo' => 'Gerencial', 'nome' => 'Relatórios', 'codigo' => 'REL', 'sinonimos' => array('RELATORIOS'), 'c029' => 227, 'tela' => 'rel/relatorios', 'cheia' => true),
    array('grupo' => 'Gerencial', 'nome' => 'API', 'codigo' => 'API', 'c029' => 228, 'legado' => 'abrirJanela(event, divIdRootAberto(), \'\', menuId(\'bi\'), \'API Exportação\', \'.: API Exportação :.\', \'/api/api001/content/API001ContentAPI/\', \'\', [1130, 700], false, false, \'center\');'),
    array('grupo' => 'Outros', 'nome' => 'Auditoria', 'codigo' => 'AUD', 'c029' => 272, 'tela' => 'etc/auditoria', 'cheia' => true),
    array('grupo' => 'Configuração', 'nome' => 'Usuários/Perfis', 'codigo' => 'USU', 'c029' => 84, 'tela' => 'cad/usuarios'),
    array('grupo' => 'Configuração', 'nome' => 'Empresas', 'codigo' => 'EMP', 'c029' => 57, 'tela' => 'cad/empresas'),
    array('grupo' => 'Configuração', 'nome' => 'Produtos', 'codigo' => 'CPR', 'c029' => 63, 'tela' => 'cad/produtosconfig'),
    array('grupo' => 'Configuração', 'nome' => 'Comercial', 'codigo' => 'CCM', 'c029' => array(71, 92, 194, 197, 204, 216), 'tela' => 'cad/comercialconfig'),
    array('grupo' => 'Configuração', 'nome' => 'Condições de pagamento', 'codigo' => 'CPG', 'c029' => 14, 'tela' => 'ven/condicoes'),
    array('grupo' => 'Configuração', 'nome' => 'Financeiro', 'codigo' => 'CFI', 'c029' => 62, 'tela' => 'cad/financeiroconfig'),
    array('grupo' => 'Configuração', 'nome' => 'P.C.P.', 'codigo' => 'CPC', 'c029' => 120, 'tela' => 'cad/pcpconfig'),
    array('grupo' => 'Configuração', 'nome' => 'Comex', 'codigo' => 'CCX', 'c029' => 58, 'tela' => 'cad/comexconfig'),
    array('grupo' => 'Configuração', 'nome' => 'Nota Fiscal', 'codigo' => 'CNF', 'c029' => 266, 'tela' => 'cad/participantes'),
    array('grupo' => 'Configuração', 'nome' => 'MDF-e', 'codigo' => 'MDF', 'c029' => 242, 'tela' => 'fis/mdfeconfig'),
    array('grupo' => 'Configuração', 'nome' => 'Periféricos', 'codigo' => 'PER', 'c029' => 246, 'tela' => 'cad/perifericos'),
    array('grupo' => 'Configuração', 'nome' => 'Opções', 'codigo' => 'OPC', 'legado' => 'abrirJanela(event, divIdRootAberto(), \'\', menuId(\'cad058\'), \'Opções\', \'Opções\', \'/cad/cad058/content/cad058ContentConfGlobal/\', \'\', [1000,680], false, \'center\');'),
);
