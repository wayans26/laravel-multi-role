import axios from "axios";

export const tokenKey = "blinkit_token";
localStorage.removeItem("token");
axios.defaults.withCredentials = true;
axios.defaults.withXSRFToken = true;
axios.defaults.headers.common.Accept = "application/json";
axios.defaults.headers.common["X-Requested-With"] = "XMLHttpRequest";

let csrfReady;
export function prepareCsrf() {
    csrfReady ??= axios.get("/sanctum/csrf-cookie").catch((error) => {
        csrfReady = null;
        throw error;
    });
    return csrfReady;
}

axios.interceptors.request.use(async (config) => {
    const url = new URL(config.url, location.origin);
    if (
        url.origin === location.origin &&
        url.pathname.startsWith("/api/v1/web/")
    ) {
        if (!["get", "head", "options"].includes(config.method?.toLowerCase()))
            await prepareCsrf();
        const token = sessionStorage.getItem(tokenKey);
        if (token) config.headers.Authorization = `Bearer ${token}`;
    }
    return config;
});

export function handleAuthFailure(status) {
    if ([401, 419].includes(status) && location.pathname.startsWith("/user/")) {
        sessionStorage.removeItem(tokenKey);
        location.replace("/auth/login");
    }
}
axios.interceptors.response.use(
    (response) => response,
    (error) => {
        handleAuthFailure(error.response?.status);
        if (error.response?.status === 419) csrfReady = null;
        return Promise.reject(error);
    },
);

export async function logout() {
    await axios.post("/api/v1/web/auth/logout");
    sessionStorage.removeItem(tokenKey);
    location.replace("/auth/login");
}

export default axios;
