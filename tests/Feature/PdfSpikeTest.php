<?php

namespace Tests\Feature;

use Tests\TestCase;

class PdfSpikeTest extends TestCase
{
    public function test_sample_html_contains_arabic_tashkeel_content(): void
    {
        $html = file_get_contents(base_path('spikes/pdf-spike/output/rendered.html'));
        $this->assertNotFalse($html);

        foreach (['كهربائيّ مبيدات', 'مصطفى بن سعيد العمرانيّ', 'وَالدَّم', 'يُقفل'] as $phrase) {
            $this->assertStringContainsString($phrase, $html);
        }
    }

    public function test_template_is_rtl_and_renders_all_criteria_sections(): void
    {
        $template = file_get_contents(base_path('spikes/pdf-spike/templates/pdf.blade.php'));
        $this->assertStringContainsString('dir="rtl"', $template);

        $html = file_get_contents(base_path('spikes/pdf-spike/output/rendered.html'));
        foreach (['أولا — فهم المشكلة وسير العملية', 'ثانيا — الأمن والسلامة', 'ثالثا — الأدوات والمعدات', 'رابعا — الصحة والنظافة'] as $section) {
            $this->assertStringContainsString($section, $html);
        }
    }

    public function test_mpdf_is_the_locked_pdf_library(): void
    {
        $agents = file_get_contents(base_path('AGENTS.md'));

        $this->assertStringContainsString('mpdf/mpdf', $agents);
        $composer = json_decode(file_get_contents(base_path('composer.json')), true);
        $this->assertArrayHasKey('mpdf/mpdf', $composer['require']);
        $this->assertArrayNotHasKey('spatie/browsershot', $composer['require']);
    }

    public function test_arabic_fonts_are_bundled_and_configured(): void
    {
        $this->assertFileExists(public_path('fonts/IBMPlexSansArabic-Regular.ttf'));
        $this->assertFileExists(public_path('fonts/IBMPlexSansArabic-Bold.ttf'));

        $this->assertSame(public_path('fonts'), config('wpdf.font_directory'));
        $this->assertSame('ibmplexsansarabic', config('wpdf.arabic_font'));
    }
}
