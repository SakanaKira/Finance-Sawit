<script setup>
import { ref, computed } from 'vue';
import { menus, records, money, dateLabel, summary } from '../demo';
import AppIcon from '../components/AppIcon.vue';
const props = defineProps({ section: String });
const title = computed(() => menus.find(m => m[0] === props.section)?.[1]);
const search = ref('');
const estate = ref(localStorage.getItem('demo-estate') || 'Estate Sungai Lestari');
const saved = ref(false);
function saveSettings() { localStorage.setItem('demo-estate', estate.value); saved.value = true; }
const rows = computed(() => {
    if (props.section === 'persediaan') {
        return summary.stock.map(row => [row.item, 'Stok tersedia', row.quantity.toLocaleString('id-ID') + ' ' + row.unit]);
    }
    const type = { kasbon:'Kasbon', pembelian:'Pembelian', panen:'Panen' }[props.section];
    if (props.section === 'pengguna') return [['Andi Rahman','Estate Sungai Lestari','Administrator']];
    return records.filter(r => type ? r.type === type : r.paid && ['Pemasukan','Pengeluaran','Pembelian','Kasbon'].includes(r.type))
        .map(r => [r.party, r.description + ' · ' + dateLabel(r.date), props.section === 'panen' ? r.quantity + ' ' + r.unit + ' · Blok ' + r.block : money(r.amount) + (r.paid ? '' : ' · Belum dibayar')]);
});
const filtered = computed(() => rows.value.filter(r => r.join(' ').toLowerCase().includes(search.value.toLowerCase())));
</script>
<template>
    <div class="page-heading"><div><div class="eyebrow"><span></span> OPERASIONAL KEBUN</div><h1>{{ title }}</h1><p>Ringkasan {{ title?.toLowerCase() }} dari pencatatan kebun.</p></div></div>
    <section v-if="section === 'pengaturan'" class="panel padded">
        <h2>Profil Kebun</h2><form class="form-grid" @submit.prevent="saveSettings"><label class="full">Nama estate<input v-model="estate" required @input="saved = false"></label><div class="form-actions full"><span v-if="saved" class="muted">Preferensi browser disimpan.</span><button class="primary">Simpan</button></div></form>
    </section>
    <section v-else class="panel">
        <div class="panel-heading padded"><div><h2>Ringkasan {{ title }}</h2><p>Terhubung dengan Manajemen Nota</p></div></div>
        <div class="filters"><label class="search-field"><AppIcon name="search" :size="18"/><input v-model="search" placeholder="Cari data..."></label></div>
        <div class="table-scroll"><table><thead><tr><th>Nama</th><th>Keterangan</th><th>Nilai / Status</th></tr></thead><tbody><tr v-for="row in filtered" :key="row[0] + row[1]"><td><strong>{{ row[0] }}</strong></td><td>{{ row[1] }}</td><td><span class="badge pemasukan">{{ row[2] }}</span></td></tr><tr v-if="!filtered.length"><td colspan="3">Data tidak ditemukan.</td></tr></tbody></table></div>
    </section>
</template>
