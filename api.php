<?php
header('Content-Type: application/json; charset=utf-8');
require_once 'config.php';

$action = $_GET['action'] ?? '';
$db = getDB();

switch ($action) {

    // Получение товаров с фильтрами
    case 'get_products':
        $categorySlug = $_GET['category'] ?? '';
        $regionId = (int)($_GET['region'] ?? 0);
        $search = trim($_GET['search'] ?? '');
        $featured = isset($_GET['featured']) ? (int)$_GET['featured'] : 0;
        $limit = min((int)($_GET['limit'] ?? 12), 50);
        $offset = (int)($_GET['offset'] ?? 0);

        $where = ['p.is_active = 1'];
        $params = [];

        if ($categorySlug) {
            $where[] = 'c.slug = :category';
            $params[':category'] = $categorySlug;
        }
        if ($regionId > 0) {
            $where[] = 'p.region_id = :region_id';
            $params[':region_id'] = $regionId;
        }
        if ($search) {
            $where[] = '(p.name LIKE :search OR p.description LIKE :search2)';
            $params[':search'] = '%' . $search . '%';
            $params[':search2'] = '%' . $search . '%';
        }
        if ($featured) {
            $where[] = 'p.is_featured = 1';
        }

        $whereStr = 'WHERE ' . implode(' AND ', $where);
        $sql = "SELECT p.id, p.name, p.slug, p.price, p.unit, p.stock, p.image, p.is_featured,
                       p.description, c.name as category_name, c.slug as category_slug,
                       f.farm_name, f.name as farmer_name, r.name as region_name, r.id as region_id
                FROM products p
                JOIN categories c ON c.id = p.category_id
                JOIN farmers f ON f.id = p.farmer_id
                JOIN regions r ON r.id = p.region_id
                $whereStr
                ORDER BY p.is_featured DESC, p.id DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $db->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $products = $stmt->fetchAll();

        // Общее кол-во
        $countSql = "SELECT COUNT(*) FROM products p JOIN categories c ON c.id = p.category_id JOIN farmers f ON f.id = p.farmer_id JOIN regions r ON r.id = p.region_id $whereStr";
        $countStmt = $db->prepare($countSql);
        foreach ($params as $key => $val) {
            $countStmt->bindValue($key, $val);
        }
        $countStmt->execute();
        $total = (int)$countStmt->fetchColumn();

        echo json_encode(['products' => $products, 'total' => $total, 'offset' => $offset, 'limit' => $limit]);
        break;

    // Один товар
    case 'get_product':
        $slug = $_GET['slug'] ?? '';
        $stmt = $db->prepare("SELECT p.*, c.name as category_name, c.slug as category_slug,
                                      f.farm_name, f.name as farmer_name, f.description as farmer_desc,
                                      f.phone as farmer_phone, r.name as region_name
                              FROM products p
                              JOIN categories c ON c.id = p.category_id
                              JOIN farmers f ON f.id = p.farmer_id
                              JOIN regions r ON r.id = p.region_id
                              WHERE p.slug = :slug AND p.is_active = 1");
        $stmt->execute([':slug' => $slug]);
        $product = $stmt->fetch();
        if ($product) {
            echo json_encode(['product' => $product]);
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Товар не найден']);
        }
        break;

    // Категории
    case 'get_categories':
        $stmt = $db->query("SELECT c.*, COUNT(p.id) as product_count
                            FROM categories c
                            LEFT JOIN products p ON p.category_id = c.id AND p.is_active = 1
                            GROUP BY c.id
                            ORDER BY c.sort_order");
        $categories = $stmt->fetchAll();
        echo json_encode(['categories' => $categories]);
        break;

    // Регионы
    case 'get_regions':
        $stmt = $db->query("SELECT r.*, COUNT(p.id) as product_count
                            FROM regions r
                            LEFT JOIN products p ON p.region_id = r.id AND p.is_active = 1
                            GROUP BY r.id
                            ORDER BY r.name");
        $regions = $stmt->fetchAll();
        echo json_encode(['regions' => $regions]);
        break;

    // Расчёт доставки
    case 'calc_delivery':
        $deliveryType = $_POST['delivery_type'] ?? 'courier';
        $totalAmount = (float)($_POST['total_amount'] ?? 0);
        $weight = (float)($_POST['weight'] ?? 0);

        $cost = 0;
        $message = '';

        if ($totalAmount >= DELIVERY_FREE_FROM && $deliveryType === 'courier') {
            $cost = 0;
            $message = 'Бесплатная доставка от ' . formatPrice(DELIVERY_FREE_FROM) . '!';
        } elseif ($deliveryType === 'courier') {
            $cost = DELIVERY_COURIER_BASE;
            if ($weight > 5) {
                $cost += ($weight - 5) * DELIVERY_COURIER_PER_KG;
            }
            $message = 'Доставка курьером до двери';
        } elseif ($deliveryType === 'post') {
            $cost = DELIVERY_POST_BASE;
            $message = 'Доставка Почтой России';
        } elseif ($deliveryType === 'pickup') {
            $cost = 0;
            $message = 'Самовывоз бесплатно';
        }

        echo json_encode([
            'cost' => $cost,
            'cost_formatted' => $cost > 0 ? formatPrice($cost) : 'Бесплатно',
            'message' => $message,
            'free_from' => DELIVERY_FREE_FROM,
            'free_from_formatted' => formatPrice(DELIVERY_FREE_FROM)
        ]);
        break;

    // Создание заказа
    case 'create_order':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['error' => 'Только POST']);
            break;
        }

        $data = json_decode(file_get_contents('php://input'), true);
        if (!$data) {
            $data = $_POST;
        }

        $name = trim($data['customer_name'] ?? '');
        $phone = trim($data['customer_phone'] ?? '');
        $email = trim($data['customer_email'] ?? '');
        $address = trim($data['customer_address'] ?? '');
        $city = trim($data['customer_city'] ?? '');
        $deliveryType = $data['delivery_type'] ?? 'courier';
        $comment = trim($data['comment'] ?? '');
        $items = $data['items'] ?? [];

        // Валидация
        if (!$name || !$phone || !$city || empty($items)) {
            http_response_code(400);
            echo json_encode(['error' => 'Заполните обязательные поля: имя, телефон, город и товары в корзине']);
            break;
        }
        if ($deliveryType !== 'pickup' && !$address) {
            http_response_code(400);
            echo json_encode(['error' => 'Укажите адрес доставки']);
            break;
        }

        try {
            $db->beginTransaction();

            // Получаем товары и считаем сумму
            $totalAmount = 0;
            $orderItems = [];
            foreach ($items as $item) {
                $productId = (int)$item['product_id'];
                $qty = max(1, (int)$item['quantity']);
                $stmt = $db->prepare("SELECT * FROM products WHERE id = :id AND is_active = 1 AND stock >= :qty");
                $stmt->execute([':id' => $productId, ':qty' => $qty]);
                $product = $stmt->fetch();
                if (!$product) {
                    throw new Exception("Товар ID $productId недоступен или недостаточно на складе");
                }
                $subtotal = $product['price'] * $qty;
                $totalAmount += $subtotal;
                $orderItems[] = [
                    'product_id' => $productId,
                    'product_name' => $product['name'],
                    'price' => $product['price'],
                    'quantity' => $qty,
                    'unit' => $product['unit'],
                ];
            }

            // Стоимость доставки
            $deliveryCost = 0;
            if ($deliveryType === 'courier' && $totalAmount < DELIVERY_FREE_FROM) {
                $deliveryCost = DELIVERY_COURIER_BASE;
            } elseif ($deliveryType === 'post') {
                $deliveryCost = DELIVERY_POST_BASE;
            }

            $orderNumber = generateOrderNumber();
            $grandTotal = $totalAmount + $deliveryCost;

            $stmt = $db->prepare("INSERT INTO orders (order_number, customer_name, customer_phone, customer_email,
                                  customer_address, customer_city, delivery_type, delivery_cost, total_amount, comment)
                                  VALUES (:order_number, :name, :phone, :email, :address, :city, :delivery_type,
                                  :delivery_cost, :total, :comment)");
            $stmt->execute([
                ':order_number' => $orderNumber,
                ':name' => $name,
                ':phone' => $phone,
                ':email' => $email,
                ':address' => $address,
                ':city' => $city,
                ':delivery_type' => $deliveryType,
                ':delivery_cost' => $deliveryCost,
                ':total' => $grandTotal,
                ':comment' => $comment,
            ]);
            $orderId = $db->lastInsertId();

            // Записываем позиции и уменьшаем остаток
            foreach ($orderItems as $item) {
                $stmt = $db->prepare("INSERT INTO order_items (order_id, product_id, product_name, price, quantity, unit)
                                      VALUES (:order_id, :product_id, :product_name, :price, :quantity, :unit)");
                $stmt->execute([
                    ':order_id' => $orderId,
                    ':product_id' => $item['product_id'],
                    ':product_name' => $item['product_name'],
                    ':price' => $item['price'],
                    ':quantity' => $item['quantity'],
                    ':unit' => $item['unit'],
                ]);
                $db->prepare("UPDATE products SET stock = stock - :qty WHERE id = :id")
                   ->execute([':qty' => $item['quantity'], ':id' => $item['product_id']]);
            }

            $db->commit();

            echo json_encode([
                'success' => true,
                'order_number' => $orderNumber,
                'total' => $grandTotal,
                'total_formatted' => formatPrice($grandTotal),
                'message' => 'Заказ ' . $orderNumber . ' успешно оформлен! Мы свяжемся с вами в ближайшее время.'
            ]);
        } catch (Exception $e) {
            $db->rollBack();
            http_response_code(400);
            echo json_encode(['error' => $e->getMessage()]);
        }
        break;

    // Отслеживание заказа
    case 'get_order':
        $orderNumber = trim($_GET['order_number'] ?? '');
        if (!$orderNumber) {
            http_response_code(400);
            echo json_encode(['error' => 'Укажите номер заказа']);
            break;
        }
        $stmt = $db->prepare("SELECT * FROM orders WHERE order_number = :num");
        $stmt->execute([':num' => $orderNumber]);
        $order = $stmt->fetch();
        if (!$order) {
            http_response_code(404);
            echo json_encode(['error' => 'Заказ не найден']);
            break;
        }
        $stmt2 = $db->prepare("SELECT * FROM order_items WHERE order_id = :id");
        $stmt2->execute([':id' => $order['id']]);
        $order['items'] = $stmt2->fetchAll();

        $statusNames = [
            'new' => 'Новый',
            'processing' => 'В обработке',
            'shipped' => 'Отправлен',
            'delivered' => 'Доставлен',
            'cancelled' => 'Отменён',
        ];
        $order['status_name'] = $statusNames[$order['status']] ?? $order['status'];
        echo json_encode(['order' => $order]);
        break;

    default:
        http_response_code(400);
        echo json_encode(['error' => 'Неизвестное действие']);
}
?>
