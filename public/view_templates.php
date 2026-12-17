<?php
/**
 * East-Tek Invoice Template Manager & Database Inspector
 * 
 * Upload this file to your hosting "public" directory,
 * access it via browser (e.g. yourdomain.com/view_templates.php), and DELETE it immediately after execution.
 */

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

define('LARAVEL_START', microtime(true));
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;

// Handle AJAX actions
if (isset($_POST['action'])) {
    header('Content-Type: application/json');
    $action = $_POST['action'];
    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;

    try {
        if ($action === 'save') {
            $custom_content = $_POST['custom_content'];
            $default_content = $_POST['default_content'];
            $title = $_POST['template_title'];
            $size = $_POST['invoice_size'];
            $is_default = intval($_POST['is_default_template']);

            DB::table('invoice_templates')->where('id', $id)->update([
                'template_title' => $title,
                'invoice_size' => $size,
                'is_default_template' => $is_default,
                'custom_content' => $custom_content,
                'default_content' => $default_content,
                'updated_at' => now()
            ]);

            Artisan::call('cache:clear');
            Artisan::call('view:clear');
            Artisan::call('optimize:clear');

            echo json_encode(['status' => 'success', 'message' => "تم حفظ قالب الفاتورة ID: {$id} بنجاح وتم تفريغ الكاش!"]);
            exit;
        }

        if ($action === 'autofix') {
            $template = DB::table('invoice_templates')->where('id', $id)->first();
            if (!$template) {
                echo json_encode(['status' => 'error', 'message' => 'القالب غير موجود']);
                exit;
            }

            $custom = $template->custom_content ?: $template->default_content;
            $default = $template->default_content;

            // Remove old incorrect / adjacent placements of {agent_info}
            $custom = str_replace(['{customer_name}{agent_info}', '{customer_name} {agent_info}', '{agent_info}'], ['', '', ''], $custom);
            $default = str_replace(['{customer_name}{agent_info}', '{customer_name} {agent_info}', '{agent_info}'], ['', '', ''], $default);

            // Clean multiple spaces/newlines
            $custom = preg_replace('/\s+/', ' ', $custom);
            $default = preg_replace('/\s+/', ' ', $default);

            // Insert {agent_info} in custom content
            if (strpos($custom, '{note}') !== false) {
                // If it contains note block, place it right after note block
                $custom = preg_replace('/(\{note\}(?:(?!<\/p>|<\/div>|<\/td>)[\s\S])*(?:<\/p>|<\/div>|<\/td>)?)/i', "$1\n        {agent_info}", $custom);
            } else if (strpos($custom, '{address}') !== false) {
                $custom = preg_replace('/(\{address\}(?:(?!<\/p>|<\/div>|<\/td>)[\s\S])*(?:<\/p>|<\/div>|<\/td>)?)/i', "$1\n        {agent_info}", $custom);
            } else {
                $custom = str_replace('{customer_name}', "{customer_name}\n        {agent_info}", $custom);
            }

            // Insert {agent_info} in default content
            if (strpos($default, '{note}') !== false) {
                $default = preg_replace('/(\{note\}(?:(?!<\/p>|<\/div>|<\/td>)[\s\S])*(?:<\/p>|<\/div>|<\/td>)?)/i', "$1\n        {agent_info}", $default);
            } else if (strpos($default, '{address}') !== false) {
                $default = preg_replace('/(\{address\}(?:(?!<\/p>|<\/div>|<\/td>)[\s\S])*(?:<\/p>|<\/div>|<\/td>)?)/i', "$1\n        {agent_info}", $default);
            } else {
                $default = str_replace('{customer_name}', "{customer_name}\n        {agent_info}", $default);
            }

            DB::table('invoice_templates')->where('id', $id)->update([
                'custom_content' => $custom,
                'default_content' => $default,
                'updated_at' => now()
            ]);

            Artisan::call('cache:clear');
            Artisan::call('view:clear');
            Artisan::call('optimize:clear');

            echo json_encode([
                'status' => 'success', 
                'message' => "تم إصلاح وإدراج رمز المندوب {agent_info} تلقائياً للقالب ID: {$id}!",
                'custom_content' => $custom,
                'default_content' => $default
            ]);
            exit;
        }

        if ($action === 'reset_clean_a4') {
            // Clean A4 template with correct design and {agent_info} wrapper
            $clean_a4 = '<div class="invoice-page-wrapper" style="font-family: \'SST Arabic\', \'Inter\', sans-serif; direction: rtl; padding: 20px; color: #333; max-width: 800px; margin: 0 auto; background: #fff; border: 1px solid #ddd; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.05);">
    <!-- Invoice Header -->
    <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #004684; padding-bottom: 15px; margin-bottom: 20px;">
        <div>
            <img src="{logo_source}" style="max-height: 80px; width: auto;" alt="Logo">
        </div>
        <div style="text-align: left;">
            <h2 style="color: #004684; margin: 0 0 5px 0; font-size: 24px; font-weight: 700;">{app_name}</h2>
            <p style="margin: 0; font-size: 14px; color: #666;">فاتورة مبيعات / Sales Invoice</p>
            <small style="color: #888;">{date} - {time}</small>
        </div>
    </div>

    <!-- Invoice Details Columns -->
    <div style="display: flex; justify-content: space-between; margin-bottom: 20px; font-size: 14px; line-height: 1.6;">
        <div style="width: 48%; border: 1px solid #e2e8f0; padding: 12px; border-radius: 6px; background-color: #f8fafc;">
            <h4 style="margin: 0 0 8px 0; color: #004684; border-bottom: 1px solid #e2e8f0; padding-bottom: 4px;">بيانات الفاتورة / Invoice Details</h4>
            <div><strong>رقم الفاتورة:</strong> {invoice_id}</div>
            <div><strong>الموظف:</strong> {employee_name}</div>
            <div><strong>الرقم الضريبي:</strong> {tin}</div>
        </div>
        <div style="width: 48%; border: 1px solid #e2e8f0; padding: 12px; border-radius: 6px; background-color: #f8fafc;">
            <h4 style="margin: 0 0 8px 0; color: #004684; border-bottom: 1px solid #e2e8f0; padding-bottom: 4px;">بيانات العميل / Customer Details</h4>
            <div><strong>اسم العميل:</strong> {customer_name}</div>
            <div><strong>الهاتف:</strong> {phone_number}</div>
            <div><strong>العنوان:</strong> {address}</div>
        </div>
    </div>

    <!-- Agent Referral Banner -->
    {agent_info}

    <!-- Invoice Body Items Table -->
    <table style="width: 100%; border-collapse: collapse; margin-bottom: 25px; font-size: 14px; border: 1px solid #004684;">
        <thead>
            <tr style="background-color: #004684; color: white;">
                <th style="padding: 10px; text-align: right; border: 1px solid #004684;">المادة / Item</th>
                <th style="padding: 10px; text-align: center; border: 1px solid #004684; width: 10%;">الكمية</th>
                <th style="padding: 10px; text-align: center; border: 1px solid #004684; width: 18%;">السعر مفرد</th>
                <th style="padding: 10px; text-align: center; border: 1px solid #004684; width: 15%;">الخصم</th>
                <th style="padding: 10px; text-align: center; border: 1px solid #004684; width: 22%;">المجموع</th>
            </tr>
        </thead>
        <tbody>
            {item_details}
        </tbody>
    </table>

    <!-- Bottom summary grids -->
    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-top: 15px;">
        <!-- Notes Section (60%) -->
        <div style="width: 58%; border: 1px solid #cbd5e1; border-radius: 6px; padding: 12px; min-height: 100px; background-color: #fafafa; font-size: 13px;">
            <strong style="display: block; margin-bottom: 5px; color: #004684;">ملاحظات الفاتورة:</strong>
            <div style="color: #475569;">{note}</div>
        </div>
        
        <!-- Totals Section (40%) -->
        <table class="vertical-summary-table" style="width: 38%; border-collapse: collapse; font-size: 14px; border: 1px solid #cbd5e1; background-color: #ffffff;">
            <tbody>
                <tr style="border-bottom: 1px solid #e2e8f0;">
                    <td style="padding: 8px 10px; font-weight: bold; color: #334155; text-align: right;">مجموع المواد:</td>
                    <td style="padding: 8px 10px; text-align: left; font-weight: bold; color: #002e5a;">{items_amount} د.ع</td>
                </tr>
                <tr style="border-bottom: 1px solid #e2e8f0;">
                    <td style="padding: 8px 10px; color: #475569; text-align: right;">الخصم المباشر:</td>
                    <td style="padding: 8px 10px; text-align: left; color: #475569;">{general_discount_val}</td>
                </tr>
                <tr style="border-bottom: 1px solid #e2e8f0;">
                    <td style="padding: 8px 10px; color: #475569; text-align: right;">خصم المواد:</td>
                    <td style="padding: 8px 10px; text-align: left; color: #475569;">{products_discount_val}</td>
                </tr>
                <tr style="border-bottom: 1px solid #e2e8f0; background-color: #fdf2f8;">
                    <td style="padding: 8px 10px; color: #be185d; font-weight: bold; text-align: right;">خصم المندوب:</td>
                    <td style="padding: 8px 10px; text-align: left; font-weight: bold; color: #be185d;">{agent_discount_val}</td>
                </tr>
                <tr style="border-bottom: 2px double #004684; background-color: #f0fdf4;">
                    <td style="padding: 8px 10px; font-weight: bold; color: #166534; text-align: right;">مجموع الخصم:</td>
                    <td style="padding: 8px 10px; text-align: left; font-weight: bold; color: #166534;">{final_discount_val}</td>
                </tr>
                <tr style="border-bottom: 1px solid #cbd5e1; background-color: #f8fafc;">
                    <td style="padding: 8px 10px; color: #475569; text-align: right;">التوصيل:</td>
                    <td style="padding: 8px 10px; text-align: left; color: #475569;">{shipment_amount}</td>
                </tr>
                <tr style="border-bottom: 1px solid #cbd5e1;">
                    <td style="padding: 8px 10px; color: #475569; text-align: right;">الضريبة المضافة:</td>
                    <td style="padding: 8px 10px; text-align: left; color: #475569;">{tax}</td>
                </tr>
                <tr style="border-bottom: 1px solid #cbd5e1; background-color: #f0f7ff;">
                    <td style="padding: 10px 10px; font-weight: bold; color: #004684; font-size: 16px; text-align: right;">المبلغ الكلي:</td>
                    <td style="padding: 10px 10px; text-align: left; font-weight: bold; color: #004684; font-size: 16px;">{total} د.ع</td>
                </tr>
                <tr style="border-bottom: 1px solid #e2e8f0;">
                    <td style="padding: 8px 10px; color: #1e293b; text-align: right;">المدفوع:</td>
                    <td style="padding: 8px 10px; text-align: left; font-weight: bold; color: #1e293b;">{paid_amount} د.ع</td>
                </tr>
                <tr style="background-color: #fef2f2;">
                    <td style="padding: 8px 10px; font-weight: bold; color: #991b1b; text-align: right;">المتبقي (الديون):</td>
                    <td style="padding: 8px 10px; text-align: left; font-weight: bold; color: #991b1b;">{due_amount} د.ع</td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- Payments detail rows -->
    <table style="width: 100%; margin-top: 15px; font-size: 12px; color: #666; border-top: 1px dashed #cbd5e1; padding-top: 10px;">
        <tbody>
            <tr><td>{payment_details}</td></tr>
        </tbody>
    </table>

    <!-- Barcode / QR Section -->
    <div style="margin-top: 30px; text-align: center; border-top: 1px solid #e2e8f0; padding-top: 15px;">
        <div style="margin-bottom: 10px;">{barcode}</div>
        <div style="font-size: 12px; color: #94a3b8;">شكرًا لتعاملكم معنا / Thank you for your business</div>
    </div>
</div>';

            DB::table('invoice_templates')->where('id', $id)->update([
                'custom_content' => $clean_a4,
                'default_content' => $clean_a4,
                'invoice_size' => 'large',
                'updated_at' => now()
            ]);

            Artisan::call('cache:clear');
            Artisan::call('view:clear');
            Artisan::call('optimize:clear');

            echo json_encode([
                'status' => 'success', 
                'message' => "تم إعادة تعيين القالب ID: {$id} إلى تصميم A4 الحديث والفاخر المتوافق مع المندوبين!",
                'custom_content' => $clean_a4,
                'default_content' => $clean_a4
            ]);
            exit;
        }

    } catch (\Exception $e) {
        echo json_encode(['status' => 'error', 'message' => 'حدث خطأ: ' . $e->getMessage()]);
        exit;
    }
}

// Fetch all templates for display
try {
    $templates = DB::table('invoice_templates')->get();
} catch (\Exception $e) {
    die("<div style='padding: 20px; color: red; background: #fee2e2; border-radius: 8px; font-family: sans-serif; direction: rtl;'><h2>خطأ في الاتصال بقاعدة البيانات:</h2><p>{$e->getMessage()}</p></div>");
}

?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>مدير قوالب الفواتير ومفتش قاعدة البيانات | East-Tek</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&family=Outfit:wght@400;600;800&family=Noto+Kufi+Arabic:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-gradient: linear-gradient(135deg, #0f172a 0%, #1e1b4b 100%);
            --card-bg: rgba(30, 41, 59, 0.7);
            --card-border: rgba(255, 255, 255, 0.08);
            --text-primary: #f8fafc;
            --text-secondary: #94a3b8;
            --accent-blue: #3b82f6;
            --accent-green: #10b981;
            --accent-purple: #8b5cf6;
            --accent-red: #ef4444;
            --font-arabic: 'Noto Kufi Arabic', 'Inter', sans-serif;
        }

        * {
            box-sizing: border-box;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        body {
            margin: 0;
            padding: 0;
            background: var(--bg-gradient);
            color: var(--text-primary);
            font-family: var(--font-arabic);
            min-height: 100vh;
            padding-bottom: 50px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            padding-bottom: 20px;
        }

        h1 {
            font-family: 'Outfit', var(--font-arabic);
            font-size: 28px;
            font-weight: 800;
            background: linear-gradient(to left, #60a5fa, #c084fc);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin: 0;
        }

        .subtitle {
            color: var(--text-secondary);
            font-size: 14px;
            margin-top: 5px;
        }

        .warning-banner {
            background: linear-gradient(90deg, rgba(239, 68, 68, 0.15) 0%, rgba(245, 158, 11, 0.15) 100%);
            border: 1px solid rgba(239, 68, 68, 0.3);
            border-radius: 12px;
            padding: 15px 20px;
            margin-bottom: 30px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 15px;
            color: #fca5a5;
        }

        .warning-icon {
            font-size: 24px;
        }

        .grid {
            display: flex;
            flex-direction: column;
            gap: 25px;
        }

        .card {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 16px;
            padding: 25px;
            backdrop-filter: blur(16px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.25);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            padding-bottom: 15px;
            margin-bottom: 20px;
        }

        .card-title-wrap {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .badge {
            font-size: 12px;
            padding: 4px 8px;
            border-radius: 20px;
            font-weight: bold;
        }

        .badge-sales { background: rgba(59, 130, 246, 0.2); color: #93c5fd; border: 1px solid rgba(59, 130, 246, 0.3); }
        .badge-purchase { background: rgba(168, 85, 247, 0.2); color: #c084fc; border: 1px solid rgba(168, 85, 247, 0.3); }
        .badge-default { background: rgba(16, 185, 129, 0.2); color: #6ee7b7; border: 1px solid rgba(16, 185, 129, 0.3); }
        .badge-size { background: rgba(245, 158, 11, 0.2); color: #fde047; border: 1px solid rgba(245, 158, 11, 0.3); }

        .template-title {
            font-size: 18px;
            font-weight: 700;
            color: var(--text-primary);
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-size: 13px;
            color: var(--text-secondary);
            font-weight: 600;
        }

        input[type="text"], select, textarea {
            width: 100%;
            background: rgba(15, 23, 42, 0.6);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 8px;
            color: var(--text-primary);
            padding: 12px;
            font-family: inherit;
            font-size: 14px;
        }

        input[type="text"]:focus, select:focus, textarea:focus {
            outline: none;
            border-color: var(--accent-blue);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.2);
        }

        textarea {
            font-family: 'Courier New', Courier, monospace;
            font-size: 12px;
            line-height: 1.5;
            min-height: 250px;
            direction: ltr;
            text-align: left;
            resize: vertical;
        }

        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 15px;
        }

        .btn {
            font-family: var(--font-arabic);
            font-size: 13px;
            font-weight: 600;
            padding: 10px 18px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: white;
        }

        .btn-save { background: var(--accent-blue); }
        .btn-save:hover { background: #2563eb; transform: translateY(-1px); }

        .btn-fix { background: var(--accent-green); }
        .btn-fix:hover { background: #059669; transform: translateY(-1px); }

        .btn-reset-a4 { background: var(--accent-purple); }
        .btn-reset-a4:hover { background: #7c3aed; transform: translateY(-1px); }

        .btn-sql { background: rgba(255, 255, 255, 0.1); border: 1px solid rgba(255, 255, 255, 0.15); color: var(--text-primary); }
        .btn-sql:hover { background: rgba(255, 255, 255, 0.15); }

        /* Notification Toast */
        .toast {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: #1e293b;
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: white;
            padding: 16px 24px;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.3);
            display: none;
            z-index: 9999;
            direction: rtl;
            font-size: 14px;
            font-weight: 600;
        }

        /* SQL View modal styles */
        .modal {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(15, 23, 42, 0.85);
            backdrop-filter: blur(8px);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 10000;
            padding: 20px;
        }

        .modal-content {
            background: #1e293b;
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: 16px;
            max-width: 800px;
            width: 100%;
            max-height: 80vh;
            overflow-y: auto;
            padding: 30px;
            box-shadow: 0 20px 50px rgba(0,0,0,0.5);
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            padding-bottom: 15px;
            margin-bottom: 20px;
        }

        .modal-close {
            background: none;
            border: none;
            color: var(--text-secondary);
            font-size: 24px;
            cursor: pointer;
        }

        .modal-close:hover { color: var(--text-primary); }

        pre {
            background: #0f172a;
            padding: 15px;
            border-radius: 8px;
            color: #60a5fa;
            font-family: 'Courier New', Courier, monospace;
            font-size: 12px;
            overflow-x: auto;
            direction: ltr;
            text-align: left;
            white-space: pre-wrap;
            border: 1px solid rgba(255, 255, 255, 0.05);
        }

        /* Custom scrollbar */
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: rgba(0, 0, 0, 0.1); }
        ::-webkit-scrollbar-thumb { background: rgba(255, 255, 255, 0.1); border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: rgba(255, 255, 255, 0.2); }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <div>
                <h1>لوحة إدارة ومعاينة قوالب الفواتير</h1>
                <div class="subtitle">تعديل قوالب الفاتورة وقاعدة البيانات الخاصة بالـ POS لحل مشكلة المندوبين</div>
            </div>
            <div>
                <a href="/" style="color: var(--accent-blue); font-size: 13px; text-decoration: none; font-weight: 600;">العودة للموقع الرئيسي &larr;</a>
            </div>
        </header>

        <div class="warning-banner">
            <span class="warning-icon">⚠️</span>
            <div>
                <strong>تنبيه أمني هام جداً:</strong> هذا الملف يتيح تعديل وتحديث قوالب الفواتير مباشرة في قاعدة البيانات. يرجى <strong>حذف هذا الملف (view_templates.php)</strong> فوراً بعد الانتهاء من العمل لحماية موقعك وقاعدة بياناتك من أي وصول غير مصرح به!
            </div>
        </div>

        <div class="grid">
            <?php foreach ($templates as $t): ?>
                <div class="card" id="template-card-<?php echo $t->id; ?>">
                    <div class="card-header">
                        <div class="card-title-wrap">
                            <span class="template-title"><?php echo htmlspecialchars($t->template_title); ?> (ID: <?php echo $t->id; ?>)</span>
                            <span class="badge badge-<?php echo ($t->template_type === 'sales') ? 'sales' : 'purchase'; ?>">
                                <?php echo ($t->template_type === 'sales') ? 'مبيعات' : 'مشتريات'; ?>
                            </span>
                            <span class="badge badge-size">حجم: <?php echo htmlspecialchars($t->invoice_size); ?></span>
                            <?php if ($t->is_default_template == 1): ?>
                                <span class="badge badge-default">افتراضي</span>
                            <?php endif; ?>
                        </div>
                        <div style="font-size: 12px; color: var(--text-secondary)">
                            آخر تحديث: <?php echo $t->updated_at ?? 'غير محدد'; ?>
                        </div>
                    </div>

                    <form class="template-form" data-id="<?php echo $t->id; ?>">
                        <input type="hidden" name="id" value="<?php echo $t->id; ?>">
                        <input type="hidden" name="action" value="save">

                        <div style="display: flex; gap: 15px; margin-bottom: 20px;">
                            <div style="flex: 2;">
                                <label>عنوان القالب</label>
                                <input type="text" name="template_title" value="<?php echo htmlspecialchars($t->template_title); ?>">
                            </div>
                            <div style="flex: 1;">
                                <label>نوع الحجم</label>
                                <select name="invoice_size">
                                    <option value="large" <?php if ($t->invoice_size === 'large') echo 'selected'; ?>>Large (A4 / 95mm)</option>
                                    <option value="thermal" <?php if ($t->invoice_size === 'thermal') echo 'selected'; ?>>Thermal (80mm)</option>
                                    <option value="small" <?php if ($t->invoice_size === 'small') echo 'selected'; ?>>Small (70mm)</option>
                                </select>
                            </div>
                            <div style="flex: 1;">
                                <label>قالب افتراضي</label>
                                <select name="is_default_template">
                                    <option value="1" <?php if ($t->is_default_template == 1) echo 'selected'; ?>>نعم</option>
                                    <option value="0" <?php if ($t->is_default_template == 0) echo 'selected'; ?>>لا</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>المحتوى المخصص (Custom Content) - وهو المعروض حالياً في الفاتورة المطبوعة</label>
                            <textarea name="custom_content" id="custom-content-<?php echo $t->id; ?>"><?php echo htmlspecialchars($t->custom_content); ?></textarea>
                        </div>

                        <div class="form-group">
                            <label>المحتوى الافتراضي (Default Content)</label>
                            <textarea name="default_content" id="default-content-<?php echo $t->id; ?>"><?php echo htmlspecialchars($t->default_content); ?></textarea>
                        </div>

                        <div class="actions">
                            <button type="submit" class="btn btn-save">
                                <span>💾</span> حفظ التعديلات وقوالب الكاش
                            </button>
                            
                            <button type="button" class="btn btn-fix" onclick="autoFixTemplate(<?php echo $t->id; ?>)">
                                <span>⚡</span> إصلاح وإدراج {agent_info} تلقائياً
                            </button>

                            <?php if ($t->template_type === 'sales' && $t->invoice_size === 'large'): ?>
                                <button type="button" class="btn btn-reset-a4" onclick="resetToCleanA4(<?php echo $t->id; ?>)">
                                    <span>📄</span> تعيين وتفعيل تصميم A4 الحديث
                                </button>
                            <?php endif; ?>

                            <button type="button" class="btn btn-sql" onclick="showSQL(<?php echo $t->id; ?>)">
                                <span>💻</span> استخراج SQL لهذه الفاتورة
                            </button>
                        </div>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- SQL View Modal -->
    <div class="modal" id="sqlModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modalTitle" style="margin: 0; font-family: var(--font-arabic);">أمر SQL لتحديث قالب الفاتورة</h3>
                <button class="modal-close" onclick="closeModal()">&times;</button>
            </div>
            <div style="margin-bottom: 15px; font-size: 13px; color: var(--text-secondary);"> يمكنك نسخ هذا الأمر وتشغيله مباشرة في phpMyAdmin (علامة التبويب SQL) لتحديث القالب يدوياً في قاعدة البيانات على خادم الاستضافة:</div>
            <pre id="sqlText"></pre>
            <div style="text-align: left; margin-top: 15px;">
                <button class="btn btn-save" onclick="copySQLText()">نسخ الأمر</button>
            </div>
        </div>
    </div>

    <!-- Toast message -->
    <div class="toast" id="toastMessage"></div>

    <script>
        function showToast(message, isError = false) {
            const toast = document.getElementById('toastMessage');
            toast.textContent = message;
            toast.style.background = isError ? '#ef4444' : '#10b981';
            toast.style.display = 'block';
            setTimeout(() => {
                toast.style.display = 'none';
            }, 4000);
        }

        // Handle AJAX save form submissions
        document.querySelectorAll('.template-form').forEach(form => {
            form.addEventListener('submit', function(e) {
                e.preventDefault();
                const id = this.getAttribute('data-id');
                const formData = new FormData(this);
                
                fetch(window.location.href, {
                    method: 'POST',
                    body: formData
                })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        showToast(data.message);
                    } else {
                        showToast(data.message, true);
                    }
                })
                .catch(err => {
                    showToast('فشل في حفظ البيانات: ' + err.message, true);
                });
            });
        });

        // Trigger AutoFix action
        function autoFixTemplate(id) {
            if (!confirm('هل أنت متأكد من رغبتك في إدراج رمز {agent_info} تلقائياً؟ سيتم البحث عن أنسب مكان في القالب لإدراجه.')) return;
            
            const formData = new FormData();
            formData.append('action', 'autofix');
            formData.append('id', id);

            fetch(window.location.href, {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    showToast(data.message);
                    document.getElementById('custom-content-' + id).value = data.custom_content;
                    document.getElementById('default-content-' + id).value = data.default_content;
                } else {
                    showToast(data.message, true);
                }
            })
            .catch(err => {
                showToast('فشل في إصلاح القالب: ' + err.message, true);
            });
        }

        // Reset to clean A4 layout template
        function resetToCleanA4(id) {
            if (!confirm('تحذير: هذا الخيار سيقوم باستبدال محتوى القالب الحالي بالكامل بتصميم A4 حديث ومنظم، يدعم بالكامل إظهار المندوب بخصمه بشكل نظيف وبدون أي تداخل في السطور. هل تود الاستمرار؟')) return;
            
            const formData = new FormData();
            formData.append('action', 'reset_clean_a4');
            formData.append('id', id);

            fetch(window.location.href, {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    showToast(data.message);
                    document.getElementById('custom-content-' + id).value = data.custom_content;
                    document.getElementById('default-content-' + id).value = data.default_content;
                } else {
                    showToast(data.message, true);
                }
            })
            .catch(err => {
                showToast('فشل في تعيين قالب A4: ' + err.message, true);
            });
        }

        // Generate and show SQL queries in modal
        function showSQL(id) {
            const customVal = document.getElementById('custom-content-' + id).value;
            const defaultVal = document.getElementById('default-content-' + id).value;
            const titleVal = document.querySelector(`#template-card-${id} input[name="template_title"]`).value;
            
            // Clean values for SQL safety
            function escapeSql(str) {
                return str.replace(/\\/g, '\\\\').replace(/'/g, "\\'");
            }
            
            const escapedCustom = escapeSql(customVal);
            const escapedDefault = escapeSql(defaultVal);
            const escapedTitle = escapeSql(titleVal);
            
            const sql = `UPDATE \`invoice_templates\` \nSET \`template_title\` = '${escapedTitle}', \n    \`custom_content\` = '${escapedCustom}', \n    \`default_content\` = '${escapedDefault}', \n    \`updated_at\` = NOW() \nWHERE \`id\` = ${id};`;
            
            document.getElementById('sqlText').textContent = sql;
            document.getElementById('modalTitle').textContent = `أمر SQL للقالب: ${titleVal} (ID: ${id})`;
            document.getElementById('sqlModal').style.display = 'flex';
        }

        function closeModal() {
            document.getElementById('sqlModal').style.display = 'none';
        }

        function copySQLText() {
            const sqlText = document.getElementById('sqlText').textContent;
            navigator.clipboard.writeText(sqlText).then(() => {
                showToast('تم نسخ كود SQL إلى الحافظة بنجاح!');
            }).catch(err => {
                showToast('فشل في النسخ: ' + err, true);
            });
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('sqlModal');
            if (event.target == modal) {
                closeModal();
            }
        }
    </script>
</body>
</html>
