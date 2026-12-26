<script setup>
import { ref, computed } from 'vue';
import { router, Link } from '@inertiajs/vue3';
import { records, money, dateLabel } from '../demo';
import { submitReceipt } from '../receipts';
import AppModal from '../components/AppModal.vue';
import ReceiptForm from '../components/ReceiptForm.vue';
const selected = ref(null);
const modal = ref('');
const current = ref(null);
const errors = ref({});
const status = ref('true');
const search = ref('');
const busy = ref(false);
const types = ['Pemasukan','Pengeluaran','Pembelian','Kasbon'];
const rows = computed(() => records.filter(r => types.includes(r.type) && (!status.value || String(r.financial_recorded) === status.value) && [r.number,r.party,r.description].join(' ').toLowerCase().includes(search.value.toLowerCase())));
function open(action, row = null) {
    errors.value = {};
    current.value = row ? { ...row } : { date:new Date().toLocaleDateString('sv-SE'), type:'Pengeluaran', party:'', description:'', amount:0, paid:true, financial_recorded:true };
    modal.value = action;
}
function save(data) {
    if (busy.value) return;
    busy.value = true;
    submitReceipt({ ...data, financial_recorded:true }, {
        onSuccess: () => { modal.value = ''; selected.value = null; },
        onError: value => errors.value = value,
        onFinish: () => busy.value = false,
    }, modal.value === 'Edit' ? current.value.id : null);
}
function record(row) {
    busy.value = true;
    router.patch('/receipts/' + row.id + '/record-finance', {}, { onFinish: () => busy.value = false });
}
function remove() {
    busy.value = true;
    router.patch('/receipts/' + current.value.id + '/remove-finance', {}, {
        onSuccess: () => { modal.value = ''; selected.value = null; },
        onFinish: () => busy.value = false,
    });
}
</script>
<template>
    <template v-if="selected">
        <button class="back-link" @click="selected = null">← Kembali ke daftar</button>
        <section class="panel padded finance-management-detail">
            <h2>Detail Keuangan · {{ selected.number }}</h2>
            <div class="document-info"><div v-for="[label,value] in [['Tanggal',dateLabel(selected.date)],['Jenis',selected.type],['Pihak',selected.party],['Keterangan',selected.description],['Nominal',money(selected.amount)]]" :key="label"><small>{{ label }}</small><strong>{{ value }}</strong></div></div>
            <div class="form-actions"><button class="primary" @click="open('Edit', selected)">Edit nota</button><Link class="secondary" :href="'/nota?cari=' + encodeURIComponent(selected.number)">Lihat nota</Link></div>
        </section>
    </template>
    <template v-else>
        <div class="page-heading"><div><div class="eyebrow"><span></span> MENU UTAMA</div><h1>Manajemen Keuangan</h1><p>Kelola pencatatan nota keuangan kebun.</p></div><button class="primary" @click="open('Tambah Nota')">+ Tambahkan nota</button></div>
        <section class="panel padded finance-filters"><label>Cari nota<input v-model="search" placeholder="Nomor atau pihak"></label><label>Status pencatatan<select v-model="status"><option value="">Semua status</option><option value="true">Tercatat</option><option value="false">Belum tercatat</option></select></label></section>
        <section class="panel table-scroll"><table><thead><tr><th>Nomor nota</th><th>Tanggal</th><th>Jenis</th><th>Pihak</th><th>Nominal</th><th>Status pencatatan</th><th>Aksi</th></tr></thead>
            <tbody><tr v-for="r in rows" :key="r.id"><td><button class="receipt-number" @click="selected = r">{{ r.number }}</button></td><td>{{ dateLabel(r.date) }}</td><td>{{ r.type }}</td><td>{{ r.party }}</td><td>{{ money(r.amount) }}</td><td><span class="badge" :class="r.financial_recorded ? 'pemasukan' : 'pembelian'">{{ r.financial_recorded ? 'Tercatat' : 'Belum tercatat' }}</span></td><td><div class="flex gap-2"><button class="text-link" @click="selected = r">Lihat</button><button class="text-link" @click="open('Edit', r)">Edit</button><button v-if="r.financial_recorded" class="text-link" @click="open('Hapus', r)">Hapus</button><button v-else class="text-link" :disabled="busy" @click="record(r)">Catat</button></div></td></tr>
            <tr v-if="!rows.length"><td colspan="7" class="empty">Belum ada pencatatan keuangan.</td></tr></tbody>
        </table></section>
    </template>
    <AppModal v-if="modal" :title="modal" @close="modal = ''">
        <ReceiptForm v-if="modal !== 'Hapus'" :initial="current" :errors="errors" :allowed-types="types" @save="save" @cancel="modal = ''" />
        <div v-else><p>Hapus pencatatan keuangan {{ current.number }}? Nota asal tetap tersimpan.</p><div class="form-actions"><button class="secondary" @click="modal = ''">Batal</button><button class="danger" :disabled="busy" @click="remove">Hapus pencatatan</button></div></div>
    </AppModal>
</template>
