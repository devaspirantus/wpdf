<?php

namespace App\Livewire;

use App\Actions\StoreCaseDocument;
use App\Enums\Role;
use App\Enums\Station;
use App\Models\Document;
use App\Models\WorkerCase;
use App\Services\CaseBranchAccess;
use Illuminate\Http\UploadedFile;
use Livewire\Attributes\Locked;
use Livewire\Component;

class CameraCapture extends Component
{
    #[Locked]
    public int $caseId;

    #[Locked]
    public Station $station;

    #[Locked]
    public string $type;

    #[Locked]
    public string $label;

    public function saveImage(string $imageData): void
    {
        abort_if(auth()->user()?->role === Role::auditor, 403, 'غير مصرح لك بالدخول لهذه المحطة');

        $parts = explode(',', $imageData, 2);

        if (count($parts) !== 2 || ! preg_match('/^data:image\/(jpeg|png);base64$/', $parts[0])) {
            $this->addError('imageData', 'المرفق يجب أن يكون صورة');

            return;
        }

        $binary = base64_decode($parts[1], true);

        if ($binary === false) {
            $this->addError('imageData', 'الصيغة البيانية للصورة غير صالحة');

            return;
        }

        if (strlen($binary) > 5 * 1024 * 1024) {
            $this->addError('imageData', 'حجم الصورة كبير جداً');

            return;
        }

        $pngEncoding = $this->encodeAsPng($binary);

        if ($pngEncoding === null) {
            $this->addError('imageData', 'الصورة غير صالحة');

            return;
        }

        $tempPath = tempnam(sys_get_temp_dir(), 'capture_');

        file_put_contents($tempPath, $pngEncoding);

        try {
            $file = new UploadedFile(
                $tempPath,
                sprintf('%s.%s', $this->type, 'png'),
                'image/png',
                null,
                true,
            );

            app(StoreCaseDocument::class)->handle(
                $this->case(),
                $this->station,
                $this->type,
                $file,
                auth()->id(),
            );
        } finally {
            @unlink($tempPath);
        }

        $this->dispatch('case-document-stored', caseId: $this->caseId);
        $this->dispatch('case-photo-retaking', caseId: $this->caseId, type: $this->type, isRetaking: false);
    }

    private function encodeAsPng(string $binary): ?string
    {
        $source = @imagecreatefromstring($binary);

        if ($source === false) {
            return null;
        }

        if (str_starts_with($binary, "\xff\xd8")) {
            $stream = fopen('php://temp', 'w+b');
            fwrite($stream, $binary);
            rewind($stream);
            $orientation = @exif_read_data($stream)['Orientation'] ?? 1;
            fclose($stream);

            if (in_array($orientation, [2, 5, 7], true)) {
                imageflip($source, IMG_FLIP_HORIZONTAL);
            } elseif ($orientation === 4) {
                imageflip($source, IMG_FLIP_VERTICAL);
            }

            $angle = match ($orientation) {
                3 => 180,
                5, 8 => 90,
                6, 7 => -90,
                default => 0,
            };
            if ($angle !== 0) {
                $source = imagerotate($source, $angle, 0);
            }
        }

        $image = imagecreatetruecolor(imagesx($source), imagesy($source));
        imagefill($image, 0, 0, imagecolorallocate($image, 255, 255, 255));
        imagecopy($image, $source, 0, 0, 0, 0, imagesx($source), imagesy($source));

        ob_start();
        $encoded = imagepng($image);
        $png = ob_get_clean();

        imagedestroy($source);
        imagedestroy($image);

        return $encoded ? $png : null;
    }

    public function photoRetaking(bool $isRetaking): void
    {
        abort_if(auth()->user()?->role === Role::auditor, 403, 'غير مصرح لك بالدخول لهذه المحطة');

        $this->dispatch('case-photo-retaking', caseId: $this->caseId, type: $this->type, isRetaking: $isRetaking);
    }

    public function existingDocument(): ?Document
    {
        return $this->case()->documents()
            ->where('station', $this->station)
            ->where('type', $this->type)
            ->first();
    }

    public function render()
    {
        return view('livewire.camera-capture', [
            'existing' => $this->existingDocument(),
        ]);
    }

    private function case(): WorkerCase
    {
        $case = WorkerCase::query()->find($this->caseId);

        CaseBranchAccess::assertCanAccess($case);

        abort_if($case === null, 404, 'الحالة غير موجودة');

        return $case;
    }
}
