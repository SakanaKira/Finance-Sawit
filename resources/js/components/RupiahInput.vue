<script setup>
import { computed } from 'vue';

const model = defineModel({ type: [Number, String] });
const formatted = computed(() => model.value === '' || model.value == null ? '' : 'Rp ' + Number(model.value).toLocaleString('id-ID'));

function updateValue(event) {
    const digits = event.target.value.replace(/\D/g, '');
    model.value = digits === '' ? '' : Number(digits);
    event.target.value = model.value === '' ? '' : 'Rp ' + Number(model.value).toLocaleString('id-ID');
}
</script>

<template>
    <input type="text" inputmode="numeric" :value="formatted" placeholder="Rp 0" @input="updateValue">
</template>
