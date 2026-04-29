<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Struk Parkir</title>
  <style>
    * { margin:0; padding:0; box-sizing:border-box; }
    body { font-family: 'Courier New', monospace; font-size: 12px; width: 300px; margin: 0 auto; padding: 10px; }
    .center { text-align: center; }
    .bold   { font-weight: bold; }
    .line   { border-top: 1px dashed #000; margin: 6px 0; }
    .row    { display: flex; justify-content: space-between; margin: 3px 0; }
    .title  { font-size: 16px; font-weight: bold; margin: 6px 0; }
    @media print {
      button { display: none; }
      body { width: 100%; }
    }
  </style>
</head>
<body>
  <?php require $contentView; ?>
  <div class="center" style="margin-top:12px">
    <button onclick="window.print()" style="
      padding:8px 24px; background:#2563eb; color:#fff;
      border:none; border-radius:6px; cursor:pointer; font-size:13px;">
      🖨️ Cetak
    </button>
    &nbsp;
    <button onclick="window.close()" style="
      padding:8px 24px; background:#64748b; color:#fff;
      border:none; border-radius:6px; cursor:pointer; font-size:13px;">
      Tutup
    </button>
  </div>
</body>
</html>