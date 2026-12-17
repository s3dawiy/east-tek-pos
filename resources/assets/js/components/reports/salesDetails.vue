<template>
    <div>
        <span v-if="!hasData(tableOptions)">
            <pre-loader></pre-loader>
        </span>
        <span v-else>
            <!--Export Button-->
            <div class="main-layout-card-header-with-button">
                <div class="main-layout-card-content-wrapper">
                    <div class="main-layout-card-header-contents">
                        <h5 class="m-0">{{ trans('lang.sales_details') }}</h5>
                    </div>
                    <div class="main-layout-card-header-contents text-right">
                        <div class="btn-group" role="group">
                               
                        <div class="p-1">
                              <button class="btn btn-success" @click.prevent="exportStatus" :disabled="isDisabled">
                                  <i class="fa fa-file-excel-o"></i> Excel
                              </button>
                          </div>
                          <div class="p-1">
                              <button class="btn btn-danger" @click.prevent="exportPdfStatus" :disabled="pdfIsDisabled">
                                  <i class="fa fa-file-pdf-o"></i> PDF
                              </button>
                          </div>
        
                               </div>
                        </div>
                    </div>
                </div>
            <!--Export Button end-->
            <datatable-component class="main-layout-card-content"
                                 :options="tableOptions"
                                 :exportData="exportToVue"
                                 :exportPdfData="exportToPdf"
                                 :pdfReportTitle="pdfReportTitle || 'Report'"
                                 :companyInfo="companyInfo"
                                 :tab_name="tabName"
                                 :route_name="routeName"
                                 exportFileName="sales" @resetStatus="resetExportValue"
                                 @resetPdfStatus="resetPdfValue"></datatable-component>

         </span>
    </div>
</template>
<script>
import axiosGetPost from '../../helper/axiosGetPostCommon';
    import ReportPdfMixin from './ReportPdfMixin';
export default {
    props: ['permission'],
    extends: axiosGetPost,
        mixins: [ReportPdfMixin],
    data() {
        return {
            isActive: false,
            isActiveAttributeModal: false,
            selectedItemId: '',
            modalID: '#due-amount-edit-modal',
            order_type: 'sales',
            hidePreLoader: false,
            exportToVue: false,
            buttonLoader: false,
            isDisabled: false,
            isActiveText: false,
            tabName: 'sales_details_report',
            routeName: 'reports',
            tableOptions: {},
                companyInfo: {},
            hasData: value => {
                return !_.isEmpty(value)
            }
        }
    },
    created() {
        this.getSalesReport();
        this.loadCompanyInfo();
        },
    mounted() {
        let instance = this;

        this.modalCloseAction(this.modalID);

        $('#attributes-add-edit-modal').on('hidden.bs.modal', function (e) {
            instance.isActiveAttributeModal = false;
            $('body').addClass('modal-open');
        });
        this.$hub.$on('viewSalesReportEdit', function (rowdata) {
            instance.addEditAction(rowdata);
        });
    },
    methods: {
        
            loadCompanyInfo() {
                let instance = this;
                instance.axiosGet('/settings', function (response) {
                    if (response.data && response.data.data) {
                        const s = response.data.data;
                        instance.companyInfo = {
                            name:    s.company_name || s.name    || 'East-Tek',
                            address: s.company_address || s.address || '',
                            phone:   s.company_phone   || s.phone   || '',
                            logo:    s.logo_base64 || null,
                        };
                    }
                }, function () {});
            },
getSalesReport() {
            let instance = this;
            instance.axiosGet('/sales-details-filter',
                function (response) {
                    if (response.data) {
                        /*Appending cash register static value(All) with dynamic cash register title from db*/
                        let brands = [{text: 'All', value: 'all', selected: true}, ...response.data.brands],
                            categories = [{text: 'All', value: 'all', selected: true}, ...response.data.categories],
                            groups = [{text: 'All', value: 'all', selected: true}, ...response.data.groups],
                            allInvoiceId = [{text: 'All', value: 'all', selected: true}, ...response.data.allInvoiceId];
                        instance.tableOptions = {

                            tableName: 'products',
                            columns: [
                                {
                                    title: 'lang.invoice_id',
                                    key: 'invoice_id',
                                    sortable: true
                                },
                                {title: 'lang.items', key: 'title', type: 'text', sortable: false},
                                {title: 'lang.item_purchased', key: 'quantity', type: 'text', sortable: false},
                                {title: 'lang.sub_total', key: 'sub_total', type: 'text', sortable: false},
                            ],
                            source: '/all-sales-details',
                            summary: true,
                            search: true,
                            sortedBy: 'id',
                            sortedType: 'DESC',
                            formatting: ['sub_total'],
                            dateFormatting: ['date'],
                            right_align: ['quantity', 'sub_total'],
                            summation: ['item_purchased', 'total'],
                            summationKey: ['invoice_id'],
                            filters: [
                                {title: 'lang.date_range', key: 'date_range', type: 'date_range'},
                                {
                                    title: 'lang.category',
                                    key: 'categories',
                                    type: 'dropdown',
                                    languageType: "raw",
                                    options: categories
                                },
                                {
                                    title: 'lang.brand',
                                    key: 'brands',
                                    type: 'dropdown',
                                    languageType: "raw",
                                    options: brands
                                },
                                {
                                    title: 'lang.group',
                                    key: 'groups',
                                    type: 'dropdown',
                                    languageType: "raw",
                                    options: groups
                                },
                                {
                                    title: 'lang.invoice_id',
                                    key: 'allInvoiceId',
                                    type: 'dropdown',
                                    languageType: "raw",
                                    options: allInvoiceId
                                },
                                {
                                    title: 'lang.sales_type', type: 'dropdown', key: 'sales_type', options: [
                                        {text: 'lang.all', value: 'all', selected: true},
                                        {text: 'lang.sold_to_customer', value: 'customer'},
                                        {text: 'lang.internal_sales', value: 'internal'},
                                        {text: 'lang.internal_transfer', value: 'internal-transfer'},
                                        {text: 'lang.sales_returns', value: 'returns'},
                                    ]
                                },
                            ]
                        }
                    }
                    instance.setPreLoader(true);
                },
                function () {
                    instance.setPreLoader(true);
                },
            );
        },
        cartItemsToStore(cartItemsToStore) {
            let instance = this;
            instance.hideSalesReturnsPreLoader = false;
            cartItemsToStore.paymentType = 'credit';
            instance.axiosGETorPOST(
                {
                    url: '/save-due-amount',
                    postData: {cartItemsToStore},
                },
                (success, responseData) => {

                    if (success) {
                        instance.hideSalesReturnsPreLoader = true;
                        instance.showSuccessAlert(responseData.message);

                        $(`${this.modalID}`).modal('hide');
                        instance.$hub.$emit('reloadDataTable');

                    } else {
                        instance.hideSalesReturnsPreLoader = true;
                        $(`${this.modalID}`).modal('hide');
                    }
                }
            );
        },
        getActiveAttributeModal(isActive) {
            this.isActiveAttributeModal = isActive;
        },
        exportStatus() {
            this.exportToVue = true;
            this.buttonLoader = true;
            this.isDisabled = true;
        },
        resetExportValue(value) {
            this.exportToVue = value;
            this.buttonLoader = false;
            this.isDisabled = false;
        }
    }
}
</script>

