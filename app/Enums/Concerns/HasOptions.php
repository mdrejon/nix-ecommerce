<?php

namespace App\Enums\Concerns;

trait HasOptions
{
    /**
     * Return enum cases formatted for UI select inputs and status badges.
     *
     * @return array<int, array{value: string, label: string, color: string}>
     */
    public static function options(): array
    {
        return array_map(
            static fn (self $case): array => [
                'value' => $case->value,
                'label' => $case->label(),
                'color' => $case->color(),
            ],
            self::cases(),
        );
    }
}
