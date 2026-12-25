import { reactive } from 'vue';

export const menus = [
    ['dashboard', 'Dashboard', 'dashboard'], ['nota', 'Manajemen Nota', 'nota'],
    ['scan', 'Scan Nota / OCR', 'scan'], ['keuangan', 'Keuangan', 'wallet'],
    ['kasbon', 'Kasbon', 'cash'], ['pembelian', 'Pembelian', 'cart'],
    ['panen', 'Panen', 'harvest'], ['persediaan', 'Persediaan', 'box'],
    ['laporan', 'Laporan', 'report'], ['pengguna', 'Pengguna', 'users'],
    ['pengaturan', 'Pengaturan', 'settings'],
];
export const types = ['Pemasukan', 'Pengeluaran', 'Kasbon', 'Pembelian', 'Panen', 'Persediaan'];
export const money = (value) => 'Rp ' + Number(value || 0).toLocaleString('id-ID');
export const dateLabel = (value) => new Date(value + 'T12:00:00').toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });

export const records = reactive([]);
export const chartMonths = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];

export const summary = reactive({ cashIn:0, cashOut:0, stock:[], monthly:{} });
