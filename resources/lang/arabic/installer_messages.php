<?php

return [

    /**
     *
     * الترجمات المشتركة.
     *
     */
    'install_title' => 'مثبّت Gain POS',
    'next' => 'الخطوة التالية',
    'back' => 'الرجوع',
    'finish' => 'التثبيت',
    'install_now' => 'تثبيت الآن',
    'ready_for_install' => 'تطبيقك جاهز للتثبيت، اضغط على زر التثبيت',
    'forms' => [
        'errorTitle' => 'الأخطاء التالية حدثت:',
    ],

    /**
     *
     * الترجمات الخاصة بصفحة الترحيب.
     *
     */
    'welcome' => [
        'templateTitle' => 'مرحبا',
        'title'   => 'مثبّت Gain POS',
        'message' => 'يرجى النقر على الزر أدناه واتباع التعليمات.',
        'next'    => 'التحقق من المتطلبات',
    ],

    /**
     *
     * الترجمات الخاصة بصفحة المتطلبات.
     *
     */
    'requirements' => [
        'templateTitle' => 'الخطوة 1 | متطلبات الخادم',
        'title' => 'متطلبات الخادم',
        'next'    => 'التحقق من الأذونات',
    ],

    /**
     *
     * الترجمات الخاصة بصفحة الأذونات.
     *
     */
    'permissions' => [
        'templateTitle' => 'الخطوة 2 | الأذونات',
        'title' => 'الأذونات',
        'next' => 'تكوين البيئة',
    ],

    /**
     *
     * الترجمات الخاصة بصفحة البيئة.
     *
     */
    'environment' => [
        'menu' => [
            'templateTitle' => 'الخطوة 5 | إعدادات البيئة',
            'title' => 'إعدادات البيئة',
            'desc' => 'يرجى اختيار الطريقة التي تريد بها تكوين ملف <code>.env</code> للتطبيق.',
            'wizard-button' => 'إعداد معالج النموذج',
            'classic-button' => 'محرر النصوص الكلاسيكي',
        ],
        'wizard' => [
            'templateTitle' => 'الخطوة 5 | إعدادات البيئة | معالج الإعدادات',
            'title' => 'تكوين البيئة',
            'tabs' => [
                'environment' => 'البيئة',
                'database' => 'قاعدة البيانات',
                'application' => 'التطبيق'
            ],
            'form' => [
                'name_required' => 'اسم البيئة مطلوب.',
                'app_name_label' => 'اسم التطبيق',
                'app_name_placeholder' => 'اسم التطبيق',
                'app_environment_label' => 'بيئة التطبيق',
                'app_environment_label_local' => 'محلي',
                'app_environment_label_developement' => 'تطوير',
                'app_environment_label_qa' => 'جودة',
                'app_environment_label_production' => 'إنتاج',
                'app_environment_label_other' => 'أخرى',
                'app_environment_placeholder_other' => 'أدخل بيئتك...',
                'app_debug_label' => 'تصحيح التطبيق',
                'app_debug_label_true' => 'صحيح',
                'app_debug_label_false' => 'خطأ',
                'app_log_level_label' => 'مستوى سجل التطبيق',
                'app_log_level_label_debug' => 'تصحيح',
                'app_log_level_label_info' => 'معلومات',
                'app_log_level_label_notice' => 'إشعار',
                'app_log_level_label_warning' => 'تحذير',
                'app_log_level_label_error' => 'خطأ',
                'app_log_level_label_critical' => 'حرج',
                'app_log_level_label_alert' => 'تنبيه',
                'app_log_level_label_emergency' => 'طوارئ',
                'app_url_label' => 'رابط التطبيق',
                'app_url_placeholder' => 'رابط التطبيق',
                'db_connection_label' => 'اتصال قاعدة البيانات',
                'db_connection_label_mysql' => 'MySQL',
                'db_connection_label_sqlite' => 'SQLite',
                'db_connection_label_pgsql' => 'PostgreSQL',
                'db_connection_label_sqlsrv' => 'SQL Server',
                'db_host_label' => 'مضيف قاعدة البيانات',
                'db_host_placeholder' => 'مضيف قاعدة البيانات',
                'db_port_label' => 'منفذ قاعدة البيانات',
                'db_port_placeholder' => 'منفذ قاعدة البيانات',
                'db_name_label' => 'اسم قاعدة البيانات',
                'db_name_placeholder' => 'اسم قاعدة البيانات',
                'db_username_label' => 'اسم مستخدم قاعدة البيانات',
                'db_username_placeholder' => 'اسم مستخدم قاعدة البيانات',
                'db_password_label' => 'كلمة مرور قاعدة البيانات',
                'db_password_placeholder' => 'كلمة مرور قاعدة البيانات',
                'app_tabs' => [
                    'more_info' => 'مزيد من المعلومات',
                    'broadcasting_title' => 'البث، التخزين المؤقت، الجلسات، والطابور',
                    'broadcasting_label' => 'محرك البث',
                    'broadcasting_placeholder' => 'محرك البث',
                    'cache_label' => 'محرك التخزين المؤقت',
                    'cache_placeholder' => 'محرك التخزين المؤقت',
                    'session_label' => 'محرك الجلسات',
                    'session_placeholder' => 'محرك الجلسات',
                    'queue_label' => 'محرك الطابور',
                    'queue_placeholder' => 'محرك الطابور',
                    'redis_label' => 'محرك Redis',
                    'redis_host' => 'مضيف Redis',
                    'redis_password' => 'كلمة مرور Redis',
                    'redis_port' => 'منفذ Redis',
                    'mail_label' => 'البريد',
                    'mail_driver_label' => 'محرك البريد',
                    'mail_driver_placeholder' => 'محرك البريد',
                    'mail_host_label' => 'مضيف البريد',
                    'mail_host_placeholder' => 'مضيف البريد',
                    'mail_port_label' => 'منفذ البريد',
                    'mail_port_placeholder' => 'منفذ البريد',
                    'mail_username_label' => 'اسم مستخدم البريد',
                    'mail_username_placeholder' => 'اسم مستخدم البريد',
                    'mail_password_label' => 'كلمة مرور البريد',
                    'mail_password_placeholder' => 'كلمة مرور البريد',
                    'mail_encryption_label' => 'تشفير البريد',
                    'mail_encryption_placeholder' => 'تشفير البريد',
                    'pusher_label' => 'Pusher',
                    'pusher_app_id_label' => 'معرف تطبيق Pusher',
                    'pusher_app_id_palceholder' => 'معرف تطبيق Pusher',
                    'pusher_app_key_label' => 'مفتاح تطبيق Pusher',
                    'pusher_app_key_palceholder' => 'مفتاح تطبيق Pusher',
                    'pusher_app_secret_label' => 'سر تطبيق Pusher',
                    'pusher_app_secret_palceholder' => 'سر تطبيق Pusher',
                ],
                'buttons' => [
                    'setup_database' => 'إعداد قاعدة البيانات',
                    'setup_application' => 'إعداد التطبيق',
                    'install' => 'تثبيت',
                ],
            ],
        ],
        'classic' => [
            'templateTitle' => 'الخطوة 5 | إعدادات البيئة | محرر النصوص الكلاسيكي',
            'title' => 'محرر البيئة الكلاسيكي',
            'save' => 'حفظ .env',
            'back' => 'استخدام معالج النموذج',
            'install' => 'حفظ وتثبيت',
        ],
        'success' => 'تم حفظ إعدادات ملف .env بنجاح.',
        'errors' => 'تعذر حفظ ملف .env، يرجى إنشاؤه يدويًا.',
    ],

    /**
     *
     * معلومات الشراء.
     *
     */
    /*'purchase' => [
        'templateTitle' => 'الخطوة 3 | معلومات الشراء',
        'title' => 'الأذونات',
        'next' => 'تكوين البيئة',
    ],*/

    'install' => 'تثبيت',


    /**
     *
     * السجل المثبت.
     *
     */
    'installed' => [
        'success_log_message' => 'تم تثبيت Laravel Installer بنجاح في ',
    ],

    /**
     *
     * الترجمات الخاصة بالصفحة النهائية.
     *
     */
    'final' => [
        'title' => 'تم التثبيت',
        'templateTitle' => 'تم التثبيت',
        'finished' => 'تم تثبيت التطبيق بنجاح.',
        'migration' => 'نتائج الهجرة والبذور:',
        'console' => 'نتائج وحدة التحكم في التطبيق:',
        'log' => 'إدخال سجل التثبيت:',
        'env' => 'ملف .env النهائي:',
        'exit' => 'اضغط هنا للخروج',
    ],

    /**
     *
     * الترجمات الخاصة بالتحديث.
     *
     */
    'updater' => [
        /**
         *
         * الترجمات المشتركة.
         *
         */
        'title' => 'محدث Laravel',

        /**
         *
         * الترجمات الخاصة بصفحة الترحيب للتحديث.
         *
         */
        'welcome' => [
            'title'   => 'مرحبًا بك في محدث النظام',
            'message' => 'مرحبًا بك في معالج التحديث.',
        ],

        /**
         *
         * الترجمات الخاصة بصفحة نظرة عامة للتحديث.
         *
         */
        'overview' => [
            'title'   => 'نظرة عامة',
            'message' => 'هناك تحديث واحد.|هناك :number تحديثات.',
            'install_updates' => "تثبيت التحديثات"
        ],

        /**
         *
         * الترجمات الخاصة بالصفحة النهائية.
         *
         */
        'final' => [
            'title' => 'تم التحديث',
            'finished' => 'تم تحديث قاعدة بيانات التطبيق بنجاح.',
            'exit' => 'اضغط هنا للخروج',
        ],

        'log' => [
            'success_message' => 'تم تحديث Laravel Installer بنجاح في ',
        ],
    ],
];
