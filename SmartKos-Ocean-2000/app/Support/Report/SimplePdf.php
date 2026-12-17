<?php

namespace App\Support\Report;

/**
 * Penulis PDF sederhana tanpa pustaka tambahan: teks (Helvetica), kotak, dan garis.
 * Koordinat memakai satuan poin dengan titik (0,0) di kiri atas halaman A4.
 */
class SimplePdf
{
    public const WIDTH = 595.28;

    public const HEIGHT = 841.89;

    /** Lebar huruf Helvetica (per 1000 em) untuk karakter ASCII 32-126. */
    private const REGULAR = [278, 278, 355, 556, 556, 889, 667, 191, 333, 333, 389, 584, 278, 333, 278, 278, 556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 278, 278, 584, 584, 584, 556, 1015, 667, 667, 722, 722, 667, 611, 778, 722, 278, 500, 667, 556, 833, 722, 778, 667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 278, 278, 278, 469, 556, 333, 556, 556, 500, 556, 556, 278, 556, 556, 222, 222, 500, 222, 833, 556, 556, 556, 556, 333, 500, 278, 556, 500, 722, 500, 500, 500, 334, 260, 334, 584];

    /** Lebar huruf Helvetica-Bold (per 1000 em) untuk karakter ASCII 32-126. */
    private const BOLD = [278, 333, 474, 556, 556, 889, 722, 238, 333, 333, 389, 584, 278, 333, 278, 278, 556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 333, 333, 584, 584, 584, 611, 975, 722, 722, 722, 722, 667, 611, 778, 722, 278, 556, 722, 611, 833, 722, 778, 667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 333, 278, 333, 584, 556, 333, 556, 611, 556, 611, 556, 333, 611, 611, 278, 278, 556, 278, 889, 611, 611, 611, 611, 389, 556, 333, 611, 556, 778, 556, 556, 500, 389, 280, 389, 584];

    /** @var array<int, array<int, string>> */
    private array $pages = [];

    private int $current = -1;

    private string $title = 'Dokumen';

    /** @var (callable(SimplePdf, int, int): void)|null */
    private $footer = null;

    public function setTitle(string $title): static
    {
        $this->title = $title;

        return $this;
    }

    /**
     * @param  callable(SimplePdf, int, int): void  $callback  menerima (pdf, nomorHalaman, totalHalaman)
     */
    public function setFooter(callable $callback): static
    {
        $this->footer = $callback;

        return $this;
    }

    public function addPage(): int
    {
        $this->pages[] = [];
        $this->current = count($this->pages) - 1;

        return $this->current + 1;
    }

    public function pageCount(): int
    {
        return count($this->pages);
    }

    public function textWidth(string $text, float $size, bool $bold = false): float
    {
        $table = $bold ? self::BOLD : self::REGULAR;
        $width = 0;

        foreach (str_split($this->encode($text)) as $char) {
            $code = ord($char);
            $width += ($code >= 32 && $code <= 126) ? $table[$code - 32] : 556;
        }

        return $width * $size / 1000;
    }

    /**
     * Memotong teks dengan "..." bila melebihi lebar maksimum.
     */
    public function fit(string $text, float $size, float $maxWidth, bool $bold = false): string
    {
        if ($this->textWidth($text, $size, $bold) <= $maxWidth) {
            return $text;
        }

        while ($text !== '' && $this->textWidth($text.'...', $size, $bold) > $maxWidth) {
            $text = mb_substr($text, 0, -1);
        }

        return rtrim($text).'...';
    }

    /**
     * @param  array{0: int, 1: int, 2: int}  $color  RGB 0-255
     */
    public function text(float $x, float $y, string $text, float $size = 10, bool $bold = false, array $color = [30, 41, 59], string $align = 'left'): void
    {
        if ($text === '') {
            return;
        }

        $width = $this->textWidth($text, $size, $bold);
        $x = match ($align) {
            'right' => $x - $width,
            'center' => $x - $width / 2,
            default => $x,
        };

        $this->add(sprintf(
            'BT /%s %s Tf %s rg %s %s Td (%s) Tj ET',
            $bold ? 'F2' : 'F1',
            $this->n($size),
            $this->rgb($color),
            $this->n($x),
            $this->n(self::HEIGHT - $y),
            $this->escape($this->encode($text)),
        ));
    }

    /**
     * @param  array{0: int, 1: int, 2: int}|null  $fill
     * @param  array{0: int, 1: int, 2: int}|null  $stroke
     */
    public function rect(float $x, float $y, float $w, float $h, ?array $fill = null, ?array $stroke = null, float $lineWidth = 0.6): void
    {
        $ops = '';

        if ($fill) {
            $ops .= $this->rgb($fill).' rg ';
        }

        if ($stroke) {
            $ops .= $this->rgb($stroke, true).' RG '.$this->n($lineWidth).' w ';
        }

        $paint = $fill && $stroke ? 'B' : ($fill ? 'f' : 'S');

        $this->add(sprintf('%s%s %s %s %s re %s', $ops, $this->n($x), $this->n(self::HEIGHT - $y - $h), $this->n($w), $this->n($h), $paint));
    }

    /**
     * @param  array{0: int, 1: int, 2: int}  $color
     */
    public function line(float $x1, float $y1, float $x2, float $y2, array $color = [226, 232, 240], float $width = 0.6): void
    {
        $this->add(sprintf(
            '%s RG %s w %s %s m %s %s l S',
            $this->rgb($color, true),
            $this->n($width),
            $this->n($x1),
            $this->n(self::HEIGHT - $y1),
            $this->n($x2),
            $this->n(self::HEIGHT - $y2),
        ));
    }

    public function output(): string
    {
        $total = count($this->pages);

        if ($this->footer) {
            for ($i = 0; $i < $total; $i++) {
                $this->current = $i;
                ($this->footer)($this, $i + 1, $total);
            }
        }

        // Objek: 1 Catalog, 2 Pages, 3 Helvetica, 4 Helvetica-Bold, 5 Info, lalu pasangan Page + Content per halaman.
        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $kids = [];

        for ($i = 0; $i < $total; $i++) {
            $kids[] = (6 + $i * 2).' 0 R';
        }

        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', $kids).'] /Count '.$total.' >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        $objects[5] = '<< /Title ('.$this->escape($this->encode($this->title)).') /Producer (SmartKos) >>';

        foreach ($this->pages as $i => $ops) {
            $pageId = 6 + $i * 2;
            $contentId = $pageId + 1;
            $stream = gzcompress(implode("\n", $ops), 6);

            $objects[$pageId] = sprintf(
                '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %s %s] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents %d 0 R >>',
                $this->n(self::WIDTH),
                $this->n(self::HEIGHT),
                $contentId,
            );
            $objects[$contentId] = '<< /Length '.strlen($stream)." /Filter /FlateDecode >>\nstream\n".$stream."\nendstream";
        }

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];

        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id." 0 obj\n".$body."\nendobj\n";
        }

        $xref = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 {$count}\n0000000000 65535 f \n";

        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R /Info 5 0 R >>\nstartxref\n{$xref}\n%%EOF";

        return $pdf;
    }

    private function add(string $operation): void
    {
        if ($this->current < 0) {
            $this->addPage();
        }

        $this->pages[$this->current][] = $operation;
    }

    private function encode(string $text): string
    {
        $text = str_replace(["\u{2013}", "\u{2014}", "\u{00B7}", "\u{2026}"], ['-', '-', '-', '...'], $text);

        return (string) mb_convert_encoding($text, 'Windows-1252', 'UTF-8');
    }

    private function escape(string $text): string
    {
        return str_replace(['\\', '(', ')', "\r"], ['\\\\', '\\(', '\\)', ''], $text);
    }

    private function n(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.') ?: '0';
    }

    /**
     * @param  array{0: int, 1: int, 2: int}  $color
     */
    private function rgb(array $color, bool $stroke = false): string
    {
        return implode(' ', array_map(fn (int $channel): string => $this->n($channel / 255), $color));
    }
}
