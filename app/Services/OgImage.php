<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;

/**
 * Images d'aperçu Open Graph (1200×630) générées avec GD : titre, surtitre,
 * étiquettes et signature. Mises en cache sur disque selon leur contenu,
 * régénérées automatiquement dès qu'un texte change.
 */
class OgImage
{
    public const WIDTH = 1200;

    public const HEIGHT = 630;

    private const FONT_DIR = 'vendor/dompdf/dompdf/lib/fonts/';

    /**
     * @param  list<string>  $tags
     * @return string chemin absolu du PNG
     */
    public function render(string $title, string $kicker, array $tags, string $signature, ?string $subtitle = null): string
    {
        $tags = array_slice(array_values(array_filter($tags)), 0, 5);
        $key = sha1(json_encode([3, $title, $kicker, $tags, $signature, $subtitle]));
        $path = 'og/'.$key.'.png';
        $disk = Storage::disk('local');

        if (! $disk->exists($path)) {
            $disk->put($path, $this->draw($title, $kicker, $tags, $signature, $subtitle));
        }

        return $disk->path($path);
    }

    private function draw(string $title, string $kicker, array $tags, string $signature, ?string $subtitle): string
    {
        $img = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
        imageantialias($img, true);

        // Dégradé diagonal indigo → ardoise (couleurs du site).
        for ($y = 0; $y < self::HEIGHT; $y++) {
            $t = $y / self::HEIGHT;
            $color = imagecolorallocate($img, (int) (30 - 15 * $t), (int) (27 + 0 * $t), (int) (75 - 33 * $t));
            imageline($img, 0, $y, self::WIDTH, $y, $color);
        }
        $accent = imagecolorallocate($img, 99, 102, 241);
        $accentSoft = imagecolorallocatealpha($img, 99, 102, 241, 100);
        imagefilledellipse($img, 1120, 40, 520, 520, $accentSoft);
        imagefilledrectangle($img, 0, 0, 14, self::HEIGHT, $accent);

        $white = imagecolorallocate($img, 255, 255, 255);
        $muted = imagecolorallocate($img, 199, 210, 254);
        $tagBg = imagecolorallocatealpha($img, 255, 255, 255, 105);

        $bold = $this->font('DejaVuSans-Bold.ttf');
        $regular = $this->font('DejaVuSans.ttf');
        $x = 80;

        // Surtitre
        imagettftext($img, 22, 0, $x, 110, $muted, $bold, mb_strtoupper($kicker));

        // Titre : taille adaptée à la longueur, 3 lignes maximum.
        $size = mb_strlen($title) > 55 ? 44 : (mb_strlen($title) > 32 ? 52 : 62);
        $lines = $this->wrap($title, $bold, $size, self::WIDTH - 2 * $x, 3);
        $y = 110 + 40 + (int) ($size * 1.25);
        foreach ($lines as $line) {
            imagettftext($img, $size, 0, $x, $y, $white, $bold, $line);
            $y += (int) ($size * 1.35);
        }

        if ($subtitle) {
            foreach ($this->wrap($subtitle, $regular, 22, self::WIDTH - 2 * $x, 2) as $line) {
                imagettftext($img, 22, 0, $x, $y, $muted, $regular, $line);
                $y += 34;
            }
        }

        // Étiquettes (technologies, thèmes)
        $tx = $x;
        foreach ($tags as $tag) {
            $box = imagettfbbox(18, 0, $regular, $tag);
            $w = $box[2] - $box[0] + 32;
            if ($tx + $w > self::WIDTH - $x) {
                break;
            }
            imagefilledrectangle($img, $tx, 470, $tx + $w, 512, $tagBg);
            imagettftext($img, 18, 0, $tx + 16, 499, $white, $regular, $tag);
            $tx += $w + 12;
        }

        // Signature
        imageline($img, $x, 548, self::WIDTH - $x, 548, $accentSoft);
        imagettftext($img, 24, 0, $x, 592, $white, $bold, $this->fit($signature, $bold, 24, self::WIDTH - 2 * $x));

        ob_start();
        imagepng($img, null, 6);
        imagedestroy($img);

        return (string) ob_get_clean();
    }

    /** @return list<string> */
    private function wrap(string $text, string $font, int $size, int $maxWidth, int $maxLines): array
    {
        $lines = [];
        $current = '';
        foreach (preg_split('/\s+/u', trim($text)) as $word) {
            $candidate = $current === '' ? $word : $current.' '.$word;
            if ($this->width($candidate, $font, $size) <= $maxWidth || $current === '') {
                $current = $candidate;
            } else {
                $lines[] = $current;
                $current = $word;
            }
        }
        if ($current !== '') {
            $lines[] = $current;
        }

        if (count($lines) > $maxLines) {
            $lines = array_slice($lines, 0, $maxLines);
            $lines[$maxLines - 1] = $this->fit($lines[$maxLines - 1].'…', $font, $size, $maxWidth);
        }

        return array_map(fn ($l) => $this->fit($l, $font, $size, $maxWidth), $lines);
    }

    private function fit(string $text, string $font, int $size, int $maxWidth): string
    {
        while (mb_strlen($text) > 1 && $this->width($text, $font, $size) > $maxWidth) {
            $text = rtrim(mb_substr($text, 0, -2)).'…';
        }

        return $text;
    }

    private function width(string $text, string $font, int $size): int
    {
        $box = imagettfbbox($size, 0, $font, $text);

        return $box[2] - $box[0];
    }

    private function font(string $file): string
    {
        return base_path(self::FONT_DIR.$file);
    }
}
