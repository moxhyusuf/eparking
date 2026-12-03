@extends('layouts.app')

@section('title', 'Rambu Lokasi')

@push('css')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
@endpush

@section('content')
    <div class="pc-container">
        <div class="pc-content">
            <div class="page-header">
                <div class="page-block">
                    <div class="row align-items-center">
                        <div class="col-md-12">
                            <div class="page-header-title">
                                <h2 class="mb-0">Rambu Lokasi</h2>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Peta --}}
            <div class="row mb-3">
                <div class="col-sm-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Peta Rambu Parkir</h5>
                        </div>
                        <div class="card-body p-0">
                            <div id="map" style="height: 420px; border-radius: 0 0 .5rem .5rem;"></div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Tabel --}}
            <div class="row">
                <div class="col-sm-12">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Daftar Rambu Lokasi</h5>
                            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambah">
                                <i class="ti ti-plus"></i> Tambah Rambu
                            </button>
                        </div>
                        <div class="card-body">

                            @if (session('success'))
                                <div class="alert alert-success alert-dismissible fade show">
                                    {{ session('success') }}
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                </div>
                            @endif

                            @if (session('error'))
                                <div class="alert alert-danger alert-dismissible fade show">
                                    {{ session('error') }}
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                </div>
                            @endif

                            @if ($errors->any())
                                <div class="alert alert-danger alert-dismissible fade show">
                                    {{ $errors->first() }}
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                </div>
                            @endif

                            {{-- Form Sinkronisasi Google Spreadsheet --}}
                            <div class="card border mb-4">
                                <div class="card-header">
                                    <h5 class="mb-0">Sinkronisasi Data Rambu</h5>
                                </div>
                                <div class="card-body">
                                    <form action="{{ route('rambu-lokasi.sync') }}" method="POST">
                                        @csrf
                                        <div class="row">
                                            <div class="col-md-7 mb-3">
                                                <label class="form-label">Spreadsheet ID</label>
                                                <input type="text" name="spreadsheet_id" class="form-control" value="1gIDD2PQ9adiaDm6-iidhGcTbAz3rzvCM_U5xb216R9U" required>
                                            </div>
                                            <div class="col-md-3 mb-3">
                                                <label class="form-label">GID</label>
                                                <input type="text" name="gid" class="form-control" value="1638628055" required>
                                            </div>
                                            <div class="col-md-2 mb-3 d-flex align-items-end">
                                                <button type="submit" class="btn btn-success w-100" onclick="return confirm('Mulai sinkronisasi data rambu?')">
                                                    <i class="ti ti-refresh"></i> Sinkronkan
                                                </button>
                                            </div>
                                        </div>
                                        <small class="text-muted">
                                            Data rambu akan diambil dari Google Spreadsheet. Kolom <strong>Keterangan</strong>
                                            digunakan untuk menentukan jenis rambu secara otomatis.
                                        </small>
                                    </form>
                                </div>
                            </div>

                            <div class="table-responsive">
                                <table id="tabelRambu" class="table table-hover table-bordered align-middle w-100" style="font-size:0.85rem;">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Rambu</th>
                                            <th>Jenis Rambu</th>
                                            <th>Kode Inventori</th>
                                            <th>Kode Rambu</th>
                                            <th>Kecamatan</th>
                                            <th>Status Jalan</th>
                                            <th>Lokasi</th>
                                            <th>Kondisi</th>
                                            <th>Status</th>
                                            <th>Keterangan</th>
                                            <th>Lat</th>
                                            <th>Lng</th>
                                            <th>Tahun</th>
                                            <th>Tindak Lanjut</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($rambus as $i => $r)
                                            <tr>
                                                <td>{{ $i + 1 }}</td>
                                                <td class="text-center">
                                                    <img src="{{ asset('img/rambu/' . $r->jenis_rambu . '.png') }}" alt="{{ $r->jenis_rambu }}" style="height:36px; width:36px; object-fit:contain;">
                                                </td>
                                                <td>{{ str_replace('_', ' ', ucfirst($r->jenis_rambu)) }}</td>
                                                <td>{{ $r->kode_inventori ?? '-' }}</td>
                                                <td>{{ $r->kode_rambu ?? '-' }}</td>
                                                <td>{{ $r->kode_kecamatan ?? '-' }}</td>
                                                <td>{{ $r->status_jalan ?? '-' }}</td>
                                                <td>{{ $r->lokasi ?? '-' }}</td>
                                                <td>
                                                    @php
                                                        $kondisiBadge = match (strtolower($r->kondisi_rambu ?? '')) {
                                                            'baik' => 'success',
                                                            'rusak' => 'danger',
                                                            default => 'secondary',
                                                        };
                                                    @endphp
                                                    @if ($r->kondisi_rambu)
                                                        <span class="badge bg-{{ $kondisiBadge }}">{{ $r->kondisi_rambu }}</span>
                                                    @else
                                                        <span class="text-muted">-</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    @php
                                                        $statusBadge = match (strtolower($r->status_rambu ?? '')) {
                                                            'terpasang' => 'primary',
                                                            'tercabut' => 'warning',
                                                            'hilang' => 'danger',
                                                            default => 'secondary',
                                                        };
                                                    @endphp
                                                    @if ($r->status_rambu)
                                                        <span class="badge bg-{{ $statusBadge }}">{{ $r->status_rambu }}</span>
                                                    @else
                                                        <span class="text-muted">-</span>
                                                    @endif
                                                </td>
                                                <td>{{ $r->keterangan ?? '-' }}</td>
                                                <td><code>{{ $r->latitude }}</code></td>
                                                <td><code>{{ $r->longitude }}</code></td>
                                                <td>{{ $r->tahun_anggaran ?? '-' }}</td>
                                                <td>{{ $r->tindak_lanjut ?? '-' }}</td>
                                                <td class="text-nowrap">
                                                    <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#modalEdit" data-id="{{ $r->id }}" data-keterangan="{{ $r->keterangan }}" data-jenis-rambu="{{ $r->jenis_rambu }}" data-lat="{{ $r->latitude }}" data-lng="{{ $r->longitude }}" data-kode-inventori="{{ $r->kode_inventori }}" data-kode-rambu="{{ $r->kode_rambu }}" data-kode-kecamatan="{{ $r->kode_kecamatan }}" data-status-jalan="{{ $r->status_jalan }}" data-lokasi="{{ $r->lokasi }}" data-kondisi-rambu="{{ $r->kondisi_rambu }}" data-status-rambu="{{ $r->status_rambu }}" data-tahun-anggaran="{{ $r->tahun_anggaran }}" data-tindak-lanjut="{{ $r->tindak_lanjut }}">
                                                        <i class="ti ti-pencil"></i> Edit
                                                    </button>
                                                    <form action="{{ route('rambu-lokasi.destroy', $r) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus rambu ini?')">
                                                        @csrf @method('DELETE')
                                                        <button class="btn btn-danger btn-sm">
                                                            <i class="ti ti-trash"></i> Hapus
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Tambah --}}
    <div class="modal fade" id="modalTambah" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <form action="{{ route('rambu-lokasi.store') }}" method="POST" id="formTambah">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">Tambah Rambu Lokasi</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">

                        {{-- Baris 1: Jenis Rambu + Preview --}}
                        <div class="row mb-3">
                            <div class="col-6">
                                <label class="form-label">Jenis Rambu <span class="text-danger">*</span></label>
                                <select name="jenis_rambu" id="tambah_jenis_rambu" class="form-select" required onchange="previewRambu('tambah')">
                                    <option value="parkir">Parkir</option>
                                    <option value="parkir_motor">Parkir Motor</option>
                                    <option value="parkir_mobil">Parkir Mobil</option>
                                    <option value="parkir_disabilitas">Parkir Disabilitas</option>
                                    <option value="dilarang_parkir">Dilarang Parkir</option>
                                </select>
                            </div>
                            <div class="col-3 d-flex align-items-end">
                                <img id="tambah_preview" src="{{ asset('img/rambu/parkir.png') }}" style="height:60px; width:60px; object-fit:contain; border:1px solid #dee2e6; border-radius:.375rem; padding:4px;">
                            </div>
                        </div>

                        {{-- Baris 2: Kode Inventori + Kode Rambu --}}
                        <div class="row mb-3">
                            <div class="col-6">
                                <label class="form-label">Kode Inventori</label>
                                <input type="text" name="kode_inventori" class="form-control" placeholder="cth: 3.4">
                            </div>
                            <div class="col-6">
                                <label class="form-label">Kode Rambu</label>
                                <input type="text" name="kode_rambu" class="form-control" placeholder="cth: Petunjuk">
                            </div>
                        </div>

                        {{-- Baris 3: Kode Kecamatan + Status Jalan --}}
                        <div class="row mb-3">
                            <div class="col-6">
                                <label class="form-label">Kode Kecamatan</label>
                                <input type="text" name="kode_kecamatan" class="form-control" placeholder="cth: Mayangan">
                            </div>
                            <div class="col-6">
                                <label class="form-label">Status Jalan</label>
                                <input type="text" name="status_jalan" class="form-control" placeholder="cth: Jalan Kota">
                            </div>
                        </div>

                        {{-- Baris 4: Lokasi --}}
                        <div class="mb-3">
                            <label class="form-label">Lokasi</label>
                            <input type="text" name="lokasi" class="form-control" placeholder="cth: Jalan Basuki Rahmad">
                        </div>

                        {{-- Baris 5: Kondisi Rambu + Status Rambu --}}
                        <div class="row mb-3">
                            <div class="col-6">
                                <label class="form-label">Kondisi Rambu</label>
                                <select name="kondisi_rambu" class="form-select">
                                    <option value="">-- Pilih Kondisi --</option>
                                    <option value="Baik">Baik</option>
                                    <option value="Rusak">Rusak</option>
                                    <option value="Kondisi daun dan rambu penyok">Kondisi daun dan rambu penyok</option>
                                    <option value="Tiang miring">Tiang miring</option>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label">Status Rambu</label>
                                <select name="status_rambu" class="form-select">
                                    <option value="">-- Pilih Status --</option>
                                    <option value="Terpasang">Terpasang</option>
                                    <option value="Tercabut">Tercabut</option>
                                    <option value="Hilang">Hilang</option>
                                </select>
                            </div>
                        </div>

                        {{-- Baris 6: Keterangan --}}
                        <div class="mb-3">
                            <label class="form-label">Keterangan</label>
                            <input type="text" name="keterangan" class="form-control" placeholder="cth: Rambu Petunjuk Lokasi Fasilitas Parkir">
                        </div>

                        {{-- Baris 7: Tahun Anggaran + Tindak Lanjut --}}
                        <div class="row mb-3">
                            <div class="col-6">
                                <label class="form-label">Tahun Anggaran</label>
                                <input type="text" name="tahun_anggaran" class="form-control" placeholder="cth: PAK 2023">
                            </div>
                            <div class="col-6">
                                <label class="form-label">Tindak Lanjut</label>
                                <input type="text" name="tindak_lanjut" class="form-control" placeholder="cth: Pemeliharaan">
                            </div>
                        </div>

                        {{-- Baris 8: Koordinat --}}
                        <div class="row mb-3">
                            <div class="col-6">
                                <label class="form-label">Latitude <span class="text-danger">*</span></label>
                                <input type="text" name="latitude" id="tambah_lat" class="form-control" required placeholder="cth: -7.7543210" title="Latitude harus antara -90 sampai 90">
                                <div class="invalid-feedback" id="tambah_lat_err"></div>
                            </div>
                            <div class="col-6">
                                <label class="form-label">Longitude <span class="text-danger">*</span></label>
                                <input type="text" name="longitude" id="tambah_lng" class="form-control" required placeholder="cth: 113.2159000" title="Longitude harus antara -180 sampai 180">
                                <div class="invalid-feedback" id="tambah_lng_err"></div>
                            </div>
                        </div>
                        <div class="form-text mb-2"><i class="ti ti-map-pin"></i> Klik titik pada peta <strong>atau</strong> ketik koordinat manual lalu tekan <kbd>Enter</kbd> untuk memindahkan marker.</div>
                        <div id="mapTambah" style="height: 300px; border-radius: .5rem; border: 1px solid #dee2e6;"></div>

                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Modal Edit --}}
    <div class="modal fade" id="modalEdit" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <form method="POST" id="formEdit">
                    @csrf @method('PUT')
                    <div class="modal-header">
                        <h5 class="modal-title">Edit Rambu Lokasi</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">

                        {{-- Baris 1: Jenis Rambu + Preview --}}
                        <div class="row mb-3">
                            <div class="col-6">
                                <label class="form-label">Jenis Rambu <span class="text-danger">*</span></label>
                                <select name="jenis_rambu" id="edit_jenis_rambu" class="form-select" required onchange="previewRambu('edit')">
                                    <option value="parkir">Parkir</option>
                                    <option value="parkir_motor">Parkir Motor</option>
                                    <option value="parkir_mobil">Parkir Mobil</option>
                                    <option value="parkir_disabilitas">Parkir Disabilitas</option>
                                    <option value="dilarang_parkir">Dilarang Parkir</option>
                                </select>
                            </div>
                            <div class="col-3 d-flex align-items-end">
                                <img id="edit_preview" src="{{ asset('img/rambu/parkir.png') }}" style="height:60px; width:60px; object-fit:contain; border:1px solid #dee2e6; border-radius:.375rem; padding:4px;">
                            </div>
                        </div>

                        {{-- Baris 2: Kode Inventori + Kode Rambu --}}
                        <div class="row mb-3">
                            <div class="col-6">
                                <label class="form-label">Kode Inventori</label>
                                <input type="text" name="kode_inventori" id="edit_kode_inventori" class="form-control">
                            </div>
                            <div class="col-6">
                                <label class="form-label">Kode Rambu</label>
                                <input type="text" name="kode_rambu" id="edit_kode_rambu" class="form-control">
                            </div>
                        </div>

                        {{-- Baris 3: Kode Kecamatan + Status Jalan --}}
                        <div class="row mb-3">
                            <div class="col-6">
                                <label class="form-label">Kode Kecamatan</label>
                                <input type="text" name="kode_kecamatan" id="edit_kode_kecamatan" class="form-control">
                            </div>
                            <div class="col-6">
                                <label class="form-label">Status Jalan</label>
                                <input type="text" name="status_jalan" id="edit_status_jalan" class="form-control">
                            </div>
                        </div>

                        {{-- Baris 4: Lokasi --}}
                        <div class="mb-3">
                            <label class="form-label">Lokasi</label>
                            <input type="text" name="lokasi" id="edit_lokasi" class="form-control">
                        </div>

                        {{-- Baris 5: Kondisi Rambu + Status Rambu --}}
                        <div class="row mb-3">
                            <div class="col-6">
                                <label class="form-label">Kondisi Rambu</label>
                                <select name="kondisi_rambu" id="edit_kondisi_rambu" class="form-select">
                                    <option value="">-- Pilih Kondisi --</option>
                                    <option value="Baik">Baik</option>
                                    <option value="Rusak">Rusak</option>
                                    <option value="Kondisi daun dan rambu penyok">Kondisi daun dan rambu penyok</option>
                                    <option value="Tiang miring">Tiang miring</option>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label">Status Rambu</label>
                                <select name="status_rambu" id="edit_status_rambu" class="form-select">
                                    <option value="">-- Pilih Status --</option>
                                    <option value="Terpasang">Terpasang</option>
                                    <option value="Tercabut">Tercabut</option>
                                    <option value="Hilang">Hilang</option>
                                </select>
                            </div>
                        </div>

                        {{-- Baris 6: Keterangan --}}
                        <div class="mb-3">
                            <label class="form-label">Keterangan</label>
                            <input type="text" name="keterangan" id="edit_keterangan" class="form-control">
                        </div>

                        {{-- Baris 7: Tahun Anggaran + Tindak Lanjut --}}
                        <div class="row mb-3">
                            <div class="col-6">
                                <label class="form-label">Tahun Anggaran</label>
                                <input type="text" name="tahun_anggaran" id="edit_tahun_anggaran" class="form-control">
                            </div>
                            <div class="col-6">
                                <label class="form-label">Tindak Lanjut</label>
                                <input type="text" name="tindak_lanjut" id="edit_tindak_lanjut" class="form-control">
                            </div>
                        </div>

                        {{-- Baris 8: Koordinat --}}
                        <div class="row mb-3">
                            <div class="col-6">
                                <label class="form-label">Latitude <span class="text-danger">*</span></label>
                                <input type="text" name="latitude" id="edit_lat" class="form-control" required title="Latitude harus antara -90 sampai 90">
                                <div class="invalid-feedback" id="edit_lat_err"></div>
                            </div>
                            <div class="col-6">
                                <label class="form-label">Longitude <span class="text-danger">*</span></label>
                                <input type="text" name="longitude" id="edit_lng" class="form-control" required title="Longitude harus antara -180 sampai 180">
                                <div class="invalid-feedback" id="edit_lng_err"></div>
                            </div>
                        </div>
                        <div class="form-text mb-2"><i class="ti ti-map-pin"></i> Klik titik pada peta <strong>atau</strong> ketik koordinat manual lalu tekan <kbd>Enter</kbd> untuk memindahkan marker.</div>
                        <div id="mapEdit" style="height: 300px; border-radius: .5rem; border: 1px solid #dee2e6;"></div>

                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-warning">Update</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('js')
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        const assetBase = '{{ asset('img/rambu') }}';

        // DataTable
        $('#tabelRambu').DataTable({
            language: {
                url: 'https://cdn.datatables.net/plug-ins/1.13.6/i18n/id.json'
            },
            columnDefs: [{
                orderable: false,
                targets: [1, 15]
            }],
            scrollX: true,
        });

        // Leaflet icon per jenis rambu
        function rambuIcon(jenis) {
            return L.icon({
                iconUrl: `${assetBase}/${jenis}.png`,
                iconSize: [40, 46],
                iconAnchor: [18, 36],
                popupAnchor: [0, -36],
            });
        }

        // Peta Utama
        const mapUtama = L.map('map').setView([-7.7543, 113.2159], 16);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap'
        }).addTo(mapUtama);

        const MIN_ZOOM_RAMBU = 15;
        const rambuLayer = L.layerGroup();

        @foreach ($rambus as $r)
            @if ($r->latitude && $r->longitude)
                L.marker(
                        [{{ $r->latitude }}, {{ $r->longitude }}], {
                            icon: rambuIcon('{{ $r->jenis_rambu }}')
                        }
                    ).addTo(rambuLayer)
                    .bindPopup(
                        '<img src="{{ asset('img/rambu/' . $r->jenis_rambu . '.png') }}" style="height:40px;display:block;margin:0 auto 6px">' +
                        '<strong>' + @json(str_replace('_', ' ', ucfirst($r->jenis_rambu))) + '</strong>' +
                        '<br>' + @json($r->keterangan ?? '-') +
                        '<br><small>' + @json($r->lokasi ?? '') + '</small>'
                    );
            @endif
        @endforeach

        function toggleRambuLayer() {
            if (mapUtama.getZoom() >= MIN_ZOOM_RAMBU) {
                if (!mapUtama.hasLayer(rambuLayer)) rambuLayer.addTo(mapUtama);
            } else {
                if (mapUtama.hasLayer(rambuLayer)) mapUtama.removeLayer(rambuLayer);
            }
        }
        mapUtama.on('zoomend', toggleRambuLayer);
        toggleRambuLayer();

        @foreach ($lokasis as $l)
            @if ($l->latitude && $l->longitude)
                L.marker([{{ $l->latitude }}, {{ $l->longitude }}])
                    .addTo(mapUtama)
                    .bindPopup('<strong>' + @json($l->nama_jukir) + '</strong><br><small>' + @json($l->nama_lokasi ?? '-') + '</small>');
            @endif
        @endforeach

        @foreach ($zonas as $z)
            @if (!empty($z->koordinat) && count($z->koordinat) >= 2)
                L.polyline({!! json_encode($z->koordinat) !!}, {
                        color: '{{ $z->status === 'boleh' ? '#0d6efd' : '#dc3545' }}',
                        weight: 8,
                        opacity: 0.7
                    }).addTo(mapUtama)
                    .bindPopup('<strong>' + @json($z->nama ?? 'Zona') + '</strong><br>' + @json($z->status === 'boleh' ? '✅ Boleh Parkir' : '🚫 Dilarang Parkir'));
            @endif
        @endforeach

        // ── Validasi koordinat ─────────────────────────────────────
        function isValidLat(v) {
            const n = parseFloat(v);
            return !isNaN(n) && isFinite(n) && n >= -90 && n <= 90;
        }

        function isValidLng(v) {
            const n = parseFloat(v);
            return !isNaN(n) && isFinite(n) && n >= -180 && n <= 180;
        }

        function validateKoordinat(latId, lngId, latErrId, lngErrId) {
            const latEl = document.getElementById(latId);
            const lngEl = document.getElementById(lngId);
            const latErr = document.getElementById(latErrId);
            const lngErr = document.getElementById(lngErrId);
            let ok = true;

            if (!latEl.value.trim() || !isValidLat(latEl.value)) {
                latEl.classList.add('is-invalid');
                latErr.textContent = latEl.value.trim() ?
                    'Latitude harus antara -90 sampai 90.' :
                    'Latitude wajib diisi (klik peta atau ketik manual).';
                ok = false;
            } else {
                latEl.classList.remove('is-invalid');
                latEl.classList.add('is-valid');
                latErr.textContent = '';
            }

            if (!lngEl.value.trim() || !isValidLng(lngEl.value)) {
                lngEl.classList.add('is-invalid');
                lngErr.textContent = lngEl.value.trim() ?
                    'Longitude harus antara -180 sampai 180.' :
                    'Longitude wajib diisi (klik peta atau ketik manual).';
                ok = false;
            } else {
                lngEl.classList.remove('is-invalid');
                lngEl.classList.add('is-valid');
                lngErr.textContent = '';
            }

            return ok;
        }

        function clearValidasiKoordinat(latId, lngId, latErrId, lngErrId) {
            [latId, lngId].forEach(id => {
                document.getElementById(id).classList.remove('is-invalid', 'is-valid');
            });
            document.getElementById(latErrId).textContent = '';
            document.getElementById(lngErrId).textContent = '';
        }

        // Helper inisialisasi peta modal
        function initModalMap(mapId, latId, lngId, defaultLat, defaultLng, jenis) {
            const m = L.map(mapId).setView([defaultLat, defaultLng], 16);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap'
            }).addTo(m);

            let marker = L.marker([defaultLat, defaultLng], {
                icon: rambuIcon(jenis)
            }).addTo(m);

            // Helper internal: isi input + pindah marker (m ada di closure)
            function setKoordinat(lat, lng) {
                document.getElementById(latId).value = lat;
                document.getElementById(lngId).value = lng;
                document.getElementById(latId).classList.remove('is-invalid', 'is-valid');
                document.getElementById(lngId).classList.remove('is-invalid', 'is-valid');
                marker.setLatLng([lat, lng]);
                if (!marker._map) marker.addTo(m);
            }

            // Klik peta → isi input + pindah marker
            m.on('click', function(e) {
                setKoordinat(e.latlng.lat.toFixed(7), e.latlng.lng.toFixed(7));
            });

            // Input manual → pindah marker saat Enter / blur
            const latEl = document.getElementById(latId);
            const lngEl = document.getElementById(lngId);

            function applyManual() {
                const latVal = latEl.value.trim();
                const lngVal = lngEl.value.trim();
                if (isValidLat(latVal) && isValidLng(lngVal)) {
                    setKoordinat(parseFloat(latVal).toFixed(7), parseFloat(lngVal).toFixed(7));
                    m.setView([parseFloat(latVal), parseFloat(lngVal)], m.getZoom());
                }
            }

            [latEl, lngEl].forEach(el => {
                el.addEventListener('keydown', ev => {
                    if (ev.key === 'Enter') {
                        ev.preventDefault();
                        applyManual();
                    }
                });
                el.addEventListener('blur', applyManual);
            });

            return {
                map: m,
                marker
            };
        }

        // Preview gambar saat select berubah
        function previewRambu(prefix) {
            const jenis = document.getElementById(`${prefix}_jenis_rambu`).value;
            document.getElementById(`${prefix}_preview`).src = `${assetBase}/${jenis}.png`;
            const m = prefix === 'tambah' ? mapTambah : mapEdit;
            if (m) m.marker.setIcon(rambuIcon(jenis));
        }

        // Modal Tambah
        let mapTambah = null;

        document.getElementById('modalTambah').addEventListener('shown.bs.modal', function() {
            if (mapTambah) {
                mapTambah.map.invalidateSize();
                return;
            }
            const jenis = document.getElementById('tambah_jenis_rambu').value;
            mapTambah = initModalMap('mapTambah', 'tambah_lat', 'tambah_lng', -7.7543, 113.2159, jenis);
            mapTambah.marker.remove();
        });

        // Validasi sebelum submit form Tambah
        document.getElementById('formTambah').addEventListener('submit', function(e) {
            if (!validateKoordinat('tambah_lat', 'tambah_lng', 'tambah_lat_err', 'tambah_lng_err')) {
                e.preventDefault();
                e.stopPropagation();
            }
        });

        document.getElementById('modalTambah').addEventListener('hidden.bs.modal', function() {
            document.getElementById('formTambah').reset();
            document.getElementById('tambah_preview').src = `${assetBase}/parkir.png`;
            clearValidasiKoordinat('tambah_lat', 'tambah_lng', 'tambah_lat_err', 'tambah_lng_err');
            if (mapTambah) mapTambah.marker.remove();
        });

        // Modal Edit - isi semua field saat show
        document.getElementById('modalEdit').addEventListener('show.bs.modal', function(e) {
            const btn = e.relatedTarget;
            const fields = [
                'keterangan', 'kode_inventori', 'kode_rambu', 'kode_kecamatan',
                'status_jalan', 'lokasi', 'tahun_anggaran', 'tindak_lanjut',
            ];

            document.getElementById('formEdit').action = `/rambu-lokasi/${btn.dataset.id}`;

            // Isi input text biasa
            fields.forEach(f => {
                const el = document.getElementById(`edit_${f}`);
                if (el) el.value = btn.dataset[toCamel(f)] ?? '';
            });

            // Isi select
            document.getElementById('edit_jenis_rambu').value = btn.dataset.jenisRambu;
            document.getElementById('edit_kondisi_rambu').value = btn.dataset.kondisiRambu ?? '';
            document.getElementById('edit_status_rambu').value = btn.dataset.statusRambu ?? '';

            // Koordinat
            document.getElementById('edit_lat').value = btn.dataset.lat;
            document.getElementById('edit_lng').value = btn.dataset.lng;

            // Preview gambar
            document.getElementById('edit_preview').src = `${assetBase}/${btn.dataset.jenisRambu}.png`;

            // Bersihkan state validasi lama
            clearValidasiKoordinat('edit_lat', 'edit_lng', 'edit_lat_err', 'edit_lng_err');

            // Simpan ke dataset modal buat shown.bs.modal
            this.dataset.lat = btn.dataset.lat;
            this.dataset.lng = btn.dataset.lng;
            this.dataset.jenis = btn.dataset.jenisRambu;
        });

        document.getElementById('modalEdit').addEventListener('shown.bs.modal', function() {
            const lat = parseFloat(this.dataset.lat);
            const lng = parseFloat(this.dataset.lng);
            const jenis = this.dataset.jenis;

            if (!mapEdit) {
                mapEdit = initModalMap('mapEdit', 'edit_lat', 'edit_lng', lat, lng, jenis);
            } else {
                mapEdit.map.invalidateSize();
                mapEdit.map.setView([lat, lng], 16);
                mapEdit.marker.setLatLng([lat, lng]);
                mapEdit.marker.setIcon(rambuIcon(jenis));
                document.getElementById('edit_lat').value = lat;
                document.getElementById('edit_lng').value = lng;
            }
        });

        let mapEdit = null;

        // Validasi sebelum submit form Edit
        document.getElementById('formEdit').addEventListener('submit', function(e) {
            if (!validateKoordinat('edit_lat', 'edit_lng', 'edit_lat_err', 'edit_lng_err')) {
                e.preventDefault();
                e.stopPropagation();
            }
        });

        // Helper: snake_case → camelCase untuk dataset
        function toCamel(str) {
            return str.replace(/_([a-z])/g, (_, c) => c.toUpperCase());
        }
    </script>
@endpush
