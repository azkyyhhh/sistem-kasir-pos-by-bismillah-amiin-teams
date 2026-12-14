<?php
require_once __DIR__ . '/backend/auth.php';
require_once __DIR__ . '/backend/helpers.php';
require_once __DIR__ . '/backend/layout.php';
require_login();

$u = current_user();
$isOwner = ($u['role'] ?? '') === 'owner';
$pdo = db();

$kategoriList = $pdo->query('SELECT id, nama FROM kategori ORDER BY nama ASC')->fetchAll();
$barangList = $pdo->query(
    "SELECT b.id, b.kategori_id, COALESCE(b.kode_barang, b.kode) AS kode, COALESCE(b.barcode, '') AS barcode,
            COALESCE(b.nama_barang, b.nama) AS nama, b.harga_jual, b.stok, b.stok_minimum, b.satuan, b.foto,
            COALESCE(k.nama, b.kategori, 'Umum') AS nama_kategori
     FROM barang b
     LEFT JOIN kategori k ON k.id = b.kategori_id
     WHERE b.is_aktif = true
     ORDER BY (b.stok > 0) DESC, COALESCE(b.nama_barang, b.nama) ASC"
)->fetchAll();
$pelangganList = $pdo->query('SELECT id, nama, no_wa FROM pelanggan ORDER BY nama ASC')->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Kasir / Transaksi Baru - Amanah Store</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/global.css">
  <link rel="stylesheet" href="css/pos-ui.css">
  <link rel="stylesheet" href="css/responsive.css">
  <style>
    .kasir-item { display:flex; align-items:center; justify-content:space-between; gap:10px; padding:10px 12px; border-radius:16px; background:#fff; border:1px solid var(--border-card); }
    .kasir-item.in-cart { background:var(--primary-tint); border-color:var(--primary-light); }
    .kasir-thumb { width:46px; height:46px; border-radius:12px; background:var(--bg-card-yellow); display:flex; align-items:center; justify-content:center; overflow:hidden; flex-shrink:0; font-weight:800; color:var(--primary); font-size:14px; }
    .kasir-thumb img { width:100%; height:100%; object-fit:cover; }
    .btn-add-item { padding:7px 12px; border-radius:10px; border:1px solid var(--primary-light); background:var(--bg-card-subtle); color:var(--primary-dark); font-weight:800; font-size:12px; cursor:pointer; font-family:inherit; white-space:nowrap; }
    .btn-add-item:disabled { opacity:.45; cursor:not-allowed; }
    .qty-stepper { display:inline-flex; align-items:center; gap:8px; background:#fff; border:1px solid var(--border-input); border-radius:12px; padding:3px; }
    .qty-stepper button { width:28px; height:28px; border-radius:9px; border:0; background:var(--bg-card-subtle); font-weight:800; font-size:15px; cursor:pointer; }
    .qty-stepper button.plus { background:var(--primary); color:#fff; }
    .pay-methods { display:grid; grid-template-columns:repeat(4,1fr); gap:6px; }
    .pay-btn { padding:9px 4px; border-radius:12px; border:1px solid var(--border-input); background:#fff; font-size:12px; font-weight:700; cursor:pointer; font-family:inherit; text-align:center; }
    .pay-btn.active { background:var(--primary); color:#fff; border-color:var(--primary); }
    .checkout-sheet { background:#fff; border:1px solid var(--border-card); border-radius:20px; padding:15px; box-shadow:var(--shadow-elevated); }
  </style>
</head>
<body class="page-kasir">
<div class="app-shell">
  <header class="top-bar">
    <div class="top-bar-left">
      <div class="icon-btn" style="background:var(--primary-light);color:var(--primary-dark);" aria-hidden="true">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="M6 12h12"/></svg>
      </div>
      <div>
        <div class="top-bar-title">Kasir / Transaksi Baru</div>
        <div class="top-bar-sub"><span class="dot" style="color:var(--accent-green);"></span> Kasir Siap Melayani</div>
      </div>
    </div>
    <div class="pill pill-open" id="headerCartBadge">0 item</div>
  </header>

  <main class="page-body">
    <div id="kasirMsg" class="alert-box" hidden></div>

    <!-- Search / Barcode -->
    <div class="search-box">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color:var(--text-muted);flex-shrink:0;">
        <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
      </svg>
      <input type="text" id="searchInput" placeholder="Cari nama barang atau scan barcode...">
    </div>

    <!-- Category Pills -->
    <div class="chip-row" id="katChips">
      <button type="button" class="chip active" data-kat="0">Semua</button>
      <?php foreach ($kategoriList as $k): ?>
        <button type="button" class="chip" data-kat="<?= (int)$k['id'] ?>"><?= e($k['nama']) ?></button>
      <?php endforeach; ?>
    </div>

    <!-- Product List -->
    <section id="productList" style="display:flex;flex-direction:column;gap:8px;max-height:360px;overflow-y:auto;padding-right:2px;"></section>

    <!-- Order Sheet -->
    <section class="checkout-sheet" aria-label="Rincian Pesanan">
      <div style="display:flex;justify-content:space-between;align-items:flex-end;margin-bottom:12px;">
        <div>
          <div class="stat-label">RINCIAN PESANAN</div>
          <div style="font-size:13px;font-weight:700;" id="cartSummaryText">Total 0 Jenis (0 item)</div>
        </div>
        <div style="text-align:right;">
          <div class="stat-label">TOTAL TAGIHAN</div>
          <div style="font-size:20px;font-weight:800;color:var(--primary-dark);" id="cartTotalText">Rp 0</div>
        </div>
      </div>

      <div class="f-group">
        <div class="f-label">Metode Pembayaran</div>
        <div class="pay-methods" id="payMethods">
          <button type="button" class="pay-btn active" data-method="tunai">Tunai</button>
          <button type="button" class="pay-btn" data-method="qris">QRIS</button>
          <button type="button" class="pay-btn" data-method="transfer">Transfer</button>
          <button type="button" class="pay-btn" data-method="kasbon">Kasbon</button>
        </div>
      </div>

      <!-- Tunai Panel -->
      <div id="tunaiPanel">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:8px;">
          <div>
            <div class="f-label">Uang Diterima</div>
            <input type="number" min="0" step="any" id="uangDiterima" class="f-input" value="0">
          </div>
          <div>
            <div class="f-label">Kembalian</div>
            <div id="kembalianBox" class="f-input" style="background:var(--accent-green-subtle);color:#065f46;font-weight:800;">Rp 0</div>
          </div>
        </div>
        <div class="chip-row" style="margin-bottom:10px;">
          <button type="button" class="chip" id="btnUangPas">Uang Pas</button>
          <button type="button" class="chip quick-cash" data-cash="50000">Rp 50.000</button>
          <button type="button" class="chip quick-cash" data-cash="100000">Rp 100.000</button>
        </div>
      </div>

      <!-- Kasbon Panel -->
      <div id="kasbonPanel" hidden style="margin-bottom:10px;">
        <div class="f-group">
          <label class="f-label" for="pelangganId">Pilih Pelanggan</label>
          <select id="pelangganId" class="f-select">
            <option value="0">-- Pelanggan Baru --</option>
            <?php foreach ($pelangganList as $pl): ?>
              <option value="<?= (int)$pl['id'] ?>"><?= e($pl['nama']) ?><?= !empty($pl['no_wa']) ? ' (' . e($pl['no_wa']) . ')' : '' ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div id="pelangganBaruBox" style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:8px;">
          <input type="text" id="pelangganBaru" class="f-input" placeholder="Nama pelanggan *">
          <input type="text" id="pelangganWa" class="f-input" placeholder="No. WA (opsional)">
        </div>
        <div class="f-group" style="margin-bottom:0;">
          <label class="f-label" for="jatuhTempo">Jatuh Tempo (Opsional)</label>
          <input type="date" id="jatuhTempo" class="f-input">
        </div>
      </div>

      <button type="button" id="btnProses" class="btn-primary">
        <span>Proses Transaksi</span>
        <span id="btnProsesTotal">Rp 0</span>
      </button>
    </section>
  </main>

  <?php render_bottom_nav('kasir', $isOwner); ?>
</div>

<script>
(function(){
  var PRODUCTS = <?= json_encode($barangList, JSON_UNESCAPED_UNICODE) ?>;
  var CSRF = <?= json_encode(csrf_token()) ?>;
  var cart = {}; // id -> qty
  var activeKat = 0;
  var activeMethod = 'tunai';

  var listEl = document.getElementById('productList');
  var searchEl = document.getElementById('searchInput');
  var uangEl = document.getElementById('uangDiterima');
  var kembalianEl = document.getElementById('kembalianBox');
  var msgEl = document.getElementById('kasirMsg');

  function rp(n){ return 'Rp ' + Math.round(n).toLocaleString('id-ID'); }
  function esc(s){ var d = document.createElement('div'); d.textContent = s || ''; return d.innerHTML; }

  function calcTotal(){
    var jenis = 0, qtyAll = 0, total = 0;
    Object.keys(cart).forEach(function(id){
      var q = cart[id];
      if (q > 0) {
        var p = PRODUCTS.find(function(x){ return Number(x.id) === Number(id); });
        if (p) { jenis++; qtyAll += q; total += Number(p.harga_jual) * q; }
      }
    });
    return { jenis: jenis, qtyAll: qtyAll, total: total };
  }

  function updateSummary(){
    var s = calcTotal();
    document.getElementById('headerCartBadge').textContent = s.qtyAll + ' item';
    document.getElementById('cartSummaryText').textContent = 'Total ' + s.jenis + ' Jenis (' + s.qtyAll + ' item)';
    document.getElementById('cartTotalText').textContent = rp(s.total);
    document.getElementById('btnProsesTotal').textContent = rp(s.total);
    var uang = parseFloat(uangEl.value) || 0;
    var kemb = uang - s.total;
    kembalianEl.textContent = kemb >= 0 ? rp(kemb) : ('Kurang ' + rp(Math.abs(kemb)));
    kembalianEl.style.color = kemb >= 0 ? '#065f46' : '#dc2626';
  }

  function renderProducts(){
    var q = searchEl.value.trim().toLowerCase();
    var filtered = PRODUCTS.filter(function(p){
      if (activeKat > 0 && Number(p.kategori_id) !== activeKat) return false;
      if (q !== '') {
        var hay = (p.nama + ' ' + p.kode + ' ' + p.barcode).toLowerCase();
        if (hay.indexOf(q) === -1) return false;
      }
      return true;
    });

    if (filtered.length === 0) {
      listEl.innerHTML = '<div class="ui-card" style="text-align:center;"><span class="ui-card-sub">Barang tidak ditemukan.</span></div>';
      return;
    }

    listEl.innerHTML = filtered.map(function(p){
      var qty = cart[p.id] || 0;
      var stk = Number(p.stok);
      var minStk = Number(p.stok_minimum) > 0 ? Number(p.stok_minimum) : 5;
      var badgeCls = stk <= 0 ? 'pill-warn' : (stk <= minStk ? 'pill-warn' : 'pill-open');
      var badgeTxt = stk <= 0 ? 'Habis' : ('Stok ' + stk + (stk <= minStk ? ' - Menipis' : ''));
      var init = (p.nama || 'BR').split(/\s+/).slice(0,2).map(function(w){ return w[0] || ''; }).join('').toUpperCase();
      var rightHtml = qty > 0
        ? '<div class="qty-stepper"><button type="button" class="minus" data-id="'+p.id+'">-</button><strong>'+qty+'</strong><button type="button" class="plus" data-id="'+p.id+'">+</button></div>'
        : '<button type="button" class="btn-add-item" data-id="'+p.id+'" '+(stk <= 0 ? 'disabled' : '')+'>+ Tambah</button>';

      return '<div class="kasir-item '+(qty > 0 ? 'in-cart' : '')+'">' +
        '<div style="display:flex;align-items:center;gap:10px;min-width:0;">' +
          '<div class="kasir-thumb">'+(p.foto ? '<img src="'+esc(p.foto)+'" alt="">' : esc(init))+'</div>' +
          '<div style="min-width:0;">' +
            '<div style="font-size:13px;font-weight:800;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">'+esc(p.nama)+'</div>' +
            '<div style="display:flex;align-items:center;gap:6px;margin-top:2px;">' +
              '<span style="font-size:12px;font-weight:700;">'+rp(p.harga_jual)+'</span>' +
              '<span class="pill '+badgeCls+'" style="padding:2px 7px;font-size:10px;">'+esc(badgeTxt)+'</span>' +
            '</div>' +
            (qty > 0 ? '<div style="font-size:11px;color:var(--primary-dark);font-weight:700;">Subtotal: '+rp(p.harga_jual * qty)+'</div>' : '') +
          '</div>' +
        '</div>' +
        rightHtml +
      '</div>';
    }).join('');
  }

  function changeQty(id, delta){
    var p = PRODUCTS.find(function(x){ return Number(x.id) === Number(id); });
    if (!p) return;
    var next = (cart[id] || 0) + delta;
    if (next <= 0) delete cart[id];
    else if (next > Number(p.stok)) { alert('Stok maksimal ' + p.stok); return; }
    else cart[id] = next;
    renderProducts();
    updateSummary();
  }

  listEl.addEventListener('click', function(e){
    var addBtn = e.target.closest('.btn-add-item');
    if (addBtn) { changeQty(addBtn.getAttribute('data-id'), 1); return; }
    var plusBtn = e.target.closest('.plus');
    if (plusBtn) { changeQty(plusBtn.getAttribute('data-id'), 1); return; }
    var minBtn = e.target.closest('.minus');
    if (minBtn) { changeQty(minBtn.getAttribute('data-id'), -1); return; }
  });

  searchEl.addEventListener('input', renderProducts);
  searchEl.addEventListener('keydown', function(e){
    if (e.key === 'Enter') {
      e.preventDefault();
      var q = searchEl.value.trim().toLowerCase();
      var exact = PRODUCTS.find(function(p){ return (p.barcode && p.barcode.toLowerCase() === q) || p.kode.toLowerCase() === q; });
      if (exact && Number(exact.stok) > 0) {
        changeQty(exact.id, 1);
        searchEl.value = '';
        renderProducts();
      }
    }
  });

  document.querySelectorAll('#katChips .chip').forEach(function(c){
    c.addEventListener('click', function(){
      document.querySelectorAll('#katChips .chip').forEach(function(x){ x.classList.remove('active'); });
      c.classList.add('active');
      activeKat = Number(c.getAttribute('data-kat'));
      renderProducts();
    });
  });

  document.querySelectorAll('#payMethods .pay-btn').forEach(function(b){
    b.addEventListener('click', function(){
      document.querySelectorAll('#payMethods .pay-btn').forEach(function(x){ x.classList.remove('active'); });
      b.classList.add('active');
      activeMethod = b.getAttribute('data-method');
      document.getElementById('tunaiPanel').hidden = activeMethod !== 'tunai';
      document.getElementById('kasbonPanel').hidden = activeMethod !== 'kasbon';
    });
  });

  document.getElementById('pelangganId').addEventListener('change', function(){
    document.getElementById('pelangganBaruBox').hidden = Number(this.value) > 0;
  });

  uangEl.addEventListener('input', updateSummary);
  document.getElementById('btnUangPas').addEventListener('click', function(){
    uangEl.value = calcTotal().total;
    updateSummary();
  });
  document.querySelectorAll('.quick-cash').forEach(function(b){
    b.addEventListener('click', function(){
      uangEl.value = b.getAttribute('data-cash');
      updateSummary();
    });
  });

  document.getElementById('btnProses').addEventListener('click', function(){
    var s = calcTotal();
    if (s.qtyAll === 0) { alert('Keranjang masih kosong.'); return; }
    var items = Object.keys(cart).map(function(id){ return { id: Number(id), qty: cart[id] }; });
    var payload = {
      csrf: CSRF,
      items: items,
      metode_bayar: activeMethod,
      uang_diterima: parseFloat(uangEl.value) || 0,
      pelanggan_id: Number(document.getElementById('pelangganId').value || 0),
      pelanggan_baru: document.getElementById('pelangganBaru').value.trim(),
      pelanggan_wa: document.getElementById('pelangganWa').value.trim(),
      jatuh_tempo: document.getElementById('jatuhTempo').value
    };

    var btn = this;
    btn.disabled = true;
    fetch('backend/proses_transaksi.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    })
    .then(function(r){ return r.json(); })
    .then(function(res){
      btn.disabled = false;
      msgEl.hidden = false;
      if (res.ok) {
        msgEl.className = 'alert-box alert-ok';
        msgEl.textContent = 'Transaksi #' + res.kode_transaksi + ' berhasil (' + rp(res.total) + (res.metode_bayar === 'tunai' ? ', Kembalian ' + rp(res.kembalian) : '') + ').';
        items.forEach(function(it){
          var p = PRODUCTS.find(function(x){ return Number(x.id) === it.id; });
          if (p) p.stok = Number(p.stok) - it.qty;
        });
        cart = {};
        uangEl.value = 0;
        renderProducts();
        updateSummary();
      } else {
        msgEl.className = 'alert-box alert-err';
        msgEl.textContent = res.error || 'Gagal memproses transaksi.';
      }
    })
    .catch(function(){
      btn.disabled = false;
      msgEl.hidden = false;
      msgEl.className = 'alert-box alert-err';
      msgEl.textContent = 'Kesalahan jaringan saat memproses transaksi.';
    });
  });

  renderProducts();
  updateSummary();
})();
</script>
</body>
</html>