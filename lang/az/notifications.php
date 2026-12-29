<?php

return [
    'messages' => [
        'created' => 'Qaralama saxlanıldı. Yoxlayın, sonra göndərin.',
        'updated' => 'Mesaj yeniləndi.',
        'deleted' => 'Mesaj silindi.',
        'started' => 'Göndəriş bir dəqiqə ərzində başlayır.',
        'scheduled' => 'Mesaj planlaşdırıldı.',
        'unscheduled' => 'Mesaj yenidən qaralamadır.',
        'cancelled' => 'Göndəriş ləğv edildi.',
        'retried' => 'Uğursuz mesajlar bir dəqiqə ərzində yenidən göndərilir.',
        'duplicated' => 'Bu surətdir. Dəyişin, sonra saxlayın.',
        'test_sent' => 'Sınaq məktubu sizin ünvana göndərilir.',
        'subscriber_created' => 'Abunəçi əlavə edildi. Təsdiq məktubu göndərilir.',
        'subscriber_updated' => 'Abunəçi yeniləndi.',
        'subscriber_deleted' => 'Abunəçi silindi.',
    ],
    'test_subject' => '[Sınaq] :title',
    'email' => [
        'open' => 'Aç',
        'reason' => 'Bu məktubu :site saytına abunə olduğunuz üçün alırsınız.',
        'unsubscribe' => 'Abunəlikdən çıx',
    ],
    'errors' => [
        'status' => 'Mesajın statusu dəyişib. Mesaja yenidən baxın.',
        'no_recipients' => 'Hazırda bu mesajı heç bir abunəçi ala bilməz.',
        'nothing_to_retry' => 'Yenidən göndəriləcək uğursuz mesaj yoxdur.',
        'schedule_in_past' => 'İndidən sonrakı vaxtı seçin.',
        'no_browser' => 'Brauzer artıq bildirişləri qəbul etmir.',
    ],
    'confirm_email' => [
        'subject' => ':site abunəliyinizi təsdiqləyin',
        'title' => 'Abunəliyinizi təsdiqləyin',
        'text' => 'Kimsə :site mesajlarının bu e-poçt ünvanına göndərilməsini istəyib. Başlamaq üçün təsdiqləyin.',
        'button' => 'Təsdiqlə',
        'ignore' => 'Bunu siz etməmisinizsə, bu məktuba əhəmiyyət verməyin. Ünvan :days gündən sonra silinəcək.',
    ],
    'public' => [
        'confirm' => [
            'title' => 'Abunəliyinizi təsdiqləyin',
            'text' => 'Mesajlarımızı e-poçtla almaq üçün düyməni basın.',
            'button' => 'Təsdiqlə',
        ],
        'confirmed' => [
            'title' => 'Abunə oldunuz',
            'text' => 'Təşəkkür edirik. Mesajlarımızı e-poçtla alacaqsınız.',
        ],
        'unsubscribe' => [
            'title' => 'Abunəlikdən çıxın',
            'text' => 'E-poçt və brauzer daxil olmaqla bütün mesajlarımızı dayandırmaq üçün düyməni basın.',
            'button' => 'Abunəlikdən çıx',
        ],
        'unsubscribed' => [
            'title' => 'Abunəlikdən çıxdınız',
            'text' => 'Bizdən daha mesaj almayacaqsınız.',
        ],
        'invalid' => [
            'title' => 'Bu keçid işləmir',
            'text' => 'Keçid köhnəlib və ya tam deyil. Yenisini almaq üçün saytda yenidən abunə olun.',
        ],
    ],
];
