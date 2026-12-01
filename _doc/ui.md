# UI: страницы, схемы, блоки

## Минимальная страница

`app/example.ru/www/algoritm/lang/about/algoritm_lang_about.php`:

```php
<?php

declare(strict_types=1);

namespace example_ru\www;

use Damoony\UI\Builder;
use Damoony\UI\Node;
use Damoony\UI\Page\Page;

final class algoritm_lang_about extends Page
{
    protected function content(): Node
    {
        return Builder::div('about')
            ->append(Builder::h(1)->content('О проекте'))
            ->append(Builder::p()->content('Текст страницы'));
    }
}
```

Рядом:

`algoritm_lang_about.rules.json`:

```json
{
    "available": { "": "^$" },
    "auth": false,
    "csrf": true,
    "search": true
}
```

`algoritm_lang_about.editor.json` — метаданные редактора (может быть `[]`).

URL: `https://example.ru/ru/about/` (язык — первый сегмент).

## Правила

| Ключ | Значение |
|---|---|
| `available` | regex по сегментам пути |
| `auth` | требовать авторизацию |
| `csrf` | проверять CSRF для POST |
| `search` | индексировать страницу |

Для форм с собственным CSRF-токеном ставьте `"csrf": false` и проверяйте токен в коде.

## Схема

`app/example.ru/.schemesglobal/www.php`:

```php
<?php

$children = [
    ['tag' => 'header', 'class' => 'site_top', 'slot' => 'top'],
    ['tag' => 'main', 'class' => 'site_center', 'slot' => 'center'],
    ['tag' => 'footer', 'class' => 'site_footer', 'slot' => 'footer'],
];

return [
    'tag' => 'div',
    'class' => 'site-shell',
    'children' => $children,
    'meta' => [
        'css' => ['/media/shared/css/elements.css'],
        'js' => [],
    ],
];
```

Слоты `top/left/center/right/bottom/footer` заполняются блоками.

## Блок

`app/example.ru/www/.blockslocal/left/left.php`:

```php
<?php

declare(strict_types=1);

namespace example_ru;

use Damoony\UI\Builder;
use Damoony\UI\Node;
use Damoony\UI\Region\RegionContext;
use Damoony\UI\Region\RegionInterface;

final class blockslocal_www_left implements RegionInterface
{
    public function name(): string { return 'left'; }
    public function enabled(): bool { return true; }

    public function render(RegionContext $context): Node
    {
        return Builder::ul('menu')
            ->append(Builder::li()->append(Builder::a('/' . $context->domain->language . '/')->content('Главная')));
    }
}
```

Имя класса: `blockslocal_{alias}_{name}`; глобальные — `blocksglobal_{name}`.

## Builder

Один путь сборки: `Element` (ветка) + `Text` (лист), фабрика — `Builder`.

```php
Builder::el('section', ['class' => 'hero']);   // голая ветка
Builder::div('card');
Builder::h(1)->content('Заголовок');
Builder::p()->content('Текст');
Builder::a('/ru/about/', 'Ссылка');
Builder::ul('menu')->append(Builder::li()->content('Главная'));
```

`append()`/`prepend()` вариативные и принимают `Node|string`; строки экранируются.
`content()` — только текст. Void-теги (`img`, `input`, `br`, …) и `Text` — листья.

### Обёртка

Обёртка вшита в `Element` и не является его ребёнком:

```php
$form = Builder::form(
    ['action' => '/save/', 'method' => 'post'],
    Builder::input('email', 'email'),
    Builder::button('Сохранить'),
);

$form->attrs()->add('enctype', 'multipart/form-data');   // <form>
$form->wrapper()->attrs()->classAdd('ui-card');          // <div class="ui-form ui-card">
$form->append(Builder::input('hidden', 'id', '1'));      // в <form>
```

`Builder::form()` собирает `<div class="ui-form"><form>…</form></div>`;
`Builder::table()` — `<div class="ui-table"><table>…</table></div>`.
Голый тег без обёртки — `Builder::el('form')` / `Builder::el('table')`.

Обёртки по умолчанию:

| Компонент | Обёртка |
|---|---|
| `form` | `div.ui-form` |
| `table` | `div.ui-table` |
| `input` (кроме `hidden`) | `div.ui-field.ui-field-<type>` — `text`, `email`, `password` |
| `button` | `div.ui-field.ui-field-<type>` — `submit`, `button`, `reset` |
| `select`, `textarea`, `label` | `div.ui-field.ui-field-select` / `ui-field-textarea` / `ui-field-label` |
| `input[type=hidden]`, `option` | **нет** — технические узлы |
| `thead/tbody/tr/td/th`, `ul/li`, `div/span/p/h`, `a/img` | **нет** — структурные |

Суффикс обёртки — тип элемента: `ui-field-text`, `ui-field-email`,
`ui-field-submit`, `ui-field-select`. Так можно точечно стилизовать тип поля.

Обёртка настраивается через `wrapper()->attrs()`; заменить её — `wrapWith()`,
но только пустым шеллом (`<div>` + attrs). Снять — `withoutWrapper()`,
проверить наличие — `hasWrapper()`.

```php
$form->wrapper()->attrs()->classAdd('ui-form--narrow');
$form->wrapWith(Builder::el('section', ['class' => 'panel']));
$form->withoutWrapper();
```

Wrapper не входит в `children()` и не имеет `parent()` — это шелл, не ветка дерева.

### Поиск по дереву

```php
$input = $node->findByTag('input');
$error = $node->findByClass('has-error');
$fields = $node->findAll(
    static fn (Element $el): bool => $el->attrs()->has('name'),
);
```

Поиск идёт только по потомкам через `children()`; сам узел и wrapper не проверяются.
Для wrapper — отдельный `wrapper()`.

Точка вызова — хук `Page::beforeRender(Node $node)`: дерево уже собрано,
но ещё не отрендерено.

```php
protected function beforeRender(Node $node): void
{
    $input = $node->findByTag('input');
    if ($input instanceof Element) {
        $input->attrs()->classAdd('has-error');
    }
}
```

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
автоматически; сырой HTML — только `Builder::text($html, raw: true)`.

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
