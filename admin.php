<!-- Товары в заказе -->
            <h3 style="font-size:15px;font-weight:700;margin-bottom:12px;">🛍️ Товары в заказе</h3>
            
            <?php
            $orderItemsData = json_decode($orderDetail['items_json'], true) ?? [];
            $orderItems = $orderItemsData['items'] ?? [];
            ?>
            
            <?php if (!empty($orderItems)): ?>
            <table>
                <thead>
                    <tr>
                        <th>№</th>
                        <th>Артикул</th>
                        <th>Наименование</th>
                        <th style="text-align:right;">Цена</th>
                        <th style="text-align:center;">Кол-во</th>
                        <th style="text-align:right;">Сумма</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $idx = 1; foreach ($orderItems as $item): ?>
                    <tr>
                        <td><?= $idx++ ?></td>
                        <td><?= htmlspecialchars($item['article'] ?? '') ?></td>
                        <td><?= htmlspecialchars($item['title'] ?? '') ?></td>
                        <td style="text-align:right;"><?= number_format((float)($item['price'] ?? 0), 0, '.', ' ') ?> ₽</td>
                        <td style="text-align:center;"><?= (int)($item['qty'] ?? 1) ?></td>
                        <td style="text-align:right;font-weight:700;"><?= number_format((float)($item['sum'] ?? 0), 0, '.', ' ') ?> ₽</td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr style="background:#fafafa;">
                        <td colspan="4" style="font-weight:800;font-size:14px;">Итого:</td>
                        <td style="text-align:center;font-weight:800;"><?= (int)$orderDetail['total_items'] ?> шт.</td>
                        <td style="text-align:right;font-weight:900;font-size:16px;color:#FF6B35;"><?= number_format($orderDetail['total_sum'], 0, '.', ' ') ?> ₽</td>
                    </tr>
                </tfoot>
            </table>
            <?php else: ?>
                <div class="empty-state">Нет данных о товарах</div>
            <?php endif; ?>
            
            <div style="margin-top:16px;">
                <a href="/php/generate-pdf.php?type=cart&order=<?= urlencode($orderDetail['order_number']) ?>" class="btn-back" target="_blank">📄 Открыть PDF</a>
            </div>