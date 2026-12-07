<?php

// FluentCsv::download() は Laravel のヘルパー response() を名前空間を付けずに呼ぶ。
// PHP は同じ名前空間の関数を先に探すので、ここで定義した関数が Laravel の代わりに呼ばれ、
// 渡された引数を記録する。Laravel 本体を入れずに download() を確かめるためのもの。

namespace Sukohi\FluentCsv;

use Sukohi\FluentCsv\Tests\Doubles\ResponseSpy;

if (!function_exists(__NAMESPACE__ . '\response')) {
    function response(...$args)
    {
        return ResponseSpy::record($args);
    }
}
