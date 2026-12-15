<?php

namespace App\Support\Xlsx;

use RuntimeException;
use ZipArchive;

/**
 * Writes a one-sheet .xlsx straight to disk, row by row.
 *
 * PhpSpreadsheet builds an object for every cell and only writes the file at the end, which is
 * what made big exports run past the time limit. Here each row is turned into XML text and
 * appended to a temp file at once, so memory stays flat and a 100,000-row sheet takes seconds.
 * Text is written as inline strings (no shared string table to build). The first row is a bold
 * heading row, frozen, with a filter on every column.
 */
class XlsxWriter
{
    public const TEXT = 'text';
    public const NUMBER = 'number';
    public const MONEY = 'money';

    /** Excel's limit, heading row included. */
    public const MAX_ROWS = 1048576;

    private const MAX_CELL_LENGTH = 32767;
    private const FLUSH_BYTES = 1000000;

    private const STYLE_HEADER = 1;
    private const STYLE_MONEY = 2;

    private const NS = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
    private const REL_NS = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    /** @var resource */
    private $sheet;

    private string $sheetPath;

    private string $buffer = '';

    /** Rows written so far, heading row included. */
    private int $rows = 0;

    /** @var string[] column letters, by position */
    private array $letters = [];

    /** @var string[] cell type, by position */
    private array $types = [];

    /** @var string[] start of each cell's tag, by position: `<c r="A` */
    private array $heads = [];

    /** @var string[] start of a money cell's tag, by position */
    private array $moneyHeads = [];

    /** @var array<string, string> finished text-cell endings, by text; repeated values are escaped once */
    private array $cellTails = [];

    private string $sheetName;

    /** @var array<int, array{0: string, 1: mixed}>|null label and value rows of the optional second sheet */
    private ?array $summary = null;

    /**
     * Add a second sheet, "Summary", of label / value rows (what the file holds, the filters, who
     * made it). Without this the workbook has the one data sheet, as before.
     *
     * @param array<int, array{0: string, 1: mixed}> $rows a one-item row ["Heading"] is written bold
     */
    public function setSummary(array $rows): void
    {
        $this->summary = $rows;
    }
    /**
     * @param array<int, array{0: string, 1: string, 2: int|float}> $columns heading, type (TEXT, NUMBER, MONEY), width
     */
    public function __construct(string $sheetName, array $columns, string $directory)
    {
        if ($columns === []) {
            throw new RuntimeException('A sheet needs at least one column.');
        }

        $this->sheetName = $this->safeSheetName($sheetName);

        $path = tempnam($directory, 'xs');
        $handle = $path === false ? false : fopen($path, 'wb');

        if ($handle === false) {
            throw new RuntimeException('Could not create a temporary file for the export.');
        }

        $this->sheetPath = $path;
        $this->sheet = $handle;

        $cols = '';
        $headings = [];

        foreach (array_values($columns) as $index => [$heading, $type, $width]) {
            $this->letters[$index] = self::columnLetter($index);
            $this->types[$index] = $type;
            $this->heads[$index] = '<c r="' . $this->letters[$index];
            $this->moneyHeads[$index] = $type === self::MONEY ? ' s="' . self::STYLE_MONEY . '"' : '';
            $headings[$index] = $heading;

            $position = $index + 1;
            $cols .= '<col min="' . $position . '" max="' . $position . '" width="' . $width . '" customWidth="1"/>';
        }

        $this->buffer = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="' . self::NS . '">'
            . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="15"/>'
            . '<cols>' . $cols . '</cols>'
            . '<sheetData>';

        $row = '<row r="1">';

        foreach ($headings as $index => $heading) {
            $row .= '<c r="' . $this->letters[$index] . '1" s="' . self::STYLE_HEADER . '" t="inlineStr"><is><t>'
                . self::escape($heading) . '</t></is></c>';
        }

        $this->buffer .= $row . '</row>';
        $this->rows = 1;
    }

    /** True while the sheet has room; false once Excel's row limit is reached (the row is not written). */
    public function addRow(array $values): bool
    {
        if ($this->rows >= self::MAX_ROWS) {
            return false;
        }

        $this->rows++;
        $row = $this->rows;
        $xml = '<row r="' . $row . '">';

        foreach ($this->types as $index => $type) {
            $value = $values[$index] ?? null;

            if ($value === null || $value === '') {
                continue;
            }

            if ($type !== self::TEXT && ($number = self::number($value)) !== null) {
                $xml .= $this->heads[$index] . $row . '"' . $this->moneyHeads[$index] . '><v>' . $number . '</v></c>';

                continue;
            }

            $text = (string)$value;
            $tail = $this->cellTails[$text] ?? null;

            if ($tail === null) {
                $tail = self::textTail($text);

                if (strlen($text) <= 120) {
                    if (count($this->cellTails) >= 20000) {
                        $this->cellTails = [];
                    }

                    $this->cellTails[$text] = $tail;
                }
            }

            $xml .= $this->heads[$index] . $row . $tail;
        }

        $this->buffer .= $xml . '</row>';

        if (strlen($this->buffer) >= self::FLUSH_BYTES) {
            $this->flush();
        }

        return true;
    }

    /** Data rows written, not counting the heading. */
    public function dataRows(): int
    {
        return max(0, $this->rows - 1);
    }

    /** Close the sheet and pack the workbook into $outputPath. */
    public function save(string $outputPath): void
    {
        $lastColumn = $this->letters[count($this->letters) - 1];

        $this->buffer .= '</sheetData><autoFilter ref="A1:' . $lastColumn . $this->rows . '"/></worksheet>';
        $this->flush();
        fclose($this->sheet);

        $zip = new ZipArchive();

        if ($zip->open($outputPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            $this->discard();

            throw new RuntimeException('Could not create the Excel file.');
        }

        $zip->addFromString('[Content_Types].xml', $this->contentTypes());
        $zip->addFromString('_rels/.rels', $this->rootRelationships());
        $zip->addFromString('xl/workbook.xml', $this->workbook($lastColumn));
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelationships());
        $zip->addFromString('xl/styles.xml', $this->styles());
        $zip->addFile($this->sheetPath, 'xl/worksheets/sheet1.xml');

        if ($this->summary !== null) {
            $zip->addFromString('xl/worksheets/sheet2.xml', $this->summarySheet());
        }
        // The sheet is a huge, very repetitive text: the fastest deflate level shrinks it almost as
        // well as the default and takes a fraction of the time.
        if (method_exists($zip, 'setCompressionName')) {
            $zip->setCompressionName('xl/worksheets/sheet1.xml', ZipArchive::CM_DEFLATE, 1);
        }

        // Nothing is read from the temp sheet until close(), so it is removed afterwards.
        $closed = $zip->close();
        $this->discard();

        if (!$closed) {
            throw new RuntimeException('Could not write the Excel file.');
        }
    }

    /** Remove the temp file when an export is given up half way. */
    public function discard(): void
    {
        if (is_resource($this->sheet)) {
            fclose($this->sheet);
        }

        if (is_file($this->sheetPath)) {
            @unlink($this->sheetPath);
        }
    }

    private function flush(): void
    {
        if ($this->buffer !== '') {
            fwrite($this->sheet, $this->buffer);
            $this->buffer = '';
        }
    }

    private static function columnLetter(int $index): string
    {
        $letters = '';

        for ($number = $index + 1; $number > 0; $number = intdiv($number - 1, 26)) {
            $letters = chr(65 + ($number - 1) % 26) . $letters;
        }

        return $letters;
    }

    /** A number as Excel wants it, or null when the value is not a plain finite number. */
    private static function number(mixed $value): ?string
    {
        if (is_int($value)) {
            return (string)$value;
        }

        if (is_string($value)) {
            // Database decimals arrive as plain digit strings; they can be written as they are.
            if ($value !== '' && strspn($value, '0123456789.-') === strlen($value) && is_numeric($value)) {
                return $value;
            }

            if (!is_numeric($value)) {
                return null;
            }
        } elseif (!is_float($value) && !is_bool($value)) {
            return null;
        }

        $float = (float)$value;

        return is_finite($float) ? json_encode($float) : null;
    }

    /** What follows the cell reference of a text cell: the attributes, the escaped text and the closing tags. */
    private static function textTail(string $text): string
    {
        $open = ($text !== '' && ($text[0] === ' ' || $text[-1] === ' ')) ? '<t xml:space="preserve">' : '<t>';

        return '" t="inlineStr"><is>' . $open . self::escape($text) . '</t></is></c>';
    }

    /** XML text: control characters Excel rejects are dropped, long text is cut at Excel's cell limit. */
    private static function escape(string $text): string
    {
        if (preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', $text)) {
            $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $text);
        }

        if (strlen($text) > self::MAX_CELL_LENGTH) {
            $text = mb_substr($text, 0, self::MAX_CELL_LENGTH);
        }

        return htmlspecialchars($text, ENT_XML1 | ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private function safeSheetName(string $name): string
    {
        $name = trim(preg_replace('/[\\\\\/?*\[\]:\']/', '', $name));

        return $name === '' ? 'Sheet1' : mb_substr($name, 0, 31);
    }

    private function contentTypes(): string
    {
        $summary = $this->summary !== null
            ? '<Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            : '';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . $summary
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';
    }

    private function rootRelationships(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="' . self::REL_NS . '/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private function workbook(string $lastColumn): string
    {
        $name = htmlspecialchars($this->sheetName, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="' . self::NS . '" xmlns:r="' . self::REL_NS . '">'
            . '<sheets><sheet name="' . $name . '" sheetId="1" r:id="rId1"/>'
            . ($this->summary !== null ? '<sheet name="Summary" sheetId="2" r:id="rId3"/>' : '') . '</sheets>'
            . '<definedNames><definedName name="_xlnm._FilterDatabase" localSheetId="0" hidden="1">\'' . $name . '\'!$A$1:$'
            . $lastColumn . '$' . $this->rows . '</definedName></definedNames>'
            . '</workbook>';
    }

    private function workbookRelationships(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="' . self::REL_NS . '/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="' . self::REL_NS . '/styles" Target="styles.xml"/>'
            . ($this->summary !== null ? '<Relationship Id="rId3" Type="' . self::REL_NS . '/worksheet" Target="worksheets/sheet2.xml"/>' : '')
            . '</Relationships>';
    }

    /** The Summary sheet: labels in bold in the first column, values next to them. */
    private function summarySheet(): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="' . self::NS . '">'
            . '<cols><col min="1" max="1" width="26" customWidth="1"/><col min="2" max="2" width="60" customWidth="1"/></cols>'
            . '<sheetData>';

        foreach (array_values($this->summary ?? []) as $index => $line) {
            $row = $index + 1;
            $label = (string)($line[0] ?? '');
            $xml .= '<row r="' . $row . '">';

            if ($label !== '') {
                $xml .= '<c r="A' . $row . '" s="' . self::STYLE_HEADER . '" t="inlineStr"><is>' . ($label[0] === ' ' ? '<t xml:space="preserve">' : '<t>') . self::escape($label) . '</t></is></c>';
            }

            $value = $line[1] ?? null;

            if ($value !== null && $value !== '') {
                if (is_int($value) || is_float($value)) {
                    $style = !empty($line[2]) ? ' s="' . self::STYLE_MONEY . '"' : '';
                    $xml .= '<c r="B' . $row . '"' . $style . '><v>' . json_encode((float)$value) . '</v></c>';
                } else {
                    $xml .= '<c r="B' . $row . '" t="inlineStr"><is><t xml:space="preserve">' . self::escape((string)$value) . '</t></is></c>';
                }
            }

            $xml .= '</row>';
        }

        return $xml . '</sheetData></worksheet>';
    }

    private function styles(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="' . self::NS . '">'
            . '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
            . '<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFE2EFDA"/><bgColor indexed="64"/></patternFill></fill></fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="3">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/>'
            . '<xf numFmtId="4" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            . '</cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            . '</styleSheet>';
    }
}
