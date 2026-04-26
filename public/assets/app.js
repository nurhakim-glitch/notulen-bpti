(function () {
    'use strict';

    const list = document.getElementById('peserta-list');
    const addBtn = document.getElementById('add-peserta');

    function attachRemove(row) {
        const btn = row.querySelector('.remove-peserta');
        if (!btn) return;
        btn.addEventListener('click', function () {
            const rows = list.querySelectorAll('.peserta-row');
            if (rows.length <= 1) {
                row.querySelectorAll('input').forEach((i) => (i.value = ''));
                return;
            }
            row.remove();
        });
    }

    if (list) {
        list.querySelectorAll('.peserta-row').forEach(attachRemove);
    }

    if (addBtn && list) {
        addBtn.addEventListener('click', function () {
            const tpl = document.createElement('div');
            tpl.className = 'peserta-row';
            tpl.innerHTML =
                '<input type="text" name="peserta_nama[]" placeholder="Nama">' +
                '<input type="text" name="peserta_jabatan[]" placeholder="Jabatan">' +
                '<select name="peserta_kehadiran[]">' +
                '<option value="hadir">Hadir</option>' +
                '<option value="izin">Izin</option>' +
                '<option value="tidak_hadir">Tidak Hadir</option>' +
                '</select>' +
                '<button type="button" class="btn btn-ghost btn-sm remove-peserta" aria-label="Hapus">×</button>';
            list.appendChild(tpl);
            attachRemove(tpl);
            tpl.querySelector('input').focus();
        });
    }

    const delBtn = document.getElementById('delete-btn');
    if (delBtn) {
        delBtn.addEventListener('click', function () {
            if (!confirm('Hapus notulen ini? Tindakan tidak dapat dibatalkan.')) return;
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = delBtn.dataset.action;
            form.innerHTML =
                '<input type="hidden" name="csrf" value="' + delBtn.dataset.csrf + '">' +
                '<input type="hidden" name="id" value="' + delBtn.dataset.id + '">';
            document.body.appendChild(form);
            form.submit();
        });
    }
})();
