# CSS: shared layout, skin colors

## Правило

`/media/shared/` — только каркас и расположение.  
`/media/{project}/{alias}/skin/{skin}/` — только цвета.

В shared запрещены:

```text
color
background
background-color
background-image
border-color
outline-color
box-shadow
text-shadow
градиенты
```

В скинах запрещены:

```text
display
position / top / right / bottom / left
flex / grid
gap
width / height / min / max
margin / padding
overflow
z-index
```

## UI-элементы

Все `ui-*` элементы живут в shared:

```text
/media/shared/css/elements.css
```

Это геометрия контролов: размеры, отступы, выравнивание, ширина, типографика.

Цвета `ui-*` задаёт скин в:

```text
/media/{project}/{alias}/skin/{skin}/css/components.css
```

## Блоки

Каждый блок имеет свой класс и свой файл.

### Shared layout

```text
/media/shared/css/layout.css          .dt, .dt_inner, общая сетка
/media/shared/css/blocks/top.css      .dt_top, .dt_top_nav, .dt_main_menu, .dt_auth_menu, .dt_switchers
/media/shared/css/blocks/left.css     .dt_left, .dt_menu
/media/shared/css/blocks/center.css   .dt_center
/media/shared/css/blocks/footer.css   .dt_footer, .dt_footer_nav
/media/shared/css/blocks/policy.css   .cookie-banner
/media/shared/css/blocks/toast.css    .dt_toast, .toast-item
```

### Skin colors

```text
skin/{skin}/css/main.css         палитра и body
skin/{skin}/css/blocks.css       цвета панелей
skin/{skin}/css/top.css          цвета шапки
skin/{skin}/css/left.css         цвета меню
skin/{skin}/css/center.css       цвета контента
skin/{skin}/css/footer.css       цвета подвала
skin/{skin}/css/components.css   цвета ui-* и auth/profile
skin/{skin}/css/policy.css       цвета cookie
skin/{skin}/css/toast.css        цвета toast
```

Один блок — один файл в shared и один файл в скине.

## Подключение

Схема подключает сначала shared layout, затем цвета скина:

```php
$shared = [
    '/media/shared/css/layout.css',
    '/media/shared/css/blocks/top.css',
    '/media/shared/css/blocks/left.css',
    '/media/shared/css/blocks/center.css',
    '/media/shared/css/blocks/footer.css',
    '/media/shared/css/blocks/policy.css',
    '/media/shared/css/blocks/toast.css',
];

$skin = [
    '/media/{real}/{skin_path}/css/main.css',
    '/media/{real}/{skin_path}/css/blocks.css',
    '/media/{real}/{skin_path}/css/top.css',
    '/media/{real}/{skin_path}/css/left.css',
    '/media/{real}/{skin_path}/css/center.css',
    '/media/{real}/{skin_path}/css/footer.css',
    '/media/{real}/{skin_path}/css/policy.css',
    '/media/{real}/{skin_path}/css/toast.css',
    '/media/{real}/{skin_path}/css/components.css',
    '/media/{real}/{skin_path}/css/mobile.css',
];
```

`elements.css` добавляется автоматически перед схемой.

## Запрещено

- держать раскладку в скине;
- держать цвета в shared;
- создавать новый блок без своего файла и класса;
- писать стили блока в `blocks.css` вместо файла блока.
