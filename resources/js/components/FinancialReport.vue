<script setup>
import { computed, ref } from 'vue';
import { dateLabel } from '../demo';
import { exportReport, financePages } from '../reportExport';
const props = defineProps({ rows: Array, start: String, end: String });
const number = value => Number(value || 0).toLocaleString('id-ID', { minimumFractionDigits:2, maximumFractionDigits:2 });
const total = computed(() => props.rows.filter(r => r.type !== 'Kasbon').reduce((sum,r) => sum + r.amount,0));
const advances = computed(() => props.rows.filter(r => r.type === 'Kasbon').reduce((sum,r) => sum + r.amount,0));
const sheet = ref(null);
async function download(format) {
    if (format === 'PDF') { window.print(); return; }
    await exportReport(financePages(sheet.value), format, 'LPJ-keuangan-' + props.start);
}
defineExpose({ download });
</script>
<template>
    <section class="finance-report">
        <div ref="sheet" class="finance-report-sheet">
            <div class="lpj-heading"><div><b>KEPERLUAN</b> · OPERASIONAL KEBUN</div><div><strong>LAPORAN PERTANGGUNGJAWABAN (LPJ)</strong><br><b>PERMINTAAN UANG MUKA OPERASIONAL KEBUN</b><br>PERIODE · {{ start }} – {{ end }}</div></div>
            <div class="table-scroll"><table class="lpj-table">
                <thead><tr><th>Tanggal</th><th>Uraian</th><th>Qty</th><th>Unit</th><th>Blok</th><th>Keterangan</th><th>Jumlah (Rp)</th><th>Status</th><th>Kasbon (Rp)</th></tr></thead>
                <tbody><tr v-for="r in rows" :key="r.id">
                    <td>{{ dateLabel(r.date) }}</td><td>{{ r.description }}</td>
                    <td>{{ r.items?.map(i => i.quantity).join(' / ') || r.quantity || '' }}</td>
                    <td>{{ r.items?.map(i => i.unit).join(' / ') || r.unit || '' }}</td><td>{{ r.block || '' }}</td>
                    <td>{{ r.party }}</td><td class="right">{{ r.type === 'Kasbon' ? '' : number(r.amount) }}</td>
                    <td>{{ r.paid ? 'Dibayar' : 'Belum dibayar' }}</td><td class="right">{{ r.type === 'Kasbon' ? number(r.amount) : '' }}</td>
                </tr></tbody>
                <tfoot><tr><th colspan="6">TOTAL UANG MUKA</th><th class="right">{{ number(total) }}</th><th></th><th class="right">{{ number(advances) }}</th></tr></tfoot>
            </table></div>
        </div>
    </section>
</template>
