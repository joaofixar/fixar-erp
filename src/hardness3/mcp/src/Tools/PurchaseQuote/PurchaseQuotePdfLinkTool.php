<?php

declare(strict_types=1);

namespace HardnessMcp\Tools\PurchaseQuote;

use HardnessMcp\Context\ExecutionContext;
use HardnessMcp\Tools\Presentation\ToolResultPresenter;
use HardnessMcp\Tools\ToolDefinition;
use HardnessMcp\Tools\ToolExecutionResult;
use HardnessMcp\Tools\ToolInterface;

final class PurchaseQuotePdfLinkTool implements ToolInterface
{
    private PurchaseQuoteRepositoryInterface $repository;
    private PurchaseQuotePdfGatewayInterface $gateway;
    private ToolResultPresenter $presenter;

    public function __construct(PurchaseQuoteRepositoryInterface $repository, PurchaseQuotePdfGatewayInterface $gateway, ?ToolResultPresenter $presenter = null)
    {
        $this->repository = $repository;
        $this->gateway = $gateway;
        $this->presenter = $presenter ?? new ToolResultPresenter();
    }

    public function getDefinition(): ToolDefinition
    {
        return new ToolDefinition('hardness.purchase_quote.generate_pdf_link', 'Gera um link público compartilhável do PDF de uma cotação de compra da EST015. Use somente quando o usuário pedir o PDF ou seu link; não envia mensagens.', [
            'type' => 'object',
            'properties' => ['quote_id' => ['type' => 'integer', 'minimum' => 1]],
            'required' => ['quote_id'],
            'additionalProperties' => false,
        ], ['purchase_quote:write'], true);
    }

    public function execute(array $arguments, ExecutionContext $context): ToolExecutionResult
    {
        $quoteId = (int) ($arguments['quote_id'] ?? 0);
        try {
            if ($quoteId <= 0 || $this->repository->findById($context->getCompanyId(), $quoteId) === null) {
                return $this->presenter->functionalError('purchase_quote_not_found', 'A cotação solicitada não foi encontrada para a empresa vinculada.', 'tools_call_purchase_quote_pdf_not_found');
            }
            $result = $this->gateway->generate($quoteId, $context);
        } catch (\Throwable $exception) {
            return $this->presenter->functionalError('purchase_quote_pdf_generation_failed', 'Não foi possível gerar o PDF desta cotação agora. Tente novamente.', 'tools_call_purchase_quote_pdf_generation_failed');
        }
        $url = $result['pdf_url'] ?? '';
        if (!is_string($url) || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return $this->presenter->functionalError('purchase_quote_pdf_generation_failed', 'Não foi possível gerar o PDF desta cotação agora. Tente novamente.', 'tools_call_purchase_quote_pdf_generation_failed');
        }
        return $this->presenter->record(['quote_id' => $quoteId, 'pdf_url' => $url], 'Link do PDF da cotação gerado', [['path' => 'quote_id', 'label' => 'Cotação'], ['path' => 'pdf_url', 'label' => 'Link do PDF']]);
    }
}
