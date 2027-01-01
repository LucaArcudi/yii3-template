<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Environment;
use App\Shared\Widgets\DataView\Grid;
use Codeception\Test\Unit;
use Yiisoft\Data\Reader\Iterable\IterableDataReader;
use Yiisoft\Widget\WidgetFactory;
use Yiisoft\Yii\DataView\GridView\Column\DataColumn;
use Yiisoft\Yii\Runner\Http\HttpApplicationRunner;

final class GridWidgetTest extends Unit
{
    protected function _before(): void
    {
        $runner = new HttpApplicationRunner(rootPath: dirname(__DIR__, 2), environment: Environment::appEnv());
        WidgetFactory::initialize($runner->getContainer());
    }

    protected function _after(): void
    {
        WidgetFactory::initialize();
    }

    public function testDefaultPageContainsFiveRows(): void
    {
        $html = Grid::render(
            title: 'Task',
            reader: $this->reader(),
            columns: [new DataColumn(property: 'title')],
            urlCreator: $this->url(...),
            queryParameters: [],
        );

        self::assertStringContainsString('Task 5', $html);
        self::assertStringNotContainsString('Task 6', $html);
    }

    public function testSecondPageUsesConfiguredSizeEvenWithDifferentSizeInUrl(): void
    {
        $html = Grid::render(
            title: 'Task',
            reader: $this->reader(),
            columns: [new DataColumn(property: 'title')],
            urlCreator: $this->url(...),
            queryParameters: ['page' => '2', 'pagesize' => '5'],
            pageSize: 2,
        );

        self::assertStringNotContainsString('Task 2', $html);
        self::assertStringContainsString('Task 3', $html);
        self::assertStringContainsString('Task 4', $html);
        self::assertStringNotContainsString('Task 5', $html);
    }

    private function reader(): IterableDataReader
    {
        return new IterableDataReader(array_map(
            static fn(int $id): array => ['title' => 'Task ' . $id],
            range(1, 6),
        ));
    }

    private function url(array $arguments, array $query): string
    {
        return '/task?' . http_build_query($query);
    }
}
