<script setup>
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import AppIcon from '../components/AppIcon.vue';
import ReceiptForm from '../components/ReceiptForm.vue';
import { submitReceipt } from '../receipts';
const errors = ref({});
const image = ref('');
const form = ref({ date:'2025-10-28', type:'Pembelian', party:'CV Tani Makmur', description:'Pembelian pupuk NPK', amount:8750000 });
const fileInput = ref(null);
const dragging = ref(false);
function load(file) {
    if (!file?.type.startsWith('image/')) return;
    const reader = new FileReader();
    reader.onload = () => { image.value = reader.result; form.value = { date:'2025-10-28', type:'Pembelian', party:'CV Tani Makmur', description:'Pembelian pupuk NPK', amount:8750000 }; };
    reader.readAsDataURL(file);
}
function save(data) {
    submitReceipt({ ...data, image:image.value }, {
        onSuccess: () => router.visit('/nota'),
        onError: value => errors.value = value,
    });
}</script>
<template>
    <div class="page-heading"><div><div class="eyebrow"><span></span> DIGITALISASI DOKUMEN</div><h1>Scan Nota / OCR</h1><p>Unggah foto nota dan periksa hasil pembacaan contoh.</p></div></div>
    <div class="scan-grid">
        <section class="panel padded"><h2>Foto Nota</h2><p class="muted">Pilih gambar atau tarik ke area di bawah.</p>
            <div class="dropzone" :class="{ dragging }" @dragover.prevent="dragging = true" @dragleave.prevent="dragging = false" @drop.prevent="dragging = false; load($event.dataTransfer.files[0])">
                <img v-if="image" :src="image" alt="Preview foto nota">
                <template v-else><span class="stat-icon positive"><AppIcon name="upload" :size="26"/></span><strong>Tarik foto nota ke sini</strong><small>Format JPG, PNG atau gambar lainnya</small></template>
                <button class="secondary" @click="fileInput.click()">Pilih foto</button>
                <input ref="fileInput" type="file" accept="image/*" hidden @change="load($event.target.files[0])">
            </div>
        </section>
        <section class="panel padded"><h2>Hasil Pembacaan</h2><p class="muted">Data simulasi dapat Anda ubah sebelum disimpan.</p>
            <ReceiptForm v-if="form" :key="image" :initial="form" :errors="errors" @save="save" @cancel="router.visit('/nota')" />
        </section>
    </div>
</template>
