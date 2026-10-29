const { Application, Context, Data: { Criteria }} = Shopware;

export default {
    id: 'postnlLocaleLanguage',

    state: () => ({
        locales: {},
    }),

    actions: {
        addLanguage(locale, languageId ) {
            if (locale in this.locales) {
                return;
            }

            this.locales[locale] = languageId;
        },

        getLastKnownLanguageId() {
            const locale = Application.getContainer('factory').locale.getLastKnownLocale();

            if(!this.locales[locale]) {
                this.loadLanguageForLocale(locale)
                    .then(languageId => this.addLanguage(locale, languageId));
            }

            return this.locales[locale];
        },

        loadLanguageForLocale(locale) {
            const criteria = new Criteria();
            criteria.addFilter(Criteria.equals('locale.code', locale));

            return Application
                .getContainer('service')
                .repositoryFactory
                .create('language')
                .searchIds(criteria, Context.api)
                .then(result => result.data[0]);
        }
    },
};
