# sRGB Thumbs

![Keeps the correct colors of photos with a non-sRGB color profile when Kirby generates thumbnails](headerimage.png)

[![Deutsche Fassung](https://img.shields.io/badge/Lang-DE-D2AA26?style=for-the-badge&labelColor=555555)](README.de.md)

[![Latest version](https://img.shields.io/packagist/v/kdjfs/srgb-thumbs?style=for-the-badge&labelColor=555555)](https://packagist.org/packages/kdjfs/srgb-thumbs)
[![Tests](https://img.shields.io/github/actions/workflow/status/kdjfs-design/kirby-srgb-thumbs/tests.yml?style=for-the-badge&labelColor=555555&label=Tests)](https://github.com/kdjfs-design/kirby-srgb-thumbs/actions/workflows/tests.yml)
[![License](https://img.shields.io/packagist/l/kdjfs/srgb-thumbs?style=for-the-badge&labelColor=555555)](LICENSE)

Keeps the correct colors of photos with a non-sRGB color profile (e.g.
ProPhoto RGB, Adobe RGB, Display P3 — common in camera RAWs and photos
exported from recent iPhones) when Kirby generates thumbnails.

## Why

Kirby's default `gd` thumbnail driver reads the raw pixel values of an image
but discards any embedded ICC color profile — it doesn't convert the colors,
it just ignores the profile. A photo exported in ProPhoto RGB or Display P3
has noticeably more saturated values than the same color would need in sRGB.
Once that profile is silently dropped, the pixel values get reinterpreted as
sRGB and the thumbnail looks washed out compared to the original.

This plugin swaps in a `gd` driver variant that detects a non-sRGB embedded
profile and converts the image to sRGB (via ImageMagick) before Kirby
processes it as usual.

## Requirements

- Kirby 5.2+ or Kirby 6
- PHP 8.2 to 8.5
- [ImageMagick](https://imagemagick.org/) (the `convert` binary) available on
  the server, and `exec()` not disabled via `disable_functions`

Without ImageMagick, or with `exec()` disabled, the plugin does nothing and
Kirby behaves exactly as it would without it — no errors, just no color
conversion.

## Installation

```bash
composer require kdjfs/srgb-thumbs
```

Or download this repository and copy it to `site/plugins/srgb-thumbs`.

## Options

```php
// site/config/config.php
return [
    'kdjfs.srgb-thumbs.bin' => 'convert',
];
```

| Option | Default | Description |
|---|---|---|
| `bin` | `convert` | The ImageMagick command to call. Change this if `convert` isn't on your `PATH` or you need to point at a specific binary (e.g. `/usr/bin/convert7`). |

## What it does, step by step

1. Detects whether the file is actually a JPEG or PNG by its content (not its
   extension — Kirby copies the source file with a `.webp` extension before
   generating a WebP thumbnail, while the content is still JPEG/PNG).
2. Checks whether it carries an embedded ICC profile that isn't already
   sRGB. If there's no profile, or it's already sRGB, nothing happens.
3. Only then calls ImageMagick to convert the file to sRGB (relative
   colorimetric intent with black-point compensation), replacing the
   temporary copy Kirby made for the thumbnail — your original file on disk
   is never touched.
4. Kirby's normal `gd` processing (resizing, cropping, …) continues as usual.

## License

MIT — see [LICENSE](LICENSE).
