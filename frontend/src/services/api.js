
const API_BASE_URL = import.meta.env.VITE_API_BASE_URL || '/api';

export async function api(path, { method = 'GET', body, token } = {}) {
    let r;

    try {
        r = await fetch(API_BASE_URL + path, {
            method,
            headers: {
                Accept: 'application/json',
                ...(body ? { 'Content-Type': 'application/json' } : {}),
                ...(token ? { Authorization: `Bearer ${token}` } : {})
            },
            ...(body ? { body: JSON.stringify(body) } : {})
        });
    } catch {
        throw new Error('Koneksi bermasalah. Pastikan server Laravel berjalan.');
    }

    const d = r.status === 204 ? null : await r.json().catch(() => null);

    if (!r.ok) {
        const messages = {
            401: 'Email atau password salah, atau sesi kamu habis.',
            403: 'Akses tidak diizinkan.',
            404: 'Data tidak ditemukan.',
            409: 'Data tidak dapat diubah atau dihapus karena masih terkait data lain.',
            429: 'Terlalu banyak percobaan. Coba lagi nanti.'
        };

        const e = new Error(
            r.status >= 500
                ? 'Server bermasalah. Periksa konfigurasi database dan Laravel.'
                : r.status === 422
                    ? Object.values(d?.errors || {}).flat().join(' ') || 'Periksa isian formulir.'
                    : messages[r.status] || 'Permintaan gagal.'
        );

        e.status = r.status;
        throw e;
    }

    if (r.status !== 204 && !d) {
        throw new Error('Respons server tidak valid.');
    }

    return d;
}

export async function all(path, token) {
    let page = 1, rows = [], r;

    do {
        r = await api(`${path}?per_page=100&page=${page++}`, { token });
        rows.push(...r.data);
    } while (page <= r.last_page);

    return rows;
}
