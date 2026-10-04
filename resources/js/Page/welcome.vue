<template>
    <section class="overview-heading"><span class="eyebrow">YOUR CONTROL CENTER</span><h1>Make room for<br><span>better work.</span></h1><p>Keep your people, access, and navigation in sync.<br>Everything you need to manage your workspace, right here.</p><span class="overview-decoration" aria-hidden="true">✳</span></section>
    <div class="section-title"><h2>Workspace essentials</h2><span>Choose where to begin</span></div>
    <div class="overview-grid">
        <template v-for="group in globalNavigation" :key="group.parent">
            <router-link v-for="item in group.child" :key="item.page_name" :to="{ name: item.page_name }" class="workspace-card">
                <span class="card-icon"><i :class="group.icon || 'fa fa-folder-o'" aria-hidden="true"></i></span><span class="card-link-arrow" aria-hidden="true">↗</span>
                <h3>{{ item.name }}</h3><p>{{ descriptions[item.page_name] || 'Manage this part of your workspace.' }}</p><span class="card-action">Open {{ item.name }} →</span>
            </router-link>
        </template>
    </div>
    <div v-if="!globalNavigation.length" class="alert alert-info">No modules are assigned to your account. Contact your administrator to request access.</div>
</template>
<script>
export default { data: () => ({ descriptions: { role: 'Define clear responsibilities and access for every team.', sub_menu: 'Shape a navigation that makes everything easy to find.', menu_group: 'Bring related tools together in an organized menu.', user_manager: 'Manage the people who make your workspace work.' } }) };
</script>
