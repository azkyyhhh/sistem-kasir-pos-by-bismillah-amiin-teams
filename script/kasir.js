/**
 * AMANAH STORE - KASIR POS CONTROLLER
 * Menangani counter item, subtotal realtime, pemilihan metode pembayaran,
 * perhitungan kembalian dan proses checkout transaksi
 */

document.addEventListener('DOMContentLoaded', () => {
  initPosCounters();
  initPaymentMethodSelection();
  initQuickMoneyPills();
  initNominalDiterimaInput();
  initProsesTransaksi();
});

function initPosCounters() {
  const wrappers = document.querySelectorAll('.pos-counter-wrapper');
  wrappers.forEach(wrapper => {
    const btnMinus = wrapper.querySelector('.btn-counter-minus');
    const btnPlus = wrapper.querySelector('.btn-counter-plus');
    const countEl = wrapper.querySelector('.counter-value');
    const subtotalEl = wrapper.querySelector('.counter-subtotal');
    const price = parseInt(wrapper.getAttribute('data-price') || '0', 10);

    if (btnMinus && btnPlus && countEl) {
      btnPlus.addEventListener('click', () => {
        let val = parseInt(countEl.textContent.trim(), 10) || 0;
        val++;
        countEl.textContent = val;
        if (subtotalEl) {
          subtotalEl.textContent = `(Total: Rp ${(val * price).toLocaleString('id-ID')})`;
        }
        recalculatePosTotals();
      });

      btnMinus.addEventListener('click', () => {
        let val = parseInt(countEl.textContent.trim(), 10) || 0;
        if (val > 1) {
          val--;
          countEl.textContent = val;
          if (subtotalEl) {
            subtotalEl.textContent = `(Total: Rp ${(val * price).toLocaleString('id-ID')})`;
          }
          recalculatePosTotals();
        }
      });
    }
  });
}

function recalculatePosTotals() {
  let total = 0;
  const wrappers = document.querySelectorAll('.pos-counter-wrapper');
  wrappers.forEach(w => {
    const count = parseInt(w.querySelector('.counter-value')?.textContent.trim() || '0', 10);
    const price = parseInt(w.getAttribute('data-price') || '0', 10);
    total += count * price;
  });

  const totalTagihanEl = document.getElementById('posTotalTagihan');
  const btnTotalEl = document.getElementById('posBtnTotal');
  const formatted = `Rp ${total.toLocaleString('id-ID')}`;

  if (totalTagihanEl) totalTagihanEl.textContent = formatted;
  if (btnTotalEl) btnTotalEl.textContent = formatted;

  // Recalculate change with current received cash
  const nominalInput = document.getElementById('posNominalDiterima');
  if (nominalInput) {
    const raw = nominalInput.value.replace(/[^0-9]/g, '');
    const received = parseInt(raw || '0', 10);
    if (received > 0) {
      updateChangeDisplay(received, total);
    }
  }
}

function initPaymentMethodSelection() {
  const methodBtns = document.querySelectorAll('.payment-method-card, .btn-pay-method');
  methodBtns.forEach(btn => {
    btn.addEventListener('click', () => {
      methodBtns.forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      const methodName = btn.textContent.trim();
      showToast(`Metode pembayaran: ${methodName}`, 'default');
    });
  });
}

function initQuickMoneyPills() {
  const quickPills = document.querySelectorAll('.quick-money-pill');
  const nominalInput = document.getElementById('posNominalDiterima');

  quickPills.forEach(pill => {
    pill.addEventListener('click', () => {
      quickPills.forEach(p => p.classList.remove('active'));
      pill.classList.add('active');
      const val = pill.getAttribute('data-val');
      if (val && nominalInput) {
        nominalInput.value = `Rp ${parseInt(val, 10).toLocaleString('id-ID')}`;
        const total = getCurrentTotal();
        updateChangeDisplay(parseInt(val, 10), total);
      }
    });
  });
}

function initNominalDiterimaInput() {
  const nominalInput = document.getElementById('posNominalDiterima');
  if (!nominalInput) return;

  nominalInput.addEventListener('input', (e) => {
    const raw = e.target.value.replace(/[^0-9]/g, '');
    const received = parseInt(raw || '0', 10);
    const total = getCurrentTotal();
    updateChangeDisplay(received, total);
  });
}

function getCurrentTotal() {
  const totalTagihanEl = document.getElementById('posTotalTagihan');
  if (!totalTagihanEl) return 73500;
  const num = parseInt(totalTagihanEl.textContent.replace(/[^0-9]/g, ''), 10);
  return num || 73500;
}

function updateChangeDisplay(received, total) {
  const kembalianEl = document.getElementById('posKembalian');
  if (!kembalianEl) return;

  const diff = received - total;
  if (diff >= 0) {
    kembalianEl.textContent = `Rp ${diff.toLocaleString('id-ID')}`;
    kembalianEl.parentElement.style.backgroundColor = 'var(--accent-green-subtle)';
    kembalianEl.style.color = '#065f46';
  } else {
    kembalianEl.textContent = `Kurang Rp ${Math.abs(diff).toLocaleString('id-ID')}`;
    kembalianEl.parentElement.style.backgroundColor = 'var(--accent-red-subtle)';
    kembalianEl.style.color = 'var(--accent-red)';
  }
}

function initProsesTransaksi() {
  const btnProses = document.getElementById('btnProsesTransaksi');
  if (!btnProses) return;

  btnProses.addEventListener('click', () => {
    const total = getCurrentTotal();
    showToast(`Transaksi Rp ${total.toLocaleString('id-ID')} Berhasil Dicatat! Struk siap cetak.`, 'success');
  });
}
