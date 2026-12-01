/**
 * AMANAH STORE - DATA BARANG CONTROLLER
 * Menangani filter kategori, pencarian katalog barang, dan penambahan cepat
 */

document.addEventListener('DOMContentLoaded', () => {
  initCategoryPills();
  initProductSearch();
});

function initCategoryPills() {
  const pills = document.querySelectorAll('.filter-pill');
  const products = document.querySelectorAll('.product-card');

  pills.forEach(pill => {
    pill.addEventListener('click', () => {
      pills.forEach(p => p.classList.remove('active'));
      pill.classList.add('active');
      const cat = pill.textContent.trim().toLowerCase();

      products.forEach(card => {
        const productCat = (card.getAttribute('data-category') || card.textContent).toLowerCase();
        if (cat === 'semua' || productCat.includes(cat)) {
          card.style.display = '';
        } else {
          card.style.display = 'none';
        }
      });
    });
  });
}

function initProductSearch() {
  const searchInput = document.querySelector('.search-input');
  if (!searchInput) return;

  searchInput.addEventListener('input', (e) => {
    const query = e.target.value.toLowerCase().trim();
    const products = document.querySelectorAll('.product-card');
    let matched = 0;

    products.forEach(card => {
      const text = card.textContent.toLowerCase();
      if (text.includes(query)) {
        card.style.display = '';
        matched++;
      } else {
        card.style.display = 'none';
      }
    });

    const countHeader = document.querySelector('.catalog-title');
    if (countHeader) {
      if (query === '') {
        countHeader.textContent = 'Katalog Barang (48)';
      } else {
        countHeader.textContent = `Hasil Pencarian (${matched})`;
      }
    }
  });
}
