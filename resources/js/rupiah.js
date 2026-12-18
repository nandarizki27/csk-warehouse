/** Hanya angka 0-9. */
export function digitsOnly(value) {
    return String(value ?? '').replace(/\D/g, '');
}

/** "3000000" -> "3.000.000" (pemisah ribuan gaya Indonesia). */
export function formatRupiah(value) {
    const d = digitsOnly(value).replace(/^0+(?=\d)/, '');
    return d.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
}

/**
 * Directive Alpine `x-rupiah`: titik ribuan otomatis saat mengetik, kursor tetap
 * di posisi yang benar. Nilai dikirim sebagai angka murni saat form di-submit.
 * Event `rupiah-input` (detail.raw = number) dikirim untuk perhitungan di form.
 */
export default function rupiahDirective(Alpine) {
    Alpine.directive('rupiah', (el, _args, { cleanup }) => {
        el.setAttribute('inputmode', 'numeric');
        el.setAttribute('autocomplete', 'off');

        const apply = () => {
            const caret = el.selectionStart ?? el.value.length;
            const digitsBeforeCaret = digitsOnly(el.value.slice(0, caret)).length;
            el.value = formatRupiah(el.value);

            // pulihkan kursor setelah titik disisipkan
            let pos = 0;
            let seen = 0;
            while (pos < el.value.length && seen < digitsBeforeCaret) {
                if (/\d/.test(el.value[pos])) seen++;
                pos++;
            }
            if (document.activeElement === el) el.setSelectionRange(pos, pos);

            el.dispatchEvent(new CustomEvent('rupiah-input', { bubbles: true, detail: { raw: Number(digitsOnly(el.value)) || 0 } }));
        };

        const strip = () => { el.value = digitsOnly(el.value); };
        const restore = () => { el.value = formatRupiah(el.value); };

        el.addEventListener('input', apply);
        const form = el.form;
        form?.addEventListener('submit', strip);
        // jika submit dibatalkan (validasi browser), tampilkan lagi format titik
        form?.addEventListener('invalid', restore, true);
        el.value = formatRupiah(el.value);
        // tunda sedikit: listener @rupiah-input pada elemen yang sama baru terpasang setelah directive ini
        queueMicrotask(() => el.dispatchEvent(new CustomEvent('rupiah-input', { bubbles: true, detail: { raw: Number(digitsOnly(el.value)) || 0 } })));

        cleanup(() => {
            el.removeEventListener('input', apply);
            form?.removeEventListener('submit', strip);
            form?.removeEventListener('invalid', restore, true);
        });
    });
}
