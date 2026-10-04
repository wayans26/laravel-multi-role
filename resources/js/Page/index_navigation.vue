<template>
    <aside class="blink-sidebar">
        <router-link :to="{ name: 'welcome' }" class="blink-brand"><img src="/blinkit.svg" alt="" width="38"
                height="38">BlinkIT<span class="brand-dot">.</span></router-link>
        <button class="mobile-nav-toggle btn btn-outline-light" @click="expanded = !expanded" :aria-expanded="expanded"
            aria-controls="workspace-navigation">Menu <i class="fa fa-bars" aria-hidden="true"></i></button>
        <nav id="workspace-navigation" :class="{ expanded }" aria-label="Main navigation">
            <p class="nav-caption">WORKSPACE</p>
            <router-link class="nav-item" :to="{ name: 'welcome' }" @click="expanded = false"><i class="fa fa-home"
                    aria-hidden="true"></i>Overview</router-link>
            <section v-for="(group, index) in globalNavigation" :key="`${group.parent}-${index}`" class="nav-group">
                <button type="button" class="nav-group-toggle" :class="{ 'nav-group-active': hasActivePage(group) }"
                    :aria-expanded="isGroupOpen(index)" :aria-controls="groupPanelId(index)"
                    @click="toggleGroup(index)">
                    <i :class="group.icon || 'fa fa-folder-o'" aria-hidden="true"></i>
                    <span>{{ group.parent }}</span>
                    <i class="fa fa-chevron-down nav-group-chevron" aria-hidden="true"></i>
                </button>
                <Transition name="nav-collapse">
                    <div v-show="isGroupOpen(index)" :id="groupPanelId(index)" class="nav-group-items">
                        <router-link v-for="item in group.child" :key="item.page_name" class="nav-item"
                            :to="{ name: item.page_name }" @click="expanded = false">
                            {{ item.name }}<span class="nav-arrow" aria-hidden="true">↗</span>
                        </router-link>
                    </div>
                </Transition>
            </section>
            <button class="nav-item logout-button" :disabled="busy" @click="signOut"><i class="fa fa-sign-out"
                    aria-hidden="true"></i>{{ busy ? 'Signing out…' : 'Sign out' }}</button>
        </nav>
    </aside>
</template>
<script>
import { logout } from '../utils/http.js';
export default {
    data: () => ({ expanded: false, busy: false, openGroups: {} }),
    watch: {
        '$route.name': {
            immediate: true,
            handler() { this.openActiveGroup(); },
        },
        globalNavigation: {
            deep: true,
            handler() { this.openActiveGroup(); },
        },
    },
    methods: {
        groupPanelId(index) { return `nav-group-items-${index}`; },
        isGroupOpen(index) { return Boolean(this.openGroups[index]); },
        hasActivePage(group) { return group.child.some(item => item.page_name === this.$route.name); },
        toggleGroup(index) { this.openGroups[index] = !this.isGroupOpen(index); },
        openActiveGroup() {
            this.globalNavigation.forEach((group, index) => {
                if (this.hasActivePage(group)) this.openGroups[index] = true;
            });
        },
        async signOut() {
            const result = await this.$swal({ title: 'Sign out of BlinkIT?', icon: 'question', showCancelButton: true, confirmButtonText: 'Sign out' });
            if (!result.isConfirmed) return;
            this.busy = true;
            try { await logout(); }
            catch { this.$swal({ icon: 'error', text: 'Unable to sign out. Please try again.' }); }
            finally { this.busy = false; }
        },
    },
};
</script>
