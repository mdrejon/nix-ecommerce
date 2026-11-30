<?php

namespace App\Services\Notifications;

class TemplateRenderer
{
    /**
     * Replace {{ variable }} placeholders strictly from the allow-listed keys (no Blade eval).
     *
     * @param  array<string, mixed>  $data
     * @param  list<string>  $allowedVariables
     */
    public function render(string $template, array $data, array $allowedVariables, bool $escapeHtml = true): string
    {
        $normalized = [];
        foreach ($allowedVariables as $key) {
            $raw = $data[$key] ?? '';
            $scalar = is_scalar($raw) ? (string) $raw : '';
            $normalized[$key] = $escapeHtml ? e($scalar) : str_replace(["\r", "\n"], ' ', $scalar);
        }

        return (string) preg_replace_callback(
            '/\{\{\s*([a-zA-Z0-9_]+)\s*\}\}/',
            static function (array $matches) use ($normalized): string {
                $key = $matches[1];

                return array_key_exists($key, $normalized) ? $normalized[$key] : '';
            },
            $template,
        );
    }
}
