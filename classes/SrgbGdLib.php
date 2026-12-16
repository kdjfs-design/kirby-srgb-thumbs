<?php

namespace Kdjfs\SrgbThumbs;

use Kirby\Cms\App;
use Kirby\Image\Darkroom\GdLib;

/**
 * GD-Treiber, der Bilder mit eingebettetem, nicht-sRGB-Farbprofil vor dem
 * Skalieren nach sRGB umrechnet.
 */
class SrgbGdLib extends GdLib
{
    /**
     * Rechnet die Thumbnail-Datei bei Bedarf nach sRGB um und verarbeitet sie
     * dann wie der Standardtreiber.
     *
     * @param string $file Pfad der Thumbnail-Datei (Kopie des Originals)
     * @param array  $options Thumb-Optionen
     * @return array Verwendete Optionen
     */
    public function process(string $file, array $options = []): array
    {
        $this->convertToSrgb($file);

        return parent::process($file, $options);
    }

    /**
     * Wandelt die Datei per ImageMagick nach sRGB um, wenn sie ein eingebettetes
     * Profil hat, das nicht sRGB ist. Ist `exec()` abgeschaltet, ImageMagick nicht
     * vorhanden oder schlägt die Umrechnung fehl, bleibt die Datei unverändert
     * (Kirby-Standardverhalten).
     *
     * @param string $file Pfad der Bilddatei, wird bei Erfolg ersetzt
     */
    protected function convertToSrgb(string $file): void
    {
        // Auf manchen Servern ist exec() abgeschaltet (disable_functions): dann
        // gibt es die Funktion nicht, ein Aufruf wäre ein Fatal Error. Kirby soll
        // in dem Fall wie ohne Plugin weiterarbeiten.
        if (\function_exists('exec') === false) {
            return;
        }

        $extension = $this->detectExtension($file);

        if ($extension === null || $this->hasForeignProfile($file) === false) {
            return;
        }

        $bin     = (string) App::instance()->option('kdjfs.srgb-thumbs.bin', 'convert');
        $profile = dirname(__DIR__) . '/srgb.icc';
        $target  = $file . '.srgb.' . $extension;

        $command = sprintf(
            '%s %s -intent Relative -black-point-compensation -profile %s %s 2>&1',
            escapeshellcmd($bin),
            escapeshellarg($file),
            escapeshellarg($profile),
            escapeshellarg($target)
        );

        \exec($command, $output, $status);

        if ($status === 0 && is_file($target) === true) {
            rename($target, $file);
            return;
        }

        if (is_file($target) === true) {
            unlink($target);
        }
    }

    /**
     * Erkennt das Bildformat am Dateiinhalt (nicht an der Endung): Kirby
     * kopiert das Original für ein WebP-Thumbnail zuerst in eine Datei mit der
     * Endung `.webp`, der Inhalt ist dann noch JPEG oder PNG.
     *
     * @param string $file Pfad der Bilddatei
     * @return string|null `jpg`, `png` oder `null` für alle anderen Formate
     */
    protected function detectExtension(string $file): string|null
    {
        $magic = file_get_contents($file, false, null, 0, 8);

        return match (true) {
            $magic === false                       => null,
            str_starts_with($magic, "\xFF\xD8\xFF") => 'jpg',
            str_starts_with($magic, "\x89PNG")      => 'png',
            default                                => null,
        };
    }

    /**
     * Prüft, ob die Datei ein eingebettetes ICC-Profil hat, das nicht sRGB ist.
     * Das Profil steht bei JPEG im Segment `ICC_PROFILE`, bei PNG im Chunk
     * `iCCP`, beides am Dateianfang; die Beschreibung im Profil nennt den Typ.
     *
     * @param string $file Pfad der Bilddatei (Format wurde bereits erkannt)
     */
    protected function hasForeignProfile(string $file): bool
    {
        $head = file_get_contents($file, false, null, 0, 262144);

        if ($head === false || (str_contains($head, 'ICC_PROFILE') === false && str_contains($head, 'iCCP') === false)) {
            return false;
        }

        return str_contains($head, 'sRGB') === false;
    }
}
