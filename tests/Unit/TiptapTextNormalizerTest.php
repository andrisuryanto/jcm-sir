<?php

namespace Tests\Unit;

use App\Services\TiptapTextNormalizer;
use PHPUnit\Framework\TestCase;

class TiptapTextNormalizerTest extends TestCase
{
    public function test_normalizes_tiptap_html_to_plain_text_with_line_breaks(): void
    {
        $normalizer = new TiptapTextNormalizer;

        $html = '<p>Temuan <strong>mutu</strong></p>'
            .'<ul><li><p>Area A</p></li><li>Area B</li></ul>'
            .'<p>Catatan<br>lanjutan</p>';

        $this->assertSame(
            "Temuan mutu\n• Area A\n• Area B\nCatatan\nlanjutan",
            $normalizer->normalize($html),
        );
    }

    public function test_returns_empty_string_for_null_or_empty_input(): void
    {
        $normalizer = new TiptapTextNormalizer;

        $this->assertSame('', $normalizer->normalize(null));
        $this->assertSame('', $normalizer->normalize('   '));
        $this->assertSame('', $normalizer->normalize('<p><br></p>'));
    }
}
