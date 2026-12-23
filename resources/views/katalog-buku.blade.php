<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Katalog Buku - Sistem Perpustakaan Kampus</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="{{ asset('css/style-perpustakaan.css') }}">
</head>
<body>

    @include('partials.sidebar')

    <div class="main-wrapper">

        <header class="top-navbar">
            <div class="top-left">
                <button class="toggle-btn" id="sidebarToggle" aria-label="Toggle menu">
                    <i class="bi bi-list"></i>
                </button>
                <div class="breadcrumb">
                    <i class="bi bi-house-door"></i>
                    <i class="bi bi-chevron-right" style="font-size: 10px;"></i>
                    <span>Katalog Buku</span>
                </div>
            </div>

            <div class="top-right">
                <a href="{{ route('katalog.buku') }}" class="btn-secondary" title="Muat Ulang Data">
                    <i class="bi bi-arrow-clockwise"></i> Refresh
                </a>
                <button type="button" class="btn-main" onclick="openAddModal()">
                    <i class="bi bi-plus-lg"></i> Tambah Buku Baru
                </button>
            </div>
        </header>

        <main class="content-area">

            <div class="page-header">
                <h1>Katalog Buku</h1>
                <p>Kelola data koleksi buku perpustakaan kampus, nomor induk (ISBN), letak rak, stok fisik, dan sinopsis buku secara terstruktur.</p>
            </div>

            @if(session('success'))
                <div class="alert-box" id="flashAlert">
                    <div class="alert-content">
                        <i class="bi bi-check-circle-fill"></i>
                        <span>{{ session('success') }}</span>
                    </div>
                    <button class="alert-close" onclick="document.getElementById('flashAlert').remove()">&times;</button>
                </div>
            @endif

            @if(session('error'))
                <div class="alert-box alert-error" id="flashAlertError">
                    <div class="alert-content">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                        <span>{{ session('error') }}</span>
                    </div>
                    <button class="alert-close" onclick="document.getElementById('flashAlertError').remove()">&times;</button>
                </div>
            @endif

            @if($errors->any())
                <div class="alert-box alert-error" id="flashAlertValidation">
                    <div class="alert-content">
                        <i class="bi bi-exclamation-octagon-fill"></i>
                        <div>
                            @foreach($errors->all() as $err)
                                <div>&bull; {{ $err }}</div>
                            @endforeach
                        </div>
                    </div>
                    <button class="alert-close" onclick="document.getElementById('flashAlertValidation').remove()">&times;</button>
                </div>
            @endif

            <div class="stats-grid">

                <div class="stat-card">
                    <div class="stat-info">
                        <p>Total Judul Buku</p>
                        <h3>{{ $stats['total_judul'] }}</h3>
                    </div>
                    <div class="stat-icon brown">
                        <i class="bi bi-journals"></i>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-info">
                        <p>Total Stok Fisik</p>
                        <h3>{{ $stats['total_stok'] }} <span style="font-size: 13px; font-weight: normal; color: var(--text-secondary);">eks</span></h3>
                    </div>
                    <div class="stat-icon wood">
                        <i class="bi bi-stack"></i>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-info">
                        <p>Total Rak Buku</p>
                        <h3>{{ $stats['total_rak'] }}</h3>
                    </div>
                    <div class="stat-icon cream">
                        <i class="bi bi-grid-3x3-gap"></i>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-info">
                        <p>Stok Kritis (≤ 2)</p>
                        <h3 style="color: {{ $stats['stok_kritis'] > 0 ? '#E65100' : 'var(--text-primary)' }};">
                            {{ $stats['stok_kritis'] }}
                        </h3>
                    </div>
                    <div class="stat-icon warning">
                        <i class="bi bi-exclamation-triangle"></i>
                    </div>
                </div>
            </div>

            <div class="filter-card">
                <form action="{{ route('katalog.buku') }}" method="GET" class="filter-form" id="searchFilterForm">
                    <div class="search-input-group">
                        <i class="bi bi-search"></i>
                        <input type="text" name="search" id="liveSearchInput" class="form-control"
                               placeholder="Cari judul buku, nomor induk/ISBN, penulis, atau penerbit..."
                               value="{{ request('search') }}">
                    </div>

                    <select name="id_rak" class="form-select" onchange="this.form.submit()">
                        <option value="">-- Semua Rak Buku --</option>
                        @foreach($rakList as $r)
                            <option value="{{ $r->id_rak }}" {{ request('id_rak') == $r->id_rak ? 'selected' : '' }}>
                                {{ $r->kode_rak }} - {{ $r->nama_rak }}
                            </option>
                        @endforeach
                    </select>

                    <select name="status_stok" class="form-select" onchange="this.form.submit()">
                        <option value="">-- Semua Status Stok --</option>
                        <option value="tersedia" {{ request('status_stok') == 'tersedia' ? 'selected' : '' }}>Stok Aman (> 2)</option>
                        <option value="kritis" {{ request('status_stok') == 'kritis' ? 'selected' : '' }}>Stok Kritis (1-2)</option>
                        <option value="habis" {{ request('status_stok') == 'habis' ? 'selected' : '' }}>Stok Habis (0)</option>
                    </select>

                    <button type="submit" class="btn-main" style="padding: 9px 16px;">
                        <i class="bi bi-funnel"></i> Filter
                    </button>

                    @if(request()->hasAny(['search', 'id_rak', 'status_stok']))
                        <a href="{{ route('katalog.buku') }}" class="btn-secondary" style="padding: 9px 14px;">
                            <i class="bi bi-x-circle"></i> Reset
                        </a>
                    @endif
                </form>
            </div>

            <div class="table-card">
                <div class="table-header-box">
                    <h3>
                        <i class="bi bi-table"></i>
                        Daftar Koleksi Buku Perpustakaan
                    </h3>
                    <span class="table-badge-count">{{ count($buku) }} Buku Ditemukan</span>
                </div>

                <div class="table-responsive">
                    <table class="custom-table" id="booksTable">
                        <thead>
                            <tr>
                                <th style="width: 50px; text-align: center;">No</th>
                                <th style="width: 140px;">Nomor Induk / ISBN</th>
                                <th>Informasi Buku</th>
                                <th>Penulis & Penerbit</th>
                                <th>Letak Rak & Kategori</th>
                                <th style="width: 120px; text-align: center;">Stok Tersedia</th>
                                <th style="width: 110px; text-align: center;">Status</th>
                                <th style="width: 130px; text-align: center;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($buku as $index => $item)
                                <tr class="book-row" data-id="{{ $item->id_buku }}">
                                    <td style="text-align: center; color: var(--text-secondary); font-weight: 600;">
                                        {{ $index + 1 }}
                                    </td>
                                    <td>
                                        <span class="badge-isbn">{{ $item->isbn ?? '-' }}</span>
                                    </td>
                                    <td>
                                        <div class="book-title-cell">{{ $item->judul }}</div>
                                        <div class="book-synopsis-preview" title="{{ $item->sinopsis ?? 'Belum ada sinopsis' }}">
                                            {{ $item->sinopsis ?? 'Sinopsis belum ditambahkan.' }}
                                        </div>
                                    </td>
                                    <td>
                                        <div style="font-weight: 600; color: var(--text-primary);">
                                            <i class="bi bi-person" style="color: var(--text-secondary); margin-right: 4px;"></i>{{ $item->penulis ?? '-' }}
                                        </div>
                                        <div style="font-size: 12px; color: var(--text-secondary); margin-top: 2px;">
                                            <i class="bi bi-building" style="color: var(--text-secondary); margin-right: 4px;"></i>{{ $item->penerbit ?? '-' }}
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge-rak">
                                            <i class="bi bi-geo-alt"></i>
                                            {{ $item->rak ? ($item->rak->nama_rak . ' (' . $item->rak->kode_rak . ')') : ($item->kategori_rak ?? 'Belum Diatur') }}
                                        </span>
                                    </td>
                                    <td style="text-align: center; font-weight: 700; font-size: 15px;">
                                        {{ $item->stok_tersedia }}
                                    </td>
                                    <td style="text-align: center;">
                                        @if($item->stok_tersedia > 2)
                                            <span class="stock-badge stock-available">
                                                <i class="bi bi-check-circle"></i> Tersedia
                                            </span>
                                        @elseif($item->stok_tersedia > 0)
                                            <span class="stock-badge stock-warning">
                                                <i class="bi bi-exclamation-circle"></i> Menipis
                                            </span>
                                        @else
                                            <span class="stock-badge stock-out">
                                                <i class="bi bi-x-circle"></i> Habis
                                            </span>
                                        @endif
                                    </td>
                                    <td style="text-align: center;">
                                        <div class="action-group" style="justify-content: center;">

                                            <button type="button" class="btn-action view" title="Lihat Detail Buku"
                                                    onclick="viewBookDetail({{ json_encode($item) }})">
                                                <i class="bi bi-eye"></i>
                                            </button>

                                            <button type="button" class="btn-action edit" title="Edit Informasi Buku"
                                                    onclick="editBookModal({{ json_encode($item) }})">
                                                <i class="bi bi-pencil-square"></i>
                                            </button>

                                            <button type="button" class="btn-action delete" title="Hapus Buku"
                                                    onclick="confirmDeleteBook({{ $item->id_buku }}, {{ json_encode($item->judul) }})">
                                                <i class="bi bi-trash3"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8">
                                        <div class="empty-state">
                                            <i class="bi bi-journal-x"></i>
                                            <h4>Tidak ada data buku yang sesuai</h4>
                                            <p>Coba gunakan kata kunci lain atau tambahkan data buku baru ke perpustakaan.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <div class="modal-overlay" id="modalAddBook">
        <div class="modal-card">
            <div class="modal-header">
                <h3><i class="bi bi-plus-circle" style="color: var(--btn-primary);"></i> Tambah Buku Baru</h3>
                <button type="button" class="modal-close-btn" onclick="closeModal('modalAddBook')">&times;</button>
            </div>
            <form action="{{ route('buku.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="add_isbn">Nomor Induk / ISBN</label>
                            <input type="text" name="isbn" id="add_isbn" class="form-control" placeholder="Contoh: 978-602-xxxx">
                        </div>
                        <div class="form-group">
                            <label for="add_stok">Jumlah Stok <span class="required">*</span></label>
                            <input type="number" name="stok_tersedia" id="add_stok" class="form-control" min="0" value="1" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="add_judul">Judul Buku <span class="required">*</span></label>
                        <input type="text" name="judul" id="add_judul" class="form-control" placeholder="Masukkan judul buku lengkap" required>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="add_penulis">Penulis / Pengarang</label>
                            <input type="text" name="penulis" id="add_penulis" class="form-control" placeholder="Nama penulis">
                        </div>
                        <div class="form-group">
                            <label for="add_penerbit">Penerbit</label>
                            <input type="text" name="penerbit" id="add_penerbit" class="form-control" placeholder="Nama penerbit">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="add_id_rak">Letak Rak Buku</label>
                        <select name="id_rak" id="add_id_rak" class="form-select">
                            <option value="">-- Pilih Rak Buku Terdaftar --</option>
                            @foreach($rakList as $r)
                                <option value="{{ $r->id_rak }}">
                                    {{ $r->kode_rak }} - {{ $r->nama_rak }} ({{ $r->kategori_buku ?? 'Umum' }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="add_sinopsis">Sinopsis / Ringkasan Buku</label>
                        <textarea name="sinopsis" id="add_sinopsis" rows="4" class="form-control" placeholder="Tuliskan deskripsi singkat atau sinopsis isi buku..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-secondary" onclick="closeModal('modalAddBook')">Batal</button>
                    <button type="submit" class="btn-main"><i class="bi bi-save"></i> Simpan Buku Baru</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal-overlay" id="modalEditBook">
        <div class="modal-card">
            <div class="modal-header">
                <h3><i class="bi bi-pencil-square" style="color: var(--menu-active);"></i> Edit Informasi Buku</h3>
                <button type="button" class="modal-close-btn" onclick="closeModal('modalEditBook')">&times;</button>
            </div>
            <form id="formEditBook" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="edit_isbn">Nomor Induk / ISBN</label>
                            <input type="text" name="isbn" id="edit_isbn" class="form-control">
                        </div>
                        <div class="form-group">
                            <label for="edit_stok">Jumlah Stok <span class="required">*</span></label>
                            <input type="number" name="stok_tersedia" id="edit_stok" class="form-control" min="0" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="edit_judul">Judul Buku <span class="required">*</span></label>
                        <input type="text" name="judul" id="edit_judul" class="form-control" required>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="edit_penulis">Penulis / Pengarang</label>
                            <input type="text" name="penulis" id="edit_penulis" class="form-control">
                        </div>
                        <div class="form-group">
                            <label for="edit_penerbit">Penerbit</label>
                            <input type="text" name="penerbit" id="edit_penerbit" class="form-control">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="edit_id_rak">Letak Rak Buku</label>
                        <select name="id_rak" id="edit_id_rak" class="form-select">
                            <option value="">-- Pilih Rak Buku Terdaftar --</option>
                            @foreach($rakList as $r)
                                <option value="{{ $r->id_rak }}">
                                    {{ $r->kode_rak }} - {{ $r->nama_rak }} ({{ $r->kategori_buku ?? 'Umum' }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="edit_sinopsis">Sinopsis / Ringkasan Buku</label>
                        <textarea name="sinopsis" id="edit_sinopsis" rows="4" class="form-control"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-secondary" onclick="closeModal('modalEditBook')">Batal</button>
                    <button type="submit" class="btn-main"><i class="bi bi-check2-circle"></i> Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal-overlay" id="modalDetailBook">
        <div class="modal-card">
            <div class="modal-header">
                <h3><i class="bi bi-info-circle" style="color: var(--sidebar-bg);"></i> Detail Koleksi Buku</h3>
                <button type="button" class="modal-close-btn" onclick="closeModal('modalDetailBook')">&times;</button>
            </div>
            <div class="modal-body">
                <div style="margin-bottom: 18px; text-align: center; padding: 12px; background: #F8F4EE; border-radius: 10px; border: 1px solid var(--border-beige);">
                    <h2 id="detail_judul" style="font-size: 18px; font-weight: 800; color: var(--text-primary); margin-bottom: 6px;">-</h2>
                    <span id="detail_isbn_badge" class="badge-isbn">-</span>
                </div>

                <div class="detail-row">
                    <div class="detail-label"><i class="bi bi-person"></i> Penulis</div>
                    <div class="detail-value" id="detail_penulis">-</div>
                </div>

                <div class="detail-row">
                    <div class="detail-label"><i class="bi bi-building"></i> Penerbit</div>
                    <div class="detail-value" id="detail_penerbit">-</div>
                </div>

                <div class="detail-row">
                    <div class="detail-label"><i class="bi bi-geo-alt"></i> Letak Rak</div>
                    <div class="detail-value">
                        <span class="badge-rak" id="detail_rak">-</span>
                    </div>
                </div>

                <div class="detail-row">
                    <div class="detail-label"><i class="bi bi-stack"></i> Stok Tersedia</div>
                    <div class="detail-value" id="detail_stok">-</div>
                </div>

                <div class="detail-row" style="flex-direction: column; gap: 4px; border-bottom: none;">
                    <div class="detail-label"><i class="bi bi-card-text"></i> Sinopsis / Deskripsi</div>
                    <div class="synopsis-box" id="detail_sinopsis">-</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="closeModal('modalDetailBook')">Tutup</button>
                <button type="button" class="btn-main" id="btnEditFromDetail"><i class="bi bi-pencil-square"></i> Edit Data Ini</button>
            </div>
        </div>
    </div>

    <div class="modal-overlay" id="modalDeleteBook">
        <div class="modal-card" style="max-width: 440px;">
            <div class="modal-header">
                <h3 style="color: #D32F2F;"><i class="bi bi-exclamation-triangle-fill"></i> Konfirmasi Hapus</h3>
                <button type="button" class="modal-close-btn" onclick="closeModal('modalDeleteBook')">&times;</button>
            </div>
            <form id="formDeleteBook" method="POST">
                @csrf
                @method('DELETE')
                <div class="modal-body" style="text-align: center; padding: 26px 20px;">
                    <i class="bi bi-trash3" style="font-size: 46px; color: #D32F2F; margin-bottom: 12px; display: inline-block;"></i>
                    <p style="font-size: 14.5px; color: var(--text-primary); margin-bottom: 8px;">
                        Apakah Anda yakin ingin menghapus buku berikut dari katalog?
                    </p>
                    <h4 id="deleteBookTitle" style="font-size: 15px; font-weight: 700; color: #D32F2F; background: #FFEBEE; padding: 10px; border-radius: 8px; border: 1px solid #FFCDD2;"></h4>
                    <p style="font-size: 12px; color: var(--text-secondary); margin-top: 10px;">
                        Tindakan ini tidak dapat dibatalkan jika data dihapus dari database.
                    </p>
                </div>
                <div class="modal-footer" style="justify-content: center;">
                    <button type="button" class="btn-secondary" onclick="closeModal('modalDeleteBook')">Batal</button>
                    <button type="submit" class="btn-main" style="background-color: #D32F2F; border-color: #D32F2F;">
                        <i class="bi bi-trash3-fill"></i> Ya, Hapus Data
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script src="{{ asset('js/perpustakaan.js') }}"></script>
    <script>

        function openAddModal() {
            openModal('modalAddBook');
            document.getElementById('add_judul').focus();
        }

        function viewBookDetail(book) {
            document.getElementById('detail_judul').textContent = book.judul || '-';
            document.getElementById('detail_isbn_badge').textContent = book.isbn || 'Tidak Ada ISBN';
            document.getElementById('detail_penulis').textContent = book.penulis || '-';
            document.getElementById('detail_penerbit').textContent = book.penerbit || '-';
            const namaRak = book.rak ? (book.rak.nama_rak + ' (' + book.rak.kode_rak + ')') : (book.kategori_rak || 'Belum Diatur');
            document.getElementById('detail_rak').innerHTML = '<i class="bi bi-geo-alt"></i> ' + namaRak;
            document.getElementById('detail_stok').textContent = book.stok_tersedia + ' Eksemplar';
            document.getElementById('detail_sinopsis').textContent = book.sinopsis || 'Tidak ada sinopsis yang dicantumkan untuk buku ini.';

            document.getElementById('btnEditFromDetail').onclick = function() {
                closeModal('modalDetailBook');
                editBookModal(book);
            };

            openModal('modalDetailBook');
        }

        function editBookModal(book) {
            document.getElementById('formEditBook').action = '{{ url('/buku') }}/' + book.id_buku;
            document.getElementById('edit_isbn').value = book.isbn || '';
            document.getElementById('edit_judul').value = book.judul || '';
            document.getElementById('edit_penulis').value = book.penulis || '';
            document.getElementById('edit_penerbit').value = book.penerbit || '';
            document.getElementById('edit_id_rak').value = book.id_rak || '';
            document.getElementById('edit_stok').value = book.stok_tersedia;
            document.getElementById('edit_sinopsis').value = book.sinopsis || '';
            openModal('modalEditBook');
        }

        function confirmDeleteBook(id, title) {
            document.getElementById('formDeleteBook').action = '{{ url('/buku') }}/' + id;
            document.getElementById('deleteBookTitle').textContent = '"' + title + '"';
            openModal('modalDeleteBook');
        }

        const liveSearchInput = document.getElementById('liveSearchInput');
        if (liveSearchInput) {
            liveSearchInput.addEventListener('input', function() {
                const query = this.value.toLowerCase().trim();
                document.querySelectorAll('#booksTable tbody tr.book-row').forEach(row => {
                    row.style.display = row.textContent.toLowerCase().includes(query) ? '' : 'none';
                });
            });
        }
    </script>
</body>
</html>
