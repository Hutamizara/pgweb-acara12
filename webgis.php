<?php
require_once __DIR__ . '/config.php';
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>WebGIS Persebaran BUMDes Kabupaten Asahan</title>
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
  <style>
    *{box-sizing:border-box} body{margin:0;font-family:Arial,sans-serif;color:#1f2937;background:#f4f6f8}
    header{background:#173b35;color:white;padding:18px 24px}
    header h1{font-size:22px;margin:0 0 5px} header p{margin:0;font-size:13px;opacity:.9}
    .wrap{max-width:1400px;margin:20px auto;padding:0 16px}
    .stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin-bottom:14px}
    .stat,.panel{background:#fff;border:1px solid #e5e7eb;border-radius:10px;padding:14px}
    .stat small{display:block;color:#64748b;margin-bottom:6px}.stat strong{font-size:22px}
    .layout{display:grid;grid-template-columns:minmax(0,1fr) 310px;gap:14px}
    #map{height:610px;border-radius:10px;border:1px solid #d1d5db}
    .panel h2{font-size:16px;margin:0 0 12px}
    input{width:100%;padding:10px;border:1px solid #cbd5e1;border-radius:7px;margin-bottom:10px}
    button{border:0;border-radius:7px;background:#176b58;color:#fff;padding:9px 12px;cursor:pointer}
    #list{max-height:500px;overflow:auto}.item{padding:10px 0;border-bottom:1px solid #e5e7eb;cursor:pointer}
    .item strong{display:block;font-size:13px}.item small{color:#64748b}
    .note{font-size:12px;color:#64748b;line-height:1.5;margin-top:12px}
    .status{font-size:12px;margin:8px 0;color:#475569}
    @media(max-width:850px){.layout{grid-template-columns:1fr}.stats{grid-template-columns:1fr}#map{height:480px}}
  </style>
</head>
<body>
<header>
  <h1>WebGIS Persebaran BUMDes Kabupaten Asahan</h1>
</header>
<div class="wrap">
  <div class="stats">
    <div class="stat"><small>Total data ditampilkan</small><strong id="total">—</strong></div>
    <div class="stat"><small>Kecamatan terdata</small><strong id="kecamatan">—</strong></div>
    <div class="stat"><small>Status aktif </small><strong id="aktif">—</strong></div>
  </div>
  <div class="layout">
    <div>
      <div id="map"></div>
    </div>
    <aside class="panel">
      <h2>Data BUMDes</h2>
      <input id="search" type="search" placeholder="Cari nama, desa, atau kecamatan...">
      <div class="status" id="status">Memuat data...</div>
      <div id="list"></div>
    </aside>
  </div>
</div>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
const map = L.map('map').setView([2.98, 99.62], 10);
const osm = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
  maxZoom: 19, attribution: '&copy; OpenStreetMap contributors'
}).addTo(map);

const wms = L.tileLayer.wms(<?= json_encode($geoServerWms) ?>, {
  layers: <?= json_encode($geoServerLayer) ?>,
  format: 'image/png', transparent: true, version: '1.1.0'
});
const markers = L.layerGroup().addTo(map);
L.control.layers({'OpenStreetMap': osm}, {
  'Layer BUMDes dari GeoServer (WMS)': wms,
  'Titik BUMDes dari MySQL': markers
}, {collapsed:false}).addTo(map);

let allData = [];
function esc(s) {
  return String(s ?? '').replace(/[&<>"']/g, c => ({
    '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'
  }[c]));
}
function popup(d) {
  return `<b>${esc(d.nama_badan_usaha)}</b><br>
    Jenis usaha: ${esc(d.jns_usaha)}<br>
    Status: ${esc(d.status_kondisi)}<br>
    Desa: ${esc(d.desa_kelurahan)}<br>
    Kecamatan: ${esc(d.kecamatan)}`;
}
function render(data) {
  markers.clearLayers();
  const list = document.getElementById('list');
  list.innerHTML = '';
  data.forEach(d => {
    const lat = Number(d.latitude), lon = Number(d.longitude);
    if (!Number.isFinite(lat) || !Number.isFinite(lon)) return;
    const marker = L.marker([lat, lon]).bindPopup(popup(d));
    marker.addTo(markers);
    const item = document.createElement('div');
    item.className = 'item';
    item.innerHTML = `<strong>${esc(d.nama_badan_usaha)}</strong><small>${esc(d.desa_kelurahan)} · ${esc(d.kecamatan)}</small>`;
    item.addEventListener('click', () => {
      map.setView([lat, lon], 15);
      marker.openPopup();
    });
    list.appendChild(item);
  });
  document.getElementById('total').textContent = data.length;
  document.getElementById('kecamatan').textContent = new Set(data.map(d => d.kecamatan)).size;
  document.getElementById('aktif').textContent = data.filter(d => /aktif/i.test(d.status_kondisi || '') && !/tidak aktif/i.test(d.status_kondisi || '')).length;
  document.getElementById('status').textContent = `${data.length} data ditemukan`;
}
async function loadData(q='') {
  document.getElementById('status').textContent = 'Memuat data...';
  try {
    const res = await fetch('api/bumdes.php?q=' + encodeURIComponent(q));
    const json = await res.json();
    if (!json.success) throw new Error(json.message || 'API gagal');
    render(json.data);
  } catch (e) {
    document.getElementById('status').textContent = 'Gagal memuat data MySQL. Periksa config.php, tabel, dan Apache/MySQL.';
    console.error(e);
  }
}
let timer;
document.getElementById('search').addEventListener('input', e => {
  clearTimeout(timer);
  timer = setTimeout(() => loadData(e.target.value), 250);
});
loadData();
</script>
</body>
</html>
