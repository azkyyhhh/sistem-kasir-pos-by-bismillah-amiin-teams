/**
 * AMANAH STORE - TAMBAH BARANG CONTROLLER
 * Menangani pemilihan satuan barang, kalkulasi otomatis margin keuntungan,
 * dan validasi simpan produk baru
 */

document.addEventListener('DOMContentLoaded', () => {
    initSatuanOptions();
    initMarginCalculator();
    initFormSubmit();
});

function initSatuanOptions() {
    const buttons = document.querySelectorAll('.satuan-option-btn');
    buttons.forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            buttons.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
        });
    });
}

function initMarginCalculator() {
    const modalInput = document.getElementById('inputHargaModal');
    const jualInput = document.getElementById('inputHargaJual');
    const marginPercentEl = document.getElementById('marginPercentText');
    const profitNominalEl = document.getElementById('marginProfitNominal');

    function calculate() {
        if (!modalInput || !jualInput || !marginPercentEl || !profitNominalEl) return;
        const modal = parseFloat(modalInput.value.replace(/[^0-9]/g, '')) || 0;
        const jual = parseFloat(jualInput.value.replace(/[^0-9]/g, '')) || 0;

        if (jual > 0 && jual >= modal) {
            const profit = jual - modal;
            const margin = (profit / jual) * 100;
            profitNominalEl.textContent = `+Rp ${profit.toLocaleString('id-ID')}`;
            marginPercentEl.textContent = `${margin.toFixed(1)}% Margin`;
        } else if (jual > 0 && jual < modal) {
            const loss = modal - jual;
            profitNominalEl.textContent = `-Rp ${loss.toLocaleString('id-ID')}`;
            marginPercentEl.textContent = `Rugi!`;
        } else {
            profitNominalEl.textContent = `Rp 0`;
            marginPercentEl.textContent = `0.0% Margin`;
        }
    }

    if (modalInput) modalInput.addEventListener('input', calculate);
    if (jualInput) jualInput.addEventListener('input', calculate);
}

function initFormSubmit() {
    const btnSave = document.getElementById('btnSimpanBarang') || document.querySelector('.sticky-bottom-action-bar button');
    if (btnSave) {
        btnSave.addEventListener('click', (e) => {
            e.preventDefault();
            const namaInput = document.querySelector('input[placeholder*="Beras"]') || document.querySelector('input[type="text"]');
            const nama = namaInput?.value?.trim() || 'Barang Baru';
            showToast(`Produk '${nama}' berhasil ditambahkan ke katalog!`, 'success');
            setTimeout(() => {
                window.location.href = 'data-barang.html';
            }, 1500);
        });
    }
}
