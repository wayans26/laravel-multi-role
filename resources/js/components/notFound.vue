<template>
    <section class="text-center py-5">
        <span class="eyebrow">404 � PAGE NOT FOUND</span>
        <h1 class="mt-3">A different direction?</h1>
        <p class="text-muted">
            This page is no longer available in your workspace.
        </p>
        <router-link class="btn btn-primary" :to="{ name: 'welcome' }"
            >Back to overview</router-link
        >
    </section>
</template>
