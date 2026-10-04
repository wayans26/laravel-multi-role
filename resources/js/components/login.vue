<template>
    <section class="auth-form">
        <span class="eyebrow">WELCOME BACK</span>
        <h2>Sign in to BlinkIT</h2>
        <p class="auth-description">Your workspace is ready when you are.</p>
        <form @submit.prevent="login">
            <div v-if="error" class="alert alert-danger" role="alert">
                {{ error }}
            </div>
            <div class="mb-4">
                <label class="form-label" for="username">Username</label
                ><input
                    id="username"
                    v-model="username"
                    class="form-control"
                    autocomplete="username"
                    placeholder="Enter your username"
                    required
                    autofocus
                />
            </div>
            <div class="mb-3">
                <label class="form-label" for="password">Password</label
                ><input
                    id="password"
                    v-model="password"
                    type="password"
                    class="form-control"
                    autocomplete="current-password"
                    placeholder="Enter your password"
                    required
                />
            </div>
            <div class="text-end mb-4">
                <router-link :to="{ name: 'forgot_password' }"
                    >Forgot password?</router-link
                >
            </div>
            <button class="btn btn-primary w-100" :disabled="loading">
                {{ loading ? "Signing in…" : "Sign in" }}
                <span aria-hidden="true">→</span>
            </button>
        </form>
        <p class="auth-help">
            Need an account? Contact your workspace administrator.
        </p>
    </section>
</template>
<script>
import axios, { tokenKey } from "../utils/http.js";
export default {
    data: () => ({ username: "", password: "", error: "", loading: false }),
    methods: {
        async login() {
            this.loading = true;
            this.error = "";
            try {
                const { data } = await axios.post("/api/v1/web/auth/login", {
                    username: this.username,
                    password: this.password,
                });
                sessionStorage.setItem(tokenKey, data.data.token);
                location.replace("/user/redirect");
            } catch (error) {
                this.error =
                    error.response?.data?.message ||
                    "Unable to connect. Please try again.";
            } finally {
                this.loading = false;
            }
        },
    },
    async mounted() {
        this.globalLoader.show = false;
        if (sessionStorage.getItem(tokenKey)) {
            try {
                await axios.post("/api/v1/web/auth/login/check");
                location.replace("/user/redirect");
            } catch {
                sessionStorage.removeItem(tokenKey);
            }
        }
    },
};
</script>
