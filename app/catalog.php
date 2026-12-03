<?php

declare(strict_types=1);

function connectCatalog(): PDO
{
    $root = dirname(__DIR__);
    $configPath = $root . '/config/database.php';
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ];

    if (is_file($configPath)) {
        $config = require $configPath;

        return new PDO($config['dsn'], $config['user'], $config['password'], $options + [
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }

    if (!in_array('sqlite', PDO::getAvailableDrivers(), true)) {
        throw new RuntimeException('Enable the pdo_sqlite extension in PHP 8.4.');
    }

    $pdo = new Pdo\Sqlite('sqlite:' . $root . '/database/catalog.sqlite', null, null, $options + [
        Pdo\Sqlite::ATTR_OPEN_FLAGS => Pdo\Sqlite::OPEN_READONLY,
    ]);
    $pdo->createFunction('catalog_lower', static function (string $value): string {
        return strtolower(strtr($value, [
            'А' => 'а', 'Б' => 'б', 'В' => 'в', 'Г' => 'г', 'Д' => 'д', 'Е' => 'е', 'Ё' => 'е',
            'Ж' => 'ж', 'З' => 'з', 'И' => 'и', 'Й' => 'й', 'К' => 'к', 'Л' => 'л', 'М' => 'м',
            'Н' => 'н', 'О' => 'о', 'П' => 'п', 'Р' => 'р', 'С' => 'с', 'Т' => 'т', 'У' => 'у',
            'Ф' => 'ф', 'Х' => 'х', 'Ц' => 'ц', 'Ч' => 'ч', 'Ш' => 'ш', 'Щ' => 'щ', 'Ъ' => 'ъ',
            'Ы' => 'ы', 'Ь' => 'ь', 'Э' => 'э', 'Ю' => 'ю', 'Я' => 'я', 'ё' => 'е',
        ]));
    }, 1, Pdo\Sqlite::DETERMINISTIC);

    return $pdo;
}

function catalogFilters(array $input): array
{
    $values = [];
    foreach (['q' => 160, 'article' => 40, 'brand' => 10, 'model' => 10,
              'modification' => 10, 'min' => 12, 'max' => 12] as $key => $length) {
        $value = is_string($input[$key] ?? null) ? trim($input[$key]) : '';
        preg_match('/^.{0,' . $length . '}/us', $value, $match);
        $values[$key] = $match[0] ?? '';
    }

    foreach (['brand', 'model', 'modification'] as $key) {
        $values[$key] = preg_match('/^[1-9][0-9]{0,9}$/D', $values[$key]) ? $values[$key] : '';
    }
    foreach (['min', 'max'] as $key) {
        $price = str_replace(',', '.', $values[$key]);
        $values[$key] = preg_match('/^[0-9]{1,8}(?:\.[0-9]{1,2})?$/D', $price) ? $price : '';
    }

    return $values;
}

function catalogParts(PDO $pdo, array $filters): array
{
    $sql = 'SELECT p.id, p.name, p.article, p.price, b.name AS brand,
                   m.name AS model, v.name AS modification
            FROM parts p
            JOIN modifications v ON v.id = p.modification_id
            JOIN models m ON m.id = v.model_id
            JOIN brands b ON b.id = m.brand_id';

    $where = [];
    $params = [];
    foreach (['brand' => 'b.id = ?', 'model' => 'm.id = ?', 'modification' => 'v.id = ?',
              'min' => 'p.price >= ?', 'max' => 'p.price <= ?'] as $key => $condition) {
        if ($filters[$key] !== '') {
            $where[] = $condition;
            $params[] = $filters[$key];
        }
    }

    if ($filters['article'] !== '') {
        $where[] = "p.article LIKE ? ESCAPE '!'";
        $params[] = catalogPattern($filters['article']);
    }

    $sqlite = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite';
    $terms = preg_split('/\s+/u', $filters['q'], -1, PREG_SPLIT_NO_EMPTY);
    $columns = ['p.name', 'p.article', 'b.name', 'b.search_aliases',
                'm.name', 'm.search_aliases', 'v.name'];
    foreach ($terms as $term) {
        $matches = array_map(
            static fn(string $column): string => $sqlite
                ? "catalog_lower($column) LIKE catalog_lower(?) ESCAPE '!'"
                : "$column LIKE ? ESCAPE '!'",
            $columns
        );
        $where[] = '(' . implode(' OR ', $matches) . ')';
        array_push($params, ...array_fill(0, count($columns), catalogPattern($term)));
    }

    if ($where !== []) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }

    $statement = $pdo->prepare($sql . ' ORDER BY p.article, p.id');
    $statement->execute($params);
    return $statement->fetchAll();
}

function catalogPattern(string $value): string
{
    return '%' . strtr($value, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
}

function catalogOptions(PDO $pdo): array
{
    return [
        'brand' => $pdo->query('SELECT id, name FROM brands ORDER BY name')->fetchAll(),
        'model' => $pdo->query('SELECT id, name, brand_id FROM models ORDER BY name')->fetchAll(),
        'modification' => $pdo->query('SELECT id, name, model_id FROM modifications ORDER BY name')->fetchAll(),
    ];
}

function e(string|int $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function catalogPrice(string|float $price): string
{
    $amount = (float) $price;
    return number_format($amount, floor($amount) === $amount ? 0 : 2, ',', ' ') . ' ₽';
}
