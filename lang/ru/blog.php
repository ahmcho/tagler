<?php

return [
    'fields' => [
        'cover' => 'Обложка',
        'name' => 'название (:locale)',
        'slug' => 'URL slug (:locale)',
        'title' => 'заголовок (:locale)',
    ],

    'errors' => [
        'publish_in_past' => 'У запланированной записи дата и время публикации должны быть в будущем.',
        'unsupported_locale' => 'Язык :locale не поддерживается.',
        'locale_needs_title_and_slug' => 'Версии :locale нужны заголовок и slug, или её нужно оставить пустой.',
        'invalid_slug' => 'Используйте строчные буквы, цифры и одиночные дефисы.',
        'slug_taken' => 'Slug :slug уже занят другой записью.',
        'reorder_mismatch' => 'Порядок должен содержать каждую часть серии один раз. Обновите страницу и попробуйте снова.',
        'term_needs_name_and_slug' => 'Версии :locale нужны название и slug, иначе оставьте её пустой.',
        'category_slug_taken' => 'Slug :slug уже используется другой категорией.',
        'tag_slug_taken' => 'Slug :slug уже используется другим тегом.',
    ],

    'messages' => [
        'created' => 'Запись создана.',
        'updated' => 'Запись обновлена.',
        'deleted' => 'Запись удалена.',
        'published' => 'Запись опубликована.',
        'unpublished' => 'Публикация записи снята.',
        'series_created' => 'Серия создана.',
        'series_updated' => 'Серия обновлена.',
        'series_deleted' => 'Серия удалена. Её записи сохранены вне серий.',
        'series_reordered' => 'Порядок частей сохранён.',
        'category_created' => 'Категория создана.',
        'category_updated' => 'Категория обновлена.',
        'category_deleted' => 'Категория удалена. Её записи сохранены.',
        'tag_created' => 'Тег создан.',
        'tag_updated' => 'Тег обновлён.',
        'tag_deleted' => 'Тег удалён. Его записи сохранены.',
    ],

    'public' => [
        'index_title' => 'Блог',
        'about_author' => 'Об авторе',
        'series' => 'Серия',
        'previous' => 'Новые записи',
        'next' => 'Старые записи',
        'empty' => 'Записей пока нет.',
        'read_more' => 'Читать далее',
        'by' => 'Автор',
        'categories' => 'Категории',
        'tags' => 'Теги',
        'related' => 'Похожие записи',
        'previous_post' => 'Предыдущая запись',
        'next_post' => 'Следующая запись',
        'part_of' => 'Часть :number из :total',
        'page_of' => 'Страница :number из :total',
        'views' => ':count просмотр|:count просмотра|:count просмотров',
    ],
];
