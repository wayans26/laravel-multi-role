<template>
    <div class="auth-layout">
        <section class="auth-story">
            <a class="blink-brand" href="/auth/login"
                ><img
                    src="/blinkit.svg"
                    alt=""
                    width="42"
                    height="42"
                />BlinkIT.</a
            >
            <div>
                <span class="eyebrow">LESS FRICTION. MORE FOCUS.</span>
                <h1>Good work<br />starts here<span>.</span></h1>
                <p>
                    A thoughtful workspace for your people,<br />permissions,
                    and possibilities.
                </p>
                <div class="auth-art" aria-hidden="true">
                    <span>↗</span><i></i><b>Make it happen.</b>
                </div>
            </div>
            <span class="auth-caption">YOUR NEXT CHAPTER, ORGANIZED.</span>
        </section>
        <main class="auth-main"><router-view /><landing-footer /></main>
        <div v-if="globalLoader.show" class="loader-container" role="status">
            <div class="spinner-border text-primary">
                <span class="visually-hidden">Loading...</span>
            </div>
        </div>
    </div>
</template>
<script>
import landingFooter from "../components/landing_footer.vue";
export default { components: { landingFooter } };
</script>
