<?php

namespace App\Support\Report;

use RuntimeException;
use ZipArchive;

/**
 * Penulis berkas Excel (.xlsx) sederhana tanpa pustaka tambahan.
 * Sel berupa nilai biasa atau ['v' => nilai, 's' => gaya] dengan gaya:
 * header, title, bold, money, money_bold, date, percent.
 */
class SimpleXlsx
{
    private const STYLES = ['default' => 0, 'header' => 1, 'money' => 2, 'date' => 3, 'bold' => 4, 'percent' => 5, 'title' => 6, 'money_bold' => 7];

    /** @var array<int, array{name: string, rows: array<int, array<int, mixed>>, widths: array<int, float>, freeze: bool}> */
    private array $sheets = [];

    /**
     * @param  array<int, array<int, mixed>>  $rows
     * @param  array<int, float>  $widths  lebar kolom per indeks
     */
    public function addSheet(string $name, array $rows, array $widths = [], bool $freezeHeader = false): static
    {
        $clean = trim((string) preg_replace('/[\[\]:*?\/\\\\]/', ' ', $name));
        $this->sheets[] = [
            'name' => mb_substr($clean !== '' ? $clean : 'Sheet'.(count($this->sheets) + 1), 0, 31),
            'rows' => $rows,
            'widths' => $widths,
            'freeze' => $freezeHeader,
        ];

        return $this;
    }

    public function output(): string
    {
        if ($this->sheets === []) {
            throw new RuntimeException('Tidak ada lembar kerja.');
        }

        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Tidak bisa membuat berkas Excel.');
        }

        $overrides = '';
        $sheetEntries = '';
        $relationships = '';

        foreach ($this->sheets as $i => $sheet) {
            $n = $i + 1;
            $overrides .= '<Override PartName="/xl/worksheets/sheet'.$n.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            $sheetEntries .= '<sheet name="'.$this->e($sheet['name']).'" sheetId="'.$n.'" r:id="rId'.$n.'"/>';
            $relationships .= '<Relationship Id="rId'.$n.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.$n.'.xml"/>';
            $zip->addFromString('xl/worksheets/sheet'.$n.'.xml', $this->sheetXml($sheet));
        }

        $styleRel = count($this->sheets) + 1;
        $relationships .= '<Relationship Id="rId'.$styleRel.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'.$overrides.'</Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>'.$sheetEntries.'</sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'.$relationships.'</Relationships>');
        $zip->addFromString('xl/styles.xml', $this->stylesXml());
        $zip->close();

        $bytes = (string) file_get_contents($path);
        @unlink($path);

        return $bytes;
    }

    /**
     * @param  array{name: string, rows: array<int, array<int, mixed>>, widths: array<int, float>, freeze: bool}  $sheet
     */
    private function sheetXml(array $sheet): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';

        if ($sheet['freeze']) {
            $xml .= '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>';
        }

        if ($sheet['widths'] !== []) {
            $xml .= '<cols>';
            foreach ($sheet['widths'] as $index => $width) {
                $col = $index + 1;
                $xml .= '<col min="'.$col.'" max="'.$col.'" width="'.$width.'" customWidth="1"/>';
            }
            $xml .= '</cols>';
        }

        $xml .= '<sheetData>';

        foreach ($sheet['rows'] as $r => $row) {
            $xml .= '<row r="'.($r + 1).'">';

            foreach (array_values($row) as $c => $cell) {
                $ref = $this->column($c).($r + 1);
                $style = 'default';
                $value = $cell;

                if (is_array($cell)) {
                    $value = $cell['v'] ?? null;
                    $style = $cell['s'] ?? 'default';
                }

                $s = self::STYLES[$style] ?? 0;

                if ($value === null || $value === '') {
                    continue;
                }

                if ($style === 'date' && ! is_numeric($value)) {
                    $xml .= '<c r="'.$ref.'" s="'.$s.'"><v>'.$this->serial((string) ($value instanceof \DateTimeInterface ? $value->format('Y-m-d') : $value)).'</v></c>';
                } elseif ($style === 'date' && $value instanceof \DateTimeInterface) {
                    $xml .= '<c r="'.$ref.'" s="'.$s.'"><v>'.$this->serial($value->format('Y-m-d')).'</v></c>';
                } elseif (is_int($value) || is_float($value)) {
                    $xml .= '<c r="'.$ref.'" s="'.$s.'"><v>'.(is_float($value) ? rtrim(rtrim(number_format($value, 4, '.', ''), '0'), '.') : $value).'</v></c>';
                } elseif ($value instanceof \DateTimeInterface) {
                    $xml .= '<c r="'.$ref.'" s="'.self::STYLES['date'].'"><v>'.$this->serial($value->format('Y-m-d')).'</v></c>';
                } else {
                    $xml .= '<c r="'.$ref.'" t="inlineStr" s="'.$s.'"><is><t xml:space="preserve">'.$this->e((string) $value).'</t></is></c>';
                }
            }

            $xml .= '</row>';
        }

        return $xml.'</sheetData></worksheet>';
    }

    private function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<numFmts count="3"><numFmt numFmtId="164" formatCode="&quot;Rp&quot; #,##0"/><numFmt numFmtId="165" formatCode="dd/mm/yyyy"/><numFmt numFmtId="166" formatCode="0.0&quot;%&quot;"/></numFmts>'
            .'<fonts count="4"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font><font><b/><sz val="14"/><color rgb="FF0B3A82"/><name val="Calibri"/></font></fonts>'
            .'<fills count="4"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF0B3A82"/><bgColor indexed="64"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FFEAF2FB"/><bgColor indexed="64"/></patternFill></fill></fills>'
            .'<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="8">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="2" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/>'
            .'<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            .'<xf numFmtId="165" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            .'<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            .'<xf numFmtId="166" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            .'<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            .'<xf numFmtId="164" fontId="1" fillId="3" borderId="0" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1"/>'
            .'</cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
    }

    private function column(int $index): string
    {
        $name = '';
        $index++;

        while ($index > 0) {
            $mod = ($index - 1) % 26;
            $name = chr(65 + $mod).$name;
            $index = intdiv($index - $mod - 1, 26);
        }

        return $name;
    }

    private function serial(string $date): string
    {
        return (string) ((int) floor(strtotime($date.' 00:00:00 UTC') / 86400) + 25569);
    }

    private function e(string $text): string
    {
        return htmlspecialchars((string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $text), ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
