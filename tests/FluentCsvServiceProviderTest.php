<?php

namespace Sukohi\FluentCsv\Tests;

use Illuminate\Contracts\Support\DeferrableProvider;
use PHPUnit\Framework\TestCase;
use Sukohi\FluentCsv\FluentCsv;
use Sukohi\FluentCsv\FluentCsvServiceProvider;

class FluentCsvServiceProviderTest extends TestCase
{
    public function testProviderIsDeferredAndProvidesFluentCsv(): void
    {
        $provider = new FluentCsvServiceProvider($this->app());

        $this->assertInstanceOf(DeferrableProvider::class, $provider);
        $this->assertTrue($provider->isDeferred());
        $this->assertSame(['fluent-csv'], $provider->provides());
    }

    public function testRegisterBindsFluentCsvAsSingleton(): void
    {
        $app = $this->app();

        (new FluentCsvServiceProvider($app))->register();

        $this->assertSame(['fluent-csv'], array_keys($app->singletons));
        $this->assertInstanceOf(FluentCsv::class, ($app->singletons['fluent-csv'])());
    }

    private function app()
    {
        // register() が使うのは singleton() だけなので、それだけを記録する
        return new class {
            /** @var array<string, \Closure> */
            public $singletons = [];

            public function singleton($abstract, $concrete = null): void
            {
                $this->singletons[$abstract] = $concrete;
            }
        };
    }
}
