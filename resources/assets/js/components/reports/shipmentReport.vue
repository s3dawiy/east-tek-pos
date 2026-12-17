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
                        <h5 class="m-0">{{ trans('lang.shipment_report') }}</h5>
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
                                 :exportFileName="trans('lang.taxes')"
                                 @resetStatus="resetExportValue"
                                 @resetPdfStatus="resetPdfValue">
            </datatable-component>
        </span>
    </div>
</template>

<script>

import axiosGetPost from '../../helper/axiosGetPostCommon';
    import ReportPdfMixin from './ReportPdfMixin';

export default {

    extends: axiosGetPost,
        mixins: [ReportPdfMixin],

    data() {
        return {
            exportToVue: false,
            isActive: false,
            selectedItemId: '',
            tableOptions: {},
                companyInfo: {},
            buttonLoader: false,
            isDisabled: false,
            isActiveText: false,
            hasData: value => {
                return !_.isEmpty(value)
            },
        }
    },
    created() {
        let instance = this;
        instance.getData();
        this.loadCompanyInfo();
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
getData() {
            let instance = this;
            instance.axiosGet('/branch-list',
                function (response) {
                    if (response.data) {
                        let branches = [{text: 'All', value: 'all', selected: true}, ...response.data];
                        instance.tableOptions = {
                            tableName: 'taxes',
                            columns: [
                                {
                                    title: "lang.invoice_id",
                                    key: "invoice_id",
                                    type: "text",
                                    sortable: true
                                },
                                {
                                    title: "lang.shipping_area",
                                    key: "area_name",
                                    type: "text",
                                    sortable: true
                                },
                                {
                                    title: "lang.address",
                                    key: "shipping_address",
                                    type: "text",
                                    sortable: true
                                },
                                {
                                    title: "lang.shipping_cost",
                                    key: "price",
                                    type: "text",
                                    sortable: true
                                },
                                {
                                    title: "lang.branch",
                                    key: "branch_name",
                                    type: "text",
                                    sortable: true
                                },
                                {
                                    title: "lang.status",
                                    key: "status",
                                    type: "text",
                                    sortable: false,
                                },
                            ],
                            source: '/shipment-report',
                            search: true,
                            sortedBy: 'id',
                            sortedType: 'DESC',
                            formatting: ['price'],
                            filters: [
                                {
                                    title: 'lang.date_range', key: 'date_range', type: 'date_range'
                                },
                                {
                                    title: 'lang.type', key: 'type', type: 'dropdown', options: [
                                        {text: 'lang.all', value: 'all', selected: true},
                                        {text: 'lang.pending', value: 'pending'},
                                        {text: 'lang.on_the_way', value: 'on the way'},
                                        {text: 'lang.delivered', value: 'delivered'},
                                        {text: 'lang.packet', value: 'packet'},
                                        {text: 'lang.cancelled', value: 'cancelled'}
                                    ]
                                },
                                {
                                    title: 'lang.branch',
                                    key: 'branch',
                                    type: 'dropdown',
                                    languageType: "raw",
                                    options: branches
                                },

                            ]
                        }
                    }
                    instance.setPreLoader(true);
                },
                function () {
                    instance.setPreLoader(true);
                }
            );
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

