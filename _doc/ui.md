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
    Builder::email('email'),
    Builder::button('Сохранить'),
);

$form->attrs()->add('enctype', 'multipart/form-data');   // <form>
$form->wrapper()->attrs()->classAdd('ui-card');          // <div class="ui-form ui-card">
$form->append(Builder::hidden('id', '1'));               // в <form>
```

`Builder::form()` собирает `<div class="ui-form"><form>…</form></div>`;
`Builder::table()` — `<div class="ui-table"><table>…</table></div>`.
Голый тег без обёртки — `Builder::el('form')` / `Builder::el('table')`.

Обёртки по умолчанию:

| Компонент | Обёртка |
|---|---|
| `form` | `div.ui-form` |
| `table` | `div.ui-table` |
| `text/search/tel/url/email/password/color` | `div.ui-field.ui-field-<type>` |
| `number/range/date/time/datetimeLocal/month/week` | `div.ui-field.ui-field-<type>` |
| `file/checkbox/radio` | `div.ui-field.ui-field-file` / `ui-field-checkbox` / `ui-field-radio` |
| `button` | `div.ui-field.ui-field-<type>` — `submit`, `button`, `reset` |
| `select`, `textarea`, `label` | `div.ui-field.ui-field-select` / `ui-field-textarea` / `ui-field-label` |
| `hidden`, `option` | **нет** — технические узлы |
| `thead/tbody/tr/td/th`, `ul/li`, `div/span/p/h`, `a/img` | **нет** — структурные |

Суффикс обёртки — тип элемента: `ui-field-text`, `ui-field-email`,
`ui-field-submit`, `ui-field-select`. Так можно точечно стилизовать тип поля.

### Поля

```php
Builder::hidden('op', 'confirm');
Builder::text('login', $login);
Builder::email('email', $email);
Builder::password('password');
Builder::number('age', '18', '1', '120', '1');
Builder::date('birthday', $birthday);
Builder::color('theme', '#2563eb');
Builder::file('avatar', 'image/*', multiple: true);
Builder::checkbox('agree', '1', checked: true);
Builder::radio('gender', 'm', checked: true);
```

Сигнатуры:

| Метод | Аргументы |
|---|---|
| `text/search/tel/url/email/password/color` | `name, value = '', class = ''` |
| `date/time/datetimeLocal/month/week` | `name, value = '', min = '', max = '', class = ''` |
| `number/range` | `name, value = '', min = '', max = '', step = '', class = ''` |
| `file` | `name, accept = '', multiple = false, class = ''` |
| `checkbox/radio` | `name, value = '1', checked = false, class = '', text = ''` |

`text` у `checkbox/radio` принимает `Node|string`: можно передать ссылку или
другой элемент, он попадёт во второй `span` без экранирования.
| `hidden` | `name, value = ''` |

Аргументы — явные, без массива параметров; лишние атрибуты — через `attrs()`:

```php
$email = Builder::email('email', $email);
$email->attrs()->add('placeholder', 'you@example.com');
$email->attrs()->add('required', 'required');
```

`datetimeLocal` создаёт `type="datetime-local"` и обёртку `ui-field-datetime-local`.
`checkbox`/`radio` — составные: `div.ui-field-* > span > input` и `span` с текстом.
Для нестандартного типа — `el` с обёрткой.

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


Продолжение: [UI: runtime](ui-runtime.md) — CSRF, дерево, codegen, AJAX, филлер, провайдеры, скины.
