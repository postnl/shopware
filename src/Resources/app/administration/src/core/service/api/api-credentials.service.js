import PostNlApiService from "../postnl-api.service";

export default class ApiCredentialsService extends PostNlApiService
{
    constructor(httpClient, loginService, apiBasePath = 'credentials') {
        super(httpClient, loginService, apiBasePath);
        this.name = 'PostNlApiCredentialsService'
    }

    checkCredentials(productionKey, sandboxKey, customerData) {
        return this.post('test', {
            productionKey,
            sandboxKey,
            customerNumber: customerData?.customerNumber,
            customerCode: customerData?.customerCode,
        })
    }
}
