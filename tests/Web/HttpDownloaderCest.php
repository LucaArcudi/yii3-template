<?php

declare(strict_types=1);

namespace App\Tests\Web;

use App\Environment;
use App\Shared\Services\CurlDownloader;
use App\Shared\Services\HttpDownloader;
use DomainException;
use PHPUnit\Framework\Assert;
use Yiisoft\Yii\Runner\Http\HttpApplicationRunner;

final class HttpDownloaderCest
{
    private const SERVER = 'http://127.0.0.1:8080';

    public function downloadsLocalFileThroughApplicationContainer(): void
    {
        $runner = new HttpApplicationRunner(
            rootPath: dirname(__DIR__, 2),
            environment: Environment::appEnv(),
        );
        $http = $runner->getContainer()->get(HttpDownloader::class);

        Assert::assertInstanceOf(CurlDownloader::class, $http);
        Assert::assertSame(
            file_get_contents(dirname(__DIR__, 2) . '/public/robots.txt'),
            $http->request(self::SERVER . '/robots.txt', 'Local'),
        );
    }

    public function reportsSourceAndHttpStatusOnError(): void
    {
        try {
            (new CurlDownloader())->request(self::SERVER . '/non-existent-page', 'Local');
            Assert::fail('Expected a failed download for HTTP 404.');
        } catch (DomainException $error) {
            Assert::assertStringContainsString('Local non disponibile (HTTP 404', $error->getMessage());
        }
    }

    public function respectsCustomDownloadLimit(): void
    {
        try {
            (new CurlDownloader())->request(self::SERVER . '/robots.txt', 'Local', [CURLOPT_MAXFILESIZE => 1]);
            Assert::fail('Expected the one-byte limit to stop the download.');
        } catch (DomainException $error) {
            Assert::assertStringContainsString('cURL ' . CURLE_FILESIZE_EXCEEDED, $error->getMessage());
        }
    }
}
