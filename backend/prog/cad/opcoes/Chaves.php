<?php

namespace Fx\Prog\Cad\Opcoes;

/**
 * As chaves da C031 que a tela de Opções mostra, por seção e grupo: a definição versionada tirada do
 * cad058 (prog/cad/cad058/form.php, cad058FormConfGeral:7-226 e cad058FormConfCadastros:227-626),
 * sem ler o legado em execução (docs/adr/0022). Ficam fora as chaves comentadas e as que o
 * form_editor esconde (hidden: 1); elas continuam na C031, sem tela. 'root' só para a conta 63
 * (form.php:145). 'valor' grava com ponto decimal (CAD058::atualizarConfGlobal, gCorrigeNumeroInverte).
 */
final class Chaves
{
    private const SIM_NAO = array('S' => 'Sim', 'N' => 'Não');

    /** @var array<string, array{rotulo: string, grupos: array<string, array{rotulo: string, chaves: array<string, array{rotulo: string, tipo: string, opcoes?: array<string, string>, root?: bool}>}>}> */
    public const SECOES = array(
        'geral' => array('rotulo' => 'Geral', 'grupos' => array(
            'geral' => array('rotulo' => 'Geral', 'chaves' => array(
                'campoNomeEmpresa' => array('rotulo' => 'Nome Empresa Exibido', 'tipo' => 'escolha', 'opcoes' => array('fantasia' => 'Nome Fantasia', 'razaosocial' => 'Razão Social')),
                'EmailEnviadosAddContatosEmpresa' => array('rotulo' => 'Adicionar email CC aos contatos do cliente', 'tipo' => 'escolha', 'opcoes' => self::SIM_NAO),
                'usarDescontoProdutos' => array('rotulo' => 'Desconto por produto', 'tipo' => 'escolha', 'opcoes' => self::SIM_NAO),
                'habilitarEdicaoAgenda' => array('rotulo' => 'Habilitar alteração na agenda', 'tipo' => 'escolha', 'opcoes' => self::SIM_NAO),
                'exibirRegistroAgendaManual' => array('rotulo' => 'Exibir registros automáticos da agenda', 'tipo' => 'escolha', 'opcoes' => self::SIM_NAO),
                'vendedorPodeVerTodosClientes' => array('rotulo' => 'Vendedor pode ver todos os clientes?', 'tipo' => 'escolha', 'opcoes' => self::SIM_NAO),
                'supervidorPodeVerTodosClientes' => array('rotulo' => 'Supervisor pode ver todos os clientes?', 'tipo' => 'escolha', 'opcoes' => self::SIM_NAO),
                'impressaoJava' => array('rotulo' => 'Periféricos - Imprimir com', 'tipo' => 'escolha', 'opcoes' => array('1' => 'Applet Java', '2' => 'Java')),
                'usarSuporteInterno' => array('rotulo' => 'Usar suporte interno?', 'tipo' => 'escolha', 'opcoes' => self::SIM_NAO),
                'modeloBuscaPesquisaGridProduto' => array('rotulo' => 'Define o tipo de busca dos produtos em vendas/compras', 'tipo' => 'escolha', 'opcoes' => array('1' => 'Geral', '2' => 'Código', '3' => 'Descrição')),
                'destaqueTermosPesquisaGrid' => array('rotulo' => 'Realçar informação pesquisada na busca de produtos em vendas/compras', 'tipo' => 'escolha', 'opcoes' => self::SIM_NAO),
                'descricaoCFOPExibida' => array('rotulo' => 'Define qual descrição da CFOP irá exibir', 'tipo' => 'escolha', 'opcoes' => array('P' => 'Padrão', 'C' => 'Comercial')),
                'usarSenhaRootPadrao' => array('rotulo' => 'Usar senha root padrão', 'tipo' => 'escolha', 'opcoes' => self::SIM_NAO, 'root' => true),
                'alertasSqlLentos' => array('rotulo' => 'Tempo mínimo sql lentos', 'tipo' => 'texto', 'root' => true),
                'tipoSistema' => array('rotulo' => 'Formato do sistema', 'tipo' => 'escolha', 'opcoes' => array('C' => 'COMPLETO', 'M' => 'POR MÓDULOS'), 'root' => true),
            )),
        )),
        'cadastros' => array('rotulo' => 'Cadastros', 'grupos' => array(
            'produtos' => array('rotulo' => 'Produtos', 'chaves' => array(
                'utilizaEcommerce' => array('rotulo' => 'Utiliza E-commerce', 'tipo' => 'escolha', 'opcoes' => self::SIM_NAO),
                'alcadaQuantidadeMinimaEstoque' => array('rotulo' => 'Quantidade mínima de estoque', 'tipo' => 'texto'),
                'diasMaxProdutoPreCadastro' => array('rotulo' => 'Prazo produto em pré cadastro', 'tipo' => 'texto'),
                'mascaraCodigoProduto' => array('rotulo' => 'Padrão Código Produto', 'tipo' => 'texto'),
                'mascaraCodigoProdutoPreCadastro' => array('rotulo' => 'Padrão Pré-Cadastro', 'tipo' => 'texto'),
                'mascaraCodigoProdutoSimilares' => array('rotulo' => 'Padrão produtos similares', 'tipo' => 'texto'),
                'prazoValidadeCusto01' => array('rotulo' => 'Prazo validade custo 1', 'tipo' => 'texto'),
                'prazoValidadeCusto02' => array('rotulo' => 'Prazo validade custo 2', 'tipo' => 'texto'),
                'prazoValidadeCusto03' => array('rotulo' => 'Prazo validade custo 3', 'tipo' => 'texto'),
                'prazoUltimaVenda01' => array('rotulo' => 'Prazo última venda 1', 'tipo' => 'texto'),
                'prazoUltimaVenda02' => array('rotulo' => 'Prazo última venda 2', 'tipo' => 'texto'),
                'prazoUltimaVenda03' => array('rotulo' => 'Prazo última venda 3', 'tipo' => 'texto'),
                'prazoFornecedorHomologacao' => array('rotulo' => 'Prazo homologação fornecedor', 'tipo' => 'texto'),
                'tipoPreco' => array('rotulo' => 'Tipo de preço', 'tipo' => 'escolha', 'opcoes' => array('I' => 'IPV', 'M' => 'Manual')),
                'obrigatorioGrupoPreCadastroProduto' => array('rotulo' => 'Obrigatório grupo no pré cadastro', 'tipo' => 'escolha', 'opcoes' => array('S' => 'SIM', 'N' => 'NÃO')),
                'SeparaProdutoPorEmpresa' => array('rotulo' => 'Separar produtos por empresa?', 'tipo' => 'escolha', 'opcoes' => array('S' => 'SIM', 'N' => 'NÃO')),
                'quantidadeDigitosEAN' => array('rotulo' => 'Quantidade de dígitos EAN', 'tipo' => 'texto'),
                'obrigatorioSetorPreCadastroProduto' => array('rotulo' => 'Obrigatório setor no pré cadastro', 'tipo' => 'escolha', 'opcoes' => array('S' => 'SIM', 'N' => 'NÃO')),
                'obrigatorioNCMPreCadastroProduto' => array('rotulo' => 'Obrigatório NCM no pré cadastro', 'tipo' => 'escolha', 'opcoes' => array('S' => 'SIM', 'N' => 'NÃO')),
                'obrigatorioSubGrupoPreCadastroProduto' => array('rotulo' => 'Obrigatório sub-grupo no pré cadastro', 'tipo' => 'escolha', 'opcoes' => array('S' => 'SIM', 'N' => 'NÃO')),
                'obrigatorioOrigemPreCadastroProduto' => array('rotulo' => 'Obrigatório origem no pré cadastro', 'tipo' => 'escolha', 'opcoes' => array('S' => 'SIM', 'N' => 'NÃO')),
                'obrigatorioTipoPreCadastroProduto' => array('rotulo' => 'Obrigatório tipo no pré cadastro', 'tipo' => 'escolha', 'opcoes' => array('S' => 'SIM', 'N' => 'NÃO')),
                'habilitaMascaraCodigo' => array('rotulo' => 'Usar máscara de código', 'tipo' => 'escolha', 'opcoes' => array('N' => 'NÃO', 'S' => 'SIM')),
                'habilitarMultiplasLocacoes' => array('rotulo' => 'Habilitar multiplas locações no produto', 'tipo' => 'escolha', 'opcoes' => array('S' => 'SIM', 'N' => 'NÃO')),
                'gravarCodProdAoCadastrar' => array('rotulo' => 'Gravar código ao cadastrar novo produto', 'tipo' => 'escolha', 'opcoes' => array('S' => 'SIM', 'N' => 'NÃO')),
                'desativarHistoricoPrecos' => array('rotulo' => 'Desativar histórico de preços', 'tipo' => 'escolha', 'opcoes' => array('S' => 'SIM', 'N' => 'NÃO')),
                'curvaABCprodutos' => array('rotulo' => 'Porcentagens curva ABC', 'tipo' => 'texto'),
                'mostrarBotaoIncluirHistoricoProduto' => array('rotulo' => 'Mostrar botão incluir no histórico do produto', 'tipo' => 'escolha', 'opcoes' => array('S' => 'SIM', 'N' => 'NÃO')),
                'diasAntecedenciaNotificarValidadeProduto' => array('rotulo' => 'Dias com antencedência para notificar vencimento do produto', 'tipo' => 'texto'),
                'calculadoraQtdNavegaTab' => array('rotulo' => 'Calculadora de qtd navegação por Tab', 'tipo' => 'escolha', 'opcoes' => array('S' => 'SIM', 'N' => 'NÃO')),
                'calculaEstoqueMinimoMaximoProduto' => array('rotulo' => 'Quantidade do estoque mínimo e máximo calculado pelo sistema', 'tipo' => 'escolha', 'opcoes' => array('N' => 'NÃO', 'S' => 'SIM')),
            )),
            'custos' => array('rotulo' => 'Custos', 'chaves' => array(
                'inserirTabelaFornecedorPadrao' => array('rotulo' => 'Inserir tabela fornecedor padrão', 'tipo' => 'texto'),
                'tipoCusto' => array('rotulo' => 'Definição do custo', 'tipo' => 'escolha', 'opcoes' => array('E' => 'De acordo com o estoque', 'D' => 'Custo mais recente')),
                'custoMaisRecenteUtilizado' => array('rotulo' => 'Custo mais recente utilizado', 'tipo' => 'escolha', 'opcoes' => array('M' => 'Médio', 'U' => 'Última compra')),
                'custoPrincipal' => array('rotulo' => 'Custo utilizado com estoque positivo', 'tipo' => 'escolha', 'opcoes' => array('' => 'Zerar', 'M' => 'Médio', 'U' => 'Última compra', 'T' => 'Tabela')),
                'prazoCustoPrincipal' => array('rotulo' => 'Prazo validade custo (principal)', 'tipo' => 'texto'),
                'custoSecundario' => array('rotulo' => 'Custo utilizado com estoque menor igual a zero', 'tipo' => 'escolha', 'opcoes' => array('' => 'Zerar', 'M' => 'Médio', 'U' => 'Última compra', 'T' => 'Tabela')),
                'prazoCustoSecundario' => array('rotulo' => 'Prazo validade custo (secundário)', 'tipo' => 'texto'),
                'custoZerado' => array('rotulo' => 'Custo utilizado quando o custo estiver zero', 'tipo' => 'escolha', 'opcoes' => array('' => 'Zerar', 'M' => 'Médio', 'U' => 'Última compra', 'T' => 'Tabela')),
            )),
            'clientesForn' => array('rotulo' => 'Clientes e fornecedores', 'chaves' => array(
                'AbrirEdicaoClienteAposInsercao' => array('rotulo' => 'Abrir cadastro cliente após incluir', 'tipo' => 'escolha', 'opcoes' => self::SIM_NAO),
                'incluirContatoAposInsercao' => array('rotulo' => 'Incluir contato após realizar inclusão', 'tipo' => 'escolha', 'opcoes' => self::SIM_NAO),
                'diasMaxClientePreCadastro' => array('rotulo' => 'Prazo cliente em pré cadastro', 'tipo' => 'texto'),
                'validarCPFCNPJPreCadastro' => array('rotulo' => 'Validar CPF/CNPJ no pré cadastro', 'tipo' => 'escolha', 'opcoes' => self::SIM_NAO),
                'validarCadastroClienteCnpjCpfDuplidade' => array('rotulo' => 'Validar CPF/CNPJ em duplicidade', 'tipo' => 'escolha', 'opcoes' => self::SIM_NAO),
                'curvaABCclientes' => array('rotulo' => 'Porcentagens curva ABC', 'tipo' => 'texto'),
                'mesesProcessarClasseCliente' => array('rotulo' => 'Meses processa classe cliente', 'tipo' => 'texto'),
                'diasConsiderarAtraso' => array('rotulo' => 'Qtd dias considerar título como atraso classe cliente', 'tipo' => 'texto'),
                'mediaVendaMesClienteClasseA' => array('rotulo' => 'Média mês (classe A)', 'tipo' => 'valor'),
                'mediaVendaMesClienteClasseB' => array('rotulo' => 'Média mês (classe B)', 'tipo' => 'valor'),
                'mediaVendaMesClienteClasseC' => array('rotulo' => 'Média mês (classe C)', 'tipo' => 'valor'),
                'mediaVendaMesClienteClasseD' => array('rotulo' => 'Média mês (classe D)', 'tipo' => 'valor'),
                'ticketMedioClienteClasseA' => array('rotulo' => 'Ticket médio (classe A)', 'tipo' => 'valor'),
                'ticketMedioClienteClasseB' => array('rotulo' => 'Ticket médio (classe B)', 'tipo' => 'valor'),
                'ticketMedioClienteClasseC' => array('rotulo' => 'Ticket médio (classe C)', 'tipo' => 'valor'),
                'ticketMedioClienteClasseD' => array('rotulo' => 'Ticket médio (classe D)', 'tipo' => 'valor'),
                'diasAtrasoPgtoClienteClasseA' => array('rotulo' => 'Maior atraso dias (classe A)', 'tipo' => 'texto'),
                'diasAtrasoPgtoClienteClasseB' => array('rotulo' => 'Maior atraso dias (classe B)', 'tipo' => 'texto'),
                'diasAtrasoPgtoClienteClasseC' => array('rotulo' => 'Maior atraso dias (classe C)', 'tipo' => 'texto'),
                'diasAtrasoPgtoClienteClasseD' => array('rotulo' => 'Maior atraso dias (classe D)', 'tipo' => 'texto'),
                'mesesCadastroClienteClasseA' => array('rotulo' => 'Meses cadastrado (classe A)', 'tipo' => 'texto'),
                'mesesCadastroClienteClasseB' => array('rotulo' => 'Meses cadastrado (classe B)', 'tipo' => 'texto'),
                'mesesCadastroClienteClasseC' => array('rotulo' => 'Meses cadastrado (classe C)', 'tipo' => 'texto'),
                'mesesCadastroClienteClasseD' => array('rotulo' => 'Meses cadastrado (classe D)', 'tipo' => 'texto'),
                'prazoVendaClienteClasseA' => array('rotulo' => 'Intervalo  vendas dias (classe A)', 'tipo' => 'texto'),
                'prazoVendaClienteClasseB' => array('rotulo' => 'Intervalo  vendas dias (classe B)', 'tipo' => 'texto'),
                'prazoVendaClienteClasseC' => array('rotulo' => 'Intervalo  vendas dias (classe C)', 'tipo' => 'texto'),
                'prazoVendaClienteClasseD' => array('rotulo' => 'Intervalo  vendas dias (classe D)', 'tipo' => 'texto'),
                'percentualAtrasoClienteClasseA' => array('rotulo' => 'Perc. de atrasos (classe A)', 'tipo' => 'texto'),
                'percentualAtrasoClienteClasseB' => array('rotulo' => 'Perc. de atrasos (classe B)', 'tipo' => 'texto'),
                'percentualAtrasoClienteClasseC' => array('rotulo' => 'Perc. de atrasos (classe C)', 'tipo' => 'texto'),
                'percentualAtrasoClienteClasseD' => array('rotulo' => 'Perc. de atrasos (classe D)', 'tipo' => 'texto'),
                'permiteTransportarDiferentesUF' => array('rotulo' => 'Faturar em UF de entrega diferente da do faturamento?', 'tipo' => 'escolha', 'opcoes' => self::SIM_NAO),
                'qtdTitulosAtrasoValidarMaiorAtrasoClasseA' => array('rotulo' => 'Qtd títulos Maior Atraso (classe A)', 'tipo' => 'texto'),
                'qtdTitulosAtrasoValidarMaiorAtrasoClasseB' => array('rotulo' => 'Qtd títulos Maior Atraso (classe B)', 'tipo' => 'texto'),
                'qtdTitulosAtrasoValidarMaiorAtrasoClasseC' => array('rotulo' => 'Qtd títulos Maior Atraso (classe C)', 'tipo' => 'texto'),
                'qtdTitulosAtrasoValidarMaiorAtrasoClasseD' => array('rotulo' => 'Qtd títulos Maior Atraso (classe D)', 'tipo' => 'texto'),
                'separarClientePorEmpresa' => array('rotulo' => 'Separar clientes por empresa', 'tipo' => 'escolha', 'opcoes' => self::SIM_NAO),
            )),
        )),
    );
}
