<?php

namespace Sukohi\FluentCsv\Tests;

use PHPUnit\Framework\TestCase;
use Sukohi\FluentCsv\FluentCsv;

class FluentCsvTest extends TestCase
{
    /** @var string[] */
    private $files = [];

    protected function tearDown(): void
    {
        foreach ($this->files as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
    }

    public function testSaveWritesUtf8WithCrlfByDefault(): void
    {
        $path = $this->tempPath();

        $bytes = (new FluentCsv())
            ->addData(['id', '名前'])
            ->addData(['1', 'りんご'])
            ->save($path);

        $expected = "id,名前\r\n1,りんご\r\n";
        $this->assertSame($expected, file_get_contents($path));
        $this->assertSame(strlen($expected), $bytes);
    }

    public function testSaveConvertsToSjisWin(): void
    {
        $path = $this->tempPath();

        (new FluentCsv())
            ->setData([['あ', '①', '～']], 'SJIS-win')
            ->save($path);

        // あ = 82A0, ①（NEC 特殊文字）= 8740, ～（全角チルダ U+FF5E）= 8160
        $this->assertSame("\x82\xA0,\x87\x40,\x81\x60\r\n", file_get_contents($path));
    }

    public function testSaveMapsWaveDashAndReplacesUnconvertibleCharsWhenConvertingToSjisWin(): void
    {
        $path = $this->tempPath();

        (new FluentCsv())
            ->setData([["\u{301C}", "a\u{1F600}"]], 'SJIS-win')
            ->save($path);

        // 〜（波ダッシュ U+301C。Mac で入力される）は ～ と同じ 8160 になり、
        // SJIS-win に無い文字（絵文字）は ? に置き換わる
        $this->assertSame("\x81\x60,a?\r\n", file_get_contents($path));
    }

    public function testSaveQuotesFieldsAndConvertsNewlinesInsideFieldsToCrlf(): void
    {
        $path = $this->tempPath();

        (new FluentCsv())
            ->addData(['a,b', 'say "hi"', "line1\nline2", 'with space', '', null, 10])
            ->save($path);

        $this->assertSame(
            "\"a,b\",\"say \"\"hi\"\"\",\"line1\r\nline2\",\"with space\",,,10\r\n",
            file_get_contents($path)
        );
    }

    public function testSaveDoesNotDoubleQuoteAfterBackslash(): void
    {
        $path = $this->tempPath();

        (new FluentCsv())
            ->addData(['x\\"y'])
            ->save($path);

        // fputcsv の既定のエスケープ文字（\）の直後の " は二重にならない（今の挙動）
        $this->assertSame("\"x\\\"y\"\r\n", file_get_contents($path));
    }

    public function testSetDataReplacesExistingRows(): void
    {
        $path = $this->tempPath();

        (new FluentCsv())
            ->addData(['old'])
            ->setData([['new']], 'UTF-8')
            ->save($path);

        $this->assertSame("new\r\n", file_get_contents($path));
    }

    public function testClearDataRemovesRowsAndKeepsEncoding(): void
    {
        $path = $this->tempPath();

        $csv = (new FluentCsv())
            ->setData([['old']], 'SJIS-win')
            ->clearData();

        $this->assertSame(0, $csv->save($path));
        $this->assertSame('', file_get_contents($path));

        $csv->addData(['あ'])->save($path);
        $this->assertSame("\x82\xA0\r\n", file_get_contents($path));
    }

    public function testSetEncodingChangesOutputEncoding(): void
    {
        $path = $this->tempPath();

        (new FluentCsv())
            ->addData(['あ'])
            ->setEncoding('SJIS-win')
            ->save($path);

        $this->assertSame("\x82\xA0\r\n", file_get_contents($path));
    }

    public function testParseReadsUtf8RowsWhenEncodingIsEmpty(): void
    {
        $path = $this->tempFile("id,名前\r\n\"x,y\",\"line1\nline2\"\n");

        $this->assertSame(
            [['id', '名前'], ['x,y', "line1\nline2"]],
            (new FluentCsv())->parse($path)
        );
    }

    public function testParseKeepsQuoteAfterBackslashInsideField(): void
    {
        $path = $this->tempFile("\"x\\\"y\",z\n");

        // fgetcsv の既定のエスケープ文字（\）の直後の " はフィールドを閉じない（今の挙動）
        $this->assertSame([['x\\"y', 'z']], (new FluentCsv())->parse($path));
    }

    public function testParseConvertsFromSjisWinWhenEncodingIsGiven(): void
    {
        $path = $this->tempFile("\x82\xA0,\x87\x40,\x81\x60\r\n");

        $this->assertSame(
            [['あ', '①', '～']],
            (new FluentCsv())->parse($path, 'SJIS-win')
        );
    }

    public function testParseConvertsFromGivenEncoding(): void
    {
        // EUC-JP の「あ」= A4A2
        $path = $this->tempFile("\xA4\xA2\r\n");

        $this->assertSame([['あ']], (new FluentCsv())->parse($path, 'EUC-JP'));
    }

    public function testParseReadsUtf8AsIsWhenUtf8IsGiven(): void
    {
        $path = $this->tempFile("あ\r\n");

        $this->assertSame([['あ']], (new FluentCsv())->parse($path, 'UTF-8'));
    }

    public function testParseThrowsValueErrorForUnknownEncoding(): void
    {
        $path = $this->tempFile("a\r\n");

        $this->expectException(\ValueError::class);

        (new FluentCsv())->parse($path, 'no-such-encoding');
    }

    public function testParseReturnsBlankLineAsRowWithNull(): void
    {
        $path = $this->tempFile("a\n\nb\n");

        $this->assertSame([['a'], [null], ['b']], (new FluentCsv())->parse($path));
    }

    public function testParseReturnsEmptyArrayForEmptyFile(): void
    {
        $path = $this->tempFile('');

        $this->assertSame([], (new FluentCsv())->parse($path));
    }

    private function tempPath(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'fluent-csv-');
        $this->files[] = $path;

        return $path;
    }

    private function tempFile(string $contents): string
    {
        $path = $this->tempPath();
        file_put_contents($path, $contents);

        return $path;
    }
}
