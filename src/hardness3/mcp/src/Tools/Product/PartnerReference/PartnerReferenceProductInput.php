<?php

declare(strict_types=1);

namespace HardnessMcp\Tools\Product\PartnerReference;

final class PartnerReferenceProductInput
{
    private int $partnerCode;
    private string $role;
    /** @var string[] */
    private array $referenceCodes;

    /** @param array<string,mixed> $arguments */
    public static function fromArguments(array $arguments): self
    {
        $input = new self();
        $input->partnerCode = (int) $arguments['partner_code'];
        $input->role = (string) $arguments['role'];
        $hasOne = isset($arguments['reference_code']);
        $hasMany = isset($arguments['reference_codes']);
        if ($hasOne === $hasMany) { throw new \InvalidArgumentException('Provide one reference input.'); }
        if ($hasOne) {
            $input->referenceCodes = [trim((string) $arguments['reference_code'])];
        } else {
            $input->referenceCodes = array_values(array_unique(array_map(static function ($code): string { return trim((string) $code); }, (array) $arguments['reference_codes']), SORT_STRING));
        }
        if ($input->referenceCodes === [] || in_array('', $input->referenceCodes, true)) { throw new \InvalidArgumentException('Reference code is required.'); }
        return $input;
    }

    public function getPartnerCode(): int { return $this->partnerCode; }
    public function getRole(): string { return $this->role; }
    public function getReferenceCode(): string { return $this->referenceCodes[0]; }
    /** @return string[] */
    public function getReferenceCodes(): array { return $this->referenceCodes; }
    public function isBatch(): bool { return count($this->referenceCodes) > 1; }
}
