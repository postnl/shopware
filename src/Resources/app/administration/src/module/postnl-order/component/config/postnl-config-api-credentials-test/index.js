import template from "./postnl-config-api-credentials-test.html.twig";
import './postnl-config-api-credentials-test.scss';

const { Mixin } = Shopware;

export default {
    template,

    inject: [
        'PostNlApiCredentialsService',
    ],

    mixins: [
        Mixin.getByName('notification'),
        Mixin.getByName('postnl-memo-config-access'),
    ],

    data() {
        return {
            isLoading: false,
            testResult: null,
        }
    },

    computed: {
        canTest() {
            const productionApiKey = this.getConfigItem('productionApiKey');
            const sandboxApiKey = this.getConfigItem('sandboxApiKey');
            const customerData = this.getJsonConfigItem('customerData');

            return (productionApiKey || sandboxApiKey) && customerData.customerNumber && customerData.customerCode;
        },

        flippedResult() {
            if(!this.testResult) {
                return null;
            }

            return Object.entries(this.testResult).reduce((acc, [env, versions]) => {
                Object.entries(versions).forEach(([version, enabled]) => {
                    // Initialize the version object if it doesn't exist yet
                    if (!acc[version]) acc[version] = {};
                    // Assign the boolean value to the environment key
                    acc[version][env] = enabled;
                });
                return acc;
            }, {});
        },

        gridResult() {
            if(!this.testResult) {
                return null;
            }

            return Object.entries(this.flippedResult).map(([version, environments]) => ({version, ...environments}))
        },

        gridColumns() {
            return [
                {property: 'version', label: 'API', width: '50px', align: 'right'},
                {property: 'production', label: 'Production key', width: '150px', align: 'center'},
                {property: 'sandbox', label: 'Sandbox key', width: '150px', align: 'center'},
            ];
        },

    },

    methods: {
        onTestButtonClicked() {
            if(!this.canTest) {
                return;
            }

            this.isLoading = true;

            const productionApiKey = this.getConfigItem('productionApiKey');
            const sandboxApiKey = this.getConfigItem('sandboxApiKey');
            const customerData = this.getJsonConfigItem('customerData');

            return this.PostNlApiCredentialsService
                .checkCredentials(productionApiKey, sandboxApiKey, customerData)
                .then((response) => this.testResult = response)
                .catch(() => {
                    this.createNotificationError({
                        title: this.$t('global.default.error'),
                        message: this.$t('global.notification.unspecifiedSaveErrorMessage'),
                    });
                })
                .finally(() => this.isLoading = false)
        }
    }
}