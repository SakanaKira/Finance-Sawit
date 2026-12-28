<script setup>
import { ref, computed, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { submitReceipt } from '../receipts';
import { records, typeLabels, money } from '../demo';
import AppIcon from '../components/AppIcon.vue';
import AppModal from '../components/AppModal.vue';
import ReceiptTable from '../components/ReceiptTable.vue';
import ReceiptForm from '../components/ReceiptForm.vue';
import ReceiptDetail from '../components/ReceiptDetail.vue';
const search = ref(new URL(usePage().url, 'http://localhost').searchParams.get('cari') || '');
const type = ref('');
const noteTypes = ['Pembelian', 'Kasbon', 'Kasbon Barang', 'Tanggungan', 'Pemasukan'];
const date = ref('');
const page = ref(1);
const modal = ref('');
const detailId = new URL(usePage().url, 'http://localhost').searchParams.get('detail');
const detail = ref(detailId ? records.find(row => String(row.id) === detailId) || null : null);
const errors = ref({});
const current = ref(null);
const upload = ref(null);
const image = ref('');
const filtered = computed(() => records.filter(r => (!type.value || r.type === type.value) && (!date.value || r.date === date.value) && [r.number,r.party,r.description].join(' ').toLowerCase().includes(search.value.toLowerCase())));
const pages = computed(() => Math.max(1, Math.ceil(filtered.value.length / 6)));
const rows = computed(() => filtered.value.slice((page.value - 1)*6, page.value*6));
watch([search,type,date], () => page.value = 1);
watch(pages, n => { if (page.value > n) page.value = n; });
const blank = () => ({ date:'2025-10-28', type:'Pengeluaran', party:'', description:'', amount:0, image:'' });
function open(action, row = null) {
    errors.value = {};
    current.value = row ? { ...row } : { ...blank(), paid:true };
    if (action === 'Detail') { detail.value = row; modal.value = ''; return; }
    modal.value = action;
}
function save(form) {
    submitReceipt(form, {
        onSuccess: () => { if (modal.value === 'Edit' && detail.value) detail.value = records.find(r => r.id === current.value.id) || null; modal.value = ''; errors.value = {}; },
        onError: value => errors.value = value,
    }, modal.value === 'Edit' ? current.value.id : null);
}
function remove() {
    router.delete('/receipts/' + current.value.id, {
        onSuccess: () => { modal.value = ''; errors.value = {}; },
        onError: value => errors.value = value,
    });
}
function readFile(event) {
    const file = event.target.files?.[0];
    if (!file || !file.type.startsWith('image/')) return;
    const reader = new FileReader();
    reader.onload = () => { open('Tambah Nota'); current.value.image = reader.result; };
    reader.readAsDataURL(file);
    event.target.value = '';
}
function exportWord() {
    const escape = s => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const body = filtered.value.map(r => '<tr>' + [r.number,r.date,r.party,r.type,r.description,money(r.amount)].map(v => '<td>'+escape(v)+'</td>').join('') + '</tr>').join('');
    const blob = new Blob(['<html><meta charset="utf-8"><table border="1">'+body+'</table></html>'], {type:'application/msword'});
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a'); link.href = url; link.download = 'nota-demo.doc'; link.click(); URL.revokeObjectURL(url);
}
</script>
<template>
    <ReceiptDetail v-if="detail" :receipt="detail" @back="detail = null" @edit="open('Edit', detail)" />
    <template v-else>
    <div class="page-heading"><div><div class="eyebrow"><span></span> DOKUMEN KEBUN</div><h1>Manajemen Nota</h1><p>Kelola dan tinjau seluruh nota operasional kebun.</p></div></div>
    <section class="panel">
        <div class="toolbar"><button class="primary" @click="open('Tambah Nota')"><AppIcon name="plus" :size="17"/> Tambah Nota</button><button class="secondary" @click="upload.click()"><AppIcon name="upload" :size="17"/> Upload Foto</button><a class="secondary" href="/scan"><AppIcon name="scan" :size="17"/> Scan OCR</a></div>
        <input ref="upload" type="file" accept="image/*" hidden @change="readFile">
        <div class="filters"><label class="search-field"><AppIcon name="search" :size="18"/><input v-model="search" placeholder="Cari nomor atau nama pihak..."></label><select v-model="type" aria-label="Jenis nota"><option value="">Semua jenis nota</option><option v-for="t in noteTypes" :key="t" :value="t">{{ typeLabels[t] || t }}</option></select><input v-model="date" type="date" aria-label="Filter tanggal"></div>
        <ReceiptTable :rows="rows" actions @action="open" />
        <div class="pagination"><span>{{ filtered.length }} nota · Halaman {{ page }} dari {{ pages }}</span><div class="flex gap-2"><button class="secondary" :disabled="page === 1" @click="page--">Sebelumnya</button><button class="secondary" :disabled="page === pages" @click="page++">Berikutnya</button></div></div>
    </section>
    </template>
    <AppModal v-if="modal" :title="modal" @close="modal = ''">
        <ReceiptForm v-if="modal === 'Edit' || modal === 'Tambah Nota'" :initial="current" :errors="errors" @save="save" @cancel="modal = ''" />
        <div v-else-if="modal === 'Detail'" class="detail"><img v-if="current.image" :src="current.image" alt="Foto nota"><p v-for="[label,value] in [['Nomor',current.number],['Tanggal',current.date],['Jenis',current.type],['Pihak',current.party],['Keterangan',current.description],['Nominal',money(current.amount)]]" :key="label"><b>{{ label }}</b><span>{{ value }}</span></p><div class="form-actions"><button class="primary" @click="modal = 'Edit'">Edit nota</button></div></div>
        <div v-else><p v-if="Object.keys(errors).length" style="color:#b64638">{{ Object.values(errors).join(" ") }}</p><p>Hapus nota {{ current.number }} dari data contoh?</p><div class="form-actions"><button class="secondary" @click="modal = ''">Batal</button><button class="danger" @click="remove">Hapus</button></div></div>
    </AppModal>
</template>
