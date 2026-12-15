<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class GenerateUserManual extends Command
{
    /**
     * @var string
     */
    protected $signature = 'wpdf:generate-user-manual {--out=docs/user-manual.doc : مسار حفظ ملف الدليل (صيغة وورد)}';

    /**
     * @var string
     */
    protected $description = 'توليد دليل استخدام النظام بالعربية بصيغة وورد (.doc) قابل للفتح في Microsoft Word';

    public function handle(): int
    {
        $out = $this->option('out') ?: 'docs/user-manual.doc';

        if (! str_ends_with($out, '.doc')) {
            $out .= '.doc';
        }

        $html = view('pdf.user-manual', [
            'centerName' => config('wpdf.center_name'),
            'generatedAt' => now()->format('d/m/Y'),
        ])->render();

        $dir = dirname($out);

        if (! is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }

        if (! @file_put_contents($out, $html)) {
            $this->error('تعذر حفظ ملف الدليل في: '.$out);

            return self::FAILURE;
        }

        $this->info('تم توليد دليل الاستخدام (وورد) في: '.$out);

        return self::SUCCESS;
    }
}
