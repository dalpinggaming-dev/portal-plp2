<?php

namespace App\Services;

use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

/**
 * Pembaca tabel sederhana untuk file CSV dan Excel (.xlsx) tanpa paket tambahan.
 * Mengembalikan array baris; baris pertama adalah judul kolom.
 */
class SpreadsheetReader
{
    public function baca(string $path, string $ekstensi): array
    {
        $ekstensi = strtolower($ekstensi);

        return match ($ekstensi) {
            'xlsx' => $this->bacaXlsx($path),
            'csv', 'txt' => $this->bacaCsv($path),
            default => throw new RuntimeException('Format file tidak didukung. Gunakan file .xlsx atau .csv.'),
        };
    }

    /** Semua lembar: [namaLembar => baris[]]. CSV dianggap satu lembar. */
    public function bacaSemua(string $path, string $ekstensi): array
    {
        $ekstensi = strtolower($ekstensi);
        if ($ekstensi !== 'xlsx') {
            return ['Data' => $this->bacaCsv($path)];
        }
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP "zip" belum aktif. Aktifkan di Laragon (Menu > PHP > Extensions > zip) atau gunakan file .csv.');
        }
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new RuntimeException('File Excel tidak dapat dibuka. Pastikan formatnya .xlsx (bukan .xls lama).');
        }
        $teks = $this->sharedStrings($zip);
        $hasil = [];
        foreach ($this->daftarLembar($zip) as $nama => $lokasi) {
            $xml = $zip->getFromName($lokasi);
            if ($xml !== false) {
                $hasil[$nama] = $this->barisDariSheet($xml, $teks);
            }
        }
        $zip->close();

        return $hasil;
    }

    private function sharedStrings(ZipArchive $zip): array
    {
        $teks = [];
        if (($xml = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
            $sst = new SimpleXMLElement($xml);
            foreach ($sst->si as $si) {
                $teks[] = $this->ambilTeks($si);
            }
        }
        return $teks;
    }

    private function daftarLembar(ZipArchive $zip): array
    {
        $wb = $zip->getFromName('xl/workbook.xml');
        $rels = $zip->getFromName('xl/_rels/workbook.xml.rels');
        if (! $wb || ! $rels) return ['Sheet1' => 'xl/worksheets/sheet1.xml'];
        $relXml = new SimpleXMLElement($rels);
        $target = [];
        foreach ($relXml->Relationship as $r) {
            $t = ltrim((string) $r['Target'], '/');
            $target[(string) $r['Id']] = str_starts_with($t, 'xl/') ? $t : 'xl/'.$t;
        }
        $wbXml = new SimpleXMLElement($wb);
        $wbXml->registerXPathNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $hasil = [];
        foreach ($wbXml->xpath('//m:sheets/m:sheet') ?: [] as $sh) {
            $rid = (string) $sh->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
            if (isset($target[$rid])) $hasil[(string) $sh['name']] = $target[$rid];
        }
        return $hasil;
    }

    private function barisDariSheet(string $xml, array $teks): array
    {
        $sheet = new SimpleXMLElement($xml);
        $baris = [];
        foreach ($sheet->sheetData->row as $row) {
            $isiBaris = [];
            foreach ($row->c as $c) {
                $kolom = $this->indeksKolom(preg_replace('/\d+/', '', (string) $c['r']));
                $nilai = match ((string) $c['t']) {
                    's' => $teks[(int) $c->v] ?? '',
                    'inlineStr' => $this->ambilTeks($c->is),
                    'b' => ((string) $c->v) === '1' ? 'TRUE' : 'FALSE',
                    default => (string) $c->v,
                };
                $isiBaris[$kolom] = trim($nilai);
            }
            if ($isiBaris) {
                $lengkap = [];
                for ($i = 0; $i <= max(array_keys($isiBaris)); $i++) $lengkap[] = $isiBaris[$i] ?? '';
                $baris[] = $lengkap;
            }
        }
        return $baris;
    }

    private function bacaCsv(string $path): array
    {
        $isi = file_get_contents($path);
        $isi = preg_replace('/^\xEF\xBB\xBF/', '', $isi);           // buang BOM UTF-8
        if (! mb_check_encoding($isi, 'UTF-8')) {
            $isi = mb_convert_encoding($isi, 'UTF-8', 'Windows-1252');
        }
        $barisPertama = strtok($isi, "\n");
        $pemisah = substr_count($barisPertama, ';') > substr_count($barisPertama, ',') ? ';' : ',';

        $fh = fopen('php://temp', 'r+');
        fwrite($fh, $isi);
        rewind($fh);
        $baris = [];
        while (($kolom = fgetcsv($fh, 0, $pemisah)) !== false) {
            $baris[] = array_map(fn ($v) => trim((string) $v), $kolom);
        }
        fclose($fh);

        return $baris;
    }

    private function bacaXlsx(string $path): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP "zip" belum aktif. Aktifkan di Laragon (Menu > PHP > Extensions > zip) atau gunakan file .csv.');
        }

        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new RuntimeException('File Excel tidak dapat dibuka. Pastikan formatnya .xlsx (bukan .xls lama).');
        }

        // Teks bersama (shared strings)
        $teks = [];
        if (($xml = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
            $sst = new SimpleXMLElement($xml);
            foreach ($sst->si as $si) {
                $teks[] = $this->ambilTeks($si);
            }
        }

        // Lembar pertama sesuai urutan di workbook
        $lembar = $this->pathLembarPertama($zip);
        $xml = $zip->getFromName($lembar);
        $zip->close();
        if ($xml === false) {
            throw new RuntimeException('Lembar kerja pada file Excel tidak ditemukan.');
        }

        $sheet = new SimpleXMLElement($xml);
        $baris = [];
        foreach ($sheet->sheetData->row as $row) {
            $isiBaris = [];
            foreach ($row->c as $c) {
                $ref = (string) $c['r'];
                $kolom = $this->indeksKolom(preg_replace('/\d+/', '', $ref));
                $tipe = (string) $c['t'];
                $nilai = match ($tipe) {
                    's' => $teks[(int) $c->v] ?? '',
                    'inlineStr' => $this->ambilTeks($c->is),
                    'b' => ((string) $c->v) === '1' ? 'TRUE' : 'FALSE',
                    default => (string) $c->v,
                };
                $isiBaris[$kolom] = trim($nilai);
            }
            if ($isiBaris) {
                $maks = max(array_keys($isiBaris));
                $lengkap = [];
                for ($i = 0; $i <= $maks; $i++) {
                    $lengkap[] = $isiBaris[$i] ?? '';
                }
                $baris[] = $lengkap;
            }
        }

        return $baris;
    }

    private function pathLembarPertama(ZipArchive $zip): string
    {
        $wb = $zip->getFromName('xl/workbook.xml');
        $rels = $zip->getFromName('xl/_rels/workbook.xml.rels');
        if ($wb && $rels) {
            $wbXml = new SimpleXMLElement($wb);
            $wbXml->registerXPathNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
            $sheets = $wbXml->xpath('//m:sheets/m:sheet');
            if ($sheets) {
                $rid = (string) $sheets[0]->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
                $relXml = new SimpleXMLElement($rels);
                foreach ($relXml->Relationship as $r) {
                    if ((string) $r['Id'] === $rid) {
                        $target = ltrim((string) $r['Target'], '/');
                        return str_starts_with($target, 'xl/') ? $target : 'xl/'.$target;
                    }
                }
            }
        }

        return 'xl/worksheets/sheet1.xml';
    }

    private function ambilTeks(?SimpleXMLElement $node): string
    {
        if (! $node) {
            return '';
        }
        if (isset($node->t)) {
            return (string) $node->t;
        }
        $hasil = '';
        foreach ($node->r as $r) {
            $hasil .= (string) $r->t;
        }

        return $hasil;
    }

    private function indeksKolom(string $huruf): int
    {
        $n = 0;
        foreach (str_split(strtoupper($huruf)) as $h) {
            $n = $n * 26 + (ord($h) - 64);
        }

        return $n - 1;
    }
}
