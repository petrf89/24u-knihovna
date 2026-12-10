<?php

declare(strict_types=1);

namespace App\Presentation\Accessory;

use Latte\Extension;

final class LatteExtension extends Extension
{
    public function __construct(
        private readonly string $wwwDir,
    ) {
    }

    public function getFilters(): array
    {
        return [
            'paragraphs' => self::paragraphs(...),
        ];
    }

    public function getFunctions(): array
    {
        return [
            'asset' => $this->asset(...),
        ];
    }

    /**
     * @return list<string>
     */
    public static function paragraphs(?string $text): array
    {
        $paragraphs = preg_split('/\R{2,}/', trim((string) $text)) ?: [];

        return array_values(array_filter(array_map(trim(...), $paragraphs), static fn (string $p): bool => $p !== ''));
    }

    public function asset(string $path): string
    {
        $mtime = @filemtime("{$this->wwwDir}/{$path}");

        return $mtime === false ? $path : "{$path}?v={$mtime}";
    }
}
