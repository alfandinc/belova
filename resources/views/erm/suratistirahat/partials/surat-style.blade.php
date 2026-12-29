{{-- Look of the A4 / A5 Surat Istirahat, Surat Mondok and Surat Rujuk PDFs (the page margins come from the kop partial).
     $kopPaper: paper width in mm, 148 = A5 (smaller text and spacing). --}}
@php($a5 = ($kopPaper ?? 210) < 210)
<style>
  body { font-family: Arial, sans-serif; font-size: {{ $a5 ? 11 : 13 }}px; color: #222; line-height: {{ $a5 ? 1.4 : 1.5 }}; }
  p { margin: 0 0 {{ $a5 ? 7 : 10 }}px 0; }
  .justify { text-align: justify; }
  .surat-title { text-align: center; font-size: {{ $a5 ? 13 : 16 }}px; font-weight: bold; letter-spacing: .5px; text-decoration: underline; margin: {{ $a5 ? '4px 0 12px' : '10px 0 20px' }}; }
  .data-table { width: 100%; border-collapse: collapse; margin: 4px 0 {{ $a5 ? 9 : 14 }}px; }
  .data-table td { padding: {{ $a5 ? 2 : 3 }}px 0; vertical-align: top; }
  .data-table .lbl { width: 22%; font-weight: bold; }
  .data-table .sep { width: 3%; }
  .ttd-table { width: 100%; border-collapse: collapse; margin-top: {{ $a5 ? 14 : 24 }}px; page-break-inside: avoid; }
  .ttd-table td { vertical-align: top; padding: 0; }
  .ttd-box { height: {{ $a5 ? 68 : 90 }}px; margin: {{ $a5 ? 4 : 6 }}px 0; }
  .ttd-box img { height: {{ $a5 ? 64 : 86 }}px; }
  .ttd-name { font-weight: bold; border-top: 1px solid #555; display: inline-block; padding-top: 3px; min-width: {{ $a5 ? 150 : 200 }}px; }
</style>
