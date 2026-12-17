<?php

namespace App\Models;


use App\Http\Controllers\API\InvoiceTemplateController;

class InvoiceTemplate extends BaseModel
{
    protected $fillable = ['template_type', 'is_default_template', 'invoice_size', 'template_title', 'default_content', 'custom_content'];

    private static function resolveTemplatePayload($invoice)
    {
        if (!$invoice) {
            return ['content' => '', 'invoice_size' => 'large'];
        }

        $content = $invoice->custom_content != '' ? $invoice->custom_content : $invoice->default_content;
        $size = $invoice->invoice_size;

        // If A4 markup exists, force large mode to keep replacement/table logic consistent.
        if (is_string($content) && stripos($content, 'a4-page') !== false) {
            $size = 'large';
        }

        return ['content' => $content, 'invoice_size' => $size];
    }

    public static function getInvoiceTemplate($request)
    {
        return InvoiceTemplate::query()
            ->orderByDesc($request->columnKey)
            ->get();
    }

    public static function getInvoiceTemplateToPrint($cashRegisterId, $orderType)
    {
        $cashRegister = \App\Models\CashRegister::query()->find($cashRegisterId);
        $invoice = null;

        if ($cashRegister) {
            $invoice = $orderType == 'sales'
                ? InvoiceTemplate::query()->find($cashRegister->sales_invoice_id)
                : InvoiceTemplate::query()->find($cashRegister->receiving_invoice_id);
        }

        if (!$invoice) {
            $invoice = InvoiceTemplate::query()
                ->where('is_default_template', 1)
                ->where('template_type', $orderType)
                ->first();
        }

        return self::resolveTemplatePayload($invoice);
    }

    public static function getInvoiceTemplateForNoCashReg($orderType)
    {
        $invoice = InvoiceTemplate::query()
            ->where('is_default_template', 1)
            ->where('template_type', $orderType)
            ->first();

        return self::resolveTemplatePayload($invoice);
    }

    public static function getReportTemplateWithCashRegister($cashRegisterId, $orderType, $invoiceSize = 'large')
    {
        $invoice = InvoiceTemplate::query()
            ->where('invoice_size', $invoiceSize)
            ->where('template_type', $orderType)
            ->first();

        if (!$invoice) {
            $invoice = InvoiceTemplate::query()
                ->where('is_default_template', 1)
                ->where('template_type', $orderType)
                ->first();
        }

        return self::resolveTemplatePayload($invoice);
    }

    public static function getReportTemplateWithoutCashRegister($orderType, $invoiceSize = 'large')
    {
        $invoice = InvoiceTemplate::query()
            ->where('invoice_size', $invoiceSize)
            ->where('template_type', $orderType)
            ->first();

        if (!$invoice) {
            $invoice = InvoiceTemplate::query()
                ->where('is_default_template', 1)
                ->where('template_type', $orderType)
                ->first();
        }

        return self::resolveTemplatePayload($invoice);
    }

    public static function updateDefaultInvoiceTemplate($type)
    {
        InvoiceTemplate::where('is_default_template', 1)
            ->where('template_type', $type)
            ->update(['is_default_template' => 0]);
    }

    public static function getDefaultTemplate()
    {
        $salesInvoiceTemplateData = InvoiceTemplate::where('is_default_template', 1)->where('template_type', 'sales')->first();
        $receiveInvoiceTemplateData = InvoiceTemplate::where('is_default_template', 1)->where('template_type', 'receiving')->first();

        //Sales
        if ($salesInvoiceTemplateData) {
            if ($salesInvoiceTemplateData->custom_content != '') {
                $salesInvoiceTemplateData->invoice_template = $salesInvoiceTemplateData->custom_content;
            } else {
                $salesInvoiceTemplateData->invoice_template = $salesInvoiceTemplateData->default_content;
            }
        }
        //Receives
        if ($receiveInvoiceTemplateData) {
            if ($receiveInvoiceTemplateData->custom_content != '') {
                $receiveInvoiceTemplateData->invoice_template = $receiveInvoiceTemplateData->custom_content;
            } else {
                $receiveInvoiceTemplateData->invoice_template = $receiveInvoiceTemplateData->default_content;
            }
        }
        return ['sales_invoice' => $salesInvoiceTemplateData, 'receive_invoice' => $receiveInvoiceTemplateData];

    }
}
