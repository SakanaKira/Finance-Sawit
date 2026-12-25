<script setup>
import { reactive } from 'vue';
import { types } from '../demo';
const props = defineProps({ initial: Object, errors: Object });
const emit = defineEmits(['save','cancel']);
const form = reactive({ paid:true, ...props.initial });
</script>
<template>
    <form class="form-grid" @submit.prevent="emit('save', { ...form })">
        <label>Tanggal<input v-model="form.date" type="date" required></label>
        <label>Jenis nota<select v-model="form.type" required><option v-for="type in types" :key="type">{{ type }}</option></select></label>
        <label class="full">Nama pihak<input v-model="form.party" required placeholder="Nama perusahaan atau pekerja"></label>
        <label class="full">Keterangan<input v-model="form.description" required placeholder="Keterangan nota"></label>
        <template v-if="['Pembelian','Persediaan'].includes(form.type)">
            <label class="full">Nama barang<input v-model="form.item" required placeholder="Pupuk NPK"></label>
        </template>
        <template v-if="['Pembelian','Persediaan','Panen'].includes(form.type)">
            <label>Jumlah<input v-model.number="form.quantity" type="number" min="0.001" step="0.001" required></label>
            <label>Satuan<input v-model="form.unit" required placeholder="kg, sak, liter"></label>
        </template>
        <label v-if="form.type === 'Panen'" class="full">Blok kebun<input v-model="form.block" required placeholder="A-12"></label>
        <label v-if="form.type === 'Persediaan'" class="full">Pergerakan stok<select v-model="form.movement" required><option disabled value="">Pilih pergerakan</option><option value="in">Masuk</option><option value="out">Keluar</option></select></label>
        <label v-if="!['Panen','Persediaan'].includes(form.type)" class="full">Nominal (Rp)<input v-model.number="form.amount" type="number" min="0" required placeholder="0"></label>
        <label v-if="['Pembelian','Kasbon'].includes(form.type)" class="full">Status pembayaran<select v-model="form.paid"><option :value="true">Sudah dibayar / dicairkan</option><option :value="false">Belum dibayar / dicairkan</option></select></label>
        <p v-if="errors && Object.keys(errors).length" class="full" style="color:#b64638">{{ Object.values(errors).join(' ') }}</p>
        <div class="form-actions full"><button type="button" class="secondary" @click="emit('cancel')">Batal</button><button class="primary" type="submit">Simpan</button></div>
    </form>
</template>
