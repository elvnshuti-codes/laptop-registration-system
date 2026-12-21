{{-- One look for every slip printed on an 80 mm thermal roll: black on white, 72 mm wide, no page margins.
     Use it inside a page's content section:  @include('layouts._thermal')  and wrap the slip in <div class="slip">. --}}
<style>
    .slip { width: 80mm; max-width: 100%; margin: 0 auto; background: #fff; color: #000; border: 1px dashed #adb5bd;
            padding: 4mm; font-size: 10pt; line-height: 1.3; }
    .slip .slip-head { display: flex; align-items: center; gap: 3mm; border-bottom: 2px solid #000; padding-bottom: 2mm; margin-bottom: 2mm; }
    .slip .slip-head img { height: 11mm; filter: grayscale(1); }
    .slip .slip-org { font-weight: 800; font-size: 12pt; line-height: 1.1; }
    .slip .slip-title { font-size: 8pt; text-transform: uppercase; letter-spacing: .5px; }
    .slip .slip-label { font-size: 7.5pt; text-transform: uppercase; letter-spacing: .5px; color: #444; }
    .slip .slip-code { font-size: 20pt; font-weight: 800; font-family: monospace; text-align: center; margin: 1mm 0; word-break: break-all; }
    .slip .slip-barcode { display: block; width: 100%; height: 16mm; margin: 0 auto 2mm; }
    .slip .slip-row { display: flex; justify-content: space-between; gap: 3mm; margin-top: 1.2mm; }
    .slip .slip-row .v { font-weight: 700; text-align: right; }
    .slip .slip-box { border: 1px solid #000; padding: 1.5mm 2mm; margin-top: 2mm; }
    .slip .slip-foot { border-top: 1px dashed #000; margin-top: 3mm; padding-top: 2mm; font-size: 8pt; text-align: center; }

    @page { size: 80mm auto; margin: 0; }
    @media print {
        nav, .navbar, .no-print, .alert { display: none !important; }
        html, body { background: #fff !important; width: 80mm; margin: 0 !important; padding: 0 !important; }
        main.container, .container { max-width: none !important; width: 80mm !important; padding: 0 !important; margin: 0 !important; }
        .slip { border: 0; width: 80mm; padding: 3mm 4mm; break-inside: avoid; page-break-inside: avoid; }
    }
</style>