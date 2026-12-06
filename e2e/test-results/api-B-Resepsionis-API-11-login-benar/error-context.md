# Instructions

- Following Playwright test failed.
- Explain why, be concise, respect Playwright best practices.
- Provide a snippet of code with the fix, if possible.

# Test info

- Name: api.spec.js >> B. Resepsionis >> API-11 login benar
- Location: tests\api.spec.js:108:3

# Error details

```
Error: expect(received).toBe(expected) // Object.is equality

Expected: 200
Received: 429
```

# Test source

```ts
  10  | test.describe('A. Pasien (publik)', () => {
  11  |   test('API-01 daftar layanan tampil', async ({ request }) => {
  12  |     const res = await request.get('/api/layanan');
  13  |     expect(res.status()).toBe(200);
  14  |     const { data } = await res.json();
  15  |     expect(data.length).toBeGreaterThan(0);
  16  |     expect(data[0]).toHaveProperty('kode_antrian');
  17  |     S.idLayanan = data[0].id;
  18  |   });
  19  | 
  20  |   test('API-02 tanggal tersedia', async ({ request }) => {
  21  |     const res = await request.get(`/api/layanan/${S.idLayanan}/tanggal`);
  22  |     expect(res.status()).toBe(200);
  23  |     const { data } = await res.json();
  24  |     expect(data).toHaveLength(7);
  25  |     const t = data.find((x) => x.tersedia);
  26  |     expect(t, 'tidak ada tanggal tersedia - jalankan: php artisan salina:generate-jadwal').toBeTruthy();
  27  |     S.tanggal = t.tanggal;
  28  |   });
  29  | 
  30  |   test('API-03 dokter pada tanggal', async ({ request }) => {
  31  |     const res = await request.get(`/api/layanan/${S.idLayanan}/dokter`, { params: { tanggal: S.tanggal } });
  32  |     expect(res.status()).toBe(200);
  33  |     const j = (await res.json()).data.find((x) => x.tersedia);
  34  |     expect(j).toBeTruthy();
  35  |     S.idJadwal = j.id_jadwal;
  36  |   });
  37  | 
  38  |   test('API-04 slot jam kunjungan', async ({ request }) => {
  39  |     const res = await request.get(`/api/jadwal/${S.idJadwal}/slot`);
  40  |     expect(res.status()).toBe(200);
  41  |     const s = (await res.json()).data.find((x) => x.bisa_dipilih);
  42  |     expect(s).toBeTruthy();
  43  |     expect(s.mulai).toMatch(/^\d{2}:\d{2}$/);
  44  |     S.idSlot = s.id_slot;
  45  |   });
  46  | 
  47  |   test('API-05 daftar pasien baru berhasil', async ({ request }) => {
  48  |     S.tglLahir = '1995-03-02';
  49  |     S.nama = 'Uji ' + rand(6, 'abcdefghijklmnopqrstuvwxyz');
  50  |     S.telp = '08' + rand(10, '0123456789');
  51  |     S.body = {
  52  |       id_slot: S.idSlot,
  53  |       jenis_pendaftaran: 'pasien_baru',
  54  |       persetujuan: true,
  55  |       pasien: {
  56  |         nama_lengkap: S.nama, tanggal_lahir: S.tglLahir, jenis_kelamin: 'perempuan',
  57  |         nomor_telepon: S.telp, alamat: 'Jl. Uji No. 1, Bandung',
  58  |       },
  59  |     };
  60  |     const res = await request.post('/api/pendaftaran', { data: S.body });
  61  |     expect(res.status()).toBe(201);
  62  |     const { data } = await res.json();
  63  |     expect(data.kode_pendaftaran).toMatch(/^SLN-\d{6}-\d{3}$/);
  64  |     expect(data.antrian.kode_antrian).toMatch(/^[A-Z]-\d{3}$/);
  65  |     expect(data.status_pendaftaran.nilai).toBe('terdaftar');
  66  |     expect(data.antrian.status_antrian.nilai).toBe('menunggu');
  67  |     expect(data.qr_payload).toBe(data.kode_pendaftaran);
  68  |     S.kode = data.kode_pendaftaran;
  69  |   });
  70  | 
  71  |   test('API-06 data kosong ditolak 422', async ({ request }) => {
  72  |     const res = await request.post('/api/pendaftaran', { data: {} });
  73  |     expect(res.status()).toBe(422);
  74  |     const { errors } = await res.json();
  75  |     expect(errors).toHaveProperty('id_slot');
  76  |     expect(errors).toHaveProperty('persetujuan');
  77  |   });
  78  | 
  79  |   test('API-07 pasien yang sama ditolak 409', async ({ request }) => {
  80  |     const res = await request.post('/api/pendaftaran', { data: S.body });
  81  |     expect(res.status()).toBe(409);
  82  |     expect((await res.json()).kode).toBe('PASIEN_SUDAH_TERDAFTAR');
  83  |   });
  84  | 
  85  |   test('API-08 e-ticket dengan tanggal lahir benar', async ({ request }) => {
  86  |     const res = await request.get(`/api/pendaftaran/${S.kode}`, { params: { tanggal_lahir: S.tglLahir } });
  87  |     expect(res.status()).toBe(200);
  88  |     const j = await res.json();
  89  |     expect(j.data.kode_pendaftaran).toBe(S.kode);
  90  |     expect(j.posisi).toHaveProperty('sebelum_anda');
  91  |   });
  92  | 
  93  |   test('API-09 e-ticket dengan tanggal lahir salah 404', async ({ request }) => {
  94  |     const res = await request.get(`/api/pendaftaran/${S.kode}`, { params: { tanggal_lahir: '1900-01-01' } });
  95  |     expect(res.status()).toBe(404);
  96  |   });
  97  | });
  98  | 
  99  | test.describe('B. Resepsionis', () => {
  100 |   const auth = () => ({ Authorization: `Bearer ${S.token}` });
  101 | 
  102 |   test('API-10 login salah 401', async ({ request }) => {
  103 |     const res = await request.post('/api/pegawai/login', { data: { nama_pengguna: 'nadia', password: 'salah' } });
  104 |     expect(res.status()).toBe(401);
  105 |     expect((await res.json()).kode).toBe('KREDENSIAL_SALAH');
  106 |   });
  107 | 
  108 |   test('API-11 login benar', async ({ request }) => {
  109 |     const res = await request.post('/api/pegawai/login', { data: { nama_pengguna: 'nadia', password: 'password' } });
> 110 |     expect(res.status()).toBe(200);
      |                          ^ Error: expect(received).toBe(expected) // Object.is equality
  111 |     S.token = (await res.json()).token;
  112 |     expect(S.token).toBeTruthy();
  113 |   });
  114 | 
  115 |   test('API-12 dashboard tanpa token 401', async ({ request }) => {
  116 |     expect((await request.get('/api/resepsionis/dashboard')).status()).toBe(401);
  117 |   });
  118 | 
  119 |   test('API-13 dashboard dengan token', async ({ request }) => {
  120 |     const res = await request.get('/api/resepsionis/dashboard', { headers: auth(), params: { tanggal: S.tanggal } });
  121 |     expect(res.status()).toBe(200);
  122 |     const { data } = await res.json();
  123 |     expect(data.ringkasan.total).toBeGreaterThanOrEqual(1);
  124 |     expect(Array.isArray(data.per_poli)).toBe(true);
  125 |   });
  126 | 
  127 |   test('API-14 cari antrian by kode pendaftaran', async ({ request }) => {
  128 |     const res = await request.get('/api/resepsionis/antrian', { headers: auth(), params: { tanggal: S.tanggal, q: S.kode } });
  129 |     expect(res.status()).toBe(200);
  130 |     const { data } = await res.json();
  131 |     expect(data).toHaveLength(1);
  132 |     S.idAntrian = data[0].id_antrian;
  133 |     S.idPendaftaran = data[0].id_pendaftaran;
  134 |   });
  135 | 
  136 |   test('API-15 panggil sebelum check-in ditolak', async ({ request }) => {
  137 |     const res = await request.post(`/api/resepsionis/antrian/${S.idAntrian}/panggil`, { headers: auth() });
  138 |     expect(res.status()).toBe(422);
  139 |     expect((await res.json()).kode).toBe('BELUM_CHECKIN');
  140 |   });
  141 | 
  142 |   test('API-16 validasi & check-in', async ({ request }) => {
  143 |     const res = await request.post(`/api/resepsionis/pendaftaran/${S.idPendaftaran}/validasi`, {
  144 |       headers: auth(), data: { identitas_sesuai: true, kunjungan_sesuai: true },
  145 |     });
  146 |     expect(res.status()).toBe(200);
  147 |     const { data } = await res.json();
  148 |     expect(data.status_pendaftaran.nilai).toBe('tervalidasi');
  149 |     expect(data.antrian.status_antrian.nilai).toBe('menunggu');
  150 |   });
  151 | 
  152 |   test('API-17 validasi ulang ditolak 409', async ({ request }) => {
  153 |     const res = await request.post(`/api/resepsionis/pendaftaran/${S.idPendaftaran}/validasi`, {
  154 |       headers: auth(), data: { identitas_sesuai: true, kunjungan_sesuai: true },
  155 |     });
  156 |     expect(res.status()).toBe(409);
  157 |     expect((await res.json()).kode).toBe('SUDAH_CHECKIN');
  158 |   });
  159 | 
  160 |   for (const [id, path, status, nilai] of [
  161 |     ['API-18 panggil pasien', 'panggil', null, 'dipanggil'],
  162 |     ['API-19 mulai pemeriksaan', 'status', 'sedang_diperiksa', 'sedang_diperiksa'],
  163 |     ['API-20 selesai', 'status', 'selesai', 'selesai'],
  164 |   ]) {
  165 |     test(id, async ({ request }) => {
  166 |       const url = `/api/resepsionis/antrian/${S.idAntrian}/${path}`;
  167 |       const res = status
  168 |         ? await request.patch(url, { headers: auth(), data: { status } })
  169 |         : await request.post(url, { headers: auth() });
  170 |       expect(res.status()).toBe(200);
  171 |       expect((await res.json()).data.status_antrian.nilai).toBe(nilai);
  172 |     });
  173 |   }
  174 | 
  175 |   test('API-21 ubah status dari final ditolak', async ({ request }) => {
  176 |     const res = await request.patch(`/api/resepsionis/antrian/${S.idAntrian}/status`, { headers: auth(), data: { status: 'menunggu' } });
  177 |     expect(res.status()).toBe(422);
  178 |     expect((await res.json()).kode).toBe('TRANSISI_TIDAK_VALID');
  179 |   });
  180 | 
  181 |   test('API-22 pasien batal setelah selesai ditolak', async ({ request }) => {
  182 |     const res = await request.post(`/api/pendaftaran/${S.kode}/batal`, { data: { tanggal_lahir: S.tglLahir } });
  183 |     expect(res.status()).toBe(422);
  184 |     expect((await res.json()).kode).toBe('TIDAK_BISA_DIBATALKAN');
  185 |   });
  186 | 
  187 |   test('API-23 NIK/BPJS disamarkan', async ({ request }) => {
  188 |     const res = await request.get('/api/resepsionis/pasien', { headers: auth(), params: { q: 'RM-004218' } });
  189 |     expect(res.status()).toBe(200);
  190 |     const p = (await res.json()).data[0];
  191 |     expect(p.nama_lengkap).toBe('Alya Rahmawati');
  192 |     expect(p.nik_samar).toContain('•');
  193 |     expect(JSON.stringify(p)).not.toContain('3273051405970218');
  194 |   });
  195 | 
  196 |   test('API-24 jadwal dokter', async ({ request }) => {
  197 |     const res = await request.get('/api/resepsionis/jadwal', { headers: auth(), params: { tanggal: S.tanggal } });
  198 |     expect(res.status()).toBe(200);
  199 |     expect((await res.json()).data.jadwal.length).toBeGreaterThan(0);
  200 |   });
  201 | 
  202 |   test('API-25 logout', async ({ request }) => {
  203 |     expect((await request.post('/api/pegawai/logout', { headers: auth() })).status()).toBe(200);
  204 |   });
  205 | });
  206 | 
```