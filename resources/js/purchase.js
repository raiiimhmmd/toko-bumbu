import { postJson, pesanGalat } from './http';

/** Form pembelian: baris barang dinamis. */
export default (config) => ({
  products: config.products,
  supplier_id: '',
  purchased_at: config.today,
  note: '',
  update_price: true,
  rows: [{ product_id: '', qty: '', buy_price: '' }],
  error: '',
  saving: false,

  num(v) { const n = parseFloat(String(v ?? '').replace(',', '.')); return isNaN(n) ? 0 : n; },
  rp(n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); },
  product(id) { return this.products.find((p) => String(p.id) === String(id)); },

  addRow() { this.rows.push({ product_id: '', qty: '', buy_price: '' }); },
  removeRow(i) { if (this.rows.length > 1) this.rows.splice(i, 1); },
  pick(row) {
    const p = this.product(row.product_id);
    if (p && !row.buy_price) row.buy_price = String(p.buy_price);
  },
  line(row) { return Math.round(this.num(row.qty) * this.num(row.buy_price)); },
  get total() { return this.rows.reduce((s, r) => s + this.line(r), 0); },

  async simpan() {
    this.error = '';
    const rows = this.rows.filter((r) => r.product_id);
    if (!this.supplier_id) { this.error = 'Pilih pemasok dulu.'; return; }
    if (!rows.length) { this.error = 'Tambahkan minimal satu barang.'; return; }
    if (rows.some((r) => this.num(r.qty) <= 0)) { this.error = 'Jumlah tiap barang harus lebih dari 0.'; return; }

    this.saving = true;
    const r = await postJson(config.storeUrl, {
      supplier_id: this.supplier_id,
      purchased_at: this.purchased_at,
      note: this.note,
      update_price: this.update_price,
      items: rows.map((x) => ({ product_id: x.product_id, qty: this.num(x.qty), buy_price: this.num(x.buy_price) })),
    }, config.csrf);

    if (r.ok && r.data.redirect) { window.location.href = r.data.redirect; return; }
    this.error = pesanGalat(r);
    this.saving = false;
  },
});
