<?php

namespace App\Support;

/**
 * Minimal dependency-free XLSX writer & reader (works on shared hosting without extra packages).
 */
class Xlsx
{
    public static function download(string $filename, array $headers, iterable $rows)
    {
        $path = static::write($headers, $rows);
        return response()->download($path, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    public static function write(array $headers, iterable $rows): string
    {
        $esc = fn ($v) => htmlspecialchars((string) $v, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $col = function (int $i) {
            $s = '';
            for ($i++; $i > 0; $i = intdiv($i - 1, 26)) {
                $s = chr(65 + ($i - 1) % 26).$s;
            }
            return $s;
        };
        $xmlRows = '';
        $r = 1;
        foreach (array_merge([$headers], is_array($rows) ? $rows : iterator_to_array($rows)) as $row) {
            $xmlRows .= '<row r="'.$r.'">';
            foreach (array_values((array) $row) as $c => $v) {
                $ref = $col($c).$r;
                $style = $r === 1 ? ' s="1"' : '';
                if (is_int($v) || is_float($v) || (is_string($v) && is_numeric($v) && ! preg_match('/^0\d/', $v) && strlen($v) < 15)) {
                    $xmlRows .= '<c r="'.$ref.'"'.$style.'><v>'.$v.'</v></c>';
                } else {
                    $xmlRows .= '<c r="'.$ref.'" t="inlineStr"'.$style.'><is><t xml:space="preserve">'.$esc($v).'</t></is></c>';
                }
            }
            $xmlRows .= '</row>';
            $r++;
        }
        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip = new \ZipArchive();
        $zip->open($path, \ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Sheet1" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>');
        $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts><fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills><borders count="1"><border/></borders><cellStyleXfs count="1"><xf/></cellStyleXfs><cellXfs count="2"><xf/><xf fontId="1" applyFont="1"/></cellXfs></styleSheet>');
        $zip->addFromString('xl/worksheets/sheet1.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'.$xmlRows.'</sheetData></worksheet>');
        $zip->close();
        return $path;
    }

    /** Read first sheet of an .xlsx or a .csv file into an array of associative rows (keys = header row). */
    public static function read(string $path, ?string $ext = null): array
    {
        $ext = strtolower($ext ?? pathinfo($path, PATHINFO_EXTENSION));
        $rows = $ext === 'csv' || $ext === 'txt' ? static::readCsv($path) : static::readXlsx($path);
        if (! $rows) {
            return [];
        }
        $head = array_map(fn ($h) => strtolower(trim(preg_replace('/\s+/', '_', (string) $h))), array_shift($rows));
        $out = [];
        foreach ($rows as $r) {
            if (! array_filter($r, fn ($v) => trim((string) $v) !== '')) {
                continue;
            }
            $assoc = [];
            foreach ($head as $i => $h) {
                if ($h !== '') {
                    $assoc[$h] = isset($r[$i]) ? trim((string) $r[$i]) : '';
                }
            }
            $out[] = $assoc;
        }
        return $out;
    }

    protected static function readCsv(string $path): array
    {
        $rows = [];
        $fh = fopen($path, 'r');
        $first = fread($fh, 3);
        if ($first !== "\xEF\xBB\xBF") {
            rewind($fh);
        }
        while (($r = fgetcsv($fh, 0, ',', '"', '\\')) !== false) {
            $rows[] = $r;
        }
        fclose($fh);
        return $rows;
    }

    protected static function readXlsx(string $path): array
    {
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) {
            return [];
        }
        $shared = [];
        if (($ss = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
            $x = simplexml_load_string($ss);
            foreach ($x->si as $si) {
                $t = '';
                if (isset($si->t)) {
                    $t = (string) $si->t;
                } else {
                    foreach ($si->r as $run) {
                        $t .= (string) $run->t;
                    }
                }
                $shared[] = $t;
            }
        }
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        if ($sheet === false) {
            return [];
        }
        $x = simplexml_load_string($sheet);
        $rows = [];
        foreach ($x->sheetData->row as $row) {
            $r = [];
            foreach ($row->c as $c) {
                preg_match('/^([A-Z]+)/', (string) $c['r'], $m);
                $idx = 0;
                foreach (str_split($m[1]) as $ch) {
                    $idx = $idx * 26 + (ord($ch) - 64);
                }
                $idx--;
                $type = (string) $c['t'];
                $v = $type === 's' ? ($shared[(int) $c->v] ?? '') : ($type === 'inlineStr' ? (string) $c->is->t : (string) $c->v);
                $r[$idx] = $v;
            }
            if ($r) {
                $max = max(array_keys($r));
                $rows[] = array_replace(array_fill(0, $max + 1, ''), $r);
            }
        }
        return $rows;
    }
}
