<?php

declare(strict_types=1);

namespace HardnessMcp\Tools\Product\Search;

use HardnessMcp\Tools\ToolDefinition;

final class ProductSearchDefinition
{
    public function toToolDefinition(): ToolDefinition
    {
        return new ToolDefinition('hardness.product.search', 'Searches active products linked to the company bound to this MCP connection. Use it only for a verified ERP internal code or when the user asks to select candidates by description. Never use it for a customer or supplier reference from a document; use hardness.product.get_by_partner_reference instead. The returned id is the internal identifier used as product_id.', [
            'type' => 'object',
            'properties' => ['query' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 100], 'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 50]],
            'required' => ['query'],
            'additionalProperties' => false,
        ], ['product:read']);
    }
}
