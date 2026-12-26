<script setup>
import { ref, computed, watch } from 'vue';
import { Link } from '@inertiajs/vue3';
import { menus, records, money, dateLabel, summary } from '../demo';
const props = defineProps({ section: String });
const title = computed(() => menus.find(m => m[0] === props.section)?.[1]);
const search = ref('');
const start = ref('');
const end = ref('');
const status = ref('');
const page = ref(1);
const estate = ref(localStorage.getItem('demo-estate') || 'Estate Sungai Lestari');
const saved = ref(false);
function saveSettings() { localStorage.setItem('demo-estate', estate.value); saved.value = true; }
const stock = computed(() => props.section === 'persediaan');
const entries = computed(() => {
    if (stock.value) return summary.stock.map((r,i) => ({ id:i, name:r.item, quantity:r.quantity, unit:r.unit, status:r.quantity > 0 ? 'Tersedia' : 'Habis' }));
    const type = { kasbon:'Kasbon', pembelian:'Pembelian', panen:'Panen' }[props.section];
    return records.filter(r => r.type === type).map(r => ({ ...r, status:props.section === 'panen' ? 'Tercatat' : r.paid ? 'Dibayar' : 'Belum dibayar' }));
});
const statuses = computed(() => stock.value ? ['Tersedia','Habis'] : props.section === 'panen' ? ['Tercatat'] : ['Dibayar','Belum dibayar']);
const filtered = computed(() => entries.value.filter(r => (!status.value || r.status === status.value)
    && (stock.value || ((!start.value || r.date >= start.value) && (!end.value || r.date <= end.value)))
    && [r.number,r.party,r.description,r.name,r.block].join(' ').toLowerCase().includes(search.value.toLowerCase())));
const pages = computed(() => Math.max(1, Math.ceil(filtered.value.length / 10)));
const rows = computed(() => filtered.value.slice((page.value-1)*10,page.value*10));
watch([search,start,end,status], () => page.value = 1);
watch(pages, n => { if (page.value > n) page.value = n; });
</script>
<template>
    <div class="page-heading"><div><div class="eyebrow"><span></span> OPERASIONAL KEBUN</div><h1>{{ title }}</h1><p>Daftar {{ title?.toLowerCase() }} dari pencatatan kebun.</p></div></div>
    <section v-if="section === 'pengaturan'" class="panel padded">
        <h2>Profil Kebun</h2><form class="form-grid" @submit.prevent="saveSettings"><label class="full">Nama estate<input v-model="estate" required @input="saved = false"></label><div class="form-actions full"><span v-if="saved" class="muted">Preferensi browser disimpan.</span><button class="primary">Simpan</button></div></form>
    </section>
    <section v-else-if="section === 'pengguna'" class="panel padded"><h2>Pengguna</h2><p class="muted">Andi Rahman · Administrator</p></section>
    <template v-else>
        <section class="panel padded finance-filters">
            <label v-if="!stock">Dari tanggal<input v-model="start" type="date"></label>
            <label v-if="!stock">Sampai tanggal<input v-model="end" type="date"></label>
            <label>Cari {{ stock ? 'barang' : 'dokumen' }}<input v-model="search" :placeholder="stock ? 'Nama barang' : 'Nomor atau pihak'"></label>
            <label>Status<select v-model="status"><option value="">Semua status</option><option v-for="s in statuses" :key="s">{{ s }}</option></select></label>
        </section>
        <section class="panel">
            <div class="table-scroll"><table>
                <thead><tr v-if="stock"><th>Nama barang</th><th>Jumlah stok</th><th>Satuan</th><th>Status</th></tr>
                    <tr v-else><th>Nomor nota</th><th>Tanggal</th><th>{{ section === 'panen' ? 'Tim panen' : 'Nama pihak' }}</th><th>Keterangan</th><th>{{ section === 'panen' ? 'Hasil panen' : 'Nominal' }}</th><th>Status</th></tr></thead>
                <tbody><template v-for="r in rows" :key="r.id">
                    <tr v-if="stock"><td><strong>{{ r.name }}</strong></td><td>{{ r.quantity.toLocaleString('id-ID') }}</td><td>{{ r.unit }}</td><td><span class="badge pemasukan">{{ r.status }}</span></td></tr>
                    <tr v-else><td><Link class="receipt-number" :href="'/nota?cari=' + encodeURIComponent(r.number)">{{ r.number }}</Link></td><td class="nowrap">{{ dateLabel(r.date) }}</td><td>{{ r.party }}</td><td>{{ r.description }}<small v-if="section === 'panen'">Blok {{ r.block }}</small></td><td class="nowrap">{{ section === 'panen' ? r.quantity + ' ' + r.unit : money(r.amount) }}</td><td><span class="badge" :class="r.status === 'Belum dibayar' ? 'pembelian' : 'pemasukan'">{{ r.status }}</span></td></tr>
                </template><tr v-if="!rows.length"><td :colspan="stock ? 4 : 6" class="empty">Data tidak ditemukan.</td></tr></tbody>
            </table></div>
            <div class="pagination"><span>{{ filtered.length }} data · Halaman {{ page }} dari {{ pages }}</span><div class="flex gap-2"><button class="secondary" :disabled="page === 1" @click="page--">Sebelumnya</button><button class="secondary" :disabled="page >= pages" @click="page++">Berikutnya</button></div></div>
        </section>
    </template>
</template>
