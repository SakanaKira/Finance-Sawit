<script setup>
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import AppIcon from '../components/AppIcon.vue';
import ReceiptForm from '../components/ReceiptForm.vue';
import { submitReceipt } from '../receipts';
import { parseReceiptText, readReceipt } from '../receiptOcr';
const errors = ref({});
const today = () => { const now = new Date(); return [now.getFullYear(), String(now.getMonth()+1).padStart(2,'0'), String(now.getDate()).padStart(2,'0')].join('-'); };
const image = ref('');
const emptyForm = () => ({ date:today(), type:'', party:'', description:'', amount:0, has_goods:false, items:[] });
const form = ref(emptyForm());
const fileInput = ref(null);
const dragging = ref(false);
const processing = ref(false);
const progress = ref(0);
const message = ref('');
const recognizedText = ref('');
const revision = ref(0);
function readImage(file) {
    return new Promise((resolve, reject) => {
        const reader = new FileReader();
        reader.onload = () => resolve(reader.result);
        reader.onerror = reject;
        reader.readAsDataURL(file);
    });
}
async function load(file) {
    if (!file || processing.value) return;
    if (!file.type.startsWith('image/') || file.size > 5 * 1024 * 1024) {
        message.value = 'Pilih gambar dengan ukuran maksimal 5 MB.';
        return;
    }
    processing.value = true;
    progress.value = 0;
    message.value = '';
    recognizedText.value = '';
    form.value = emptyForm();
    revision.value++;
    try {
        image.value = await readImage(file);
        const text = await readReceipt(file, event => {
            if (event.status === 'recognizing text') progress.value = Math.round(event.progress * 100);
        });
        recognizedText.value = text;
        const result = parseReceiptText(text);
        form.value = { ...emptyForm(), ...result };
        message.value = text.trim() ? 'Pembacaan selesai. Periksa dan lengkapi hasil sebelum menyimpan.' : 'Teks belum terbaca. Coba foto yang lebih jelas atau isi formulir manual.';
    } catch {
        message.value = 'OCR gagal membaca foto. Coba unggah ulang atau isi formulir manual.';
    } finally {
        processing.value = false;
        if (fileInput.value) fileInput.value.value = '';
    }
}
function save(data) {
    submitReceipt({ ...data, image:image.value, source:'scan' }, {
        onSuccess: () => router.visit('/nota'),
        onError: value => errors.value = value,
    });
}</script>
<template>
    <div class="page-heading"><div><div class="eyebrow"><span></span> DIGITALISASI DOKUMEN</div><h1>Scan Nota / OCR</h1><p>Unggah foto nota untuk mengisi formulir secara otomatis.</p></div></div>
    <div class="scan-grid">
        <section class="panel padded"><h2>Foto Nota</h2><p class="muted">Pilih gambar atau tarik ke area di bawah.</p>
            <div class="dropzone" :class="{ dragging }" @dragover.prevent="dragging = true" @dragleave.prevent="dragging = false" @drop.prevent="dragging = false; load($event.dataTransfer.files[0])">
                <img v-if="image" :src="image" alt="Preview foto nota">
                <template v-else><span class="stat-icon positive"><AppIcon name="upload" :size="26"/></span><strong>Tarik foto nota ke sini</strong><small>Format JPG, PNG atau gambar lainnya</small></template>
                <button class="secondary" :disabled="processing" @click="fileInput.click()">Pilih foto</button>
                <input ref="fileInput" type="file" accept="image/*" hidden @change="load($event.target.files[0])">
            </div>
        </section>
        <section class="panel padded"><h2>Hasil Pembacaan</h2><p class="muted">Data dari foto dapat Anda periksa dan ubah sebelum disimpan.</p>
            <p v-if="processing" role="status">Membaca foto… {{ progress }}%</p>
            <p v-if="message" role="status" class="muted">{{ message }}</p>
            <details v-if="recognizedText"><summary>Teks yang terbaca</summary><pre style="white-space:pre-wrap">{{ recognizedText }}</pre></details>
            <ReceiptForm v-if="!processing" :key="revision" :initial="form" :errors="errors" @save="save" @cancel="router.visit('/nota')" />
        </section>
    </div>
</template>
