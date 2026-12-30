<?php

namespace App\Services;

use RuntimeException;
use ZipArchive;

class SimpleXlsxBuilder
{
    public const STYLE_DEFAULT = 0;

    public const STYLE_TITLE = 1;

    public const STYLE_SUBTITLE = 2;

    public const STYLE_HEADER = 3;

    public const STYLE_CELL = 4;

    public const STYLE_CURRENCY = 5;

    public const STYLE_TOTAL_LABEL = 6;

    public const STYLE_TOTAL_CURRENCY = 7;

    public const STYLE_INTEGER = 8;

    /**
     * @var list<array{name: string, rows: iterable}>
     */
    protected array $sheets = [];

    /**
     * Add a new worksheet.
     *
     * @param  iterable<list<array{value: string|int|float|null, type?: string, style?: int}|string|int|float|null>>  $rows
     */
    public function addSheet(string $name, iterable $rows): self
    {
        $this->sheets[] = [
            'name' => $this->sanitizeSheetName($name),
            'rows' => $rows,
        ];

        return $this;
    }

    private function normalizedRows(iterable $rows): \Generator
    {
        foreach ($rows as $row) {
            $normalizedRow = [];
            foreach ($row as $cell) {
                if (is_array($cell) && array_key_exists('value', $cell)) {
                    $val = $cell['value'];
                    $type = $cell['type'] ?? (is_int($val) || is_float($val) ? 'n' : 's');
                    $style = $cell['style'] ?? self::STYLE_CELL;
                    $normalizedRow[] = ['value' => $val, 'type' => $type, 'style' => $style];
                } else {
                    $type = is_int($cell) || is_float($cell) ? 'n' : 's';
                    $normalizedRow[] = ['value' => $cell, 'type' => $type, 'style' => self::STYLE_CELL];
                }
            }
            yield $normalizedRow;
        }
    }

    /**
     * Build the XLSX archive and return raw binary content.
     */
    public function build(): string
    {
        if (empty($this->sheets)) {
            $this->addSheet('Sheet1', []);
        }

        $tempPath = tempnam(sys_get_temp_dir(), 'xlsx_');
        if ($tempPath === false) {
            throw new RuntimeException('Unable to create temporary file for XLSX export.');
        }

        $zip = new ZipArchive;
        if ($zip->open($tempPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($tempPath);
            throw new RuntimeException('Unable to initialize XLSX zip archive.');
        }

        $zip->addFromString('[Content_Types].xml', $this->buildContentTypesXml());
        $zip->addFromString('_rels/.rels', $this->buildRootRelsXml());
        $zip->addFromString('xl/workbook.xml', $this->buildWorkbookXml());
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->buildWorkbookRelsXml());
        $zip->addFromString('xl/styles.xml', $this->buildStylesXml());

        $paths = [];
        try {
            foreach ($this->sheets as $index => $sheet) {
                $sheetNumber = $index + 1;
                $path = tempnam(sys_get_temp_dir(), 'sheet_');
                if ($path === false) {
                    throw new RuntimeException('Unable to create worksheet.');
                }
                $paths[] = $path;
                $this->writeWorksheet($sheet['rows'], $path);
                if (! $zip->addFile($path, "xl/worksheets/sheet{$sheetNumber}.xml")) {
                    throw new RuntimeException('Unable to add worksheet.');
                }
            }

            if (! $zip->close()) {
                throw new RuntimeException('Unable to close workbook.');
            }
            $content = file_get_contents($tempPath);
        } finally {
            unset($zip);
            foreach ($paths as $path) {
                @unlink($path);
            }
            @unlink($tempPath);
        }

        if ($content === false) {
            throw new RuntimeException('Unable to read generated XLSX content.');
        }

        return $content;
    }

    protected function sanitizeSheetName(string $name): string
    {
        $clean = preg_replace('/[\\\\\/\?\*\[\]\:]/', '', trim($name)) ?: 'Sheet';

        return mb_substr($clean, 0, 31);
    }

    protected function escapeXml(string $value): string
    {
        $cleaned = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $value) ?? '';

        return htmlspecialchars($cleaned, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    protected function columnLetter(int $index): string
    {
        $letter = '';
        $num = $index + 1;
        while ($num > 0) {
            $mod = ($num - 1) % 26;
            $letter = chr(65 + $mod).$letter;
            $num = (int) (($num - $mod) / 26);
        }

        return $letter;
    }

    protected function buildContentTypesXml(): string
    {
        $overrides = '';
        foreach ($this->sheets as $index => $sheet) {
            $num = $index + 1;
            $overrides .= '<Override PartName="/xl/worksheets/sheet'.$num.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .$overrides
            .'</Types>';
    }

    protected function buildRootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    protected function buildWorkbookXml(): string
    {
        $sheetNodes = '';
        foreach ($this->sheets as $index => $sheet) {
            $num = $index + 1;
            $name = $this->escapeXml($sheet['name']);
            $sheetNodes .= '<sheet name="'.$name.'" sheetId="'.$num.'" r:id="rId'.$num.'"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets>'.$sheetNodes.'</sheets>'
            .'</workbook>';
    }

    protected function buildWorkbookRelsXml(): string
    {
        $rels = '';
        foreach ($this->sheets as $index => $sheet) {
            $num = $index + 1;
            $rels .= '<Relationship Id="rId'.$num.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.$num.'.xml"/>';
        }

        $styleRelId = count($this->sheets) + 1;
        $rels .= '<Relationship Id="rId'.$styleRelId.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .$rels
            .'</Relationships>';
    }

    protected function buildStylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<numFmts count="1">'
            .'<numFmt numFmtId="164" formatCode="#,##0"/>'
            .'</numFmts>'
            .'<fonts count="4">'
            .'<font><sz val="10"/><color rgb="FF1E293B"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="13"/><color rgb="FF0F172A"/><name val="Calibri"/></font>'
            .'<font><i/><sz val="10"/><color rgb="FF64748B"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="10"/><color rgb="FF0F172A"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="4">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFEFF6FF"/><bgColor indexed="64"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFF8FAFC"/><bgColor indexed="64"/></patternFill></fill>'
            .'</fills>'
            .'<borders count="2">'
            .'<border><left/><right/><top/><bottom/><diagonal/></border>'
            .'<border>'
            .'<left style="thin"><color rgb="FFE2E8F0"/></left>'
            .'<right style="thin"><color rgb="FFE2E8F0"/></right>'
            .'<top style="thin"><color rgb="FFE2E8F0"/></top>'
            .'<bottom style="thin"><color rgb="FFE2E8F0"/></bottom>'
            .'<diagonal/>'
            .'</border>'
            .'</borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="9">'
            // 0: DEFAULT
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            // 1: TITLE
            .'<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            // 2: SUBTITLE
            .'<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            // 3: HEADER
            .'<xf numFmtId="0" fontId="3" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            // 4: CELL
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            // 5: CURRENCY
            .'<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            // 6: TOTAL_LABEL
            .'<xf numFmtId="0" fontId="3" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            // 7: TOTAL_CURRENCY
            .'<xf numFmtId="164" fontId="3" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            // 8: INTEGER
            .'<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .'</cellXfs>'
            .'</styleSheet>';
    }

    private function writeWorksheet(iterable $rows, string $path): void
    {
        $colWidths = [];
        $body = tmpfile();
        $output = fopen($path, 'wb');
        if (! $body || ! $output) {
            throw new RuntimeException('Unable to open worksheet streams.');
        }

        foreach ($this->normalizedRows($rows) as $rowIndex => $row) {
            $rowNum = $rowIndex + 1;
            $cellsXml = '';

            foreach ($row as $colIndex => $cell) {
                $ref = $this->columnLetter($colIndex).$rowNum;
                $style = $cell['style'];
                $val = $cell['value'];

                $displayLen = mb_strlen((string) ($val ?? ''));
                if ($style === self::STYLE_CURRENCY || $style === self::STYLE_TOTAL_CURRENCY) {
                    $displayLen = max($displayLen + 4, 14);
                }
                $colWidths[$colIndex] = max($colWidths[$colIndex] ?? 10, min($displayLen + 4, 48));

                if ($val === null || $val === '') {
                    $cellsXml .= '<c r="'.$ref.'" s="'.$style.'"/>';
                } elseif ($cell['type'] === 'n' && is_numeric($val)) {
                    $cellsXml .= '<c r="'.$ref.'" s="'.$style.'"><v>'.$val.'</v></c>';
                } else {
                    $escaped = $this->escapeXml((string) $val);
                    $cellsXml .= '<c r="'.$ref.'" t="inlineStr" s="'.$style.'"><is><t xml:space="preserve">'.$escaped.'</t></is></c>';
                }
            }

            $xml = '<row r="'.$rowNum.'">'.$cellsXml.'</row>';
            if (fwrite($body, $xml) !== strlen($xml)) {
                throw new RuntimeException('Unable to write worksheet row.');
            }
        }

        $colsXml = '';
        if (! empty($colWidths)) {
            ksort($colWidths);
            $colsXml = '<cols>';
            foreach ($colWidths as $colIdx => $width) {
                $colNum = $colIdx + 1;
                $colsXml .= '<col min="'.$colNum.'" max="'.$colNum.'" width="'.$width.'" customWidth="1"/>';
            }
            $colsXml .= '</cols>';
        }

        $header = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .$colsXml.'<sheetData>';
        $footer = '</sheetData></worksheet>';
        $length = ftell($body);
        rewind($body);
        if (fwrite($output, $header) !== strlen($header)
            || stream_copy_to_stream($body, $output) !== $length
            || fwrite($output, $footer) !== strlen($footer)) {
            throw new RuntimeException('Unable to write worksheet.');
        }
        fclose($body);
        fclose($output);
    }
}
