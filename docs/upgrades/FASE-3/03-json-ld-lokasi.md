# Upgrade 03 — JSON-LD Lokasi Sekolah (Alamat, Geo, Peta)

**Tanggal:** 16 November 2026

## Latar

JSON-LD `School` di halaman publik hanya memuat `streetAddress` hasil
gabungan alamat; Google/mesin pencari belum mendapat data lokasi terstruktur
(kota, provinsi, kode pos, koordinat) meskipun Fase 2 sudah menambah kolom
profil `city/province/postal_code/latitude/longitude/maps_url`.

## Perubahan

### `app/Controllers/Site/SiteController.php` — `schoolJsonLd()`
- `address` kini `PostalAddress` lengkap:
  - `streetAddress` — gabungan alamat + dusun + kecamatan (`SchoolProfile::addressLine()`).
  - `addressLocality` ← kolom `city`, `addressRegion` ← `province`,
    `postalCode` ← `postal_code`.
  - `addressCountry` = `ID`.
- `geo` (`GeoCoordinates` dengan `latitude`/`longitude` float) bila kedua
  koordinat terisi numerik valid.
- `hasMap` dari kolom `maps_url` — hanya bila berawalan `http(s)://`.

Semua bagian hanya muncul bila datanya terisi — tidak ada nilai karangan.

## Dampak

- Google Maps / hasil pencarian mendapat lokasi sekolah terstruktur;
  memperbaiki tampilan panel pengetahuan & pencarian lokal.

## Cara Verifikasi

1. Isi alamat lengkap + koordinat + link peta di Admin → Pengaturan → Profil Sekolah.
2. Lihat sumber halaman beranda → cari `application/ld+json` → pastikan
   `address`, `geo`, dan `hasMap` muncul.
3. Uji dengan [Rich Results Test](https://search.google.com/test/rich-results)
   atau validator schema.org.
