<!--suppress ALL -->
<template>
    <div>
        <div class="main-layout-wrapper">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb bg-transparent m-0">
                    <li class="breadcrumb-item">
                        <span>{{trans('lang.agent_details')}}</span>
                        <span><a href="#" @click="goBack">({{trans('lang.back_page')}})</a></span>
                    </li>
                </ol>
            </nav>
            <div class="container-fluid p-0">
                <div class="row">
                    <div class="col-12 col-md-4 col-lg-4 col-xl-3 pr-md-0">
                        <div class="main-layout-card mb-sm-2">
                            <div class="main-layout-card-header">
                                <div class="main-layout-card-content-wrapper">
                                    <div class="main-layout-card-header-contents">
                                        <h5 class="bluish-text m-0">{{ trans('lang.agent_details') }}</h5>
                                    </div>
                                </div>
                            </div>
                            <div class="main-layout-card-content pb-0 mb-0">
                                <div class="text-center">
                                    <img class="img-fluid profile-image rounded-circle avatar mb-4"
                                         :src="publicPath+'/uploads/profile/'+agent.avatar" alt="Agent Image" width="50%">
                                </div>
                            </div>
                            <div class="main-layout-card-content pt-0 mt-0">
                                <div class="text-center user-name-text">
                                    <div class="card text-center">
                                        <div class="card-header">
                                            <h5>{{ trans('lang.agent_info') }}</h5>
                                        </div>
                                        <div class="contact-person-info">
                                            <p class="cursor-text" v-if="agent.fullName">
                                                <i class="fa fa-check"></i> {{ agent.fullName }}
                                            </p>
                                            <p class="cursor-text" v-if="agent.email">
                                                <i class="la la-envelope"></i> {{agent.email }}
                                            </p>
                                            <p class="cursor-text" v-if="agent.phone_number">
                                                <i class="la la-phone"></i> {{agent.phone_number }}
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-md-8 col-lg-8 col-xl-9">
                        <div class="main-layout-card">
                            <div class="main-layout-card-header" style="padding: .76rem;">
                                <div class="main-layout-card-content-wrapper">
                                    <div class="main-layout-card-header-contents">
                                        <h5 class="bluish-text m-0 ml-1 pl-2">{{ trans('lang.agent_sales_records') }}</h5>
                                    </div>
                                    <div class="main-layout-card-header-contents text-right d-flex justify-content-end">
                                        <div class="p-1 btn-padding">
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
            <datatable-component class="main-layout-card-content p-0 pb-5"
                                                     :options="tableOptions"
                                                     :exportData="exportToVue"
                                 :exportPdfData="exportToPdf"
                                 :pdfReportTitle="pdfReportTitle || 'Report'"
                                 :companyInfo="companyInfo"
                                                     exportFileName="agent_record"
                                                     @resetStatus="resetExportValue"
                                 @resetPdfStatus="resetPdfValue">
                                </datatable-component>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Modal -->
        <div class="modal fade" id="due-amount-edit-modal" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered short-modal-dialog" role="document">
                <cart-due-payment
                        class="modal-content"
                        v-if="isActive"
                        :rowdata="selectedItemId"
                        :orderType="order_type"
                        :modalID="modalID"
                        :modalTitle="trans('lang.due_total')"
                        @cartItemsToStore = "cartItemsToStore">
                </cart-due-payment>
            </div>
        </div>
    </div>
</template>
<script>

    import axiosGetPost from '../../helper/axiosGetPostCommon';
    import ReportPdfMixin from './ReportPdfMixin';

    export default {
        props: ["agent", "tab_name", "route_name"],
        extends: axiosGetPost,
        mixins: [ReportPdfMixin],
        data() {
            return {
                profile: [],
                isActive: false,
                isActiveAttributeModal: false,
                selectedItemId: '',
                order_type : '',
                modalID: '#due-amount-edit-modal',
                tabName: '',
                routeName: '',
                hidePreLoader: false,
                tableOptions: {
                    tableName: 'products',
                    columns: [
                        {title: 'lang.sales_id', key: 'id', type: 'text', sortable: true},
                        {title: 'lang.sales_date', key: 'date', type: 'text', sortable: true},
                        {title: 'lang.sold_by', key: 'sold_by', type: 'text', sortable: true},
                        {title: 'lang.item_purchased', key: 'item_purchased', type: 'text', sortable: false},
                        {title: 'lang.subtotal', key: 'sub_total', type: 'text', sortable: false},
                        {title: 'lang.tax', key: 'tax', type: 'text', sortable: false},
                        {title: 'lang.discount', key: 'discount', type: 'text', sortable: false},
                        {title: 'lang.total', key: 'total', type: 'text', sortable: false},
                        {title: 'lang.due', key: 'due_amount', type: 'text', sortable: false},
                        {
                            title: 'lang.action',
                            type: 'component',
                            componentName: 'sales-report-action-component'
                        }
                    ],
                    source: '/agent-purchase-report/' + this.agent.id,
                    search: true,
                    formatting: ['total', 'sub_total', 'tax', 'discount', 'due_amount'],
                    dateFormatting: ['date'],
                    right_align: ['sub_total', 'item_purchased', 'tax', 'discount', 'total', 'due_amount'],
                    summary: true,
                    sortedBy:'id',
                    sortedType:'DESC',
                    summation: ['item_purchased','sub_total','tax', 'discount','total', 'due_amount'],
                    summationKey: ['id'],
                    filters: [
                        {title: 'lang.date_range', key: 'date_range', type: 'date_range'},
                        {title:'lang.payment_type', type:'dropdown',key:'payment_type',options:[
                                {text: 'lang.all', value: 'all', selected: true},
                                {text: 'lang.paid', value: 'paid'},
                                {text: 'lang.due', value: 'due'},
                            ]
                        }
                    ]
                },
                buttonLoader:false,
                isDisabled:false,
                exportToVue: false,
            }
        },
        created() {
            this.loadCompanyInfo();
        },
        mounted() {
            let instance = this;

            this.modalCloseAction(this.modalID);

            $('#attributes-add-edit-modal').on('hidden.bs.modal', function (e) {
                instance.isActiveAttributeModal = false;
                $('body').addClass('modal-open');
            });

            this.tabName = this.tab_name;
            this.routeName = this.route_name;
            this.routeNameForDetail='agent/'+this.agent.id;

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
cartItemsToStore(cartItemsToStore){
                let instance = this;
                instance.hideSalesReturnsPreLoader = false;
                cartItemsToStore.paymentType = 'credit';

                instance.axiosGETorPOST(
                    {
                        url: '/save-due-amount',
                        postData: {cartItemsToStore},
                    },
                    (success, responseData) => {

                        if (success) //response after then function
                        {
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
            },

            goBack() {
                let instance = this;
                instance.redirect(`/${this.routeName}?tab_name=${this.tabName}&&route_name=${this.routeName}`);
            }


        }
    }
</script>


