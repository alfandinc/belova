{{-- Spacing of the resume medis and surat diagnosis (ID / EN); include after the page's own style.
     $kopPaper 148 = A5: smaller text; $rapat: less spacing when that saves a page (streamPdf),
     1 = around the signature, 2 = the whole letter --}}
@php($a5 = ($kopPaper ?? 210) < 210)
<style>
  .ttd { page-break-inside: avoid; }
  .diagnosis { margin-bottom: {{ $a5 ? 2 : 5 }}px; }
@if($a5)
  body { font-size: 10px; }
  p { margin: 4px 0; }
  h3 { margin: 6px 0; font-size: 13px; }
  table { margin-bottom: 4px; }
  td, th, .identity-table td { padding: 2px 3px; }
  .identity-table { margin-top: 2px; }
  hr { margin: 3px 0; }
@endif
@if(!empty($rapat))
  .ttd { margin-top: 4px !important; margin-bottom: 0; }
  .ttd td { padding-top: 0; padding-bottom: 0; }
  .ttd p { margin: 4px 0 !important; }
  .ttd img { width: {{ $a5 ? 70 : 85 }}px; }
@endif
@if(($rapat ?? 0) > 1)
  p { margin: {{ $a5 ? 2 : 4 }}px 0 !important; }
  h3 { margin: {{ $a5 ? 3 : 4 }}px 0; }
  table { margin-bottom: {{ $a5 ? 2 : 4 }}px; }
  td, th, .identity-table td { padding-top: {{ $a5 ? 1 : 2 }}px; padding-bottom: {{ $a5 ? 1 : 2 }}px; }
  .identity-table { margin-top: 0; }
  hr { margin: {{ $a5 ? 1 : 4 }}px 0; }
@endif
  /* The ':' has its own column, so a long value continues under its own first line */
  .identity-table td.sep { width: 2%; padding-left: 0; padding-right: 0; line-height: 1.2; }
  .identity-table strong { white-space: nowrap; }
</style>
