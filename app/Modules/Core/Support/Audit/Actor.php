<?php

namespace App\Modules\Core\Support\Audit;

/**
 * A §5.2: audit actor — user/admin/system/guest.
 */
final class Actor
{
    public function __construct(
        public readonly string $type,
        public readonly ?int $id = null,
    ) {}

    public static function user(int $id): self
    {
        return new self('user', $id);
    }

    public static function admin(int $id): self
    {
        return new self('admin', $id);
    }

    public static function system(): self
    {
        return new self('system');
    }

    public static function guest(): self
    {
        return new self('guest');
    }

    /** @return array{type: string, id: int|null} */
    public function toArray(): array
    {
        return ['type' => $this->type, 'id' => $this->id];
    }
}
