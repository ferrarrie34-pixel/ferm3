<?php
require_once 'config.php';
$db = getDB();

// Мета данные
$pageTitle = SITE_NAME . ' — Свежие продукты прямо с фермы';
$pageDesc = 'Интернет-магазин фермерских продуктов. Молоко, мясо, овощи, фрукты, мёд от проверенных фермеров из разных регионов России с доставкой на дом.';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= e($pageDesc) ?>">
    <title><?= e($pageTitle) ?></title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🌾</text></svg>">
</head>
<body>

<!-- ===== ШАПКА ===== -->
<header class="header">
    <div class="header-top">
        <div class="container">
            <div>📞 8 800 555-00-00 (бесплатно) &nbsp;|&nbsp; ✉️ info@fermermarket.ru</div>
            <div>
                <a href="#track">Отследить заказ</a> &nbsp;|&nbsp;
                <a href="#about">О нас</a> &nbsp;|&nbsp;
                <a href="#contact">Контакты</a>
            </div>
        </div>
    </div>
    <div class="header-main">
        <div class="container">
            <a href="/" class="logo">
                <span class="logo-icon">🌾</span>
                <div>
                    <?= e(SITE_NAME) ?>
                    <span class="logo-sub">Натуральные продукты от фермеров</span>
                </div>
            </a>
            <div class="header-search">
                <input type="text" id="search-input" placeholder="Найти товар, ферму, регион..." autocomplete="off">
                <button onclick="document.getElementById('search-input').dispatchEvent(new Event('input'))">🔍</button>
            </div>
            <div class="header-actions">
                <button class="btn-cart" onclick="openCart()">
                    🛒 Корзина
                    <span class="cart-count" id="cart-count">0</span>
                </button>
            </div>
        </div>
    </div>
    <nav class="nav">
        <div class="container" id="categories-nav">
            <a href="#" class="nav-cat active" data-slug="" onclick="filterCategory('');return false">🌿 Все товары</a>
        </div>
    </nav>
</header>

<!-- ===== ГЕРОЙ ===== -->
<section class="hero">
    <div class="container">
        <div class="hero-content">
            <div class="hero-badge">🌱 Прямо с грядки до вашего стола</div>
            <h1>Фермерские продукты<br>без посредников</h1>
            <p>Свежее молоко, мясо, овощи, фрукты и мёд от проверенных фермеров со всей России. С доставкой на дом.</p>
            <div class="hero-cta">
                <button class="btn btn-orange btn-lg" onclick="document.getElementById('products-section').scrollIntoView({behavior:'smooth'})">
                    🛒 Выбрать продукты
                </button>
                <button class="btn btn-secondary btn-lg" onclick="document.getElementById('regions-section').scrollIntoView({behavior:'smooth'})">
                    📍 Выбрать регион
                </button>
            </div>
            <div class="hero-stats">
                <div class="hero-stat">
                    <span class="hero-stat-num">200+</span>
                    <span class="hero-stat-label">Товаров</span>
                </div>
                <div class="hero-stat">
                    <span class="hero-stat-num">50+</span>
                    <span class="hero-stat-label">Фермеров</span>
                </div>
                <div class="hero-stat">
                    <span class="hero-stat-num">8</span>
                    <span class="hero-stat-label">Регионов</span>
                </div>
                <div class="hero-stat">
                    <span class="hero-stat-num">от 300 ₽</span>
                    <span class="hero-stat-label">Доставка</span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ===== РЕГИОНЫ ===== -->
<section class="regions-section" id="regions-section">
    <div class="container">
        <h2 class="section-title">📍 Фильтр по региону производства</h2>
        <p style="color:var(--gray-4);margin-bottom:4px">Выберите регион, чтобы увидеть только местные продукты</p>
        <div class="regions-grid" id="regions-grid">
            <div class="region-chip active" onclick="filterRegion(0)">🗺️ Все регионы</div>
        </div>
    </div>
</section>

<!-- ===== ФИЛЬТРЫ ===== -->
<div class="filters" id="filters-bar">
    <div class="container">
        <span class="filter-label">Фильтры:</span>
        <select class="filter-select" id="region-select">
            <option value="">Все регионы</option>
        </select>
        <div class="filter-tags" id="category-tags">
            <span class="tag active" onclick="filterCategory('')">Все</span>
        </div>
        <span style="margin-left:auto;font-size:13px;color:var(--gray-3)" id="products-count"></span>
    </div>
</div>

<!-- ===== ТОВАРЫ ===== -->
<section class="section" id="products-section">
    <div class="container">
        <h2 class="section-title">🛍️ Каталог товаров</h2>
        <div class="products-grid" id="products-grid">
            <div class="loading"><div class="spinner"></div><p>Загрузка...</p></div>
        </div>
        <div style="text-align:center;margin-top:32px">
            <button class="btn btn-secondary btn-lg" id="load-more" style="display:none">
                ⬇️ Загрузить ещё
            </button>
        </div>
    </div>
</section>

<!-- ===== ПРЕИМУЩЕСТВА ===== -->
<section style="background:var(--green-pale);padding:50px 0">
    <div class="container">
        <h2 class="section-title">🏆 Почему выбирают нас</h2>
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:24px;margin-top:24px">
            <?php
            $advantages = [
                ['🌿', 'Натуральные продукты', 'Без ГМО, консервантов и искусственных добавок'],
                ['👨‍🌾', 'Проверенные фермеры', 'Каждый производитель проходит проверку качества'],
                ['🚚', 'Быстрая доставка', 'Доставляем свежие продукты в день заказа'],
                ['💰', 'Честные цены', 'Напрямую от фермера — без лишних наценок'],
                ['🔄', 'Гарантия качества', 'Вернём деньги, если продукт не понравится'],
                ['📍', 'Местное производство', 'Продукты из вашего и соседних регионов'],
            ];
            foreach ($advantages as $adv):
            ?>
            <div style="background:var(--white);border-radius:var(--radius-md);padding:24px;text-align:center;box-shadow:var(--shadow-sm);border:1px solid var(--gray-2)">
                <div style="font-size:40px;margin-bottom:12px"><?= $adv[0] ?></div>
                <h4 style="font-size:15px;font-weight:700;color:var(--green-dark);margin-bottom:6px"><?= e($adv[1]) ?></h4>
                <p style="font-size:13px;color:var(--gray-3)"><?= e($adv[2]) ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ===== ДОСТАВКА ===== -->
<section style="padding:50px 0" id="delivery">
    <div class="container">
        <h2 class="section-title">🚚 Доставка и оплата</h2>
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:20px;margin-top:24px">
            <div style="background:var(--white);border-radius:var(--radius-md);padding:24px;border:2px solid var(--green-light);box-shadow:var(--shadow-sm)">
                <div style="font-size:36px;margin-bottom:12px">🛵</div>
                <h4 style="font-weight:700;color:var(--green-dark);margin-bottom:8px">Курьерская доставка</h4>
                <p style="font-size:14px;color:var(--gray-4);margin-bottom:8px">Доставим до вашей двери</p>
                <div style="font-size:20px;font-weight:800;color:var(--orange)"><?= formatPrice(DELIVERY_COURIER_BASE) ?></div>
                <div style="font-size:12px;color:var(--green);margin-top:4px">🎉 Бесплатно от <?= formatPrice(DELIVERY_FREE_FROM) ?></div>
            </div>
            <div style="background:var(--white);border-radius:var(--radius-md);padding:24px;border:1px solid var(--gray-2);box-shadow:var(--shadow-sm)">
                <div style="font-size:36px;margin-bottom:12px">📬</div>
                <h4 style="font-weight:700;color:var(--green-dark);margin-bottom:8px">Почта России</h4>
                <p style="font-size:14px;color:var(--gray-4);margin-bottom:8px">Доставка в любой регион</p>
                <div style="font-size:20px;font-weight:800;color:var(--orange)"><?= formatPrice(DELIVERY_POST_BASE) ?></div>
                <div style="font-size:12px;color:var(--gray-3);margin-top:4px">3–7 рабочих дней</div>
            </div>
            <div style="background:var(--white);border-radius:var(--radius-md);padding:24px;border:1px solid var(--gray-2);box-shadow:var(--shadow-sm)">
                <div style="font-size:36px;margin-bottom:12px">🏪</div>
                <h4 style="font-weight:700;color:var(--green-dark);margin-bottom:8px">Самовывоз</h4>
                <p style="font-size:14px;color:var(--gray-4);margin-bottom:8px">Со склада или рынка</p>
                <div style="font-size:20px;font-weight:800;color:var(--green)">Бесплатно</div>
                <div style="font-size:12px;color:var(--gray-3);margin-top:4px">По договорённости</div>
            </div>
        </div>
    </div>
</section>

<!-- ===== ОТСЛЕЖИВАНИЕ ЗАКАЗА ===== -->
<section style="background:var(--gray-1);padding:50px 0" id="track">
    <div class="container">
        <h2 class="section-title">🔍 Отследить заказ</h2>
        <div style="max-width:500px">
            <form id="track-form" style="display:flex;gap:10px;margin-bottom:24px">
                <input type="text" id="track-input" class="form-input" placeholder="Номер заказа, напр. FM20240415ABCDE" required>
                <button type="submit" class="btn btn-primary" style="white-space:nowrap">Найти</button>
            </form>
        </div>
        <div id="track-result"></div>
    </div>
</section>

<!-- ===== О НАС ===== -->
<section style="padding:50px 0" id="about">
    <div class="container">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:48px;align-items:center">
            <div>
                <h2 class="section-title">🌾 О нашем рынке</h2>
                <p style="font-size:16px;line-height:1.8;color:var(--gray-4);margin-bottom:16px">
                    Мы — онлайн-площадка, которая объединяет фермеров и городских покупателей. Наша миссия — дать вам доступ к настоящим свежим продуктам напрямую от производителя.
                </p>
                <p style="font-size:16px;line-height:1.8;color:var(--gray-4);margin-bottom:24px">
                    Каждый фермер на нашей платформе проходит проверку. Мы лично бываем на фермах и следим за качеством продукции.
                </p>
                <div style="display:flex;gap:16px;flex-wrap:wrap">
                    <div style="text-align:center;padding:16px 24px;background:var(--green-pale);border-radius:var(--radius-md)">
                        <div style="font-size:28px;font-weight:800;color:var(--green-dark)">2019</div>
                        <div style="font-size:12px;color:var(--gray-3)">Основан</div>
                    </div>
                    <div style="text-align:center;padding:16px 24px;background:var(--green-pale);border-radius:var(--radius-md)">
                        <div style="font-size:28px;font-weight:800;color:var(--green-dark)">50+</div>
                        <div style="font-size:12px;color:var(--gray-3)">Фермеров</div>
                    </div>
                    <div style="text-align:center;padding:16px 24px;background:var(--green-pale);border-radius:var(--radius-md)">
                        <div style="font-size:28px;font-weight:800;color:var(--green-dark)">10 000+</div>
                        <div style="font-size:12px;color:var(--gray-3)">Заказов</div>
                    </div>
                </div>
            </div>
            <div style="background:linear-gradient(135deg,var(--green-pale),#d4f0ca);border-radius:var(--radius-lg);padding:48px;text-align:center;font-size:100px">
                🌿
            </div>
        </div>
    </div>
</section>

<!-- ===== ПОДВАЛ ===== -->
<footer id="contact">
    <div class="container">
        <div class="footer-grid">
            <div class="footer-brand">
                <a href="/" class="logo">
                    <span class="logo-icon">🌾</span>
                    <div><?= e(SITE_NAME) ?><span class="logo-sub">Натуральные продукты</span></div>
                </a>
                <p style="margin-top:12px">Интернет-магазин фермерских продуктов. Свежее, натуральное, от проверенных производителей.</p>
            </div>
            <div>
                <h4>Каталог</h4>
                <ul>
                    <li><a href="#" onclick="filterCategory('vegetables');return false">Овощи</a></li>
                    <li><a href="#" onclick="filterCategory('fruits');return false">Фрукты и ягоды</a></li>
                    <li><a href="#" onclick="filterCategory('dairy');return false">Молочные продукты</a></li>
                    <li><a href="#" onclick="filterCategory('meat');return false">Мясо и птица</a></li>
                    <li><a href="#" onclick="filterCategory('honey');return false">Мёд</a></li>
                </ul>
            </div>
            <div>
                <h4>Информация</h4>
                <ul>
                    <li><a href="#delivery">Доставка и оплата</a></li>
                    <li><a href="#track">Отследить заказ</a></li>
                    <li><a href="#about">О нас</a></li>
                    <li><a href="mailto:info@fermermarket.ru">✉️ Написать нам</a></li>
                    <li><a href="tel:88005550000">📞 8 800 555-00-00</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            © <?= date('Y') ?> <?= e(SITE_NAME) ?>. Все права защищены. ИНН 000000000000
        </div>
    </div>
</footer>

<!-- ===== КОРЗИНА (боковая панель) ===== -->
<div class="cart-overlay" id="cart-overlay" onclick="closeCart()"></div>
<div class="cart-panel" id="cart-panel">
    <div class="cart-header">
        <h3>🛒 Корзина</h3>
        <button class="cart-close" onclick="closeCart()">✕</button>
    </div>
    <div class="cart-items" id="cart-items"></div>
    <div class="cart-footer">
        <!-- Тип доставки -->
        <div style="font-size:13px;font-weight:700;color:var(--gray-4);margin-bottom:8px">Способ доставки:</div>
        <div class="cart-delivery">
            <div class="delivery-option active" data-type="courier" onclick="selectDelivery('courier')">
                <span class="delivery-option-icon">🛵</span>Курьер
            </div>
            <div class="delivery-option" data-type="post" onclick="selectDelivery('post')">
                <span class="delivery-option-icon">📬</span>Почта
            </div>
            <div class="delivery-option" data-type="pickup" onclick="selectDelivery('pickup')">
                <span class="delivery-option-icon">🏪</span>Самовывоз
            </div>
        </div>
        <!-- Итоги -->
        <div class="cart-totals">
            <div class="cart-total-row">
                <span>Товары:</span>
                <span id="cart-subtotal">0 ₽</span>
            </div>
            <div class="cart-total-row">
                <span>Доставка:</span>
                <span id="cart-delivery-cost">300 ₽</span>
            </div>
            <div class="cart-total-row grand">
                <span>Итого:</span>
                <span id="cart-grand">0 ₽</span>
            </div>
        </div>
        <div class="cart-total-delivery-note" id="cart-delivery-note"></div>
        <button class="btn btn-orange btn-block btn-lg" id="checkout-btn" onclick="openCheckout()">
            ✅ Оформить заказ
        </button>
    </div>
</div>

<!-- ===== МОДАЛЬНОЕ ОКНО — ТОВАР ===== -->
<div class="modal-overlay" id="product-modal" onclick="if(event.target===this)closeModal('product-modal')">
    <div class="modal" style="max-width:800px">
        <div class="modal-header">
            <h3>О товаре</h3>
            <button class="modal-close" onclick="closeModal('product-modal')">✕</button>
        </div>
        <div class="modal-body" id="product-modal-body" style="padding:0 28px 28px"></div>
    </div>
</div>

<!-- ===== МОДАЛЬНОЕ ОКНО — ОФОРМЛЕНИЕ ЗАКАЗА ===== -->
<div class="modal-overlay" id="checkout-modal" onclick="if(event.target===this)closeModal('checkout-modal')">
    <div class="modal">
        <div class="modal-header">
            <h3>🧾 Оформление заказа</h3>
            <button class="modal-close" onclick="closeModal('checkout-modal')">✕</button>
        </div>
        <div class="modal-body">
            <!-- Итог заказа -->
            <div id="checkout-summary" style="background:var(--green-pale);border-radius:var(--radius-sm);padding:16px;margin-bottom:20px;border-left:3px solid var(--green)"></div>

            <form id="checkout-form">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Имя <span class="req">*</span></label>
                        <input type="text" name="customer_name" class="form-input" placeholder="Иван Иванов" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Телефон <span class="req">*</span></label>
                        <input type="tel" name="customer_phone" class="form-input" placeholder="+7 900 000-00-00" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Email</label>
                        <input type="email" name="customer_email" class="form-input" placeholder="mail@example.ru">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Город <span class="req">*</span></label>
                        <input type="text" name="customer_city" class="form-input" placeholder="Москва" required>
                    </div>
                </div>
                <div class="form-group" id="address-row">
                    <label class="form-label">Адрес доставки <span class="req">*</span></label>
                    <input type="text" name="customer_address" class="form-input" placeholder="ул. Ленина, д. 1, кв. 10">
                </div>

                <!-- Способ доставки в форме -->
                <div class="form-group">
                    <label class="form-label">Способ доставки</label>
                    <div class="cart-delivery">
                        <div class="delivery-option active" data-type="courier" onclick="selectDelivery('courier')">
                            <span class="delivery-option-icon">🛵</span>Курьер
                        </div>
                        <div class="delivery-option" data-type="post" onclick="selectDelivery('post')">
                            <span class="delivery-option-icon">📬</span>Почта России
                        </div>
                        <div class="delivery-option" data-type="pickup" onclick="selectDelivery('pickup')">
                            <span class="delivery-option-icon">🏪</span>Самовывоз
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Комментарий к заказу</label>
                    <textarea name="comment" class="form-textarea" placeholder="Время доставки, особые пожелания..."></textarea>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <div style="font-size:12px;color:var(--gray-3);margin-bottom:14px;text-align:center">
                Нажимая «Оформить», вы соглашаетесь с условиями обработки персональных данных
            </div>
            <button class="btn btn-orange btn-lg btn-block" id="submit-order-btn" form="checkout-form" type="submit">
                ✅ Оформить заказ
            </button>
        </div>
    </div>
</div>

<!-- ===== МОДАЛЬНОЕ ОКНО — УСПЕХ ===== -->
<div class="modal-overlay" id="success-modal" onclick="if(event.target===this)closeModal('success-modal')">
    <div class="modal">
        <div class="modal-body" style="text-align:center;padding:48px 32px">
            <div style="font-size:72px;margin-bottom:20px">🎉</div>
            <h2 style="color:var(--green-dark);margin-bottom:12px">Заказ оформлен!</h2>
            <p style="font-size:16px;color:var(--gray-4);margin-bottom:16px">Ваш номер заказа:</p>
            <div style="font-size:28px;font-weight:800;color:var(--green-dark);background:var(--green-pale);padding:12px 24px;border-radius:var(--radius-md);display:inline-block;margin-bottom:16px" id="success-order-number"></div>
            <p style="font-size:16px;color:var(--gray-4);margin-bottom:8px">Сумма заказа: <strong id="success-total"></strong></p>
            <p style="font-size:14px;color:var(--gray-3);margin-bottom:28px">Мы свяжемся с вами в ближайшее время для подтверждения.</p>
            <button class="btn btn-primary btn-lg" onclick="closeModal('success-modal')">Продолжить покупки</button>
        </div>
    </div>
</div>

<!-- ===== УВЕДОМЛЕНИЕ ===== -->
<div class="toast" id="toast"></div>

<script src="js/app.js"></script>
</body>
</html>
