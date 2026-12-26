<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Resi {{ $label['waybill'] }}</title>
    <style>
        /* Kertas thermal 10 x 15 cm */
        @page { size: 100mm 150mm; margin: 0; }

        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; background: #e5e5e5; }
        body { font-family: Arial, Helvetica, sans-serif; color: #000; font-size: 8.5pt; line-height: 1.25; }

        .toolbar { width: 100mm; margin: 4mm auto; text-align: right; }
        .toolbar button { padding: 6px 16px; font-size: 13px; cursor: pointer; }

        .label {
            width: 100mm; height: 149mm; margin: 0 auto 4mm; background: #fff;
            border: .45mm solid #000; display: flex; flex-direction: column; overflow: hidden;
        }
        .row { display: flex; border-bottom: .45mm solid #000; }
        .row:last-child { border-bottom: 0; }
        .row.grow { flex: 1; }
        .cell { flex: 1; min-width: 0; padding: 1.6mm 2mm; }
        .cell + .cell { border-left: .45mm solid #000; }

        .center { text-align: center; }
        .bold { font-weight: 700; }
        .small { font-size: 7pt; }

        .header { align-items: center; min-height: 15mm; }
        .header .cell { display: flex; align-items: center; justify-content: center; }
        .header img { max-height: 11mm; max-width: 100%; object-fit: contain; display: block; }
        .brand { font-size: 13pt; font-weight: 700; text-align: center; }

        .barcode svg { display: block; width: 100%; height: 13mm; }
        .barcode.big svg { height: 20mm; }
        .waybill { font-size: 11pt; margin-top: 1mm; }

        .address-text { word-wrap: break-word; overflow-wrap: anywhere; }

        @media print {
            html, body { background: #fff; }
            .no-print { display: none !important; }
            .label { margin: 0; }
        }
    </style>
</head>
<body>

<div class="toolbar no-print">
    <button type="button" onclick="window.print()">Cetak</button>
</div>

<div class="label">

    {{-- Kurir & toko --}}
    <div class="row header">
        <div class="cell">
            @if ($label['courier_logo'])
                <img src="{{ $label['courier_logo'] }}" alt="{{ $label['courier_name'] }}">
            @else
                <span class="bold">{{ $label['courier_name'] }}</span>
            @endif
        </div>
        <div class="cell brand">{{ $label['store_name'] }}</div>
    </div>

    {{-- Barcode resi --}}
    <div class="row">
        <div class="cell center barcode big">
            {!! $label['waybill_barcode'] !!}
            <div class="waybill">Nomor Resi - {{ $label['waybill'] }}</div>
        </div>
    </div>

    {{-- Layanan & kode rute --}}
    <div class="row">
        <div class="cell center bold">
            Layanan - {{ $label['service'] }}
            @if ($label['routing_code'])
                &middot; Kode Rute - {{ $label['routing_code'] }}
            @endif
        </div>
    </div>

    {{-- Referensi, jumlah, berat --}}
    <div class="row">
        <div class="cell barcode">
            <div class="small">Reference Number</div>
            {!! $label['reference_barcode'] !!}
            <div class="small center">{{ $label['reference'] }}</div>
        </div>
        <div class="cell">
            <div>Quantity : <span class="bold">{{ $label['quantity'] }} Pcs</span></div>
            <div style="margin-top: 2mm;">Weight : <span class="bold">{{ $label['weight'] }}</span></div>
        </div>
    </div>

    {{-- Alamat penerima & pengirim --}}
    <div class="row grow">
        <div class="cell">
            <div class="small bold">Alamat Penerima:</div>
            <div class="bold">{{ $label['receiver']['name'] }}</div>
            <div>{{ $label['receiver']['phone'] }}</div>
            <div class="address-text">{{ $label['receiver']['address'] }}</div>
        </div>
        <div class="cell">
            <div class="small bold">Alamat Pengirim:</div>
            <div class="bold">{{ $label['sender']['name'] }}</div>
            <div>{{ $label['sender']['phone'] }}</div>
            <div class="address-text">{{ $label['sender']['address'] }}</div>
        </div>
    </div>

    {{-- Barang --}}
    <div class="row">
        <div class="cell">
            <div class="small bold">Jenis Barang :</div>
            @forelse ($label['items'] as $item)
                <div>{{ $item }}</div>
            @empty
                <div>-</div>
            @endforelse
            @if ($label['items_more'] > 0)
                <div class="small">+{{ $label['items_more'] }} barang lainnya</div>
            @endif
        </div>
    </div>

    <div class="row">
        <div class="cell center small">
            Dikirim oleh {{ $label['store_name'] }} &middot; Dicetak {{ $label['printed_at'] }} WIB
        </div>
    </div>

</div>

</body>
</html>