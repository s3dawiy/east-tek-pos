<?php

namespace App\Http\Controllers\API;

use App\Http\Traits\InvoiceTemplateTrait;
use App\Models\InvoiceTemplate;
use App\Models\Setting;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\DB;
use App\Models\Order;
use App\Models\OrderItems;
use App\Libraries\AllSettingFormat;

class InvoiceTemplateController extends Controller
{
    use InvoiceTemplateTrait;

    // v40-final: reliable summary computation
    private function calcSummary($orderId)
    {
        $itemsTotal = (float) OrderItems::where('order_id', $orderId)
            ->where('type', '!=', 'shipment')
            ->where('type', '!=', 'discount')
            ->sum(DB::raw('price * quantity'));

        if ($itemsTotal <= 0) {
            $order = Order::find($orderId);
            if ($order) $itemsTotal = (float) $order->total;
        }

        $order = Order::find($orderId);
        if ($order) {
            $total = (float)$order->total;
            $due = (float)$order->due_amount;
            $paid = $total - $due;
            return [$itemsTotal, $paid, $due];
        }

        $actualPaid    = (float) DB::table('payments')->where('order_id', $orderId)->sum('paid');
        $calculatedDue = max(0, $itemsTotal - $actualPaid);

        return [$itemsTotal, $actualPaid, $calculatedDue];
    }

    private function injectSummary($template, $total, $paid, $due)
    {
        $fmt  = new AllSettingFormat;
        $tTxt = $fmt->thousandSep($total);
        $pTxt = $fmt->thousandSep($paid);
        $dTxt = $fmt->thousandSep($due);

        $map = [
            '{total}' => $tTxt, '{total_amount}' => $tTxt,
            '{final_total}' => $tTxt, '{sub_total}' => $tTxt,
            '{paid_amount}' => $pTxt,
            '{due_amount}' => $dTxt, '{rest_amount}' => $dTxt, '##FE_DUE##' => $dTxt,
        ];
        $template = str_replace(array_keys($map), array_values($map), $template);

        // Fallback: استبدال مباشر في أول 3 خلايا summary-value فقط إذا لم يكن القالب يحتوي على الحقول الجديدة المخصصة للـ 5 قيم
        if (strpos($template, 'vertical-summary-table') === false && strpos($template, '{items_amount}') === false) {
            $fills = [
                '<span style="color:#002e5a;font-weight:700">' . $tTxt . ' د.ع</span>',
                '<span style="color:#002e5a;font-weight:700">' . $pTxt . ' د.ع</span>',
                '<span style="color:#c00;font-weight:700">' . $dTxt . ' د.ع</span>',
            ];
            $i = 0;
            $template = preg_replace_callback(
                '/<td[^>]*class=["\']summary-value["\'][^>]*>.*?<\/td>/isu',
                function ($m) use (&$i, $fills) {
                    if ($i < count($fills)) {
                        $r = preg_replace('/>.*?<\/td>/isu', '>' . $fills[$i] . '</td>', $m[0], 1);
                        $i++;
                        return $r;
                    }
                    return $m[0];
                },
                $template
            );
        }
        return $template;
    }

    public function index(Request $request)
    {
        return ['datarows' => InvoiceTemplate::getInvoiceTemplate($request), 'count' => InvoiceTemplate::countData()];
    }

    public function getAllInvoiceTemplate()
    {
        return ['invoice_template' => InvoiceTemplate::allData(), 'offline_mode' => Setting::getOneSetting('offline_mode')->setting_value];
    }

    public function store(Request $request)
    {
        $this->validate($request, ['title' => 'required', 'template_type' => 'required']);
        if ($request->input('is_default_template') == 1)
            InvoiceTemplate::updateDefaultInvoiceTemplate($request->input('template_type'));
        InvoiceTemplate::query()->create([
            'template_title' => $request->input('title'), 'template_type' => $request->input('template_type'),
            'is_default_template' => $request->input('is_default_template'), 'invoice_size' => $request->input('invoice_size'),
            'custom_content' => $request->input('content'),
        ]);
    }

    public function show($id)
    {
        $t = InvoiceTemplate::getOne($id);
        $c = $t->custom_content != '' ? $t->custom_content : $t->default_content;
        return ['content' => $c, 'is_default' => $t->is_default_template, 'invoice_size' => $t->invoice_size];
    }

    public function getInvoiceEditData($id)
    {
        $t = InvoiceTemplate::getOne($id);
        return [
            'template_title' => $t->template_title, 'template_type' => $t->template_type,
            'is_default_template' => $t->is_default_template, 'invoice_size' => $t->invoice_size,
            'content' => $t->custom_content != '' ? $t->custom_content : $t->default_content,
            'isReStoreShow' => $t->custom_content != '',
        ];
    }

    public function update(Request $request, $id)
    {
        $this->validate($request, ['title' => 'required', 'template_type' => 'required', 'invoice_size' => 'required']);
        if ($request->input('is_default_template') == 1)
            InvoiceTemplate::updateDefaultInvoiceTemplate($request->input('template_type'));
        $ok = InvoiceTemplate::updateData($id, [
            'template_title' => $request->input('title'), 'template_type' => $request->input('template_type'),
            'invoice_size' => $request->input('invoice_size'), 'is_default_template' => $request->input('is_default_template'),
            'custom_content' => $request->input('content'),
        ]);
        return response()->json(['message' => Lang::get($ok ? 'lang.invoice_setting_saved_successfully' : 'lang.error_during_update')], $ok ? 200 : 404);
    }

    public function getInvoiceTemplateToPrint($orderId, $salesOrReceivingType, $transferBranchName, $cashRegisterId, $orderType, $from)
    {
        $info = $this->getTemplate($cashRegisterId, $orderType);
       
        $size = (stripos($info['content'], 'a4-page') !== false) ? 'large' : $info['invoice_size'];
        $tpl  = $info['content'];
        $tpl  = $this->replaceItemDetails($orderId, $tpl, $size);
        
        $tpl  = ($size === 'thermal') ? $this->replaceThermalPaymentDetails($orderId, $tpl, $size) : $this->replacePaymentDetails($orderId, $tpl, $size);
        
        $tpl  = $this->getInvoiceLogo($from, $tpl, $orderType);
        $tpl  = $this->replaceSpecificInfo($tpl, $orderId, $orderType, $cashRegisterId, $salesOrReceivingType, $transferBranchName);
        
        [$total, $paid, $due] = $this->calcSummary($orderId);
        $tpl = $this->injectSummary($tpl, $total, $paid, $due);
        
        $order = Order::find($orderId);
        $isReturn = $order && (($order->total < 0) || !empty($order->returned_invoice) || ($order->status === 'returned') || ($salesOrReceivingType === 'returns'));
        if ($isReturn) {
            $tpl = str_replace('المتبقي:', 'مرجوع:', $tpl);
            $tpl = str_replace('المستحق:', 'مرجوع:', $tpl);
            $tpl = str_replace('المستحق', 'مرجوع', $tpl);
            $tpl = str_replace('Due:', 'Refund:', $tpl);
        }
        
        return ['data' => $tpl, 'invoice_size' => $size];
    }

    public function reportInvoiceTemplateToPrint($orderId, $salesOrReceivingType, $transferBranchName, $cashRegisterId, $orderType, $from)
    {
        $info = $this->singleReportInvoiceTemplate($cashRegisterId, $orderType);
        $size = (stripos($info['content'], 'a4-page') !== false) ? 'large' : $info['invoice_size'];
        $tpl  = $info['content'];
        $tpl  = $this->replaceItemDetails($orderId, $tpl, $size);
        $tpl  = $this->replacePaymentDetails($orderId, $tpl, $size);
        $tpl  = $this->getInvoiceLogo($from, $tpl, $orderType);
        $tpl  = $this->replaceSpecificInfo($tpl, $orderId, $orderType, $cashRegisterId, $salesOrReceivingType, $transferBranchName);
        
        [$total, $paid, $due] = $this->calcSummary($orderId);
        $tpl = $this->injectSummary($tpl, $total, $paid, $due);
        
        $order = Order::find($orderId);
        $isReturn = $order && (($order->total < 0) || !empty($order->returned_invoice) || ($order->status === 'returned') || ($salesOrReceivingType === 'returns'));
        if ($isReturn) {
            $tpl = str_replace('المتبقي:', 'مرجوع:', $tpl);
            $tpl = str_replace('المستحق:', 'مرجوع:', $tpl);
            $tpl = str_replace('المستحق', 'مرجوع', $tpl);
            $tpl = str_replace('Due:', 'Refund:', $tpl);
        }
        
        return ['data' => $tpl, 'invoice_size' => $size];
    }
}
