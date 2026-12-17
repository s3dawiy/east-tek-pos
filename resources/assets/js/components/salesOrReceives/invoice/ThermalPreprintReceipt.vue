<template>
    <div style="visibility: hidden; height: 0 !important; overflow-y: hidden; padding: 0 10px !important;">
        <div id="printMe" :data-sales-return="sales_or_return_type" v-html="rawHtml"/>
    </div>
</template>

<script>

import axiosGetPost from "../../../helper/axiosGetPostCommon";
import AppFunction from "../../../js/AppFuntion";

export default {
    name: "ThermalPreprintReceipt",
    extends: axiosGetPost,
    props: [
        "add_shipping_info",
        "balance",
        "exchange_value",
        "sales_or_return_type",
        "final_cart",
        "invoiceId",
        "invoice_template",
        "logo",
        "order_type",
        "payment_list_data",
        "payments",
        "print_invoice_before_done_payment",
        "sales_note",
        "sales_or_receiving_type",
        "shipping_address",
        "shipping_area",
        "sold_by",
        "sold_to",
        "transfer_branch_name",
        "user",
        "is_template_default",
        "invoice_size",
        "customOrderDate",
        "sales_or_return_type"
    ],
    data() {
        return {
            rawHtml: '',
            barcodeHtml: '',
            shipmentAmount: '',
            printOptions: {
                printable: 'printMe',
                type: 'html',
                maxWidth: '',
                scanStyles: false,
                css: [
                    AppFunction.getAppUrl('css/invoice/80mm.css')
                ],
            },
        };
    },
    watch: {
        print_invoice_before_done_payment: function (newVal) {
            if (newVal) {
                this.printReceiptBeforeDonePayment();
            }
        },
        final_cart: function (newVal) {
            if (newVal) {
                this.generate();
            }
        },
        shipping_address: 'generate',
        exchange_value: 'generate',
        sales_note: 'generate',
        payment_list_data: 'generate',
        customOrderDate: 'generate',
    },
    created() {
        this.generate();
    },
    methods: {
        printReceiptBeforeDonePayment() {
            this.$emit("resetGetInvoiceBeforeDonePayment", false);
            let invNum = this.invoiceId || (this.final_cart ? this.final_cart.invoice_id : '') || 'Draft';
            let instance = this;
            this.axiosGet('api/barcode-generate?text=' + invNum, function(response) {
                instance.barcodeHtml = response.data.barcode;
                instance.applyTemplateReplacements();
                instance.print();
            });
        },
        print() {
            let invNum = this.invoiceId || (this.final_cart ? this.final_cart.invoice_id : '') || 'Draft';
            let dateStr = (this.final_cart && this.final_cart.date) ? this.final_cart.date : new Date().toISOString().slice(0, 10);
            let title = 'Invoice_' + invNum + '_' + dateStr;
            
            let oldTitle = document.title;
            document.title = title;
            this.printOptions.documentTitle = title;
            
            printJS(this.printOptions);
            
            setTimeout(() => {
                document.title = oldTitle;
            }, 1000);
        },
        generate() {
            this.fetchBarcode();
        },
        fetchBarcode() {
            let invNum = this.invoiceId || (this.final_cart ? this.final_cart.invoice_id : '') || 'Draft';
            let instance = this;
            this.axiosGet('api/barcode-generate?text=' + invNum, function(response) {
                instance.barcodeHtml = response.data.barcode;
                instance.applyTemplateReplacements();
            });
        },
        applyTemplateReplacements() {
            let orderProducts = '', paymentDetails = '';
            orderProducts = this.thermalInvoiceTemplate();

            this.rawHtml = this.invoice_template.replace('{item_details}', orderProducts)
            paymentDetails = this.generatePaymentInInvoice();
            this.rawHtml = this.rawHtml.replace('{payment_details}', paymentDetails);
            this.replaceShippingAddress();
            this.invoiceIndividuals();

            if (this.sales_or_receiving_type === 'agent') {
                this.rawHtml = this.rawHtml.split('اسم العميل:').join('اسم المندوب:');
            } else if (this.order_type !== 'sales') {
                this.rawHtml = this.rawHtml.split('Sales Invoice').join('Purchase Invoice');
                this.rawHtml = this.rawHtml.split('فاتورة مبيعات').join('فاتورة مشتريات');
                this.rawHtml = this.rawHtml.split('بائع بواسطة:').join('مستلم بواسطة:');
                this.rawHtml = this.rawHtml.split('Sold To:').join('Supplier:');
                this.rawHtml = this.rawHtml.split('Sold By:').join('Purchased By:');
                this.rawHtml = this.rawHtml.split('اسم العميل:').join('اسم المورد:');
                this.rawHtml = this.rawHtml.split('اسم الزبون:').join('اسم المورد:');
                this.rawHtml = this.rawHtml.split('الزبون:').join('المورد:');
                this.rawHtml = this.rawHtml.split('العميل:').join('المورد:');
            }

            let isReturn = this.sales_or_return_type === 'returns' || (this.final_cart && this.final_cart.salesOrReturnType === 'returns') || (this.final_cart && parseFloat(this.final_cart.grandTotal || 0) < 0);
            if (isReturn) {
                this.rawHtml = this.rawHtml.split('المتبقي:').join('مرجوع:');
                this.rawHtml = this.rawHtml.split('المستحق:').join('مرجوع:');
                this.rawHtml = this.rawHtml.split('المستحق').join('مرجوع');
                this.rawHtml = this.rawHtml.split('Due:').join('Refund:');
            }
        },
        replaceShippingAddress() {
            this.rawHtml = this.rawHtml.replace('{shipment_address}', '');
        },
        invoiceIndividuals() {
            let customer = this.getCustomerOrSupplierInfo();
            
            // Manual calculations
            let itemsTotal = 0;
            this.final_cart.cart.forEach(item => {
                if (item.orderType !== 'shipment') {
                    itemsTotal += parseFloat(item.price) * parseFloat(item.quantity);
                }
            });
            let itemDiscountTotal = itemsTotal - (this.final_cart.subTotal || 0);
            if (itemDiscountTotal < 0) itemDiscountTotal = 0;
            
            let totalDiscountCalc = itemsTotal - parseFloat(this.final_cart.grandTotal || 0);
            if (totalDiscountCalc < 0) totalDiscountCalc = 0;
            
            let agentDiscountVal = 0;
            if (this.sales_or_receiving_type === 'agent') {
                agentDiscountVal = totalDiscountCalc - itemDiscountTotal;
                if (agentDiscountVal < 0) agentDiscountVal = 0;
            }
            
            let agentDiscountValFormatted = agentDiscountVal > 0 ? this.numberFormat(agentDiscountVal) + ' IQD' : 'لا يوجد خصم';
            let productsDiscountValFormatted = itemDiscountTotal > 0 ? this.numberFormat(itemDiscountTotal) + ' IQD' : 'لا يوجد خصم';
            let totalDiscountFormatted = totalDiscountCalc > 0 ? this.numberFormat(totalDiscountCalc) + ' IQD' : 'لا يوجد خصم';

            let invNum = this.invoiceId || (this.final_cart ? this.final_cart.invoice_id : '') || 'Draft';
            let empName = this.user ? (this.user.first_name + " " + this.user.last_name) : '';
            let formattedDate = this.customOrderDate ? this.dateFormats(this.customOrderDate) : ((this.final_cart && this.final_cart.date) ? this.dateFormats(this.final_cart.date) : this.dateFormats(new Date()));
            let formattedTime = this.customOrderDate ? this.dateFormatsWithTime(this.customOrderDate + ' ' + moment().format('HH:mm:ss')) : ((this.final_cart && this.final_cart.date) ? this.dateFormatsWithTime(this.final_cart.date) : this.dateFormatsWithTime(new Date()));

            let obj = {
                '{app_logo}': this.getLogo(),
                '{app_name}': this.app_name,
                '{date}': formattedDate,
                '{time}': formattedTime,
                '{invoice_id}': invNum,
                '{employee_name}': empName,
                '{sales_person}': empName,
                '{customer_name}': customer.customerName,
                '{supplier_name}': customer.customerName,
                '{phone_number}': customer.customerPhone ? customer.customerPhone : '',
                '{address}': customer.customerAddress ? customer.customerAddress : '',
                '{tin}': customer.tinNumber ? customer.tinNumber : '',
                '{note}': this.sales_note ? this.sales_note : "",
                '{table_name}': "",
                '{sub_total}': this.numberFormat(this.final_cart.subTotal),
                '{tax}': this.numberFormat(this.final_cart.tax),
                '{total}': this.numberFormat(this.final_cart.grandTotal),
                '{discount}': totalDiscountFormatted,
                '{all_discount}': totalDiscountFormatted,
                '{agent_discount_val}': agentDiscountValFormatted,
                '{products_discount_val}': productsDiscountValFormatted,
                '{exchange}': this.payment_list_data > 0 ? this.numberFormat(this.exchange_value) : this.numberFormat(0),
                '{barcode}': (this.order_type !== 'sales' || this.sales_or_receiving_type === 'agent') ? (this.barcodeHtml ? this.barcodeHtml : "") : "",
                '{shipment_amount}': this.getShipmentAmount(),
                '{agent_info}': '',
            };
            for (let [key, value] of Object.entries(obj)) {
                this.rawHtml = this.rawHtml.replace(key, value);
            }
        },
        getShipmentAmount() {
            return this.add_shipping_info ? this.numberFormat(this.shipmentAmount) + '</td></tr>' : 'N/A';
        },
        getCustomerOrSupplierInfo() {
            let info = {};
            if (this.order_type === "sales") {
                if (this.sales_or_receiving_type === "customer" || this.sales_or_receiving_type === "agent") {
                    if (this.sales_or_receiving_type === "agent") {
                        info.customerName = this.final_cart.agent_name || this.trans("lang.walk_in_agent") || "عميل عابر";
                    } else {
                        if (this.final_cart.customer.length === 0) {
                            info.customerName = this.trans("lang.walk_in_customer");
                        } else {
                            info.customerName = `${this.final_cart.customer.first_name} ${this.final_cart.customer.last_name}`;
                            info.customerPhone = this.final_cart.customer.phone_number ? this.final_cart.customer.phone_number : '';
                            info.customerAddress = this.final_cart.customer.address ? this.final_cart.customer.address : '';
                            info.tinNumber = this.final_cart.customer.tin_number ? this.final_cart.customer.tin_number : '';
                        }
                    }
                } else {
                    info.customerName = this.final_cart.transferBranchName;
                }
            } else {
                if (this.sales_or_receiving_type === "supplier") {
                    if (this.final_cart.customer.length === 0) {
                        info.customerName = this.trans("lang.walk_in_supplier");
                    } else {
                        info.customerName = `${this.final_cart.customer.first_name} ${this.final_cart.customer.last_name}`;
                        info.customerPhone = this.final_cart.customer.phone_number ? this.final_cart.customer.phone_number : '';
                        info.customerAddress = this.final_cart.customer.address ? this.final_cart.customer.address : '';
                        info.tinNumber = this.final_cart.customer.tin_number ? this.final_cart.customer.tin_number : '';
                    }
                } else {
                    info.customerName = this.final_cart.transferBranchName;
                }
            }
            return info;
        },
        getLogo() {
            let logo = this.order_type === 'sales' ?  this.salesInvoiceLogo : this.purchaseInvoiceLogo;
            return this.rawHtml = this.rawHtml.replace('{logo_source}', this.publicPath + "/uploads/logo/" + logo);
        },
        pad(d) {
            return (d < 10) ? '0' + d.toString() : d.toString();
        },
        thermalInvoiceTemplate(){
            let orderProducts = '', orderProduct = {};
            this.final_cart.cart.forEach((element, i) => {
                let tempDiscount = typeof element.discount === 'number' ? this.decimalFormat(element.discount) : this.numberFormat(this.parseToFloat(0));
                orderProduct.productName = this.generateProductTitle(element, i);
                if (element.orderType !== 'shipment') {
                    orderProduct.price = '<td>' + this.numberFormat(element.price) + ' x ' + parseInt(this.numberFormatting(element.quantity)) + '</td>';
                    // orderProduct.qty = '<td style="text-align:right;">' + parseInt(this.numberFormatting(element.quantity)) + '</td>';
                    orderProduct.discount = '<td class="dis">' + tempDiscount + '</td>';
                    orderProduct.total = '<td>' + this.numberFormat(element.calculatedPrice) + '</td>';
                    orderProducts = orderProducts + '<tr>' + orderProduct.productName + '</tr>' + '<tr>' + orderProduct.price + orderProduct.discount + orderProduct.total + '</tr>';
                } else {
                    this.shipmentAmount = this.add_shipping_info ? this.numberFormat(element.calculatedPrice) : 'N/A'
                }
            });
            return orderProducts;
        },

        generateProductTitle(element, i) {
            let serial = '', customTdTag = '';
            if (element.orderType !== 'shipment') {
                serial = this.pad(parseInt(i) + 1) + '. ';
            }

            customTdTag = '<td>';

            return element.variantTitle !== 'default_variant' && element.orderType !== 'shipment'
                ? customTdTag + serial + element.productTitle + ' ' + '(' + element.variantTitle + ')' + '</td>'
                : customTdTag + serial + element.productTitle + '</td>';
        },
        generatePaymentInInvoice() {
            let outputs = '', output = {};
            if (this.payment_list_data){
                if (this.payment_list_data.length > 0) {
                    for (let item of this.payment_list_data) {
                        if (item.is_active) {
                            output.paymentName = '<th>' + item.productTitle + '</th>';
                            output.paid = '<td class="font-weight-bold" colspan="4">' + this.numberFormat(item.paid) + '</td>';
                            outputs = outputs + '<tr>' + output.paymentName + output.paid + '</tr>';
                        }
                    }
                }
            }
            return outputs;
        },
    }
}
</script>
