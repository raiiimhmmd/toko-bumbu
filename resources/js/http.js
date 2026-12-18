/** Kirim JSON dengan CSRF; kembalikan {ok, status, data}. */
export async function postJson(url, payload, csrf) {
  const res = await fetch(url, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      Accept: 'application/json',
      'X-CSRF-TOKEN': csrf,
      'X-Requested-With': 'XMLHttpRequest',
    },
    body: JSON.stringify(payload),
    credentials: 'same-origin',
  });

  let data = {};
  try { data = await res.json(); } catch (_) { /* respons bukan JSON */ }

  return { ok: res.ok, status: res.status, data };
}

/** Ambil pesan galat pertama yang mudah dipahami. */
export function pesanGalat({ status, data }) {
  if (status === 419) return 'Sesi berakhir. Muat ulang halaman lalu login lagi.';
  if (status === 401) return 'Sesi berakhir. Silakan login lagi.';
  if (status === 403) return 'Anda tidak punya akses untuk aksi ini.';
  if (data && data.errors) {
    const first = Object.values(data.errors)[0];
    if (first && first[0]) return first[0];
  }
  return (data && data.message) || 'Terjadi masalah di server. Coba lagi sebentar.';
}
