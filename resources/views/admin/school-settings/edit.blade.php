@extends('layouts.admin')

@section('title', 'Profil Sekolah')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1 class="m-0">Profil Instansi & Pejabat Penandatangan</h1>
    </div>
@stop

@section('content')
    @include('admin.partials.alerts')

    <div class="card card-primary card-outline">
        <form action="{{ route('admin.school-settings.update') }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-8">
                        <label for="name" class="form-label fw-semibold">Nama Sekolah <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror"
                               value="{{ old('name', $setting->name) }}" required placeholder="Contoh: SMP Negeri 1 Nusantara">
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    @php
                        $selectedPreset = old('level_preset', $isCustomLevel ? $customOptionValue : $currentLevel);
                        $customLevelValue = old('custom_level', $isCustomLevel ? $currentLevel : '');
                        $showCustomInput = $selectedPreset === $customOptionValue;
                    @endphp

                    <div class="col-md-4">
                        <label for="level_preset" class="form-label fw-semibold">Jenjang Pendidikan <span class="text-danger">*</span></label>
                        <select name="level_preset" id="level_preset" class="form-select @error('level') is-invalid @enderror @error('level_preset') is-invalid @enderror" required>
                            @foreach ($groupedLevels as $groupLabel => $levels)
                                <optgroup label="{{ $groupLabel }}">
                                    @foreach ($levels as $level)
                                        <option value="{{ $level->value }}" @selected($selectedPreset === $level->value)>
                                            {{ $level->label() }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                            <optgroup label="Kustom / Lainnya">
                                <option value="{{ $customOptionValue }}" @selected($showCustomInput)>
                                    Lainnya (Isi Sendiri / Custom)
                                </option>
                            </optgroup>
                        </select>
                        @error('level')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-12 {{ $showCustomInput ? '' : 'd-none' }}" id="customLevelWrapper">
                        <label for="custom_level" class="form-label fw-semibold">
                            Nama Jenjang Pendidikan Kustom <span class="text-danger">*</span>
                        </label>
                        <input type="text"
                               name="custom_level"
                               id="custom_level"
                               maxlength="50"
                               class="form-control @error('custom_level') is-invalid @enderror"
                               value="{{ $customLevelValue }}"
                               placeholder="Contoh: SMP IT, SMA Boarding, MTs Terpadu, Organisasi / Komunitas"
                               {{ $showCustomInput ? 'required' : '' }}>
                        <div class="form-text">Maksimal 50 karakter. Akan disimpan sebagai jenjang resmi instansi Anda.</div>
                        @error('custom_level')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12">
                        <label for="address" class="form-label fw-semibold">Alamat Sekolah</label>
                        <textarea name="address" id="address" rows="2" class="form-control @error('address') is-invalid @enderror"
                                  placeholder="Alamat lengkap untuk kop surat Berita Acara">{{ old('address', $setting->address) }}</textarea>
                        @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label for="logo" class="form-label fw-semibold">Logo Resmi Sekolah (PNG/JPG, Maks 2MB)</label>
                        <input type="file" name="logo" id="logo" class="form-control @error('logo') is-invalid @enderror" accept=".jpg,.jpeg,.png">
                        <div class="form-text">
                            Otomatis terintegrasi ke <strong>ikon tab browser (favicon)</strong> di semua halaman, halaman <strong>Login Admin/Panitia</strong>, sidebar panel, Bilik Suara, Kartu Pemilih PDF, &amp; Kop Berita Acara.
                        </div>
                        @error('logo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6 d-flex align-items-center">
                        <div class="d-flex align-items-center gap-3 mt-3 mt-md-0">
                            <img id="logoPreview"
                                 src="{{ $setting->logoUrl() ?? '' }}"
                                 alt="Logo Sekolah"
                                 class="img-thumbnail {{ $setting->hasLogo() ? '' : 'd-none' }}"
                                 style="max-height: 76px; max-width: 76px; object-fit: contain;">
                            <span id="logoPreviewText" class="text-muted small">
                                {{ $setting->hasLogo() ? 'Logo aktif saat ini (otomatis memperbarui favicon & seluruh branding).' : 'Belum ada logo yang diunggah.' }}
                            </span>
                        </div>
                    </div>
                </div>

                <hr class="my-4">
                <h5 class="mb-3 text-primary"><i class="bi bi-pen me-1"></i> Pejabat Penandatangan Berita Acara</h5>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="principal_name" class="form-label fw-semibold">Nama Kepala Sekolah <span class="text-danger">*</span></label>
                        <input type="text" name="principal_name" id="principal_name" class="form-control @error('principal_name') is-invalid @enderror"
                               value="{{ old('principal_name', $setting->principal_name) }}" required>
                        @error('principal_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label for="principal_nip" class="form-label fw-semibold">NIP Kepala Sekolah</label>
                        <input type="text" name="principal_nip" id="principal_nip" class="form-control @error('principal_nip') is-invalid @enderror"
                               value="{{ old('principal_nip', $setting->principal_nip) }}" placeholder="Opsional">
                        @error('principal_nip')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label for="advisor_name" class="form-label fw-semibold">Nama Pembina OSIS <span class="text-danger">*</span></label>
                        <input type="text" name="advisor_name" id="advisor_name" class="form-control @error('advisor_name') is-invalid @enderror"
                               value="{{ old('advisor_name', $setting->advisor_name) }}" required>
                        @error('advisor_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label for="advisor_nip" class="form-label fw-semibold">NIP Pembina OSIS</label>
                        <input type="text" name="advisor_nip" id="advisor_nip" class="form-control @error('advisor_nip') is-invalid @enderror"
                               value="{{ old('advisor_nip', $setting->advisor_nip) }}" placeholder="Opsional">
                        @error('advisor_nip')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label for="committee_chair_name" class="form-label fw-semibold">Nama Ketua Panitia Pemilihan</label>
                        <input type="text" name="committee_chair_name" id="committee_chair_name" class="form-control @error('committee_chair_name') is-invalid @enderror"
                               value="{{ old('committee_chair_name', $setting->committee_chair_name) }}" placeholder="Nama Ketua Panitia untuk Berita Acara">
                        @error('committee_chair_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-check mt-2">
                            <input class="form-check-input" type="checkbox" value="1" id="sync_committee_chair" name="sync_committee_chair" checked>
                            <label class="form-check-label small text-muted" for="sync_committee_chair">
                                Terapkan nama Ketua Panitia ini ke seluruh periode pemilihan (Berita Acara)
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card-footer d-flex justify-content-end">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save me-1"></i> Simpan Profil Sekolah
                </button>
            </div>
        </form>
    </div>
@stop

@section('js')
    <script>
        const levelPresetSelect = document.getElementById('level_preset');
        const customLevelWrapper = document.getElementById('customLevelWrapper');
        const customLevelInput = document.getElementById('custom_level');
        const customOptionValue = @json($customOptionValue);

        if (levelPresetSelect && customLevelWrapper && customLevelInput) {
            const syncCustomLevelField = function (shouldFocus) {
                const isCustom = levelPresetSelect.value === customOptionValue;
                customLevelWrapper.classList.toggle('d-none', !isCustom);
                customLevelInput.required = isCustom;
                if (isCustom && shouldFocus) {
                    customLevelInput.focus();
                }
            };

            levelPresetSelect.addEventListener('change', function () {
                syncCustomLevelField(true);
            });

            syncCustomLevelField(false);
        }

        const logoInput = document.getElementById('logo');
        const logoPreview = document.getElementById('logoPreview');
        const logoPreviewText = document.getElementById('logoPreviewText');

        if (logoInput && logoPreview) {
            logoInput.addEventListener('change', function (event) {
                const file = event.target.files && event.target.files[0];
                if (!file) {
                    return;
                }
                const reader = new FileReader();
                reader.onload = function (e) {
                    logoPreview.src = e.target.result;
                    logoPreview.classList.remove('d-none');
                    if (logoPreviewText) {
                        logoPreviewText.textContent = 'Pratinjau logo baru. Klik "Simpan Profil Sekolah" untuk menerapkan ke seluruh halaman & tab browser.';
                    }
                };
                reader.readAsDataURL(file);
            });
        }
    </script>
@stop
