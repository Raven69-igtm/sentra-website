{{-- Lonceng notifikasi terpadu panel Admin PPA & Admin Dinsos (Livewire, polling 10 detik). --}}
<li class="nav-item dropdown notification_dropdown {{ $open ? 'show' : '' }}" wire:poll.10s wire:click.outside="close"
    x-on:notif-terima.window="window.Swal && Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: $event.detail.message, showConfirmButton: false, timer: 2500, timerProgressBar: true })">
    <a class="topbar-icon-btn" href="#" role="button" wire:click.prevent="toggle"
        aria-expanded="{{ $open ? 'true' : 'false' }}" title="Notifikasi">
        <i class="fa-regular fa-bell"></i>
        @if ($count > 0)
            <span id="notification-badge" class="topbar-notif-badge">{{ $count > 99 ? '99+' : $count }}</span>
        @endif
    </a>

    <div class="dropdown-menu dropdown-menu-right {{ $open ? 'show' : '' }}">
        <div class="notif-head">
            <strong>Notifikasi</strong>
            @if ($count > 0)
                <span id="notification-count-header" class="badge notif-count-badge">{{ $count }} baru</span>
            @endif
        </div>

        <div id="notification-list" class="notification-list">
            @forelse ($notifikasi as $notif)
                @php
                    $isPesan = stripos((string) $notif->judul, 'Pesan Baru') !== false;
                    $canAccept = ! empty($canAcceptMap[$notif->id_notif]);
                    $canVerify = ! empty($canVerifyMap[$notif->id_notif]);
                @endphp
                <div class="notif-item" wire:key="notif-{{ $notif->id_notif }}">
                    <span class="notif-item-icon">
                        <i class="fa-solid {{ $isPesan ? 'fa-comment-dots' : 'fa-file-circle-plus' }}" aria-hidden="true"></i>
                    </span>
                    <div class="notif-item-body">
                        <button type="button" class="notif-item-link" wire:click="lihatDetail({{ $notif->id_notif }})">
                            <span class="notif-item-title">{{ $notif->judul }}</span>
                            <span class="notif-item-msg">{{ $notif->pesan }}</span>
                        </button>
                        <div class="notif-item-meta">
                            <span class="notif-item-time">
                                {{ $notif->created_at ? $notif->created_at->locale('id')->diffForHumans() : '' }}
                            </span>
                            <div class="notif-item-actions">
                                @if ($variant === 'ppa' && $canAccept)
                                    <button type="button" class="btn btn-sm btn-hijau notif-btn-sm"
                                        wire:click="terimaLaporan({{ $notif->id_notif }})" wire:loading.attr="disabled">
                                        Terima
                                    </button>
                                @elseif ($variant === 'dinsos' && $canVerify)
                                    <button type="button" class="btn btn-sm btn-hijau notif-btn-sm"
                                        wire:click="verifikasiLaporan({{ $notif->id_notif }})" wire:loading.attr="disabled">
                                        Verifikasi
                                    </button>
                                @endif
                                <button type="button" class="btn btn-sm notif-btn-detail notif-btn-sm"
                                    wire:click="lihatDetail({{ $notif->id_notif }})" wire:loading.attr="disabled">
                                    Detail
                                </button>
                                <button type="button" class="btn btn-sm notif-btn-check notif-btn-sm"
                                    wire:click="tandaiDibaca({{ $notif->id_notif }})" wire:loading.attr="disabled"
                                    title="Tandai sudah dibaca" aria-label="Tandai sudah dibaca">
                                    <i class="fa-solid fa-check" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="notif-empty">Tidak ada notifikasi baru</div>
            @endforelse
        </div>

        <div id="notification-footer" class="notif-foot">
            <a href="#" wire:click.prevent="openAll">Lihat semua notifikasi</a>
        </div>
    </div>

    {{-- Modal dipindah ke <body> agar tidak terpotong stacking context navbar, dibungkus tema instansi. --}}
    @teleport('body')
        <div class="instansi-notif-modal {{ $variant === 'dinsos' ? 'is-dinsos' : 'is-ppa' }}">
            {{-- MODAL 1: DAFTAR NOTIFIKASI --}}
            <div class="modal fade {{ $showAll ? 'show' : '' }}" id="allNotificationsModal" tabindex="-1" role="dialog"
                aria-labelledby="notificationModalLabel" aria-hidden="{{ $showAll ? 'false' : 'true' }}"
                @if ($showAll) style="display: block;" @endif>
                <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable" role="document">
                    <div class="modal-content">
                        <div class="modal-header notif-modal-header">
                            <h5 class="modal-title" id="notificationModalLabel">
                                <i class="fa-regular fa-bell me-2" aria-hidden="true"></i>Daftar Notifikasi
                            </h5>
                            <button type="button" class="close notif-modal-close" wire:click="closeAll" aria-label="Tutup">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>

                        <div class="notif-modal-toolbar">
                            <div class="notif-tabs" role="tablist">
                                <button type="button"
                                    class="notif-tab {{ $filter === 'unread' ? 'is-active' : '' }}"
                                    wire:click="setFilter('unread')">
                                    Belum Dibaca
                                    @if ($count > 0)
                                        <span class="notif-tab-count">{{ $count }}</span>
                                    @endif
                                </button>
                                <button type="button"
                                    class="notif-tab {{ $filter === 'all' ? 'is-active' : '' }}"
                                    wire:click="setFilter('all')">
                                    Semua
                                </button>
                            </div>

                            @if ($count > 0)
                                <button type="button" class="btn btn-sm notif-btn-outline"
                                    wire:click="tandaiSemuaDibaca" wire:loading.attr="disabled">
                                    <i class="fa-solid fa-check-double me-1" aria-hidden="true"></i>Tandai Semua Dibaca
                                </button>
                            @endif
                        </div>

                        <div class="modal-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover mb-0 notif-table">
                                    <thead>
                                        <tr>
                                            <th style="width: 48px;">No</th>
                                            <th>Judul</th>
                                            <th>Pesan</th>
                                            <th style="width: 130px;">Waktu</th>
                                            <th class="text-end" style="width: 150px;">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody id="notification-table-body">
                                        @forelse ($semua as $index => $notif)
                                            @php
                                                $canAcceptRow = ! empty($canAcceptMap[$notif->id_notif]);
                                                $canVerifyRow = ! empty($canVerifyMap[$notif->id_notif]);
                                                $isUnread = $notif->status !== 'dibaca';
                                            @endphp
                                            <tr class="{{ $isUnread ? 'notif-row-unread' : '' }}" wire:key="notif-all-{{ $notif->id_notif }}">
                                                <td class="text-muted">{{ $index + 1 }}</td>
                                                <td>
                                                    <div class="fw-semibold text-dark">{{ $notif->judul }}</div>
                                                    @if ($isUnread)
                                                        <span class="notif-status-pill is-unread">Baru</span>
                                                    @else
                                                        <span class="notif-status-pill is-read">Dibaca</span>
                                                    @endif
                                                </td>
                                                <td class="text-muted">{{ \Illuminate\Support\Str::limit($notif->pesan, 95) }}</td>
                                                <td class="text-muted" style="white-space: nowrap;">
                                                    {{ $notif->created_at ? $notif->created_at->locale('id')->translatedFormat('d M Y, H:i') : '-' }}
                                                </td>
                                                <td class="text-end" style="white-space: nowrap;">
                                                    <div class="notif-row-actions">
                                                        @if ($variant === 'ppa' && $canAcceptRow)
                                                            <button type="button" class="btn btn-sm btn-hijau notif-btn-sm"
                                                                wire:click="terimaLaporan({{ $notif->id_notif }})"
                                                                wire:loading.attr="disabled">
                                                                Terima
                                                            </button>
                                                        @elseif ($variant === 'dinsos' && $canVerifyRow)
                                                            <button type="button" class="btn btn-sm btn-hijau notif-btn-sm"
                                                                wire:click="verifikasiLaporan({{ $notif->id_notif }})"
                                                                wire:loading.attr="disabled">
                                                                Verifikasi
                                                            </button>
                                                        @endif
                                                        <button type="button" class="btn btn-sm notif-btn-detail notif-btn-sm"
                                                            wire:click="lihatDetail({{ $notif->id_notif }})"
                                                            wire:loading.attr="disabled">
                                                            Detail
                                                        </button>
                                                        @if ($isUnread)
                                                            <button type="button" class="btn btn-sm notif-btn-check notif-btn-sm"
                                                                wire:click="tandaiDibaca({{ $notif->id_notif }})"
                                                                wire:loading.attr="disabled"
                                                                title="Tandai sudah dibaca" aria-label="Tandai sudah dibaca">
                                                                <i class="fa-solid fa-check" aria-hidden="true"></i>
                                                            </button>
                                                        @endif
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="5" class="text-center text-muted py-4">
                                                    {{ $filter === 'unread' ? 'Tidak ada notifikasi yang belum dibaca.' : 'Belum ada riwayat notifikasi.' }}
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="modal-footer">
                            <button type="button" class="btn btn-light btn-sm" wire:click="closeAll">Tutup</button>
                        </div>
                    </div>
                </div>
            </div>

            @if ($showAll)
                <div class="modal-backdrop fade show" wire:click="closeAll"></div>
            @endif

            {{-- MODAL 2: DETAIL NOTIFIKASI --}}
            @if ($detail)
                <div class="modal fade show" id="detailNotificationModal" tabindex="-1" role="dialog"
                    aria-labelledby="detailNotificationModalLabel" aria-hidden="false"
                    style="display: block; z-index: 1065;">
                    <div class="modal-dialog modal-dialog-centered" role="document">
                        <div class="modal-content">
                            <div class="modal-header notif-modal-header">
                                <h5 class="modal-title" id="detailNotificationModalLabel">
                                    <i class="fa-solid {{ $detail['is_pesan'] ? 'fa-comment-dots' : 'fa-circle-info' }} notif-modal-icon" aria-hidden="true"></i>
                                    <span>Detail Notifikasi</span>
                                </h5>
                                <button type="button" class="close notif-modal-close" wire:click="tutupDetail" aria-label="Tutup">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                            </div>

                            <div class="modal-body notif-detail-body">
                                <div class="notif-detail-meta">
                                    <div class="notif-detail-badges">
                                        <span class="notif-kind-badge">{{ $detail['jenis'] }}</span>
                                        <span class="notif-status-pill {{ $detail['is_unread'] ? 'is-unread' : 'is-read' }}">{{ $detail['status_baca'] }}</span>
                                    </div>
                                    <span class="notif-detail-time">
                                        <i class="fa-regular fa-clock" aria-hidden="true"></i>
                                        <span>{{ $detail['waktu_lengkap'] }}</span>
                                        @if ($detail['waktu_relatif'])
                                            <span class="notif-detail-rel">({{ $detail['waktu_relatif'] }})</span>
                                        @endif
                                    </span>
                                </div>

                                <h6 class="notif-detail-title">{{ $detail['judul'] }}</h6>
                                <div class="notif-detail-message">{{ $detail['pesan'] }}</div>

                                @if ($detail['laporan'])
                                    <div class="notif-report-card">
                                        <div class="notif-report-card-head">
                                            <i class="fa-regular fa-file-lines" aria-hidden="true"></i>
                                            <span>Ringkasan Laporan Terkait</span>
                                        </div>
                                        <div class="notif-report-grid">
                                            <div>
                                                <span class="notif-report-label">ID Laporan</span>
                                                <strong class="notif-report-val notif-mono">{{ $detail['laporan']['id_laporan'] }}</strong>
                                            </div>
                                            <div>
                                                <span class="notif-report-label">Status Saat Ini</span>
                                                <strong class="notif-report-val">{{ $detail['laporan']['status_label'] }}</strong>
                                            </div>
                                            <div>
                                                <span class="notif-report-label">{{ $detail['laporan']['kategori_label'] }}</span>
                                                <strong class="notif-report-val">{{ $detail['laporan']['kategori_value'] }}</strong>
                                            </div>
                                            <div>
                                                <span class="notif-report-label">Pelapor</span>
                                                <strong class="notif-report-val">{{ $detail['laporan']['pelapor'] }}</strong>
                                            </div>
                                            <div>
                                                <span class="notif-report-label">Tanggal Lapor</span>
                                                <strong class="notif-report-val">{{ $detail['laporan']['tanggal'] }}</strong>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            </div>

                            <div class="modal-footer notif-detail-footer">
                                <div class="notif-detail-footer-left">
                                    <button type="button" class="btn btn-sm notif-btn-outline" wire:click="tutupDetail">Tutup</button>
                                    @if ($detail['is_unread'])
                                        <button type="button" class="btn btn-sm notif-btn-outline notif-btn-action"
                                            wire:click="tandaiDibaca({{ $detail['id_notif'] }})"
                                            wire:loading.attr="disabled">
                                            <i class="fa-solid fa-check" aria-hidden="true"></i>
                                            <span>Tandai Dibaca</span>
                                        </button>
                                    @else
                                        <button type="button" class="btn btn-sm notif-btn-outline notif-btn-action"
                                            wire:click="tandaiBelumDibaca({{ $detail['id_notif'] }})"
                                            wire:loading.attr="disabled">
                                            <i class="fa-regular fa-envelope" aria-hidden="true"></i>
                                            <span>Tandai Belum Dibaca</span>
                                        </button>
                                    @endif
                                </div>
                                <div class="notif-detail-actions">
                                    @if ($variant === 'ppa' && $detail['can_accept'])
                                        <button type="button" class="btn btn-sm btn-hijau notif-btn-action"
                                            wire:click="terimaLaporan({{ $detail['id_notif'] }})"
                                            wire:loading.attr="disabled">
                                            <i class="fa-solid fa-check" aria-hidden="true"></i>
                                            <span>Terima Laporan</span>
                                        </button>
                                    @elseif ($variant === 'dinsos' && $detail['can_verify'])
                                        <button type="button" class="btn btn-sm btn-hijau notif-btn-action"
                                            wire:click="verifikasiLaporan({{ $detail['id_notif'] }})"
                                            wire:loading.attr="disabled">
                                            <i class="fa-solid fa-check-double" aria-hidden="true"></i>
                                            <span>Verifikasi Laporan</span>
                                        </button>
                                    @endif
                                    @if ($detail['target_url'])
                                        <a href="{{ $detail['target_url'] }}" wire:navigate class="btn btn-sm notif-btn-primary notif-btn-action">
                                            <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i>
                                            <span>{{ $detail['target_label'] }}</span>
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-backdrop fade show" style="z-index: 1060;" wire:click="tutupDetail"></div>
            @endif
        </div>
    @endteleport
</li>
