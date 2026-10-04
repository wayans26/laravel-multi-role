<template>
    <div class="admin-shell">
        <a class="skip-link" href="#main-content">Skip to content</a>
        <landing-navigation />
        <div class="workspace">
            <header class="workspace-header">
                <div><span class="eyebrow">BLINKIT PROJECT</span><p class="mb-0">Your workspace, organized.</p></div>
                <span class="workspace-badge"><span></span> Administration</span>
            </header>
            <main id="main-content" class="workspace-main" tabindex="-1"><router-view /></main>
            <landing-footer />
        </div>
        <div v-if="globalLoader.show" class="loader-container" role="status" aria-label="Loading">
            <div class="spinner-border text-primary"><span class="visually-hidden">Loading...</span></div>
        </div>
    </div>
</template>
<script>
import landingNavigation from './index_navigation.vue';
import landingFooter from '../components/landing_footer.vue';
export default { components: { landingNavigation, landingFooter } };
</script>
