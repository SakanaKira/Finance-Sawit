<script setup>
import AppIcon from './AppIcon.vue';
defineProps({ title: String });
defineEmits(['close']);
</script>
<template>
    <Teleport to="body"><div class="modal-overlay" @click.self="$emit('close')"><section class="modal" role="dialog" aria-modal="true" :aria-label="title"><div class="modal-heading"><h2>{{ title }}</h2><button class="icon-button" aria-label="Tutup" @click="$emit('close')"><AppIcon name="close" /></button></div><slot /></section></div></Teleport>
</template>
