<?php

declare(strict_types=1);

namespace Lying\VoMapper;

/**
 * Base Vo class: extend it and annotate the subclass with #[Vo] to gain array / JSON conversion.
 *
 * Usage:
 *   $vo    = OrderOutput::from($payload);  // array or JSON string
 *   $array = $vo->to();
 *   $json  = $vo->toJson();
 *
 * Batch:
 *   $vos    = OrderOutput::fromMany($rows);
 *   $arrays = OrderOutput::toMany($vos);
 */
abstract class AbstractVo implements VoInterface
{
    public function __toString(): string
    {
        return $this->toJson();
    }

    /**
     * @param array<string, mixed>|string $payload
     */
    public static function from(array|string $payload): static
    {
        return VoMapper::from($payload, static::class);
    }

    /**
     * Batch: rows of arrays / JSON strings → list of VO objects (the plan is looked up only once).
     *
     * @param array<int, array<string, mixed>|string> $rows
     *
     * @return list<static>
     */
    public static function fromMany(array $rows): array
    {
        return VoMapper::fromMany($rows, static::class);
    }

    /**
     * Batch: list of VO objects → list of arrays (supports heterogeneous VOs; consecutive objects
     * of the same class share one plan lookup).
     *
     * @param array<int, object> $vos
     *
     * @return list<array<string, mixed>>
     */
    public static function toMany(array $vos): array
    {
        return VoMapper::toMany($vos);
    }

    /**
     * @return array<string, mixed>
     */
    public function to(): array
    {
        return VoMapper::to($this);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->to();
    }

    public function toJson(int $options = 0): string
    {
        return json_encode($this->jsonSerialize(), $options);
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
