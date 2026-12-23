(() => {
    const FLASH_KEY = 'absensi_api_flash';

    const DT_LANGUAGE_ID = {
        processing: 'Memuat data...',
        search: 'Cari:',
        searchPlaceholder: 'Ketik kata kunci...',
        lengthMenu: 'Tampilkan _MENU_ data',
        info: 'Menampilkan _START_–_END_ dari _TOTAL_ data',
        infoEmpty: 'Menampilkan 0 data',
        infoFiltered: '(disaring dari _MAX_ total data)',
        zeroRecords: 'Data tidak ditemukan.',
        emptyTable: 'Belum ada data.',
        paginate: {
            first: '«',
            previous: '‹',
            next: '›',
            last: '»',
        },
    };

    class ApiError extends Error {
        constructor(status, message, errors = null) {
            super(message);
            this.name = 'ApiError';
            this.status = status;
            this.errors = errors;
        }
    }

    function csrfToken() {
        return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    }

    function buildUrl(url, params) {
        if (!params) {
            return url;
        }

        const query = new URLSearchParams();

        Object.entries(params).forEach(([key, value]) => {
            if (value !== null && value !== undefined && String(value).trim() !== '') {
                query.set(key, String(value));
            }
        });

        const qs = query.toString();

        if (!qs) {
            return url;
        }

        return url + (url.includes('?') ? '&' : '?') + qs;
    }

    async function request(url, { method = 'GET', data = null, params = null } = {}) {
        const upperMethod = method.toUpperCase();

        const headers = {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
        };

        const options = {
            method: upperMethod,
            headers,
            credentials: 'same-origin',
        };

        if (upperMethod !== 'GET' && upperMethod !== 'HEAD') {
            headers['X-CSRF-TOKEN'] = csrfToken();

            if (data !== null) {
                headers['Content-Type'] = 'application/json';
                options.body = JSON.stringify(data);
            }
        }

        const response = await fetch(buildUrl(url, params), options);
        const contentType = response.headers.get('content-type') || '';

        const payload = contentType.includes('application/json')
            ? await response.json().catch(() => null)
            : null;

        if (response.status === 401 || response.status === 419) {
            const msg = response.status === 419
                ? 'Sesi kedaluwarsa. Muat ulang halaman atau masuk kembali.'
                : 'Sesi login telah berakhir. Silakan masuk kembali.';

            throw new ApiError(response.status, msg);
        }

        if (!response.ok) {
            const message = payload?.message || `Terjadi kesalahan (HTTP ${response.status}).`;
            throw new ApiError(response.status, message, payload?.errors || null);
        }

        return payload;
    }

    function escape(value) {
        if (value === null || value === undefined) {
            return '';
        }

        return String(value)
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#039;');
    }

    function alert(message, type = 'success', errors = null) {
        const container = document.getElementById('api-alert');

        if (!container) {
            return;
        }

        if (!message && !errors) {
            container.innerHTML = '';
            return;
        }

        let body = '';

        if (errors && typeof errors === 'object') {
            const items = Object.values(errors)
                .flat()
                .map((msg) => `<li>${escape(msg)}</li>`)
                .join('');

            body = `
                <strong>Periksa kembali data Anda:</strong>
                <ul class="mb-0">
                    ${items}
                </ul>
            `;
        } else {
            body = escape(message);
        }

        container.innerHTML = `
            <div class="alert alert-${escape(type)} alert-dismissible fade show" role="alert">
                ${body}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        `;
    }

    function flash(message, type = 'success') {
        try {
            sessionStorage.setItem(FLASH_KEY, JSON.stringify({ message, type }));
        } catch {
            // Abaikan jika sessionStorage tidak tersedia.
        }
    }

    function consumeFlash() {
        try {
            const raw = sessionStorage.getItem(FLASH_KEY);

            if (!raw) {
                return;
            }

            sessionStorage.removeItem(FLASH_KEY);

            const parsed = JSON.parse(raw);

            if (parsed?.message) {
                alert(parsed.message, parsed.type || 'success');
            }
        } catch {
            // Abaikan jika sessionStorage tidak valid.
        }
    }

    function clearFormErrors(form) {
        form.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
        form.querySelectorAll('.js-api-feedback').forEach((el) => el.remove());
        alert('');
    }

    function showFormErrors(form, error) {
        clearFormErrors(form);

        if (error?.errors && typeof error.errors === 'object') {
            Object.entries(error.errors).forEach(([field, messages]) => {
                const input = form.querySelector(`[name="${CSS.escape(field)}"]`);

                if (input) {
                    input.classList.add('is-invalid');

                    const feedback = document.createElement('div');
                    feedback.className = 'invalid-feedback js-api-feedback';
                    feedback.textContent = Array.isArray(messages) ? messages[0] : String(messages);

                    input.insertAdjacentElement('afterend', feedback);
                }
            });

            alert('', 'danger', error.errors);
            return;
        }

        alert(error?.message || 'Gagal memproses permintaan.', 'danger');
    }

    function setSubmitting(form, isLoading) {
        const button = form.querySelector('button[type="submit"]');

        if (!button) {
            return;
        }

        if (isLoading) {
            button.dataset.originalText = button.textContent;
            button.disabled = true;
            button.textContent = 'Menyimpan...';
        } else {
            button.disabled = false;
            button.textContent = button.dataset.originalText || 'Simpan';
        }
    }

    function dataTable(selector, {
        url,
        columns,
        pageLength = 10,
        lengthMenu = [10, 15, 20, 25, 50, 100],
        order = [],
        extraParams = null,
        onResponse = null,
        emptyText = 'Belum ada data.',
        searchPlaceholder = 'Cari data...',
        initialSearch = '',
    }) {
        const tableEl = typeof selector === 'string' ? document.querySelector(selector) : selector;

        return new window.DataTable(tableEl, {
            processing: true,
            serverSide: true,
            autoWidth: false,
            pageLength,
            lengthMenu,
            order,
            search: { search: initialSearch },
            language: {
                ...DT_LANGUAGE_ID,
                emptyTable: emptyText,
                searchPlaceholder,
            },
            columns,
            ajax: async (dtParams, callback) => {
                const length = Math.max(1, Number(dtParams.length) || pageLength);
                const page = Math.floor((Number(dtParams.start) || 0) / length) + 1;
                const q = (dtParams.search?.value || '').trim();

                const params = {
                    ...(typeof extraParams === 'function' ? extraParams() : {}),
                    page,
                    per_page: length,
                    q,
                };

                if (Array.isArray(dtParams.order) && dtParams.order.length > 0) {
                    const ord = dtParams.order[0];
                    const col = dtParams.columns?.[ord.column];

                    if (col?.name) {
                        params.sort = col.name;
                        params.dir = ord.dir === 'desc' ? 'desc' : 'asc';
                    }
                }

                try {
                    const res = await request(url, { method: 'GET', params });

                    if (typeof onResponse === 'function') {
                        onResponse(res);
                    }

                    const rows = res.data || [];
                    const total = res.meta?.total ?? rows.length;

                    callback({
                        draw: dtParams.draw,
                        recordsTotal: total,
                        recordsFiltered: total,
                        data: rows,
                    });
                } catch (err) {
                    alert(err.message, 'danger');

                    callback({
                        draw: dtParams.draw,
                        recordsTotal: 0,
                        recordsFiltered: 0,
                        data: [],
                    });
                }
            },
        });
    }

    function clientDataTable(selector, {
        pageLength = 10,
        lengthMenu = [10, 15, 25, 50, 100],
        order = [],
        columnDefs = [],
        emptyText = 'Belum ada data.',
        searchPlaceholder = 'Cari data...',
    } = {}) {
        const tableEl = typeof selector === 'string' ? document.querySelector(selector) : selector;

        if (!tableEl) {
            return null;
        }

        return new window.DataTable(tableEl, {
            autoWidth: false,
            pageLength,
            lengthMenu,
            order,
            columnDefs,
            language: {
                ...DT_LANGUAGE_ID,
                emptyTable: emptyText,
                searchPlaceholder,
            },
        });
    }

    function syncUrl(params) {
        const url = buildUrl(window.location.pathname, params);
        window.history.replaceState({}, '', url);
    }

    window.Api = {
        ApiError,
        request,
        get: (url, params = null) => request(url, { method: 'GET', params }),
        post: (url, data = null) => request(url, { method: 'POST', data }),
        put: (url, data = null) => request(url, { method: 'PUT', data }),
        delete: (url) => request(url, { method: 'DELETE' }),
        escape,
        alert,
        flash,
        consumeFlash,
        clearFormErrors,
        showFormErrors,
        setSubmitting,
        dataTable,
        clientDataTable,
        syncUrl,
    };

    document.addEventListener('DOMContentLoaded', consumeFlash);
})();
