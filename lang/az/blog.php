<?php

return [
    'fields' => [
        'cover' => 'Üz şəkli',
        'name' => 'ad (:locale)',
        'slug' => 'URL slug (:locale)',
        'title' => 'başlıq (:locale)',
    ],

    'errors' => [
        'publish_in_past' => 'Planlaşdırılmış yazıların dərc tarixi və vaxtı gələcəkdə olmalıdır.',
        'unsupported_locale' => ':locale dili dəstəklənmir.',
        'locale_needs_title_and_slug' => ':locale versiyasının başlığı və slug-ı olmalıdır, ya da o boş qalmalıdır.',
        'invalid_slug' => 'Kiçik hərflər, rəqəmlər və tək defislərdən istifadə edin.',
        'slug_taken' => ':slug slug-ı artıq başqa yazıda istifadə olunur.',
        'reorder_mismatch' => 'Sıra seriyanın hər hissəsini bir dəfə göstərməlidir. Səhifəni yeniləyin və yenidən cəhd edin.',
        'term_needs_name_and_slug' => ':locale versiyasının adı və slug-ı olmalıdır, ya da o boş qalmalıdır.',
        'category_slug_taken' => ':slug slug-ı artıq başqa kateqoriyada istifadə olunur.',
        'tag_slug_taken' => ':slug slug-ı artıq başqa teqdə istifadə olunur.',
    ],

    'messages' => [
        'created' => 'Yazı yaradıldı.',
        'updated' => 'Yazı yeniləndi.',
        'deleted' => 'Yazı silindi.',
        'published' => 'Yazı dərc edildi.',
        'unpublished' => 'Yazı dərcdən çıxarıldı.',
        'series_created' => 'Seriya yaradıldı.',
        'series_updated' => 'Seriya yeniləndi.',
        'series_deleted' => 'Seriya silindi. Onun yazıları seriyasız saxlanıldı.',
        'series_reordered' => 'Hissələrin sırası saxlanıldı.',
        'category_created' => 'Kateqoriya yaradıldı.',
        'category_updated' => 'Kateqoriya yeniləndi.',
        'category_deleted' => 'Kateqoriya silindi. Onun yazıları saxlanıldı.',
        'tag_created' => 'Teq yaradıldı.',
        'tag_updated' => 'Teq yeniləndi.',
        'tag_deleted' => 'Teq silindi. Onun yazıları saxlanıldı.',
    ],

    'public' => [
        'index_title' => 'Bloq',
        'about_author' => 'Müəllif haqqında',
        'series' => 'Seriya',
        'previous' => 'Daha yeni yazılar',
        'next' => 'Daha köhnə yazılar',
        'empty' => 'Hələ yazı yoxdur.',
        'read_more' => 'Ətraflı oxu',
        'by' => 'Müəllif',
        'categories' => 'Kateqoriyalar',
        'tags' => 'Teqlər',
        'related' => 'Oxşar yazılar',
        'previous_post' => 'Əvvəlki yazı',
        'next_post' => 'Növbəti yazı',
        'part_of' => 'Hissə :number / :total',
        'page_of' => 'Səhifə :number / :total',
        'views' => '{0} Baxış yoxdur|[1,*] :count baxış',
    ],
];
