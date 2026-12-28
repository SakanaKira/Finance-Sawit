import { reactive } from 'vue';

export const menus = [
    ['dashboard', 'Dashboard', 'dashboard'], ['nota', 'Manajemen Nota', 'nota'],
    ['scan', 'Scan Nota / OCR', 'scan'], ['manajemen-keuangan', 'Manajemen Keuangan', 'wallet'], ['keuangan', 'Keuangan', 'wallet'],
    ['kasbon', 'Kasbon', 'cash'], ['pembelian', 'Pembelian', 'cart'],
    ['panen', 'Panen', 'harvest'], ['persediaan', 'Persediaan', 'box'],
    ['laporan', 'Laporan', 'report'], ['pengguna', 'Pengguna', 'users'],
    ['pengaturan', 'Pengaturan', 'settings'],
];
export const types = ['Pembelian', 'Pengeluaran', 'Panen', 'Pemasukan', 'Kasbon', 'Kasbon Barang', 'Persediaan'];
export const typeLabels = { Pembelian:'Belanja', Panen:'Panen', Pemasukan:'Modal Masuk', Kasbon:'Kasbon', 'Kasbon Barang':'Kasbon Barang', Tanggungan:'Tanggungan', Pengeluaran:'Pengeluaran', Persediaan:'Persediaan' };
export const financeAccounts = { KM:'Modal Masuk', KP:'Pengeluaran', KK:'Kasbon', KB:'Kasbon Barang', KH:'Panen' };
export const money = (value) => 'Rp ' + Number(value || 0).toLocaleString('id-ID');
export const dateLabel = (value) => new Date(value + 'T12:00:00').toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });

export const records = reactive([]);
export const chartMonths = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];

export const summary = reactive({ cashIn:0, cashOut:0, stock:[], monthly:{} });
