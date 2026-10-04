import { createApp, reactive } from "vue";
import master from "../Page/index.vue";
import router from "../Router/index_route.js";
import VueSweetalert2 from "vue-sweetalert2";
import "sweetalert2/dist/sweetalert2.min.css";
import vSelect from "vue-select";
import "vue-select/dist/vue-select.css";
import axios from "../utils/http.js";
import "../utils/ui.js";
import breadCrumb from "../components/breadCrumb.vue";

const app = createApp(master);
const globalLoader = reactive({ show: true });
const globalBreadcrumb = reactive({ menu_group: "", menu_sub_group: "" });
const navigation = reactive([]);
Object.assign(app.config.globalProperties, {
    globalLoader,
    globalBreadcrumb,
    globalNavigation: navigation,
});
let navigationReady;
router.beforeEach(async (to) => {
    globalLoader.show = true;
    try {
        navigationReady ??= axios
            .post("/api/v1/web/user/navigation/get")
            .then(({ data }) => {
                navigation.splice(
                    0,
                    navigation.length,
                    ...data.data
                        .map((group) => ({
                            ...group,
                            child: group.child.filter((child) =>
                                router.hasRoute(child.page_name),
                            ),
                        }))
                        .filter((group) => group.child.length),
                );
            })
            .catch((error) => {
                navigationReady = null;
                throw error;
            });
        await navigationReady;
        const { data } = await axios.post("/api/v1/web/auth/user/check", {
            page: to.meta.parent,
        });
        Object.assign(globalBreadcrumb, {
            menu_group: data.data?.menu_group || "Workspace",
            menu_sub_group: data.data?.menu_sub || "Overview",
        });
        document.title = `${globalBreadcrumb.menu_sub_group || "Overview"} | BlinkIT Project`;
        return true;
    } catch (error) {
        if (error.response?.status === 403) {
            return to.name === "welcome" ? false : { name: "welcome" };
        }
        if (![401, 419].includes(error.response?.status)) {
            app.config.globalProperties.$swal?.({
                icon: "error",
                text: "Unable to connect. Please reload and try again.",
            });
        }
        return false;
    } finally {
        globalLoader.show = false;
    }
});
app.use(VueSweetalert2);
app.use(router);
app.component("v-select", vSelect);
app.component("breadCrumb", breadCrumb);
app.mount("#app");
