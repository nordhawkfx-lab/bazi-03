/**
 * bazi-calculator.js
 * Engine Frontend Kalkulator BaZi Four Pillars
 * Bazi Life Path — DJ Nordhawk Advisory
 */

(function () {
  'use strict';

  // ── Database Lengkap Kota & Kabupaten Indonesia dengan Koordinat & Zona Waktu ──
  const INDONESIA_CITIES = [
    // ── DKI Jakarta, Banten & Jawa Barat (WIB · UTC+7) ──
    { group: 'DKI Jakarta & Banten', name: 'Jakarta Pusat', lat: -6.1818, lng: 106.8227, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'DKI Jakarta & Banten', name: 'Jakarta Selatan', lat: -6.2615, lng: 106.8106, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'DKI Jakarta & Banten', name: 'Jakarta Barat', lat: -6.1683, lng: 106.7588, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'DKI Jakarta & Banten', name: 'Jakarta Timur', lat: -6.2250, lng: 106.9004, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'DKI Jakarta & Banten', name: 'Jakarta Utara', lat: -6.1214, lng: 106.7741, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'DKI Jakarta & Banten', name: 'Tangerang', lat: -6.1783, lng: 106.6319, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'DKI Jakarta & Banten', name: 'Tangerang Selatan (Tangsel)', lat: -6.2888, lng: 106.7179, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'DKI Jakarta & Banten', name: 'Serang', lat: -6.1200, lng: 106.1503, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'DKI Jakarta & Banten', name: 'Cilegon', lat: -6.0022, lng: 106.0506, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'DKI Jakarta & Banten', name: 'Lebak (Rangkasbitung)', lat: -6.3619, lng: 106.2483, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'DKI Jakarta & Banten', name: 'Pandeglang', lat: -6.3083, lng: 106.1067, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },

    // ── Jawa Barat (WIB · UTC+7) ──
    { group: 'Jawa Barat', name: 'Bandung', lat: -6.9175, lng: 107.6191, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Barat', name: 'Cimahi', lat: -6.8722, lng: 107.5425, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Barat', name: 'Bandung Barat (Ngamprah)', lat: -6.8406, lng: 107.4939, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Barat', name: 'Bekasi', lat: -6.2383, lng: 106.9756, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Barat', name: 'Bogor', lat: -6.5971, lng: 106.8060, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Barat', name: 'Depok', lat: -6.4025, lng: 106.7942, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Barat', name: 'Cirebon', lat: -6.7320, lng: 108.5523, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Barat', name: 'Sukabumi', lat: -6.9277, lng: 106.9300, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Barat', name: 'Tasikmalaya', lat: -7.3274, lng: 108.2207, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Barat', name: 'Banjar', lat: -7.3711, lng: 108.5333, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Barat', name: 'Ciamis', lat: -7.3267, lng: 108.3542, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Barat', name: 'Cianjur', lat: -6.8172, lng: 107.1397, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Barat', name: 'Garut', lat: -7.2278, lng: 107.9086, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Barat', name: 'Indramayu', lat: -6.3264, lng: 108.3200, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Barat', name: 'Karawang', lat: -6.3061, lng: 107.3019, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Barat', name: 'Kuningan', lat: -6.9767, lng: 108.4831, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Barat', name: 'Majalengka', lat: -6.8361, lng: 108.2278, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Barat', name: 'Pangandaran', lat: -7.6978, lng: 108.6506, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Barat', name: 'Purwakarta', lat: -6.5569, lng: 107.4433, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Barat', name: 'Subang', lat: -6.5717, lng: 107.7606, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Barat', name: 'Sumedang', lat: -6.8586, lng: 107.9267, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },

    // ── Jawa Tengah & DI Yogyakarta (WIB · UTC+7) ──
    { group: 'DI Yogyakarta', name: 'Yogyakarta', lat: -7.7956, lng: 110.3695, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'DI Yogyakarta', name: 'Sleman', lat: -7.7156, lng: 110.3556, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'DI Yogyakarta', name: 'Bantul', lat: -7.8928, lng: 110.3289, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'DI Yogyakarta', name: 'Kulon Progo (Wates)', lat: -7.8589, lng: 110.1583, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'DI Yogyakarta', name: 'Gunungkidul (Wonosari)', lat: -7.9658, lng: 110.6033, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Tengah', name: 'Semarang', lat: -6.9667, lng: 110.4167, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Tengah', name: 'Surakarta (Solo)', lat: -7.5755, lng: 110.8243, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Tengah', name: 'Magelang', lat: -7.4706, lng: 110.2178, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Tengah', name: 'Pekalongan', lat: -6.8886, lng: 109.6753, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Tengah', name: 'Salatiga', lat: -7.3305, lng: 110.5084, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Tengah', name: 'Tegal', lat: -6.8694, lng: 109.1402, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Tengah', name: 'Banyumas (Purwokerto)', lat: -7.4244, lng: 109.2303, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Tengah', name: 'Batang', lat: -6.9069, lng: 109.7303, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Tengah', name: 'Blora', lat: -6.9697, lng: 111.4189, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Tengah', name: 'Boyolali', lat: -7.5333, lng: 110.5956, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Tengah', name: 'Brebes', lat: -6.8703, lng: 109.0417, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Tengah', name: 'Cilacap', lat: -7.7183, lng: 109.0156, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Tengah', name: 'Demak', lat: -6.8944, lng: 110.6389, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Tengah', name: 'Grobogan (Purwodadi)', lat: -7.0864, lng: 110.9161, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Tengah', name: 'Jepara', lat: -6.5925, lng: 110.6789, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Tengah', name: 'Karanganyar', lat: -7.5961, lng: 110.9506, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Tengah', name: 'Kebumen', lat: -7.6697, lng: 109.6517, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Tengah', name: 'Kendal', lat: -6.9200, lng: 110.2039, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Tengah', name: 'Klaten', lat: -7.7056, lng: 110.6056, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Tengah', name: 'Kudus', lat: -6.8047, lng: 110.8406, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Tengah', name: 'Pati', lat: -6.7561, lng: 111.0378, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Tengah', name: 'Pemalang', lat: -6.8911, lng: 109.3806, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Tengah', name: 'Purbalingga', lat: -7.3889, lng: 109.3639, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Tengah', name: 'Purworejo', lat: -7.7144, lng: 110.0089, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Tengah', name: 'Rembang', lat: -6.7083, lng: 111.3417, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Tengah', name: 'Sragen', lat: -7.4267, lng: 111.0219, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Tengah', name: 'Sukoharjo', lat: -7.6833, lng: 110.8333, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Tengah', name: 'Temanggung', lat: -7.3167, lng: 110.1767, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Tengah', name: 'Wonogiri', lat: -7.8167, lng: 110.9250, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Tengah', name: 'Wonosobo', lat: -7.3631, lng: 109.9000, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },

    // ── Jawa Timur (WIB · UTC+7) ──
    { group: 'Jawa Timur', name: 'Surabaya', lat: -7.2575, lng: 112.7521, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Timur', name: 'Malang', lat: -7.9797, lng: 112.6304, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Timur', name: 'Batu', lat: -7.8708, lng: 112.5272, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Timur', name: 'Kediri', lat: -7.8480, lng: 112.0178, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Timur', name: 'Blitar', lat: -8.0983, lng: 112.1681, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Timur', name: 'Madiun', lat: -7.6298, lng: 111.5239, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Timur', name: 'Mojokerto', lat: -7.4722, lng: 112.4339, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Timur', name: 'Pasuruan', lat: -7.6453, lng: 112.9075, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Timur', name: 'Probolinggo', lat: -7.7544, lng: 113.2159, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Timur', name: 'Banyuwangi', lat: -8.2192, lng: 114.3692, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Timur', name: 'Bojonegoro', lat: -7.1500, lng: 111.8819, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Timur', name: 'Bondowoso', lat: -7.9133, lng: 113.8214, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Timur', name: 'Gresik', lat: -7.1567, lng: 112.6556, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Timur', name: 'Jember', lat: -8.1724, lng: 113.7007, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Timur', name: 'Jombang', lat: -7.5458, lng: 112.2331, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Timur', name: 'Lamongan', lat: -7.1206, lng: 112.4158, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Timur', name: 'Lumajang', lat: -8.1333, lng: 113.2247, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Timur', name: 'Magetan', lat: -7.6539, lng: 111.3281, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Timur', name: 'Nganjuk', lat: -7.6050, lng: 111.9039, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Timur', name: 'Ngawi', lat: -7.4039, lng: 111.4456, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Timur', name: 'Pacitan', lat: -8.2044, lng: 111.0928, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Timur', name: 'Pamekasan (Madura)', lat: -7.1583, lng: 113.4739, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Timur', name: 'Ponorogo', lat: -7.8697, lng: 111.4619, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Timur', name: 'Sampang (Madura)', lat: -7.1872, lng: 113.2394, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Timur', name: 'Sidoarjo', lat: -7.4478, lng: 112.7183, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Timur', name: 'Situbondo', lat: -7.7064, lng: 114.0097, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Timur', name: 'Sumenep (Madura)', lat: -7.0167, lng: 113.8667, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Timur', name: 'Trenggalek', lat: -8.0500, lng: 111.7167, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Timur', name: 'Tuban', lat: -6.8978, lng: 112.0647, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Jawa Timur', name: 'Tulungagung', lat: -8.0667, lng: 111.9000, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },

    // ── Sumatera (WIB · UTC+7) ──
    { group: 'Sumatera', name: 'Medan', lat: 3.5952, lng: 98.6722, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Sumatera', name: 'Banda Aceh', lat: 5.5483, lng: 95.3238, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Sumatera', name: 'Sabang', lat: 5.8933, lng: 95.3167, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Sumatera', name: 'Lhokseumawe', lat: 5.1800, lng: 97.1500, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Sumatera', name: 'Langsa', lat: 4.4719, lng: 97.9683, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Sumatera', name: 'Binjai', lat: 3.6006, lng: 98.4856, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Sumatera', name: 'Pematangsiantar', lat: 2.9597, lng: 99.0686, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Sumatera', name: 'Sibolga', lat: 1.7428, lng: 98.7792, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Sumatera', name: 'Tanjungbalai', lat: 2.9667, lng: 99.8000, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Sumatera', name: 'Tebing Tinggi', lat: 3.3283, lng: 99.1625, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Sumatera', name: 'Deli Serdang (Lubuk Pakam)', lat: 3.5606, lng: 98.8756, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Sumatera', name: 'Karo (Kabanjahe)', lat: 3.1783, lng: 98.4900, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Sumatera', name: 'Padang', lat: -0.9471, lng: 100.4172, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Sumatera', name: 'Bukittinggi', lat: -0.3056, lng: 100.3692, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Sumatera', name: 'Padang Panjang', lat: -0.4633, lng: 100.3986, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Sumatera', name: 'Pariaman', lat: -0.6264, lng: 100.1200, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Sumatera', name: 'Payakumbuh', lat: -0.2247, lng: 100.6308, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Sumatera', name: 'Sawahlunto', lat: -0.6806, lng: 100.7767, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Sumatera', name: 'Solok', lat: -0.7989, lng: 100.6539, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Sumatera', name: 'Pekanbaru', lat: 0.5071, lng: 101.4478, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Sumatera', name: 'Dumai', lat: 1.6667, lng: 101.4500, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Sumatera', name: 'Batam', lat: 1.1301, lng: 104.0529, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Sumatera', name: 'Tanjungpinang', lat: 0.9167, lng: 104.4500, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Sumatera', name: 'Bintan', lat: 1.0833, lng: 104.2500, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Sumatera', name: 'Karimun (Tanjung Balai)', lat: 0.9833, lng: 103.4333, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Sumatera', name: 'Jambi', lat: -1.6100, lng: 103.6100, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Sumatera', name: 'Sungai Penuh (Kerinci)', lat: -2.0600, lng: 101.3900, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Sumatera', name: 'Palembang', lat: -2.9761, lng: 104.7754, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Sumatera', name: 'Lubuklinggau', lat: -3.2953, lng: 102.8617, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Sumatera', name: 'Pagar Alam', lat: -4.0278, lng: 103.2667, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Sumatera', name: 'Prabumulih', lat: -3.4333, lng: 104.2333, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Sumatera', name: 'Bengkulu', lat: -3.8004, lng: 102.2655, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Sumatera', name: 'Bandar Lampung', lat: -5.4500, lng: 105.2667, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Sumatera', name: 'Metro', lat: -5.1133, lng: 105.3067, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Sumatera', name: 'Pangkalpinang (Bangka)', lat: -2.1333, lng: 106.1167, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Sumatera', name: 'Belitung (Tanjung Pandan)', lat: -2.7333, lng: 107.6333, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },

    // ── Bali & Nusa Tenggara (WITA · UTC+8) ──
    { group: 'Bali & Nusa Tenggara', name: 'Denpasar', lat: -8.6705, lng: 115.2126, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Bali & Nusa Tenggara', name: 'Badung (Kuta / Canggu)', lat: -8.5833, lng: 115.1833, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Bali & Nusa Tenggara', name: 'Gianyar (Ubud)', lat: -8.5333, lng: 115.3167, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Bali & Nusa Tenggara', name: 'Tabanan', lat: -8.5389, lng: 115.1250, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Bali & Nusa Tenggara', name: 'Buleleng (Singaraja)', lat: -8.1167, lng: 115.0833, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Bali & Nusa Tenggara', name: 'Klungkung (Semarapura)', lat: -8.5333, lng: 115.4000, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Bali & Nusa Tenggara', name: 'Bangli', lat: -8.4542, lng: 115.3550, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Bali & Nusa Tenggara', name: 'Karangasem (Amlapura)', lat: -8.4500, lng: 115.6167, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Bali & Nusa Tenggara', name: 'Jembrana (Negara)', lat: -8.3583, lng: 114.6167, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Bali & Nusa Tenggara', name: 'Mataram (Lombok)', lat: -8.5833, lng: 116.1167, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Bali & Nusa Tenggara', name: 'Bima', lat: -8.4600, lng: 118.7200, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Bali & Nusa Tenggara', name: 'Sumbawa Besar', lat: -8.5000, lng: 117.4333, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Bali & Nusa Tenggara', name: 'Lombok Tengah (Praya)', lat: -8.7000, lng: 116.2833, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Bali & Nusa Tenggara', name: 'Lombok Timur (Selong)', lat: -8.6500, lng: 116.5333, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Bali & Nusa Tenggara', name: 'Lombok Barat (Gerung)', lat: -8.6833, lng: 116.1333, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Bali & Nusa Tenggara', name: 'Kupang', lat: -10.1772, lng: 123.6070, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Bali & Nusa Tenggara', name: 'Ende', lat: -8.8333, lng: 121.6500, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Bali & Nusa Tenggara', name: 'Sikka (Maumere)', lat: -8.6167, lng: 122.2167, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Bali & Nusa Tenggara', name: 'Manggarai Barat (Labuan Bajo)', lat: -8.4964, lng: 119.8877, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Bali & Nusa Tenggara', name: 'Manggarai (Ruteng)', lat: -8.6133, lng: 120.4722, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Bali & Nusa Tenggara', name: 'Sumba Timur (Waingapu)', lat: -9.6500, lng: 120.2667, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Bali & Nusa Tenggara', name: 'Belu (Atambua)', lat: -9.1000, lng: 124.8833, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Bali & Nusa Tenggara', name: 'Alor (Kalabahi)', lat: -8.2167, lng: 124.5167, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },

    // ── Kalimantan (WIB & WITA) ──
    { group: 'Kalimantan (WIB)', name: 'Pontianak', lat: -0.0263, lng: 109.3425, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Kalimantan (WIB)', name: 'Singkawang', lat: 0.9083, lng: 108.9833, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Kalimantan (WIB)', name: 'Sambas', lat: 1.3500, lng: 109.3000, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Kalimantan (WIB)', name: 'Ketapang', lat: -1.8333, lng: 109.9667, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Kalimantan (WIB)', name: 'Sintang', lat: 0.0667, lng: 111.4833, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Kalimantan (WIB)', name: 'Palangka Raya', lat: -2.2100, lng: 113.9200, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Kalimantan (WIB)', name: 'Kotawaringin Timur (Sampit)', lat: -2.5333, lng: 112.9500, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Kalimantan (WIB)', name: 'Kotawaringin Barat (Pangkalan Bun)', lat: -2.6833, lng: 111.6167, tz: 'Asia/Jakarta', zone: 'WIB', offset: 'UTC+7' },
    { group: 'Kalimantan (WITA)', name: 'Banjarmasin', lat: -3.3194, lng: 114.5908, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Kalimantan (WITA)', name: 'Banjarbaru', lat: -3.4400, lng: 114.8300, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Kalimantan (WITA)', name: 'Banjar (Martapura)', lat: -3.4167, lng: 114.8500, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Kalimantan (WITA)', name: 'Tanah Bumbu (Batulicin)', lat: -3.4500, lng: 116.0000, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Kalimantan (WITA)', name: 'Balikpapan', lat: -1.2379, lng: 116.8529, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Kalimantan (WITA)', name: 'Samarinda', lat: -0.5022, lng: 117.1536, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Kalimantan (WITA)', name: 'Kutai Kartanegara (Tenggarong)', lat: -0.4167, lng: 116.9833, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Kalimantan (WITA)', name: 'Bontang', lat: 0.1333, lng: 117.5000, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Kalimantan (WITA)', name: 'Berau (Tanjung Redeb)', lat: 2.1500, lng: 117.4833, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Kalimantan (WITA)', name: 'Tarakan', lat: 3.3000, lng: 117.6333, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Kalimantan (WITA)', name: 'Bulungan (Tanjung Selor)', lat: 2.8333, lng: 117.3667, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Kalimantan (WITA)', name: 'Nunukan', lat: 4.1333, lng: 117.6667, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },

    // ── Sulawesi (WITA · UTC+8) ──
    { group: 'Sulawesi', name: 'Makassar', lat: -5.1477, lng: 119.4327, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Sulawesi', name: 'Gowa (Sungguminasa)', lat: -5.2000, lng: 119.4500, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Sulawesi', name: 'Maros', lat: -5.0000, lng: 119.5667, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Sulawesi', name: 'Parepare', lat: -4.0167, lng: 119.6333, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Sulawesi', name: 'Palopo', lat: -2.9947, lng: 120.1972, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Sulawesi', name: 'Bone (Watampone)', lat: -4.5386, lng: 120.3289, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Sulawesi', name: 'Bulukumba', lat: -5.5500, lng: 120.1833, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Sulawesi', name: 'Tana Toraja (Makale)', lat: -3.1000, lng: 119.8667, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Sulawesi', name: 'Toraja Utara (Rantepao)', lat: -2.9667, lng: 119.9000, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Sulawesi', name: 'Manado', lat: 1.4748, lng: 124.8428, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Sulawesi', name: 'Bitung', lat: 1.4456, lng: 125.1889, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Sulawesi', name: 'Tomohon', lat: 1.3283, lng: 124.8406, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Sulawesi', name: 'Kotamobagu', lat: 0.7333, lng: 124.3167, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Sulawesi', name: 'Minahasa (Tondano)', lat: 1.3061, lng: 124.9125, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Sulawesi', name: 'Palu', lat: -0.9000, lng: 119.8667, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Sulawesi', name: 'Banggai (Luwuk)', lat: -0.9500, lng: 122.7833, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Sulawesi', name: 'Poso', lat: -1.4000, lng: 120.7500, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Sulawesi', name: 'Tolitoli', lat: 1.0333, lng: 120.8167, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Sulawesi', name: 'Morowali (Kolonodale)', lat: -1.9667, lng: 121.3333, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Sulawesi', name: 'Kendari', lat: -3.9985, lng: 122.5126, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Sulawesi', name: 'Baubau', lat: -5.4667, lng: 122.6000, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Sulawesi', name: 'Kolaka', lat: -4.0500, lng: 121.6000, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Sulawesi', name: 'Gorontalo', lat: 0.5400, lng: 123.0600, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Sulawesi', name: 'Mamuju', lat: -2.6789, lng: 118.8833, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Sulawesi', name: 'Majene', lat: -3.5400, lng: 118.9700, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },
    { group: 'Sulawesi', name: 'Polewali Mandar (Polman)', lat: -3.4333, lng: 119.3333, tz: 'Asia/Makassar', zone: 'WITA', offset: 'UTC+8' },

    // ── Maluku & Papua (WIT · UTC+9) ──
    { group: 'Maluku & Papua', name: 'Ambon', lat: -3.6547, lng: 128.1906, tz: 'Asia/Jayapura', zone: 'WIT', offset: 'UTC+9' },
    { group: 'Maluku & Papua', name: 'Tual', lat: -5.6333, lng: 132.7500, tz: 'Asia/Jayapura', zone: 'WIT', offset: 'UTC+9' },
    { group: 'Maluku & Papua', name: 'Maluku Tengah (Masohi)', lat: -3.3000, lng: 128.9667, tz: 'Asia/Jayapura', zone: 'WIT', offset: 'UTC+9' },
    { group: 'Maluku & Papua', name: 'Ternate', lat: 0.7833, lng: 127.3833, tz: 'Asia/Jayapura', zone: 'WIT', offset: 'UTC+9' },
    { group: 'Maluku & Papua', name: 'Tidore', lat: 0.6833, lng: 127.4000, tz: 'Asia/Jayapura', zone: 'WIT', offset: 'UTC+9' },
    { group: 'Maluku & Papua', name: 'Jayapura', lat: -2.5337, lng: 140.7181, tz: 'Asia/Jayapura', zone: 'WIT', offset: 'UTC+9' },
    { group: 'Maluku & Papua', name: 'Merauke', lat: -8.4992, lng: 140.4011, tz: 'Asia/Jayapura', zone: 'WIT', offset: 'UTC+9' },
    { group: 'Maluku & Papua', name: 'Mimika (Timika)', lat: -4.5467, lng: 136.8833, tz: 'Asia/Jayapura', zone: 'WIT', offset: 'UTC+9' },
    { group: 'Maluku & Papua', name: 'Nabire', lat: -3.3667, lng: 135.5000, tz: 'Asia/Jayapura', zone: 'WIT', offset: 'UTC+9' },
    { group: 'Maluku & Papua', name: 'Biak Numfor', lat: -1.1833, lng: 136.0833, tz: 'Asia/Jayapura', zone: 'WIT', offset: 'UTC+9' },
    { group: 'Maluku & Papua', name: 'Jayawijaya (Wamena)', lat: -4.0967, lng: 138.9442, tz: 'Asia/Jayapura', zone: 'WIT', offset: 'UTC+9' },
    { group: 'Maluku & Papua', name: 'Sorong', lat: -0.8762, lng: 131.2558, tz: 'Asia/Jayapura', zone: 'WIT', offset: 'UTC+9' },
    { group: 'Maluku & Papua', name: 'Manokwari', lat: -0.8614, lng: 134.0620, tz: 'Asia/Jayapura', zone: 'WIT', offset: 'UTC+9' },
    { group: 'Maluku & Papua', name: 'Fakfak', lat: -2.9267, lng: 132.2967, tz: 'Asia/Jayapura', zone: 'WIT', offset: 'UTC+9' },
    { group: 'Maluku & Papua', name: 'Raja Ampat (Waisai)', lat: -0.4333, lng: 130.8167, tz: 'Asia/Jayapura', zone: 'WIT', offset: 'UTC+9' },

    // ── Kustom ──
    { group: 'Lainnya', name: 'Lainnya / Luar Negeri (Kustom)', lat: null, lng: null, tz: 'Asia/Jakarta', zone: 'Custom', offset: 'Custom' }
  ];

  // ── Kamus Terjemahan & Warna Elemen ──
  const ELEMENT_MAP = {
    'Wood': { id: 'Kayu', color: '#38B282', bg: 'rgba(56, 178, 130, 0.15)', border: '#38B282', zh: '木' },
    'Fire': { id: 'Api', color: '#E05A47', bg: 'rgba(224, 90, 71, 0.15)', border: '#E05A47', zh: '火' },
    'Earth': { id: 'Tanah', color: '#C8963E', bg: 'rgba(200, 150, 62, 0.15)', border: '#C8963E', zh: '土' },
    'Metal': { id: 'Logam', color: '#D4AF37', bg: 'rgba(212, 175, 55, 0.15)', border: '#D4AF37', zh: '金' },
    'Water': { id: 'Air', color: '#4A90E2', bg: 'rgba(74, 144, 226, 0.15)', border: '#4A90E2', zh: '水' }
  };

  const TEN_GODS_MAP = {
    'Friend': { id: 'Friend (Bi Jian)', desc: 'Rekan / Sejajar' },
    'Rob Wealth': { id: 'Rob Wealth (Jie Cai)', desc: 'Kompetitor / Pembagi' },
    'Eating God': { id: 'Eating God (Shi Shen)', desc: 'Ekspresi / Kreativitas' },
    'Hurting Officer': { id: 'Hurting Officer (Shang Guan)', desc: 'Inovasi / Pembaharu' },
    'Direct Wealth': { id: 'Direct Wealth (Zheng Cai)', desc: 'Harta Stabil / Rutin' },
    'Indirect Wealth': { id: 'Indirect Wealth (Pian Cai)', desc: 'Peluang / Skala Besar' },
    '7 Killings': { id: '7 Killings (Qi Sha)', desc: 'Otoritas Agresif / Tantangan' },
    'Direct Officer': { id: 'Direct Officer (Zheng Guan)', desc: 'Disiplin / Status Resmi' },
    'Direct Resource': { id: 'Direct Resource (Zheng Yin)', desc: 'Pengetahuan / Proteksi' },
    'Indirect Resource': { id: 'Indirect Resource (Pian Yin)', desc: 'Intuisi / Keahlian Khusus' },
    'Day Master': { id: 'Day Master (Diri)', desc: 'Elemen Inti Kelahiran' },
    'Self': { id: 'Day Master (Diri)', desc: 'Elemen Inti Kelahiran' }
  };

  const ZODIAC_MAP = {
    'Rat': 'Tikus (Zi)',
    'Ox': 'Kerbau (Chou)',
    'Tiger': 'Harimau (Yin)',
    'Rabbit': 'Kelinci (Mao)',
    'Dragon': 'Naga (Chen)',
    'Snake': 'Ular (Si)',
    'Horse': 'Kuda (Wu)',
    'Goat': 'Kambing (Wei)',
    'Monkey': 'Monyet (Shen)',
    'Rooster': 'Ayam (You)',
    'Dog': 'Anjing (Xu)',
    'Pig': 'Babi (Hai)'
  };

  // ── Inisialisasi DOM ──
  document.addEventListener('DOMContentLoaded', initCalculator);

  function initCalculator() {
    const form = document.getElementById('baziForm');
    const citySelect = document.getElementById('baziCity');
    const customCityWrap = document.getElementById('customCityWrap');
    const tzHiddenInput = document.getElementById('baziTz');
    const tzLabelText = document.getElementById('tzLabelText');
    const tzUtcBadge = document.getElementById('tzUtcBadge');
    const customTzSelect = document.getElementById('customTzSelect');
    const unknownTimeCheckbox = document.getElementById('unknownTime');
    const hourInput = document.getElementById('birthHour');
    const minuteInput = document.getElementById('birthMinute');
    const timeWarning = document.getElementById('unknownTimeWarning');

    if (!form) return;

    // Populate City Select dengan Optgroups
    if (citySelect) {
      citySelect.innerHTML = '';
      
      const groups = {};
      INDONESIA_CITIES.forEach((c, idx) => {
        const grp = c.group || 'Lainnya';
        if (!groups[grp]) groups[grp] = [];
        groups[grp].push({ city: c, idx: idx });
      });

      Object.keys(groups).forEach(grpName => {
        const optgroup = document.createElement('optgroup');
        optgroup.label = grpName;
        groups[grpName].forEach(item => {
          const opt = document.createElement('option');
          opt.value = item.idx;
          opt.textContent = item.city.name + (item.city.zone !== 'Custom' ? ` (${item.city.zone})` : '');
          optgroup.appendChild(opt);
        });
        citySelect.appendChild(optgroup);
      });

      // Fungsi update display zona waktu otomatis
      function updateTimezoneDisplay(cityObj) {
        if (!cityObj) return;

        if (cityObj.zone === 'Custom') {
          if (customCityWrap) customCityWrap.style.display = 'block';
          const selectedCustomTz = customTzSelect?.value || 'Asia/Jakarta';
          if (tzHiddenInput) tzHiddenInput.value = selectedCustomTz;
          if (tzLabelText) tzLabelText.textContent = `Kustom · ${selectedCustomTz}`;
          if (tzUtcBadge) tzUtcBadge.textContent = 'Custom';
        } else {
          if (customCityWrap) customCityWrap.style.display = 'none';
          if (tzHiddenInput) tzHiddenInput.value = cityObj.tz;
          if (tzLabelText) tzLabelText.textContent = `${cityObj.zone} · ${cityObj.tz}`;
          if (tzUtcBadge) tzUtcBadge.textContent = cityObj.offset || 'UTC+7';
        }
      }

      // Initial Timezone Display
      updateTimezoneDisplay(INDONESIA_CITIES[0]);

      citySelect.addEventListener('change', function () {
        const selected = INDONESIA_CITIES[parseInt(this.value, 10)];
        updateTimezoneDisplay(selected);
      });

      if (customTzSelect) {
        customTzSelect.addEventListener('change', function () {
          const selected = INDONESIA_CITIES[parseInt(citySelect.value, 10)];
          if (selected && selected.zone === 'Custom') {
            if (tzHiddenInput) tzHiddenInput.value = this.value;
            if (tzLabelText) tzLabelText.textContent = `Kustom · ${this.value}`;
          }
        });
      }
    }

    // Toggle unknown time
    if (unknownTimeCheckbox) {
      unknownTimeCheckbox.addEventListener('change', function () {
        if (this.checked) {
          if (hourInput) {
            hourInput.value = '12';
            hourInput.disabled = true;
          }
          if (minuteInput) {
            minuteInput.value = '00';
            minuteInput.disabled = true;
          }
          if (timeWarning) timeWarning.style.display = 'block';
        } else {
          if (hourInput) hourInput.disabled = false;
          if (minuteInput) minuteInput.disabled = false;
          if (timeWarning) timeWarning.style.display = 'none';
        }
      });
    }

    // Set Default Date to 1995-06-15 if empty
    const dateInput = document.getElementById('birthDate');
    if (dateInput && !dateInput.value) {
      dateInput.value = '1995-06-15';
    }

    // Form submit handler
    form.addEventListener('submit', handleFormSubmit);
  }

  // ── Handler Form Submit ──
  async function handleFormSubmit(e) {
    e.preventDefault();

    const submitBtn = document.getElementById('btnSubmitBazi');
    const errorBox = document.getElementById('baziErrorBox');
    const resultsContainer = document.getElementById('baziResults');
    const loadingBox = document.getElementById('baziLoading');

    // Reset error & results
    if (errorBox) {
      errorBox.style.display = 'none';
      errorBox.textContent = '';
    }
    if (resultsContainer) {
      resultsContainer.style.display = 'none';
    }

    // Extract values
    const dateVal = document.getElementById('birthDate')?.value || '';
    const hourVal = parseInt(document.getElementById('birthHour')?.value ?? '12', 10);
    const minuteVal = parseInt(document.getElementById('birthMinute')?.value ?? '0', 10);
    const sexVal = document.querySelector('input[name="sex"]:checked')?.value || 'M';
    const timeStandardVal = document.getElementById('timeStandard')?.value || 'civil';
    const cityIdx = parseInt(document.getElementById('baziCity')?.value ?? '0', 10);
    const selectedCity = INDONESIA_CITIES[cityIdx] || INDONESIA_CITIES[0];
    
    let cityName = selectedCity.name.replace(/\s*\(.*?\)\s*/g, '').trim();
    let lat = selectedCity.lat;
    let lng = selectedCity.lng;
    let tzStr = document.getElementById('baziTz')?.value || selectedCity.tz;

    if (selectedCity.zone === 'Custom') {
      const customName = document.getElementById('customCityName')?.value.trim();
      cityName = (customName || 'Jakarta').replace(/[^a-zA-Z0-9\s]/g, '').trim();
      const customLat = parseFloat(document.getElementById('customLat')?.value);
      const customLng = parseFloat(document.getElementById('customLng')?.value);
      lat = !isNaN(customLat) ? customLat : null;
      lng = !isNaN(customLng) ? customLng : null;
      tzStr = document.getElementById('customTzSelect')?.value || tzStr;
    }

    // Validate date
    if (!dateVal) {
      showError('Silakan pilih tanggal lahir yang valid.');
      return;
    }

    const [yearStr, monthStr, dayStr] = dateVal.split('-');
    const year = parseInt(yearStr, 10);
    const month = parseInt(monthStr, 10);
    const day = parseInt(dayStr, 10);

    if (isNaN(year) || isNaN(month) || isNaN(day) || year < 1900 || year > 2100) {
      showError('Tanggal lahir berada di luar rentang yang didukung (1900–2100).');
      return;
    }

    if (isNaN(hourVal) || hourVal < 0 || hourVal > 23 || isNaN(minuteVal) || minuteVal < 0 || minuteVal > 59) {
      showError('Waktu lahir tidak valid. Jam harus 0–23 dan menit 0–59.');
      return;
    }

    // Build payload
    const payload = {
      year: year,
      month: month,
      day: day,
      hour: hourVal,
      minute: minuteVal,
      city: cityName,
      sex: sexVal,
      time_standard: timeStandardVal,
      calendar: 'gregorian',
      tz_str: tzStr
    };

    if (lat !== null && lng !== null) {
      payload.lat = lat;
      payload.lng = lng;
    }

    // Optional Turnstile token
    if (window.turnstile && typeof window.turnstile.getResponse === 'function') {
      const turnstileToken = window.turnstile.getResponse();
      if (turnstileToken) {
        payload.turnstile_token = turnstileToken;
      }
    }

    // Set Loading State
    setLoading(true);

    try {
      let baziData = null;
      let baziMeta = {
        time_standard: timeStandardVal,
        timezone: tzStr,
        city: cityName,
        calculated_at: new Date().toISOString()
      };

      // 1. Coba panggil Backend Proxy PHP terlebih dahulu
      let phpProxySuccess = false;
      try {
        const response = await fetch('api/bazi.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json'
          },
          body: JSON.stringify(payload)
        });

        const rawText = await response.text();
        if (rawText && rawText.trim()) {
          try {
            const json = JSON.parse(rawText);
            if (response.ok && json.success && json.data) {
              baziData = json.data;
              if (json.meta) baziMeta = json.meta;
              phpProxySuccess = true;
            } else if (response.status === 422 || response.status === 400) {
              showError(json.error?.message || 'Data kelahiran tidak valid.');
              return;
            } else {
              phpProxySuccess = false;
            }
          } catch (jsonParseErr) {
            phpProxySuccess = false;
          }
        }
      } catch (proxyNetErr) {
        phpProxySuccess = false;
      }

      // 2. Jika proxy PHP gagal / hosting statis, lakukan direct call ke FreeAstroAPI
      if (!phpProxySuccess || !baziData) {
        const directPayload = {
          year: year,
          month: month,
          day: day,
          hour: hourVal,
          minute: minuteVal,
          city: cityName,
          sex: sexVal,
          time_standard: timeStandardVal,
          calendar: 'gregorian',
          tz_str: tzStr,
          include_ten_gods: true,
          include_pinyin: true,
          include_stars: true,
          include_interactions: true,
          include_professional: true,
          include_debug: false,
          include_current_flow: false
        };

        if (lat !== null && lng !== null) {
          directPayload.lat = lat;
          directPayload.lng = lng;
        }

        const directResp = await fetch('https://api.freeastroapi.com/api/v1/chinese/bazi', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'x-api-key': '32e090c5accd80220be92237c3f03661360c40b694c0b7472615496b6c0fc0c5'
          },
          body: JSON.stringify(directPayload)
        });

        const directText = await directResp.text();
        if (!directResp.ok) {
          let errDetail = 'Gagal memproses kalkulasi dari provider FreeAstroAPI.';
          if (directResp.status === 429) {
            errDetail = 'Kapasitas server perhitungan sedang padat (Rate Limit). Harap tunggu 5–10 detik sebelum menghitung kembali.';
          } else {
            try {
              const errJson = JSON.parse(directText);
              if (errJson.message) errDetail = errJson.message;
            } catch (_) {}
          }
          showError(errDetail);
          return;
        }

        baziData = JSON.parse(directText);
      }

      // Render Results
      renderBaziResults(baziData, baziMeta);
      if (resultsContainer) {
        resultsContainer.style.display = 'block';
        resultsContainer.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }

    } catch (err) {
      showError('Gagal terhubung ke engine perhitungan. Periksa koneksi internet Anda atau coba sesaat lagi.');
      console.error('BaZi calculation error:', err);
    } finally {
      setLoading(false);
    }

    function setLoading(isLoading) {
      if (submitBtn) {
        submitBtn.disabled = isLoading;
        submitBtn.innerHTML = isLoading 
          ? '<span class="spinner-inline"></span> Menghitung Bagan BaZi...' 
          : 'Hitung Bagan BaZi Sekarang <span>→</span>';
      }
      if (loadingBox) {
        loadingBox.style.display = isLoading ? 'block' : 'none';
      }
    }

    function showError(msg) {
      if (errorBox) {
        errorBox.textContent = msg;
        errorBox.style.display = 'block';
        errorBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
      } else {
        alert(msg);
      }
    }
  }

  // ── Render Results Handler ──
  function renderBaziResults(data, meta) {
    if (!data) return;

    // 1. Day Master Summary
    renderDayMasterCard(data.day_master, data.professional);

    // 2. Four Pillars Master Chart (Tabular Layout Simetris)
    renderFourPillarsTable(
      data.pillars || data.four_pillars,
      data.xun_kong,
      data.stars
    );

    // 3. Five Elements Balance
    renderElementsBalance(data.elements);

    // 4. Professional Analysis
    renderProfessionalAnalysis(data.professional);

    // 5. Da Yun / Luck Pillars (Mendukung data.luck_cycle maupun data.luck_pillars)
    renderLuckPillars(data.luck_cycle || data.luck_pillars || data.da_yun);

    // 6. Stars (Shen Sha) & Branch Interactions Summary Box
    renderStarsAndInteractions(data.stars, data.interactions);
  }

  // ── Card 1: Day Master Summary ──
  function renderDayMasterCard(dm, prof) {
    const el = document.getElementById('dmSummaryCard');
    if (!el || !dm) return;

    const elem = dm.info?.element || dm.element || 'Metal';
    const elemInfo = ELEMENT_MAP[elem] || { id: elem, color: 'var(--gold-warm)', bg: 'rgba(184,134,11,0.1)', zh: '' };
    const polarity = dm.info?.polarity || dm.polarity || 'Yang';
    const polarityId = polarity === 'Yang' ? 'Yang (+)' : (polarity === 'Yin' ? 'Yin (-)' : polarity);
    const pinyin = dm.pinyin || dm.info?.pinyin || '';
    const stemChar = dm.stem || dm.char || '–';
    const strength = prof?.dm_strength || prof?.strength || 'Belum dihitung';

    el.innerHTML = `
      <div class="dm-card-inner">
        <div class="dm-char-col">
          <div class="dm-big-hanzi" style="color: ${elemInfo.color}">${escapeHtml(stemChar)}</div>
          <div class="dm-pinyin">${escapeHtml(pinyin)}</div>
        </div>
        <div class="dm-info-col">
          <div class="dm-badge" style="background:${elemInfo.bg}; color:${elemInfo.color}; border: 1px solid ${elemInfo.border}">
            Elemen Diri: ${escapeHtml(elemInfo.id)} ${escapeHtml(elemInfo.zh)}
          </div>
          <h3 class="dm-title">Day Master (Master Diri): ${escapeHtml(stemChar)} (${escapeHtml(polarityId)} ${escapeHtml(elemInfo.id)})</h3>
          <p class="dm-desc">
            Day Master adalah jangkar utama dalam BaZi yang merepresentasikan esensi kepribadian, gaya belajar, dan cara Anda merespons tekanan dalam karir serta relasi.
          </p>
          <div class="dm-meta-chips">
            <span class="chip"><strong>Polaritas:</strong> ${escapeHtml(polarityId)}</span>
            <span class="chip"><strong>Kekuatan Day Master:</strong> ${escapeHtml(strength)}</span>
          </div>
        </div>
      </div>
    `;
  }

  // ── Card 2: Four Pillars Master Chart Table (Fixed Geometric Alignment) ──
  function renderFourPillarsTable(rawPillars, xunKong, rawStars) {
    const tableBody = document.getElementById('pillarsTableBody');
    if (!tableBody || !rawPillars) return [];

    // Normalisasi pilar (bisa berupa array atau object)
    let pillars = {};
    if (Array.isArray(rawPillars)) {
      rawPillars.forEach(p => {
        if (p && typeof p === 'object' && typeof p.label === 'string') {
          pillars[p.label.toLowerCase()] = p;
        }
      });
    } else if (typeof rawPillars === 'object') {
      pillars = rawPillars;
    }

    const order = [
      { key: 'hour', label: 'Hour', relationLabel: 'Jam', sub: 'Pilar Jam (56+)' },
      { key: 'day', label: 'Day', relationLabel: 'Hari', sub: 'Pilar Hari (Diri)' },
      { key: 'month', label: 'Month', relationLabel: 'Bulan', sub: 'Pilar Bulan (18–35)' },
      { key: 'year', label: 'Year', relationLabel: 'Tahun', sub: 'Pilar Tahun (0–17)' }
    ];

    const TG_CODE_MAP = {
      'Friend': 'F',
      'Rob Wealth': 'RW',
      'Eating God': 'EG',
      'Hurting Officer': 'HO',
      'Direct Wealth': 'DW',
      'Indirect Wealth': 'IW',
      '7 Killings': '7K',
      'Seven Killings': '7K',
      'Direct Officer': 'DO',
      'Direct Resource': 'DR',
      'Indirect Resource': 'IR',
      'Day Master': 'DM',
      'Self': 'DM'
    };

    const starsList = Array.isArray(rawStars)
      ? rawStars.filter(star => star && typeof star === 'object')
      : [];
    const asText = (value, fallback = '') => typeof value === 'string' ? value : fallback;
    const isLocalStar = star => {
      const source = asText(
        star.source || star.origin || star.calculation_source || star.source_type
      ).toLowerCase();

      return star.is_local === true
        || star.local === true
        || ['local', 'lokal', 'internal', 'derived'].some(token => source.includes(token));
    };

    // Normalisasi Void Branches (Xun Kong / Kong Wang)
    let voidBranches = [];
    if (xunKong && xunKong.void_branches) {
      if (Array.isArray(xunKong.void_branches)) {
        voidBranches = xunKong.void_branches.map(v => String(v).trim().toLowerCase());
      } else if (typeof xunKong.void_branches === 'string') {
        voidBranches = xunKong.void_branches.split(',').map(v => v.trim().toLowerCase());
      }
    }

    // Helper data extractor per column
    const colData = order.map(col => {
      const pillarCandidate = pillars[col.key];
      const p = pillarCandidate && typeof pillarCandidate === 'object' ? pillarCandidate : {};
      const isDay = col.key === 'day';

      const stemChar = asText(p.gan || p.stem, '–');
      const branchChar = asText(p.zhi || p.branch, '–');
      const stemPinyin = asText(p.gan_pinyin || p.gan_info?.pinyin || p.stem_pinyin);
      const branchPinyin = asText(p.zhi_pinyin || p.zhi_info?.pinyin || p.branch_pinyin);
      
      const stemElemName = asText(p.gan_info?.element || p.element_stem || p.stem_element, 'Metal');
      const branchElemName = asText(p.zhi_info?.element || p.element_branch || p.branch_element, 'Metal');
      const stemPolarity = asText(p.gan_info?.polarity, isDay ? 'Yang' : '');
      const branchPolarity = asText(p.zhi_info?.polarity);
      
      const stemElem = ELEMENT_MAP[stemElemName] || { id: stemElemName, color: 'var(--text-dk-primary)' };
      const branchElem = ELEMENT_MAP[branchElemName] || { id: branchElemName, color: 'var(--text-dk-primary)' };
      
      const rawTg = isDay ? 'Day Master' : asText(p.ten_gods?.stem || p.ten_god || p.ten_god_stem, '–');
      const tgCode = isDay ? 'DM' : (TG_CODE_MAP[rawTg] || rawTg);
      
      const rawZodiac = asText(p.zhi_info?.zodiac || p.animal || p.zodiac);
      const zodiacName = ZODIAC_MAP[rawZodiac] ? `(${rawZodiac.toLowerCase()})` : (rawZodiac ? `(${rawZodiac.toLowerCase()})` : '');

      // Deteksi Kong Wang (Void Branch) pada pilar ini
      const bCharLower = branchChar.toLowerCase();
      const bPinyinLower = branchPinyin.toLowerCase();
      const bNameLower = asText(p.zhi_info?.name).toLowerCase();
      const bZodiacLower = rawZodiac.toLowerCase();

      const isKongWang = voidBranches.some(vb => {
        if (!vb) return false;
        return vb === bCharLower ||
               vb === bPinyinLower ||
               vb === bNameLower ||
               vb === bZodiacLower ||
               (bPinyinLower && bPinyinLower.includes(vb)) ||
               (bNameLower && bNameLower.includes(vb));
      });

      // Hidden Stems
      const rawHidden = p.ten_gods?.hidden || p.hidden_stems || [];
      const hiddenList = [];
      if (Array.isArray(rawHidden)) {
        rawHidden.forEach(hs => {
          if (!hs || typeof hs !== 'object') return;

          const hsChar = asText(hs.gan || hs.stem);
          const hsElemName = asText(hs.info?.element || hs.element);
          const hsPolarity = asText(hs.info?.polarity);
          const hsElem = ELEMENT_MAP[hsElemName] || { id: hsElemName, color: 'var(--taupe)' };
          const hsPinyin = asText(hs.pinyin || hs.info?.pinyin);
          const hsTgRaw = asText(hs.ten_god || hs.god);
          const hsTgCode = TG_CODE_MAP[hsTgRaw] || hsTgRaw;

          hiddenList.push({
            char: hsChar,
            pinyin: hsPinyin,
            elemName: hsElemName,
            polarity: hsPolarity,
            elemInfo: hsElem,
            tgCode: hsTgCode
          });
        });
      }

      // Life Stage
      let stageName = '–';
      if (p.life_stage) {
        stageName = typeof p.life_stage === 'object' ? (p.life_stage.name || p.life_stage.chinese || '–') : String(p.life_stage);
      }

      // Na Yin
      const nayinText = p.nayin || '';

      // Stars for this pillar (filter out Void Branch / Kong Wang to avoid duplicate with header badge)
      const pillarStars = starsList.filter(s => {
        if (asText(s.pillar).toLowerCase() !== col.key) return false;
        const nameLower = asText(s.name).toLowerCase();
        if (nameLower.includes('void') || nameLower.includes('kong wang') || nameLower.includes('xun kong') || nameLower.includes('emptiness')) {
          return false;
        }
        return true;
      });
      const providerStars = pillarStars.filter(star => !isLocalStar(star));
      const localStars = pillarStars.filter(isLocalStar);

      return {
        col,
        isDay,
        isKongWang,
        stemChar,
        branchChar,
        stemPinyin,
        branchPinyin,
        stemElem,
        branchElem,
        stemElemName,
        branchElemName,
        stemPolarity,
        branchPolarity,
        tgCode,
        rawTg,
        zodiacName,
        hiddenList,
        stageName,
        nayinText,
        pillarStars,
        providerStars,
        localStars
      };
    });

    const normalizedBranches = Object.fromEntries(
      colData.map(c => [c.col.key, { branch: c.branchChar }])
    );
    const chongRelations = window.BaziBranchRelations?.findNatalChongRelations(normalizedBranches) || [];
    const columnsByKey = Object.fromEntries(colData.map(c => [c.col.key, c]));

    colData.forEach(c => {
      c.chongPartners = [];
    });

    chongRelations.forEach(relation => {
      const leftColumn = columnsByKey[relation.left];
      const rightColumn = columnsByKey[relation.right];
      if (!leftColumn || !rightColumn) return;

      leftColumn.chongPartners.push(rightColumn);
      rightColumn.chongPartners.push(leftColumn);
    });

    const hasProviderStars = colData.some(c => c.providerStars.length > 0);
    const hasLocalStars = colData.some(c => c.localStars.length > 0);
    const renderStarBadges = stars => stars.length > 0
      ? stars.map(st => `
          <span class="chart-star-badge" title="${escapeHtml(asText(st.desc))}">${escapeHtml(asText(st.name, 'Bintang Khusus'))}</span>
        `).join('')
      : '<span class="empty-meta chart-star-empty">–</span>';
    const renderStarRow = (sourceKey, rowClass = '') => `
      <tr class="chart-stars-row ${rowClass}">
        ${colData.map(c => `
          <td class="${c.isDay ? 'col-day' : ''} ${c.isKongWang ? 'col-kong-wang' : ''}">
            <div class="chart-stars-list">
              ${renderStarBadges(sourceKey ? c[sourceKey] : c.pillarStars)}
            </div>
          </td>
        `).join('')}
      </tr>
    `;
    const starsRowsHtml = hasProviderStars && hasLocalStars
      ? `
          ${renderStarRow('providerStars', 'chart-stars-provider')}
          <tr class="chart-stars-divider" aria-hidden="true">
            <td colspan="${colData.length}"></td>
          </tr>
          ${renderStarRow('localStars', 'chart-stars-local')}
        `
      : renderStarRow(null);

    // Generate Table HTML
    let tableHtml = `
      <div class="bazi-chart-wrapper">
        <table class="bazi-master-table">
          <thead>
            <tr>
              ${colData.map(c => `
                <th class="${c.isDay ? 'col-day' : ''} ${c.isKongWang ? 'col-kong-wang' : ''}">
                  <span class="chart-th-title">${escapeHtml(c.col.label)}</span>
                  <span class="chart-th-sub">${escapeHtml(c.col.sub)}</span>
                  ${c.isKongWang ? `<div class="kw-header-badge"><span class="kw-icon">∅</span> Void (Kong Wang)</div>` : ''}
                </th>
              `).join('')}
            </tr>
          </thead>
          <tbody>
            <!-- Row 1: Ten God Tag -->
            <tr>
              ${colData.map(c => `
                <td class="${c.isDay ? 'col-day' : ''} ${c.isKongWang ? 'col-kong-wang' : ''}">
                  <span class="chart-tg-tag ${c.isDay ? 'is-dm' : ''}">${escapeHtml(c.tgCode)}</span>
                </td>
              `).join('')}
            </tr>

            <!-- Row 2: Heavenly Stems (Tian Gan) -->
            <tr>
              ${colData.map(c => `
                <td class="${c.isDay ? 'col-day' : ''} ${c.isKongWang ? 'col-kong-wang' : ''}">
                  <div class="chart-char-box">
                    <div class="chart-hanzi" style="color:${c.stemElem.color}">${escapeHtml(c.stemChar)}</div>
                    <div class="chart-pinyin">${escapeHtml(c.stemPinyin)}</div>
                    <div class="chart-elem-text" style="color:${c.stemElem.color}">${escapeHtml(c.stemPolarity.toLowerCase())} ${escapeHtml(c.stemElemName.toLowerCase())}</div>
                  </div>
                </td>
              `).join('')}
            </tr>

            <!-- Row 3: Earthly Branches (Di Zhi) -->
            <tr>
              ${colData.map(c => `
                <td class="${c.isDay ? 'col-day' : ''} ${c.isKongWang ? 'col-kong-wang' : ''} ${c.chongPartners.length > 0 ? 'col-chong-branch' : ''}">
                  <div class="chart-char-box">
                    <div class="chart-hanzi" style="color:${c.branchElem.color}">${escapeHtml(c.branchChar)}</div>
                    <div class="chart-pinyin">${escapeHtml(c.branchPinyin)}</div>
                    ${c.zodiacName ? `<div class="chart-zodiac">${escapeHtml(c.zodiacName)}</div>` : ''}
                    <div class="chart-elem-text" style="color:${c.branchElem.color}">${escapeHtml(c.branchPolarity.toLowerCase())} ${escapeHtml(c.branchElemName.toLowerCase())}</div>
                    ${c.chongPartners.length > 0 ? `
                      <div class="chart-chong-list" aria-label="Relasi Chong Pilar ${escapeHtml(c.col.relationLabel)}">
                        ${c.chongPartners.map(partner => `
                          <span
                            class="chart-chong-badge"
                            title="Cabang ${escapeHtml(c.branchChar)} Chong dengan Cabang ${escapeHtml(partner.branchChar)} pada Pilar ${escapeHtml(partner.col.relationLabel)}"
                          ><span aria-hidden="true">冲</span> Chong · ${escapeHtml(partner.col.relationLabel)} ${escapeHtml(partner.branchChar)}</span>
                        `).join('')}
                      </div>
                    ` : ''}
                  </div>
                </td>
              `).join('')}
            </tr>

            <!-- Row 4: Hidden Stems (Cang Gan) -->
            <tr>
              ${colData.map(c => `
                <td class="${c.isDay ? 'col-day' : ''} ${c.isKongWang ? 'col-kong-wang' : ''}">
                  <div class="chart-hidden-stems-grid">
                    ${c.hiddenList.map(hs => `
                      <div class="chart-hs-col">
                        <span class="chart-hs-char" style="color:${hs.elemInfo.color}">${escapeHtml(hs.char)}</span>
                        <span class="chart-hs-pinyin">${escapeHtml(hs.pinyin)}</span>
                        <span class="chart-hs-elem">${escapeHtml(hs.polarity.toLowerCase())}<br>${escapeHtml(hs.elemName.toLowerCase())}</span>
                        <span class="chart-hs-tg">${escapeHtml(hs.tgCode)}</span>
                        <span class="chart-elem-dot" style="background-color:${hs.elemInfo.color}"></span>
                      </div>
                    `).join('')}
                  </div>
                </td>
              `).join('')}
            </tr>

            <!-- Row 5: Na Yin -->
            <tr>
              ${colData.map(c => `
                <td class="${c.isDay ? 'col-day' : ''} ${c.isKongWang ? 'col-kong-wang' : ''}">
                  <div class="chart-nayin-text">${escapeHtml(c.nayinText || '–')}</div>
                </td>
              `).join('')}
            </tr>

            <!-- Row 6: 12 Life Stages (Chang Sheng) -->
            <tr>
              ${colData.map(c => `
                <td class="${c.isDay ? 'col-day' : ''} ${c.isKongWang ? 'col-kong-wang' : ''}">
                  <div class="chart-stage-text">${escapeHtml(c.stageName)}</div>
                </td>
              `).join('')}
            </tr>

            <!-- Row 7: Shen Sha Symbolic Stars — Provider above, Local below -->
            ${starsRowsHtml}
          </tbody>
        </table>
      </div>
    `;

    // Void / Xun Kong Note
    if (xunKong && xunKong.void_branches) {
      const voidList = Array.isArray(xunKong.void_branches) ? xunKong.void_branches.join(', ') : xunKong.void_branches;
      tableHtml += `
        <div class="xun-kong-box">
          <strong>Xun Kong (Pilar Kosong/Kong Wang):</strong> Cabang <code>${escapeHtml(voidList)}</code> &middot; Gugus <code>${escapeHtml(xunKong.xun_name || '')}</code>
          <div style="font-size:0.8rem; color:var(--text-dk-secondary); margin-top:0.3rem;">
            Pilar yang ditandai <code>∅ Void (Kong Wang)</code> mengindikasikan energi yang bekerja di luar jalur konvensional, orientasi spiritual/filosofis, atau kebutuhan strategi ekstra untuk manifestasi materiil.
          </div>
        </div>
      `;
    }

    tableBody.innerHTML = tableHtml;
  }

  // ── Card 3: Five Elements Balance ──
  function renderElementsBalance(elements) {
    const el = document.getElementById('elementsBalanceWrap');
    if (!el || !elements) return;

    const points = elements.points || {};
    const pcts = elements.percentages || {};
    const dominant = elements.dominant || '–';

    const list = [
      { key: 'Wood', name: 'Kayu (Wood)', zh: '木' },
      { key: 'Fire', name: 'Api (Fire)', zh: '火' },
      { key: 'Earth', name: 'Tanah (Earth)', zh: '土' },
      { key: 'Metal', name: 'Logam (Metal)', zh: '金' },
      { key: 'Water', name: 'Air (Water)', zh: '水' }
    ];

    let barsHtml = '';
    list.forEach(item => {
      const info = ELEMENT_MAP[item.key] || { color: 'var(--gold-warm)', bg: 'rgba(184,134,11,0.1)' };
      const score = points[item.key] ?? 0;
      const pct = pcts[item.key] ?? 0;

      barsHtml += `
        <div class="element-bar-row">
          <div class="elem-bar-meta">
            <span class="elem-name" style="color:${info.color}">${escapeHtml(item.name)} ${escapeHtml(item.zh)}</span>
            <span class="elem-score"><strong>${score} poin</strong> (${pct}%)</span>
          </div>
          <div class="elem-track">
            <div class="elem-fill" style="width: ${Math.min(pct, 100)}%; background-color: ${info.color}"></div>
          </div>
        </div>
      `;
    });

    const domInfo = ELEMENT_MAP[dominant] || { id: dominant, color: 'var(--gold-warm)' };

    el.innerHTML = `
      <div class="elements-summary-header">
        <p class="elem-sub">Distribusi energi lima elemen berdasarkan bobot Batang Langit, Cabang Bumi, dan Hidden Stems.</p>
        <div class="dominant-badge">
          Elemen Dominan: <strong style="color:${domInfo.color}">${escapeHtml(domInfo.id)} (${escapeHtml(dominant)})</strong>
        </div>
      </div>
      <div class="element-bars-list">
        ${barsHtml}
      </div>
    `;
  }

  // ── Card 4: Professional Analysis ──
  function renderProfessionalAnalysis(prof) {
    const el = document.getElementById('profAnalysisWrap');
    if (!el) return;

    if (!prof) {
      el.innerHTML = '<p class="empty-meta">Analisis profesional tidak tersedia untuk konfigurasi ini.</p>';
      return;
    }

    // Helper Format Elemen Badge
    function formatElementPills(items, defaultColor, defaultBg) {
      if (!items) return '<span class="empty-meta">–</span>';
      let arr = [];
      if (Array.isArray(items)) {
        arr = items;
      } else if (typeof items === 'string') {
        arr = items.split(',').map(s => s.trim()).filter(Boolean);
      }
      if (!arr.length) return '<span class="empty-meta">–</span>';

      return arr.map(raw => {
        const text = String(raw).trim();
        let color = defaultColor;
        let bg = defaultBg;
        for (const [k, v] of Object.entries(ELEMENT_MAP)) {
          if (text.toLowerCase().includes(k.toLowerCase()) || text.toLowerCase().includes(v.id.toLowerCase())) {
            color = v.color;
            bg = v.bg;
            break;
          }
        }
        return `<span class="elem-badge-pill" style="color:${color}; background:${bg}; border:1px solid ${color}55;">${escapeHtml(text)}</span>`;
      }).join(' ');
    }

    const favorablePills = formatElementPills(prof.favorable_elements, '#38B282', 'rgba(56, 178, 130, 0.15)');
    const unfavorablePills = formatElementPills(prof.unfavorable_elements, '#E05A47', 'rgba(224, 90, 71, 0.15)');
    const yongShen = Array.isArray(prof.yong_shen_candidates) ? prof.yong_shen_candidates.join(', ') : (prof.yong_shen_candidates || '–');

    el.innerHTML = `
      <div class="prof-grid">
        <div class="prof-card">
          <span class="prof-label">Kekuatan Day Master</span>
          <h4 class="prof-val">${escapeHtml(prof.dm_strength || '–')}</h4>
          <p class="prof-note">Menentukan apakah bagan membutuhkan elemen penguat (Resource/Companion) atau elemen penyalur (Output/Wealth/Officer).</p>
        </div>

        <div class="prof-card">
          <span class="prof-label">Struktur Bagan (Pattern)</span>
          <h4 class="prof-val">${escapeHtml(prof.structure || '–')}</h4>
          <p class="prof-note">Pola interaksi dominan yang membentuk fokus karir dan preferensi kerja bawaan.</p>
        </div>

        <div class="prof-card">
          <span class="prof-label">Yong Shen (Elemen Penolong)</span>
          <h4 class="prof-val" style="color:var(--emerald-light)">${escapeHtml(yongShen)}</h4>
          <p class="prof-note">Elemen kunci yang berfungsi menyeimbangkan chart dan membuka potensi optimal saat aktif.</p>
        </div>

        <div class="prof-card">
          <span class="prof-label">Elemen Menguntungkan & Perlu Dikelola</span>
          <div class="fav-unfav-wrap">
            <div class="fav-row">
              <span class="fav-tag-label" style="color:var(--emerald-light)">Favorable:</span>
              <div>${favorablePills}</div>
            </div>
            <div class="unfav-row">
              <span class="fav-tag-label" style="color:#e05a47">Unfavorable:</span>
              <div>${unfavorablePills}</div>
            </div>
          </div>
          <p class="prof-note">Peta panduan memilih industri, mitra, dan ritme waktu aktivitas.</p>
        </div>
      </div>

      ${prof.interpretation ? `
        <div class="prof-interpret-box">
          <h4 class="interpret-title">Catatan Diagnostik Awal</h4>
          <p class="interpret-text">${escapeHtml(prof.interpretation)}</p>
        </div>
      ` : ''}
    `;
  }

  // ── Card 5: Da Yun (Luck Pillars) ──
  function renderLuckPillars(luckCycle) {
    const el = document.getElementById('luckPillarsWrap');
    if (!el) return;

    let list = [];
    if (Array.isArray(luckCycle)) {
      list = luckCycle;
    } else if (luckCycle && Array.isArray(luckCycle.pillars)) {
      list = luckCycle.pillars;
    }

    if (!list.length) {
      el.innerHTML = '<p class="empty-meta">Data Siklus Keberuntungan (Da Yun) tidak tersedia.</p>';
      return;
    }

    let cardsHtml = '<div class="dayun-scroll-track">';
    list.forEach(dp => {
      const startAge = dp.start_age ?? dp.age ?? '–';
      const startYear = dp.start_year ?? dp.year ?? '–';
      const endYear = dp.end_year ?? '';
      const yearSpan = endYear ? `${startYear} – ${endYear}` : startYear;
      
      const gan = dp.gan || '';
      const zhi = dp.zhi || '';
      const pinyin = `${dp.gan_pinyin || ''} ${dp.zhi_pinyin || ''}`.trim();

      cardsHtml += `
        <div class="dayun-card">
          <div class="dayun-age">Usia ${escapeHtml(String(startAge))}</div>
          <div class="dayun-years">${escapeHtml(String(yearSpan))}</div>
          <div class="dayun-chars">
            <span class="dayun-gan">${escapeHtml(gan)}</span>
            <span class="dayun-zhi">${escapeHtml(zhi)}</span>
          </div>
          <div class="dayun-pinyin">${escapeHtml(pinyin)}</div>
        </div>
      `;
    });
    cardsHtml += '</div>';

    el.innerHTML = `
      <p class="dayun-intro">Siklus iklim energi 10 tahunan yang memengaruhi fase pasang surut peluang karir, finansial, dan stabilitas emosi.</p>
      ${cardsHtml}
    `;
  }

  // ── Card 6: Stars & Interactions ──
  function renderStarsAndInteractions(rawStars, rawInteractions) {
    const starsEl = document.getElementById('starsListWrap');
    const interEl = document.getElementById('interactionsListWrap');

    // Stars Rendering
    if (starsEl) {
      const stars = Array.isArray(rawStars) ? rawStars : (rawStars ? [rawStars] : []);
      if (stars.length > 0) {
        let sHtml = '<div class="stars-grid">';
        stars.forEach(st => {
          sHtml += `
            <div class="star-item-card">
              <div class="star-item-header">
                <span class="star-name">${escapeHtml(st.name || 'Bintang Khusus')}</span>
                <span class="star-pillar-tag">${escapeHtml(st.pillar ? 'Pilar ' + st.pillar : '')}</span>
              </div>
              <p class="star-desc">${escapeHtml(st.desc || st.trigger_text || '')}</p>
            </div>
          `;
        });
        sHtml += '</div>';
        starsEl.innerHTML = sHtml;
      } else {
        starsEl.innerHTML = '<p class="empty-meta">Tidak ada Shen Sha utama yang terpicu pada bagan ini.</p>';
      }
    }

    // Interactions Rendering
    if (interEl) {
      const interactions = Array.isArray(rawInteractions) ? rawInteractions : (rawInteractions ? [rawInteractions] : []);
      if (interactions.length > 0) {
        let iHtml = '<div class="inter-grid">';
        interactions.forEach(item => {
          const pillars = Array.isArray(item.pillars) ? item.pillars.join(' & ') : (item.pillars || '');
          iHtml += `
            <div class="inter-item-card">
              <div class="inter-item-header">
                <span class="inter-type">${escapeHtml(item.type || 'Interaksi')}</span>
                <span class="inter-pillars">${escapeHtml(pillars ? 'Antara Pilar: ' + pillars : '')}</span>
              </div>
              <p class="inter-desc">${escapeHtml(item.interpretation || item.note || '')}</p>
            </div>
          `;
        });
        iHtml += '</div>';
        interEl.innerHTML = iHtml;
      } else {
        interEl.innerHTML = '<p class="empty-meta">Tidak ditemukan konflik atau kombinasi cabang bumi mayor.</p>';
      }
    }
  }

  // Helper: XSS Safe Escape
  function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

})();
