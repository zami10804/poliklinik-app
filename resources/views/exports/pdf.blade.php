<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $judul }}</title>
    <style>
        @page { margin: 28px 32px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; }
        .kop { border-bottom: 2px solid #2d4499; padding-bottom: 8px; margin-bottom: 14px; }
        .kop h1 { font-size: 16px; margin: 0; color: #2d4499; }
        .kop p { margin: 2px 0 0; color: #64748b; font-size: 9px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #2d4499; color: #fff; text-align: left; padding: 6px; font-size: 9px; text-transform: uppercase; }
        td { padding: 5px 6px; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
        tr:nth-child(even) td { background: #f8fafc; }
        .num { text-align: right; white-space: nowrap; }
        .center { text-align: center; }
        .kosong { text-align: center; padding: 20px; color: #94a3b8; }
        .footer { margin-top: 10px; font-size: 9px; color: #64748b; }
    </style>
</head>
<body>
    <div class="kop">
        <h1>Poliklinik — {{ $judul }}</h1>
        <p>Dicetak {{ now()->format('d/m/Y H:i') }} oleh {{ auth()->user()->nama ?? '-' }}</p>
    </div>

    <table>
        <thead>
            <tr>
                @foreach($headings as $heading)
                <th>{{ $heading }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
            <tr>
                @foreach($row as $i => $cell)
                    @if($i === 0)
                    <td class="center">{{ $cell }}</td>
                    @elseif(is_int($cell) || is_float($cell))
                    <td class="num">{{ number_format($cell, 0, ',', '.') }}</td>
                    @else
                    <td>{{ $cell }}</td>
                    @endif
                @endforeach
            </tr>
            @empty
            <tr><td colspan="{{ count($headings) }}" class="kosong">Tidak ada data</td></tr>
            @endforelse
        </tbody>
    </table>

    <p class="footer">Total: {{ $rows->count() }} data</p>
</body>
</html>