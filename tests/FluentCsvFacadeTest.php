<?php

namespace Sukohi\FluentCsv\Tests;

use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\TestCase;
use Sukohi\FluentCsv\Facades\FluentCsv as FluentCsvFacade;
use Sukohi\FluentCsv\FluentCsv;

class FluentCsvFacadeTest extends TestCase
{
    protected function tearDown(): void
    {
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
    }

    public function testFacadeResolvesFluentCsvFromContainer(): void
    {
        $instance = new FluentCsv();
        Facade::setFacadeApplication(['fluent-csv' => $instance]);

        $this->assertSame($instance, FluentCsvFacade::getFacadeRoot());
        $this->assertSame($instance, FluentCsvFacade::setData([['a']], 'SJIS-win'));
    }
}
