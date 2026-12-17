<?php

return [

    /*
    |----------------------------------------------------------------------
    | رسائل التحقق
    |----------------------------------------------------------------------
    |
    | تحتوي الأسطر التالية على رسائل الأخطاء الافتراضية التي يستخدمها
    | مُصادق الفئات. بعض هذه القواعد تحتوي على أكثر من نسخة،
    | مثل قواعد الحجم. يمكنك تعديل كل من هذه الرسائل هنا.
    |
    */

    'accepted'             => 'يجب قبول :attribute.',
    'active_url'           => 'عنوان :attribute ليس عنوان URL صالح.',
    'after'                => 'يجب أن يكون :attribute تاريخًا بعد :date.',
    'after_or_equal'       => 'يجب أن يكون :attribute تاريخًا بعد أو يساوي :date.',
    'alpha'                => 'يمكن أن يحتوي :attribute فقط على الحروف.',
    'alpha_dash'           => 'يمكن أن يحتوي :attribute فقط على الحروف، الأرقام، والشرطات.',
    'alpha_num'            => 'يمكن أن يحتوي :attribute فقط على الحروف والأرقام.',
    'array'                => 'يجب أن يكون :attribute مصفوفة.',
    'before'               => 'يجب أن يكون :attribute تاريخًا قبل :date.',
    'before_or_equal'      => 'يجب أن يكون :attribute تاريخًا قبل أو يساوي :date.',
    'between'              => [
        'numeric' => 'يجب أن يكون :attribute بين :min و :max.',
        'file'    => 'يجب أن يكون :attribute بين :min و :max كيلوبايت.',
        'string'  => 'يجب أن يكون :attribute بين :min و :max حرفًا.',
        'array'   => 'يجب أن يحتوي :attribute على :min إلى :max عناصر.',
    ],
    'boolean'              => 'يجب أن يكون حقل :attribute صحيحًا أو خاطئًا.',
    'confirmed'            => 'تأكيد :attribute لا يتطابق.',
    'date_format'          => 'الـ :attribute لا يتطابق مع الصيغة :format.',
    'different'            => 'يجب أن يكون :attribute و :other مختلفين.',
    'digits'               => 'يجب أن يكون :attribute :digits أرقامًا.',
    'digits_between'       => 'يجب أن يكون :attribute بين :min و :max أرقام.',
    'dimensions'           => 'يحتوي :attribute على أبعاد صورة غير صالحة.',
    'distinct'             => 'حقل :attribute يحتوي على قيمة مكررة.',
    'email'                => 'يجب أن يكون :attribute عنوان بريد إلكتروني صالح.',
    'exists'               => 'القيمة المحددة لـ :attribute غير صالحة.',
    'file'                 => 'يجب أن يكون :attribute ملفًا.',
    'filled'               => 'يجب أن يحتوي حقل :attribute على قيمة.',
    'image'                => 'يجب أن يكون :attribute صورة.',
    'in'                   => 'القيمة المحددة لـ :attribute غير صالحة.',
    'in_array'             => 'حقل :attribute غير موجود في :other.',
    'integer'              => 'يجب أن يكون :attribute عددًا صحيحًا.',
    'ip'                   => 'يجب أن يكون :attribute عنوان IP صالحًا.',
    'ipv4'                 => 'يجب أن يكون :attribute عنوان IPv4 صالحًا.',
    'ipv6'                 => 'يجب أن يكون :attribute عنوان IPv6 صالحًا.',
    'json'                 => 'يجب أن يكون :attribute سلسلة JSON صالحة.',
    'max'                  => [
        'numeric' => 'يجب ألا يكون :attribute أكبر من :max.',
        'file'    => 'يجب ألا يكون :attribute أكبر من :max كيلوبايت.',
        'string'  => 'يجب ألا يكون :attribute أكبر من :max حرفًا.',
        'array'   => 'يجب ألا يحتوي :attribute على أكثر من :max عناصر.',
    ],
    'mimes'                => 'يجب أن يكون :attribute ملفًا من النوع: :values.',
    'mimetypes'            => 'يجب أن يكون :attribute ملفًا من النوع: :values.',
    'min'                  => [
        'numeric' => 'يجب أن يكون :attribute على الأقل :min.',
        'file'    => 'يجب أن يكون :attribute على الأقل :min كيلوبايت.',
        'string'  => 'يجب أن يكون :attribute على الأقل :min حرفًا.',
        'array'   => 'يجب أن يحتوي :attribute على الأقل :min عناصر.',
    ],
    'not_in'               => 'القيمة المحددة لـ :attribute غير صالحة.',
    'numeric'              => 'يجب أن يكون :attribute رقمًا.',
    'present'              => 'يجب أن يكون حقل :attribute موجودًا.',
    'regex'                => 'صيغة :attribute غير صالحة.',
    'required'             => 'حقل :attribute مطلوب.',
    'required_if'          => 'حقل :attribute مطلوب عندما يكون :other هو :value.',
    'required_unless'      => 'حقل :attribute مطلوب ما لم يكن :other في :values.',
    'required_with'        => 'حقل :attribute مطلوب عندما يكون :values موجودًا.',
    'required_with_all'    => 'حقل :attribute مطلوب عندما يكون :values موجودًا.',
    'required_without'     => 'حقل :attribute مطلوب عندما لا يكون :values موجودًا.',
    'required_without_all' => 'حقل :attribute مطلوب عندما لا تكون أي من :values موجودة.',
    'same'                 => 'يجب أن يتطابق :attribute و :other.',
    'size'                 => [
        'numeric' => 'يجب أن يكون :attribute :size.',
        'file'    => 'يجب أن يكون :attribute :size كيلوبايت.',
        'string'  => 'يجب أن يكون :attribute :size حرفًا.',
        'array'   => 'يجب أن يحتوي :attribute على :size عناصر.',
    ],
    'string'               => 'يجب أن يكون :attribute نصًا.',
    'timezone'             => 'يجب أن يكون :attribute منطقة زمنية صالحة.',
    'unique'               => 'تم أخذ :attribute بالفعل.',
    'uploaded'             => 'فشل رفع :attribute.',
    'url'                  => 'صيغة :attribute غير صالحة.',

    /*
    |----------------------------------------------------------------------
    | رسائل التحقق المخصصة
    |----------------------------------------------------------------------
    |
    | هنا يمكنك تحديد رسائل التحقق المخصصة للسمات باستخدام
    | القاعدة "attribute.rule" لتسمية الأسطر. هذا يجعل من السهل
    | تحديد رسالة مخصصة للقواعد المحددة لكل سمة.
    |
    */

    'custom' => [
        'attribute-name' => [
            'rule-name' => 'custom-message',
        ],
    ],

    /*
    |----------------------------------------------------------------------
    | السمات المخصصة للتحقق
    |----------------------------------------------------------------------
    |
    | تُستخدم الأسطر التالية لتبديل السمات بالأماكن
    | التي تسهل قراءتها مثل عنوان البريد الإلكتروني بدلاً
    | من "email". هذا يساعدنا في جعل الرسائل أكثر وضوحًا.
    |
    */

    'attributes' => [],

];
