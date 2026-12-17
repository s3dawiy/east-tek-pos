<template>
    <div>
        <div class="main-layout-card-header-with-button">
            <div class="main-layout-card-content-wrapper">
                <div class="main-layout-card-header-contents">
                    <h5 class="bluish-text m-0">{{ trans('lang.agents') }}</h5>
                </div>
                <div v-if="permission !== 'read_only'" class="main-layout-card-header-contents text-right d-flex justify-content-end">
                    <div class="p-1">
                        <button class="btn btn-primary app-color" data-toggle="modal" data-target="#agent-add-edit-modal" @click="addEditAction('')">
                            {{ trans('lang.add') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!--need to show circle loader component until data table gets loaded-->
        <span v-if="!hasData(tableOptions)">
            <pre-loader></pre-loader>
        </span>
        <span v-else>
            <datatable-component class="main-layout-card-content" :options="tableOptions"
                                 exportFileName="agents"
                                 :tab_name="tabName"
                                 :route_name="routeName"></datatable-component>
        </span>

        <!-- Add/Edit Modal -->
        <div class="modal fade" id="agent-add-edit-modal" role="dialog" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered short-modal-dialog" role="document">
                <agent-create-edit class="modal-content" v-if="isActive" :id="selectedItemId" :modalID="modalID"></agent-create-edit>
            </div>
        </div>

        <!-- Delete Confirmation Modal -->
        <confirmation-modal
            id="confirm-delete"
            :message="'agent_deleted_permanently'"
            :firstButtonName="'yes'"
            :secondButtonName="'no'"
            @confirmationModalButtonAction="confirmationModalButtonAction">
        </confirmation-modal>
    </div>
</template>

<script>
    import axiosGetPost from '../../../helper/axiosGetPostCommon';

    export default {
        props: ['permission'],
        extends: axiosGetPost,
        data() {
            return {
                tabName: 'agents',
                routeName: 'contacts',
                tableOptions: {
                    tableName: 'agent',
                    columns: [
                        {title: 'lang.agent_name',      key: 'name',         type: 'text',       sortable: true},
                        {title: 'lang.agent_company',   key: 'company',      type: 'text',       sortable: true},
                        {title: 'lang.phone_number',    key: 'phone_number', type: 'text',       sortable: true},
                        {title: 'lang.agent_discount',  key: 'discount',     type: 'text',       sortable: true},
                        (this.permission !== 'read_only' ? {
                            title: 'lang.action',
                            type: 'component',
                            key: 'action',
                            componentName: 'agent-action-component'
                        } : {})
                    ],
                    source: '/agent-list',
                    right_align: 'action',
                },
                modalID: '#agent-add-edit-modal',
                hasData: value => {
                    return !_.isEmpty(value) ? true : false;
                },
            };
        },

        mounted() {
            let instance = this;

            this.$hub.$on('viewAgentEdit', function (id) {
                instance.addEditAction(id);
            });

            this.modalCloseAction(this.modalID);
        },

        methods: {
            confirmationModalButtonAction() {
                this.deleteDataMethod('/agent/delete/' + this.deleteID, this.deleteIndex);
            },
        },
    }
</script>
