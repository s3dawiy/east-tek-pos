<template>
    <div>
        <div class="modal-layout-header">
            <div class="row">
                <div class="col-10">
                    <h4 class="m-0" v-if="id">{{ trans('lang.edit_agent') }}</h4>
                    <h4 class="m-0" v-else>{{ trans('lang.add_agent') }}</h4>
                </div>
                <div class="col-2 text-right">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close" @click.prevent>
                        <i class="la la-close icon-modal-cross"></i>
                    </button>
                </div>
            </div>
        </div>

        <div class="modal-layout-content">
            <pre-loader v-if="!hidePreLoader"></pre-loader>

            <form class="form-row" v-else>
                <!-- Name (Required) -->
                <div class="form-group col-md-6">
                    <label for="agent_name">{{ trans('lang.agent_name') }} <span class="text-danger">*</span></label>
                    <input
                        v-validate="'required'"
                        name="agentName"
                        data-vv-as="agent name"
                        id="agent_name"
                        type="text"
                        class="form-control"
                        v-model="agentName"
                        :class="{ 'is-invalid': submitted && errors.has('agentName') }"
                    />
                    <div v-if="submitted && errors.has('agentName')" class="heightError">
                        <small class="text-danger" v-show="errors.has('agentName')">
                            {{ errors.first('agentName') }}
                        </small>
                    </div>
                </div>

                <!-- Discount (Required) -->
                <div class="form-group col-md-6">
                    <label for="agent_discount">{{ trans('lang.agent_discount') }} <span class="text-danger">*</span></label>
                    <input
                        v-validate="'required|decimal|min_value:0|max_value:100'"
                        name="agentDiscount"
                        data-vv-as="discount"
                        id="agent_discount"
                        type="number"
                        step="0.01"
                        min="0"
                        max="100"
                        class="form-control"
                        v-model="agentDiscount"
                        :class="{ 'is-invalid': submitted && errors.has('agentDiscount') }"
                    />
                    <div v-if="submitted && errors.has('agentDiscount')" class="heightError">
                        <small class="text-danger" v-show="errors.has('agentDiscount')">
                            {{ errors.first('agentDiscount') }}
                        </small>
                    </div>
                </div>

                <!-- Phone Number -->
                <div class="form-group margin-top col-md-6">
                    <label for="agent_phone">{{ trans('lang.phone_number') }}</label>
                    <input id="agent_phone" type="text" class="form-control" v-model="agentPhone" />
                </div>

                <!-- Company -->
                <div class="form-group margin-top col-md-6">
                    <label for="agent_company">{{ trans('lang.agent_company') }}</label>
                    <input id="agent_company" type="text" class="form-control" v-model="agentCompany" />
                </div>

                <!-- Address -->
                <div class="form-group margin-top col-md-12">
                    <label for="agent_address">{{ trans('lang.customer_address') }}</label>
                    <input id="agent_address" type="text" class="form-control" v-model="agentAddress" />
                </div>

                <!-- Buttons -->
                <div class="col-12">
                    <button class="btn app-color mobile-btn" type="submit" @click.prevent="save()">
                        {{ trans('lang.save') }}
                    </button>
                    <button class="btn cancel-btn mobile-btn" data-dismiss="modal" @click.prevent>
                        {{ trans('lang.cancel') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>

<script>
import axiosGetPost from "../../../helper/axiosGetPostCommon";

export default {
    props: ["id", "modalID"],
    extends: axiosGetPost,
    data() {
        return {
            agentName: "",
            agentDiscount: 0,
            agentPhone: "",
            agentCompany: "",
            agentAddress: "",
            submitted: false,
        };
    },

    created() {
        if (this.id) {
            this.getAgentData("/agent-data/" + this.id);
        } else {
            this.hidePreLoader = true;
        }
    },

    methods: {
        save() {
            this.submitted = true;
            this.$validator.validateAll().then(result => {
                if (result) {
                    const inputFields = {
                        name:         this.agentName,
                        discount:     this.agentDiscount,
                        phone_number: this.agentPhone,
                        company:      this.agentCompany,
                        address:      this.agentAddress,
                    };

                    if (this.id) {
                        this.postDataMethod("/agent/" + this.id, inputFields);
                    } else {
                        this.postDataMethod("/agent/store", inputFields);
                    }
                }
            });
        },

        getAgentData(route) {
            let instance = this;
            this.setPreLoader(false);
            this.axiosGet(
                route,
                function (response) {
                    instance.agentName     = response.data.name;
                    instance.agentDiscount = response.data.discount;
                    instance.agentPhone    = response.data.phone_number;
                    instance.agentCompany  = response.data.company;
                    instance.agentAddress  = response.data.address;
                    instance.setPreLoader(true);
                },
                function () {
                    instance.setPreLoader(true);
                }
            );
        },

        postDataThenFunctionality(response) {
            $(this.modalID).modal("hide");
            this.$hub.$emit("reloadDataTable");
            this.$emit("newAgent", response.data.agent);
        },

        postDataCatchFunctionality(error) {},
    },
};
</script>
