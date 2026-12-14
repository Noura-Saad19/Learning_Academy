<?php

/*
 * The words of course and trainer reviews, in Arabic.
 */

return [
    // the public course page
    'section_eyebrow' => 'آراء الطلاب',
    'section_heading' => 'المراجعات',
    'average_out_of_five' => ':average من 5',
    'review_count' => '{0} لا توجد مراجعات|{1} مراجعة واحدة|[2,*] :count مراجعات',
    'no_reviews' => 'لا توجد مراجعات بعد.',
    'no_reviews_hint' => 'يمكن للطالب أن يراجع هذه الدورة بعد الموافقة على التحاقه، ويظهر رأيه هنا بعد أن تقرأه الأكاديمية.',
    'course_rating' => 'تقييم الدورة',
    'trainer_rating' => 'تقييم المدرّب',
    'trainer_no_rating' => 'لا توجد مراجعات بعد',
    'rating_label_of_five' => ':rating من 5',
    // استمارة المراجعة: من يدرّس الدورة التي تُراجع
    'taught_by' => 'يدرّسها :trainer',
    'published_locked' => 'نُشرت هذه المراجعة، ولذلك لم يبقَ تعديلها متاحًا.',
    // سبب الرفض يكتبه الأدمن ويقرأه الطالب. مطلوب في نموذج الأدمن، ويظهر في صف الطالب.
    'reason_label' => 'سبب الرفض',
    'reason_placeholder' => 'مثلًا: يذكر اسم شخص ليس في الدورة.',
    'reason_hint' => 'يقرأ الطالب هذا السبب، ولا يمكن تعديل المراجعة بعد رفضها، فاذكر ما ينبغي تغييره.',
    'reason_required' => 'اكتب سبب رفض المراجعة. الطالب يقرأه.',
    'reason_too_long' => 'اجعل السبب في حدود 500 حرف.',
    'rejected_reason' => 'لم تُنشر هذه المراجعة، فلم يبقَ تعديلها متاحًا. سبب الأكاديمية: :reason',

    'rejected_locked' => 'لم تُنشر هذه المراجعة، فلم يبقَ تعديلها متاحًا. ولم تسجّل الأكاديمية سببًا مع ذلك القرار.',
    // a course card in the catalog and on the homepage
    'course_no_rating' => 'لا توجد مراجعات بعد',
    'course_rating_link' => 'التقييم :average من 5 بناءً على :count. اقرأ المراجعات.',

    // the student area
    'column_heading' => 'المراجعة',
    'write_review' => 'اكتب مراجعة',
    'edit_review' => 'عدّل مراجعتك',
    'form_heading' => 'مراجعة دورة :course',
    'form_intro' => 'تقرأ الأكاديمية كل مراجعة قبل ظهورها على صفحة الدورة.',
    'moderation_rule' => 'ترفض الأكاديمية الإساءة والمحتوى المكرر وبيانات الآخرين الشخصية، ولا ترفض رأيك في الدورة.',
    'your_rating' => 'تقييمك',
    'rating_choice' => ':rating من 5',
    'your_review' => 'مراجعتك',
    'review_hint' => 'ما أفادتك به الدورة، بكلماتك أنت.',
    'send_review' => 'أرسل المراجعة',
    'save_review' => 'احفظ المراجعة',
    'back_to_enrollments' => 'العودة إلى تسجيلاتي',
    'status_pending' => 'بانتظار أن تقرأها الأكاديمية',
    'status_published' => 'منشورة',
    'status_rejected' => 'غير منشورة',
    // the short form, for a badge in a table cell
    'status_pending_short' => 'بانتظار المراجعة',
    'status_published_short' => 'منشورة',
    'status_rejected_short' => 'مرفوضة',
    'sent_notice' => 'شكرًا لك. مراجعتك لدورة :course بانتظار أن تنشرها الأكاديمية.',
    'saved_notice' => 'حُفظت مراجعتك لدورة :course وهي بانتظار أن تنشرها الأكاديمية.',
    'enrolment_required' => 'لا يمكن مراجعة هذه الدورة إلا لطالب تمت الموافقة على التحاقه.',

    // the admin queue
    'admin_heading' => 'المراجعات',
    'admin_intro' => ':pending بانتظار قرار من أصل :total مراجعة. ولا تظهر المراجعة على صفحة الدورة إلا بعد نشرها.',
    'tab_pending' => 'بانتظار قرار',
    'tab_published' => 'المنشورة',
    'tab_rejected' => 'المرفوضة',
    'tab_all' => 'كل المراجعات',
    'column_student' => 'الطالب',
    'column_course' => 'الدورة',
    'column_rating' => 'التقييم',
    'column_review' => 'المراجعة',
    'column_written' => 'تاريخ الكتابة',
    'column_status' => 'الحالة',
    'column_decision' => 'القرار',
    'publish' => 'انشر',
    'reject' => 'ارفض',
    'confirm_reject' => 'هل تريد رفض هذه المراجعة؟ ستبقى خارج صفحة الدورة.',
    'decided' => 'تم البتّ فيها',
    'empty_pending' => 'لا شيء بانتظار القرار. كل المراجعات تم البتّ فيها.',
    'empty_all' => 'لم يكتب أي طالب مراجعة بعد.',
    'empty_status' => 'لا توجد مراجعات بهذه الحالة بعد.',
    'published_notice' => 'نُشرت المراجعة على صفحة الدورة.',
    'rejected_notice' => 'رُفضت المراجعة وتبقى خارج صفحة الدورة.',
    'search_placeholder' => 'ابحث باسم الطالب أو بريده أو بالدورة',
    'status_filter' => 'حالة المراجعة',

        'empty_title' => 'لا شيء هنا',
        'empty_search' => 'لا شيء يطابق ":search".',
        'clear_search' => 'أزل البحث',
        'see_all' => 'اعرض كل المراجعات',
        'count_choice' => '{0} لا توجد مراجعات|{1} مراجعة واحدة|[2,*] :count مراجعات',
];
