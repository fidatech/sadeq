{{-- Noto Kufi Arabic for Dari and Pashto letters only (unicode-range): English text and numbers keep the system font. --}}
<style>
@font-face{font-family:"ErpFont";src:url("{{ asset_v('fida/fonts/noto-kufi-arabic.woff') }}") format("woff");font-weight:400 700;font-display:swap;unicode-range:U+0600-06FF,U+0750-077F,U+FB50-FDFF,U+FE70-FEFF,U+200C-200F}
html[dir] body{font-family:"ErpFont",{!! $isRtl ? "'Segoe UI',Tahoma,'Noto Naskh Arabic','Noto Sans Arabic',Arial,sans-serif" : "system-ui,-apple-system,'Segoe UI',Roboto,sans-serif" !!}}
</style>
