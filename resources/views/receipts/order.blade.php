<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #111; }
        h1 { font-size: 18px; margin-bottom: 2px; }
        .muted { color: #555; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { padding: 6px 4px; border-bottom: 1px solid #ddd; text-align: left; }
        .right { text-align: right; }
        .total { font-weight: bold; font-size: 14px; }
    </style>
</head>
<body>
    <h1>Kuitansi KampusJasa</h1>
    <div class="muted">Kode Pesanan: {{ $pesanan->kode }}</div>
    <div class="muted">Tanggal: {{ \App\Support\Time::toApi($pesanan->created_at) }}</div>

    <table>
        <tr>
            <th>Pembeli</th>
            <td>{{ $pesanan->user->nama }}</td>
            <th>Penyedia</th>
            <td>{{ $pesanan->penyedia->penyediaProfil?->nama_tampilan ?? $pesanan->penyedia->nama }}</td>
        </tr>
        <tr>
            <th>Jasa</th>
            <td>{{ $pesanan->jasa?->judul ?? 'Pesanan dari penawaran' }}</td>
            <th>Jadwal</th>
            <td>{{ \App\Support\Time::toApi($pesanan->jadwal_mulai) }}</td>
        </tr>
        <tr>
            <th>Status</th>
            <td>{{ $pesanan->status->label() }}</td>
            <th>Status Bayar</th>
            <td>{{ $pesanan->status_bayar->label() }}</td>
        </tr>
    </table>

    <table>
        <tr><th>Rincian</th><th class="right">Nominal</th></tr>
        <tr><td>Harga jasa</td><td class="right">{{ \App\Support\Rupiah::format($pesanan->harga_jasa) }}</td></tr>
        <tr><td>Biaya tambahan</td><td class="right">{{ \App\Support\Rupiah::format($pesanan->biaya_tambahan) }}</td></tr>
        <tr><td>Biaya layanan</td><td class="right">{{ \App\Support\Rupiah::format($pesanan->biaya_layanan) }}</td></tr>
        <tr><td>Diskon</td><td class="right">-{{ \App\Support\Rupiah::format($pesanan->diskon) }}</td></tr>
        <tr><td class="total">Total</td><td class="right total">{{ \App\Support\Rupiah::format($pesanan->total) }}</td></tr>
        <tr><td>Komisi platform</td><td class="right">{{ \App\Support\Rupiah::format($pesanan->escrow?->komisi ?? 0) }}</td></tr>
        <tr><td>MDR gateway</td><td class="right">{{ \App\Support\Rupiah::format($pesanan->transaksi?->biaya_mdr ?? 0) }}</td></tr>
    </table>

    @if ($pesanan->transaksi)
        <p class="muted">
            Referensi gateway: {{ $pesanan->transaksi->referensi_gateway }}<br>
            Metode: {{ $pesanan->transaksi->metode->label() }}<br>
            Dibayar pada: {{ \App\Support\Time::toApi($pesanan->transaksi->dibayar_pada) ?? '-' }}
        </p>
    @endif

    <p class="muted">Kuitansi ini diterbitkan otomatis oleh KampusJasa.</p>
</body>
</html>
