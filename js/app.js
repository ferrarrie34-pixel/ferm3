// ===== Фермерский Рынок — Главный JS =====

const API_URL = 'api.php';

// ===== Состояние приложения =====
const state = {
    cart: JSON.parse(localStorage.getItem('farm_cart') || '[]'),
    currentCategory: '',
    currentRegion: 0,
    searchQuery: '',
    deliveryType: 'courier',
    products: [],
    categories: [],
    regions: [],
    total: 0,
    offset: 0,
    limit: 12,
};

// ===== Иконки категорий (эмодзи) =====
const categoryEmoji = {
    vegetables: '🥕',
    fruits: '🍎',
    dairy: '🥛',
    meat: '🥩',
    honey: '🍯',
    grains: '🌾',
    eggs: '🥚',
    oils: '🫙',
    default: '🌿',
};

function getProductEmoji(categorySlug) {
    return categoryEmoji[categorySlug] || categoryEmoji.default;
}

// ===== Утилиты =====
function formatPrice(price) {
    return Number(price).toLocaleString('ru-RU') + ' ₽';
}

function showToast(message, type = 'success') {
    const toast = document.getElementById('toast');
    if (!toast) return;
    toast.textContent = message;
    toast.className = 'toast show ' + type;
    setTimeout(() => toast.classList.remove('show'), 3000);
}

function api(action, params = {}, method = 'GET') {
    let url = API_URL + '?action=' + action;
    let options = { method };

    if (method === 'GET') {
        const q = new URLSearchParams(params).toString();
        if (q) url += '&' + q;
    } else {
        options.headers = { 'Content-Type': 'application/json' };
        options.body = JSON.stringify(params);
    }

    return fetch(url, options)
        .then(r => r.json())
        .catch(err => { console.error(err); return { error: 'Ошибка соединения' }; });
}

// ===== Корзина =====
function saveCart() {
    localStorage.setItem('farm_cart', JSON.stringify(state.cart));
    updateCartUI();
}

function addToCart(product, qty = 1) {
    const existing = state.cart.find(i => i.product_id === product.id);
    if (existing) {
        existing.quantity = Math.min(existing.quantity + qty, product.stock || 99);
    } else {
        state.cart.push({
            product_id: product.id,
            name: product.name,
            price: parseFloat(product.price),
            unit: product.unit,
            farmer: product.farm_name || '',
            category_slug: product.category_slug,
            quantity: qty,
            stock: parseInt(product.stock) || 99,
        });
    }
    saveCart();
    showToast(`🛒 «${product.name}» добавлен в корзину`);
}

function removeFromCart(productId) {
    state.cart = state.cart.filter(i => i.product_id !== productId);
    saveCart();
}

function changeQty(productId, delta) {
    const item = state.cart.find(i => i.product_id === productId);
    if (!item) return;
    const newQty = item.quantity + delta;
    if (newQty <= 0) {
        removeFromCart(productId);
    } else {
        item.quantity = Math.min(newQty, item.stock);
        saveCart();
    }
}

function getCartTotal() {
    return state.cart.reduce((sum, i) => sum + i.price * i.quantity, 0);
}

function getCartCount() {
    return state.cart.reduce((sum, i) => sum + i.quantity, 0);
}

function calcDeliveryCost() {
    const total = getCartTotal();
    if (state.deliveryType === 'pickup') return 0;
    if (state.deliveryType === 'post') return 450;
    if (total >= 3000) return 0;
    return 300;
}

function updateCartUI() {
    const count = getCartCount();
    const total = getCartTotal();
    const delivery = calcDeliveryCost();
    const grand = total + delivery;

    // Счётчик в шапке
    const cartCountEl = document.getElementById('cart-count');
    if (cartCountEl) cartCountEl.textContent = count;

    // Итог в шапке
    const cartTotalEl = document.getElementById('cart-total-header');
    if (cartTotalEl) cartTotalEl.textContent = formatPrice(grand);

    // Панель корзины
    const cartItemsEl = document.getElementById('cart-items');
    if (!cartItemsEl) return;

    if (state.cart.length === 0) {
        cartItemsEl.innerHTML = `
            <div class="cart-empty">
                <div class="cart-empty-icon">🛒</div>
                <p>Корзина пуста</p>
                <p style="font-size:13px;margin-top:8px;color:var(--gray-3)">Добавьте свежие продукты с фермы</p>
            </div>`;
    } else {
        cartItemsEl.innerHTML = state.cart.map(item => `
            <div class="cart-item" data-id="${item.product_id}">
                <div class="cart-item-emoji">${getProductEmoji(item.category_slug)}</div>
                <div class="cart-item-info">
                    <div class="cart-item-name">${escHtml(item.name)}</div>
                    <div class="cart-item-farmer">${escHtml(item.farmer)}</div>
                    <div class="cart-item-controls">
                        <button class="qty-btn" onclick="changeQty(${item.product_id}, -1)">−</button>
                        <span class="qty-val">${item.quantity}</span>
                        <button class="qty-btn" onclick="changeQty(${item.product_id}, 1)">+</button>
                        <span class="unit-label">${escHtml(item.unit)}</span>
                    </div>
                </div>
                <div style="display:flex;flex-direction:column;align-items:flex-end;gap:4px">
                    <div class="cart-item-price">${formatPrice(item.price * item.quantity)}</div>
                    <button class="cart-item-remove" onclick="removeFromCart(${item.product_id})" title="Удалить">✕</button>
                </div>
            </div>`).join('');
    }

    // Итоги
    const subtotalEl = document.getElementById('cart-subtotal');
    const deliveryEl = document.getElementById('cart-delivery-cost');
    const grandEl = document.getElementById('cart-grand');
    const deliveryNoteEl = document.getElementById('cart-delivery-note');

    if (subtotalEl) subtotalEl.textContent = formatPrice(total);
    if (deliveryEl) deliveryEl.textContent = delivery > 0 ? formatPrice(delivery) : 'Бесплатно';
    if (grandEl) grandEl.textContent = formatPrice(grand);
    if (deliveryNoteEl) {
        if (state.deliveryType === 'courier' && total < 3000) {
            const left = 3000 - total;
            deliveryNoteEl.textContent = `Ещё ${formatPrice(left)} — и доставка бесплатна`;
        } else if (delivery === 0 && state.deliveryType !== 'pickup') {
            deliveryNoteEl.textContent = '🎉 Бесплатная доставка!';
        } else {
            deliveryNoteEl.textContent = '';
        }
    }

    // Кнопка оформить заказ
    const checkoutBtn = document.getElementById('checkout-btn');
    if (checkoutBtn) {
        checkoutBtn.disabled = state.cart.length === 0;
        checkoutBtn.style.opacity = state.cart.length === 0 ? '0.5' : '1';
    }
}

function escHtml(str) {
    return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

// ===== Открытие/закрытие корзины =====
function openCart() {
    document.getElementById('cart-overlay').classList.add('open');
    document.getElementById('cart-panel').classList.add('open');
    document.body.style.overflow = 'hidden';
    updateCartUI();
}

function closeCart() {
    document.getElementById('cart-overlay').classList.remove('open');
    document.getElementById('cart-panel').classList.remove('open');
    document.body.style.overflow = '';
}

// ===== Выбор типа доставки =====
function selectDelivery(type) {
    state.deliveryType = type;
    document.querySelectorAll('.delivery-option').forEach(el => {
        el.classList.toggle('active', el.dataset.type === type);
    });
    const addressRow = document.getElementById('address-row');
    if (addressRow) {
        addressRow.style.display = type === 'pickup' ? 'none' : '';
    }
    updateCartUI();
}

// ===== Загрузка товаров =====
async function loadProducts(append = false) {
    const grid = document.getElementById('products-grid');
    if (!grid) return;

    if (!append) {
        state.offset = 0;
        grid.innerHTML = '<div class="loading"><div class="spinner"></div><p>Загрузка...</p></div>';
    }

    const params = { limit: state.limit, offset: state.offset };
    if (state.currentCategory) params.category = state.currentCategory;
    if (state.currentRegion) params.region = state.currentRegion;
    if (state.searchQuery) params.search = state.searchQuery;

    const data = await api('get_products', params);

    if (data.error) {
        grid.innerHTML = `<div class="no-results"><div class="no-results-icon">⚠️</div><p>${data.error}</p></div>`;
        return;
    }

    state.total = data.total;
    state.products = append ? [...state.products, ...data.products] : data.products;

    if (!append) {
        if (data.products.length === 0) {
            grid.innerHTML = `
                <div class="no-results" style="grid-column:1/-1">
                    <div class="no-results-icon">🔍</div>
                    <p>Ничего не найдено</p>
                    <p style="font-size:13px;margin-top:6px;color:var(--gray-3)">Попробуйте изменить фильтры</p>
                </div>`;
            return;
        }
        grid.innerHTML = '';
    }

    data.products.forEach(p => {
        const card = createProductCard(p);
        grid.appendChild(card);
    });

    // Кнопка "Загрузить ещё"
    const loadMoreBtn = document.getElementById('load-more');
    if (loadMoreBtn) {
        const shown = (state.offset + state.limit);
        loadMoreBtn.style.display = shown < state.total ? 'flex' : 'none';
    }

    // Счётчик
    const countEl = document.getElementById('products-count');
    if (countEl) countEl.textContent = `Найдено: ${state.total}`;
}

function createProductCard(p) {
    const div = document.createElement('div');
    div.className = 'product-card';
    div.innerHTML = `
        <div class="product-image">
            ${p.image ? `<img src="${escHtml(p.image)}" alt="${escHtml(p.name)}" loading="lazy">` : ''}
            <span style="position:relative;z-index:1">${getProductEmoji(p.category_slug)}</span>
            ${p.is_featured == 1 ? '<span class="product-badge">Хит</span>' : ''}
            <span class="product-region-badge">📍 ${escHtml(p.region_name)}</span>
        </div>
        <div class="product-info">
            <div class="product-category">${escHtml(p.category_name)}</div>
            <div class="product-name" onclick="openProductModal(${p.id})">${escHtml(p.name)}</div>
            <div class="product-farmer">🌾 ${escHtml(p.farm_name)}</div>
        </div>
        <div class="product-footer">
            <div class="product-price">${formatPrice(p.price)} <span>/ ${escHtml(p.unit)}</span></div>
            <button class="btn-add-to-cart" onclick='addToCart(${JSON.stringify(p)})' title="В корзину" ${parseInt(p.stock) <= 0 ? 'disabled style="opacity:.4"' : ''}>+</button>
        </div>`;
    return div;
}

// ===== Загрузка категорий =====
async function loadCategories() {
    const data = await api('get_categories');
    if (data.error) return;
    state.categories = data.categories;

    const nav = document.getElementById('categories-nav');
    const tagsEl = document.getElementById('category-tags');
    if (!nav && !tagsEl) return;

    const allHtml = `<a href="#" class="nav-cat ${!state.currentCategory ? 'active' : ''}" data-slug="" onclick="filterCategory('');return false">🌿 Все товары</a>`;
    const catsHtml = data.categories.map(c =>
        `<a href="#" class="nav-cat ${state.currentCategory === c.slug ? 'active' : ''}" data-slug="${c.slug}" onclick="filterCategory('${c.slug}');return false">${c.icon || getProductEmoji(c.slug)} ${escHtml(c.name)}<span style="font-size:11px;opacity:.65;margin-left:4px">(${c.product_count})</span></a>`
    ).join('');

    if (nav) nav.innerHTML = allHtml + catsHtml;

    if (tagsEl) {
        tagsEl.innerHTML = `<span class="tag ${!state.currentCategory ? 'active' : ''}" onclick="filterCategory('')">Все</span>` +
            data.categories.map(c =>
                `<span class="tag ${state.currentCategory === c.slug ? 'active' : ''}" onclick="filterCategory('${c.slug}')">${c.icon || ''} ${escHtml(c.name)}</span>`
            ).join('');
    }
}

// ===== Загрузка регионов =====
async function loadRegions() {
    const data = await api('get_regions');
    if (data.error) return;
    state.regions = data.regions;

    const el = document.getElementById('regions-grid');
    const selectEl = document.getElementById('region-select');

    if (el) {
        el.innerHTML = `<div class="region-chip ${!state.currentRegion ? 'active' : ''}" onclick="filterRegion(0)">🗺️ Все регионы</div>` +
            data.regions.map(r =>
                `<div class="region-chip ${state.currentRegion == r.id ? 'active' : ''}" onclick="filterRegion(${r.id})">📍 ${escHtml(r.name)} <span class="count">${r.product_count}</span></div>`
            ).join('');
    }

    if (selectEl) {
        selectEl.innerHTML = '<option value="">Все регионы</option>' +
            data.regions.map(r => `<option value="${r.id}" ${state.currentRegion == r.id ? 'selected' : ''}>${escHtml(r.name)}</option>`).join('');
    }
}

// ===== Фильтрация =====
function filterCategory(slug) {
    state.currentCategory = slug;
    document.querySelectorAll('.nav-cat').forEach(el => el.classList.toggle('active', el.dataset.slug === slug));
    document.querySelectorAll('#category-tags .tag').forEach((el, i) => {
        if (i === 0) el.classList.toggle('active', !slug);
        else el.classList.toggle('active', state.categories[i - 1]?.slug === slug);
    });
    loadProducts();
    document.getElementById('products-section')?.scrollIntoView({ behavior: 'smooth' });
}

function filterRegion(regionId) {
    state.currentRegion = regionId;
    document.querySelectorAll('.region-chip').forEach((el, i) => {
        el.classList.toggle('active', i === 0 ? !regionId : parseInt(el.onclick?.toString().match(/\d+/)?.[0]) === regionId);
    });
    const selectEl = document.getElementById('region-select');
    if (selectEl) selectEl.value = regionId || '';
    loadProducts();
    document.getElementById('products-section')?.scrollIntoView({ behavior: 'smooth' });
}

function filterSearch(query) {
    state.searchQuery = query;
    loadProducts();
}

// ===== Модальное окно товара =====
async function openProductModal(productId) {
    const product = state.products.find(p => p.id == productId) ||
        await api('get_product', { slug: '' }).then(d => null); // fallback

    const p = state.products.find(pp => pp.id == productId);
    if (!p) return;

    const modal = document.getElementById('product-modal');
    const body = document.getElementById('product-modal-body');
    if (!modal || !body) return;

    let qty = 1;

    body.innerHTML = `
        <div class="product-detail">
            <div class="product-detail-image">${getProductEmoji(p.category_slug)}</div>
            <div class="product-detail-info">
                <div class="product-category">${escHtml(p.category_name)}</div>
                <h1>${escHtml(p.name)}</h1>
                <div class="product-detail-meta">📍 ${escHtml(p.region_name)} • 🌾 ${escHtml(p.farm_name)}</div>
                <div class="product-detail-price">${formatPrice(p.price)} <span style="font-size:18px;font-weight:400;color:var(--gray-3)">/ ${escHtml(p.unit)}</span></div>
                <div class="product-detail-description">${escHtml(p.description || 'Свежий фермерский продукт от проверенного производителя.')}</div>
                <div class="product-detail-farmer">
                    <h4>🌱 ${escHtml(p.farm_name)}</h4>
                    <p>${escHtml(p.farmer_name)}</p>
                </div>
                <div class="product-detail-qty">
                    <button class="detail-qty-btn" id="modal-qty-minus">−</button>
                    <span class="detail-qty-val" id="modal-qty">${qty}</span>
                    <button class="detail-qty-btn" id="modal-qty-plus">+</button>
                    <span style="color:var(--gray-3)">${escHtml(p.unit)}</span>
                </div>
                <button class="btn btn-orange btn-lg btn-block" onclick="addToCart(${JSON.stringify(p)}, parseInt(document.getElementById('modal-qty').textContent)); closeModal('product-modal')">
                    🛒 В корзину — ${formatPrice(p.price)} / ${escHtml(p.unit)}
                </button>
                <div style="font-size:13px;color:var(--gray-3);margin-top:10px;text-align:center">
                    На складе: ${p.stock} ${escHtml(p.unit)}
                </div>
            </div>
        </div>`;

    document.getElementById('modal-qty-minus').addEventListener('click', () => {
        const el = document.getElementById('modal-qty');
        qty = Math.max(1, qty - 1);
        el.textContent = qty;
    });
    document.getElementById('modal-qty-plus').addEventListener('click', () => {
        const el = document.getElementById('modal-qty');
        qty = Math.min(qty + 1, parseInt(p.stock) || 99);
        el.textContent = qty;
    });

    openModal('product-modal');
}

// ===== Оформление заказа =====
function openCheckout() {
    if (state.cart.length === 0) {
        showToast('Корзина пуста!', 'error');
        return;
    }
    closeCart();
    setTimeout(() => {
        updateCheckoutSummary();
        openModal('checkout-modal');
    }, 300);
}

function updateCheckoutSummary() {
    const el = document.getElementById('checkout-summary');
    if (!el) return;
    const total = getCartTotal();
    const delivery = calcDeliveryCost();
    const grand = total + delivery;

    const deliveryLabels = { courier: 'Курьер', post: 'Почта России', pickup: 'Самовывоз' };
    const deliveryCostStr = delivery > 0 ? formatPrice(delivery) : 'Бесплатно';

    el.innerHTML = `
        <div style="font-weight:700;margin-bottom:12px;font-size:16px">Ваш заказ:</div>
        ${state.cart.map(i => `
            <div style="display:flex;justify-content:space-between;font-size:14px;margin-bottom:6px">
                <span>${escHtml(i.name)} × ${i.quantity} ${escHtml(i.unit)}</span>
                <span style="font-weight:600">${formatPrice(i.price * i.quantity)}</span>
            </div>`).join('')}
        <div style="border-top:1px solid var(--gray-2);margin:10px 0"></div>
        <div style="display:flex;justify-content:space-between;font-size:14px;margin-bottom:4px">
            <span>Товары:</span><span>${formatPrice(total)}</span>
        </div>
        <div style="display:flex;justify-content:space-between;font-size:14px;margin-bottom:4px">
            <span>Доставка (${deliveryLabels[state.deliveryType]}):</span><span>${deliveryCostStr}</span>
        </div>
        <div style="display:flex;justify-content:space-between;font-size:18px;font-weight:700;margin-top:10px;border-top:2px solid var(--gray-2);padding-top:10px">
            <span>Итого:</span><span style="color:var(--green-dark)">${formatPrice(grand)}</span>
        </div>`;
}

async function submitOrder(e) {
    e.preventDefault();

    const form = document.getElementById('checkout-form');
    const btn = document.getElementById('submit-order-btn');
    btn.disabled = true;
    btn.textContent = 'Оформляем...';

    const payload = {
        customer_name: form.querySelector('[name="customer_name"]').value,
        customer_phone: form.querySelector('[name="customer_phone"]').value,
        customer_email: form.querySelector('[name="customer_email"]').value || '',
        customer_address: form.querySelector('[name="customer_address"]').value || '',
        customer_city: form.querySelector('[name="customer_city"]').value,
        delivery_type: state.deliveryType,
        comment: form.querySelector('[name="comment"]').value || '',
        items: state.cart.map(i => ({ product_id: i.product_id, quantity: i.quantity })),
    };

    const data = await api('create_order', payload, 'POST');

    btn.disabled = false;
    btn.textContent = 'Оформить заказ';

    if (data.error) {
        showToast('Ошибка: ' + data.error, 'error');
        return;
    }

    // Успех
    state.cart = [];
    saveCart();
    closeModal('checkout-modal');

    document.getElementById('success-order-number').textContent = data.order_number;
    document.getElementById('success-total').textContent = data.total_formatted;
    openModal('success-modal');
}

// ===== Отслеживание заказа =====
async function trackOrder(e) {
    e.preventDefault();
    const num = document.getElementById('track-input').value.trim();
    if (!num) return;

    const resultEl = document.getElementById('track-result');
    resultEl.innerHTML = '<div class="loading"><div class="spinner"></div></div>';

    const data = await api('get_order', { order_number: num });

    if (data.error) {
        resultEl.innerHTML = `<div class="no-results"><div class="no-results-icon">🔍</div><p>${data.error}</p></div>`;
        return;
    }

    const o = data.order;
    const statuses = ['new', 'processing', 'shipped', 'delivered'];
    const statusIdx = statuses.indexOf(o.status);

    const steps = [
        { key: 'new', label: 'Принят', icon: '📋' },
        { key: 'processing', label: 'В работе', icon: '⚙️' },
        { key: 'shipped', label: 'Отправлен', icon: '🚚' },
        { key: 'delivered', label: 'Доставлен', icon: '✅' },
    ];

    resultEl.innerHTML = `
        <div class="order-track">
            <h3 style="margin-bottom:8px">Заказ №${escHtml(o.order_number)}</h3>
            <div style="font-size:14px;color:var(--gray-3);margin-bottom:20px">${new Date(o.created_at).toLocaleDateString('ru-RU', {day:'numeric',month:'long',year:'numeric'})}</div>
            <div class="order-track-status">
                ${steps.map((s, i) => {
                    const isDone = i < statusIdx || (i === statusIdx && o.status !== 'cancelled');
                    const isActive = i === statusIdx;
                    return `<div class="track-step ${isDone ? 'done' : ''} ${isActive ? 'active' : ''}">
                        <div class="track-step-dot">${isDone || isActive ? s.icon : ''}</div>
                        <div class="track-step-label">${s.label}</div>
                    </div>`;
                }).join('')}
            </div>
            <div style="background:var(--green-pale);border-radius:var(--radius-md);padding:16px;margin-bottom:16px">
                <div style="font-weight:700;margin-bottom:8px;color:var(--green-dark)">Статус: ${escHtml(o.status_name)}</div>
                <div style="font-size:14px">Покупатель: <strong>${escHtml(o.customer_name)}</strong></div>
                <div style="font-size:14px">Тел.: ${escHtml(o.customer_phone)}</div>
                ${o.customer_city ? `<div style="font-size:14px">Город: ${escHtml(o.customer_city)}</div>` : ''}
            </div>
            <div style="font-size:14px;font-weight:700;margin-bottom:8px">Состав заказа:</div>
            ${o.items.map(i => `
                <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--gray-1);font-size:14px">
                    <span>${escHtml(i.product_name)} × ${i.quantity} ${escHtml(i.unit)}</span>
                    <span style="font-weight:600">${formatPrice(i.price * i.quantity)}</span>
                </div>`).join('')}
            <div style="display:flex;justify-content:space-between;margin-top:12px;font-size:17px;font-weight:700">
                <span>Итого:</span>
                <span style="color:var(--green-dark)">${formatPrice(o.total_amount)}</span>
            </div>
        </div>`;
}

// ===== Модальные окна =====
function openModal(id) {
    const overlay = document.getElementById(id);
    if (overlay) {
        overlay.classList.add('open');
        document.body.style.overflow = 'hidden';
    }
}

function closeModal(id) {
    const overlay = document.getElementById(id);
    if (overlay) {
        overlay.classList.remove('open');
        document.body.style.overflow = '';
    }
}

// Закрытие по оверлею
document.addEventListener('click', e => {
    if (e.target.classList.contains('modal-overlay')) {
        e.target.classList.remove('open');
        document.body.style.overflow = '';
    }
    if (e.target === document.getElementById('cart-overlay')) {
        closeCart();
    }
});

// ===== Поиск =====
let searchTimer;
function onSearch(e) {
    clearTimeout(searchTimer);
    const q = e.target.value.trim();
    searchTimer = setTimeout(() => {
        state.searchQuery = q;
        loadProducts();
    }, 400);
}

// ===== Инициализация =====
document.addEventListener('DOMContentLoaded', async () => {
    updateCartUI();

    const path = window.location.hash;

    await Promise.all([loadCategories(), loadRegions()]);
    await loadProducts();

    // Кнопка "Загрузить ещё"
    const loadMoreBtn = document.getElementById('load-more');
    if (loadMoreBtn) {
        loadMoreBtn.addEventListener('click', () => {
            state.offset += state.limit;
            loadProducts(true);
        });
    }

    // Форма заказа
    const checkoutForm = document.getElementById('checkout-form');
    if (checkoutForm) {
        checkoutForm.addEventListener('submit', submitOrder);
    }

    // Форма отслеживания
    const trackForm = document.getElementById('track-form');
    if (trackForm) {
        trackForm.addEventListener('submit', trackOrder);
    }

    // Поиск в шапке
    const searchInput = document.getElementById('search-input');
    if (searchInput) {
        searchInput.addEventListener('input', onSearch);
        searchInput.addEventListener('keydown', e => {
            if (e.key === 'Enter') {
                state.searchQuery = e.target.value.trim();
                loadProducts();
            }
        });
    }

    // Фильтр-селект регионов
    const regionSelect = document.getElementById('region-select');
    if (regionSelect) {
        regionSelect.addEventListener('change', () => {
            filterRegion(parseInt(regionSelect.value) || 0);
        });
    }

    // Изначальный выбор доставки
    selectDelivery('courier');
});
