<?php

namespace App\Http\Controllers\Admin;

use App\Exports\DokterExport;
use App\Exports\ObatExport;
use App\Exports\PasienExport;
use App\Http\Controllers\Controller;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;

class ExportController extends Controller
{
    private const EXPORTS = [
        'dokter' => ['class' => DokterExport::class, 'judul' => 'Data Dokter'],
        'pasien' => ['class' => PasienExport::class, 'judul' => 'Data Pasien'],
        'obat'   => ['class' => ObatExport::class,   'judul' => 'Data Obat'],
    ];

    public function export(string $jenis, string $format)
    {
        $config   = self::EXPORTS[$jenis];
        $export   = new $config['class']();
        $fileName = 'data-' . $jenis . '-' . now()->format('Ymd-His');

        if ($format === 'excel') {
            return Excel::download($export, $fileName . '.xlsx');
        }

        // PDF memakai kolom & isi yang sama dengan Excel
        $rows = $export->collection()
            ->map(fn ($model) => $export->map($model))
            ->values();

        return Pdf::loadView('exports.pdf', [
                'judul'    => $config['judul'],
                'headings' => $export->headings(),
                'rows'     => $rows,
            ])
            ->setPaper('a4', 'landscape')
            ->download($fileName . '.pdf');
    }
}