<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #111; }
        h1 { font-size: 18px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { padding: 6px 4px; border-bottom: 1px solid #ddd; text-align: left; }
        .right { text-align: right; }
    </style>
</head>
<body>
    <h1>Laporan Operasional KampusJasa</h1>
    <p>Periode {{ $summary['dari'] }} sampai {{ $summary['sampai'] }}</p>

    <table>
        <tr><th>Metrik</th><th class="right">Nilai</th></tr>
        <tr><td>Jumlah pesanan</td><td class="right">{{ $summary['jumlah_pesanan'] }}</td></tr>
        <tr><td>Nilai transaksi</td><td class="right">{{ \App\Support\Rupiah::format($summary['nilai_transaksi']) }}</td></tr>
        <tr><td>Komisi platform</td><td class="right">{{ \App\Support\Rupiah::format($summary['komisi_platform']) }}</td></tr>
        <tr><td>Biaya gateway (MDR)</td><td class="right">{{ \App\Support\Rupiah::format($summary['biaya_gateway_mdr']) }}</td></tr>
        <tr><td>Jumlah sengketa</td><td class="right">{{ $summary['jumlah_sengketa'] }}</td></tr>
        <tr><td>Tingkat sengketa</td><td class="right">{{ $summary['tingkat_sengketa'] }}</td></tr>
        <tr><td>Pesanan dibatalkan</td><td class="right">{{ $summary['jumlah_dibatalkan'] }}</td></tr>
        <tr><td>Pengguna baru</td><td class="right">{{ $summary['pengguna_baru'] }}</td></tr>
    </table>

    <h2>Penyedia Teratas</h2>
    <table>
        <tr><th>Penyedia</th><th class="right">Pesanan Selesai</th></tr>
        @foreach ($summary['penyedia_teratas'] as $provider)
            <tr><td>{{ $provider['nama'] }}</td><td class="right">{{ $provider['pesanan_selesai'] }}</td></tr>
        @endforeach
    </table>
</body>
</html>
