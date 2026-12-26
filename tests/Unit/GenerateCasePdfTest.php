<?php

namespace Tests\Unit;

use App\Actions\GenerateCasePdf;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class GenerateCasePdfTest extends TestCase
{
    public static function cleanMultiLineTextProvider(): \Generator
    {
        yield 'null returns empty string' => [null, ''];
        yield 'empty string returns empty string' => ['', ''];
        yield 'br with slash becomes newline' => ['معدات أولى<br />معدات ثانية', "معدات أولى\nمعدات ثانية"];
        yield 'br without slash becomes newline' => ['أ<br>ب', "أ\nب"];
        yield 'html entities are decoded' => ['موقف &quot;الامتحان&quot; الأول', 'موقف "الامتحان" الأول'];
        yield 'consecutive newlines collapse to one' => ["أ\n\n\nب", "أ\nب"];
        yield 'surrounding whitespace is trimmed' => ['  أ <br /> ب  ', "أ \n ب"];
        yield 'other tags are stripped' => ['<b>أ</b> ب', 'أ ب'];
    }

    #[DataProvider('cleanMultiLineTextProvider')]
    public function test_clean_multi_line_text(?string $input, string $expected): void
    {
        $result = (new GenerateCasePdf)->cleanMultiLineText($input);

        $this->assertSame($expected, $result);
    }
}
