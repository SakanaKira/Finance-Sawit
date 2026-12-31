<script setup>
import { reactive, computed, ref } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { types, typeLabels, money } from '../demo';
import RupiahInput from './RupiahInput.vue';
const props = defineProps({ initial: Object, errors: Object, allowedTypes: Array, previewShown: Boolean, scanMode: Boolean, showPaymentStatus: Boolean });
const emit = defineEmits(['save','cancel']);
const page = usePage();
const masterData = computed(() => page.props.masterData || []);
const emptyItem = () => ({ name:'', quantity:'', unit:'', subtotal:0 });
const initial = props.initial || {};
const initialItem = initial.item ? { name:initial.item, quantity:initial.quantity, unit:initial.unit, subtotal:initial.amount || 0 } : emptyItem();
const form = reactive({ paid:true, financial_recorded:false, has_goods:initial.has_goods ?? true, ...initial, items:initial.items?.length ? initial.items.map(item => ({ ...item })) : [initialItem] });
const hasItems = computed(() => ['Persediaan','Kasbon Barang'].includes(form.type) || (form.type === 'Pembelian' && form.has_goods));
const total = computed(() => form.items.reduce((sum,item) => sum + Number(item.subtotal || 0), 0));
const showOcrLines = computed(() => Array.isArray(form.ocr_lines));
const useOcrTotal = computed(() => showOcrLines.value && form.ocr_lines.length > 0 && (['', 'Pemasukan', 'Pengeluaran', 'Kasbon'].includes(form.type) || (form.type === 'Pembelian' && !form.has_goods)));
const editingOcr = ref(initial.ocr_lines?.some(line => !line.description || line.amount === '' || line.amount == null) || false);
const ocrTotal = computed(() => (form.ocr_lines || []).reduce((sum, line) => sum + Number(line.amount || 0), 0));
function submit() {
    if (showOcrLines.value && form.ocr_lines.some(line => !line.description || line.amount === '' || line.amount == null)) {
        editingOcr.value = true;
        return;
    }
    const data = { ...form };
    if (useOcrTotal.value) {
        data.amount = ocrTotal.value;
    }
    if (showOcrLines.value && !form.ocr_lines.length) {
        data.ocr_lines = null;
    }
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
        <datalist v-for="category in ['Pihak','Unit','Blok','Barang']" :id="'master-' + category" :key="category">
            <option v-for="entry in masterData.filter(row => row.category === category)" :key="entry.id" :value="entry.name" />
        </datalist>
        <section v-if="showOcrLines && (!previewShown || editingOcr)" class="full item-section ocr-results">
            <div class="item-heading"><strong>Hasil OCR</strong><button type="button" class="secondary" @click="editingOcr = !editingOcr">{{ editingOcr ? 'Selesai koreksi' : 'Koreksi hasil' }}</button></div>
            <div class="table-scroll"><table><thead><tr><th>Keterangan</th><th>Qty</th><th>Nominal (Rp)</th><th>Catatan</th><th v-if="editingOcr"></th></tr></thead>
                <tbody><tr v-for="(line,index) in form.ocr_lines" :key="index">
                    <td><input v-if="editingOcr" v-model="line.description" required maxlength="255" aria-label="Keterangan baris"><span v-else>{{ line.description || 'Tidak terbaca' }}</span></td>
                    <td><input v-if="editingOcr" v-model.number="line.quantity" type="number" min="0.001" step="0.001" aria-label="Qty baris"><span v-else>{{ line.quantity ?? 1 }}</span></td>
                    <td><RupiahInput v-if="editingOcr" v-model="line.amount" required aria-label="Nominal baris"/><span v-else>{{ line.amount === '' || line.amount == null ? 'Tidak terbaca' : Number(line.amount).toLocaleString('id-ID') }}</span></td>
                    <td><input v-if="editingOcr" v-model="line.note" maxlength="255" aria-label="Catatan baris"><span v-else>{{ line.note || '—' }}</span></td>
                    <td v-if="editingOcr"><button type="button" class="text-link" @click="form.ocr_lines.splice(index,1)">Hapus</button></td>
                </tr></tbody></table></div>
            <button v-if="editingOcr" type="button" class="secondary" @click="form.ocr_lines.push({ description:'', amount:'', note:'' })">+ Tambah baris</button>
            <p v-if="useOcrTotal" class="item-total">Total rincian <strong>{{ money(ocrTotal) }}</strong></p>
        </section>
        <button v-if="showOcrLines && previewShown && !editingOcr" type="button" class="secondary full" @click="editingOcr = true">Koreksi hasil OCR</button>
        <label v-if="!scanMode">Tanggal<input v-model="form.date" type="date" required></label>
        <label v-if="!scanMode">Jenis nota<select v-model="form.type" required><option disabled value="">Pilih jenis nota</option><option v-for="type in (allowedTypes || types)" :key="type" :value="type">{{ typeLabels[type] || type }}</option></select></label>
        <label class="full">Nama pihak<input v-model="form.party" list="master-Pihak" required placeholder="Nama perusahaan atau pekerja"></label>
        <label class="full">Keterangan<input v-model="form.description" required placeholder="Keterangan nota"></label>
        <template v-if="form.type !== 'Panen'">
            <label>Unit<input v-model="form.unit" list="master-Unit" maxlength="32" placeholder="Unit"></label>
            <label>Blok<input v-model="form.block" list="master-Blok" maxlength="64" placeholder="Blok kebun"></label>
        </template>
        <label v-if="form.type === 'Pembelian'" class="full">Barang pada nota
            <select v-model="form.has_goods"><option :value="true">Ada barang</option><option :value="false">Tidak ada barang</option></select>
        </label>
        <section v-if="hasItems" class="full item-section">
            <div class="item-heading"><strong>Daftar item</strong><button type="button" class="secondary" @click="form.items.push(emptyItem())">+ Tambah item</button></div>
            <div v-for="(item,index) in form.items" :key="index" class="item-row">
                <div class="item-heading"><small>Item {{ index + 1 }}</small><button v-if="form.items.length > 1" type="button" class="text-link" @click="form.items.splice(index,1)">Hapus item</button></div>
                <div class="form-grid">
                    <label class="full">Nama barang<input v-model="item.name" list="master-Barang" required placeholder="Pupuk NPK"></label>
                    <label>Jumlah<input v-model.number="item.quantity" type="number" min="0.001" step="0.001" required></label>
                    <label>Satuan<input v-model="item.unit" list="master-Unit" required placeholder="kg, sak, liter"></label>
                    <label v-if="['Pembelian','Kasbon Barang'].includes(form.type)" class="full">Harga item (Rp)<RupiahInput v-model="item.subtotal" required/></label>
                </div>
            </div>
            <p v-if="form.type === 'Pembelian'" class="item-total">Total nota <strong>{{ money(total) }}</strong></p>
        </section>
        <template v-if="form.type === 'Panen'">
            <label>Jumlah<input v-model.number="form.quantity" type="number" min="0.001" step="0.001" required></label>
            <label>Satuan<input v-model="form.unit" list="master-Unit" required placeholder="kg"></label>
            <label class="full">Blok kebun<input v-model="form.block" list="master-Blok" required placeholder="A-12"></label>
        </template>
        <label v-if="form.type === 'Persediaan'" class="full">Pergerakan stok<select v-model="form.movement" required><option disabled value="">Pilih pergerakan</option><option value="in">Masuk</option><option value="out">Keluar</option></select></label>
        <label v-if="!['Persediaan','Kasbon Barang'].includes(form.type) && !hasItems && !useOcrTotal" class="full">Nominal (Rp)<RupiahInput v-model="form.amount" required/></label>
        <p v-if="['Pemasukan','Pengeluaran','Pembelian','Kasbon','Kasbon Barang','Panen','Tanggungan'].includes(form.type)" class="full muted">Pencatatan keuangan dibuat otomatis saat disimpan.</p>
        <label v-if="showPaymentStatus || ['Pembelian','Kasbon'].includes(form.type)" class="full">Status pembayaran<select v-model="form.paid"><option :value="true">Lunas</option><option :value="false">Belum dibayar</option></select></label>
        <p v-if="errors && Object.keys(errors).length" class="full" style="color:#b64638">{{ Object.values(errors).join(' ') }}</p>
        <div class="form-actions full"><button type="button" class="secondary" @click="emit('cancel')">Batal</button><button class="primary" type="submit">Simpan</button></div>
    </form>
</template>
