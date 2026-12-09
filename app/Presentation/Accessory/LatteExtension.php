<?php

declare(strict_types=1);

namespace App\Presentation\Accessory;

use DateTimeInterface;
use Latte\Extension;

/** Template filters and functions shared by the whole application. */
final class LatteExtension extends Extension
{
	public function __construct(
		private readonly string $wwwDir,
	) {
	}


	public function getFilters(): array
	{
		return [
			'plural' => self::plural(...),
			'czechDate' => self::czechDate(...),
		];
	}


	public function getFunctions(): array
	{
		return [
			'asset' => $this->asset(...),
		];
	}


	/**
	 * Czech plural forms: 1 kniha, 2–4 knihy, 0 and 5+ knih.
	 */
	public static function plural(int $count, string $one, string $few, string $many): string
	{
		$form = match (true) {
			$count === 1 => $one,
			$count >= 2 && $count <= 4 => $few,
			default => $many,
		};

		return "{$count} {$form}";
	}


	public static function czechDate(DateTimeInterface $date, bool $withTime = false): string
	{
		return $date->format($withTime ? 'j. n. Y H:i' : 'j. n. Y');
	}


	/**
	 * Static file path with a cache-busting version derived from its modification time.
	 */
	public function asset(string $path): string
	{
		$mtime = @filemtime("{$this->wwwDir}/{$path}");

		return $mtime === false ? $path : "{$path}?v={$mtime}";
	}
}
