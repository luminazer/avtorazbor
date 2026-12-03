<?php

declare(strict_types=1);
require dirname(__DIR__) . '/app/catalog.php';

$filters = catalogFilters($_GET);
$fragment = ($_GET['format'] ?? null) === 'json';

try {
    $pdo = connectCatalog();
    $parts = catalogParts($pdo, $filters);
    if ($fragment) {
        ob_start();
        require dirname(__DIR__) . '/app/results.php';
        $html = ob_get_clean();
        $suggestions = [];
        if ($filters['q'] !== '') {
            foreach (array_slice($parts, 0, 6) as $part) {
                $suggestions[] = [
                    'id' => $part['id'],
                    'label' => $part['name'] . ' · ' . $part['brand'] . ' ' . $part['model'] . ' · ' . $part['article'],
                ];
            }
        }
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store');
        echo json_encode(['count' => count($parts), 'html' => $html, 'suggestions' => $suggestions],
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        exit;
    }
    $options = catalogOptions($pdo);
    $unavailable = false;
} catch (RuntimeException | JsonException $error) {
    error_log('Catalog: ' . $error->getMessage());
    http_response_code(503);
    if ($fragment) {
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store');
        echo '{"error":"catalog_unavailable"}';
        exit;
    }
    $unavailable = true;
    $parts = [];
    $options = ['brand' => [], 'model' => [], 'modification' => []];
}

header('Content-Type: text/html; charset=UTF-8');
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Каталог запчастей — Авторазборка</title>
    <link rel="stylesheet" href="assets/catalog.css">
    <script src="assets/catalog.js" defer></script>
</head>
<body>
<main class="container">
    <h1>Каталог запчастей</h1>
    <form id="catalog-form" action="./" method="get" role="search">
        <div class="search">
            <label for="query">Поиск по каталогу</label>
            <input id="query" name="q" type="search" maxlength="160" autocomplete="off"
                   placeholder="Например, стартер Galant" value="<?= e($filters['q']) ?>">
            <ul id="suggestions" class="suggestions" aria-label="Подходящие детали" hidden></ul>
        </div>
        <fieldset>
            <legend>Фильтры</legend>
            <div class="filters">
                <label>Артикул
                    <input name="article" type="search" maxlength="40" value="<?= e($filters['article']) ?>">
                </label>
                <?php foreach (['brand' => 'Марка', 'model' => 'Модель', 'modification' => 'Модификация'] as $key => $label): ?>
                    <label><?= e($label) ?>
                        <select name="<?= e($key) ?>">
                            <option value="">Все</option>
                            <?php foreach ($options[$key] as $option): ?>
                                <option value="<?= e($option['id']) ?>"
                                        <?= (string) $option['id'] === $filters[$key] ? 'selected' : '' ?>
                                        data-brand="<?= e($option['brand_id'] ?? '') ?>"
                                        data-model="<?= e($option['model_id'] ?? '') ?>">
                                    <?= e($option['name']) ?>
                                </option>
                            <?php endforeach ?>
                        </select>
                    </label>
                <?php endforeach ?>
                <label>Цена от, ₽
                    <input name="min" type="number" min="0" max="99999999.99" step="0.01" value="<?= e($filters['min']) ?>">
                </label>
                <label>Цена до, ₽
                    <input name="max" type="number" min="0" max="99999999.99" step="0.01" value="<?= e($filters['max']) ?>">
                </label>
            </div>
        </fieldset>
        <div class="actions">
            <button type="submit">Показать</button>
            <a id="clear" href="./">Сбросить</a>
        </div>
    </form>
    <section aria-label="Результаты поиска">
        <p id="catalog-status" role="status"><?= $unavailable ? 'Каталог временно недоступен.' : 'Найдено деталей: ' . count($parts) ?></p>
        <div id="results">
            <?php if (!$unavailable) {
                require dirname(__DIR__) . '/app/results.php';
            } ?>
        </div>
    </section>
</main>
</body>
</html>
