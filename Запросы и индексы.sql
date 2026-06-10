#a. Клиенты, не делавшие заказы последние 7 дней
SELECT c.name
FROM clients c
WHERE NOT EXISTS (
    SELECT 1
    FROM orders o
    WHERE o.customer_id = c.id
      AND o.order_date >= CURDATE() - INTERVAL 7 DAY
);

#b. 5 клиентов с наибольшим количеством заказов (все статусы)
SELECT c.name, COUNT(o.id) AS orders_count
FROM clients c
JOIN orders o ON c.id = o.customer_id
GROUP BY c.id, c.name
ORDER BY orders_count DESC
LIMIT 5;

#c. 10 клиентов с наибольшей суммой заказов 

SELECT c.name, SUM(m.price) AS total_spent
FROM clients c
JOIN orders o ON c.id = o.customer_id
JOIN merchandise m ON o.item_id = m.id
GROUP BY c.id, c.name
ORDER BY total_spent DESC
LIMIT 10;

#d. Товары, по которым нет завершённых заказов 
SELECT m.name
FROM merchandise m
WHERE NOT EXISTS (
    SELECT 1
    FROM orders o
    WHERE o.item_id = m.id
      AND o.status = 'complete'
);

#Индексы 
# Индекс покроет оба условия и позволит выполнить NOT EXISTS быстро без чтения всей таблицы.
CREATE INDEX idx_orders_customer_date ON orders(customer_id, order_date);
#Группировка по customer_id и подсчёт COUNT(o.id). Индекс по customer_id ускорит join и агрегацию.
CREATE INDEX idx_orders_customer ON orders(customer_id);
#idx_orders_item ускоряет join с merchandise.
#idx_merch_price позволяет сразу взять price для каждого item_id без чтения лишних колонок
CREATE INDEX idx_orders_item ON orders(item_id);
CREATE INDEX idx_merch_price ON merchandise(id, price);
#Проверяется NOT EXISTS с условием item_id и status = 'complete'. 
#Комбинированный индекс позволит скорить проверку наличия хотя бы одной записи для каждого товара.
CREATE INDEX idx_orders_item_status ON orders(item_id, status);
