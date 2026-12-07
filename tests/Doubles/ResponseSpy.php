<?php

namespace Sukohi\FluentCsv\Tests\Doubles;

final class ResponseSpy
{
    /** @var array|null */
    public static $args;

    /** @var object|null */
    public static $response;

    public static function record(array $args)
    {
        self::$args = $args;
        self::$response = new \stdClass();

        return self::$response;
    }

    public static function reset(): void
    {
        self::$args = null;
        self::$response = null;
    }
}
