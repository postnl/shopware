import template from "./postnl-memo-active-icon.html.twig";
import "./postnl-memo-active-icon.scss";

export default {
    template,

    props: {
        active: {
            type: Boolean,
            required: true
        }
    },

    computed: {
        iconBindings() {
            return {
                name: this.active ? "regular-checkmark-xs" : "regular-times-s",
                class: this.active ? "is--active" : "is--inactive"
            }
        }
    }
};