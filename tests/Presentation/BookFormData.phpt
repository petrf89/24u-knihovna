<?php

declare(strict_types=1);

use App\Presentation\Admin\Book\BookFormData;
use App\Presentation\Admin\Book\BookFormFactory;
use Tester\Assert;

require __DIR__ . '/../bootstrap.php';


test('form values are trimmed, blank optional fields become null', function (): void {
    $data = new BookFormData();
    $data->title = '  Máj ';
    $data->author = ' Karel Hynek Mácha';
    $data->publishedYear = 1836;
    $data->genre = '   ';
    $data->isbn = ' 978-3-16-148410-0 ';
    $data->rating = BookFormFactory::NO_RATING;
    $data->annotation = "\n";

    $book = $data->toBookData();

    Assert::same('Máj', $book->title);
    Assert::same('Karel Hynek Mácha', $book->author);
    Assert::null($book->genre);
    Assert::same('978-3-16-148410-0', $book->isbn);
    Assert::null($book->rating);
    Assert::null($book->annotation);
});
