import { router } from '@inertiajs/vue3';

export async function submitReceipt(form, callbacks, id = null) {
    const data = { ...form };
    const image = data.image;
    delete data.image;
    delete data.id;
    delete data.number;
    if (image?.startsWith('data:')) {
        const blob = await (await fetch(image)).blob();
        data.photo = new File([blob], 'nota.' + (blob.type.split('/')[1] || 'png'), { type:blob.type });
    }
    if (id) data._method = 'PUT';
    router.post(id ? '/receipts/' + id : '/receipts', data, { forceFormData:true, ...callbacks });
}
