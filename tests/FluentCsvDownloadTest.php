<?php

namespace Sukohi\FluentCsv\Tests;

use PHPUnit\Framework\TestCase;
use Sukohi\FluentCsv\FluentCsv;
use Sukohi\FluentCsv\Tests\Doubles\ResponseSpy;

require_once __DIR__ . '/Doubles/response.php';

class FluentCsvDownloadTest extends TestCase
{
    protected function tearDown(): void
    {
        ResponseSpy::reset();
    }

    public function testDownloadReturnsResponseWithConvertedCsvAndAttachmentHeaders(): void
    {
        $result = (new FluentCsv())
            ->setData([['id', '名前'], ['1', 'あ①～']], 'SJIS-win')
            ->download('受注 2026.csv');

        $this->assertSame(ResponseSpy::$response, $result);
        $this->assertSame(
            [
                "id,\x96\xBC\x91\x4F\r\n1,\x82\xA0\x87\x40\x81\x60\r\n",
                200,
                [
                    'Content-Type' => 'text/csv',
                    'Content-Disposition' => "attachment; filename*=UTF-8''%E5%8F%97%E6%B3%A8%202026.csv",
                ],
            ],
            ResponseSpy::$args
        );
    }
}
