<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>FashionHub - Kids</title>
    <link rel="stylesheet" href="assets/app.css" />
  </head>
  <body>
    <div id="navbar"></div>
    <main class="container">
      <div class="hero center">
        <h1>Kids</h1>
        <p class="muted">Latest kids collection.</p>
      </div>
      <div id="status" class="center muted" style="margin-top:2rem"></div>
      <div id="grid" class="grid"></div>
    </main>

    <script type="module">
      import { renderNavbar, getUser, moneyRs } from './assets/ui.js';
      import { productsAPI, cartAPI } from './assets/api.js';

      renderNavbar('kids.html');

      const status = document.getElementById('status');
      const grid = document.getElementById('grid');

      const addToCart = async (product) => {
        const user = getUser();
        if (!user?.id) {
          alert('Please login first!');
          window.location.href = 'login.html';
          return;
        }
        await cartAPI.add(user.id, [{ product_id: product.id, quantity: 1 }]);
        alert(`${product.name} added to cart!`);
      };

      const render = (products) => {
        grid.innerHTML = products
          .map((p) => {
            const detailHref = `product.html?id=${encodeURIComponent(p.id)}`;
            return `
              <div class="card">
                <a href="${detailHref}" class="card__media-link">
                  <img src="${p.image || 'https://via.placeholder.com/320x250?text=No+Image'}" alt="${p.name || ''}">
                </a>
                <div class="pad">
                  <a href="${detailHref}" class="card__title-link">
                    <h3 style="margin:.2rem 0 .5rem">${p.name || ''}</h3>
                  </a>
                  <div class="price">${moneyRs(p.price)}</div>
                  <button type="button" class="btn" data-add="${p.id}">Add to Cart</button>
                </div>
              </div>
            `;
          })
          .join('');

        grid.querySelectorAll('[data-add]').forEach((btn) => {
          btn.addEventListener('click', () => {
            const id = btn.getAttribute('data-add');
            const prod = products.find((x) => String(x.id) === String(id));
            if (prod) addToCart(prod).catch((e) => alert('Failed to add: ' + e.message));
          });
        });
      };

      (async () => {
        try {
          status.textContent = 'Loading products...';
          const data = await productsAPI.getAll('kids');
          render(Array.isArray(data) ? data : []);
          status.textContent = '';
        } catch (e) {
          status.textContent = 'Failed to load products.';
          alert(e.message);
        }
      })();
    </script>
  </body>
</html>

