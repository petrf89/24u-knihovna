<?php

declare(strict_types=1);

namespace App\Model\Book\Import;

use App\Model\Book\BookData;
use Contributte\Translation\Wrappers\Message;
use Nette\Http\Session;
use Nette\Http\SessionSection;
use Nette\Utils\FileSystem;
use Nette\Utils\Finder;
use Nette\Utils\Random;

/** Import preview of the current session, kept in a temp file; the session holds only its token. */
final class ImportPreviewStore
{
    private const SECTION = 'bookImport';
    private const TOKEN = 'previewToken';
    private const EXTENSION = 'preview';
    private const LIFETIME = 86400;

    public function __construct(
        private readonly string $dir,
        private readonly Session $session,
    ) {
    }

    public function token(): ?string
    {
        $token = $this->section()->get(self::TOKEN);

        return is_string($token) ? $token : null;
    }

    public function load(): ?ImportPreview
    {
        $token = $this->token();

        if ($token === null || !is_file($this->path($token))) {
            return null;
        }

        $preview = unserialize(FileSystem::read($this->path($token)), [
            'allowed_classes' => [
                ImportPreview::class,
                ImportRow::class,
                ImportStatus::class,
                BookData::class,
                Message::class,
            ],
        ]);

        return $preview instanceof ImportPreview ? $preview : null;
    }

    public function save(ImportPreview $preview): void
    {
        $this->discard();
        $token = Random::generate(32);
        FileSystem::write($this->path($token), serialize($preview));
        $this->section()->set(self::TOKEN, $token);
        $this->purgeExpired();
    }

    public function discard(): void
    {
        $token = $this->token();

        if ($token !== null) {
            FileSystem::delete($this->path($token));
        }

        $this->section()->remove();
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

    private function path(string $token): string
    {
        return "{$this->dir}/{$token}." . self::EXTENSION;
    }

    private function section(): SessionSection
    {
        return $this->session->getSection(self::SECTION);
    }
}
