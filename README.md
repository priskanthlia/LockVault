🔐 LockVault

LockVault adalah aplikasi web berbasis **PHP + MySQL** yang digunakan untuk
mengamankan data melalui kombinasi **kriptografi** dan **steganografi audio**.

Proyek ini dibuat untuk pembelajaran keamanan informasi, demo sistem
penyimpanan rahasia, serta implementasi enkripsi pada aplikasi web.

---

## ✨ Fitur Utama

### 👤 Autentikasi Pengguna
- Registrasi dan login dengan **password hashing bcrypt**
- Manajemen sesi pengguna
- Profil dengan bio terenkripsi

### 🔐 Enkripsi Teks
- **Affine Cipher**
- **AES-256-CBC**
- Digunakan untuk menyimpan pesan rahasia & bio profil

### 📁 Enkripsi File
- AES-256-CBC dengan **IV acak**
- **HMAC SHA-256** untuk integritas data
- Output dalam format Base64 terenkripsi

### 🎵 Steganografi Audio
- Menyisipkan pesan ke file **WAV** menggunakan metode **LSB**
- Pesan tersembunyi tidak terlihat secara kasat mata
- Dapat diekstrak kembali melalui proses decoding

