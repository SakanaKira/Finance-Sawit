<script setup>
import { ref, computed, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { records, types, money, dateLabel } from '../demo';
import AppIcon from '../components/AppIcon.vue';
import FinancialReport from '../components/FinancialReport.vue';
import { exportReport, notaPages } from '../reportExport';
const financeReport = ref(null);
const reportPreview = ref(null);
const exportError = ref('');
const exporting = ref(false);
const preparedBy = ref('MUHAMAD MUZRIYONO');
const approvedBy = ref('ABI KASWANI');
try {
    const saved = JSON.parse(localStorage.getItem('report-signatures') || '{}');
    preparedBy.value = saved.preparedBy ?? preparedBy.value;
    approvedBy.value = saved.approvedBy ?? approvedBy.value;
} catch {
    // Use the default names when browser storage is unavailable.
}
watch([preparedBy, approvedBy], () => {
    try {
        localStorage.setItem('report-signatures', JSON.stringify({ preparedBy:preparedBy.value, approvedBy:approvedBy.value }));
    } catch {
        // The names remain available for this visit.
    }
});
const latest = records[0]?.date || new Date().toISOString().slice(0,10);
const start = ref(latest.slice(0,7) + '-01');
const end = ref(latest.slice(0,7) + '-' + String(new Date(Number(latest.slice(0,4)), Number(latest.slice(5,7)), 0).getDate()).padStart(2,'0'));
const type = ref('');
const page = usePage();
const reportKind = computed(() => new URL(page.url, 'http://localhost').searchParams.get('jenis') === 'keuangan' ? 'keuangan' : 'nota');
const reportTitle = computed(() => ({ keuangan:'Laporan Keuangan', nota:'Laporan Nota', barang:'Laporan Barang' }[reportKind.value] || 'Laporan Nota'));
const filtered = computed(() => records.filter(r => (!start.value || r.date >= start.value) && (!end.value || r.date <= end.value) && (!type.value || r.type === type.value) && (reportKind.value !== 'keuangan' || (r.financial_recorded && r.account_code))));
const sheets = computed(() => Array.from({ length:Math.ceil(filtered.value.length / 4) }, (_,i) => filtered.value.slice(i*4,i*4+4)));
async function download(format) {
    if (format === 'PDF') { window.print(); return; }
    exportError.value = '';
    exporting.value = true;
    try {
        if (reportKind.value === 'keuangan') {
            await financeReport.value?.download(format);
        } else if (reportPreview.value) {
            await exportReport(notaPages(reportPreview.value), format, 'laporan-' + reportKind.value + '-' + start.value);
        }
    } catch {
        exportError.value = 'Ekspor gagal. Pastikan foto nota dapat ditampilkan, lalu coba lagi.';
    } finally {
        exporting.value = false;
    }
}
</script>
<template>
    <div class="page-heading"><div><div class="eyebrow"><span></span> DOKUMEN LAPORAN</div><h1>{{ reportTitle }}</h1><p>Pratinjau dan ekspor nota berdasarkan periode.</p></div></div>
    <section class="panel padded report-controls">
        <div class="report-settings">
            <div><h2>Filter Laporan</h2><div class="filters"><label>Mulai<input v-model="start" type="date"></label><label>Sampai<input v-model="end" type="date"></label><label>Jenis nota<select v-model="type"><option value="">Semua jenis</option><option v-for="t in types" :key="t">{{ t }}</option></select></label></div></div>
            <div v-if="reportKind === 'nota'" class="signature-settings"><h2>Nama Tanda Tangan</h2><div class="filters">
                <label>Disiapkan oleh<input v-model="preparedBy" placeholder="Nama penyusun"></label>
                <label>Disetujui oleh<input v-model="approvedBy" placeholder="Nama pemberi persetujuan"></label>
            </div></div>
        </div>
        <div class="toolbar"><button v-for="format in ['Word','PDF','Excel']" :key="format" class="secondary" :disabled="exporting || !filtered.length" @click="download(format)"><AppIcon name="report" :size="16"/> {{ format }}</button></div>
        <p v-if="exportError" role="alert">{{ exportError }}</p>
    </section>
    <div class="preview-title"><h2>Preview Laporan</h2><span class="muted">{{ filtered.length }} {{ reportKind === 'keuangan' ? 'transaksi' : 'nota · 4 nota per halaman' }}</span></div>
    <FinancialReport v-if="reportKind === 'keuangan' && filtered.length" ref="financeReport" :rows="filtered" :start="start" :end="end" />
    <div v-if="reportKind !== 'keuangan'" ref="reportPreview">
    <section v-for="(sheet,i) in sheets" :key="i" class="report-sheet" :class="{ 'nota-paper': reportKind === 'nota' }">
        <div v-if="reportKind === 'nota' && i === 0" class="nota-paper-heading"><strong>LAPORAN NOTA KEBUN</strong><span>Estate Sungai Lestari</span><span>Periode {{ start }} – {{ end }}</span></div>
        <div v-else-if="reportKind !== 'nota'" class="sheet-heading"><b>LAPORAN BARANG</b><span>Estate Sungai Lestari · {{ start }} – {{ end }}</span></div>
        <div class="receipt-grid"><article v-for="r in sheet" :key="r.id" class="paper-receipt">
            <div class="receipt-paper-meta"><p class="receipt-date-line">NOTA TANGGAL : {{ r.date.split('-').reverse().join('-') }}</p><p class="receipt-number-line">{{ r.number }}</p></div>
            <img v-if="r.image" :src="r.image" :alt="'Foto nota ' + r.number">
            <p v-else class="receipt-no-photo">TIDAK ADA FOTO</p>
            <small>NOTA OPERASIONAL · {{ r.type }}</small><h3>{{ r.party }}</h3><hr>
            <p>Keterangan: {{ r.description || '-' }}</p>
            <div v-if="reportKind !== 'nota' && r.items?.length" class="report-items"><p v-for="(item,index) in r.items" :key="index">{{ item.name }} · {{ item.quantity }} {{ item.unit }} <span v-if="r.type === 'Pembelian'">· {{ money(item.subtotal) }}</span></p></div>
            <p v-else-if="reportKind !== 'nota' && (r.type === 'Pembelian' || r.type === 'Persediaan')">{{ r.item }} · {{ r.quantity }} {{ r.unit }}</p>
            <p v-if="r.type === 'Panen'">Blok {{ r.block }} · {{ r.quantity }} {{ r.unit }}</p>
            <strong v-if="!['Panen','Persediaan'].includes(r.type)">{{ money(r.amount) }}</strong>
        </article></div>
        <div v-if="reportKind === 'nota' && i === sheets.length - 1" class="lpj-signatures"><div>Disiapkan oleh<strong>{{ preparedBy || '________________' }}</strong></div><div>Disetujui oleh<strong>{{ approvedBy || '________________' }}</strong><span>PEMILIK</span></div></div>
        <div v-if="reportKind !== 'nota' || i === sheets.length - 1" class="sheet-footer">Halaman {{ i+1 }} / {{ sheets.length }}</div>
    </section>
    </div>
    <p v-if="!sheets.length" class="empty">Tidak ada nota pada periode ini.</p>
</template>
