<script>
    (function () {
        function initBulkSelection() {
            const selectAll = document.getElementById('selectAllRows');
            const bulkBar = document.getElementById('bulkActionBar');
            const countEl = document.getElementById('bulkSelectedCount');
            const clearBtn = document.getElementById('bulkClearSelection');

            if (!bulkBar || bulkBar.dataset.bulkBound === '1') {
                return;
            }
            bulkBar.dataset.bulkBound = '1';

            const bulkForms = Array.from(bulkBar.querySelectorAll('form'));
            const getCheckboxes = () => Array.from(document.querySelectorAll('.js-row-checkbox:not(:disabled)'));

            function syncBulkUi() {
                const checkboxes = getCheckboxes();
                const checked = checkboxes.filter(cb => cb.checked);
                const total = checkboxes.length;
                const selectedCount = checked.length;

                if (countEl) {
                    countEl.textContent = String(selectedCount);
                }

                if (selectedCount > 0) {
                    bulkBar.classList.remove('d-none');
                    bulkBar.classList.add('d-flex');
                } else {
                    bulkBar.classList.add('d-none');
                    bulkBar.classList.remove('d-flex');
                }

                if (selectAll) {
                    selectAll.checked = total > 0 && selectedCount === total;
                    selectAll.indeterminate = selectedCount > 0 && selectedCount < total;
                    selectAll.disabled = total === 0;
                    selectAll.style.cursor = total === 0 ? 'not-allowed' : 'pointer';
                }

                checkboxes.forEach(cb => {
                    const row = cb.closest('tr');
                    if (row) {
                        row.classList.toggle('table-active', cb.checked);
                    }
                });
            }

            if (selectAll) {
                selectAll.addEventListener('change', function () {
                    const state = this.checked;
                    getCheckboxes().forEach(cb => {
                        cb.checked = state;
                    });
                    syncBulkUi();
                });
            }

            document.addEventListener('change', function (event) {
                if (event.target && event.target.classList.contains('js-row-checkbox')) {
                    syncBulkUi();
                }
            });

            if (clearBtn) {
                clearBtn.addEventListener('click', function () {
                    getCheckboxes().forEach(cb => {
                        cb.checked = false;
                    });
                    syncBulkUi();
                });
            }

            bulkForms.forEach(function (form) {
                form.addEventListener('submit', function (event) {
                    const checked = getCheckboxes().filter(cb => cb.checked);
                    if (checked.length === 0) {
                        event.preventDefault();
                        return;
                    }

                    const customConfirm = form.getAttribute('data-confirm-message');
                    const label = form.getAttribute('data-entity-label') || 'data';
                    const message = customConfirm
                        ? customConfirm.replace('{count}', String(checked.length))
                        : 'Yakin ingin menghapus ' + checked.length + ' ' + label + ' yang dipilih? Tindakan ini tidak dapat dibatalkan.';

                    if (!window.confirm(message)) {
                        event.preventDefault();
                        return;
                    }

                    const inputsWrap = form.querySelector('.js-bulk-inputs') || form.querySelector('#bulkDeleteInputs');
                    if (!inputsWrap) {
                        return;
                    }

                    inputsWrap.innerHTML = '';
                    checked.forEach(cb => {
                        const input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = 'ids[]';
                        input.value = cb.value;
                        inputsWrap.appendChild(input);
                    });
                });
            });

            syncBulkUi();
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initBulkSelection);
        } else {
            initBulkSelection();
        }
    })();
</script>
