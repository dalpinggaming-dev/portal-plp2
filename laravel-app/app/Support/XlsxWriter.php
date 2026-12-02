<?php

namespace App\Support;

use RuntimeException;
use ZipArchive;

/** Penulis file Excel (.xlsx) sederhana tanpa paket tambahan: satu lembar, baris pertama tebal sebagai judul kolom. */
class XlsxWriter
{
    /** Satu lembar sederhana: baris pertama = judul kolom. */
    public static function buat(array $baris, string $namaLembar = 'Data', array $lebar = []): string
    {
        $judul = array_shift($baris) ?? [];
        return self::buatBanyak([['nama' => $namaLembar, 'kepala' => $judul, 'baris' => $baris, 'lebar' => $lebar, 'garis' => false]]);
    }

    /**
     * Banyak lembar. Tiap lembar: nama, judul (baris judul di atas tabel, digabung selebar tabel),
     * kepala (judul kolom), baris (data), lebar (lebar kolom), garis (bingkai tabel, bawaan true).
     */
    public static function buatBanyak(array $lembar): string
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP "zip" belum aktif (Laragon: Menu > PHP > Extensions > zip).');
        }
        $esc = fn ($v) => htmlspecialchars((string) $v, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $kol = function (int $i) { $s = ''; $i++; while ($i > 0) { $m = ($i - 1) % 26; $s = chr(65 + $m).$s; $i = intdiv($i - 1, 26); } return $s; };
        $sel = fn ($ref, $v, $gaya) => '<c r="'.$ref.'" t="inlineStr" s="'.$gaya.'"><is><t xml:space="preserve">'.$esc($v).'</t></is></c>';

        $sheets = [];
        $namaDipakai = [];
        foreach (array_values($lembar) as $n => $L) {
            // Nama lembar Excel: maks 31 karakter, unik, tanpa []:*?/\
            $nama = mb_substr(trim(preg_replace('/[\[\]\:\*\?\/\\\\]/', ' ', (string) ($L['nama'] ?? 'Lembar'.($n + 1)))), 0, 31) ?: 'Lembar'.($n + 1);
            $dasar = $nama; $k = 2;
            while (in_array(mb_strtolower($nama), $namaDipakai, true)) { $nama = mb_substr($dasar, 0, 27).' ('.$k++.')'; }
            $namaDipakai[] = mb_strtolower($nama);

            $judul = $L['judul'] ?? [];
            $kepala = $L['kepala'] ?? [];
            $data = $L['baris'] ?? [];
            $garis = $L['garis'] ?? true;
            $lebarKol = max(1, count($kepala), ...array_map('count', $data ?: [[]]));
            $rows = ''; $merge = ''; $r = 1;
            foreach ($judul as $j) {
                $rows .= '<row r="'.$r.'" ht="18" customHeight="1">'.$sel('A'.$r, $j, 2).'</row>';
                if ($lebarKol > 1) $merge .= '<mergeCell ref="A'.$r.':'.$kol($lebarKol - 1).$r.'"/>';
                $r++;
            }
            if ($judul) { $rows .= '<row r="'.$r.'"/>'; $r++; }
            $barisKepala = $r;
            if ($kepala) {
                $cells = '';
                foreach (array_values($kepala) as $c => $v) $cells .= $sel($kol($c).$r, $v, 1);
                $rows .= '<row r="'.$r.'" ht="30" customHeight="1">'.$cells.'</row>';
                $r++;
            }
            foreach ($data as $isi) {
                $cells = '';
                foreach (array_values($isi) as $c => $v) $cells .= $sel($kol($c).$r, $v, $garis ? 3 : 0);
                $rows .= '<row r="'.$r.'">'.$cells.'</row>';
                $r++;
            }
            $cols = '';
            foreach (($L['lebar'] ?? []) as $i => $w) $cols .= '<col min="'.($i + 1).'" max="'.($i + 1).'" width="'.(float) $w.'" customWidth="1"/>';
            $beku = $kepala ? '<pane ySplit="'.$barisKepala.'" topLeftCell="A'.($barisKepala + 1).'" activePane="bottomLeft" state="frozen"/>' : '';

            $sheets[] = ['nama' => $nama, 'xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                .'<sheetViews><sheetView workbookViewId="0"'.($n === 0 ? ' tabSelected="1"' : '').'>'.$beku.'</sheetView></sheetViews>'
                .($cols ? '<cols>'.$cols.'</cols>' : '').'<sheetData>'.$rows.'</sheetData>'
                .($merge ? '<mergeCells>'.$merge.'</mergeCells>' : '')
                .'<pageMargins left="0.5" right="0.5" top="0.6" bottom="0.6" header="0.3" footer="0.3"/>'
                .'<pageSetup paperSize="9" orientation="landscape" fitToWidth="1" fitToHeight="0"/></worksheet>'];
        }

        $ct = ''; $wbSheets = ''; $rels = '';
        foreach ($sheets as $i => $sh) {
            $no = $i + 1;
            $ct .= '<Override PartName="/xl/worksheets/sheet'.$no.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            $wbSheets .= '<sheet name="'.$esc($sh['nama']).'" sheetId="'.$no.'" r:id="rId'.$no.'"/>';
            $rels .= '<Relationship Id="rId'.$no.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.$no.'.xml"/>';
        }
        $rels .= '<Relationship Id="rId'.(count($sheets) + 1).'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

        $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip = new ZipArchive();
        $zip->open($tmp, ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'.$ct.'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>'.$wbSheets.'</sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'.$rels.'</Relationships>');
        // Gaya: 0 teks biasa, 1 judul kolom (tebal, latar biru muda, bingkai, rata tengah, terlipat), 2 judul lembar (tebal, tengah), 3 data berbingkai
        $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<fonts count="3"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="12"/><name val="Times New Roman"/></font></fonts>'
            .'<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FFDCEBFA"/><bgColor indexed="64"/></patternFill></fill></fills>'
            .'<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border><border><left style="thin"><color auto="1"/></left><right style="thin"><color auto="1"/></right><top style="thin"><color auto="1"/></top><bottom style="thin"><color auto="1"/></bottom><diagonal/></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="4"><xf numFmtId="49" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            .'<xf numFmtId="49" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1" applyNumberFormat="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="49" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1" applyNumberFormat="1"><alignment horizontal="center" vertical="center"/></xf>'
            .'<xf numFmtId="49" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1" applyNumberFormat="1"><alignment vertical="top" wrapText="1"/></xf></cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>');
        foreach ($sheets as $i => $sh) $zip->addFromString('xl/worksheets/sheet'.($i + 1).'.xml', $sh['xml']);
        $zip->close();
        $isi = file_get_contents($tmp);
        @unlink($tmp);

        return $isi;
    }
}
