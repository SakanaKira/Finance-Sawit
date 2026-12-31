<script setup>
import { ref, computed, watch } from 'vue';
import { records, money, dateLabel } from '../demo';
import { Link, usePage, router } from '@inertiajs/vue3';
const direction = ref('all');
const currentPage = usePage();
const start = ref('');
const end = ref('');
const search = ref('');
const status = ref('');
const page = ref(1);
watch(() => currentPage.url, url => {
    const selected = new URL(url, 'http://localhost').searchParams.get('arah');
    direction.value = ['in', 'out'].includes(selected) ? selected : 'all';
    page.value = 1;
}, { immediate:true });
const filtered = computed(() => records.filter(r => r.financial_recorded && ['Pemasukan','Pengeluaran','Pembelian','Kasbon','Kasbon Barang','Panen','Tanggungan'].includes(r.type)
    && (direction.value === 'all' || (direction.value === 'in' ? r.type === 'Pemasukan' : r.type !== 'Pemasukan'))
    && (!start.value || r.date >= start.value) && (!end.value || r.date <= end.value)
    && (!status.value || String(r.paid) === status.value)
    && [r.number,r.party,r.description].join(' ').toLowerCase().includes(search.value.toLowerCase())));
const pages = computed(() => Math.max(1, Math.ceil(filtered.value.length / 10)));
const rows = computed(() => filtered.value.slice((Math.min(page.value,pages.value)-1)*10, Math.min(page.value,pages.value)*10));
function resetPage() { page.value = 1; }
function selectDirection(value) {
    router.get('/keuangan', value === 'all' ? {} : { arah:value }, { preserveState:true, preserveScroll:true });
}
</script>
<template>
    <div class="page-heading"><div><div class="eyebrow"><span></span> MANAJEMEN</div><h1>Keuangan</h1><p>Daftar transaksi kas kebun.</p></div></div>
    <div class="finance-tabs"><button v-for="[key,label] in [['all','Semua transaksi'],['in','Uang masuk'],['out','Uang keluar']]" :key="key" :class="{ selected:direction === key }" @click="selectDirection(key)">{{ label }}</button></div>
    <section class="panel padded finance-filters">
        <label>Dari tanggal<input v-model="start" type="date" @change="resetPage"></label>
        <label>Sampai tanggal<input v-model="end" type="date" @change="resetPage"></label>
        <label>Cari dokumen<input v-model="search" placeholder="Nomor atau pihak" @input="resetPage"></label>
        <label>Status<select v-model="status" @change="resetPage"><option value="">Semua status</option><option value="true">Dibayar</option><option value="false">Belum dibayar</option></select></label>
    </section>
    <section class="panel">
        <div class="table-scroll"><table><thead><tr><th>Nomor nota</th><th>Tanggal</th><th>Sumber</th><th>Referensi / Pihak</th><th>Nominal</th><th>Status</th></tr></thead>
            <tbody><tr v-for="r in rows" :key="r.id"><td><Link href="/nota" class="receipt-number" :data="{ cari:r.number }">{{ r.number }}</Link></td><td>{{ dateLabel(r.date) }}</td><td>{{ r.type }}</td><td>{{ r.party }}<small>{{ r.description }}</small></td><td class="amount nowrap">{{ money(r.amount) }}</td><td><span class="badge" :class="r.paid ? 'pemasukan' : 'pembelian'">{{ r.paid ? 'Dibayar' : 'Belum dibayar' }}</span></td></tr>
            <tr v-if="!rows.length"><td colspan="6" class="empty">Transaksi tidak ditemukan.</td></tr></tbody>
        </table></div>
        <div class="pagination"><span>{{ filtered.length }} transaksi · Halaman {{ Math.min(page,pages) }} dari {{ pages }}</span><div class="flex gap-2"><button class="secondary" :disabled="page <= 1" @click="page--">Sebelumnya</button><button class="secondary" :disabled="page >= pages" @click="page++">Berikutnya</button></div></div>
    </section>
</template>
