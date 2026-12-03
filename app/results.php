<?php if ($parts === []): ?>
    <p class="message">По этим условиям ничего не найдено. Попробуй изменить запрос или сбросить фильтры.</p>
<?php else: ?>
    <div class="catalog-table-scroll" role="region" aria-label="Список запчастей" tabindex="0">
        <table class="catalog-table" aria-label="Запчасти">
            <thead>
                <tr>
                    <th scope="col">Артикул</th>
                    <th scope="col">Наименование</th>
                    <th scope="col">Марка</th>
                    <th scope="col">Модель</th>
                    <th scope="col">Модификация</th>
                    <th scope="col" class="part-price">Цена</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($parts as $part): ?>
                    <tr id="part-<?= e($part['id']) ?>" tabindex="-1">
                        <td class="part-article"><?= e($part['article']) ?></td>
                        <th scope="row"><?= e($part['name']) ?></th>
                        <td><?= e($part['brand']) ?></td>
                        <td><?= e($part['model']) ?></td>
                        <td><?= e($part['modification']) ?></td>
                        <td class="part-price"><?= e(catalogPrice($part['price'])) ?></td>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>
<?php endif ?>
