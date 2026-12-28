<script setup>
import { money, dateLabel, typeLabels } from '../demo';
defineProps({ receipt: Object });
defineEmits(['back','edit']);
</script>
<template>
    <div class="document-detail">
        <button class="back-link" @click="$emit('back')">← Kembali ke Daftar</button>
        <div class="page-heading"><div><div class="eyebrow"><span></span> DETAIL DOKUMEN</div><h1>Nota {{ receipt.number }}</h1><p>{{ typeLabels[receipt.type] || receipt.type }} · {{ dateLabel(receipt.date) }}</p></div><span class="badge" :class="receipt.type.toLowerCase()">{{ typeLabels[receipt.type] || receipt.type }}</span></div>
        <section class="panel padded">
            <h2>Informasi Dokumen</h2>
            <div class="document-info">
                <div v-for="[label,value] in [['Nomor nota',receipt.number],['Tanggal',dateLabel(receipt.date)],['Jenis nota',receipt.type],['Nama pihak',receipt.party],['Keterangan',receipt.description],['Status pembayaran',receipt.paid ? 'Sudah dibayar / dicairkan' : 'Belum dibayar / dicairkan']]" :key="label"><small>{{ label }}</small><strong>{{ value }}</strong></div>
            </div>
            <div v-if="receipt.image" class="document-photo"><small>Foto nota</small><a :href="receipt.image" target="_blank" rel="noopener"><img :src="receipt.image" alt="Foto nota"></a></div>
        </section>
        <section class="panel padded">
            <h2>Item Nota</h2>
            <div v-if="receipt.ocr_lines?.length" class="table-scroll detail-items"><table><thead><tr><th>Keterangan</th><th>Qty</th><th class="text-right">Nominal</th></tr></thead><tbody><tr v-for="(line,index) in receipt.ocr_lines" :key="index"><td>{{ line.description }}</td><td>{{ line.quantity ?? 1 }}</td><td class="text-right">{{ money(line.amount) }}</td></tr></tbody></table></div>
            <div v-else-if="receipt.items?.length" class="table-scroll detail-items"><table><thead><tr><th>Nama barang</th><th>Jumlah</th><th>Satuan</th><th class="text-right">Subtotal</th></tr></thead><tbody><tr v-for="(item,index) in receipt.items" :key="index"><td>{{ item.name }}</td><td>{{ item.quantity }}</td><td>{{ item.unit }}</td><td class="text-right">{{ receipt.type === 'Pembelian' ? money(item.subtotal) : '—' }}</td></tr></tbody></table></div>
            <p v-else-if="receipt.type === 'Panen'" class="muted">Blok {{ receipt.block }} · {{ receipt.quantity }} {{ receipt.unit }}</p>
            <p v-else class="muted">Tidak ada item barang.</p>
            <div class="document-total"><span>Total nota</span><strong>{{ money(receipt.amount) }}</strong></div>
        </section>
        <div class="form-actions"><button class="secondary" @click="$emit('back')">Kembali</button><button class="primary" @click="$emit('edit')">Edit nota</button></div>
    </div>
</template>
