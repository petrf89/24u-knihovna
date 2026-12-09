<?php

declare(strict_types=1);

namespace App\Model\Book\Import;

use App\Model\Book\BookData;
use Nette\Utils\FileSystem;
use Nette\Utils\Finder;
use Nette\Utils\Random;

/** Keeps import previews in temp files, so the session only carries a short token. */
final class ImportPreviewStore
{
	private const EXTENSION = 'preview';
	private const LIFETIME = 86400;
	private const TOKEN_PATTERN = '~^[a-z0-9]{32}$~';


	public function __construct(
		private readonly string $dir,
	) {
	}


	public function save(ImportPreview $preview, ?string $token = null): string
	{
		$token ??= Random::generate(32);
		FileSystem::write($this->path($token), serialize($preview));
		$this->purgeExpired();

		return $token;
	}


	public function load(string $token): ?ImportPreview
	{
		if (!$this->isToken($token) || !is_file($this->path($token))) {
			return null;
		}

		$preview = unserialize(FileSystem::read($this->path($token)), [
			'allowed_classes' => [
				ImportPreview::class,
				ImportRow::class,
				ImportStatus::class,
				BookData::class,
			],
		]);

		return $preview instanceof ImportPreview ? $preview : null;
	}


	public function delete(string $token): void
	{
		if ($this->isToken($token)) {
			FileSystem::delete($this->path($token));
		}
	}


	private function purgeExpired(): void
	{
		$limit = time() - self::LIFETIME;

		foreach (Finder::findFiles('*.' . self::EXTENSION)->in($this->dir) as $file) {
			if ($file->getMTime() < $limit) {
				FileSystem::delete($file->getPathname());
			}
		}
	}


	private function isToken(string $token): bool
	{
		return preg_match(self::TOKEN_PATTERN, $token) === 1;
	}


	private function path(string $token): string
	{
		return "{$this->dir}/{$token}." . self::EXTENSION;
	}
}
