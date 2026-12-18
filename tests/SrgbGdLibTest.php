<?php

namespace Kdjfs\SrgbThumbs\Tests;

use Kirby\Cms\App;
use Kdjfs\SrgbThumbs\SrgbGdLib;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/classes/SrgbGdLib.php';

/**
 * Prüft Format- und Profilerkennung sowie die Umrechnung nach sRGB.
 *
 * Die Testbilder entstehen zur Laufzeit mit ImageMagick (`convert`):
 * einfarbige 8×8-Bilder, denen `tests/fixtures/test-wide-rgb.icc` (ein
 * Profil mit größerem Farbraum, Beschreibung ohne „sRGB“) zugewiesen wird.
 */
class SrgbGdLibTest extends TestCase
{
    /** Ausgangsfarbe der Testbilder (R, G, B) */
    private const SOURCE_COLOR = [200, 60, 60];

    /** @var string Arbeitsverzeichnis des Tests, wird in tearDown gelöscht */
    private string $workDir;

    /** @var int Anzahl der in diesem Test angelegten Kirby-Instanzen */
    private int $appsCreated = 0;

    /** @var SrgbGdLib Treiber mit öffentlichen Zugängen auf die geschützten Methoden */
    private object $driver;

    protected function setUp(): void
    {
        if (trim((string) shell_exec('command -v convert')) === '') {
            $this->markTestSkipped('ImageMagick (convert) ist nicht installiert.');
        }

        $this->workDir = sys_get_temp_dir() . '/srgb-thumbs-' . bin2hex(random_bytes(4));
        mkdir($this->workDir);

        $this->createApp('convert');

        $this->driver = new class () extends SrgbGdLib {
            public function detect(string $file): ?string
            {
                return $this->detectExtension($file);
            }

            public function isForeign(string $file): bool
            {
                return $this->hasForeignProfile($file);
            }

            public function convert(string $file): void
            {
                $this->convertToSrgb($file);
            }
        };
    }

    protected function tearDown(): void
    {
        // Kirbys App registriert beim Anlegen Fehler- und Exception-Handler.
        for ($i = 0; $i < $this->appsCreated; $i++) {
            restore_error_handler();
            restore_exception_handler();
        }

        foreach (glob($this->workDir . '/*') ?: [] as $file) {
            unlink($file);
        }

        rmdir($this->workDir);
    }

    /**
     * Legt die Kirby-Instanz an, aus der das Plugin seine Option liest.
     *
     * @param string $bin Wert der Option `kdjfs.srgb-thumbs.bin`
     */
    private function createApp(string $bin): void
    {
        new App([
            'roots'   => ['index' => $this->workDir],
            'options' => ['kdjfs.srgb-thumbs.bin' => $bin],
        ]);

        $this->appsCreated++;
    }

    /**
     * Legt ein einfarbiges Testbild an.
     *
     * @param string      $extension `jpg` oder `png`
     * @param string|null $profile   Pfad eines ICC-Profils oder `null` für kein Profil
     * @param string|null $name      Dateiname, Standard `bild.<Endung>`
     * @return string Pfad der Datei
     */
    private function makeImage(string $extension, ?string $profile, ?string $name = null): string
    {
        $file  = $this->workDir . '/' . ($name ?? 'bild.' . $extension);
        $color = sprintf('rgb(%d,%d,%d)', ...self::SOURCE_COLOR);

        $command = sprintf(
            'convert -size 8x8 xc:%s %s %s %s 2>&1',
            escapeshellarg($color),
            $profile === null ? '' : '-profile ' . escapeshellarg($profile),
            $extension === 'jpg' ? '-quality 100' : '',
            escapeshellarg($extension . ':' . $file)
        );

        exec($command, $output, $status);
        $this->assertSame(0, $status, implode("\n", $output));

        return $file;
    }

    private function wideProfile(): string
    {
        return __DIR__ . '/fixtures/test-wide-rgb.icc';
    }

    /** Profil mit „sRGB“ in der Beschreibung (so wie echte sRGB-Profile) */
    private function srgbProfile(): string
    {
        return __DIR__ . '/fixtures/test-srgb.icc';
    }

    /**
     * Liest die Farbe des Pixels (0, 0) einer Bilddatei.
     *
     * @return int[] R, G, B
     */
    private function pixel(string $file): array
    {
        $image = imagecreatefromstring((string) file_get_contents($file));
        $rgb   = imagecolorat($image, 0, 0);

        return [($rgb >> 16) & 0xFF, ($rgb >> 8) & 0xFF, $rgb & 0xFF];
    }

    public function testDetectsFormatByContentNotExtension(): void
    {
        $jpeg = $this->makeImage('jpg', null);
        $png  = $this->makeImage('png', null);
        // Kirby kopiert das Original für WebP-Thumbnails in eine `.webp`-Datei.
        $jpegAsWebp = $this->makeImage('jpg', null, 'thumb.webp');
        $text = $this->workDir . '/text.jpg';
        file_put_contents($text, 'kein Bild');

        $this->assertSame('jpg', $this->driver->detect($jpeg));
        $this->assertSame('png', $this->driver->detect($png));
        $this->assertSame('jpg', $this->driver->detect($jpegAsWebp));
        $this->assertNull($this->driver->detect($text));
    }

    public function testRecognizesForeignProfile(): void
    {
        foreach (['jpg', 'png'] as $extension) {
            $this->assertFalse(
                $this->driver->isForeign($this->makeImage($extension, null)),
                "$extension ohne Profil"
            );
            $this->assertTrue(
                $this->driver->isForeign($this->makeImage($extension, $this->wideProfile())),
                "$extension mit fremdem Profil"
            );
        }

        $this->assertFalse(
            $this->driver->isForeign($this->makeImage('jpg', $this->srgbProfile())),
            'jpg mit sRGB-Profil'
        );
    }

    public function testConvertsForeignProfileToSrgb(): void
    {
        $file = $this->makeImage('jpg', $this->wideProfile());
        $before = $this->pixel($file);

        $this->driver->convert($file);

        $this->assertNotSame($before, $this->pixel($file), 'Pixelwerte wurden umgerechnet');
    }

    public function testLeavesImagesWithoutForeignProfileUntouched(): void
    {
        foreach ([null, $this->srgbProfile()] as $profile) {
            $file  = $this->makeImage('jpg', $profile, 'bild-' . ($profile === null ? 'ohne' : 'srgb') . '.jpg');
            $bytes = file_get_contents($file);

            $this->driver->convert($file);

            $this->assertSame($bytes, file_get_contents($file));
        }
    }

    public function testKeepsFileWhenImageMagickIsMissing(): void
    {
        $this->createApp('gibt-es-nicht');

        $file  = $this->makeImage('jpg', $this->wideProfile());
        $bytes = file_get_contents($file);

        $this->driver->convert($file);

        $this->assertSame($bytes, file_get_contents($file));
        $this->assertSame([], glob($this->workDir . '/*.srgb.*'), 'keine Reste der Umrechnung');
    }

    public function testProcessScalesAfterConversion(): void
    {
        $file = $this->makeImage('jpg', $this->wideProfile());

        // Referenz: dieselbe Umrechnung direkt mit ImageMagick
        $expectedFile = $this->workDir . '/erwartet.jpg';
        exec(sprintf(
            'convert %s -intent Relative -black-point-compensation -profile %s %s 2>&1',
            escapeshellarg($file),
            escapeshellarg(dirname(__DIR__) . '/srgb.icc'),
            escapeshellarg($expectedFile)
        ));
        $expected = $this->pixel($expectedFile);
        $raw      = $this->pixel($file);

        $this->driver->process($file, ['width' => 4]);

        $actual = $this->pixel($file);

        $this->assertSame(4, getimagesize($file)[0], 'Thumbnail wurde skaliert');

        foreach ([0, 1, 2] as $channel) {
            $this->assertEqualsWithDelta($expected[$channel], $actual[$channel], 3, "Kanal $channel entspricht sRGB-Referenz");
        }

        $this->assertNotEqualsWithDelta($raw, $actual, 3, 'nicht die unveränderten Rohwerte');
    }
}
