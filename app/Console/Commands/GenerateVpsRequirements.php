<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Spatie\Browsershot\Browsershot;

class GenerateVpsRequirements extends Command
{
    /**
     * @var string
     */
    protected $signature = 'wpdf:generate-vps-requirements {--out=docs/vps-requirements.pdf : Output path for the VPS deployment PDF}';

    /**
     * @var string
     */
    protected $description = 'Generate the VPS deployment requirements document (English, A4 PDF)';

    public function handle(): int
    {
        $out = $this->option('out') ?: 'docs/vps-requirements.pdf';

        if (! str_ends_with($out, '.pdf')) {
            $out .= '.pdf';
        }

        $html = view('pdf.vps-requirements', [
            'centerName' => config('wpdf.center_name'),
        ])->render();

        $pdf = Browsershot::html($html)
            ->setChromePath('/usr/bin/google-chrome-stable')
            ->format('A4')
            ->showBackground()
            ->margins(14, 12, 14, 12, 'mm')
            ->addChromiumArguments(['no-sandbox', 'disable-dev-shm-usage'])
            ->waitUntilNetworkIdle(false)
            ->delay(500)
            ->pdf();

        $dir = dirname($out);

        if (! is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }

        if (! @file_put_contents($out, $pdf)) {
            $this->error('Unable to save the VPS deployment PDF to: '.$out);

            return self::FAILURE;
        }

        $this->info('Generated VPS deployment requirements at: '.$out);

        return self::SUCCESS;
    }
}
