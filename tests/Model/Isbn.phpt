<?php

declare(strict_types=1);

use App\Model\Book\Isbn;
use Tester\Assert;

require __DIR__ . '/../bootstrap.php';


test('valid ISBN-13 with hyphens and spaces', function (): void {
	Assert::true(Isbn::isValid('978-3-16-148410-0'));
	Assert::true(Isbn::isValid('978 0 306 40615 7'));
});

test('valid ISBN-10 including X check digit', function (): void {
	Assert::true(Isbn::isValid('0-306-40615-2'));
	Assert::true(Isbn::isValid('0-8044-2957-X'));
	Assert::true(Isbn::isValid('0-8044-2957-x'));
});

test('wrong checksum or format is rejected', function (): void {
	Assert::false(Isbn::isValid('978-80-000-0000-1'));
	Assert::false(Isbn::isValid('0-306-40615-3'));
	Assert::false(Isbn::isValid('12345'));
	Assert::false(Isbn::isValid('977-0-306-40615-7'));
	Assert::false(Isbn::isValid(''));
});

test('normalize strips separators and uppercases X', function (): void {
	Assert::same('080442957X', Isbn::normalize('0-8044-2957-x'));
	Assert::same('9780306406157', Isbn::normalize(' 978 0-306-40615-7 '));
});
