<?php

/**
 * Plugin srgb-thumbs: Thumbnails behalten die Farben von Fotos mit fremdem
 * Farbprofil.
 *
 * Kirbys Standardtreiber (GD) verwirft eingebettete ICC-Profile, die
 * Pixelwerte bleiben aber unverändert. Ein Foto in ProPhoto RGB oder Display
 * P3 wirkt dadurch flau, weil seine Werte plötzlich als sRGB gelesen werden.
 * Dieses Plugin ersetzt den `gd`-Treiber durch eine Variante, die solche Bilder
 * vor der Verarbeitung nach sRGB umrechnet (siehe `classes/SrgbGdLib.php`).
 *
 * Option `kdjfs.srgb-thumbs.bin`: ImageMagick-Programm, Standard `convert`.
 * Fehlt es, bleibt das Verhalten wie bei Kirby.
 */

use Kirby\Cms\App;
use Kirby\Image\Darkroom;

require_once __DIR__ . '/classes/SrgbGdLib.php';

Darkroom::$types['gd'] = \Kdjfs\SrgbThumbs\SrgbGdLib::class;

App::plugin('kdjfs/srgb-thumbs', [
    'options' => [
        'bin' => 'convert',
    ],
]);
