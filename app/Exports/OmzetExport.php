<?php

namespace App\Exports;

use App\Services\OmzetService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class OmzetExport implements FromCollection, WithHeadings
{
    protected $request;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    public function collection()
    {
        $layanan = app(OmzetService::class);
        $hasil   = $layanan->ambil((int) auth()->id(), $this->request);

        $mapped = $hasil['rows']->sortByDesc('tanggal')->values()->map(function ($row, $i) {
            $tanggal = '-';
            if (!empty($row['tanggal'])) {
                try {
                    $tanggal = Carbon::parse($row['tanggal'])->format('d/m/Y H:i:s');
                } catch (\Exception $e) {
                    $tanggal = '-';
                }
            }

            return [
                'No'                   => $i + 1,
                'Nama Barang'          => $row['nama_barang'],
                'Tanggal'              => $tanggal,
                'Lokasi'               => $row['lokasi'],
                'Kondisi'              => $row['kondisi'],
                'Jumlah Keluar'        => $row['jumlah_keluar'],
                'Harga Jual'           => $row['harga_jual'],
                'Estimasi Omzet'       => $row['omzet_item'],
                'HPP'                  => $row['hpp'],
                'Laba'                 => $row['laba'],
                'Margin (%)'           => $row['margin'],
            ];
        });

        $total = $layanan->total($hasil['rows']);

        $mapped->push([
            'No'             => '',
            'Nama Barang'    => '',
            'Tanggal'        => '',
            'Lokasi'         => '',
            'Kondisi'        => '',
            'Jumlah Keluar'  => '',
            'Harga Jual'     => 'Total Estimasi',
            'Estimasi Omzet' => $total['omzet'],
            'HPP'            => $total['hpp'],
            'Laba'           => $total['laba'],
            'Margin (%)'     => $total['margin'],
        ]);

        return $mapped;
    }

    public function headings(): array
    {
        return [
            'No',
            'Nama Barang',
            'Tanggal',
            'Lokasi',
            'Kondisi',
            'Jumlah Keluar',
            'Harga Jual',
            'Estimasi Omzet',
            'HPP',
            'Laba',
            'Margin (%)',
        ];
    }
}
