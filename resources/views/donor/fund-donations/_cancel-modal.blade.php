<dialog id="fund-cancel-modal" class="m-auto w-[calc(100%-2rem)] max-w-md rounded-xl bg-white p-0 shadow-xl backdrop:bg-gray-900/50">
    <form method="POST" class="p-5">
        @csrf
        @method('DELETE')

        <h2 class="text-lg font-semibold text-gray-900">Batalkan donasi <span data-slot="code"></span>?</h2>
        <p class="mt-2 text-sm text-gray-500">
            Donasi yang masih menunggu verifikasi dapat dibatalkan. Donasi yang sudah terverifikasi tidak dapat dibatalkan.
        </p>

        <label for="fund_cancel_reason" class="mt-4 mb-2 block text-sm font-medium text-gray-900">Alasan (wajib)</label>
        <select id="fund_cancel_reason" name="cancel_reason"
                class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-blue-500 focus:ring-blue-500">
            <option value="Salah memilih kejadian" selected>Salah memilih kejadian</option>
            <option value="Salah nominal transfer">Salah nominal transfer</option>
            <option value="Belum jadi melakukan transfer">Belum jadi melakukan transfer</option>
        </select>

        <div class="mt-5 flex flex-col-reverse gap-2 min-[380px]:flex-row min-[380px]:justify-end">
            <button type="button" data-close
                    class="min-h-11 rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-900 hover:bg-gray-100 focus:outline-none focus:ring-4 focus:ring-blue-300">
                Kembali
            </button>
            <button type="submit"
                    class="min-h-11 rounded-lg bg-red-600 px-4 py-2 text-sm font-medium text-white hover:bg-red-700 focus:outline-none focus:ring-4 focus:ring-red-300">
                Batalkan Donasi
            </button>
        </div>
    </form>
</dialog>

<script>
    (() => {
        const dialog = document.getElementById('fund-cancel-modal');
        if (!dialog || dialog.dataset.bound) return;
        dialog.dataset.bound = '1';

        const form = dialog.querySelector('form');
        let trigger = null;

        document.querySelectorAll('[data-fund-cancel]').forEach(btn => btn.addEventListener('click', () => {
            trigger = btn;
            form.action = btn.dataset.action;
            dialog.querySelector('[data-slot=code]').textContent = btn.dataset.code;
            document.body.style.overflow = 'hidden';
            dialog.showModal();
        }));

        dialog.querySelector('[data-close]').addEventListener('click', () => dialog.close());
        dialog.addEventListener('click', e => { if (e.target === dialog) dialog.close(); });
        dialog.addEventListener('close', () => {
            document.body.style.overflow = '';
            trigger?.focus();
        });
    })();
</script>
