<template>
    <div style="display:none">
        <div id="cart-print">
            <span v-html="rawHtml"></span>
        </div>
    </div>
</template>
<script>


import axiosGetPost from '../../../helper/axiosGetPostCommon';
import AppFunction from "../../../js/AppFuntion";

export default {
    extends: axiosGetPost,
    props: [
        'printInvoice',
        'rawHtml',
    ],
    data() {
        return {
            printOptions: {
                printable: 'cart-print',
                type: 'html',
                maxWidth: '',
                scanStyles: false,
                css: [
                    AppFunction.getAppUrl('css/app.css'),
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