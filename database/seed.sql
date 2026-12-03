USE avtorazbor;
START TRANSACTION;

INSERT INTO brands (name, search_aliases) VALUES
    ('Mitsubishi', 'Мицубиси Митсубиси'), ('Chevrolet', 'Шевроле'),
    ('Toyota', 'Тойота'), ('Ford', 'Форд'), ('Hyundai', 'Хёндэ Хёндай Хундай')
ON DUPLICATE KEY UPDATE id = brands.id;

INSERT INTO models (brand_id, name, search_aliases)
SELECT b.id, seed.model_name, seed.aliases
FROM (
    SELECT 'Mitsubishi' AS brand_name, 'Galant VIII' AS model_name, 'Галант Галант 8' AS aliases
    UNION ALL
    SELECT 'Mitsubishi', 'Lancer X', 'Лансер Ланцер Лансер 10'
    UNION ALL
    SELECT 'Chevrolet', 'Cobalt II', 'Кобальт Кобальт 2'
    UNION ALL
    SELECT 'Toyota', 'Camry XV40', 'Камри Камри 40'
    UNION ALL
    SELECT 'Toyota', 'Corolla E150', 'Королла Королла 150'
    UNION ALL
    SELECT 'Ford', 'Focus II', 'Фокус Фокус 2'
    UNION ALL
    SELECT 'Hyundai', 'Solaris I', 'Солярис Солярис 1'
) AS seed
JOIN brands b ON b.name = seed.brand_name
ON DUPLICATE KEY UPDATE id = models.id;

INSERT INTO modifications (model_id, name)
SELECT m.id, seed.mod_name
FROM (
    SELECT 'Mitsubishi' AS brand_name, 'Galant VIII' AS model_name, '2.4 бензин, АКПП' AS mod_name
    UNION ALL
    SELECT 'Mitsubishi', 'Galant VIII', '2.5 V6 бензин, АКПП'
    UNION ALL
    SELECT 'Mitsubishi', 'Lancer X', '1.8 бензин, вариатор'
    UNION ALL
    SELECT 'Chevrolet', 'Cobalt II', '1.5 бензин, АКПП'
    UNION ALL
    SELECT 'Chevrolet', 'Cobalt II', '1.5 бензин, МКПП'
    UNION ALL
    SELECT 'Toyota', 'Camry XV40', '2.4 бензин, АКПП'
    UNION ALL
    SELECT 'Toyota', 'Corolla E150', '1.6 бензин, МКПП'
    UNION ALL
    SELECT 'Ford', 'Focus II', '1.6 бензин, МКПП'
    UNION ALL
    SELECT 'Ford', 'Focus II', '2.0 бензин, АКПП'
    UNION ALL
    SELECT 'Hyundai', 'Solaris I', '1.6 бензин, АКПП'
) AS seed
JOIN brands b ON b.name = seed.brand_name
JOIN models m ON m.brand_id = b.id AND m.name = seed.model_name
ON DUPLICATE KEY UPDATE id = modifications.id;

INSERT INTO parts (article, name, price, modification_id)
SELECT seed.article, seed.part_name, seed.price, v.id
FROM (
    SELECT 'AR-0001' AS article, 'Стартер' AS part_name, 4500 AS price, 'Mitsubishi' AS brand_name, 'Galant VIII' AS model_name, '2.4 бензин, АКПП' AS mod_name
    UNION ALL
    SELECT 'AR-0002', 'Зеркало левое', 3200, 'Mitsubishi', 'Galant VIII', '2.4 бензин, АКПП'
    UNION ALL
    SELECT 'AR-0003', 'Генератор', 5900, 'Mitsubishi', 'Galant VIII', '2.4 бензин, АКПП'
    UNION ALL
    SELECT 'AR-0004', 'Радиатор охлаждения', 6400, 'Mitsubishi', 'Galant VIII', '2.4 бензин, АКПП'
    UNION ALL
    SELECT 'AR-0005', 'Дроссельная заслонка', 3800, 'Mitsubishi', 'Galant VIII', '2.5 V6 бензин, АКПП'
    UNION ALL
    SELECT 'AR-0006', 'Впускной коллектор', 6700, 'Mitsubishi', 'Galant VIII', '2.5 V6 бензин, АКПП'
    UNION ALL
    SELECT 'AR-0007', 'Опора двигателя', 2500, 'Mitsubishi', 'Galant VIII', '2.5 V6 бензин, АКПП'
    UNION ALL
    SELECT 'AR-0008', 'Фара правая', 8100, 'Mitsubishi', 'Lancer X', '1.8 бензин, вариатор'
    UNION ALL
    SELECT 'AR-0009', 'Бампер передний', 9900, 'Mitsubishi', 'Lancer X', '1.8 бензин, вариатор'
    UNION ALL
    SELECT 'AR-0010', 'Мотор стеклоподъёмника', 2750, 'Mitsubishi', 'Lancer X', '1.8 бензин, вариатор'
    UNION ALL
    SELECT 'AR-0011', 'Моторчик омывателя', 950, 'Chevrolet', 'Cobalt II', '1.5 бензин, АКПП'
    UNION ALL
    SELECT 'AR-0012', 'Фонарь задний левый', 3900, 'Chevrolet', 'Cobalt II', '1.5 бензин, АКПП'
    UNION ALL
    SELECT 'AR-0013', 'Ступица передняя', 4600, 'Chevrolet', 'Cobalt II', '1.5 бензин, АКПП'
    UNION ALL
    SELECT 'AR-0014', 'Стартер', 4900, 'Chevrolet', 'Cobalt II', '1.5 бензин, МКПП'
    UNION ALL
    SELECT 'AR-0015', 'Кулиса КПП', 2100, 'Chevrolet', 'Cobalt II', '1.5 бензин, МКПП'
    UNION ALL
    SELECT 'AR-0016', 'Корпус воздушного фильтра', 1700, 'Chevrolet', 'Cobalt II', '1.5 бензин, МКПП'
    UNION ALL
    SELECT 'AR-0017', 'Зеркало правое', 4800, 'Toyota', 'Camry XV40', '2.4 бензин, АКПП'
    UNION ALL
    SELECT 'AR-0018', 'Компрессор кондиционера', 12400, 'Toyota', 'Camry XV40', '2.4 бензин, АКПП'
    UNION ALL
    SELECT 'AR-0019', 'Радиатор охлаждения', 7100, 'Toyota', 'Camry XV40', '2.4 бензин, АКПП'
    UNION ALL
    SELECT 'AR-0020', 'Генератор', 6200, 'Toyota', 'Corolla E150', '1.6 бензин, МКПП'
    UNION ALL
    SELECT 'AR-0021', 'Замок двери передней левой', 3100, 'Toyota', 'Corolla E150', '1.6 бензин, МКПП'
    UNION ALL
    SELECT 'AR-0022', 'Рычаг передний правый', 5400, 'Toyota', 'Corolla E150', '1.6 бензин, МКПП'
    UNION ALL
    SELECT 'AR-0023', 'Стартер', 4200, 'Ford', 'Focus II', '1.6 бензин, МКПП'
    UNION ALL
    SELECT 'AR-0024', 'Мотор стеклоочистителя', 3400, 'Ford', 'Focus II', '1.6 бензин, МКПП'
    UNION ALL
    SELECT 'AR-0025', 'Фара левая', 5600, 'Ford', 'Focus II', '1.6 бензин, МКПП'
    UNION ALL
    SELECT 'AR-0026', 'Дроссельная заслонка', 4700, 'Ford', 'Focus II', '2.0 бензин, АКПП'
    UNION ALL
    SELECT 'AR-0027', 'Крышка багажника', 11800, 'Ford', 'Focus II', '2.0 бензин, АКПП'
    UNION ALL
    SELECT 'AR-0028', 'Бампер задний', 7600, 'Hyundai', 'Solaris I', '1.6 бензин, АКПП'
    UNION ALL
    SELECT 'AR-0029', 'Рулевая рейка', 14300, 'Hyundai', 'Solaris I', '1.6 бензин, АКПП'
    UNION ALL
    SELECT 'AR-0030', 'Зеркало левое', 4100, 'Hyundai', 'Solaris I', '1.6 бензин, АКПП'
) AS seed
JOIN brands b ON b.name = seed.brand_name
JOIN models m ON m.brand_id = b.id AND m.name = seed.model_name
JOIN modifications v ON v.model_id = m.id AND v.name = seed.mod_name
ON DUPLICATE KEY UPDATE id = parts.id;

COMMIT;
