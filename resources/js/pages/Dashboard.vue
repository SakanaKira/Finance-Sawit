<script setup>
import { computed, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import AppIcon from '../components/AppIcon.vue';
import ReceiptTable from '../components/ReceiptTable.vue';
import { records, chartMonths, money, types, summary } from '../demo';

const years = computed(() => [...new Set([new Date().getFullYear().toString(), ...records.map(r => r.date.slice(0,4))])].sort().reverse());
const year = ref(records[0]?.date.slice(0,4) || years.value[0]);
const selected = ref(0);
const period = computed(() => records[0]?.date.slice(0,7) || new Date().toISOString().slice(0,7));
const monthRows = computed(() => records.filter(r => r.date.startsWith(period.value)));
const cashIn = r => r.type === 'Pemasukan' && r.paid ? r.amount : 0;
const cashOut = r => ['Pengeluaran','Pembelian','Kasbon'].includes(r.type) && r.paid ? r.amount : 0;
const sum = (rows, fn) => rows.reduce((total,r) => total + fn(r), 0);
const stats = computed(() => [
    ['Total Pemasukan', money(summary.monthly[period.value]?.income || 0), 'incoming','positive'],
    ['Total Pengeluaran', money(summary.monthly[period.value]?.expense || 0), 'outgoing','negative'],
    ['Saldo Kas', money(summary.cashIn - summary.cashOut), 'wallet','balance'],
    ['Total Kasbon', money(summary.monthly[period.value]?.kasbon || 0), 'cash','advance'],
]);
const monthly = key => chartMonths.map((_,i) => summary.monthly[year.value + '-' + String(i+1).padStart(2,'0')]?.[key] || 0);
const income = computed(() => monthly('income'));
const expense = computed(() => monthly('expense'));
const maximum = computed(() => Math.max(1, Math.ceil(Math.max(...income.value,...expense.value) / 1000000)) * 1000000);
const x = i => 48 + i * 48;
const y = v => 190 - v / maximum.value * 180;
const points = values => values.map((v,i) => x(i) + ',' + y(v)).join(' ');
const colors = ['#31865c','#86b96b','#a7b5ac','#d4a94e','#6b9c89','#c7ba84'];
const categories = computed(() => types.map((label,i) => ({ label, color:colors[i], count:monthRows.value.filter(r => r.type === label).length })));
const donut = computed(() => {
    if (!monthRows.value.length) return '#e5ebe3';
    let start = 0;
    return 'conic-gradient(' + categories.value.filter(c => c.count).map(c => {
        const end = start + c.count / monthRows.value.length * 100;
        const stop = c.color + ' ' + start + '% ' + end + '%';
        start = end;
        return stop;
    }).join(',') + ')';
});
const periodLabel = computed(() => new Date(period.value + '-01T12:00:00').toLocaleDateString('id-ID',{ month:'long', year:'numeric' }));
</script>
<template>
    <div class="page-heading"><div><div class="eyebrow"><span></span> RINGKASAN OPERASIONAL</div><h1>Dashboard</h1><p>Pantau kondisi keuangan dan aktivitas kebun Anda dalam satu tampilan.</p></div><div class="date-chip"><AppIcon name="calendar" :size="17" /> {{ periodLabel }}</div></div>
    <div class="stats-grid"><article v-for="[label,value,icon,tone] in stats" :key="label" class="stat-card">
        <div class="stat-top"><span class="stat-icon" :class="tone"><AppIcon :name="icon" :size="22" /></span></div>
        <div class="stat-label">{{ label }}</div><div class="stat-value">{{ value }}</div><small>{{ label === 'Saldo Kas' ? 'Saldo seluruh periode' : periodLabel }}</small>
    </article></div>
    <div class="charts-grid">
        <section class="panel chart-panel">
            <div class="panel-heading"><div><h2>Arus Keuangan</h2><p>Perkembangan pemasukan dan pengeluaran</p></div><select v-model="year" aria-label="Tahun grafik"><option v-for="y in years" :key="y">{{ y }}</option></select></div>
            <div class="chart-legend"><span><i style="background:#287a51"></i>Pemasukan</span><span><i style="background:#a8bc8c"></i>Pengeluaran</span></div>
            <svg class="line-chart" viewBox="0 0 600 220" role="img" aria-label="Grafik arus keuangan bulanan">
                <defs><linearGradient id="chartfill" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="#65a87e" stop-opacity=".24"/><stop offset="100%" stop-color="#65a87e" stop-opacity=".02"/></linearGradient></defs>
                <g v-for="v in [0,25,50,75,100]" :key="v"><line x1="48" :y1="190-v*1.8" x2="576" :y2="190-v*1.8" stroke="#e4eae5" stroke-dasharray="4 4"/><text x="39" :y="194-v*1.8" text-anchor="end" class="axis">{{ (maximum*v/100/1000000).toLocaleString('id-ID') }} jt</text></g>
                <polygon :points="'48,190 ' + points(income) + ' 576,190'" fill="url(#chartfill)" />
                <polyline :points="points(expense)" fill="none" stroke="#a8bc8c" stroke-width="2.8" stroke-linejoin="round"/>
                <polyline :points="points(income)" fill="none" stroke="#287a51" stroke-width="3.2" stroke-linejoin="round"/>
                <g v-for="(month,i) in chartMonths" :key="month" @mouseenter="selected = i">
                    <rect :x="x(i)-18" y="0" width="36" height="195" fill="transparent"/>
                    <circle v-if="selected === i" :cx="x(i)" :cy="y(income[i])" r="5" fill="#287a51" stroke="white" stroke-width="2"><title>{{ month }}: {{ money(income[i]) }}</title></circle>
                    <text :x="x(i)" y="212" text-anchor="middle" class="axis">{{ month }}</text>
                </g>
            </svg>
        </section>
        <section class="panel distribution"><div class="panel-heading"><div><h2>Distribusi Jenis Nota</h2><p>Komposisi nota {{ periodLabel }}</p></div></div>
            <div class="donut" :style="{ background:donut }"><div><strong>{{ monthRows.length }}</strong><small>Total nota</small></div></div>
            <div class="distribution-list"><div v-for="c in categories.filter(c => c.count)" :key="c.label"><span><i :style="{ background:c.color }"></i>{{ c.label }}</span><b>{{ Math.round(c.count / monthRows.length * 100) }}%</b></div></div>
        </section>
    </div>
    <section class="panel recent"><div class="panel-heading"><div><h2>Transaksi Terbaru</h2><p>Aktivitas nota terakhir yang tercatat</p></div><Link href="/nota" class="secondary">Lihat semua <AppIcon name="arrow" :size="16" /></Link></div><ReceiptTable :rows="records.slice(0,5)" /></section>
</template>
