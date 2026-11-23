<?php

namespace App\Modules\Core\Support\Audit;

/**
 * A §5.2: audit subject — e.g. ['ad', 123].
 */
final class Subject
{
    public function __construct(
        public readonly string $type,
        public readonly ?int $id = null,
    ) {}

    public static function make(string $type, ?int $id = null): self
    {
        return new self($type, $id);
    }

    /** @return array{type: string, id: int|null} */
    public function toArray(): array
    {
        return ['type' => $this->type, 'id' => $this->id];
    }
}
