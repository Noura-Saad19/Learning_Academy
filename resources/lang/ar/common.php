<?php

/*
 * النصوص المشتركة بين الموقع العام ومنطقة الطالب ولوحة التحكم.
 * كل ما يخص شاشة واحدة مكانه في ملف تلك الشاشة.
 */

return [

    'language' => 'اللغة',
    'languages' => [
        'en' => 'الإنجليزية',
        'ar' => 'العربية',
    ],

    'brand' => 'Etrain',
    'brand_tagline' => 'التعليم عبر الإنترنت',

    'required_note' => 'الحقول المعلَّمة بـ :mark مطلوبة.',
    'all_fields_required' => 'جميع الحقول مطلوبة.',
    'optional' => '(اختياري)',
    'cancel' => 'إلغاء',
    'no_photo' => 'لم تُختر صورة بعد.',
    'photo' => 'الصورة',
    'status_label' => 'الحالة',

    'show_password' => 'إظهار كلمة المرور',
    'hide_password' => 'إخفاء كلمة المرور',

    'back' => 'رجوع',
    'submit' => 'إرسال',
    'edit' => 'تعديل',
    'delete' => 'حذف',
    'archive' => 'أرشفة',
    'unarchive' => 'إلغاء الأرشفة',
    'archived' => 'مؤرشف',
    'active' => 'نشط',
    'add_new' => 'إضافة جديد',
    'view' => 'عرض',
    'search' => 'بحث',
    'clear' => 'مسح',
    'previous' => 'السابق',
    'next' => 'التالي',

    'name' => 'الاسم',
    'email' => 'البريد الإلكتروني',
    'password' => 'كلمة المرور',
    'phone' => 'الهاتف',
    'image' => 'الصورة',
    'speciality' => 'التخصص',
    'actions' => 'الإجراءات',

    'status' => [
        'pending' => 'قيد الانتظار',
        'approve' => 'مقبول',
        'reject' => 'مرفوض',
    ],

    // شريط الفلاتر في صفحات القوائم.
    'filter' => [
        'all_statuses' => 'كل الحالات',
        'all_specialities' => 'كل التخصصات',
        'all_categories' => 'كل التصنيفات',
        'all_languages' => 'كل اللغات',
        'all_courses' => 'كل الدورات',
        'all_ratings' => 'كل التقييمات',
        'with_courses' => 'عليها دورات',
        'without_courses' => 'بدون دورات',
        'rating' => ':rating نجوم',
        'no_match' => 'لا يوجد شيء مطابق لهذه الفلاتر.',
        'clear' => 'مسح الفلاتر',
    ],

    'not_recorded' => 'غير مسجَّل',

    /*
     * العربية ست صور جمع: صفر، واحد، اثنان، من ٣ إلى ١٠، من ١١ إلى ٩٩،
     * وما زاد على ذلك.
     */
    'requests' => 'لا طلبات|طلب واحد|طلبان|:count طلبات|:count طلبًا|:count طلب',
    'students' => 'لا طلاب|طالب واحد|طالبان|:count طلاب|:count طالبًا|:count طالب',
    'days' => 'لا أيام|يوم واحد|يومان|:count أيام|:count يومًا|:count يوم',


    // كلمات تحديث القائمة الحيّ في سطر الحالة.
    'list' => [
        'loading' => 'جارٍ تحميل النتائج…',
        'updated' => 'تم تحديث النتائج.',
        'failed' => 'تعذّر تحديث النتائج. حاول مرة أخرى.',
    ],

    'extra' => [
        'remove' => 'إزالة',
        'showing' => 'عرض :from إلى :to من :total',
        'pagination' => 'الصفحات',
        'page_of' => 'صفحة :page من :pages',
    ],
];
