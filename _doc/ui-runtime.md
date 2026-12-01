# UI: runtime

### CSRF

`Builder::form()` автоматически добавляет hidden-поле `_csrf`, если в запросе
доступен CSRF-сервис (`PageHandler` включает его на время рендера). Вручную
писать `$csrf = ...; $form->append(...)` не нужно.

В админке свой cookie-CSRF (`ADMIN_CSRF`), поэтому `AdminPage` отключает
авто-подстановку и добавляет своё поле.

### Дерево снизу вверх

```php
$td = Builder::td('Аня');
$tr = Builder::tr()->append($td);
$table = Builder::table()->append($tr);
```

Таблица через `div` — такие же ветки, без отдельных режимов:

```php
$row = Builder::div('ui-row')->append(
    Builder::div('ui-cell')->content('Аня'),
);
$table = Builder::div('ui-table')->append($row);
```

URL в `href`, `src`, `action`, `formaction`, `poster` санитайзятся в `Attrs`
автоматически; сырой HTML — только `Builder::textNode($html, raw: true)`.

### Codegen

Генерация PHP-кода из JSON-блоков: `Damoony\UI\Codegen\BlockCodegen`
(внутри — `BlockEmitter` / `FormFieldEmitter`). Генерируемый код использует
только `Builder` и `Text`.

## AJAX

- страница может вернуть `Response::redirect(...)` — AJAX вернёт `form.redirect`;
- блоки обновляются по `Page::ajaxBlocks()`;
- `cliajax.js` перехватывает ссылки и POST-формы;
- для отключения: `data-no-ajax` на форме/ссылке.

## Филлер (локальный блок)

Филлер — копия глобального блока на уровне алиаса:

```bash
php bin/cli.php filler:new --domain=example.ru --allias=www --block=left
```

Создаёт:

```
app/example.ru/www/.blockslocal/left/left.php
app/example.ru/www/.blockslocal/left/left.rules.json
app/example.ru/www/.blockslocal/left/left.editor.json
```

Локальный блок перекрывает глобальный; включается/выключается в `left.rules.json` / `filler:toggle`.

## Провайдеры БД

Схема таблиц проекта хранится в:

```
app/example.ru/.dbglobal/schema.json
```

Пример:

```json
{
    "tables": {
        "items": {
            "columns": {
                "id": { "type": "int", "primary": true, "auto_increment": true },
                "title": { "type": "varchar", "length": 255 }
            }
        }
    }
}
```

SQL генерируется CLI; методы провайдера — через `dataprovider:add-method`.

## Скины

CSS/JS лежат в `www/media/{folder}/{alias}/skin/{name}/`:

```
skin/default/skin.json
skin/default/css/main.css
skin/default/js/main.js
```

Схема или страница подключает CSS/JS скина; сами файлы статические.
