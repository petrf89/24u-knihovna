<?php

declare(strict_types=1);

namespace App\Model\Setup;

use App\Model\Book\BookRepository;
use App\Model\Book\Import\BookImporter;
use App\Model\Convert;
use App\Model\User\UserRepository;
use Dibi\Connection;
use Dibi\Exception;
use Nette\Security\Passwords;
use Nette\Utils\FileSystem;
use Nette\Utils\Finder;

/** Prepares the database: migrations, the admin account and demo books. */
final class DatabaseSetup
{
    private const MIGRATIONS_TABLE = 'schema_migrations';
    private const DEMO_SEED_NAME = 'seed:demo-books';
    private const CONNECT_ATTEMPTS = 30;

    public function __construct(
        private readonly string $migrationsDir,
        private readonly string $demoBooksFile,
        private readonly string $adminUsername,
        private readonly string $adminPassword,
        private readonly bool $demoData,
        private readonly Connection $db,
        private readonly UserRepository $users,
        private readonly BookRepository $books,
        private readonly BookImporter $importer,
        private readonly Passwords $passwords,
    ) {
    }

    /**
     * @param callable(string): void $log
     */
    public function run(callable $log): void
    {
        $this->waitForDatabase($log);
        $this->migrate($log);
        $this->ensureAdmin($log);
        $this->seedDemoBooks($log);
    }

    /**
     * @param callable(string): void $log
     */
    private function waitForDatabase(callable $log): void
    {
        for ($attempt = 1;; $attempt++) {
            try {
                $this->db->query('SELECT 1');

                return;
            } catch (Exception $e) {
                if ($attempt >= self::CONNECT_ATTEMPTS) {
                    throw $e;
                }

                $log("Database not ready yet ({$e->getMessage()}), retrying...");
                sleep(1);
            }
        }
    }

    /**
     * @param callable(string): void $log
     */
    private function migrate(callable $log): void
    {
        $this->db->query(
            'CREATE TABLE IF NOT EXISTS %n (
                name VARCHAR(191) NOT NULL PRIMARY KEY,
                applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            )',
            self::MIGRATIONS_TABLE,
        );

        $files = [];

        foreach (Finder::findFiles('*.sql')->in($this->migrationsDir) as $file) {
            $files[$file->getFilename()] = $file->getPathname();
        }

        ksort($files);

        foreach ($files as $name => $path) {
            if ($this->isApplied($name)) {
                continue;
            }

            $this->db->loadFile($path);
            $this->markApplied($name);
            $log("Migration {$name} applied.");
        }
    }

    /**
     * @param callable(string): void $log
     */
    private function ensureAdmin(callable $log): void
    {
        $admin = $this->users->findByUsername($this->adminUsername);

        if ($admin !== null) {
            if (!$this->passwords->verify($this->adminPassword, Convert::toString($admin['password_hash']))) {
                $hash = $this->passwords->hash($this->adminPassword);
                $this->users->updatePasswordHash(Convert::toInt($admin['id']), $hash);
                $log("Administrator '{$this->adminUsername}' password updated from ADMIN_PASSWORD.");
            }

            return;
        }

        $this->users->create($this->adminUsername, $this->passwords->hash($this->adminPassword));
        $log("Administrator account '{$this->adminUsername}' created.");
    }

    /**
     * @param callable(string): void $log
     */
    private function seedDemoBooks(callable $log): void
    {
        if (!$this->demoData || $this->isApplied(self::DEMO_SEED_NAME)) {
            return;
        }

        if ($this->books->countAll() === 0) {
            $preview = $this->importer->preview(FileSystem::read($this->demoBooksFile), basename($this->demoBooksFile));
            $count = $this->importer->import($preview);
            $log("Demo data: {$count} books inserted.");
        }

        $this->markApplied(self::DEMO_SEED_NAME);
    }

    private function isApplied(string $name): bool
    {
        return $this->db->fetchSingle('SELECT 1 FROM %n WHERE name = %s', self::MIGRATIONS_TABLE, $name) !== null;
    }

    private function markApplied(string $name): void
    {
        $this->db->query('INSERT INTO %n %v', self::MIGRATIONS_TABLE, ['name' => $name]);
    }
}
