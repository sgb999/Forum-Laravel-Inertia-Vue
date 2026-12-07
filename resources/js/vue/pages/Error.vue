<template>
    <Head><title>{{ title }}</title></Head>
    <div class="container py-5">
        <div class="card">
            <div class="card-header">
                <h1>{{ status }} — {{ title }}</h1>
            </div>
            <div class="card-body">
                <p class="mb-3">{{ description }}</p>
                <inertia-link :href="route('post.show')" class="btn button-dark">
                    Return home
                </inertia-link>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import appLayout from '../layout/AppLayout.vue';

defineOptions({
    name: 'Error',
    layout: appLayout,
});

const props = defineProps<{
    status: number;
    retryAfter?: number | null;
}>();

const title = computed(() => (
    props.status === 429 ? 'Too Many Requests' : 'Something went wrong'
));

const description = computed(() => {
    if (props.status === 429) {
        return props.retryAfter !== null && props.retryAfter !== undefined
            ? `You have made too many requests. Please wait ${props.retryAfter} seconds before trying again.`
            : 'You have made too many requests. Please wait a moment before trying again.';
    }

    return 'An unexpected error occurred.';
});
</script>

<style scoped lang="sass">
@media (min-device-width: 768px)
    .container
        width: 50%
.card
    background: var(--color-surface-alt)
    color: var(--color-text)
</style>
