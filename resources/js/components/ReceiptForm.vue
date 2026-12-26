<script setup>
import { reactive, computed } from 'vue';
import { types, typeLabels, money } from '../demo';
const props = defineProps({ initial: Object, errors: Object, allowedTypes: Array });
const emit = defineEmits(['save','cancel']);
const emptyItem = () => ({ name:'', quantity:'', unit:'', subtotal:0 });
const initial = props.initial || {};
const initialItem = initial.item ? { name:initial.item, quantity:initial.quantity, unit:initial.unit, subtotal:initial.amount || 0 } : emptyItem();
const form = reactive({ paid:true, financial_recorded:false, has_goods:initial.has_goods ?? true, ...initial, items:initial.items?.length ? initial.items.map(item => ({ ...item })) : [initialItem] });
const hasItems = computed(() => ['Persediaan','Kasbon Barang'].includes(form.type) || (form.type === 'Pembelian' && form.has_goods));
const total = computed(() => form.items.reduce((sum,item) => sum + Number(item.subtotal || 0), 0));
function submit() {
    const data = { ...form };
    if (hasItems.value) {
        data.items = form.items.map(item => ({ ...item }));
        if (form.type === 'Pembelian') data.amount = total.value;
    } else {
        delete data.items;
    }
    emit('save', data);
}
</script>
<template>
    <form class="form-grid" @submit.prevent="submit">
        <label>Tanggal<input v-model="form.date" type="date" required></label>
        <label>Jenis nota<select v-model="form.type" required><option disabled value="">Pilih jenis nota</option><option v-for="type in (allowedTypes || types)" :key="type" :value="type">{{ typeLabels[type] || type }}</option></select></label>
        <label class="full">Nama pihak<input v-model="form.party" required placeholder="Nama perusahaan atau pekerja"></label>
        <label class="full">Keterangan<input v-model="form.description" required placeholder="Keterangan nota"></label>
        <label v-if="form.type === 'Pembelian'" class="full">Barang pada nota
            <select v-model="form.has_goods"><option :value="true">Ada barang</option><option :value="false">Tidak ada barang</option></select>
        </label>
        <section v-if="hasItems" class="full item-section">
            <div class="item-heading"><strong>Daftar item</strong><button type="button" class="secondary" @click="form.items.push(emptyItem())">+ Tambah item</button></div>
            <div v-for="(item,index) in form.items" :key="index" class="item-row">
                <div class="item-heading"><small>Item {{ index + 1 }}</small><button v-if="form.items.length > 1" type="button" class="text-link" @click="form.items.splice(index,1)">Hapus item</button></div>
                <div class="form-grid">
                    <label class="full">Nama barang<input v-model="item.name" required placeholder="Pupuk NPK"></label>
                    <label>Jumlah<input v-model.number="item.quantity" type="number" min="0.001" step="0.001" required></label>
                    <label>Satuan<input v-model="item.unit" required placeholder="kg, sak, liter"></label>
                    <label v-if="form.type === 'Pembelian'" class="full">Subtotal item (Rp)<input v-model.number="item.subtotal" type="number" min="0" step="1" required></label>
                </div>
            </div>
            <p v-if="form.type === 'Pembelian'" class="item-total">Total nota <strong>{{ money(total) }}</strong></p>
        </section>
        <template v-if="form.type === 'Panen'">
            <label>Jumlah<input v-model.number="form.quantity" type="number" min="0.001" step="0.001" required></label>
            <label>Satuan<input v-model="form.unit" required placeholder="kg"></label>
            <label class="full">Blok kebun<input v-model="form.block" required placeholder="A-12"></label>
        </template>
        <label v-if="form.type === 'Persediaan'" class="full">Pergerakan stok<select v-model="form.movement" required><option disabled value="">Pilih pergerakan</option><option value="in">Masuk</option><option value="out">Keluar</option></select></label>
        <label v-if="!['Panen','Persediaan','Kasbon Barang'].includes(form.type) && !hasItems" class="full">Nominal (Rp)<input v-model.number="form.amount" type="number" min="0" required placeholder="0"></label>
        <label v-if="['Pemasukan','Pengeluaran','Pembelian','Kasbon'].includes(form.type)" class="full">Pencatatan keuangan<select v-model="form.financial_recorded"><option :value="false">Belum tercatat</option><option :value="true">Tercatat</option></select></label>
        <label v-if="['Pembelian','Kasbon'].includes(form.type)" class="full">Status pembayaran<select v-model="form.paid"><option :value="true">Sudah dibayar / dicairkan</option><option :value="false">Belum dibayar / dicairkan</option></select></label>
        <p v-if="errors && Object.keys(errors).length" class="full" style="color:#b64638">{{ Object.values(errors).join(' ') }}</p>
        <div class="form-actions full"><button type="button" class="secondary" @click="emit('cancel')">Batal</button><button class="primary" type="submit">Simpan</button></div>
    </form>
</template>
