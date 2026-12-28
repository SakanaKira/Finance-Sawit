<script setup>
import { computed, ref } from 'vue';
import { dateLabel } from '../demo';
import { exportReport, financePages } from '../reportExport';
const props = defineProps({ rows: Array, start: String, end: String });
const number = value => Number(value || 0).toLocaleString('id-ID', { minimumFractionDigits:2, maximumFractionDigits:2 });
const expenses = computed(() => props.rows.filter(r => r.type !== 'Pemasukan'));
const advances = computed(() => props.rows.filter(r => r.type === 'Pemasukan'));
const sum = rows => rows.reduce((total, row) => total + Number(row.amount || 0), 0);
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
            <section v-for="[label, entries] in [['Pengeluaran',expenses],['Uang Muka (Pemasukan)',advances]]" :key="label" style="margin-top:20px">
            <div class="table-scroll"><table class="lpj-table">
                <thead><tr><th colspan="8">{{ label }}</th></tr><tr><th>Tanggal</th><th>Uraian</th><th>Qty</th><th>Unit</th><th>Blok</th><th>Pihak</th><th>Jumlah (Rp)</th><th>Status</th></tr></thead>
                <tbody><tr v-for="r in entries" :key="r.id">
                    <td>{{ dateLabel(r.date) }}</td><td>{{ r.description }}</td>
                    <td>{{ r.items?.map(i => i.quantity).join(' / ') || r.quantity || '' }}</td>
                    <td>{{ r.items?.map(i => i.unit).join(' / ') || r.unit || '' }}</td><td>{{ r.block || '' }}</td>
                    <td>{{ r.party }}</td><td class="right">{{ number(r.amount) }}</td>
                    <td>{{ r.type === 'Kasbon' ? (r.paid ? 'Telah dibayar' : 'Belum dibayar') : '—' }}</td>
                </tr><tr v-if="!entries.length"><td colspan="8">Tidak ada transaksi.</td></tr></tbody>
                <tfoot><tr><th colspan="6">TOTAL {{ label.toUpperCase() }}</th><th class="right">{{ number(sum(entries)) }}</th><th></th></tr></tfoot>
            </table></div>
            </section>
        </div>
    </section>
</template>
