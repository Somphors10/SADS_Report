<?php
namespace App\Helpers;

use Spatie\Browsershot\Browsershot;
use Illuminate\Support\Facades\Storage;

class ImageGenerator
{
    /**
     * Render given HTML string to a PNG image and store it.
     *
     * @param string $html
     * @param string $filename Desired filename without extension
     * @return string URL to the stored image (public path)
     */
    public static function renderHtmlToPng(string $html, string $filename): string
    {
        $path = storage_path('app/public/reports/' . $filename . '.png');
        // Ensure directory exists
        if (!file_exists(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }
        // Use Browsershot to generate image
        Browsershot::html($html)
            ->windowSize(1200, 800)
            ->hideScrollbars()
            ->setDelay(500)
            ->save($path);

        // Return public URL (assuming storage:link is set)
        return Storage::url('reports/' . $filename . '.png');
    }
}
