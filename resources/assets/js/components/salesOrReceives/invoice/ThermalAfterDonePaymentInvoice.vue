<template>
    <div style="visibility: hidden; height: 0 !important; overflow-y: hidden; padding: 0 10px !important;">
        <div id="printMe" :data-sales-return="sales_or_return_type" v-html="rawHtml"/>
    </div>

</template>

<script>
import axiosGetPost from "../../../helper/axiosGetPostCommon";
import AppFunction from "../../../js/AppFuntion";

export default {
    name: "ThermalAfterDonePaymentInvoice.vue",
    extends: axiosGetPost,
    props: [
        'printInvoice',
        'rawHtml',
        'invoiceSize',
        'sales_or_return_type'
    ],
    data() {
        return {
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
        printInvoice: function (newVal) {
            if (newVal) {
                this.printReceipt();
            }
        }
    },
    methods: {
        printReceipt() {
            let parent = this.$parent;
            let invNum = parent.invoiceID || (parent.finalCart ? parent.finalCart.invoice_id : '') || 'Draft';
            let dateStr = (parent.finalCart && parent.finalCart.date) ? parent.finalCart.date : new Date().toISOString().slice(0, 10);
            let title = 'Invoice_' + invNum + '_' + dateStr;
            
            let oldTitle = document.title;
            document.title = title;
            this.printOptions.documentTitle = title;
            
            printJS(this.printOptions);
            
            setTimeout(() => {
                document.title = oldTitle;
            }, 1000);
            
            this.$emit('resetGetInvoice', false);
        },
    }

}
</script>
