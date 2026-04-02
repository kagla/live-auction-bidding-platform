<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

class ResizeAuctionImage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public string $path,
    ) {}

    public function handle(): void
    {
        $manager = new ImageManager(new Driver());

        $fullPath = Storage::disk('public')->path($this->path);

        if (!file_exists($fullPath)) {
            return;
        }

        // Resize original to max 1200px width
        $image = $manager->decodePath($fullPath);
        $image->scaleDown(width: 1200);
        $image->save($fullPath);

        // Create thumbnail at 300px width
        $thumbDir = Storage::disk('public')->path(dirname($this->path) . '/thumbs');
        if (!is_dir($thumbDir)) {
            mkdir($thumbDir, 0755, true);
        }

        $thumbPath = $thumbDir . '/' . basename($this->path);
        $thumb = $manager->decodePath($fullPath);
        $thumb->scaleDown(width: 300);
        $thumb->save($thumbPath);
    }
}
