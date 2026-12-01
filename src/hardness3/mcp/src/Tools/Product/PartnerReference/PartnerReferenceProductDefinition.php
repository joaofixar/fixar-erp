<?php

declare(strict_types=1);

namespace HardnessMcp\Tools\Product\PartnerReference;

use HardnessMcp\Tools\ToolDefinition;

final class PartnerReferenceProductDefinition
{
    public function toToolDefinition(): ToolDefinition
    {
        return new ToolDefinition('hardness.product.get_by_partner_reference', 'Locates products only by the exact D083 reference code of a confirmed customer or supplier. When a document has two or more external codes, call this Tool once with reference_codes containing every code; do not call product.search and do not call this Tool once per item. It never searches descriptions, internal codes, barcodes, or other identifiers.', [
            'type' => 'object',
            'properties' => [
                'partner_code' => ['type' => 'integer', 'minimum' => 1],
                'role' => ['type' => 'string', 'enum' => ['customer', 'supplier']],
                'reference_code' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 30],
                'reference_codes' => ['type' => 'array', 'minItems' => 1, 'maxItems' => 100, 'items' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 30]],
            ],
            'required' => ['partner_code', 'role'],
            'additionalProperties' => false,
        ], ['product:partner-reference:lookup']);
    }
}
