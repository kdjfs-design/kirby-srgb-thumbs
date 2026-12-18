# sRGB Thumbs für Kirby

![Schriftzug „sRGB Thumbs in Kirby CMS“ mit dem Kirby-Logo auf einem Farbverlauf — hält die richtigen Farben von Fotos mit fremdem Farbprofil beim Erzeugen von Thumbnails](headerimage.de.png)

[![English version](https://img.shields.io/badge/Lang-EN-D2AA26?style=for-the-badge&labelColor=555555)](https://github.com/kdjfs-design/kirby-srgb-thumbs/blob/main/README.md)

[![Aktuelle Version](https://img.shields.io/packagist/v/kdjfs/srgb-thumbs?style=for-the-badge&labelColor=555555)](https://packagist.org/packages/kdjfs/srgb-thumbs)
[![Tests](https://img.shields.io/github/actions/workflow/status/kdjfs-design/kirby-srgb-thumbs/tests.yml?style=for-the-badge&labelColor=555555&label=Tests)](https://github.com/kdjfs-design/kirby-srgb-thumbs/actions/workflows/tests.yml)
[![Lizenz](https://img.shields.io/packagist/l/kdjfs/srgb-thumbs?style=for-the-badge&labelColor=555555)](LICENSE)

Hält die richtigen Farben von Fotos mit fremdem Farbprofil, wenn Kirby
Thumbnails erzeugt.

## Wozu das gut ist

Ein Foto aus der Kamera oder aus Lightroom trägt oft ein eigenes Farbprofil,
etwa ProPhoto RGB oder Display P3. Kirbys Standardtreiber (GD) verwirft dieses
Profil beim Skalieren, die Pixelwerte bleiben aber unverändert. Der Browser liest
sie dann als sRGB — das Thumbnail wirkt **flau und blass**, obwohl das Original
gut aussieht.

Das Plugin rechnet solche Bilder vor der Verarbeitung nach sRGB um. Das
Thumbnail sieht danach aus wie das Original.

Nur die Thumbnails werden verändert. Die Originaldateien bleiben unangetastet.

## Voraussetzungen

- Kirby mit dem Standardtreiber `gd` (die Voreinstellung für Thumbnails).
- Auf dem Server **ImageMagick** (Programm `convert`) und die PHP-Funktion
  `exec()`.

Fehlt eines von beiden, passiert nichts Schlimmes: Das Plugin bleibt dann
stumm und Kirby erzeugt Thumbnails wie ohne Plugin. Ein Fehler oder eine
Warnung erscheint dafür nicht.

## Installation

**Mit Composer**

    composer require kdjfs/srgb-thumbs

Der `getkirby/composer-installer` legt das Plugin nach `site/plugins/` ab.

**Ohne Composer**

Das Verzeichnis nach `site/plugins/srgb-thumbs/` kopieren. Die Klassen lädt das
Plugin selbst, ein Autoloader ist nicht nötig.

Eine Einstellung ist nicht erforderlich.

## Optionen

In `site/config/config.php`:

    'kdjfs.srgb-thumbs.bin' => 'convert',

`bin` ist das ImageMagick-Programm, Standard ist `convert`. Bei ImageMagick 7
heißt das Programm `magick`:

    'kdjfs.srgb-thumbs.bin' => 'magick',

## So arbeitet es

Das Plugin ersetzt Kirbys `gd`-Treiber durch eine Variante, die jedes
Thumbnail vor dem Skalieren prüft. Umgerechnet wird nur, wenn alle drei Punkte
zutreffen:

1. Das Bild ist ein **JPEG** oder **PNG**. Für WebP-Thumbnails gilt das für das
   Originalbild.
2. Es hat ein **eingebettetes Farbprofil**.
3. Das Profil ist **nicht sRGB**.

Alle anderen Bilder laufen unverändert durch. Umgerechnet wird per ImageMagick
mit relativ farbmetrischer Umrechnung und Schwarzpunktkompensation, danach
skaliert Kirby wie gewohnt.

## Grenzen

- **Bereits erzeugte Thumbnails** bleiben, wie sie sind. Um ein altes, flaues
  Thumbnail neu zu erzeugen, muss es gelöscht werden (Ordner `media/`), Kirby
  legt es beim nächsten Aufruf neu an.
- **Andere Formate** wie TIFF, GIF oder HEIC werden nicht umgerechnet.
- **Anderer Treiber:** Wer in der Config `thumbs.driver` auf `im` stellt,
  nutzt ImageMagick ohnehin selbst. Das Plugin greift dort nicht ein.
- Ob ein Profil sRGB ist, erkennt das Plugin am Text „sRGB“ im Kopf der
  Bilddatei. Ein sRGB-Profil mit abweichender Bezeichnung wird deshalb als
  fremd behandelt und einmal nach sRGB umgerechnet.

## Lizenz

MIT — siehe [LICENSE](LICENSE).
