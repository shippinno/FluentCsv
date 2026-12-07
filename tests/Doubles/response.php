<?php

// FluentCsv::download() は Laravel のヘルパー response() を名前空間を付けずに呼ぶ。
// PHP は同じ名前空間の関数を先に探すので、ここで定義した関数が Laravel の代わりに呼ばれる。
// 受け取った引数をそのまま返すので、download() の戻り値で引数を確かめられる。
// Laravel 本体を入れずに download() を確かめるためのもの。

namespace Sukohi\FluentCsv;

function response(...$args)
{
    return $args;
}
