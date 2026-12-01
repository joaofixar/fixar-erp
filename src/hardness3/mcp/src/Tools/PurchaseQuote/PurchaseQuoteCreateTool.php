<?php

declare(strict_types=1);

namespace HardnessMcp\Tools\PurchaseQuote;

use HardnessMcp\Context\ExecutionContext;
use HardnessMcp\Tools\Presentation\ToolResultPresenter;
use HardnessMcp\Tools\ToolDefinition;
use HardnessMcp\Tools\ToolExecutionResult;
use HardnessMcp\Tools\ToolInterface;
use Throwable;

final class PurchaseQuoteCreateTool implements ToolInterface
{
    private PurchaseQuoteCreateGatewayInterface $gateway;
    private ToolResultPresenter $presenter;

    public function __construct(PurchaseQuoteCreateGatewayInterface $gateway, ?ToolResultPresenter $presenter = null)
    {
        $this->gateway = $gateway; $this->presenter = $presenter ?? new ToolResultPresenter();
    }

    public function getDefinition(): ToolDefinition
    {
        return new ToolDefinition('hardness.purchase_quote.create', 'Registra uma cotação de compra após a confirmação explícita do usuário. Os itens podem ter sido informados na conversa ou extraídos de PDF, Excel ou foto. Use somente depois de confirmar o fornecedor e os produtos. O código interno identifica diretamente o produto cadastrado na empresa. Quando houver código do fornecedor, envie-o como texto para preservar zeros à esquerda: o sistema confere esse código na referência cadastrada para o fornecedor e aceita somente vínculos exatos. Aplica os cálculos da cotação e não altera os códigos cadastrados.', [
            'type' => 'object',
            'properties' => [
                'supplier_id' => ['type' => 'integer', 'minimum' => 1],
                'items' => ['type' => 'array', 'minItems' => 1, 'maxItems' => 100, 'items' => [
                    'type' => 'object', 'properties' => [
                        'product_id' => ['type' => 'integer', 'minimum' => 1],
                        'quantity' => ['type' => 'number', 'exclusiveMinimum' => 0],
                        'unit_price' => ['type' => 'number', 'minimum' => 0],
                        'source_code' => ['type' => 'string', 'maxLength' => 255],
                        'supplier_code' => ['type' => 'string', 'maxLength' => 255],
                        'reference_code' => ['type' => 'string', 'maxLength' => 255],
                        'price' => ['type' => 'number', 'minimum' => 0],
                        'internal_code' => ['type' => 'string', 'maxLength' => 255],
                    ], 'required' => ['product_id', 'quantity'], 'additionalProperties' => false,
                ]],
            ], 'required' => ['supplier_id', 'items'], 'additionalProperties' => false,
        ], ['purchase_quote:write'], true);
    }

    public function execute(array $arguments, ExecutionContext $context): ToolExecutionResult
    {
        try {
            $arguments = $this->normalizeArguments($arguments);
            $result = $this->gateway->create($arguments, $context);
        } catch (Throwable $exception) {
            $code = preg_match('/\A[a-z0-9_]+(?::[0-9]+)?\z/', $exception->getMessage()) ? $exception->getMessage() : 'purchase_quote_creation_failed';
            $messages=['supplier_quote_not_allowed'=>'O cadastro não permite cotações de compra.'];
            return $this->presenter->functionalError('purchase_quote_creation_failed', $messages[$code]??'A cotação não foi criada. Revise fornecedor, produtos, vínculo do código externo e disponibilidade na empresa.', 'tools_call_purchase_quote_create_failed', [], $code);
        }
        if (($result['success'] ?? false) !== true || (int) ($result['quote_id'] ?? 0) <= 0) {
            return $this->presenter->functionalError('purchase_quote_creation_failed', 'A cotação não foi criada.', 'tools_call_purchase_quote_create_failed');
        }
        $safe = ['success' => true, 'quote_id' => (int) $result['quote_id'], 'supplier_id' => (int) $arguments['supplier_id'], 'items_count' => (int) $result['items_count'], 'product_total' => (float) ($result['product_total'] ?? 0), 'ipi_total' => (float) ($result['ipi_total'] ?? 0), 'total_amount' => (float) ($result['total_amount'] ?? 0), 'status' => 'created'];
        return $this->presenter->record($safe, 'Cotação de compra criada', [
            ['path' => 'quote_id', 'label' => 'Cotação'], ['path' => 'supplier_id', 'label' => 'Fornecedor'],
            ['path' => 'items_count', 'label' => 'Itens'], ['path' => 'product_total', 'label' => 'Produtos', 'format' => 'money'], ['path' => 'ipi_total', 'label' => 'IPI', 'format' => 'money'], ['path' => 'total_amount', 'label' => 'Total ERP', 'format' => 'money'], ['path' => 'status', 'label' => 'Status'],
        ]);
    }

    /** @param array<string,mixed> $arguments @return array<string,mixed> */
    private function normalizeArguments(array $arguments): array
    {
        foreach ($arguments['items'] as $index => $item) {
            $codes = [];
            foreach (['source_code', 'supplier_code', 'reference_code'] as $field) {
                if (isset($item[$field]) && $item[$field] !== '') { $codes[] = (string) $item[$field]; }
            }
            if (count(array_unique($codes, SORT_STRING)) > 1) { throw new \RuntimeException('purchase_quote_item_invalid:' . ($index + 1)); }
            if ($codes !== []) { $item['source_code'] = $codes[0]; }
            unset($item['supplier_code'], $item['reference_code']);
            if (array_key_exists('price', $item)) {
                if (isset($item['unit_price']) && (float) $item['unit_price'] !== (float) $item['price']) { throw new \RuntimeException('purchase_quote_item_invalid:' . ($index + 1)); }
                $item['unit_price'] = $item['price'];
                unset($item['price']);
            }
            $arguments['items'][$index] = $item;
        }
        return $arguments;
    }
}
