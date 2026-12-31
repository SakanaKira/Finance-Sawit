<script setup>
import { ref, computed } from 'vue';
import { router, Link } from '@inertiajs/vue3';
import { records, money, dateLabel, financeAccounts } from '../demo';
import { submitReceipt } from '../receipts';
import AppModal from '../components/AppModal.vue';
import ReceiptForm from '../components/ReceiptForm.vue';
const selected = ref(null);
const modal = ref('');
const current = ref(null);
const errors = ref({});
const status = ref('true');
const search = ref('');
const filterDate = ref('');
const filterAccount = ref('');
const filterParty = ref('');
const busy = ref(false);
const types = ['Pemasukan','Pengeluaran','Kasbon','Kasbon Barang','Panen'];
const rows = computed(() => records.filter(r => r.financial_recorded && r.account_code
    && (!search.value || [r.finance_number,r.number].join(' ').toLowerCase().includes(search.value.trim().toLowerCase()))
    && (!filterDate.value || r.date === filterDate.value)
    && (!filterAccount.value || r.account_code === filterAccount.value)
    && (!filterParty.value || r.party?.toLowerCase().includes(filterParty.value.trim().toLowerCase()))));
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
            <h2>Detail Keuangan · {{ selected.finance_number }}</h2>
            <div class="document-info"><div v-for="[label,value] in [['Tanggal',dateLabel(selected.date)],['Nama keuangan',financeAccounts[selected.account_code]],['Pihak',selected.party],['Uraian',selected.description],['Unit',selected.unit || selected.items?.map(item => item.unit).filter(Boolean).join(' / ')],['Blok',selected.block],['Nominal',money(selected.amount)]]" :key="label"><small>{{ label }}</small><strong>{{ value || '—' }}</strong></div>
                <div><small>Status pembayaran</small><strong>{{ selected.paid ? 'Lunas' : 'Belum dibayar' }}</strong></div>
            </div>
            <section v-if="selected.items?.length || selected.ocr_lines?.length" class="item-section" style="margin-top:18px"><h3>Daftar item</h3>
                <div class="table-scroll"><table><thead><tr><th>Uraian</th><th>Qty</th><th>Unit</th><th>Blok</th><th>Harga</th></tr></thead>
                    <tbody><tr v-for="(item,index) in (selected.items?.length ? selected.items : selected.ocr_lines)" :key="index"><td>{{ item.name || item.description }}</td><td>{{ item.quantity ?? '—' }}</td><td>{{ item.unit || selected.unit || '—' }}</td><td>{{ item.block || selected.block || '—' }}</td><td>{{ money(item.subtotal ?? item.amount) }}</td></tr></tbody>
                </table></div>
            </section>
            <div class="form-actions"><button class="primary" @click="open('Edit', selected)">Edit transaksi</button><Link class="secondary" :href="'/nota?detail=' + selected.id">Lihat nota</Link></div>
        </section>
    </template>
    <template v-else>
        <div class="page-heading"><div><div class="eyebrow"><span></span> MENU UTAMA</div><h1>Manajemen Keuangan</h1><p>Daftar pencatatan keuangan otomatis dari nota kebun.</p></div><button class="primary" @click="open('Tambah Nota')">+ Tambah transaksi</button></div>
        <section class="panel padded finance-filters">
            <label>Nomor nota<input v-model="search" placeholder="Cari nomor nota"></label>
            <label>Tanggal<input v-model="filterDate" type="date"></label>
            <label>Jenis<select v-model="filterAccount"><option value="">Semua jenis</option><option v-for="(label,code) in financeAccounts" :key="code" :value="code">{{ label }}</option></select></label>
            <label>Pihak<input v-model="filterParty" placeholder="Cari nama pihak"></label>
            <button type="button" class="secondary" @click="search = ''; filterDate = ''; filterAccount = ''; filterParty = ''">Reset filter</button>
        </section>
        <section class="panel table-scroll"><table><thead><tr><th>Nomor nota</th><th>Tanggal</th><th>Jenis</th><th>Pihak</th><th>Nominal</th><th>Status pembayaran</th><th>Aksi</th></tr></thead>
            <tbody><tr v-for="r in rows" :key="r.id"><td><button class="receipt-number" @click="selected = r">{{ r.finance_number }}</button></td><td>{{ dateLabel(r.date) }}</td><td>{{ financeAccounts[r.account_code] }}</td><td>{{ r.party }}</td><td>{{ money(r.amount) }}</td><td><span class="badge" :class="r.paid ? 'pemasukan' : 'pembelian'">{{ r.paid ? 'Lunas' : 'Belum dibayar' }}</span></td><td><div class="flex gap-2"><button class="text-link" @click="selected = r">Lihat</button><button class="text-link" @click="open('Edit', r)">Edit</button></div></td></tr>
            <tr v-if="!rows.length"><td colspan="7" class="empty">Belum ada pencatatan keuangan.</td></tr></tbody>
        </table></section>
    </template>
    <AppModal v-if="modal" :title="modal === 'Edit' ? 'Edit transaksi' : modal === 'Tambah Nota' ? 'Tambah transaksi' : modal" @close="modal = ''">
        <ReceiptForm v-if="modal !== 'Hapus'" :initial="current" :errors="errors" :allowed-types="types" show-payment-status @save="save" @cancel="modal = ''" />
        <div v-else><p>Hapus pencatatan keuangan {{ current.number }}? Nota asal tetap tersimpan.</p><div class="form-actions"><button class="secondary" @click="modal = ''">Batal</button><button class="danger" :disabled="busy" @click="remove">Hapus pencatatan</button></div></div>
    </AppModal>
</template>
