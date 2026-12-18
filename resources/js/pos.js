import { postJson, pesanGalat } from './http';

/** Layar kasir: pencarian, keranjang berbentuk struk, pembayaran. */
export default (config) => ({
  products: config.products,
  q: '',
  cart: [],
  diskon: '',
  bayar: '',
  metode: 'tunai',
  sheet: false,
  error: '',
  saving: false,
  lastAdded: null,

  // ---- helper angka ----
  qtyNum(v) { const n = parseFloat(String(v ?? '').replace(',', '.')); return isNaN(n) ? 0 : n; },
  money(v) { return parseInt(String(v ?? '').replace(/[^\d]/g, '') || '0', 10); },
  rp(n) { return (n < 0 ? '-Rp ' : 'Rp ') + Math.abs(Math.round(n)).toLocaleString('id-ID'); },
  jml(n) { return Number(n).toLocaleString('id-ID', { maximumFractionDigits: 3 }); },

  // ---- pencarian ----
  get results() {
    const q = this.q.trim().toLowerCase();
    const list = q
      ? this.products.filter((p) => p.name.toLowerCase().includes(q) || p.code.toLowerCase().includes(q))
      : this.products;
    return list.slice(0, 40);
  },

  // ---- keranjang ----
  add(p) {
    if (p.stock <= 0) { this.error = `Stok ${p.name} habis.`; return; }
    this.error = '';
    const row = this.cart.find((i) => i.id === p.id);
    if (row) { row.qty = String(this.qtyNum(row.qty) + 1); }
    else { this.cart.push({ id: p.id, code: p.code, name: p.name, unit: p.unit, price: p.price, stock: p.stock, whole: p.whole, qty: '1' }); }
    this.lastAdded = p.id;
    setTimeout(() => { if (this.lastAdded === p.id) this.lastAdded = null; }, 400);
  },
  addFirst() {
    if (this.results.length) { this.add(this.results[0]); this.q = ''; }
  },
  remove(i) { this.cart.splice(i, 1); },
  clear() { this.cart = []; this.diskon = ''; this.bayar = ''; this.error = ''; },
  lineTotal(i) { return Math.round(this.qtyNum(i.qty) * i.price); },
  over(i) { return this.qtyNum(i.qty) > i.stock; },

  get count() { return this.cart.length; },
  get subtotal() { return this.cart.reduce((s, i) => s + this.lineTotal(i), 0); },
  get diskonNum() { return Math.min(this.money(this.diskon), this.subtotal); },
  get total() { return Math.max(0, this.subtotal - this.diskonNum); },
  get bayarNum() { return this.metode === 'tunai' ? this.money(this.bayar) : this.total; },
  get kembali() { return this.bayarNum - this.total; },
  get bisaSimpan() {
    return this.count > 0 && this.total > 0 && this.kembali >= 0 && !this.cart.some((i) => this.qtyNum(i.qty) <= 0 || this.over(i)) && !this.saving;
  },

  pas() { this.bayar = String(this.total); },
  tambahBayar(n) { this.bayar = String(n); },

  // ---- papan ketik (IF-002) ----
  onKey(e) {
    const tag = (e.target.tagName || '').toLowerCase();
    const mengetik = ['input', 'textarea', 'select'].includes(tag);
    if (e.key === '/' && !mengetik) { e.preventDefault(); this.$refs.cari.focus(); }
    if (e.key === 'F2') { e.preventDefault(); this.sheet = true; this.$nextTick(() => this.$refs.bayar && this.$refs.bayar.focus()); }
  },

  // ---- simpan ----
  async simpan() {
    if (!this.bisaSimpan) return;
    this.saving = true;
    this.error = '';
    const r = await postJson(config.storeUrl, {
      items: this.cart.map((i) => ({ product_id: i.id, qty: this.qtyNum(i.qty) })),
      diskon: this.diskonNum,
      bayar: this.bayarNum,
      metode: this.metode,
    }, config.csrf);

    if (r.ok && r.data.redirect) { window.location.href = r.data.redirect; return; }
    this.error = pesanGalat(r);
    this.saving = false;
  },
});
