# Media player

## Алиас

```text
https://media.{domain}/{lang}/
```

Плеер открывается отдельным popup-окном и переживает переходы по алиасам.

## Управление

Кнопка «Музыка» в глобальной шапке открывает:

```text
media.{domain}/{lang}/?autoplay=1
```

Если окно уже открыто, repeat-click отправляет:

```js
postMessage({type: 'media:play'}, origin)
```

Окно не перезагружается, аудио продолжает играть.

## Конфиг

`config/media.config`:

```json
{
    "stream_url": "https://radio.example/stream",
    "tracks": [
        {"title": "Track name", "url": "/media/.../track.mp3"}
    ]
}
```

- `stream_url` — внешний радио-поток;
- `tracks` — локальные/внешние треки.

`config/media.config` не коммитится. Шаблон: `config/media.config.example`.

## Правила

- аудио живёт только на `media.{domain}`;
- остальные алиасы не содержат `<audio>`;
- управление — через `postMessage`;
- `media-player.js` — shared;
- цвета кнопки — из skin `components.css`;
- в плеере нет localStorage: состояние живёт в popup-окне.
