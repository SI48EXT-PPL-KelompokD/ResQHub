<dialog id="fund-verify-modal" class="m-auto w-[calc(100%-2rem)] max-w-md rounded-xl bg-white p-0 shadow-xl backdrop:bg-gray-900/50">
    <form method="POST" class="p-5">
        @csrf
        @method('PATCH')

        <div class="flex items-start justify-between gap-3">
            <h2 class="text-lg font-semibold text-gray-900">Verifikasi donasi <span data-slot="code"></span></h2>
            <button type="button" data-close class="text-slate-400 hover:text-slate-600 p-1 rounded-lg">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <p class="mt-2 text-sm text-gray-500">
            <span data-slot="summary"></span> ·
            <a data-slot="proof" href="#" target="_blank" class="font-medium text-blue-600 hover:underline">Lihat bukti transfer</a>.
        </p>

        <label for="verify_note" class="mt-4 mb-1.5 block text-sm font-medium text-gray-900">Catatan / alasan penolakan</label>
        <input type="text" id="verify_note" name="note" maxlength="255"
               placeholder="Dana masuk 15 Okt 09.12 (wajib jika menolak)"
               class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-blue-500 focus:ring-blue-500">

        <div class="mt-5 flex flex-col-reverse gap-2 min-[380px]:flex-row min-[380px]:justify-end">
            <button type="button" data-close
                    class="min-h-11 rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-900 hover:bg-gray-100">
                Batal
            </button>
            <button type="submit" name="decision" value="ditolak"
                    class="min-h-11 rounded-lg bg-red-600 px-4 py-2 text-sm font-medium text-white hover:bg-red-700">
                Tolak
            </button>
            <button type="submit" name="decision" value="terverifikasi"
                    class="min-h-11 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700">
                Verifikasi
            </button>
        </div>
    </form>
</dialog>

<script>
    (() => {
        const dialog = document.getElementById('fund-verify-modal');
        if (!dialog || dialog.dataset.bound) return;
        dialog.dataset.bound = '1';

        const form = dialog.querySelector('form');
        let trigger = null;

        document.querySelectorAll('[data-fund-verify]').forEach(btn => btn.addEventListener('click', () => {
            trigger = btn;
            form.action = btn.dataset.action;
            dialog.querySelector('[data-slot=code]').textContent = btn.dataset.code;
            dialog.querySelector('[data-slot=summary]').textContent = btn.dataset.summary;
            dialog.querySelector('[data-slot=proof]').href = btn.dataset.proof;
            dialog.querySelector('#verify_note').value = '';
            document.body.style.overflow = 'hidden';
            dialog.showModal();
        }));

        dialog.querySelectorAll('[data-close]').forEach(el => el.addEventListener('click', () => dialog.close()));
        dialog.addEventListener('click', e => { if (e.target === dialog) dialog.close(); });
        dialog.addEventListener('close', () => {
            document.body.style.overflow = '';
            trigger?.focus();
        });
    })();
</script>
