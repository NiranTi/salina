// Sistem / black-box API test (Playwright APIRequestContext). Alur sama dengan koleksi Postman.
// Prasyarat: server berjalan (php artisan serve) dan database sudah di-seed.
const { test, expect } = require('@playwright/test');

const rand = (n, chars) => Array.from({ length: n }, () => chars[Math.floor(Math.random() * chars.length)]).join('');
const S = {}; // state bersama antar test (mode serial)

test.describe.configure({ mode: 'serial' });

test.describe('A. Pasien (publik)', () => {
  test('API-01 daftar layanan tampil', async ({ request }) => {
    const res = await request.get('/api/layanan');
    expect(res.status()).toBe(200);
    const { data } = await res.json();
    expect(data.length).toBeGreaterThan(0);
    expect(data[0]).toHaveProperty('kode_antrian');
    S.idLayanan = data[0].id;
  });

  test('API-02 tanggal tersedia', async ({ request }) => {
    const res = await request.get(`/api/layanan/${S.idLayanan}/tanggal`);
    expect(res.status()).toBe(200);
    const { data } = await res.json();
    expect(data).toHaveLength(7);
    const t = data.find((x) => x.tersedia);
    expect(t, 'tidak ada tanggal tersedia - jalankan: php artisan salina:generate-jadwal').toBeTruthy();
    S.tanggal = t.tanggal;
  });

  test('API-03 dokter pada tanggal', async ({ request }) => {
    const res = await request.get(`/api/layanan/${S.idLayanan}/dokter`, { params: { tanggal: S.tanggal } });
    expect(res.status()).toBe(200);
    const j = (await res.json()).data.find((x) => x.tersedia);
    expect(j).toBeTruthy();
    S.idJadwal = j.id_jadwal;
  });

  test('API-04 slot jam kunjungan', async ({ request }) => {
    const res = await request.get(`/api/jadwal/${S.idJadwal}/slot`);
    expect(res.status()).toBe(200);
    const s = (await res.json()).data.find((x) => x.bisa_dipilih);
    expect(s).toBeTruthy();
    expect(s.mulai).toMatch(/^\d{2}:\d{2}$/);
    S.idSlot = s.id_slot;
  });

  test('API-05 daftar pasien baru berhasil', async ({ request }) => {
    S.tglLahir = '1995-03-02';
    S.nama = 'Uji ' + rand(6, 'abcdefghijklmnopqrstuvwxyz');
    S.telp = '08' + rand(10, '0123456789');
    S.body = {
      id_slot: S.idSlot,
      jenis_pendaftaran: 'pasien_baru',
      persetujuan: true,
      pasien: {
        nama_lengkap: S.nama, tanggal_lahir: S.tglLahir, jenis_kelamin: 'perempuan',
        nomor_telepon: S.telp, alamat: 'Jl. Uji No. 1, Bandung',
      },
    };
    const res = await request.post('/api/pendaftaran', { data: S.body });
    expect(res.status()).toBe(201);
    const { data } = await res.json();
    expect(data.kode_pendaftaran).toMatch(/^SLN-\d{6}-\d{3}$/);
    expect(data.antrian.kode_antrian).toMatch(/^[A-Z]-\d{3}$/);
    expect(data.status_pendaftaran.nilai).toBe('terdaftar');
    expect(data.antrian.status_antrian.nilai).toBe('menunggu');
    expect(data.qr_payload).toBe(data.kode_pendaftaran);
    S.kode = data.kode_pendaftaran;
  });

  test('API-06 data kosong ditolak 422', async ({ request }) => {
    const res = await request.post('/api/pendaftaran', { data: {} });
    expect(res.status()).toBe(422);
    const { errors } = await res.json();
    expect(errors).toHaveProperty('id_slot');
    expect(errors).toHaveProperty('persetujuan');
  });

  test('API-07 pasien yang sama ditolak 409', async ({ request }) => {
    const res = await request.post('/api/pendaftaran', { data: S.body });
    expect(res.status()).toBe(409);
    expect((await res.json()).kode).toBe('PASIEN_SUDAH_TERDAFTAR');
  });

  test('API-08 e-ticket dengan tanggal lahir benar', async ({ request }) => {
    const res = await request.get(`/api/pendaftaran/${S.kode}`, { params: { tanggal_lahir: S.tglLahir } });
    expect(res.status()).toBe(200);
    const j = await res.json();
    expect(j.data.kode_pendaftaran).toBe(S.kode);
    expect(j.posisi).toHaveProperty('sebelum_anda');
  });

  test('API-09 e-ticket dengan tanggal lahir salah 404', async ({ request }) => {
    const res = await request.get(`/api/pendaftaran/${S.kode}`, { params: { tanggal_lahir: '1900-01-01' } });
    expect(res.status()).toBe(404);
  });
});

test.describe('B. Resepsionis', () => {
  const auth = () => ({ Authorization: `Bearer ${S.token}` });

  test('API-10 login salah 401', async ({ request }) => {
    const res = await request.post('/api/pegawai/login', { data: { nama_pengguna: 'nadia', password: 'salah' } });
    expect(res.status()).toBe(401);
    expect((await res.json()).kode).toBe('KREDENSIAL_SALAH');
  });

  test('API-11 login benar', async ({ request }) => {
    const res = await request.post('/api/pegawai/login', { data: { nama_pengguna: 'nadia', password: 'password' } });
    expect(res.status()).toBe(200);
    S.token = (await res.json()).token;
    expect(S.token).toBeTruthy();
  });

  test('API-12 dashboard tanpa token 401', async ({ request }) => {
    expect((await request.get('/api/resepsionis/dashboard')).status()).toBe(401);
  });

  test('API-13 dashboard dengan token', async ({ request }) => {
    const res = await request.get('/api/resepsionis/dashboard', { headers: auth(), params: { tanggal: S.tanggal } });
    expect(res.status()).toBe(200);
    const { data } = await res.json();
    expect(data.ringkasan.total).toBeGreaterThanOrEqual(1);
    expect(Array.isArray(data.per_poli)).toBe(true);
  });

  test('API-14 cari antrian by kode pendaftaran', async ({ request }) => {
    const res = await request.get('/api/resepsionis/antrian', { headers: auth(), params: { tanggal: S.tanggal, q: S.kode } });
    expect(res.status()).toBe(200);
    const { data } = await res.json();
    expect(data).toHaveLength(1);
    S.idAntrian = data[0].id_antrian;
    S.idPendaftaran = data[0].id_pendaftaran;
  });

  test('API-15 panggil sebelum check-in ditolak', async ({ request }) => {
    const res = await request.post(`/api/resepsionis/antrian/${S.idAntrian}/panggil`, { headers: auth() });
    expect(res.status()).toBe(422);
    expect((await res.json()).kode).toBe('BELUM_CHECKIN');
  });

  test('API-16 validasi & check-in', async ({ request }) => {
    const res = await request.post(`/api/resepsionis/pendaftaran/${S.idPendaftaran}/validasi`, {
      headers: auth(), data: { identitas_sesuai: true, kunjungan_sesuai: true },
    });
    expect(res.status()).toBe(200);
    const { data } = await res.json();
    expect(data.status_pendaftaran.nilai).toBe('tervalidasi');
    expect(data.antrian.status_antrian.nilai).toBe('menunggu');
  });

  test('API-17 validasi ulang ditolak 409', async ({ request }) => {
    const res = await request.post(`/api/resepsionis/pendaftaran/${S.idPendaftaran}/validasi`, {
      headers: auth(), data: { identitas_sesuai: true, kunjungan_sesuai: true },
    });
    expect(res.status()).toBe(409);
    expect((await res.json()).kode).toBe('SUDAH_CHECKIN');
  });

  for (const [id, path, status, nilai] of [
    ['API-18 panggil pasien', 'panggil', null, 'dipanggil'],
    ['API-19 mulai pemeriksaan', 'status', 'sedang_diperiksa', 'sedang_diperiksa'],
    ['API-20 selesai', 'status', 'selesai', 'selesai'],
  ]) {
    test(id, async ({ request }) => {
      const url = `/api/resepsionis/antrian/${S.idAntrian}/${path}`;
      const res = status
        ? await request.patch(url, { headers: auth(), data: { status } })
        : await request.post(url, { headers: auth() });
      expect(res.status()).toBe(200);
      expect((await res.json()).data.status_antrian.nilai).toBe(nilai);
    });
  }

  test('API-21 ubah status dari final ditolak', async ({ request }) => {
    const res = await request.patch(`/api/resepsionis/antrian/${S.idAntrian}/status`, { headers: auth(), data: { status: 'menunggu' } });
    expect(res.status()).toBe(422);
    expect((await res.json()).kode).toBe('TRANSISI_TIDAK_VALID');
  });

  test('API-22 pasien batal setelah selesai ditolak', async ({ request }) => {
    const res = await request.post(`/api/pendaftaran/${S.kode}/batal`, { data: { tanggal_lahir: S.tglLahir } });
    expect(res.status()).toBe(422);
    expect((await res.json()).kode).toBe('TIDAK_BISA_DIBATALKAN');
  });

  test('API-23 NIK/BPJS disamarkan', async ({ request }) => {
    const res = await request.get('/api/resepsionis/pasien', { headers: auth(), params: { q: 'RM-004218' } });
    expect(res.status()).toBe(200);
    const p = (await res.json()).data[0];
    expect(p.nama_lengkap).toBe('Alya Rahmawati');
    expect(p.nik_samar).toContain('•');
    expect(JSON.stringify(p)).not.toContain('3273051405970218');
  });

  test('API-24 jadwal dokter', async ({ request }) => {
    const res = await request.get('/api/resepsionis/jadwal', { headers: auth(), params: { tanggal: S.tanggal } });
    expect(res.status()).toBe(200);
    expect((await res.json()).data.jadwal.length).toBeGreaterThan(0);
  });

  test('API-25 logout', async ({ request }) => {
    expect((await request.post('/api/pegawai/logout', { headers: auth() })).status()).toBe(200);
  });
});
