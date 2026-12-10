<?php

declare(strict_types=1);

use App\Model\Book\BookData;
use App\Model\Book\Import\ImportPreview;
use App\Model\Book\Import\ImportPreviewStore;
use App\Model\Book\Import\ImportRow;
use Contributte\Translation\Wrappers\Message;
use Nette\Http\Request;
use Nette\Http\Response;
use Nette\Http\Session;
use Nette\Http\UrlScript;
use Nette\Utils\FileSystem;
use Tester\Assert;

require __DIR__ . '/../bootstrap.php';


$dir = sys_get_temp_dir() . '/knihovna-preview-test-' . getmypid();
FileSystem::delete($dir);
FileSystem::createDir($dir);
session_save_path($dir);
$store = new ImportPreviewStore($dir, new Session(new Request(new UrlScript('http://localhost/')), new Response()));


test('preview survives a round trip and is gone after discard', function () use ($store): void {
    $preview = new ImportPreview('books.json', [
        ImportRow::new(1, new BookData('Máj', 'K. H. Mácha', 1836)),
        ImportRow::invalid(2, null, [new Message('import.error.notObject')]),
    ]);

    $store->save($preview);
    Assert::equal($preview, $store->load());

    $store->discard();
    Assert::null($store->load());
    Assert::null($store->token());
});

test('a new preview replaces the previous one and expired files are purged', function () use ($store, $dir): void {
    $store->save(new ImportPreview('old.json', []));
    $oldFile = "{$dir}/{$store->token()}.preview";
    $stale = "{$dir}/stale.preview";
    FileSystem::write($stale, '');
    touch($stale, time() - 2 * 86400);

    $store->save(new ImportPreview('new.json', []));

    Assert::same('new.json', $store->load()?->fileName);
    Assert::false(is_file($oldFile));
    Assert::false(is_file($stale));
});

FileSystem::delete($dir);
