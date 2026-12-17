<?php

use App\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Artisan;
use App\Http\Controllers\Auth\LoginController;

Route::get('clear-all-cache', function () {
    foreach (['cache:clear', 'view:clear', 'config:clear', 'route:clear', 'optimize:clear'] as $cmd) {
        try {
            \Illuminate\Support\Facades\Artisan::call($cmd);
        } catch (\Exception $e) {
            // ignore
        }
    }
    return "All caches cleared successfully!";
});

Route::get('api/barcode-generate', function (\Illuminate\Http\Request $request) {
    $text = $request->query('text', 'Draft');
    $barcode = '<img src="data:image/png;base64,' . (string)((new \Milon\Barcode\DNS1D)->getBarcodePNG($text, "C39")) . '" alt="barcode" style="width: 50mm; height: 10mm;" />';
    return response()->json(['barcode' => $barcode]);
});


















Route::get('debug-invoice/{orderId?}', function ($orderId = null) {
    $query = \App\Models\Order::join('payments', 'payments.order_id', '=', 'orders.id')
        ->join('payment_types', 'payment_types.id', '=', 'payments.payment_method')
        ->join('users', 'users.id', '=', 'orders.created_by')
        ->join('branches', 'branches.id', '=', 'orders.branch_id')
        ->leftJoin('customers', 'customers.id', '=', 'orders.customer_id')
        ->where('orders.type', 'customer')
        ->where('orders.status', 'done')
        ->select(
            'orders.id',
            'orders.invoice_id',
            'orders.due_amount',
            'orders.customer_id',
            'customers.first_name',
            'customers.last_name',
            'customers.phone_number',
            'customers.address'
        );

    if ($orderId) {
        $order = $query->where('orders.id', $orderId)->first();
    } else {
        $order = $query->orderBy('orders.id', 'desc')->first();
    }

    if (!$order) {
        return response()->json(['error' => 'No order found']);
    }

    return response()->json([
        'order_id'     => $order->id,
        'invoice_id'   => $order->invoice_id,
        'customer_id'  => $order->customer_id,
        'customer_name'=> trim($order->first_name . ' ' . $order->last_name),
        'phone_number' => $order->phone_number ?? '(EMPTY - no phone stored)',
        'address'      => $order->address      ?? '(EMPTY - no address stored)',
        'due_amount'   => $order->due_amount,
        'note'         => 'DELETE this route after debugging!',
    ]);
});

Route::get('fix-invoice', function () {
    // Global Logo Override (Overwrite default files)
    $logoBase = public_path('uploads/logo/');
    $newLogoName = 'logo_technologya.png';
    $newLogoPath = $logoBase . $newLogoName;

    if (file_exists($newLogoPath)) {
        $logoContent = file_get_contents($newLogoPath);
        $targets = ['default-logo.png', 'invoice.jpg', 'logo_40205117.png'];
        foreach ($targets as $target) {
            file_put_contents($logoBase . $target, $logoContent);
        }
    }

    \App\Models\Setting::where('setting_name', 'invoiceLogo')->update(['setting_value' => $newLogoName]);
    \App\Models\Setting::where('setting_name', 'purchase_invoiceLogo')->update(['setting_value' => $newLogoName]);
    \App\Models\Setting::where('setting_name', 'app_logo')->update(['setting_value' => $newLogoName]);

    // Update templates using the template file
    $templatePath = base_path('large_invoice_template_modified.html');
    if (file_exists($templatePath)) {
        $html = file_get_contents($templatePath);
        // Update template 5
        \App\Models\InvoiceTemplate::where('id', 5)->update(['custom_content' => $html]);
        // Update template 6
        \App\Models\InvoiceTemplate::where('id', 6)->update(['custom_content' => $html]);
    }
    
    foreach (['cache:clear', 'view:clear', 'config:clear', 'route:clear', 'optimize:clear'] as $cmd) {
        try { \Illuminate\Support\Facades\Artisan::call($cmd); } catch (\Exception $e) {}
    }

    return "<h2>A4 Template Design Finalized & Global Logo Overwritten</h2> 
            <hr>
            <h3 style='color:green'>تم استبدال اللوجو في جميع ملفات النظام وتحديث الإعدادات بنجاح.</h3>
            <p>يرجى الضغط على <b>Ctrl + F5</b> في صفحة المبيعات للتأكد.</p>";
});

Route::get('apply-patches', function () {
    $fillers = '<tr>
        <td style="height: 35px;">&nbsp;</td>
        <td>&nbsp;</td>
        <td>&nbsp;</td>
        <td>&nbsp;</td>
        <td>&nbsp;</td>
    </tr>';
    $fillers = str_repeat($fillers, 4);

    $css = '
<style>
    @page { size: A4; margin: 0; }
    .a4-page { width: 210mm; min-height: 297mm; padding: 10mm; margin: 0 auto; font-family: "Arial", sans-serif; direction: rtl; color: #002e5a; box-sizing: border-box; background: white; position: relative; }
    
    .header-section { display: flex; justify-content: space-between; align-items: center; border-bottom: 4px solid #002e5a; padding-bottom: 10px; margin-bottom: 15px; }
    .logo-img { max-width: 60mm; height: auto; }
    .header-text { text-align: left; }
    .header-text h1 { margin: 0; font-size: 22px; color: #002e5a; font-weight: bold; }
    
    .info-grid { width: 100%; margin-bottom: 15px; font-size: 13px; border-bottom: 2px solid #002e5a; padding-bottom: 10px; border-collapse: collapse; }
    .info-grid td { padding: 4px; width: 33.33%; border: 0 !important; }
        .items-table {
            width: 100%;
            border-collapse: collapse !important;
            margin-top: 15px;
            table-layout: fixed !important;
            border: 2px solid #004684 !important;
        }
        .items-table th {
            background-color: #004684 !important;
            color: white !important;
            border: 2px solid #004684 !important;
            padding: 10px 5px !important;
            font-size: 14px;
        }
        .items-table td {
            border: 1px solid #004684 !important;
            padding: 8px 5px !important;
            text-align: center;
            font-size: 13px;
            height: 40px;
            empty-cells: show !important;
            -webkit-print-color-adjust: exact;
        }
        .items-table tr td { background-color: #ffffff !important; }
        .items-table tr:nth-child(even) td { background-color: #f2f7fb !important; }
        .items-table td:nth-child(even) { background-color: #e8f4fd !important; }
        .items-table tr:nth-child(even) td:nth-child(even) { background-color: #d8eafa !important; }
        .items-table th:nth-child(1), .items-table td:nth-child(1) { width: 45%; text-align: right !important; padding-right: 15px !important; }
        .items-table th:nth-child(2), .items-table td:nth-child(2) { width: 10%; }
        .items-table th:nth-child(3), .items-table td:nth-child(3) { width: 15%; }
        .items-table th:nth-child(4), .items-table td:nth-child(4) { width: 10%; }
        .items-table th:nth-child(5), .items-table td:nth-child(5) { width: 20%; }
        
    .summary-container { width: 100%; margin-top: 20px; }
    .summary-table { width: 40% !important; float: left; border-collapse: collapse; border-top: 2px solid #002e5a; }
    .summary-table td { padding: 6px; font-weight: bold; font-size: 14px; border-bottom: 1px solid #ddd; }
    .summary-label { text-align: right; color: #002e5a; background-color: #f9f9f9 !important; -webkit-print-color-adjust: exact; width: 55%; }
    .summary-value { text-align: left; width: 45%; }
 
    .footer { text-align: center; position: absolute; bottom: 10mm; left: 10mm; right: 10mm; font-size: 14px; line-height: 1.5; color: #002e5a; border-top: 2px solid #002e5a; padding-top: 15px; font-weight: normal; }
</style>
';

    $htmlSales = '<div class="a4-page">' . $css . '
</head>
<body dir="rtl">
    <div style="text-align: right; margin-bottom: 20px;">
        <img src="{logo_source}" style="width: 90mm; height: auto;" alt="Logo">
    </div>

    <div class="info-grid-container" style="margin-bottom: 20px;">
        <table class="info-grid">
            <tr>
                <td style="width: 33%;"><strong>بائع بواسطة:</strong> {sales_person}</td>
                <td style="width: 33%;"><strong>التاريخ:</strong> {date}</td>
                <td style="width: 33%;"><strong>الوقت:</strong> {time}</td>
            </tr>
            <tr>
                <td colspan="3"><strong>اسم العميل:</strong> <span style="font-size: 18px; font-weight: bold;">{customer_name}</span></td>
            </tr>
            <tr>
                <td style="width: 50%;"><strong>هاتف:</strong> {phone_number}</td>
                <td colspan="2"><strong>العنوان:</strong> {address}</td>
            </tr>
        </table>
    </div>

    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 45%; background-color: #004684 !important;">المنتج</th>
                <th style="width: 10%; background-color: #003366 !important;">الكمية</th>
                <th style="width: 15%; background-color: #004684 !important;">السعر</th>
                <th style="width: 10%; background-color: #003366 !important;">الخصم</th>
                <th style="width: 20%; background-color: #004684 !important;">الإجمالي</th>
            </tr>
        </thead>
        <tbody>
            {item_details}
            ' . $fillers . '
        </tbody>
    </table>

    <div class="summary-container">
        <table class="summary-table">
            <tr>
                <td class="summary-label">المبلغ الكلي:</td>
                <td class="summary-value">{items_amount} د.ع</td>
            </tr>
            <tr>
                <td class="summary-label">الخصم:</td>
                <td class="summary-value">{all_discount} د.ع</td>
            </tr>
            <tr>
                <td class="summary-label">مبلغ الفاتورة:</td>
                <td class="summary-value">{total} د.ع</td>
            </tr>
            <tr>
                <td class="summary-label">المدفوع:</td>
                <td class="summary-value">{paid_amount} د.ع</td>
            </tr>
            <tr style="color: red !important;">
                <td class="summary-label" style="color: red !important;">المتبقي:</td>
                <td class="summary-value" style="color: red !important;">{due_amount} د.ع</td>
            </tr>
        </table>
        <div style="clear: both;"></div>
    </div>

    <div class="footer">
        <p style="margin: 10px 0;">Email: info@east-tek.com | Web: east-tek.com | Tel: 0774 000 0544 / 0784 000 0544</p>
        <p style="margin: 10px 0;">Main Office: Baghdad - Karada | Main Showroom: Baghdad - Mansour</p>
    </div>
</div>';

    $htmlReceiving = '<div class="a4-page">' . $css . '
</head>
<body dir="rtl">
    <div style="text-align: right; margin-bottom: 20px;">
        <img src="{logo_source}" style="width: 90mm; height: auto;" alt="Logo">
    </div>

    <div class="info-grid-container" style="margin-bottom: 20px;">
        <table class="info-grid">
            <tr>
                <td style="width: 33%;"><strong>مستلم بواسطة:</strong> {sales_person}</td>
                <td style="width: 33%;"><strong>التاريخ:</strong> {date}</td>
                <td style="width: 33%;"><strong>الوقت:</strong> {time}</td>
            </tr>
            <tr>
                <td colspan="3"><strong>اسم المورد:</strong> <span style="font-size: 18px; font-weight: bold;">{supplier_name}</span></td>
            </tr>
            <tr>
                <td style="width: 50%;"><strong>هاتف:</strong> {phone_number}</td>
                <td colspan="2"><strong>العنوان:</strong> {address}</td>
            </tr>
        </table>
    </div>

    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 45%; background-color: #004684 !important;">المنتج</th>
                <th style="width: 10%; background-color: #003366 !important;">الكمية</th>
                <th style="width: 15%; background-color: #004684 !important;">السعر</th>
                <th style="width: 10%; background-color: #003366 !important;">الخصم</th>
                <th style="width: 20%; background-color: #004684 !important;">الإجمالي</th>
            </tr>
        </thead>
        <tbody>
            {item_details}
            ' . $fillers . '
        </tbody>
    </table>

    <div class="summary-container">
        <table class="summary-table">
            <tr>
                <td class="summary-label">المبلغ الكلي:</td>
                <td class="summary-value">{items_amount} د.ع</td>
            </tr>
            <tr>
                <td class="summary-label">الخصم:</td>
                <td class="summary-value">{all_discount} د.ع</td>
            </tr>
            <tr>
                <td class="summary-label">مبلغ الفاتورة:</td>
                <td class="summary-value">{total} د.ع</td>
            </tr>
            <tr>
                <td class="summary-label">المدفوع:</td>
                <td class="summary-value">{paid_amount} د.ع</td>
            </tr>
            <tr style="color: red !important;">
                <td class="summary-label" style="color: red !important;">المتبقي:</td>
                <td class="summary-value" style="color: red !important;">{due_amount} د.ع</td>
            </tr>
        </table>
        <div style="clear: both;"></div>
    </div>

    <div class="footer">
        <p style="margin: 10px 0;">Email: info@east-tek.com | Web: east-tek.com | Tel: 0774 000 0544 / 0784 000 0544</p>
        <p style="margin: 10px 0;">Main Office: Baghdad - Karada | Main Showroom: Baghdad - Mansour</p>
    </div>
</div>';

    $updatedSales = \App\Models\InvoiceTemplate::where('template_type', 'sales')->update(['custom_content' => $htmlSales]);
    $updatedReceiving = \App\Models\InvoiceTemplate::where('template_type', 'receiving')->update(['custom_content' => $htmlReceiving]);

    foreach (['cache:clear', 'view:clear', 'config:clear', 'route:clear', 'optimize:clear'] as $cmd) {
        try { \Illuminate\Support\Facades\Artisan::call($cmd); } catch (\Exception $e) {}
    }

    return "<h2>Templates Updated to Vertical Layout</h2>
            <hr>
            <p>Sales Templates Updated: " . $updatedSales . "</p>
            <p>Receiving (Purchase) Templates Updated: " . $updatedReceiving . "</p>
            <p style='color:green; font-weight:bold;'>تم تحديث قوالب المبيعات والمشتريات بالهيكل الرأسي الجديد بنجاح!</p>";
});

Route::group([], function () {
    require_once(__DIR__ . '/additional/additional.php');
    require_once(__DIR__ . '/language/language.php');
    require_once(__DIR__ . '/auth/auth.php');
});
Route::group(['middleware' => ['auth']], function () {

    require_once(__DIR__ . '/dashboard/dashboard.php');
    require_once(__DIR__ . '/navigation/navigation.php');
    require_once(__DIR__ . '/contact/contact.php');
    require_once(__DIR__ . '/product/product.php');
    require_once(__DIR__ . '/sales_purchase/sales_purchase.php');
    require_once(__DIR__ . '/report/reportRoutes.php');
    require_once(__DIR__ . '/report/exportAllReport.php');
    require_once(__DIR__ . '/setting/setting.php');
    require_once(__DIR__ . '/todo/todo.php');

    //logout
    Route::get('/logout', [LoginController::class, 'logout']);

    //Clear language cache
    Route::get('/clear-language-cache', function () {
        Artisan::call('cache:clear');
    });
});

//Storage link
Route::get('storage-link', function () {
    Artisan::call('storage:link');
});