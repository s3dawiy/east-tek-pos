<?php


namespace App\Http\Traits;


use App\Libraries\AllSettingFormat;
use App\Models\InvoiceTemplate;
use App\Models\Order;
use App\Models\OrderItems;
use App\Models\Payments;
use App\Models\ShippingInformation;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\DB;
use Milon\Barcode\DNS1D;
use Milon\Barcode\DNS2D;

trait InvoiceTemplateTrait
{
    public function replaceItemDetails($orderId, $template, $invoiceTemplateSize)
    {
        $itemDetails = OrderItems::itemsForInvoice($orderId);
        $allSettingFormat = new AllSettingFormat;
        $row = "";
        foreach ($itemDetails as $index => $item) {

            if ($item['variant_title'] == 'default_variant') {
                $item['variant_title'] = '';
            } elseif ($item['type'] == 'shipment') {
                $item['variant_title'] = Lang::get('lang.shipping');
                $item['quantity'] = '';
                $item['discount'] = '';
                $item['price'] = '';

            } else {
                $item['variant_title'] = " ( " . $item['variant_title'] . " ) ";
            }

            if($invoiceTemplateSize === 'large'){
                $tempTdTag = '<td>';
            }elseif ($invoiceTemplateSize === 'thermal'){
                $tempTdTag = '<td>';
            }else{
                $tempTdTag = '<td style="border-bottom: 0" colspan="4">';
            }


            if ($item['type'] == 'shipment' || $item['type'] == 'discount') {
                $newRow = '';
            } else {

                $title = $item['note'] ?
                    $tempTdTag
                    . $this->getPaddedValue($index) . ". " . $item['title'] . $item['variant_title'] . '<br><small>Note: '
                    . $item['note'] . '</small></td>'
                    : $tempTdTag
                    . $this->getPaddedValue($index) . ". " . $item['title'] . $item['variant_title'] . '</td>';


                if ($invoiceTemplateSize === 'thermal') {
                    $newRow = $this->prepareTableForThermal($title, $item, $allSettingFormat);
                } elseif ($invoiceTemplateSize === 'small') {
                    $newRow = $this->prepareTableForSmall($title, $item, $allSettingFormat);
                } else {
                    $newRow = $this->prepareTableForLarge($title, $item, $allSettingFormat);
                }
            }


            $row = $row . $newRow;
        }

        $searchFor = '{item_details}';
        return str_replace($searchFor, $row, $template);
    }

    public function prepareTableForThermal($title, $item, $allSettingFormat)
    {
        $tempTitleDiv = '<tr>' . $title . '</tr><tr>';

        return $tempTitleDiv . '
                <td>' . intval($allSettingFormat->thousandSep($item['quantity'])) . '</td>
                <td>' . $allSettingFormat->getCurrency($allSettingFormat->thousandSep($item['price'])) . '</td>
                <td>' . $allSettingFormat->getCurrency($allSettingFormat->thousandSep($item['sub_total'])) . '</td>
            </tr>';
    }

    public function prepareTableForLarge($title, $item, $allSettingFormat)
    {
        $price = (float)$item['price'];
        $qty = (int)$item['quantity'];
        $discountPercent = (float)$item['discount'];
        
        // Calculate correctly
        $subtotalBeforeDiscount = $price * $qty;
        $discountAmount = ($subtotalBeforeDiscount * $discountPercent) / 100;
        $finalTotal = (float)$item['sub_total'];
        if ($finalTotal == 0 && $qty > 0) {
            $finalTotal = $subtotalBeforeDiscount - $discountAmount;
        }

        $priceStr = $allSettingFormat->thousandSep($price);
        $qtyStr = $qty;
        $discountStr = $discountPercent > 0 ? (int)$discountPercent . '%' : 'لا يوجد خصم';
        $totalStr = $allSettingFormat->thousandSep($finalTotal) . ' IQD';

        // 5-Column Layout: Product, Qty, Price, Discount, Total
        return '<tr>
                <td style="width: 45%; text-align: right; background-color: #ffffff !important; border: 1px solid #004684 !important; padding: 8px 5px !important;">' . strip_tags($title) . '</td> <!-- 1: Product -->
                <td style="width: 10%; background-color: #f0f7ff !important; text-align: center; border: 1px solid #004684 !important; padding: 8px 5px !important;">' . $qtyStr . '</td> <!-- 2: Qty -->
                <td style="width: 15%; background-color: #ffffff !important; text-align: center; border: 1px solid #004684 !important; padding: 8px 5px !important;">' . $priceStr . '</td> <!-- 3: Price -->
                <td style="width: 10%; background-color: #f0f7ff !important; text-align: center; border: 1px solid #004684 !important; padding: 8px 5px !important;">' . $discountStr . '</td> <!-- 4: Discount -->
                <td style="width: 20%; background-color: #ffffff !important; text-align: center; border: 1px solid #004684 !important; font-weight: bold; padding: 8px 5px !important;">' . $totalStr . '</td> <!-- 5: Total -->
            </tr>';
    }

    public function prepareTableForSmall($title, $item, $allSettingFormat)
    {
        $tempTitleDiv = '<tr>' . $title . '</tr><tr>';

        return $tempTitleDiv . '<td class="w-25">' . $allSettingFormat->getCurrency($allSettingFormat->thousandSep($item['price'])) . '</td>
                <td class="text-right pr-0">' . intval($allSettingFormat->thousandSep($item['quantity'])) . '</td>
                <td class="text-right pr-0">' . $allSettingFormat->thousandSep($item['discount']) . '%</td>
                <td class="text-right pr-0">' . $allSettingFormat->getCurrency($allSettingFormat->thousandSep($item['sub_total'])) . '</td>
            </tr>';

    }

    public function replacePaymentDetails($orderId, $template, $invoiceTemplateSize)
    {
        $allSettingFormat = new AllSettingFormat;
        $paymentDetails = Payments::getPaymentDetails($orderId);

        $row = "";

        $colspan = $invoiceTemplateSize == 'large' ? 4 : 3;

        $styleOrClass = $invoiceTemplateSize === 'thermal' ?  'style="text-align:left;"' : 'class="text-left"';

        foreach ($paymentDetails as $item) {

            $newRow = '
            <tr class="t-footer">
                <td '.$styleOrClass.'>' . $item['name'] . '</td>
                <td class="font-weight-bold" colspan="' . $colspan . '">' . $allSettingFormat->getCurrency($allSettingFormat->thousandSep($item['paid'])) . '</td>
            </tr>';
            $row = $row . $newRow;
        }

        $searchFor = '<tr><td>{payment_details}</td></tr>';

        return str_replace($searchFor, $row, $template);

    }

    public function getTemplate($cashRegisterId, $orderType)
    {
        if ($cashRegisterId == null) {
            $data = InvoiceTemplate::getInvoiceTemplateForNoCashReg($orderType);
        } else {
            $data = InvoiceTemplate::getInvoiceTemplateToPrint($cashRegisterId, $orderType);
        }

        return $data;
    }

    public function singleReportInvoiceTemplate($cashRegisterId, $orderType, $invoiceSize = 'large')
    {
        if ($cashRegisterId == null) {
            $data = InvoiceTemplate::getReportTemplateWithoutCashRegister($orderType, $invoiceSize);
        } else {

            $data = InvoiceTemplate::getReportTemplateWithCashRegister($cashRegisterId, $orderType);
        }

        return $data;
    }

    public function getInvoiceLogo($from, $template, $orderType)
    {
        // Force new logo as requested: "Replace current logo with the attached"
        $src = url('/') . '/uploads/logo/logo_technologya.png';
        $template = str_replace('{logo_source}', $src, $template);

        return $template;
    }

    public function replaceSpecificInfo($template, $orderId, $orderType, $cashRegisterId, $salesOrReceivingType, $transferBranchName)
    {
        $allSettingFormat = new AllSettingFormat;
        $orderDetails = Order::getOrderDetailsForInvoice($orderId, $orderType, $cashRegisterId);
        $discountAmount = OrderItems::getDiscountAmount($orderId);

        //customer
        if ($orderDetails->customer_name == null) {
            $orderDetails->customer_name = Lang::get('lang.walk_in_customer');
        }

        $replace = $this->replaceInvoiceRandomInfo($orderDetails, $allSettingFormat);
        $replace['{discount}'] = $this->replaceDiscount($discountAmount, $allSettingFormat);
        $template = $this->replaceShipmentDetails($template, $orderId, $orderType);

        $replace['{table_name}'] = '';
        if ($orderDetails->table_id != null) {
            $replace['{table_name}'] = $orderDetails->table_name;
        }

        $orderDetails->tin_number ? $replace['{tin}'] = $orderDetails->tin_number : $replace['{tin}'] = '';

        if ($orderDetails->invoice_id) {
            $qr = '<img src="data:image/png;base64,' . (string)((new DNS2D)->getBarcodePNG($orderDetails->invoice_id, "QRCODE")) . '" alt="QR Code" style="width: 30mm; height: 30mm;" />';
            $template = str_replace('{qr}', $qr, $template);
            
            if ($orderType == 'sales' && $salesOrReceivingType !== 'agent') {
                $template = str_replace('{barcode}', '', $template);
            } else {
                $barcode = '<img src="data:image/png;base64,' . (string)((new DNS1D)->getBarcodePNG($orderDetails->invoice_id, "C39")) . '" alt="barcode" style="width: 50mm; height: 10mm;" />';
                $template = str_replace('{barcode}', $barcode, $template);
            }
        }


        if ($orderType == 'sales') {

            $orderDetails->sales_note ? $replace['{note}'] = $orderDetails->sales_note : $replace['{note}'] = '';
            if ($salesOrReceivingType === 'agent') {
                $template = str_replace('اسم العميل:', 'اسم المندوب:', $template);
                $replace['{customer_name}'] = $orderDetails->agent_name;
                $replace['{phone_number}'] = $orderDetails->agent_phone;
                $replace['{address}'] = $orderDetails->agent_address;
                $replace['{agent_info}'] = '';
            } else {
                $orderDetails->phone_number ? $replace['{phone_number}'] = $orderDetails->phone_number : $replace['{phone_number}'] = '';
                $orderDetails->address ? $replace['{address}'] = $orderDetails->address : $replace['{address}'] = '';
                $replace['{customer_name}'] = $salesOrReceivingType == 'customer' ? $orderDetails->customer_name : $transferBranchName;
                $replace['{agent_info}'] = '';
            }
            
        } else {
            $orderDetails->sales_note ? $replace['{note}'] = $orderDetails->sales_note : $replace['{note}'] = '';
            if ($salesOrReceivingType == 'supplier') {
                if ($orderDetails->supplier_name == null) {
                    $orderDetails->supplier_name = Lang::get('lang.walk_in_supplier');
                }
                $replace['{supplier_name}'] = $orderDetails->supplier_name;
                $replace['{customer_name}'] = $orderDetails->supplier_name;
                $orderDetails->phone_number ? $replace['{phone_number}'] = $orderDetails->phone_number : $replace['{phone_number}'] = '';
                $orderDetails->address ? $replace['{address}'] = $orderDetails->address : $replace['{address}'] = '';
            } else {
                $replace['{supplier_name}'] = $transferBranchName;
                $replace['{customer_name}'] = $transferBranchName;
                $replace['{phone_number}'] = '';
                $replace['{address}'] = '';
            }
            $replace['{agent_info}'] = '';
            $template = str_replace('Sales Invoice', 'Purchase Invoice', $template);
            $template = str_replace('فاتورة مبيعات', 'فاتورة مشتريات', $template);
            $template = str_replace('بائع بواسطة:', 'مستلم بواسطة:', $template);
            $template = str_replace('Sold To:', 'Supplier:', $template);
            $template = str_replace('Sold By:', 'Purchased By:', $template);
            $template = str_replace('اسم الزبون:', 'اسم المورد:', $template);
            $template = str_replace('اسم العميل:', 'اسم المورد:', $template);
            $template = str_replace('العميل:', 'المورد:', $template);
            $template = str_replace('الزبون:', 'المورد:', $template);
        }

        // A4 Specific calculations for all order types
        $itemsTotal = OrderItems::where('order_id', $orderId)->where('type', '!=', 'shipment')->where('type', '!=', 'discount')->sum(DB::raw('price * abs(quantity)'));
        
        $productsDiscountVal = 0;
        $orderItemsList = OrderItems::where('order_id', $orderId)->where('type', '!=', 'shipment')->where('type', '!=', 'discount')->get();
        foreach ($orderItemsList as $item) {
            if ($item->discount > 0) {
                $productsDiscountVal += ($item->price * abs($item->quantity) * $item->discount) / 100;
            }
        }

        $generalDiscountPercent = (float)($orderDetails->all_discount ?? 0);
        $amountAfterProductDiscount = $itemsTotal - $productsDiscountVal;
        $generalDiscountVal = ($amountAfterProductDiscount * $generalDiscountPercent) / 100;

        $agentDiscountPercent = 0;
        $agentDiscountVal = 0;
        if (isset($orderDetails->agent_id) && $orderDetails->agent_id != null && (!isset($orderDetails->customer_id) || $orderDetails->customer_id == null)) {
            $agentDiscountPercent = (float)($orderDetails->agent_discount ?? 0);
            $amountAfterGeneralDiscount = $amountAfterProductDiscount - $generalDiscountVal;
            $agentDiscountVal = ($amountAfterGeneralDiscount * $agentDiscountPercent) / 100;
        }

        $finalDiscountVal = $productsDiscountVal + $generalDiscountVal + $agentDiscountVal;

        $replace['{items_amount}'] = $allSettingFormat->thousandSep($itemsTotal);
        $replace['{items_discount}'] = $allSettingFormat->thousandSep($productsDiscountVal);
        $replace['{paid_amount}'] = $allSettingFormat->thousandSep((float)$orderDetails->total - (float)$orderDetails->due_amount);
        $replace['{due_amount}'] = $allSettingFormat->thousandSep($orderDetails->due_amount);
        $replace['{exchange_amount}'] = $allSettingFormat->thousandSep($orderDetails->exchange);
        $replace['{currency}'] = 'IQD'; // English currency format as requested
        
        $replace['{all_discount}'] = $finalDiscountVal > 0 ? $allSettingFormat->thousandSep($finalDiscountVal) . ' IQD' : 'لا يوجد خصم';
        $replace['{agent_discount_val}'] = $agentDiscountVal > 0 ? $allSettingFormat->thousandSep($agentDiscountVal) . ' IQD' : 'لا يوجد خصم';
        $replace['{products_discount_val}'] = $productsDiscountVal > 0 ? $allSettingFormat->thousandSep($productsDiscountVal) . ' IQD' : 'لا يوجد خصم';
        $replace['{general_discount_val}'] = $generalDiscountVal > 0 ? $allSettingFormat->thousandSep($generalDiscountVal) . ' IQD' : 'لا يوجد خصم';
        $replace['{final_discount_val}'] = $finalDiscountVal > 0 ? $allSettingFormat->thousandSep($finalDiscountVal) . ' IQD' : 'لا يوجد خصم';

        // Add installment count and repayment duration
        $replace['{installment_count}'] = isset($orderDetails->installment_count) && $orderDetails->installment_count ? $orderDetails->installment_count : '';
        $replace['{repayment_duration}'] = isset($orderDetails->repayment_duration) && $orderDetails->repayment_duration ? $orderDetails->repayment_duration : '';

        $creditDetails = '';
        if (isset($orderDetails->installment_count) && $orderDetails->installment_count) {
            $creditDetails = '<div class="credit-box" style="margin-top: 10px;">
                                <div><strong>طريقة الدفع:</strong> أجل / أقساط</div>
                                <div style="margin-top: 5px;"><strong>عدد الأقساط:</strong> ' . $orderDetails->installment_count . '</div>
                                <div style="margin-top: 3px;"><strong>مدة السداد:</strong> ' . $orderDetails->repayment_duration . '</div>
                              </div>';
        }
        $replace['{credit_details}'] = $creditDetails;

        $finalTemplate = strtr($template, $replace);
        $isReturn = (isset($orderDetails->total) && (float)$orderDetails->total < 0) 
            || (isset($orderDetails->returned_invoice) && !empty($orderDetails->returned_invoice)) 
            || (isset($orderDetails->status) && $orderDetails->status === 'returned') 
            || ($salesOrReceivingType === 'returns');
        if ($isReturn) {
            $finalTemplate = str_replace('المتبقي:', 'مرجوع:', $finalTemplate);
            $finalTemplate = str_replace('المستحق:', 'مرجوع:', $finalTemplate);
            $finalTemplate = str_replace('المستحق', 'مرجوع', $finalTemplate);
            $finalTemplate = str_replace('Due:', 'Refund:', $finalTemplate);
        }

        return $finalTemplate;
    }

    public function replaceShipmentDetails($template, $orderId, $orderType)
    {
        $allSettingFormat = new AllSettingFormat;
        $shipmentInformation = ShippingInformation::orderShipment($orderId);

        $shippingAddress = '';
        if ($shipmentInformation != null) {
            $shippingAddress = '<p class="mb-1">
                        <span class="font-weight-bold">Shipping Address: </span>' . $shipmentInformation->shipping_address . '
                    </p>';
        }

        if ($orderType == 'sales') {

            $price = $shipmentInformation ? $allSettingFormat->getCurrency($allSettingFormat->thousandSep($shipmentInformation->price)) : 'N/A';
            $template = str_replace('{shipment_amount}', $price, $template);
            $template = str_replace('{shipment_address}', $shippingAddress, $template);
        }

        return $template;
    }

    public function replaceInvoiceRandomInfo($orderDetails, $allSettingFormat)
    {
        $total = (float)$orderDetails->total;
        $due = (float)$orderDetails->due_amount;
        $paid = $total - $due;
        
        return [
            '{app_name}' => config('app_name'),
            '{invoice_id}' => $orderDetails->invoice_id,
            '{employee_name}' => $orderDetails->employee_name,
            '{sales_person}' => $orderDetails->employee_name, // Added support for sales_person
            '{date}' => $allSettingFormat->getDate($orderDetails->date),
            '{time}' => $allSettingFormat->timeFormat($orderDetails->created_at),
            '{sub_total}' => $allSettingFormat->thousandSep($orderDetails->sub_total),
            '{tax}' => $allSettingFormat->thousandSep($orderDetails->total_tax),
            '{total}' => $allSettingFormat->thousandSep($orderDetails->total),
            '{exchange}' => $allSettingFormat->thousandSep($orderDetails->exchange),
            '{exchange_amount}' => $allSettingFormat->thousandSep($orderDetails->exchange),
            '{items_discount}' => $allSettingFormat->thousandSep($orderDetails->all_discount),
            '{due_amount}' => $allSettingFormat->thousandSep($orderDetails->due_amount),
            '{paid_amount}' => $allSettingFormat->thousandSep($paid),
            '{currency}' => 'د.ع',
        ];
    }

    public function replaceDiscount($discountAmount, $allSettingFormat)
    {
        if ($discountAmount != null) {
            return $allSettingFormat->getCurrency($allSettingFormat->thousandSep($discountAmount->overAllDiscount));
        } else {
            return $allSettingFormat->getCurrency($allSettingFormat->thousandSep(0.00));
        }
    }

    public function getPaddedValue($value)
    {
        return str_pad($value + 1, 2, "0", STR_PAD_LEFT);
    }

    public function replaceThermalPaymentDetails($orderId, $template, $invoiceTemplateSize)
    {
        $allSettingFormat = new AllSettingFormat;
        $paymentDetails = Payments::getPaymentDetails($orderId);

        $row = "";

        foreach ($paymentDetails as $item) {

            $newRow = '
            <tr>
                <td>' . $item['name'] . '</td>
                <td>' . $allSettingFormat->getCurrency($allSettingFormat->thousandSep($item['paid'])) . '</td>
            </tr>';
            $row = $row . $newRow;
        }

        $searchFor = '<tr>{payment_details}</tr>';

        return str_replace($searchFor, $row, $template);

    }
}