<?php

declare(strict_types=1);

namespace Pouya1364\DePlz;

final readonly class PLZLookupResult
{
    public function __construct(
        public string $plz,
        public bool $valid,
        public ?GermanState $state = null,
        public ?int $zone = null,
        public ?Confidence $confidence = null,
    ) {}

    /** @return array{plz: string, valid: bool, state: ?string, zone: ?int, confidence: ?string} */
    public function toArray(): array
    {
        return [
            'plz' => $this->plz,
            'valid' => $this->valid,
            'state' => $this->state?->value,
            'zone' => $this->zone,
            'confidence' => $this->confidence?->value,
        ];
    }
}
