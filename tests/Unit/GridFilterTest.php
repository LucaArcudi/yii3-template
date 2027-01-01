<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Shared\Data\GridFilter;
use Codeception\Test\Unit;
use Yiisoft\Validator\Rule\In;
use Yiisoft\Validator\Rule\Length;
use Yiisoft\Validator\Validator;

final class GridFilterTest extends Unit
{
    public function testKeepsValidSingleValuesAndPagination(): void
    {
        $filter = new ExampleGridFilter(new Validator());

        self::assertSame(
            ['title' => 'Deploy', 'status' => '0', 'sort' => '-created_at', 'page' => '3', 'previous-page' => '2'],
            $filter->validate([
                'title' => '  Deploy  ',
                'status' => '0',
                'unknown' => 'ignored',
                'sort' => '-created_at',
                'page' => '3',
                'previous-page' => '2',
            ]),
        );
    }

    public function testDropsInvalidValuesWithoutLosingOtherFilters(): void
    {
        $filter = new ExampleGridFilter(new Validator());

        self::assertSame(['title' => 'Deploy'], $filter->validate([
            'title' => 'Deploy',
            'status' => '9',
            'sort' => 'title desc',
            'page' => '0',
            'previous-page' => '-1',
        ]));
        self::assertSame([], $filter->validate(['title' => '   ', 'status' => ['0', '1']]));
        self::assertSame([], $filter->validate(['title' => str_repeat('a', 51)]));
    }
}

final readonly class ExampleGridFilter extends GridFilter
{
    public function getRules(): array
    {
        return [
            'title' => [new Length(max: 50)],
            'status' => [new In(['0', '1'], strict: true)],
        ];
    }
}
