# Modul 00 — Persiapan Alat dari Terminal Kosong

**Untuk:** semua anggota · **Perkiraan waktu:** 45–90 menit (sebagian besar menunggu unduhan)

## Tujuan

Di akhir modul, komputermu punya Git, Docker, editor, dan akses GitHub lewat SSH, sehingga siap menjalankan proyek. **Node.js dan PHP tidak perlu dipasang**; semuanya berjalan di dalam Docker.

## Prasyarat

- Akun GitHub.
- Windows 10/11 (versi 2004 ke atas), macOS, atau Linux (Ubuntu/Debian).
- Virtualisasi aktif di BIOS (untuk Windows/macOS Intel), RAM minimal 8 GB.

## Peta berkas

Modul ini hanya memasang alat; tidak ada berkas proyek yang berubah. Berkas yang dibuat di komputermu:

| Berkas | Keterangan |
|---|---|
| `~/.gitconfig` | Identitas dan pengaturan Git |
| `~/.ssh/id_ed25519` dan `.pub` | Kunci SSH untuk GitHub |

## Langkah

### 1. Pilih jalurmu

| Sistem | Terminal yang dipakai untuk semua modul |
|---|---|
| Windows | **Ubuntu (WSL2)** — ikuti 1A |
| macOS | Terminal — ikuti 1B |
| Linux | Terminal — ikuti 1C |

#### 1A. Windows: WSL2 + Ubuntu + Docker Desktop

1. Buka **PowerShell sebagai Administrator** (klik kanan → Run as administrator) lalu jalankan:

   ```powershell
   wsl --install -d Ubuntu
   ```

2. **Restart** komputer saat diminta. Setelah restart, jendela Ubuntu terbuka sendiri; buat nama pengguna dan kata sandi Linux (catat, tidak terlihat saat diketik).
3. Pasang **Docker Desktop** dari https://www.docker.com/products/docker-desktop/ dengan pilihan "Use WSL 2 based engine".
4. Buka Docker Desktop → **Settings → Resources → WSL integration** → aktifkan untuk **Ubuntu** → Apply & restart.
5. Mulai sekarang buka terminal lewat **Ubuntu** (Start menu). Semua perintah di modul berikutnya diketik di sana.
6. Di Ubuntu, pasang alat dasar:

   ```bash
   sudo apt update && sudo apt install -y git curl make unzip
   ```

> **Penting:** simpan proyek di dalam Linux (`~/projects`), **bukan** di `/mnt/c/...`. Di `/mnt/c` Docker dan Git jauh lebih lambat dan sering bermasalah dengan akhir baris.

#### 1B. macOS

```bash
xcode-select --install        # memasang Git dan alat dasar
```

Lalu pasang **Docker Desktop** dari https://www.docker.com/products/docker-desktop/ (pilih Apple Silicon atau Intel sesuai Mac-mu) dan jalankan sekali hingga ikonnya aktif.

#### 1C. Linux (Ubuntu/Debian)

```bash
sudo apt update && sudo apt install -y git curl make unzip
curl -fsSL https://get.docker.com | sudo sh
sudo usermod -aG docker $USER
```

Tutup terminal dan **login ulang** agar grup `docker` berlaku.

### 2. Atur identitas Git

Ganti nilai di dalam tanda kutip. Email **harus sama** dengan email akun GitHub-mu (supaya kontribusimu tercatat).

```bash
git config --global user.name "Nama Lengkap"
git config --global user.email "email-github@contoh.com"
git config --global init.defaultBranch main
git config --global pull.rebase false
git config --global core.autocrlf input
git config --global --list
```

### 3. Buat kunci SSH untuk GitHub

```bash
ssh-keygen -t ed25519 -C "email-github@contoh.com"
```

Tekan Enter untuk semua pertanyaan (lokasi bawaan; kata sandi boleh dikosongkan). Lalu tampilkan kunci publik dan salin seluruh isinya:

```bash
cat ~/.ssh/id_ed25519.pub
```

Di GitHub: **Settings → SSH and GPG keys → New SSH key** → beri judul (mis. "Laptop"), tempel kunci, Save. Uji:

```bash
ssh -T git@github.com
```

Pertama kali akan ada pertanyaan `Are you sure...`; ketik `yes`. Hasil yang benar: `Hi <username>! You've successfully authenticated...`.

### 4. Pasang VS Code (disarankan)

Unduh dari https://code.visualstudio.com. **Windows:** pasang juga ekstensi **WSL** lalu buka proyek dari Ubuntu dengan `code .`. Setelah itu pasang ekstensi dari terminal:

```bash
code --install-extension Vue.volar
code --install-extension bmewburn.vscode-intelephense-client
code --install-extension EditorConfig.EditorConfig
code --install-extension dbaeumler.vscode-eslint
code --install-extension ms-azuretools.vscode-docker
```

### 5. (Opsional) GitHub CLI

Berguna untuk membuat PR dari terminal. Lewati bila lebih suka lewat situs web.

```bash
# Ubuntu/Debian
sudo apt install -y gh
gh auth login      # pilih GitHub.com → SSH → login lewat browser
```

## Verifikasi

```bash
git --version
docker --version
docker compose version
docker run --rm hello-world
ssh -T git@github.com
```

Yang diharapkan: tiga versi tercetak, `hello-world` menampilkan "Hello from Docker!", dan SSH menyapa username-mu.

## Masalah umum

| Gejala | Penyebab / solusi |
|---|---|
| `wsl --install` gagal atau "virtualization disabled" | Aktifkan Virtualization (Intel VT-x / AMD-V / SVM) di BIOS, lalu ulangi. |
| `permission denied ... /var/run/docker.sock` (Linux) | `sudo usermod -aG docker $USER`, lalu login ulang. Sementara: `newgrp docker`. |
| `docker: command not found` di Ubuntu WSL | Docker Desktop belum jalan, atau WSL integration untuk Ubuntu belum diaktifkan (langkah 1A.4). |
| `ssh -T` → `Permission denied (publickey)` | Kunci publik belum ditambahkan ke GitHub, atau yang ditempel bukan isi `.pub`. |
| `git commit` menolak: "Please tell me who you are" | Ulangi langkah 2. |
| Docker Desktop lambat/memakan RAM | Batasi memori di Docker Desktop → Settings → Resources (4 GB cukup). |

## Daftar periksa

- [ ] `git`, `docker`, `docker compose` terpasang dan versinya tercetak
- [ ] `docker run --rm hello-world` berhasil
- [ ] Identitas Git terpasang dengan email yang sama dengan GitHub
- [ ] `ssh -T git@github.com` menyapa username-mu
- [ ] (Windows) terminal yang dipakai adalah Ubuntu/WSL

**Lanjut:** integrator sesi 1 → Modul 01. Anggota lain menunggu repositori siap, lalu → Modul 02.
