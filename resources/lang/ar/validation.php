<?php

/*
 * رسائل التحقق بالعربية الفصحى.
 *
 * أي رسالة يراها المستخدم لا بد أن تكون هنا: بدون هذا الملف يعود لارافيل إلى
 * الإنجليزية، ومع أسماء الحقول الإنجليزية تظهر رسائل مثل "The img field is
 * required". ولذلك أسماء الحقول مترجمة أيضًا في آخر الملف.
 */

return [

    'accepted' => 'يجب قبول :attribute.',
    'accepted_if' => 'يجب قبول :attribute عندما يكون :other هو :value.',
    'active_url' => ':attribute ليس رابطًا صحيحًا.',
    'after' => 'يجب أن يكون :attribute تاريخًا لاحقًا للتاريخ :date.',
    'after_or_equal' => 'يجب أن يكون :attribute تاريخًا لاحقًا للتاريخ :date أو مطابقًا له.',
    'alpha' => 'يجب ألا يحتوي :attribute على غير الحروف.',
    'alpha_dash' => 'يجب ألا يحتوي :attribute على غير الحروف والأرقام والشرطات.',
    'alpha_num' => 'يجب ألا يحتوي :attribute على غير الحروف والأرقام.',
    'array' => 'يجب أن يكون :attribute قائمة.',
    'before' => 'يجب أن يكون :attribute تاريخًا سابقًا للتاريخ :date.',
    'before_or_equal' => 'يجب أن يكون :attribute تاريخًا سابقًا للتاريخ :date أو مطابقًا له.',
    'between' => [
        'numeric' => 'يجب أن تكون قيمة :attribute بين :min و :max.',
        'file' => 'يجب أن يكون حجم الملف :attribute بين :min و :max كيلوبايت.',
        'string' => 'يجب أن يكون عدد أحرف :attribute بين :min و :max.',
        'array' => 'يجب أن يحتوي :attribute على عدد من العناصر بين :min و :max.',
    ],
    'boolean' => 'يجب أن تكون قيمة :attribute صحيحة أو خاطئة.',
    'confirmed' => 'تأكيد :attribute لا يطابق القيمة المدخلة.',
    'current_password' => 'كلمة المرور غير صحيحة.',
    'date' => ':attribute ليس تاريخًا صحيحًا.',
    'date_equals' => 'يجب أن يكون :attribute مطابقًا للتاريخ :date.',
    'date_format' => ':attribute لا يطابق الشكل :format.',
    'declined' => 'يجب رفض :attribute.',
    'declined_if' => 'يجب رفض :attribute عندما يكون :other هو :value.',
    'different' => 'يجب أن يختلف :attribute عن :other.',
    'digits' => 'يجب أن يتكون :attribute من :digits رقمًا.',
    'digits_between' => 'يجب أن يتكون :attribute من :min إلى :max رقمًا.',
    'dimensions' => 'أبعاد صورة :attribute غير مقبولة.',
    'distinct' => 'قيمة :attribute مكررة.',
    'email' => 'يجب أن يكون :attribute بريدًا إلكترونيًا صحيحًا.',
    'ends_with' => 'يجب أن ينتهي :attribute بأحد ما يلي: :values.',
    'enum' => 'قيمة :attribute المحددة غير صالحة.',
    'exists' => 'قيمة :attribute المحددة غير موجودة.',
    'file' => 'يجب أن يكون :attribute ملفًا.',
    'filled' => 'حقل :attribute مطلوب.',
    'gt' => [
        'numeric' => 'يجب أن تكون قيمة :attribute أكبر من :value.',
        'file' => 'يجب أن يكون حجم الملف :attribute أكبر من :value كيلوبايت.',
        'string' => 'يجب أن يكون عدد أحرف :attribute أكبر من :value.',
        'array' => 'يجب أن يحتوي :attribute على أكثر من :value عنصرًا.',
    ],
    'gte' => [
        'numeric' => 'يجب أن تكون قيمة :attribute أكبر من :value أو مساوية لها.',
        'file' => 'يجب أن يكون حجم الملف :attribute أكبر من :value كيلوبايت أو مساويًا لها.',
        'string' => 'يجب أن يكون عدد أحرف :attribute أكبر من :value أو مساويًا لها.',
        'array' => 'يجب أن يحتوي :attribute على :value عنصرًا أو أكثر.',
    ],
    'image' => 'يجب أن يكون :attribute صورة.',
    'in' => 'قيمة :attribute المحددة غير صالحة.',
    'in_array' => ':attribute غير موجود في :other.',
    'integer' => 'يجب أن يكون :attribute عددًا صحيحًا.',
    'ip' => 'يجب أن يكون :attribute عنوان IP صحيحًا.',
    'ipv4' => 'يجب أن يكون :attribute عنوان IPv4 صحيحًا.',
    'ipv6' => 'يجب أن يكون :attribute عنوان IPv6 صحيحًا.',
    'json' => 'يجب أن يكون :attribute نصًا بصيغة JSON صحيحة.',
    'lt' => [
        'numeric' => 'يجب أن تكون قيمة :attribute أصغر من :value.',
        'file' => 'يجب أن يكون حجم الملف :attribute أصغر من :value كيلوبايت.',
        'string' => 'يجب أن يكون عدد أحرف :attribute أصغر من :value.',
        'array' => 'يجب أن يحتوي :attribute على أقل من :value عنصرًا.',
    ],
    'lte' => [
        'numeric' => 'يجب أن تكون قيمة :attribute أصغر من :value أو مساوية لها.',
        'file' => 'يجب أن يكون حجم الملف :attribute أصغر من :value كيلوبايت أو مساويًا لها.',
        'string' => 'يجب أن يكون عدد أحرف :attribute أصغر من :value أو مساويًا لها.',
        'array' => 'يجب ألا يحتوي :attribute على أكثر من :value عنصرًا.',
    ],
    'mac_address' => 'يجب أن يكون :attribute عنوان MAC صحيحًا.',
    'max' => [
        'numeric' => 'يجب أن تكون قيمة :attribute مساوية لـ :max أو أصغر منها.',
        'file' => 'يجب أن يكون حجم الملف :attribute مساويًا لـ :max كيلوبايت أو أصغر منها.',
        'string' => 'يجب ألا يزيد عدد أحرف :attribute على :max حرفًا.',
        'array' => 'يجب ألا يحتوي :attribute على أكثر من :max عنصرًا.',
    ],
    'mimes' => 'يجب أن يكون :attribute ملفًا من نوع: :values.',
    'mimetypes' => 'يجب أن يكون :attribute ملفًا من نوع: :values.',
    'min' => [
        'numeric' => 'يجب أن تكون قيمة :attribute مساوية لـ :min أو أكبر منها.',
        'file' => 'يجب أن يكون حجم الملف :attribute مساويًا لـ :min كيلوبايت أو أكبر منها.',
        'string' => 'يجب أن يكون عدد أحرف :attribute :min على الأقل.',
        'array' => 'يجب أن يحتوي :attribute على :min عنصرًا على الأقل.',
    ],
    'multiple_of' => 'يجب أن تكون قيمة :attribute من مضاعفات :value.',
    'not_in' => 'قيمة :attribute المحددة غير صالحة.',
    'not_regex' => 'صيغة :attribute غير صالحة.',
    'numeric' => 'يجب أن يكون :attribute رقمًا.',
    'password' => 'كلمة المرور غير صحيحة.',
    'present' => 'يجب إرسال حقل :attribute.',
    'prohibited' => 'حقل :attribute غير مسموح به.',
    'prohibited_if' => 'حقل :attribute غير مسموح به عندما يكون :other هو :value.',
    'prohibited_unless' => 'حقل :attribute غير مسموح به إلا إذا كان :other من بين :values.',
    'prohibits' => 'حقل :attribute يمنع وجود :other.',
    'regex' => 'صيغة :attribute غير صالحة.',
    'required' => 'حقل :attribute مطلوب.',
    'required_array_keys' => 'يجب أن يحتوي :attribute على مدخلات لـ: :values.',
    'required_if' => 'حقل :attribute مطلوب عندما يكون :other هو :value.',
    'required_unless' => 'حقل :attribute مطلوب إلا إذا كان :other من بين :values.',
    'required_with' => 'حقل :attribute مطلوب عند وجود :values.',
    'required_with_all' => 'حقل :attribute مطلوب عند وجود :values جميعًا.',
    'required_without' => 'حقل :attribute مطلوب عند عدم وجود :values.',
    'required_without_all' => 'حقل :attribute مطلوب عند عدم وجود أي من :values.',
    'same' => 'يجب أن يطابق :attribute قيمة :other.',
    'size' => [
        'numeric' => 'يجب أن تكون قيمة :attribute مساوية لـ :size.',
        'file' => 'يجب أن يكون حجم الملف :attribute مساويًا لـ :size كيلوبايت.',
        'string' => 'يجب أن يكون عدد أحرف :attribute :size.',
        'array' => 'يجب أن يحتوي :attribute على :size عنصرًا.',
    ],
    'starts_with' => 'يجب أن يبدأ :attribute بأحد ما يلي: :values.',
    'string' => 'يجب أن يكون :attribute نصًا.',
    'timezone' => 'يجب أن يكون :attribute منطقة زمنية صالحة.',
    'unique' => 'قيمة :attribute مستخدمة من قبل.',
    'uploaded' => 'تعذّر رفع :attribute.',
    'url' => 'صيغة :attribute غير صالحة.',
    'uuid' => 'يجب أن يكون :attribute معرّف UUID صحيحًا.',

    /*
     * رسالة واحدة لقواعد كلمة المرور، لأن الطالب لا يحتاج إلى معرفة أي شرط
     * بالتحديد سقط: نص الرسالة هو نص الإرشاد المكتوب تحت الحقل نفسه.
     */
    'password_format' => 'يجب أن تتكون كلمة المرور من ١٢ حرفًا على الأقل، وأن تتضمن حرفًا كبيرًا وحرفًا صغيرًا ورقمًا ورمزًا.',

    // حدّ البايتات: bcrypt يقتطع كلمة المرور بعد ٧٢ بايت، فالطول الزائد يُقصّ
    // بصمت بدلًا من أن يُرفض.
    'egyptian_mobile' => 'أدخل رقم محمول مصريًا، مثل 01012345678.',
    'password_bytes' => 'يجب ألا تزيد كلمة المرور على ٧٢ بايت، وألا تحتوي على حرف فارغ.',

    /*
    | تكفي تسمية الدورة أو التصنيف بإحدى اللغتين، ويكتب هذا النص في النموذجين
    | وفي النموذج نفسه.
    */
    'one_name_required' => 'اكتب الاسم بالعربية أو بالإنجليزية، ويكفي أحدهما.',

    'custom' => [],

    'attributes' => [
        'text_en' => 'النص بالإنجليزية',
        'text_ar' => 'النص بالعربية',
        'report_note' => 'ملاحظة البلاغ',
        'direction' => 'الاتجاه',
        'name' => 'الاسم',
        'username' => 'الاسم',
        'email' => 'البريد الإلكتروني',
        'password' => 'كلمة المرور',
        'password_confirmation' => 'تأكيد كلمة المرور',
        'current_password' => 'كلمة المرور الحالية',
        'subject' => 'الموضوع',
        'message' => 'الرسالة',
        'phone' => 'الهاتف',
        'speciality' => 'التخصص',
        'img' => 'الصورة',
        'price' => 'السعر',
        'small_desc' => 'الوصف المختصر',
        'desc' => 'الوصف',
        'category_id' => 'التصنيف',
        'trainer_id' => 'المدرب',
        'course_id' => 'الدورة',
        'q' => 'نص البحث',
        'title' => 'العنوان',
        'description' => 'الوصف',
        'kind' => 'المحتوى',
        'visibility' => 'الظهور',
        'body' => 'ملاحظات الدرس',
        'external_url' => 'رابط الفيديو',
        'video' => 'الفيديو',
        'file' => 'الملف',
        'rejection_reason' => 'سبب الرفض',
        'rejection_reason_other' => 'سبب الرفض المكتوب',
        'code' => 'كود الخصم',
        'type' => 'نوع الخصم',
        'value' => 'قيمة الخصم',
        'max_uses' => 'عدد الاستخدامات',
        'starts_at' => 'تاريخ البداية',
        'expires_at' => 'تاريخ الانتهاء',
        'from' => 'بداية الفترة',
        'to' => 'نهاية الفترة',
    ],

];
