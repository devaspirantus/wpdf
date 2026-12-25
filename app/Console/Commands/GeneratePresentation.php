<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Mpdf\Mpdf;

class GeneratePresentation extends Command
{
    /**
     * @var string
     */
    protected $signature = 'wpdf:generate-presentation {--out=docs/presentation.pdf : مسار حفظ ملف العرض التقديمي PDF}';

    /**
     * @var string
     */
    protected $description = 'توليد عرض تقديمي عربي (شرائح 16:9) بصيغة PDF لأصحاب المصلحة';

    public function handle(): int
    {
        $out = $this->option('out') ?: 'docs/presentation.pdf';

        if (! str_ends_with($out, '.pdf')) {
            $out .= '.pdf';
        }

        $html = view('pdf.presentation', [
            'centerName' => config('wpdf.center_name'),
        ])->render();

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => [338.6, 190.4],
            'orientation' => 'L',
            'dir' => 'rtl',
            'default_font' => config('wpdf.arabic_font'),
            'fontDir' => [config('wpdf.font_directory')],
            'fontdata' => [
                config('wpdf.arabic_font') => [
                    'R' => 'IBMPlexSansArabic-Regular.ttf',
                    'B' => 'IBMPlexSansArabic-Bold.ttf',
                ],
            ],
            'tempDir' => storage_path('app/mpdf'),
        ]);
        $mpdf->SetMargins(0, 0, 0);
        $mpdf->WriteHTML($html);
        $pdf = $mpdf->Output('', 'S');

        $dir = dirname($out);

        if (! is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }

        if (! @file_put_contents($out, $pdf)) {
            $this->error('تعذر حفظ ملف العرض التقديمي في: '.$out);

            return self::FAILURE;
        }

        $this->info('تم توليد العرض التقديمي في: '.$out);

        return self::SUCCESS;
    }
}
