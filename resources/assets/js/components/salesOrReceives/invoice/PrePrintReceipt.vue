<template>
  <div style="visibility: hidden; height: 0 !important; overflow-y: hidden;">
    <div id="printMe" v-html="rawHtml"/>
  </div>
</template>

<script>
import axiosGetPost from "../../../helper/axiosGetPostCommon";
import AppFunction from "../../../js/AppFuntion";
export default {
  extends: axiosGetPost,
  props: ["add_shipping_info","balance","exchange_value","final_cart","invoiceId","invoice_template","logo","order_type","payment_list_data","payments","print_invoice_before_done_payment","sales_note","sales_or_receiving_type","shipping_address","shipping_area","sold_by","sold_to","transfer_branch_name","user","is_template_default","invoice_size", "installment_count", "repayment_duration", "customOrderDate", "sales_or_return_type"],
  data() { return { rawHtml: '', barcodeHtml: '', shipmentAmount: '', printOptions: { printable: 'printMe', type: 'html', maxWidth: '', scanStyles: false, css: [AppFunction.getAppUrl('css/app.css')], }, }; },
  watch: {
    print_invoice_before_done_payment: function (n) { if (n) this.printReceiptBeforeDonePayment(); },
    final_cart: function (n) { if (n) this.generate(); },
    invoiceId: function (n) { if (n) this.reprintHistoricalInvoice(n); },
    shipping_address: 'generate', exchange_value: 'generate', sales_note: 'generate', payment_list_data: 'generate', customOrderDate: 'generate',
  },
  created() { this.generate(); },
  methods: {
    reprintHistoricalInvoice(id) { 
      let instance = this;
      this.axiosGet('api/invoice/' + id, function(r) { 
         let invNum = instance.invoiceId || instance.invoiceID || (instance.final_cart ? instance.final_cart.invoice_id : '') || 'Draft';
         instance.axiosGet('api/barcode-generate?text=' + invNum, function(response) {
             instance.barcodeHtml = response.data.barcode;
             instance.applyTemplateReplacements();
             instance.print();
         });
      }); 
    },
    printReceiptBeforeDonePayment() { 
      this.$emit("resetGetInvoiceBeforeDonePayment", false); 
      let invNum = this.invoiceId || this.invoiceID || (this.final_cart ? this.final_cart.invoice_id : '') || 'Draft';
      let instance = this;
      this.axiosGet('api/barcode-generate?text=' + invNum, function(response) {
         instance.barcodeHtml = response.data.barcode;
         instance.applyTemplateReplacements();
         instance.print();
      });
    },
    print() {
      let invNum = this.invoiceId || this.invoiceID || (this.final_cart ? this.final_cart.invoice_id : '') || 'Draft';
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
      let invNum = this.invoiceId || this.invoiceID || (this.final_cart ? this.final_cart.invoice_id : '') || 'Draft';
      let instance = this;
      this.axiosGet('api/barcode-generate?text=' + invNum, function(response) {
         instance.barcodeHtml = response.data.barcode;
         instance.applyTemplateReplacements();
      });
    },
    applyTemplateReplacements() {
      let orderProducts = this.invoice_size === 'small' ? this.orderProductForSmallInvoice() : this.orderProductForLargeInvoice();
      let html = this.invoice_template.replace('{item_details}', orderProducts);
      html = html.replace('{payment_details}', '');
      html = html.replace('{shipment_address}', '');
      
      let customer = this.getCustomerOrSupplierInfo();
      let grandTotal = this.final_cart.grandTotal || 0;
      
      // Manual calculation for absolute accuracy
      let subTotal = 0;
      this.final_cart.cart.forEach(item => {
          subTotal += (parseFloat(item.price) * parseFloat(item.quantity));
      });
      let discAmount = subTotal - grandTotal;
      if (discAmount < 0) discAmount = 0;

      let itemDiscountTotal = subTotal - (this.final_cart.subTotal || 0);
      if (itemDiscountTotal < 0) itemDiscountTotal = 0;

      let agentDiscountVal = 0;
      if (this.sales_or_receiving_type === 'agent') {
          agentDiscountVal = discAmount - itemDiscountTotal;
          if (agentDiscountVal < 0) agentDiscountVal = 0;
      }

      let agentDiscountValFormatted = agentDiscountVal > 0 ? this.numberFormat(agentDiscountVal) + ' IQD' : 'لا يوجد خصم';
      let productsDiscountValFormatted = itemDiscountTotal > 0 ? this.numberFormat(itemDiscountTotal) + ' IQD' : 'لا يوجد خصم';
      let totalDiscountFormatted = discAmount > 0 ? this.numberFormat(discAmount) + ' IQD' : 'لا يوجد خصم';

       if (this.sales_or_receiving_type === 'agent') {
          html = html.split('اسم العميل:').join('اسم المندوب:');
      } else if (this.order_type !== 'sales') {
          html = html.split('Sales Invoice').join('Purchase Invoice');
          html = html.split('فاتورة مبيعات').join('فاتورة مشتريات');
          html = html.split('بائع بواسطة:').join('مستلم بواسطة:');
          html = html.split('Sold To:').join('Supplier:');
          html = html.split('Sold By:').join('Purchased By:');
          html = html.split('اسم العميل:').join('اسم المورد:');
          html = html.split('اسم الزبون:').join('اسم المورد:');
          html = html.split('الزبون:').join('المورد:');
          html = html.split('العميل:').join('المورد:');
      }

      let isReturn = this.sales_or_return_type === 'returns' || (this.final_cart && this.final_cart.salesOrReturnType === 'returns') || grandTotal < 0 || (this.final_cart && parseFloat(this.final_cart.grandTotal || 0) < 0);
      if (isReturn) {
          html = html.split('المتبقي:').join('مرجوع:');
          html = html.split('المستحق:').join('مرجوع:');
          html = html.split('المستحق').join('مرجوع');
          html = html.split('Due:').join('Refund:');
      }

      let due = this.balance !== undefined && this.balance !== null ? parseFloat(this.balance) : (grandTotal - this.calculatePaidAmount());
      if (due < 0) due = 0;
      let paid = grandTotal - due;

      let invNum = this.invoiceId || this.invoiceID || (this.final_cart ? this.final_cart.invoice_id : '') || 'Draft';
      let empName = this.user ? (this.user.first_name + ' ' + this.user.last_name) : '';
      let formattedDate = this.customOrderDate ? this.dateFormats(this.customOrderDate) : ((this.final_cart && this.final_cart.date) ? this.dateFormats(this.final_cart.date) : this.dateFormats(new Date()));
      let formattedTime = this.customOrderDate ? this.dateFormatsWithTime(this.customOrderDate + ' ' + moment().format('HH:mm:ss')) : ((this.final_cart && this.final_cart.date) ? this.dateFormatsWithTime(this.final_cart.date) : this.dateFormatsWithTime(new Date()));

      let creditDetails = '';
      if (this.installment_count) {
          creditDetails = '<div class="credit-box" style="margin-top: 10px;">' +
                          '<div><strong>طريقة الدفع:</strong> أجل / أقساط</div>' +
                          '<div style="margin-top: 5px;"><strong>عدد الأقساط:</strong> ' + this.installment_count + '</div>' +
                          '<div style="margin-top: 3px;"><strong>مدة السداد:</strong> ' + this.repayment_duration + '</div>' +
                          '</div>';
      }

      let obj = {
        '{customer_name}': customer.customerName,
        '{supplier_name}': customer.customerName,
        '{phone_number}': customer.customerPhone ? customer.customerPhone : '',
        '{address}': customer.customerAddress ? customer.customerAddress : '',
        '{total}': this.numberFormat(grandTotal),
        '{all_total}': this.numberFormat(grandTotal),
        '{total_payable}': this.numberFormat(grandTotal),
        '{sub_total}': this.numberFormat(subTotal),
        '{total_amount}': this.numberFormat(subTotal),
        '{total_before_discount}': this.numberFormat(subTotal),
        '{subtotal}': this.numberFormat(subTotal),
        '{items_amount}': this.numberFormat(subTotal),
        '{discount}': totalDiscountFormatted,
        '{all_discount}': totalDiscountFormatted,
        '{discount_amount}': totalDiscountFormatted,
        '{agent_discount_val}': agentDiscountValFormatted,
        '{products_discount_val}': productsDiscountValFormatted,
        '{paid_amount}': this.numberFormat(paid),
        '{due_amount}': this.numberFormat(due),
        '{currency}': "IQD",
        '{installment_count}': this.installment_count ? this.installment_count : '',
        '{repayment_duration}': this.repayment_duration ? this.repayment_duration : '',
        '{credit_details}': creditDetails,
        '{agent_info}': '',
        '{sales_person}': empName,
        '{employee_name}': empName,
        '{invoice_id}': invNum,
        '{date}': formattedDate,
        '{time}': formattedTime,
        '{note}': this.sales_note ? this.sales_note : '',
        '{barcode}': (this.order_type !== 'sales' || this.sales_or_receiving_type === 'agent') ? (this.barcodeHtml ? this.barcodeHtml : '') : ''
      };

      for (let [k, v] of Object.entries(obj)) {
          html = html.split(k).join(v);
          html = html.split('{' + k + '}').join(v); // Support for double braces
          html = html.split(k.toLowerCase()).join(v);
      }
      
      this.rawHtml = html;
      this.rawHtml = this.rawHtml.split('{app_logo}').join(this.getLogo());
      this.rawHtml = this.rawHtml.split('{logo_source}').join(this.publicPath + '/uploads/logo/logo_technologya.png');
    },
    calculatePaidAmount() {
      if (!this.payment_list_data) return 0;
      return this.payment_list_data.reduce((acc, item) => item.is_active ? acc + item.paid : acc, 0);
    },
    getCustomerOrSupplierInfo() {
      let info = {};
      if (this.order_type === "sales") {
        if (this.sales_or_receiving_type === "agent") {
          info.customerName = this.final_cart.agent_name || this.trans("lang.walk_in_agent") || "عميل عابر";
        } else if (this.final_cart.customer && this.final_cart.customer.first_name) {
          info.customerName = `${this.final_cart.customer.first_name} ${this.final_cart.customer.last_name}`;
          info.customerPhone = this.final_cart.customer.phone_number ? this.final_cart.customer.phone_number : '';
          info.customerAddress = this.final_cart.customer.address ? this.final_cart.customer.address : '';
        } else {
          info.customerName = this.trans("lang.walk_in_customer") || "Walk-in Customer";
        }
      } else {
        if (this.sales_or_receiving_type === "supplier") {
          if (this.final_cart.customer && this.final_cart.customer.first_name) {
            info.customerName = `${this.final_cart.customer.first_name} ${this.final_cart.customer.last_name}`;
            info.customerPhone = this.final_cart.customer.phone_number ? this.final_cart.customer.phone_number : '';
            info.customerAddress = this.final_cart.customer.address ? this.final_cart.customer.address : '';
          } else {
            info.customerName = this.trans("lang.walk_in_supplier") || "Walk-in Supplier";
          }
        } else {
          info.customerName = this.final_cart.transferBranchName;
        }
      }
      return info;
    },
    getLogo() {
      let logo = this.order_type === 'sales' ? this.salesInvoiceLogo : this.purchaseInvoiceLogo;
      return '<div style="width:100%; text-align:right; margin-bottom:15px;">' +
             '<img src="' + this.publicPath + '/uploads/logo/' + logo + '" ' +
             'style="max-height:220px; width:auto; display:inline-block; ' +
             'image-rendering:-webkit-optimize-contrast; image-rendering:crisp-edges; ' +
             'filter:contrast(1.05); -webkit-print-color-adjust:exact;">' +
             '</div>';
    },
    orderProductForLargeInvoice() {
      let orderProducts = '';
      this.final_cart.cart.forEach((element, i) => {
        if (element.orderType !== 'shipment') {
          let name = '<td style="width: 45%; text-align: right; background-color: #ffffff !important; border: 1px solid #004684 !important; padding: 8px 5px !important;">' + (element.productTitle || element.name || 'Item') + '</td>';
          let qty  = '<td style="width: 10%; background-color: #f0f7ff !important; text-align: center; border: 1px solid #004684 !important; padding: 8px 5px !important;">' + parseInt(element.quantity) + '</td>';
          let prc  = '<td style="width: 15%; background-color: #ffffff !important; text-align: center; border: 1px solid #004684 !important; padding: 8px 5px !important;">' + this.numberFormat(element.price) + '</td>';
          let discVal = parseFloat(element.discount || 0);
          let disc = '<td style="width: 10%; background-color: #f0f7ff !important; text-align: center; border: 1px solid #004684 !important; padding: 8px 5px !important;">' + (discVal > 0 ? discVal + '%' : 'لا يوجد خصم') + '</td>';
          let tot  = '<td style="width: 20%; background-color: #ffffff !important; text-align: center; border: 1px solid #004684 !important; font-weight: bold; padding: 8px 5px !important;">' + this.numberFormat(element.calculatedPrice) + ' IQD</td>';
          orderProducts += '<tr>' + name + qty + prc + disc + tot + '</tr>';
        }
      });
      return orderProducts;
    },
    orderProductForSmallInvoice() { return this.orderProductForLargeInvoice(); }
  }
};
</script>
