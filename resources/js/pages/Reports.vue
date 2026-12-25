<script setup>
import { ref, computed } from 'vue';
import { records, types, money, dateLabel } from '../demo';
import AppIcon from '../components/AppIcon.vue';
const start = ref('2025-10-01');
const end = ref('2025-10-31');
const type = ref('');
const filtered = computed(() => records.filter(r => (!start.value || r.date >= start.value) && (!end.value || r.date <= end.value) && (!type.value || r.type === type.value)));
const sheets = computed(() => Array.from({ length:Math.ceil(filtered.value.length / 4) }, (_,i) => filtered.value.slice(i*4,i*4+4)));
function download(format) {
    if (format === 'PDF') { window.print(); return; }
    const escape = s => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const rows = filtered.value.map(r => '<tr>' + [r.number,r.date,r.party,r.type,r.description,r.amount].map(v => '<td>'+escape(v)+'</td>').join('') + '</tr>').join('');
    const blob = new Blob(['<html><meta charset="utf-8"><table border="1"><tr><th>Nomor</th><th>Tanggal</th><th>Pihak</th><th>Jenis</th><th>Keterangan</th><th>Nominal</th></tr>'+rows+'</table></html>'], {type: format === 'Word' ? 'application/msword' : 'application/vnd.ms-excel'});
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a'); link.href = url; link.download = 'laporan-nota.' + (format === 'Word' ? 'doc' : 'xls'); link.click(); URL.revokeObjectURL(url);
}
</script>
<template>
    <div class="page-heading"><div><div class="eyebrow"><span></span> DOKUMEN LAPORAN</div><h1>Laporan</h1><p>Pratinjau dan ekspor nota berdasarkan periode.</p></div></div>
    <section class="panel padded report-controls"><h2>Filter Laporan</h2><div class="filters"><label>Mulai<input v-model="start" type="date"></label><label>Sampai<input v-model="end" type="date"></label><label>Jenis nota<select v-model="type"><option value="">Semua jenis</option><option v-for="t in types" :key="t">{{ t }}</option></select></label></div>
        <div class="toolbar"><button v-for="format in ['Word','PDF','Excel']" :key="format" class="secondary" @click="download(format)"><AppIcon name="report" :size="16"/> {{ format }}</button></div>
    </section>
    <div class="preview-title"><h2>Preview Laporan</h2><span class="muted">{{ filtered.length }} nota · 4 nota per halaman</span></div>
    <section v-for="(sheet,i) in sheets" :key="i" class="report-sheet">
        <div class="sheet-heading"><b>LAPORAN NOTA KEBUN</b><span>Estate Sungai Lestari · {{ start }} – {{ end }}</span></div>
        <div class="receipt-grid"><article v-for="r in sheet" :key="r.id" class="paper-receipt"><img v-if="r.image" :src="r.image" alt="Foto nota"><template v-else><small>NOTA OPERASIONAL</small><h3>{{ r.party }}</h3><hr><p>{{ r.number }}</p><p>{{ dateLabel(r.date) }}</p><p>{{ r.description }}</p><strong>{{ money(r.amount) }}</strong></template></article></div>
        <div class="sheet-footer">Halaman {{ i+1 }} / {{ sheets.length }}</div>
    </section>
    <p v-if="!sheets.length" class="empty">Tidak ada nota pada periode ini.</p>
</template>
