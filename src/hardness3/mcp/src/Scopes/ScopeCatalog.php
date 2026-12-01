<?php

declare(strict_types=1);

namespace HardnessMcp\Scopes;

use HardnessMcp\Capabilities\CapabilitySet;
use RuntimeException;

/** Server-side catalogue: only scopes backed by an existing MCP Tool belong here. */
final class ScopeCatalog
{
    private CapabilitySet $capabilities;

    public function __construct(?CapabilitySet $capabilities = null)
    {
        // A catalogue without a resolved tenant must fail closed for future
        // capability-gated scopes, while preserving every unconditional scope.
        $this->capabilities = $capabilities ?? CapabilitySet::empty();
    }

    /** @return array<int,array{id:string,name:string,description:string,tools:array<int,string>,active:bool}> */
    public function all(): array
    {
        $scopes = [[
            'id' => 'legacy_reports:read',
            'group' => 'Relatórios', 'subgroup' => 'API legada', 'order' => 34,
            'name' => 'Consultar relatórios legados',
            'description' => 'Permite consultar todos os relatórios da API GET disponíveis nesta instalação, incluindo AppApis personalizadas cadastradas para o cliente.',
            'tools' => ['hardness.legacy_reports.list', 'hardness.legacy_reports.get'], 'active' => true,
        ], [
            'id' => 'company:read',
            'group' => 'Empresa',
            'subgroup' => 'Dados básicos',
            'order' => 10,
            'name' => 'Consultar dados da empresa',
            'description' => 'Permite consultar os dados básicos da empresa vinculada à conexão MCP.',
            'tools' => ['hardness.company.get_current', 'hardness.system.context_pilot'],
            'active' => true,
        ], [
            'id' => 'product:prices:history',
            'group' => 'Produtos', 'subgroup' => 'Preços', 'order' => 24,
            'name' => 'Consultar histórico de preços e Custo Manual',
            'description' => 'Permite consultar os lotes de atualização e reversão dos preços 1 a 5 e do Custo Manual da empresa.',
            'tools' => ['hardness.product.prices.history'], 'active' => true,
        ], [
            'id' => 'product:prices:export',
            'group' => 'Produtos', 'subgroup' => 'Preços', 'order' => 26,
            'name' => 'Exportar relatório de preços e Custo Manual',
            'description' => 'Gera planilhas XLSX de conferência a partir do histórico de alterações dos preços 1 a 5 e do Custo Manual.',
            'tools' => ['hardness.product.prices.export'], 'active' => true,
        ], [
            'id' => 'product:prices:reverse',
            'group' => 'Produtos', 'subgroup' => 'Preços', 'order' => 25,
            'name' => 'Reverter atualização aprovada de preços e Custo Manual',
            'description' => 'Prepara e aplica a reversão dos preços 1 a 5 e do Custo Manual de um lote anterior, após aprovação explícita.',
            'tools' => ['hardness.product.prices.reversal_prepare','hardness.product.prices.reversal_apply'], 'active' => true,
        ], [
            'id' => 'partner:search',
            'group' => 'Clientes e fornecedores',
            'subgroup' => 'Dados básicos',
            'order' => 15,
            'name' => 'Pesquisar clientes e fornecedores',
            'description' => 'Permite pesquisar, desambiguar e consultar os dados cadastrais básicos de parceiros selecionados. Indicada para uso interno, como funcionários utilizando assistentes de IA.',
            'tools' => ['hardness.partner.search', 'hardness.partner.get'],
            'active' => true,
        ], [
            'id' => 'partner:lookup',
            'group' => 'Clientes e fornecedores',
            'subgroup' => 'Dados básicos',
            'order' => 16,
            'name' => 'Localizar parceiro por CPF/CNPJ conhecido',
            'description' => 'Localiza somente pelo CPF/CNPJ informado, sem permitir pesquisa por nome ou descoberta de outros cadastros. Indicada para integrações e atendimentos externos, como WhatsApp, quando o cliente informa o próprio documento.',
            'tools' => ['hardness.partner.get_by_document'],
            'active' => true,
        ], [
            'id' => 'product:prices:apply',
            'group' => 'Produtos', 'subgroup' => 'Preços', 'order' => 23,
            'name' => 'Aplicar atualização aprovada de preços e Custo Manual',
            'description' => 'Atualiza os preços 1 a 5 e o Custo Manual selecionados em um lote previamente preparado e aprovado, com histórico e controle de conflitos.',
            'tools' => ['hardness.product.prices.apply'], 'active' => true,
        ], [
            'id' => 'product:prices:prepare',
            'group' => 'Produtos', 'subgroup' => 'Preços', 'order' => 22,
            'name' => 'Preparar atualização de preços e Custo Manual',
            'description' => 'Consulta os preços 1 a 5 e o Custo Manual e grava uma prévia de atualização, sem alterar os valores do cadastro.',
            'tools' => ['hardness.product.prices.prepare'], 'active' => true,
        ], [
            'id' => 'product:read',
            'group' => 'Produtos',
            'subgroup' => 'Dados básicos',
            'order' => 20,
            'name' => 'Consultar produtos',
            'description' => 'Permite pesquisar os produtos vinculados à empresa da conexão MCP.',
            'tools' => ['hardness.product.search'],
            'active' => true,
        ], [
            'id' => 'product:partner-reference:lookup',
            'group' => 'Produtos',
            'subgroup' => 'Referências de parceiros',
            'order' => 21,
            'name' => 'Localizar produto por referência de parceiro',
            'description' => 'Localiza produtos pelo código de referência utilizado por um cliente ou fornecedor específico. Use quando o código informado pertence ao parceiro, e não ao cadastro interno do produto no ERP.',
            'tools' => ['hardness.product.get_by_partner_reference'],
            'active' => true,
        ], [
            'id' => 'quote:read',
            'group' => 'Orçamentos',
            'subgroup' => 'Consultas',
            'order' => 30,
            'name' => 'Consultar orçamentos',
            'description' => 'Permite pesquisar orçamentos e consultar os detalhes de um orçamento selecionado.',
            'tools' => ['hardness.quote.search', 'hardness.quote.get_by_id'],
            'active' => true,
        ], [
            'id' => 'quote:report:read',
            'group' => 'Relatórios',
            'subgroup' => 'Orçamentos',
            'order' => 35,
            'name' => 'Consultar relatórios de orçamentos',
            'description' => 'Permite consultar orçamentos individuais e também totais, gráficos e rankings de valores orçados, com análises históricas de até 5 anos.',
            'tools' => ['hardness.quote.summary'],
            'active' => true,
        ], [
            'id' => 'quote:item-report:read',
            'group' => 'Relatórios', 'subgroup' => 'Itens de orçamentos', 'order' => 35,
            'name' => 'Consultar relatórios de itens de orçamentos',
            'description' => 'Permite consultar ranking de produtos orçados, quantidade, preço líquido, custo, lucro e margem por período.',
            'tools' => ['hardness.quote.item_summary'], 'active' => true,
        ], [
            'id' => 'sales:read',
            'group' => 'Relatórios',
            'subgroup' => 'Vendas',
            'order' => 36,
            'name' => 'Consultar vendas faturadas por NF-e',
            'description' => 'Permite consultar NF-e individuais e também totais e gráficos de vendas faturadas, com análises históricas de até 5 anos.',
            'tools' => ['hardness.sales.summary'],
            'active' => true,
        ], [
            'id' => 'sales:item-report:read',
            'group' => 'Relatórios', 'subgroup' => 'Itens de notas fiscais', 'order' => 36,
            'name' => 'Consultar relatórios de itens faturados',
            'description' => 'Permite consultar ranking de produtos faturados, quantidade, preço líquido, custo, lucro e margem por período.',
            'tools' => ['hardness.sales.item_summary'], 'active' => true,
        ], [
            'id' => 'order:report:read',
            'group' => 'Relatórios',
            'subgroup' => 'Pedidos',
            'order' => 37,
            'name' => 'Consultar relatórios de pedidos',
            'description' => 'Permite consultar pedidos individuais e também totais, gráficos e rankings, com análises históricas de até 5 anos.',
            'tools' => ['hardness.order.summary'],
            'active' => true,
        ], [
            'id' => 'order:item-report:read',
            'group' => 'Relatórios', 'subgroup' => 'Itens de pedidos', 'order' => 37,
            'name' => 'Consultar relatórios de itens de pedidos',
            'description' => 'Permite consultar ranking de produtos pedidos, quantidade, preço líquido, custo, lucro e margem por período.',
            'tools' => ['hardness.order.item_summary'], 'active' => true,
        ], [
            'id' => 'product:conversion-report:read',
            'group' => 'Relatórios', 'subgroup' => 'Funil de produtos', 'order' => 38,
            'name' => 'Consultar funil de conversão por produto',
            'description' => 'Permite acompanhar a conversão de quantidades entre orçamento, pedido e nota fiscal, com receita, custo, lucro e margem faturados.',
            'tools' => ['hardness.product.conversion_summary'], 'active' => true,
        ], [
            'id' => 'commercial:opportunities:read',
            'group' => 'Relatórios', 'subgroup' => 'Oportunidades comerciais', 'order' => 39,
            'name' => 'Consultar oportunidades comerciais',
            'description' => 'Permite listar orçamentos sem conversão em pedido e pedidos sem faturamento, priorizados por valor pendente e tempo em aberto.',
            'tools' => ['hardness.commercial.opportunities'], 'active' => true,
        ], [
            'id' => 'finance:receivables:read',
            'group' => 'Relatórios', 'subgroup' => 'Financeiro', 'order' => 40,
            'name' => 'Consultar contas a receber',
            'description' => 'Permite consultar totais, vencimentos, situação, clientes, portadores e origem de contas a receber.',
            'tools' => ['hardness.finance.receivables_summary', 'hardness.finance.cash_flow_summary'], 'active' => true,
        ], [
            'id' => 'finance:payables:read',
            'group' => 'Relatórios', 'subgroup' => 'Financeiro', 'order' => 41,
            'name' => 'Consultar contas a pagar',
            'description' => 'Permite consultar totais, vencimentos, situação, fornecedores, portadores e origem de contas a pagar.',
            'tools' => ['hardness.finance.payables_summary', 'hardness.finance.cash_flow_summary'], 'active' => true,
        ], [
            'id' => 'logistics.load:read',
            'group' => 'Relatórios', 'subgroup' => 'Cargas', 'order' => 42,
            'name' => 'Consultar cargas e expedição',
            'description' => 'Permite consultar cargas e expedição da empresa vinculada: status, previsão, pedidos, clientes, destinos, regiões, notas fiscais, motorista, transportadora, veículo, fotos anexadas e indicadores de frete. Não altera dados logísticos.',
            'tools' => ['hardness.logistics.load.summary', 'hardness.logistics.load.list', 'hardness.logistics.load.get_by_id'],
            'capability' => 'logistics.loads', 'active' => true,
        ], [
            'id' => 'inecel.certificate:read',
            'group' => 'Certificados', 'subgroup' => 'Rastreabilidade de matéria-prima', 'order' => 43,
            'name' => 'Rastrear e ler certificado por NF de saída',
            'description' => 'Localiza a OP, o consumo de matéria-prima, a NF de entrada e o documento de certificado vinculado ao lote, incluindo a leitura do texto do PDF. Disponível somente na instalação Inecel autorizada.',
            'tools' => ['hardness.inecel.certificate.trace', 'hardness.inecel.certificate.read'],
            'capability' => 'customer.inecel.certificate_trace', 'active' => true,
        ], [
            'id' => 'quote:write',
            'group' => 'Orçamentos',
            'subgroup' => 'Criação',
            'order' => 40,
            'name' => 'Criar orçamentos',
            'description' => 'Permite criar um orçamento básico para a empresa vinculada à conexão MCP.',
            'tools' => ['hardness.quote.create', 'hardness.quote.generate_pdf_link'],
            'active' => true,
        ], [
            'id' => 'purchase_quote:write',
            'group' => 'Compras', 'subgroup' => 'Cotações', 'order' => 33,
            'name' => 'Criar cotações de compra',
            'description' => 'Permite registrar uma cotação de compra com itens informados na conversa ou extraídos de PDF, Excel ou foto. Aceita o código interno do produto ou o código do fornecedor; neste caso, confere a referência cadastrada para o fornecedor. Calcula os impostos, totaliza os valores e permite gerar o PDF da cotação.',
            'tools' => ['hardness.purchase_quote.create', 'hardness.purchase_quote.generate_pdf_link'],
            'active' => true,
        ], [
            'id' => 'purchase_order:write',
            'group' => 'Compras', 'subgroup' => 'Ordens de compra', 'order' => 34,
            'name' => 'Criar ordens de compra',
            'description' => 'Permite registrar uma ordem de compra com itens informados na conversa ou extraídos de PDF, Excel ou foto. Aceita o código interno do produto ou o código do fornecedor; neste caso, confere a referência cadastrada para o fornecedor. Calcula impostos e totaliza os valores.',
            'tools' => ['hardness.purchase_order.create'],
            'active' => true,
        ], [
            'id' => 'purchase_invoice:read',
            'group' => 'Compras', 'subgroup' => 'Notas fiscais de entrada', 'order' => 35,
            'name' => 'Consultar notas fiscais de entrada',
            'description' => 'Permite consultar notas fiscais de entrada, suas datas e etapas de compras, estoque e financeiro, itens com custos e referências, ordens de compra vinculadas e títulos a pagar. Também permite gerar o link da DANFE quando o XML recebido estiver disponível.',
            'tools' => ['hardness.purchase_invoice.search', 'hardness.purchase_invoice.get', 'hardness.purchase_invoice.generate_danfe_link'],
            'active' => true,
        ], [
            'id' => 'quote:item:add',
            'group' => 'Orçamentos', 'subgroup' => 'Itens', 'order' => 41,
            'name' => 'Incluir itens de orçamento',
            'description' => 'Permite incluir uma lista de produtos em um único orçamento pendente escolhido explicitamente.',
            'tools' => ['hardness.quote_item.add'], 'active' => true,
        ], [
            'id' => 'quote:item:update',
            'group' => 'Orçamentos', 'subgroup' => 'Itens', 'order' => 42,
            'name' => 'Alterar item de orçamento',
            'description' => 'Permite alterar somente campos controlados de um item de orçamento pendente.',
            'tools' => ['hardness.quote_item.update'], 'active' => true,
        ], [
            'id' => 'quote:item:delete',
            'group' => 'Orçamentos', 'subgroup' => 'Itens', 'order' => 43,
            'name' => 'Excluir item de orçamento',
            'description' => 'Permite excluir um único item de orçamento pendente.',
            'tools' => ['hardness.quote_item.delete'], 'active' => true,
        ], [
            'id' => 'ide_smt:quote:order:generate',
            'group' => 'Orçamentos', 'subgroup' => 'Geração de pedidos', 'order' => 44,
            'name' => 'Gerar pedido: PDV, Expedição, Caderneta Balcão ou Caderneta Expedição',
            'description' => 'Permite transformar um orçamento em pedido escolhendo um dos quatro destinos. O recurso também depende da configuração global da empresa.',
            'tools' => ['hardness.ide_smt.quote.generate_order_by_destination'], 'active' => true,
        ]];
        return array_values(array_filter($scopes, function (array $scope): bool {
            $capability = $scope['capability'] ?? null;
            return $capability === null || (is_string($capability) && $this->capabilities->has($capability));
        }));
    }

    /** @param mixed $scopes @return string[] */
    public function normalize($scopes): array
    {
        if (!is_array($scopes) || ($scopes !== [] && array_keys($scopes) !== range(0, count($scopes) - 1))) {
            throw new RuntimeException('Invalid scopes payload.');
        }
        $available = [];
        foreach ($this->all() as $scope) { if ($scope['active']) { $available[$scope['id']] = true; } }
        $normalized = [];
        foreach ($scopes as $scope) {
            if (!is_string($scope) || !isset($available[$scope])) { throw new RuntimeException('Unknown MCP scope.'); }
            $normalized[$scope] = true;
        }
        $result = array_keys($normalized);
        sort($result, SORT_STRING);
        return $result;
    }

    /** @param string[] $scopes */
    public function requiresErpActor(array $scopes): bool
    {
        return array_intersect($scopes, ['quote:write', 'quote:item:add', 'quote:item:update', 'quote:item:delete', 'ide_smt:quote:order:generate', 'product:prices:prepare', 'product:prices:apply', 'product:prices:reverse', 'product:prices:export']) !== [];
    }
}
