# Каталог авторазборки

Одна страница с 30 демонстрационными запчастями, живым поиском и фильтрами. PHP 8.4, SQLite или MySQL 8.4, HTML, CSS и JavaScript. Для каждой позиции модификация описывает автомобиль-донор.

## Быстрый запуск с готовой базой

1. Распакуй папку `avtorazbor.test` из архива в `C:\OSPanel\home`. Если Open Server расположен в другом месте, используй его папку `home`.
2. Перезапусти Open Server Panel 6. Найди проект `avtorazbor.test` в меню и включи модули проекта — Apache и PHP 8.4.
3. Открой `http://avtorazbor.test/`. В каталоге сразу появятся 30 деталей из файла `database/catalog.sqlite`.

SQLite уже содержит данные. Создавать пользователя базы, вводить пароль и импортировать SQL для быстрого запуска не требуется.

Если в журнале PHP появится `Enable the pdo_sqlite extension in PHP 8.4`, открой шаблон `config\PHP-8.4\default\templates\php.ini` в папке Open Server, раскомментируй строку `extension=pdo_sqlite` и перезапусти модуль PHP 8.4.

## Запуск с MySQL 8.4

Этот вариант нужен, если хочешь использовать свою базу MySQL. При наличии `config/database.php` сайт использует параметры из этого файла. Архив содержит только шаблон настроек подключения.

### 1. Скопируй файлы

В архиве открой папку `avtorazbor`. Скопируй её содержимое в существующий проект `C:\OSPanel\home\avtorazbor.test`. Если папки проекта ещё нет, создай её. Путь `C:\OSPanel` указан для текущего ПК, при другой установке подставь свой.

Архив содержит `.osp\project.ini` и `public\index.php`. Если в проекте уже есть свои файлы с такими именами, сохрани их копии перед заменой. Тестовый `index.php` с версией PHP можно заменить каталогом.

В папке проекта должны лежать `.osp`, `app`, `config`, `database`, `public` и `README.md`. Корень сайта в настройках OSPanel указывает на `public`.

### 2. Загрузи таблицы и 30 деталей

Включи MySQL 8.4 в Open Server Panel и открой консоль панели, где уже доступна команда `mysql`. Выполни команды в приглашении Windows вида `C:\OSPanel>`:

```bat
cd /d C:\OSPanel\home\avtorazbor.test
mysql --default-character-set=utf8mb4 -h mysql-8.4 -P 3306 -u root < database\schema.sql
mysql --default-character-set=utf8mb4 -h mysql-8.4 -P 3306 -u root < database\seed.sql
mysql -h mysql-8.4 -P 3306 -u root -D avtorazbor -e "SELECT COUNT(*) AS total FROM parts;"
```

На чистой базе проверка покажет `30`. Повторный импорт не дублирует демопозиции. Если задавал пароль для root, добавь `-p` к каждой команде mysql.

### 3. Создай пользователя для сайта

В той же консоли запусти клиент:

```bat
mysql -h mysql-8.4 -P 3306 -u root
```

На приглашении `mysql>` выполни по одной строке:

```sql
CREATE USER 'avtorazbor_catalog'@'%' IDENTIFIED BY RANDOM PASSWORD;
GRANT SELECT ON avtorazbor.* TO 'avtorazbor_catalog'@'%';
EXIT;
```

Первая команда выводит пароль в столбце `generated password`. Скопируй его. В VS Code создай копию `config/database.example.php` под именем `config/database.php` и вставь пароль вместо строки `REPLACE_WITH_GENERATED_PASSWORD`, сохранив строку `PASSWORD,` внизу. Если пользователь уже создан, используй его пароль и выполни только `GRANT`, если право ещё не выдано. Файл с паролем находится вне публичной папки и исключён из Git. Учётная запись рассчитана на локальный экземпляр MySQL в Open Server.

### 4. Открой сайт

Полностью перезапусти Open Server Panel. В меню `avtorazbor.test` выбери «Включить модули проекта». Убедись, что MySQL 8.4 включён, затем открой `http://avtorazbor.test/`.

На главной странице должно быть «Найдено деталей: 30». Для проверки введи `стар гал`. Появится стартер для Galant и подсказка под поиском. Сбрось фильтры, выбери Chevrolet и проверь, что в списке моделей доступен Cobalt II. По артикулу `AR-0001` находится первая позиция.

Если страница показывает «Каталог временно недоступен», открой журнал PHP в Open Server Panel. Сообщение `could not find driver` означает, что в PHP 8.4 требуется включить расширение `pdo_mysql` и перезапустить модуль. При `Access denied` проверь пароль в `config/database.php` и выдачу `GRANT SELECT`. При `Connection refused` проверь статус MySQL 8.4.

## Структура

| Путь | Назначение |
| --- | --- |
| `public/index.php` | Первичная страница и JSON-ответ для живого поиска |
| `public/assets/` | Стили и JavaScript |
| `app/catalog.php` | PDO, параметры фильтров и запросы |
| `app/results.php` | Общая разметка карточек и пустой выдачи |
| `database/schema.sql` | Таблицы, ключи и индексы |
| `database/seed.sql` | 30 демонстрационных запчастей |
| `config/` | Настройки подключения |
