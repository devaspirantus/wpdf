<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Spatie\Browsershot\Browsershot;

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

        $pdf = Browsershot::html($html)
            ->setChromePath('/usr/bin/google-chrome-stable')
            ->paperSize(338.6, 190.4)
            ->landscape()
            ->showBackground()
            ->margins(0, 0, 0, 0, 'mm')
            ->addChromiumArguments(['no-sandbox', 'disable-dev-shm-usage'])
            ->waitUntilNetworkIdle(false)
            ->delay(800)
            ->pdf();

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
