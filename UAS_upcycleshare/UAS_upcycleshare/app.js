const API = 'http://localhost/upcycleshare/api';
let token = localStorage.getItem('token') || null;
let currentUser = JSON.parse(localStorage.getItem('user') || 'null');
let cart = [];

// ===================== AUTH =====================
function switchTab(tab) {
  document.getElementById('login-form').style.display = tab === 'login' ? 'block' : 'none';
  document.getElementById('register-form').style.display = tab === 'register' ? 'block' : 'none';
  document.querySelectorAll('.tab-btn').forEach((b, i) => {
    b.classList.toggle('active', (i === 0 && tab === 'login') || (i === 1 && tab === 'register'));
  });
}

async function handleLogin() {
  const email = document.getElementById('login-email').value;
  const password = document.getElementById('login-password').value;
  const msg = document.getElementById('auth-msg');
  try {
    const res = await fetch(`${API}/auth.php?action=login`, {
      method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ email, password })
    });
    const data = await res.json();
    if (res.ok) {
      token = data.token;
      currentUser = data.user;
      localStorage.setItem('token', token);
      localStorage.setItem('user', JSON.stringify(currentUser));
      initApp();
    } else {
      msg.textContent = data.error;
      msg.className = 'auth-msg error';
    }
  } catch(e) {
    msg.textContent = 'Gagal terhubung ke server';
    msg.className = 'auth-msg error';
  }
}

async function handleRegister() {
  const name = document.getElementById('reg-name').value;
  const email = document.getElementById('reg-email').value;
  const password = document.getElementById('reg-password').value;
  const location = document.getElementById('reg-location').value;
  const msg = document.getElementById('auth-msg');
  const res = await fetch(`${API}/auth.php?action=register`, {
    method: 'POST', headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ name, email, password, location })
  });
  const data = await res.json();
  msg.textContent = res.ok ? 'Registrasi berhasil! Silakan login.' : data.error;
  msg.className = 'auth-msg ' + (res.ok ? 'success' : 'error');
  if (res.ok) switchTab('login');
}

async function logout() {
  await fetch(`${API}/auth.php?action=logout`, {
    method: 'POST', headers: { Authorization: `Bearer ${token}` }
  });
  token = null; currentUser = null;
  localStorage.clear();
  location.reload();
}

// ===================== INIT =====================
function initApp() {
  document.getElementById('auth-screen').style.display = 'none';
  document.getElementById('app').style.display = 'grid';
  document.getElementById('user-name').textContent = currentUser?.name || 'User';
  document.getElementById('user-location').textContent = '📍 ' + (currentUser?.location || 'Tidak diset');
  loadDashboard();
  loadProfile();
}

function showPage(page) {
  document.querySelectorAll('.page').forEach(p => p.classList.remove('active'));
  document.getElementById(`page-${page}`)?.classList.add('active');
  document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
  document.querySelector(`.nav-item[onclick*="${page}"]`)?.classList.add('active');
  if (page === 'items') loadItemsTable();
  if (page === 'donations') loadDonations();
  if (page === 'favorites') loadFavorites();
}

// ===================== DASHBOARD =====================
async function loadDashboard() {
  await loadCategories();
  await loadPopularItems();
  await loadRecentItems();
  await loadDonationSummary();
}

async function loadCategories() {
  const res = await fetch(`${API}/categories.php`);
  const cats = await res.json();
  const grid = document.getElementById('categories-grid');
  grid.innerHTML = cats.map(c => `
    <div class="category-chip" onclick="filterByCategory(${c.id}, this)">
      <span>${c.icon || '📦'}</span><p>${c.name}</p>
    </div>
  `).join('');
}

async function loadPopularItems() {
  const res = await fetch(`${API}/items.php?filter=popular`);
  const items = await res.json();
  renderItemGrid('popular-grid', items.slice(0, 3));
}

async function loadRecentItems() {
  const res = await fetch(`${API}/items.php`);
  const items = await res.json();
  renderItemGrid('recent-grid', items.slice(0, 3));
}

function renderItemGrid(containerId, items) {
  const grid = document.getElementById(containerId);
  if (!items.length) { grid.innerHTML = '<p style="color:#999;font-size:14px">Belum ada item</p>'; return; }
  grid.innerHTML = items.map(i => `
    <div class="item-card">
      <div class="item-thumb">
        ${i.image_url ? `<img src="${i.image_url}" alt="${i.title}" onerror="this.parentElement.textContent='♻️'"/>` : '♻️'}
      </div>
      <div class="item-info">
        <h4>${i.title}</h4>
        <div class="item-price">
          <span>$${parseFloat(i.price).toFixed(2)}</span>
          <button class="btn-add" onclick="addToCart(${i.id},'${i.title}',${i.price})">+</button>
        </div>
        <p class="item-meta">${i.distance_km || 4.87} km • 21 min</p>
      </div>
    </div>
  `).join('');
}

async function filterByCategory(categoryId, el) {
  document.querySelectorAll('.category-chip').forEach(c => c.classList.remove('active'));
  el.classList.add('active');
  const res = await fetch(`${API}/items.php?category=${categoryId}`);
  const items = await res.json();
  renderItemGrid('popular-grid', items.slice(0, 3));
}

async function searchItems(q) {
  if (!q) return loadDashboard();
  const res = await fetch(`${API}/items.php?search=${encodeURIComponent(q)}`);
  const items = await res.json();
  renderItemGrid('popular-grid', items);
}

// ===================== CART =====================
function addToCart(id, title, price) {
  const existing = cart.find(c => c.id === id);
  if (existing) { existing.qty++; } else { cart.push({ id, title, price, qty: 1 }); }
  renderCart();
}

function renderCart() {
  const container = document.getElementById('cart-items');
  let total = 0;
  container.innerHTML = cart.map(c => {
    total += c.price * c.qty;
    return `<div class="cart-item"><span>${c.title} x${c.qty}</span><span>$${(c.price*c.qty).toFixed(2)}</span></div>`;
  }).join('');
  document.getElementById('cart-total').textContent = `$${total.toFixed(2)}`;
}

function checkout() {
  if (!cart.length) return alert('Keranjang kosong!');
  cart.forEach(async c => {
    await fetch(`${API}/donations.php`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Authorization: `Bearer ${token}` },
      body: JSON.stringify({ item_id: c.id, quantity: c.qty, amount: c.price * c.qty })
    });
  });
  cart = [];
  renderCart();
  alert('Checkout berhasil! Donasi telah dicatat.');
  loadDonationSummary();
}

async function loadDonationSummary() {
  const res = await fetch(`${API}/donations.php`, { headers: { Authorization: `Bearer ${token}` } });
  const donations = await res.json();
  const total = donations.reduce((s, d) => s + parseFloat(d.amount || 0), 0);
  document.getElementById('total-donated').textContent = `Rp ${(total * 15000).toLocaleString('id-ID')}`;
}

// ===================== ITEMS TABLE =====================
async function loadItemsTable() {
  const res = await fetch(`${API}/items.php`);
  const items = await res.json();
  const container = document.getElementById('items-table-container');

  // Populate category dropdown too
  const catRes = await fetch(`${API}/categories.php`);
  const cats = await catRes.json();
  const catMap = {};
  cats.forEach(c => { catMap[c.id] = c.name; });

  const catOptions = cats.map(c => `<option value="${c.id}">${c.name}</option>`).join('');
  document.getElementById('item-category').innerHTML = catOptions;
  document.getElementById('donation-item').innerHTML = '<option value="">Pilih Item</option>' +
    items.map(i => `<option value="${i.id}">${i.title}</option>`).join('');

  if (!items.length) { container.innerHTML = '<p style="padding:24px;color:#999">Belum ada item. Tambahkan item pertamamu!</p>'; return; }

  container.innerHTML = `
    <table class="data-table">
      <thead><tr>
        <th>#</th><th>Gambar</th><th>Judul</th><th>Kategori</th><th>Harga</th><th>Status</th><th>Aksi</th>
      </tr></thead>
      <tbody>
        ${items.map((i, idx) => `
          <tr>
            <td>${idx + 1}</td>
            <td style="font-size:24px">${i.image_url ? `<img src="${i.image_url}" style="width:40px;height:40px;border-radius:8px;object-fit:cover" onerror="this.textContent='♻️'"/>` : '♻️'}</td>
            <td><strong>${i.title}</strong><br><small style="color:#999">${(i.description||'').substring(0,50)}</small></td>
            <td>${catMap[i.category_id] || i.category_name || '-'}</td>
            <td><strong>$${parseFloat(i.price).toFixed(2)}</strong></td>
            <td><span class="badge badge-${i.status}">${i.status}</span></td>
            <td style="display:flex;gap:6px">
              <button class="btn-edit" onclick="editItem(${i.id},'${i.title}','${(i.description||'').replace(/'/g,"\\'")}',${i.price},${i.category_id},'${i.image_url||''}')">Edit</button>
              <button class="btn-delete" onclick="deleteItem(${i.id})">Hapus</button>
            </td>
          </tr>
        `).join('')}
      </tbody>
    </table>
  `;
}

function openItemModal(id = null) {
  document.getElementById('item-id').value = '';
  document.getElementById('item-title').value = '';
  document.getElementById('item-desc').value = '';
  document.getElementById('item-price').value = '';
  document.getElementById('item-image').value = '';
  document.getElementById('item-modal-title').textContent = 'Tambah Item Upcycle';
  document.getElementById('item-modal').style.display = 'flex';
}

function editItem(id, title, desc, price, categoryId, imageUrl) {
  document.getElementById('item-id').value = id;
  document.getElementById('item-title').value = title;
  document.getElementById('item-desc').value = desc;
  document.getElementById('item-price').value = price;
  document.getElementById('item-category').value = categoryId;
  document.getElementById('item-image').value = imageUrl;
  document.getElementById('item-modal-title').textContent = 'Edit Item Upcycle';
  document.getElementById('item-modal').style.display = 'flex';
}

async function saveItem() {
  const id = document.getElementById('item-id').value;
  const body = {
    title: document.getElementById('item-title').value,
    description: document.getElementById('item-desc').value,
    price: parseFloat(document.getElementById('item-price').value),
    category_id: parseInt(document.getElementById('item-category').value),
    image_url: document.getElementById('item-image').value,
  };
  if (!body.title || !body.price) return alert('Judul dan harga wajib diisi');
  const url = id ? `${API}/items.php?id=${id}` : `${API}/items.php`;
  const method = id ? 'PUT' : 'POST';
  const res = await fetch(url, {
    method, headers: { 'Content-Type': 'application/json', Authorization: `Bearer ${token}` },
    body: JSON.stringify(body)
  });
  const data = await res.json();
  alert(data.message || data.error);
  if (res.ok) { closeModal('item-modal'); loadItemsTable(); }
}

async function deleteItem(id) {
  if (!confirm('Yakin hapus item ini?')) return;
  const res = await fetch(`${API}/items.php?id=${id}`, {
    method: 'DELETE', headers: { Authorization: `Bearer ${token}` }
  });
  const data = await res.json();
  alert(data.message || data.error);
  if (res.ok) loadItemsTable();
}

// ===================== DONATIONS =====================
async function loadDonations() {
  const res = await fetch(`${API}/donations.php`, { headers: { Authorization: `Bearer ${token}` } });
  const donations = await res.json();
  const container = document.getElementById('donations-list');
  if (!donations.length) { container.innerHTML = '<p style="color:#999;padding:20px">Belum ada donasi.</p>'; return; }
  container.innerHTML = donations.map(d => `
    <div class="donation-row">
      <div>
        <strong>${d.item_title}</strong>
        <p style="font-size:13px;color:#999">Qty: ${d.quantity} • $${parseFloat(d.amount).toFixed(2)}</p>
      </div>
      <div style="display:flex;align-items:center;gap:8px">
        <span class="badge badge-${d.status}">${d.status}</span>
        <button class="btn-delete" onclick="deleteDonation(${d.id})">Hapus</button>
      </div>
    </div>
  `).join('');
}

function openDonationModal() {
  document.getElementById('donation-modal').style.display = 'flex';
}

async function saveDonation() {
  const item_id = document.getElementById('donation-item').value;
  const quantity = parseInt(document.getElementById('donation-qty').value) || 1;
  const amount = parseFloat(document.getElementById('donation-amount').value) || 0;
  if (!item_id) return alert('Pilih item terlebih dahulu');
  const res = await fetch(`${API}/donations.php`, {
    method: 'POST', headers: { 'Content-Type': 'application/json', Authorization: `Bearer ${token}` },
    body: JSON.stringify({ item_id, quantity, amount })
  });
  const data = await res.json();
  alert(data.message || data.error);
  if (res.ok) { closeModal('donation-modal'); loadDonations(); loadDonationSummary(); }
}

async function deleteDonation(id) {
  if (!confirm('Hapus donasi ini?')) return;
  const res = await fetch(`${API}/donations.php?id=${id}`, {
    method: 'DELETE', headers: { Authorization: `Bearer ${token}` }
  });
  const data = await res.json();
  alert(data.message || data.error);
  if (res.ok) { loadDonations(); loadDonationSummary(); }
}


async function loadFavorites() {
  const res = await fetch(`${API}/items.php`);
  const items = await res.json();
  renderItemGrid('favorites-grid', items.slice(0, 6));
}


async function loadProfile() {
  const res = await fetch(`${API}/users.php`, { headers: { Authorization: `Bearer ${token}` } });
  const user = await res.json();
  document.getElementById('profile-name').value = user.name || '';
  document.getElementById('profile-location').value = user.location || '';
  document.getElementById('profile-avatar').value = user.avatar || '';
}

async function updateProfile() {
  const name = document.getElementById('profile-name').value;
  const location = document.getElementById('profile-location').value;
  const avatar = document.getElementById('profile-avatar').value;
  const res = await fetch(`${API}/users.php`, {
    method: 'PUT', headers: { 'Content-Type': 'application/json', Authorization: `Bearer ${token}` },
    body: JSON.stringify({ name, location, avatar })
  });
  const data = await res.json();
  alert(data.message || data.error);
  if (res.ok) {
    currentUser.name = name; currentUser.location = location;
    localStorage.setItem('user', JSON.stringify(currentUser));
    document.getElementById('user-name').textContent = name;
    document.getElementById('user-location').textContent = '📍 ' + location;
  }
}

async function deleteAccount() {
  if (!confirm('Yakin hapus akun? Semua data akan terhapus permanen!')) return;
  const res = await fetch(`${API}/users.php`, {
    method: 'DELETE', headers: { Authorization: `Bearer ${token}` }
  });
  if (res.ok) { localStorage.clear(); location.reload(); }
}


function closeModal(id) { document.getElementById(id).style.display = 'none'; }


window.onload = () => {
  if (token && currentUser) { initApp(); }
};