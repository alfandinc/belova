// The page's CSRF token (this file is cached by the browser, so the token is not baked in)
function rjCsrf() { return $('meta[name="csrf-token"]').attr('content') || ''; }

// Shared look for the list modals (Lab, Rujuk, Batal, Notifikasi, Merchandise): same empty state,
// Indonesian status badges, readable dates and dokter names without titles (like the Referral column)
var rjModal = {
    esc: function (v) {
        if (!v && v !== 0) return '';
        return String(v).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;');
    },
    empty: function (icon, text) {
        return '<div class="rj-modal-empty"><i class="' + icon + '"></i><div>' + rjModal.esc(text) + '</div></div>';
    },
    error: function (text) {
        return '<div class="rj-modal-empty text-danger"><i class="fas fa-exclamation-circle"></i><div>' + rjModal.esc(text) + '</div></div>';
    },
    loading: function () {
        return '<div class="rj-modal-empty"><span class="spinner-border spinner-border-sm text-primary"></span><div>Memuat data...</div></div>';
    },
    // Server dates come as 'YYYY-MM-DD HH:mm(:ss)' or 'DD/MM/YYYY HH:mm'
    parse: function (v) {
        if (/T.*(Z|[+-]\d\d:?\d\d)$/.test(String(v))) return moment(String(v)); // ISO with zone (model JSON)
        return moment(String(v), ['YYYY-MM-DD HH:mm:ss', 'YYYY-MM-DD HH:mm', 'YYYY-MM-DDTHH:mm:ss', 'YYYY-MM-DD', 'DD/MM/YYYY HH:mm', 'DD/MM/YYYY']);
    },
    tanggal: function (v) {
        if (!v) return '-';
        var m = rjModal.parse(v);
        return m.isValid() ? m.format('D MMM YYYY') : rjModal.esc(v);
    },
    waktu: function (v) {
        if (!v) return '-';
        var m = rjModal.parse(v);
        return m.isValid() ? m.format('D MMM YYYY, HH:mm') : rjModal.esc(v);
    },
    jam: function (v) {
        if (!v) return '-';
        var m = rjModal.parse(v);
        return m.isValid() ? m.format('HH:mm') : rjModal.esc(v);
    },
    dokter: function (v) {
        var n = String(v || '').replace(/^\s*(dr\.?|drg\.?|prof\.?)\s+/i, '').split(',')[0].trim();
        return rjModal.esc(n || v || '-');
    },
    // Same modal used for different lists (Batal / Riwayat): swap accent, icon, title and sub
    identity: function (modalId, accent, icon, title, sub) {
        var $m = $('#' + modalId);
        $m.removeClass(function (i, c) { return (c.match(/(^|\s)rj-m-[a-z]+/g) || []).join(' '); }).addClass('rj-m rj-m-' + accent);
        $('#' + modalId + '-icon').html('<i class="' + icon + '"></i>');
        if (title !== null) $m.find('.modal-title').first().text(title);
        $('#' + modalId + '-sub').text(sub || '');
    },
    labStatus: function (s) {
        var map = {
            requested: ['Diminta', 'rj-st-wait'],
            processing: ['Diproses', 'rj-st-run'],
            processed: ['Diproses', 'rj-st-run'],
            completed: ['Selesai', 'rj-st-ok'],
            cancelled: ['Batal', 'rj-st-off']
        };
        var x = map[String(s || '').toLowerCase()] || [s || '-', 'rj-st-off'];
        return '<span class="rj-st ' + x[1] + '">' + rjModal.esc(x[0]) + '</span>';
    }
};

// Lab list: one block per request (pasien + time), tests below; Diproses/Selesai/Durasi only when any test has them
function rjLabDurasi(processedAt, completedAt) {
    if (!processedAt || !completedAt) return '';
    var p = rjModal.parse(processedAt), c = rjModal.parse(completedAt);
    if (!p.isValid() || !c.isValid() || c.isBefore(p)) return '';
    var sec = c.diff(p, 'seconds'), h = Math.floor(sec / 3600), m = Math.floor((sec % 3600) / 60);
    return h ? (h + ' j ' + m + ' m') : (m ? m + ' m' : (sec % 60) + ' d');
}
// Dokter's choice in Permintaan Lab: true = pasien waits and goes back to the dokter, false = telemedicine, null = not chosen
function rjLabDitunggu(ditunggu) {
    if (ditunggu === null || ditunggu === undefined) return '';
    return '<div class="mt-1"><span class="rj-st ' + (ditunggu ? 'rj-st-wait' : 'rj-st-off') + '" title="'
        + (ditunggu ? 'Pasien menunggu, lalu kembali ke dokter' : 'Konsultasi hasil lewat telemedicine') + '">'
        + '<i class="fas ' + (ditunggu ? 'fa-clock' : 'fa-mobile-alt') + ' mr-1"></i>' + (ditunggu ? 'Ditunggu' : 'Tidak ditunggu') + '</span></div>';
}
function rjRenderLabList(groups) {
    var showPasien = groups.some(function (g) { return g.pasien; });
    var showProses = groups.some(function (g) { return g.tests.some(function (t) { return t.processed_at || t.completed_at; }); });
    var html = '<div class="table-responsive"><table class="table table-sm rj-modal-table mb-0"><thead><tr>'
        + (showPasien ? '<th>Pasien</th>' : '') + '<th>Diminta</th><th>Pemeriksaan</th><th>Status</th>'
        + (showProses ? '<th>Diproses</th><th>Selesai</th><th>Durasi</th>' : '') + '</tr></thead><tbody>';
    groups.forEach(function (g) {
        var n = g.tests.length || 1;
        g.tests.forEach(function (t, i) {
            html += '<tr' + (i === 0 ? ' class="rj-group-start"' : '') + '>';
            if (i === 0) {
                if (showPasien) html += '<td rowspan="' + n + '" class="rj-strong">' + rjModal.esc(g.pasien || '-') + '</td>';
                html += '<td rowspan="' + n + '" class="text-nowrap">' + rjModal.waktu(g.diminta) + rjLabDitunggu(g.ditunggu) + '</td>';
            }
            html += '<td>' + rjModal.esc(t.name || '-') + '</td><td>' + rjModal.labStatus(t.status) + '</td>';
            if (showProses) {
                html += '<td class="text-nowrap">' + (t.processed_at ? rjModal.jam(t.processed_at) : '-') + '</td>'
                    + '<td class="text-nowrap">' + (t.completed_at ? rjModal.jam(t.completed_at) : '-') + '</td>'
                    + '<td class="text-nowrap">' + rjModal.esc(t.durasi || '-') + '</td>';
            }
            html += '</tr>';
        });
    });
    return html + '</tbody></table></div>';
}
$(document).ready(function () {
    function updateNotificationBadge(count) {
        var unreadCount = parseInt(count || 0, 10);
        var $badge = $('#notification-unread-badge');
        if (!$badge.length) {
            return;
        }

        if (unreadCount > 0) {
            $badge.text(unreadCount > 99 ? '99+' : unreadCount).show();
        } else {
            $badge.hide().text('0');
        }
    }

    function refreshNotificationBadge() {
        if (!$('#notification-unread-badge').length) {
            return;
        }

        $.get('{{ route("erm.rawatjalans.notification-unread-count") }}')
            .done(function (response) {
                updateNotificationBadge(response.unread_count || 0);
            });
    }

    // Popups of erm.partials.notif-queue report the unread count after OK
    window.belovaNotifBadge = updateNotificationBadge;

    refreshNotificationBadge();

    // Dokter: Send 'Perawat Buka Pintu' notification
    $('#btn-buka-pintu').click(function() {
        $.post('/erm/send-notif-perawat', {
            _token: rjCsrf(),
            klinik_id: $('#filter_klinik').val() || '',
            message: 'Mohon buka pintu untuk pasien.'
        }, function(res) {
            if (res.success) {
                Swal.fire('Terkirim!', 'Notifikasi "Buka Pintu" berhasil dikirim ke Perawat.', 'success');
            } else {
                Swal.fire('Gagal', 'Notifikasi gagal dikirim.', 'error');
            }
        }).fail(function() {
            Swal.fire('Gagal', 'Terjadi kesalahan saat mengirim notifikasi.', 'error');
        });
        // Set sound type for Perawat
        localStorage.setItem('notifSoundType', 'bell');
    });

    // Dokter: Send 'Panggil Perawat ke Ruang Dokter' notification
    $('#btn-panggil-perawat').click(function() {
        $.post('/erm/send-notif-perawat', {
            _token: rjCsrf(),
            klinik_id: $('#filter_klinik').val() || '',
            message: 'Mohon datang ke ruang dokter.'
        }, function(res) {
            if (res.success) {
                Swal.fire('Terkirim!', 'Notifikasi "Panggil Perawat" berhasil dikirim ke Perawat.', 'success');
            } else {
                Swal.fire('Gagal', 'Notifikasi gagal dikirim.', 'error');
            }
        }).fail(function() {
            Swal.fire('Gagal', 'Terjadi kesalahan saat mengirim notifikasi.', 'error');
        });
        // Set sound type for Perawat
        localStorage.setItem('notifSoundType', 'notif');
    });

    $(document).on('click', '.btn-notify-dokter-patient-enter', function() {
        var visitationId = $(this).data('visitation-id');
        var pasienNama = $(this).data('pasien-nama') || 'Pasien';
        var isResend = String($(this).data('resend') || '') === '1';

        if (!visitationId) {
            return;
        }

        // Confirm first so an accidental click doesn't notify the doctor (or record the wrong time)
        Swal.fire({
            title: isResend ? 'Kirim ulang notifikasi?' : 'Pasien masuk ruangan dokter?',
            text: isResend
                ? 'Waktu masuk ' + pasienNama + ' tidak berubah; dokter hanya diberi tahu lagi.'
                : 'Waktu masuk ' + pasienNama + ' dicatat sekarang dan dokter diberi tahu.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, kirim',
            cancelButtonText: 'Batal',
            reverseButtons: true,
            focusCancel: true
        }).then(function(result) {
            if (!(result.isConfirmed || result.value)) {
                return;
            }

            $.post('/erm/send-notif-dokter', {
                _token: rjCsrf(),
                visitation_id: visitationId
            }, function(res) {
                if (res.success) {
                    var dokterName = res.dokter_name || 'dokter tujuan';
                    Swal.fire('Terkirim!', 'Notifikasi pasien masuk untuk ' + pasienNama + ' berhasil dikirim ke dokter ' + dokterName + '.', 'success');
                    // Button turns into "Masuk HH.mm"
                    try { $('#rawatjalan-table').DataTable().ajax.reload(null, false); } catch (e) {}
                } else {
                    Swal.fire('Gagal', res.message || 'Notifikasi gagal dikirim.', 'error');
                }
            }).fail(function(xhr) {
                Swal.fire('Gagal', (xhr.responseJSON && xhr.responseJSON.message) || 'Terjadi kesalahan saat mengirim notifikasi.', 'error');
            });
        });
    });

    // Dokter/Perawat: Poll for notifications every 2 seconds
    @if (Auth::user()->hasAnyRole(['Perawat', 'Pendaftaran', 'Lab']) || !empty($isDokter))
    // Sound permission popup on page load
    window.soundEnabled = false;
    // Sound for incoming notifications: asks only when the browser still blocks it (erm.partials.notif-queue)
    $(function() { if (window.BelovaNotifQueue && BelovaNotifQueue.ensureSound) BelovaNotifQueue.ensureSound(); });

    if (window.__rawatjalanPerawatNotifTimer) {
        clearInterval(window.__rawatjalanPerawatNotifTimer);
    }

    // One poller per browser, shared with the global perawat notifier (public/js/belova-tab-leader.js):
    // the tab the user is looking at polls; other tabs stay idle.
    var rawatjalanNotifPollBusy = false;
    var runRawatjalanNotifPoll = window.BelovaTabLeader
        ? function(task) {
            if (window.__rawatjalanNotifPollStarted) return; // script evaluated twice: keep a single poller
            window.__rawatjalanNotifPollStarted = true;
            window.BelovaTabLeader.run('erm-get-notif', 2000, task);
        }
        : function(task) { window.__rawatjalanPerawatNotifTimer = setInterval(task, 2000); };

    runRawatjalanNotifPoll(function() {
        if (rawatjalanNotifPollBusy) return;
        rawatjalanNotifPollBusy = true;

        // Every unread notification of this login (max 15 minutes old) comes back until it is read;
        // erm.partials.notif-queue shows each once per browser, never over another popup
        $.get('/erm/get-notif', { queue: 1 }, function(data) {
            updateNotificationBadge(data.unread_count || 0);
            if (window.BelovaNotifQueue) {
                window.BelovaNotifQueue.push(data.items || [], window.BelovaNotifQueue.ermPopup);
            }
        }).always(function() {
            rawatjalanNotifPollBusy = false;
        });
    });
    @endif

    // Ensure Moment.js uses Indonesian locale and set default value to today for date inputs
    if (typeof moment !== 'undefined' && typeof moment.locale === 'function') {
        moment.locale('id');
    }
    var today = moment().format('YYYY-MM-DD');
    $('#filter_start_date').val(today);
    $('#filter_end_date').val(today);


    // If server provided a default dokter id (logged-in Dokter), set the select value
    // now; Select2 will be initialized immediately after so we trigger change after init.
    @if(isset($defaultDokterId) && $defaultDokterId)
        var __defaultDokterId = '{{ $defaultDokterId }}';
        $('#filter_dokter').val(__defaultDokterId);
    @endif

    $('.select2').not('#filter_klinik').select2({
        width: '100%' 
    });
    // Klinik filter shows each klinik's logo next to its name
    function rjKlinikOption(opt) {
        if (!opt.id) return opt.text;
        var logo = $(opt.element).attr('data-logo');
        var $o = $('<span class="rj-klinik-opt"></span>');
        if (logo) $o.append($('<img alt="">').attr('src', logo));
        return $o.append($('<span></span>').text(opt.text));
    }
    $('#filter_klinik').select2({ width: '100%', dropdownAutoWidth: true, templateResult: rjKlinikOption, templateSelection: rjKlinikOption });

    function escapeHtml(value) {
        return $('<div>').text(value == null ? '' : String(value)).html();
    }

    function renderQueueCalendar(response) {
        var weekdays = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
        var month = response && response.month ? response.month : {};
        var summary = response && response.summary ? response.summary : {};
        var days = Array.isArray(response && response.days) ? response.days : [];
        var startsOn = parseInt(month.starts_on || 1, 10);
        var html = '<div class="queue-calendar-grid">';

        function renderBreakdownItem(label, value) {
            var parsedValue = parseInt(value || 0, 10);

            if (parsedValue <= 0) {
                return '';
            }

            return '<small>' + escapeHtml(label) + ': ' + escapeHtml(parsedValue) + '</small>';
        }

        weekdays.forEach(function(label) {
            html += '<div class="queue-calendar-weekday">' + label + '</div>';
        });

        for (var blank = 1; blank < startsOn; blank++) {
            html += '<div class="queue-calendar-day is-empty" aria-hidden="true"></div>';
        }

        // Colour = how busy the day is (relative to the busiest day of the month), not past/future
        var maxCount = parseInt(summary.max_visits || 0, 10);
        days.forEach(function(day) {
            var count = parseInt(day.count || 0, 10);
            var level = count <= 0 || maxCount <= 0 ? 0 : Math.max(1, Math.ceil((count / maxCount) * 4));
            var classes = ['queue-calendar-day', 'qc-lvl-' + level];
            var breakdown = day && day.breakdown ? day.breakdown : {};
            var breakdownItems = [
                renderBreakdownItem('Konsul', breakdown.konsultasi),
                renderBreakdownItem('Produk', breakdown.produk),
                renderBreakdownItem('Lab', breakdown.lab),
                renderBreakdownItem('Event', breakdown.event),
                renderBreakdownItem('Marketplace', breakdown.marketplace),
                renderBreakdownItem('Reseller', breakdown.reseller),
                renderBreakdownItem('Slimming', breakdown.slimming),
                renderBreakdownItem('Vaksin', breakdown.vaksin),
                renderBreakdownItem('MCU', breakdown.mcu)
            ].join('');

            if (day.is_past) classes.push('is-past');
            if (day.is_today) classes.push('is-today');

            html += '<button type="button" class="' + classes.join(' ') + '" data-date="' + escapeHtml(day.date || '') + '" title="Lihat kunjungan tanggal ini">'
                + '<div class="queue-calendar-day-head">'
                + '<div><span class="queue-calendar-day-number">' + escapeHtml(day.day) + '</span>'
                + '<span class="queue-calendar-day-name">' + escapeHtml(day.weekday || '') + (day.is_today ? ' · Hari ini' : '') + '</span></div>'
                + '<div class="queue-calendar-visit-count">' + (count > 0 ? escapeHtml(count) : '–') + '</div>'
                + '</div>'
                + (breakdownItems ? '<div class="queue-calendar-day-breakdown">' + breakdownItems + '</div>' : '')
                + '</button>';
        });

        html += '</div>';

        $('#queue-calendar-month-label').text(month.label || 'Kalender Antrian');
        $('#queue-calendar-summary').text(
            (summary.total_visits || 0) + ' kunjungan · ' + (summary.active_days || 0) + ' hari terisi · puncak ' + (summary.max_visits || 0) + '/hari'
        );
        $('#queue-calendar-content').html(html);
    }

    function loadQueueCalendar() {
        var selectedDokterId = $('#queue-calendar-dokter-filter').val();
        var selectedMonth = $('#queue-calendar-month-filter').val() || moment().format('YYYY-MM');

        $('#queue-calendar-month-label').text('Bulan Ini');
        $('#queue-calendar-summary').text('Memuat data antrian...');
        $('#queue-calendar-content').html(rjModal.loading());

        $.get('{{ route("erm.rawatjalans.queueCalendar") }}', {
            month: selectedMonth,
            dokter_id: selectedDokterId,
            klinik_id: $('#filter_klinik').val()
        }).done(function(response) {
            renderQueueCalendar(response || {});
        }).fail(function(xhr) {
            $('#queue-calendar-summary').text('Gagal memuat data antrian.');
            $('#queue-calendar-content').html(rjModal.error('Tidak dapat memuat kalender antrian.'));
            console.error('Failed to load queue calendar', xhr);
        });
    }

    function notificationStatusBadge(isRead) {
        return isRead
            ? '<span class="rj-st rj-st-ok">Dibaca</span>'
            : '<span class="rj-st rj-st-wait">Belum dibaca</span>';
    }

    function renderNotificationHistory(response) {
        var rows = Array.isArray(response.data) ? response.data : [];
        var unreadCount = parseInt(response.unread_count || 0, 10);

        if (unreadCount > 0) {
            $('#btn-mark-all-notification-read').show();
        } else {
            $('#btn-mark-all-notification-read').hide();
        }

        if (!rows.length) {
            $('#notification-history-content').html(rjModal.empty('fas fa-bell-slash', 'Belum ada riwayat notifikasi.'));
            return;
        }

        var html = '<div class="table-responsive"><table class="table table-sm rj-modal-table mb-0">'
            + '<thead><tr><th>Waktu</th><th>Pengirim</th><th>Pesan</th><th>Status</th><th></th></tr></thead><tbody>';

        rows.forEach(function (item) {
            var statusHtml = notificationStatusBadge(item.is_read);
            if (item.is_read && item.read_at) {
                statusHtml += '<div class="rj-muted mt-1">' + rjModal.waktu(item.read_at) + '</div>';
            }

            var actionHtml = item.is_read
                ? ''
                : '<button type="button" class="btn btn-sm btn-outline-secondary text-nowrap btn-mark-notification-read" data-notification-id="' + escapeHtml(item.id) + '">Tandai Dibaca</button>';

            html += '<tr>'
                + '<td class="text-nowrap">' + rjModal.waktu(item.created_at) + '</td>'
                + '<td class="text-nowrap">' + rjModal.dokter(item.sender) + '</td>'
                + '<td>' + escapeHtml(item.message || '-') + '</td>'
                + '<td>' + statusHtml + '</td>'
                + '<td class="text-right">' + actionHtml + '</td>'
                + '</tr>';
        });

        html += '</tbody></table></div>';
        $('#notification-history-content').html(html);
        refreshNotificationBadge();
    }

    function loadNotificationHistory() {
        ensureRawatJalanCommonModalsLoaded().done(function () {
            $('#notification-history-content').html(rjModal.loading());
            $('#btn-mark-all-notification-read').hide();
            $('#modalNotificationHistory').modal('show');

            $.get('{{ route("erm.rawatjalans.notification-history") }}')
                .done(function (response) {
                    renderNotificationHistory(response);
                })
                .fail(function () {
                    $('#btn-mark-all-notification-read').hide();
                    $('#notification-history-content').html(rjModal.error('Gagal memuat riwayat notifikasi.'));
                });
        });
    }

    $(document).on('click', '#btn-notification-history', function () {
        loadNotificationHistory();
    });

    var merchandiseStockOutCatalog = null;
    var merchandiseCanGive = true;

    function applyMerchandiseGivePermission() {
        $('#tab-berikan-merchandise').closest('.nav-item').toggleClass('d-none', !merchandiseCanGive);
        if (!merchandiseCanGive) {
            $('#tab-riwayat-merchandise').tab('show');
        }
    }

    function resetMerchandiseStockOutForm() {
        $('#form-merchandise-stock-out')[0].reset();
        $('#merchandise-stock-out-item').val('').trigger('change');
        $('#merchandise-history-item').val('').trigger('change');
        $('#merchandise-stock-out-pasien').val(null).trigger('change');
        $('#merchandise-stock-out-pasien').prop('required', true);
        $('#merchandise-stock-out-reason').prop('required', false).val('');
        $('#merchandise-stock-out-qty').attr('max', '').val(1);
        $('#merchandise-stock-out-summary').text('Pilih item untuk melihat stok tersedia.');
        $('#merchandise-history-content').html('<div class="text-muted">Pilih merchandise untuk melihat riwayat.</div>');
        $('#merchandise-target-pasien').prop('checked', true);
        $('#tab-berikan-merchandise').tab('show');
        toggleMerchandiseStockOutTargetFields();
    }

    function toggleMerchandiseStockOutTargetFields() {
        var targetType = $('input[name="target_type"]:checked', '#form-merchandise-stock-out').val();
        var isPasien = targetType === 'pasien';

        $('#merchandise-pasien-field').toggleClass('d-none', !isPasien);
        $('#merchandise-reason-field').toggleClass('d-none', isPasien);
        $('#merchandise-stock-out-pasien').prop('required', isPasien);
        $('#merchandise-stock-out-reason').prop('required', !isPasien);
    }

    function renderMerchandiseStockOutSummary(item) {
        if (!item) {
            $('#merchandise-stock-out-summary').text('Pilih item untuk melihat stok tersedia.');
            $('#merchandise-stock-out-qty').attr('max', '');
            return;
        }

        var currentStock = parseInt(item.current_stock || 0, 10);

        $('#merchandise-stock-out-summary').text('Stok saat ini: ' + currentStock);
        $('#merchandise-stock-out-qty').attr('max', Math.max(currentStock, 1));
    }

    function getSelectedMerchandiseStockOutItem() {
        var selectedId = String($('#merchandise-stock-out-item').val() || '');
        if (!selectedId || !Array.isArray(merchandiseStockOutCatalog)) {
            return null;
        }

        return merchandiseStockOutCatalog.find(function (item) {
            return String(item.id) === selectedId;
        }) || null;
    }

    function populateMerchandiseStockOutItems(items) {
        var $select = $('#merchandise-stock-out-item');
        var $historySelect = $('#merchandise-history-item');
        var placeholder = '<option value="">Pilih merchandise</option>';

        function optionHtml(item) {
            var label = (item.kode ? item.kode + ' - ' : '') + (item.name || '-') + (item.is_active === false ? ' (nonaktif)' : '');
            return '<option value="' + escapeHtml(item.id) + '" data-image="' + escapeHtml(item.image_url || '').replace(/"/g, '&quot;') + '" data-klinik="' + escapeHtml(item.klinik_label || '').replace(/"/g, '&quot;') + '">' + escapeHtml(label) + '</option>';
        }

        // Inactive items cannot be given anymore, but their history stays readable
        var activeItems = (items || []).filter(function (item) { return item.is_active !== false; });

        $select.html(placeholder + activeItems.map(optionHtml).join('')).trigger('change');
        $historySelect.html(placeholder + (items || []).map(optionHtml).join('')).trigger('change');
    }

    function renderMerchandiseOption(option) {
        if (!option.id || !option.element) {
            return option.text;
        }

        var image = $(option.element).attr('data-image');
        var $wrap = $('<span class="d-inline-flex align-items-center"></span>');
        if (image) {
            $('<img>').attr({ src: image, alt: '' }).css({ width: '24px', height: '24px', objectFit: 'cover', borderRadius: '4px', marginRight: '8px' }).appendTo($wrap);
        }

        $wrap.append(document.createTextNode(option.text));
        var klinik = $(option.element).attr('data-klinik');
        if (klinik) {
            $('<span class="badge badge-light ml-2"></span>').text(klinik).appendTo($wrap);
        }

        return $wrap;
    }

    function renderMerchandiseHistoryRows(rows) {
        if (!rows || !rows.length) {
            $('#merchandise-history-content').html('<div class="text-muted">Belum ada riwayat merchandise untuk item ini.</div>');
            return;
        }

        var html = '<table class="table table-sm table-bordered mb-0">'
            + '<thead><tr><th>Tanggal</th><th>Tipe</th><th>Qty</th><th>Stok Saat Itu</th><th>Catatan</th><th>Oleh</th></tr></thead><tbody>';

        rows.forEach(function (row) {
            var typeText = String((row.type || '').toUpperCase() || '-');
            var typeClass = typeText === 'OUT' ? 'text-danger font-weight-bold' : (typeText === 'IN' ? 'text-success font-weight-bold' : '');
            html += '<tr>'
                + '<td>' + escapeHtml(row.tanggal || '-') + '</td>'
                + '<td class="' + typeClass + '">' + escapeHtml(typeText) + '</td>'
                + '<td>' + escapeHtml(row.qty || 0) + '</td>'
                + '<td>' + escapeHtml(row.current_stock || 0) + '</td>'
                + '<td>' + escapeHtml(row.notes || '-') + '</td>'
                + '<td>' + escapeHtml(row.user_name || '-') + '</td>'
                + '</tr>';
        });

        html += '</tbody></table>';
        $('#merchandise-history-content').html(html);
    }

    function loadMerchandiseHistory(merchandiseId) {
        if (!merchandiseId) {
            $('#merchandise-history-content').html('<div class="text-muted">Pilih merchandise untuk melihat riwayat.</div>');
            return;
        }

        $('#merchandise-history-content').html('<div class="text-center text-muted"><span class="spinner-border spinner-border-sm mr-2"></span>Memuat riwayat...</div>');
        $.get('{{ url("erm/merchandises") }}/' + merchandiseId + '/stock-history')
            .done(function (response) {
                renderMerchandiseHistoryRows(response && response.data ? response.data : []);
            })
            .fail(function () {
                $('#merchandise-history-content').html('<div class="text-danger">Gagal memuat riwayat merchandise.</div>');
            });
    }

    function loadMerchandiseStockOutCatalog() {
        return $.get('{{ route("erm.merchandises.catalog") }}', { include_inactive: 1 }).then(function (response) {
            merchandiseStockOutCatalog = response && response.data ? response.data : [];
            merchandiseCanGive = !response || response.can_give !== false;
            populateMerchandiseStockOutItems(merchandiseStockOutCatalog);
            return merchandiseStockOutCatalog;
        });
    }

    function initializeMerchandiseStockOutModal() {
        var $itemSelect = $('#merchandise-stock-out-item');
        var $historySelect = $('#merchandise-history-item');
        var $pasienSelect = $('#merchandise-stock-out-pasien');
        var $modal = $('#modalMerchandiseStockOut');

        if (!$itemSelect.hasClass('select2-hidden-accessible')) {
            $itemSelect.select2({
                width: '100%',
                dropdownParent: $modal,
                placeholder: 'Pilih merchandise',
                templateResult: renderMerchandiseOption,
                templateSelection: renderMerchandiseOption
            });
        }

        if (!$pasienSelect.hasClass('select2-hidden-accessible')) {
            $pasienSelect.select2({
                width: '100%',
                dropdownParent: $modal,
                placeholder: 'Cari nama pasien atau no. RM',
                ajax: {
                    url: '{{ route("erm.pasiens.select2") }}',
                    dataType: 'json',
                    delay: 250,
                    data: function (params) {
                        return { q: params.term || '' };
                    },
                    processResults: function (data) {
                        return data;
                    }
                },
                minimumInputLength: 1
            });
        }

        if (!$historySelect.hasClass('select2-hidden-accessible')) {
            $historySelect.select2({
                width: '100%',
                dropdownParent: $modal,
                placeholder: 'Pilih merchandise',
                templateResult: renderMerchandiseOption,
                templateSelection: renderMerchandiseOption
            });
        }
    }

    function openMerchandiseStockOutModal() {
        ensureRawatJalanCommonModalsLoaded().done(function () {
            initializeMerchandiseStockOutModal();
            resetMerchandiseStockOutForm();

            loadMerchandiseStockOutCatalog().done(function () {
                applyMerchandiseGivePermission();
                $('#modalMerchandiseStockOut').modal('show');
            }).fail(function (xhrOrError) {
                showMerchandiseLoadError('Tidak dapat memuat daftar merchandise.', xhrOrError);
            });
        }).fail(function (xhr) {
            showMerchandiseLoadError('Tidak dapat membuka form merchandise.', xhr);
        });
    }

    // Turns a failed request (jqXHR) or a JS error into "status + reason" for the error popup
    function describeMerchandiseRequestError(xhrOrError) {
        if (!xhrOrError) return 'Tidak ada detail error.';
        if (xhrOrError instanceof Error) return 'Error JavaScript: ' + xhrOrError.message;

        var xhr = xhrOrError;
        var status = xhr.status || 0;
        var json = xhr.responseJSON || null;
        var reason = json ? (json.message || json.error || '') : '';

        if (status === 0) return 'Tidak ada respon dari server (koneksi terputus atau timeout).';
        if (status === 401) reason = reason || 'Sesi login habis, silakan login ulang.';
        if (status === 403) reason = 'Role akun ini tidak diizinkan membuka data ini' + (reason ? ' (' + reason + ')' : '') + '.';
        if (status === 419) reason = 'Sesi kedaluwarsa, silakan refresh halaman.';
        if (!reason && xhr.responseText) {
            reason = String(xhr.responseText).replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim().slice(0, 200);
        }

        return 'HTTP ' + status + (xhr.statusText ? ' ' + xhr.statusText : '') + (reason ? ' — ' + reason : '');
    }

    function showMerchandiseLoadError(title, xhrOrError) {
        var detail = describeMerchandiseRequestError(xhrOrError);
        console.error('[Merchandise] ' + title, xhrOrError);
        Swal.fire({
            icon: 'error',
            title: 'Gagal',
            html: $('<div>').text(title).html() + '<div class="mt-2 small text-left text-danger" style="word-break:break-word;">' + $('<div>').text(detail).html() + '</div>'
        });
    }

    $(document).on('click', '#btn-merchandise-stock-out', function () {
        openMerchandiseStockOutModal();
    });

    $(document).on('change', 'input[name="target_type"]', function () {
        toggleMerchandiseStockOutTargetFields();
    });

    $(document).on('change', '#merchandise-stock-out-item', function () {
        renderMerchandiseStockOutSummary(getSelectedMerchandiseStockOutItem());
    });

    $(document).on('change', '#merchandise-history-item', function () {
        loadMerchandiseHistory($(this).val());
    });

    $(document).on('shown.bs.tab', '#tab-riwayat-merchandise', function () {
        var historyId = $('#merchandise-history-item').val() || $('#merchandise-stock-out-item').val();
        if (historyId && !$('#merchandise-history-item').val()) {
            $('#merchandise-history-item').val(historyId).trigger('change');
            return;
        }

        loadMerchandiseHistory(historyId);
    });

    $(document).on('submit', '#form-merchandise-stock-out', function (e) {
        e.preventDefault();

        var targetType = $('input[name="target_type"]:checked', this).val();
        var selectedItem = getSelectedMerchandiseStockOutItem();
        var quantity = parseInt($('#merchandise-stock-out-qty').val() || 0, 10);
        var notes = $('#merchandise-stock-out-notes').val();

        if (!selectedItem) {
            Swal.fire('Validasi', 'Pilih merchandise terlebih dahulu.', 'warning');
            return;
        }

        if (!quantity || quantity < 1) {
            Swal.fire('Validasi', 'Qty keluar harus lebih dari 0.', 'warning');
            return;
        }

        if (quantity > parseInt(selectedItem.current_stock || 0, 10)) {
            Swal.fire('Validasi', 'Qty keluar melebihi stok yang tersedia.', 'warning');
            return;
        }

        var payload = {
            _token: $('meta[name="csrf-token"]').attr('content'),
            merchandise_id: selectedItem.id,
            quantity: quantity,
            notes: notes
        };

        var request;
        if (targetType === 'pasien') {
            var pasienId = $('#merchandise-stock-out-pasien').val();
            if (!pasienId) {
                Swal.fire('Validasi', 'Pilih pasien terlebih dahulu.', 'warning');
                return;
            }
            request = $.post('{{ url("erm/pasiens") }}/' + pasienId + '/merchandises', payload);
        } else {
            var reason = $.trim($('#merchandise-stock-out-reason').val() || '');
            if (!reason) {
                Swal.fire('Validasi', 'Isi keperluan pengeluaran terlebih dahulu.', 'warning');
                return;
            }
            payload.reason = reason;
            request = $.post('{{ route("erm.rawatjalans.merchandise.stock-out") }}', payload);
        }

        $('#btn-submit-merchandise-stock-out').prop('disabled', true);

        request.done(function (response) {
            var message = response && response.message ? response.message : 'Pengeluaran merchandise berhasil disimpan.';
            $('#modalMerchandiseStockOut').modal('hide');
            merchandiseStockOutCatalog = null;
            $('#rawatjalan-table').DataTable().ajax.reload(null, false);
            Swal.fire('Berhasil', message, 'success');
        }).fail(function (xhr) {
            Swal.fire({ icon: 'error', title: 'Gagal', text: getMerchandiseErrorMessage(xhr, 'Pengeluaran merchandise gagal disimpan.') });
        }).always(function () {
            $('#btn-submit-merchandise-stock-out').prop('disabled', false);
        });
    });

    $(document).on('click', '.btn-mark-notification-read', function () {
        var notificationId = $(this).data('notification-id');
        if (!notificationId) {
            return;
        }

        $.post('{{ route("erm.rawatjalans.notification-mark-read") }}', {
            _token: rjCsrf(),
            notification_id: notificationId
        }).done(function (response) {
            updateNotificationBadge(response.unread_count || 0);
            loadNotificationHistory();
        });
    });

    $(document).on('click', '#btn-mark-all-notification-read', function () {
        $.post('{{ route("erm.rawatjalans.notification-mark-all-read") }}', {
            _token: rjCsrf()
        }).done(function (response) {
            updateNotificationBadge(response.unread_count || 0);
            loadNotificationHistory();
        });
    });

    $('#btn-queue-calendar').on('click', function() {
        // Start on the month of the page filter and the dokter picked there
        var filterStart = moment($('#filter_start_date').val(), 'YYYY-MM-DD');
        $('#queue-calendar-month-filter').val((filterStart.isValid() ? filterStart : moment()).format('YYYY-MM'));
        var pageDokter = String($('#filter_dokter').val() || '');
        if ($('#queue-calendar-dokter-filter option[value="' + pageDokter + '"]').length) {
            $('#queue-calendar-dokter-filter').val(pageDokter);
        }
        $('#modalKalenderAntrian').modal('show');
        loadQueueCalendar();
    });

    // Click a day: show that date's visits in the table
    $(document).on('click', '#queue-calendar-content .queue-calendar-day[data-date]', function() {
        var date = $(this).attr('data-date');
        if (!date) return;
        $('#filter_start_date').val(date);
        $('#filter_end_date').val(date).trigger('change');
        $('#modalKalenderAntrian').modal('hide');
    });

    $('#btn-refresh-queue-calendar').on('click', function() {
        loadQueueCalendar();
    });

    $('#queue-calendar-dokter-filter').on('change', function() {
        loadQueueCalendar();
    });

    $('#queue-calendar-month-filter').on('change', function() {
        loadQueueCalendar();
    });

    // If we set a default, refresh select2 UI and notify change so initial load uses it
    @if(isset($defaultDokterId) && $defaultDokterId)
        $('#filter_dokter').trigger('change');
    @endif

    $.fn.dataTable.ext.order['antrian-number'] = function(settings, col) {
        return this.api().column(col, {order: 'index'}).nodes().map(function(td, i) {
            return parseInt($('span', td).data('order')) || 0;
        });
    };
var userRole = "{{ $role }}";
var isDokter = {!! json_encode(!empty($isDokter)) !!};
    // Map metode bayar ids to badge classes (consistent palette)
    @php
        $palette = ['badge-primary','badge-light text-dark','badge-success','badge-danger','badge-warning','badge-info','badge-dark'];
        $metodeMap = [];
        $i = 0;
        foreach($metodeBayar as $m) {
            $metodeMap[$m->id] = $palette[$i % count($palette)];
            $i++;
        }
        // Specialization -> badge class map (shared with the Billing table)
        $spesialisasiMap = \App\Models\ERM\Dokter::spesialisasiColorMap();
    @endphp
    var metodeColorMap = {!! json_encode($metodeMap) !!};
    // expose globally so other script blocks can access it
    window.metodeColorMap = metodeColorMap;
    var spesialisasiColorMap = {!! json_encode($spesialisasiMap) !!};
    window.spesialisasiColorMap = spesialisasiColorMap;

    // Jenis kunjungan: label + badge colour per type
    var RJ_JENIS_KUNJUNGAN = {!! json_encode(collect(\App\Models\ERM\Visitation::TYPE_COLORS)->map(fn ($color, $type) => ['label' => \App\Models\ERM\Visitation::typeLabel($type), 'color' => $color])) !!};

    // Jenis filter chip, remembered per browser
    var RJ_JENIS_FILTER_KEY = 'rawatjalan.jenisFilter';
    var rjJenisFilter = '';
    try { rjJenisFilter = localStorage.getItem(RJ_JENIS_FILTER_KEY) || ''; } catch (e) {}
    if (!$('#rj-jenis-chips [data-jenis-filter="' + rjJenisFilter + '"]').length) {
        rjJenisFilter = '';
    }
    $('#rj-jenis-chips .rj-jenis-chip').each(function () {
        $(this).toggleClass('active', String($(this).data('jenis-filter')) === rjJenisFilter);
    });

    // Visit progress label for clinical visits (Konsultasi, Slimming, Vaksin, MCU):
    // Belum datang -> Menunggu dokter -> Masuk HH.mm -> Selesai, or Batal / Tidak datang.
    // Produk / Lab / Marketplace / Reseller / Event don't follow this flow, so they get no label.
    var RJ_CLINICAL_TYPES = {!! json_encode(\App\Models\ERM\Visitation::CLINICAL_TYPES) !!};
    function rjVisitStatus(row) {
        if (RJ_CLINICAL_TYPES.indexOf(parseInt(row.jenis_kunjungan, 10)) === -1) {
            return null;
        }

        var status = parseInt(row.status_kunjungan, 10);
        var today = (typeof moment !== 'undefined') ? moment().format('YYYY-MM-DD') : new Date().toISOString().slice(0, 10);
        var tanggal = String(row.tanggal_visitation || '').slice(0, 10);

        if (status === 7) {
            return { label: 'Batal', color: '#94a3b8', icon: 'fas fa-ban' };
        }
        if (status === 2) {
            return { label: 'Selesai', color: '#16a34a', icon: 'fas fa-check-circle' };
        }
        if (status === 1) {
            if (row.masuk_ruangan_at) {
                var masuk = (typeof moment !== 'undefined') ? moment(row.masuk_ruangan_at) : null;
                return {
                    label: 'Masuk' + (masuk && masuk.isValid() ? ' ' + masuk.format('HH.mm') : ''),
                    color: '#0aa2c0',
                    icon: 'fas fa-door-open'
                };
            }
            return { label: 'Menunggu dokter', color: '#d39e00', icon: 'fas fa-hourglass-half' };
        }
        // Status 0 after its date has passed: the patient never came
        if (tanggal && tanggal < today) {
            return { label: 'Tidak datang', color: '#dc2626', icon: 'fas fa-user-times' };
        }
        return { label: 'Belum datang', color: '#64748b', icon: 'far fa-clock' };
    }

    function getRawatJalanDokterFilterValue() {
        return $('#filter_dokter').val() || '__all__';
    }

    function getRawatJalanKlinikFilterValue() {
        return $('#filter_klinik').val() || '__all__';
    }

    // Patient details for the Pasien column: age (next to No RM), child / birthday / incomplete-data icons, address tooltip
    function rjEsc(v) {
        if (!v && v !== 0) return '';
        return String(v).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#039;');
    }
    function rjFlag(icon, title, extraClass) {
        return '<span class="rj-flag' + (extraClass ? ' ' + extraClass : '') + '" title="' + rjEsc(title) + '"><i class="' + icon + '"></i></span>';
    }
    // Solid coloured round icon (white glyph), same look as the member flags
    function rjColorFlag(icon, title, bg) {
        return '<span class="rj-flag rj-flag-color" style="background-color:' + bg + ';" title="' + rjEsc(title) + '"><i class="' + icon + '"></i></span>';
    }
    function rjPasienInfo(row) {
        var areaParts = [row.village_name, row.district_name, row.regency_name, row.province_name]
            .map(function (part) { return (part || '').toString().trim(); });
        var areaComplete = areaParts.every(function (part) { return part.length > 0; });

        var missing = [];
        if (!$.trim(row.identity_number || '')) missing.push('Dokumen Identitas');
        if (!$.trim(row.nama_pasien || '')) missing.push('Nama');
        if (!$.trim(row.tanggal_lahir || '')) missing.push('Tanggal Lahir');
        if (!$.trim(row.gender || '')) missing.push('Gender');
        if (!$.trim(row.alamat || '')) missing.push('Alamat');
        if (!areaComplete) missing.push('Desa/Kecamatan/Kabupaten/Provinsi');
        if (!$.trim(row.telepon_pasien || '')) missing.push('No. HP');

        var ageText = '', birthTitle = '', icons = '', childIcon = '';
        if (row.tanggal_lahir) {
            var m = (typeof moment !== 'undefined') ? moment(row.tanggal_lahir, ['YYYY-MM-DD', moment.ISO_8601]) : null;
            if (m && m.isValid()) {
                var now = moment();
                var years = now.diff(m, 'years');
                ageText = years >= 1 ? years + ' th' : Math.max(0, now.diff(m, 'months')) + ' bln';
                var bulan = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
                birthTitle = 'Lahir ' + m.date() + ' ' + bulan[m.month()] + ' ' + m.year();
                if (years < 17) childIcon = rjColorFlag('fas fa-baby-carriage', 'Pasien anak (' + ageText + ')', '#ec4899');
                if (m.month() === now.month() && m.date() === now.date()) icons += '<span class="rawatjalan-patient-birthday-icon" title="Ulang tahun hari ini"><i class="fas fa-birthday-cake"></i></span>';
            }
        }
        // Incomplete data is shown at the pen (red pen + warning icon next to it), not on the RM line
        var missingText = missing.length ? 'Data pasien belum lengkap: ' + missing.join(', ') : '';
        var address = areaComplete ? areaParts.join(', ')
            : ($.trim(row.alamat || '') ? 'Alamat belum lengkap' : 'Alamat belum ditambahkan');
        return { ageText: ageText, birthTitle: birthTitle, icons: icons, childIcon: childIcon, address: address, missingText: missingText };
    }
    // One day in the filter: the date repeats on every row, so the Kunjungan column shows only the time
    function rjSingleDayFilter() {
        var a = $('#filter_start_date').val(), b = $('#filter_end_date').val();
        return !!a && a === b;
    }

    let table = $('#rawatjalan-table').DataTable({
        processing: true,
        serverSide: true,
        scrollX: true,
        scrollCollapse: true,
        autoWidth: false,
        // Dokumen pinned right only while the table is wide enough to still scroll the rest (not on phones / tablets)
        fixedColumns: { right: ($('#rawatjalan-table').closest('.card-body').width() || window.innerWidth) >= 900 ? 1 : 0 },
        language: {
            processing: 'Memuat…',
            lengthMenu: 'Tampilkan _MENU_ data',
            search: 'Cari:',
            info: '_START_–_END_ dari _TOTAL_ kunjungan',
            infoEmpty: 'Tidak ada kunjungan',
            infoFiltered: '(disaring dari _MAX_)',
            zeroRecords: 'Tidak ada kunjungan yang cocok',
            emptyTable: 'Belum ada kunjungan pada tanggal ini',
            paginate: { first: 'Pertama', last: 'Terakhir', next: 'Berikutnya', previous: 'Sebelumnya' }
        },
        pageLength: 50, // Set default rows per page to 50
        ajax: {
            url: '{{ route("erm.rawatjalans.index") }}',
            data: function(d) {
                d.start_date = $('#filter_start_date').val();
                d.end_date = $('#filter_end_date').val();
                d.dokter_id = getRawatJalanDokterFilterValue();
                d.klinik_id = getRawatJalanKlinikFilterValue();
                d.jenis_filter = rjJenisFilter;
            }
        },
        order: [[3, 'asc'], [0, 'asc']], // Kunjungan ASC, Antrian ASC
        columns: [
            { 
                data: 'antrian', 
                name: 'no_antrian', 
                searchable: true, 
                orderable: true,
                render: function(data, type, row, meta) {
                    if (isDokter) {
                        return meta.row + 1;
                    }
                    // Visits without a queue number (beli produk, marketplace...) get a quiet dash
                    if (type === 'display' && !$.trim($('<div>').html(data || '').text())) {
                        return '<span class="rj-antrian-none" title="Tanpa nomor antrian">–</span>';
                    }
                    return data;
                }
            },
            {
                data: 'isi_kunjungan', name: 'isi_kunjungan', searchable: false, orderable: false, className: 'rj-col-status',
                render: function (data, type, row) {
                    if (type !== 'display' || !window.AlurPelayanan) return data;
                    // Lab is already listed in the isi line, so the stage line leaves it out
                    return AlurPelayanan.placeholder(row.id, { lab: false }) + (data || '');
                }
            },
                {
                    data: 'nama_pasien',
                    name: 'nama_pasien',
                    searchable: true,
                    orderable: false,
                    render: function(data, type, row, meta) {
                            function getTxt(v){ return $('<div>').text(v||'').text().trim(); }
                            var sp = getTxt(row.status_pasien);
                            var sa = getTxt(row.status_akses);

                            // Patient flags: quiet outlined style (name in the tooltip); Red Flag in red.
                            // Member types (VIP/Familia/Black Card) keep their colour on purpose: read at a glance
                            function rjFlag(icon, title, extraClass){
                                return '<span class="rj-flag' + (extraClass ? ' ' + extraClass : '') + '" title="' + title + '"><i class="' + icon + '"></i></span>';
                            }
                            function rjMemberFlag(icon, title, bg){
                                return '<span class="rj-flag rj-flag-color" style="background-color:' + bg + ';" title="' + title + '"><i class="' + icon + '"></i></span>';
                            }
                            function statusPasienIcon(val){
                                var v = (val||'').toLowerCase();
                                if (v.includes('vip')) return rjMemberFlag('fas fa-crown', 'VIP Member', '#FFD700');
                                if (v.includes('familia')) return rjMemberFlag('fas fa-users', 'Familia Member', '#32CD32');
                                if (v.includes('black')) return rjMemberFlag('fas fa-credit-card', 'Black Card Member', '#2F2F2F');
                                if (v.includes('red')) return rjMemberFlag('fas fa-exclamation-triangle', 'Red Flag', '#dc2626');
                                return '';
                            }
                            function statusAksesIcon(val){
                                var v = (val||'').toLowerCase();
                                if (v.includes('akses cepat') || v.includes('akses_cepat') || v.includes('akses-cep')) {
                                    return rjMemberFlag('fas fa-wheelchair', 'Akses Cepat', '#007bff');
                                }
                                return '';
                            }
                            function employeeStatusIcon(employeeId){
                                if (!employeeId) return '';
                                return rjMemberFlag('fas fa-id-badge', 'Karyawan', '#10b981');
                            }
                            function statusReviewIcon(val){
                                // Only flag patients who have not reviewed yet
                                if ((val||'').toLowerCase() === 'sudah') return '';
                                return rjMemberFlag('fas fa-map-marker-alt', 'Belum review (Google Maps)', '#f97316');
                            }
                            // Merchandise the patient received: click opens the Merchandise Pasien list
                            var merchCount = parseInt(row.merchandise_count || 0, 10);
                            var merchIcon = merchCount > 0
                                ? '<a href="#" class="pasien-merch" data-pasien-id="' + rjEsc(row.pasien_id) + '">' + rjMemberFlag('fas fa-shopping-bag', 'Merchandise diterima (' + merchCount + ') - klik untuk melihat', '#1e90ff') + '</a>'
                                : '';
                            var statusBadgesInline = [statusPasienIcon(sp), statusAksesIcon(sa), employeeStatusIcon(row.employee_id), statusReviewIcon(row.status_review), merchIcon].join('');

                            var patientName = $('<div>').text(data || '').html();
                            var catatanPasien = $.trim(row.catatan_pasien || '');
                            var patientLabelHtml = '<span class="rawatjalan-patient-name-text">' + patientName + '</span>';
                            // No RM sits under the name, before the notes: "001708 - Notes Pasien"
                            var noRmHtml = row.no_rm
                                ? '<span class="rawatjalan-no-rm">' + $('<div>').text(row.no_rm).html() + '</span>'
                                : '';
                            var newVisitBadgeHtml = parseInt(row.is_first_visit || 0, 10) === 1
                                ? ' <span class="rj-new" title="Kunjungan pertama pasien di klinik ini">Baru</span>'
                                : '';
                            // Informasi Pasien merged in: "No RM · umur" + icons under the name, address in the name's tooltip
                            var info = rjPasienInfo(row);
                            patientLabelHtml = '<span class="rawatjalan-patient-name-text" title="' + rjEsc(info.address) + '">' + patientName + '</span>';
                            var ageHtml = info.ageText
                                ? '<span class="rj-age" title="' + rjEsc(info.birthTitle) + '">' + rjEsc(info.ageText) + '</span>'
                                : '';
                            var notesHtml = '<small class="pasien-notes-preview">' + noRmHtml
                                + (noRmHtml && ageHtml ? ' · ' : '') + ageHtml
                                + info.icons
                                + (catatanPasien ? ' - ' + $('<div>').text(catatanPasien).html() : '') + '</small>';
                            var editTitle = info.missingText ? info.missingText + '. Klik untuk melengkapi.' : 'Edit data pasien';
                            var editButtonHtml = row.pasien_id
                                ? '<span class="d-inline-flex align-items-center ml-2">'
                                    + '<a href="#" class="open-manage-modal rj-edit-link' + (info.missingText ? ' rj-edit-warn' : '') + '" data-id="' + rjEsc(row.pasien_id) + '" title="' + rjEsc(editTitle) + '" aria-label="' + rjEsc(editTitle) + '"><i class="fas fa-pen"></i></a>'
                                  + '</span>'
                                : '';
                            var linkHtml = '<div class="d-flex align-items-start justify-content-between">'
                                + '<div class="d-inline-flex align-items-center">' + belovaKurangDokter(row.kurang_dokter) + patientLabelHtml + statusBadgesInline + info.childIcon + newVisitBadgeHtml + '</div>'
                                + editButtonHtml + '</div>';

                            return '<div class="d-flex flex-column">' + linkHtml + notesHtml + '</div>';
                        }
                },
            { 
                data: 'tanggal', 
                name: 'tanggal_visitation', 
                searchable: true,
                render: function(data, type, row, meta) {
                    if (type !== 'display') {
                        return data || row.tanggal_visitation || '';
                    }

                    // Format tanggal to include weekday (Indonesian). Fallback to server string if parsing fails.
                    var formattedDate = data || '';
                    try {
                        // Prefer Moment.js with Indonesian locale when available
                        if (typeof moment !== 'undefined') {
                            var m = moment(data, moment.ISO_8601, true);
                            if (!m.isValid()) {
                                m = moment(data, 'D MMMM YYYY', 'id', true);
                            }
                            if (!m.isValid()) {
                                m = moment(data);
                            }
                            if (m && m.isValid()) {
                                // If moment has the locale loaded this will be localized
                                formattedDate = m.format('dddd, D MMMM YYYY');
                            }
                        }
                    } catch (e) {
                        // ignore
                    }

                    // Fallback: if formattedDate is English (or moment locale not present), build Indonesian string manually
                    var tryManual = false;
                    if (!formattedDate) tryManual = true;
                    // quick check for english weekday names
                    var engWeekdays = ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
                    for (var i=0;i<engWeekdays.length;i++) {
                        if (formattedDate.indexOf(engWeekdays[i]) !== -1) { tryManual = true; break; }
                    }
                    if (tryManual) {
                        var monthsId = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
                        var daysId = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
                        var dt = null;
                        // try Date parse
                        try {
                            dt = new Date(data);
                            if (isNaN(dt.getTime())) dt = null;
                        } catch(e) { dt = null; }
                        if (!dt) {
                            // try extract numbers: D M YYYY or D MMMM YYYY
                            var parts = (data || '').trim().split(/\s+/);
                            // attempt to find day and year
                            var day = null, month = null, year = null;
                            // find numeric part for day and year
                            for (var p=0;p<parts.length;p++) {
                                if (/^\d{1,2}$/.test(parts[p])) {
                                    if (!day) day = parseInt(parts[p],10);
                                } else if (/^\d{4}$/.test(parts[p])) {
                                    year = parts[p];
                                } else {
                                    // try match month name (english or indonesian)
                                    var idx = monthsId.findIndex(function(m){ return m.toLowerCase()===parts[p].toLowerCase(); });
                                    if (idx !== -1) month = idx;
                                    // english months
                                    var engMonths = ['January','February','March','April','May','June','July','August','September','October','November','December'];
                                    idx = engMonths.findIndex(function(m){ return m.toLowerCase()===parts[p].toLowerCase(); });
                                    if (idx !== -1) month = idx;
                                }
                            }
                            if (day && month !== null && year) {
                                dt = new Date(year, month, day);
                            }
                        }
                        if (dt && !isNaN(dt.getTime())) {
                            var weekdayName = daysId[dt.getDay()];
                            var dayNum = dt.getDate();
                            var monthName = monthsId[dt.getMonth()];
                            var yearNum = dt.getFullYear();
                            formattedDate = weekdayName + ', ' + dayNum + ' ' + monthName + ' ' + yearNum;
                        }
                    }

                    if (formattedDate) formattedDate = '<span class="rj-main">' + formattedDate + '</span>';

                    var waktu = row.waktu_kunjungan || '';
                    var waktuText = '';
                    if (waktu && waktu !== '-') {
                        // Normalize to HH:mm then display HH.mm
                        try {
                            // If server sends HH:mm:ss, trim seconds
                            if (/^\d{1,2}:\d{2}:\d{2}$/.test(waktu)) {
                                waktu = waktu.substring(0, 5);
                            }
                            // Pad hour if needed
                            if (/^\d{1}:\d{2}$/.test(waktu)) {
                                waktu = '0' + waktu;
                            }
                        } catch(e) {}

                        // Convert first ':' to '.'
                        waktuText = String(waktu).replace(':', '.');
                    }

                    var badgeHtml = [];

                    // Surat istirahat is shown as the green surat icon in the Status column, not repeated here

                    // One-day filter: only the time (no time → the jenis line moves up as the first line)
                    var tanggalPrimaryHtml = rjSingleDayFilter()
                        ? (waktuText ? '<div><span class="rj-main">' + $('<div>').text(waktuText).html() + '</span></div>' : '')
                        : '<div>' + formattedDate + (waktuText ? ' - ' + $('<div>').text(waktuText).html() : '') + '</div>';

                    // Jenis kunjungan as small coloured text under the date (like the dokter's spesialisasi;
                    // colours shared with the jenis filter chips)
                    // One line: "Vaksin - (icon) Belum datang"; the status part only for clinical visits
                    var jenisInfo = RJ_JENIS_KUNJUNGAN[String(row.jenis_kunjungan)];
                    // Visit status (Selesai / Tidak datang / Menunggu dokter) is the Status badge now, not repeated here
                    var statusInfo = null;
                    var jenisStatusParts = [];
                    if (jenisInfo) {
                        jenisStatusParts.push('<span>' + $('<div>').text(jenisInfo.label).html() + '</span>');
                    }
                    if (statusInfo) {
                        jenisStatusParts.push('<span' + (statusInfo.label === 'Tidak datang' ? ' class="rj-text-warn"' : '') + '><i class="' + statusInfo.icon + ' mr-1"></i>'
                            + $('<div>').text(statusInfo.label).html() + '</span>');
                    }
                    if (jenisStatusParts.length && !tanggalPrimaryHtml) {
                        tanggalPrimaryHtml = '<div><span class="rj-main">' + jenisStatusParts.join('<span class="text-muted mx-1">-</span>') + '</span></div>';
                    } else if (jenisStatusParts.length) {
                        tanggalPrimaryHtml += '<div class="mt-1"><small class="rj-sub">'
                            + jenisStatusParts.join('<span class="text-muted mx-1">-</span>') + '</small></div>';
                    }
                    if (badgeHtml.length > 0) {
                        tanggalPrimaryHtml += '<div class="mt-2">' + badgeHtml.join('') + '</div>';
                    }

                    var tanggalHtml = tanggalPrimaryHtml;
                    if (userRole === 'Pendaftaran' || userRole === 'Perawat') {
                        var editPayload = {
                            visitation_id: String(row.id || ''),
                            no_antrian: row.no_antrian || '',
                            waktu_kunjungan: row.waktu_kunjungan || '',
                            tanggal_visitation: row.tanggal_visitation || '',
                            klinik_id: row.klinik_id || '',
                            dokter_id: row.dokter_id || '',
                            spesialisasi_id: row.spesialisasi_id || '',
                            metode_bayar_id: row.metode_bayar_id || ''
                        };
                            var editTanggalButtonHtml = '<a href="#" class="rj-edit-link ml-2 btn-edit-antrian" aria-label="Edit kunjungan"'
                                + ' data-visitation-id="' + $('<div>').text(editPayload.visitation_id).html() + '"'
                                + ' data-no-antrian="' + $('<div>').text(editPayload.no_antrian).html() + '"'
                                + ' data-waktu-kunjungan="' + $('<div>').text(editPayload.waktu_kunjungan).html() + '"'
                                + ' data-tanggal-visitation="' + $('<div>').text(editPayload.tanggal_visitation).html() + '"'
                                + ' data-klinik-id="' + $('<div>').text(editPayload.klinik_id).html() + '"'
                                + ' data-dokter-id="' + $('<div>').text(editPayload.dokter_id).html() + '"'
                                + ' data-spesialisasi-id="' + $('<div>').text(editPayload.spesialisasi_id).html() + '"'
                                + ' data-metode-bayar-id="' + $('<div>').text(editPayload.metode_bayar_id).html() + '"'
                                + ' title="Edit kunjungan"><i class="fas fa-pen"></i></a>';
                        tanggalHtml = '<div class="d-flex align-items-start justify-content-between">'
                            + '<div>' + tanggalPrimaryHtml + '</div>'
                            + editTanggalButtonHtml
                            + '</div>';
                    }

                    // Klinik logo on the left (name in the tooltip), as on Billing
                    var logoHtml = row.klinik_logo_url
                        ? '<img src="' + rjEsc(row.klinik_logo_url) + '" class="rj-kunj-logo" alt="' + rjEsc(row.nama_klinik || '') + '" title="' + rjEsc(row.nama_klinik || '') + '">'
                        : '<span class="rj-kunj-logo rj-kunj-logo-none" title="' + rjEsc(row.nama_klinik || '') + '"><i class="fas fa-clinic-medical"></i></span>';
                    return '<div class="rj-kunj">' + logoHtml + '<div class="rj-kunj-body">' + tanggalHtml + '</div></div>';
                }
            },
            @if (!empty($isDokter))
            {
                // Diagnosa (ICD-10) from the dokter's asesmen, Dokter page only: code + name, first two shown, the rest in the tooltip
                data: 'diagnosa_list',
                name: 'diagnosa_list',
                searchable: false,
                orderable: false,
                render: function (data, type) {
                    var list = String(data || '').split('||').map(function (d) { return $.trim(d); }).filter(Boolean);
                    if (type !== 'display') return list.join(', ');
                    if (!list.length) return '<span class="rj-sub">–</span>';
                    var line = function (d, i) {
                        var m = d.match(/^([A-Z][0-9][0-9A-Z.]*)\s*-\s*(.*)$/);
                        var code = m ? m[1] : '', name = m ? m[2] : d;
                        return '<div class="rj-dx' + (i ? ' mt-1' : '') + '">'
                            + (code ? '<span class="rj-dx-code">' + rjEsc(code) + '</span>' : '')
                            + '<span class="rj-dx-name' + (i ? ' rj-sub' : '') + '">' + rjEsc(name) + '</span></div>';
                    };
                    var shown = list.slice(0, 2).map(line).join('');
                    var more = list.length > 2 ? '<small class="rj-sub">+' + (list.length - 2) + ' lainnya</small>' : '';
                    return '<div title="' + rjEsc(list.join('\n')) + '">' + shown + more + '</div>';
                }
            },
            @else
            {
                data: 'dokter_nama',
                name: 'dokter_nama',
                searchable: false,
                orderable: false,
                render: function(data, type, row, meta) {
                    var nama = data || '-';
                    var spes = row.spesialisasi || '';
                    var badgeClass = 'badge-light text-dark';
                    try {
                        if (spes && window.spesialisasiColorMap && window.spesialisasiColorMap[spes]) badgeClass = window.spesialisasiColorMap[spes];
                    } catch(e) {}
                    // Reuse the per-specialization badge color as a text color (light badge -> muted text)
                    var textClass = badgeClass.indexOf('badge-light') !== -1
                        ? 'text-secondary'
                        : badgeClass.replace(/badge-/g, 'text-');
                    var spesHtml = '';
                    if (spes) {
                        var spesEsc = (''+spes).replace(/"/g, '&quot;').replace(/'/g, '&#39;');
                        spesHtml = '<div class="mt-1"><small class="rj-sub">' + spesEsc + '</small></div>';
                    }
                    // Name without the degrees ("dr. Wahyu Aji Wibowo"); the full name stays in the tooltip
                    var namaFull = $('<div>').text(nama).html();
                    var namaShort = $('<div>').text(String(nama).split(',')[0]).html();
                    return '<div><span class="rj-main" title="' + namaFull + '">' + namaShort + '</span>' + spesHtml + '</div>';
                }
            },
            @endif
            {
                // Bayar / Referral in one column (every role, Dokter included): metode bayar on top, referral as a small line under it (each with its pen)
                data: 'metode_bayar',
                name: 'metode_bayar',
                searchable: false,
                orderable: false,
                render: function(data, type, row, meta) {
                    var metode = data || '';
                    var metodeId = row.metode_bayar_id || '';
                    var visitationId = row.id || '';
                    var metodeHtml = (!metode || metode === '-')
                        ? '<span class="rj-main">-</span>'
                        : '<span class="rj-main">' + rjEsc(metode) + '</span>';
                    var metodePen = (!metode || metode === '-') ? '' :
                        '<a href="#" class="metode-bayar-btn rj-edit-link ml-2" data-metode="' + rjEsc(metode) + '" data-metode-id="' + rjEsc(metodeId) + '" data-visitation-id="' + rjEsc(visitationId) + '" title="Edit metode bayar" aria-label="Edit metode bayar"><i class="fas fa-pen"></i></a>';

                    var $ref = $('<div>').html(row.referral_display || '');
                    var refType = $.trim($ref.find('.rj-main').text()) || 'Walk-in';
                    var refDetail = $.trim($ref.find('.rj-sub').text());
                    var referralType = row.referral_type || 'walk_in';
                    var referralableId = row.referralable_id || '';
                    var referralSelectedText = '';
                    if (referralType === 'pasien' && row.referral_patient_name && referralableId) {
                        referralSelectedText = row.referral_patient_name + ' (RM: ' + referralableId + ')';
                    } else if (referralType === 'employee' && row.referral_employee_name) {
                        referralSelectedText = row.referral_employee_name;
                    } else if (referralType === 'dokter' && row.referral_dokter_name) {
                        referralSelectedText = row.referral_dokter_name;
                    } else if (referralType === 'event' && row.referral_event_name) {
                        referralSelectedText = row.referral_event_name;
                    }
                    var refPen = '<a href="#" class="edit-referral-link rj-edit-link ml-2" title="Edit referral" aria-label="Edit referral"'
                        + ' data-visitation-id="' + rjEsc(visitationId) + '" data-referral-type="' + rjEsc(referralType) + '"'
                        + ' data-referral-detail="' + rjEsc(row.referral_detail || '') + '" data-referralable-id="' + rjEsc(referralableId) + '"'
                        + ' data-referral-selected-text="' + rjEsc(referralSelectedText) + '"><i class="fas fa-pen"></i></a>';

                    return '<div class="d-flex align-items-start justify-content-between">' + metodeHtml + metodePen + '</div>'
                        + '<div class="d-flex align-items-start justify-content-between mt-1">'
                        + '<small class="rj-sub" title="Referral">' + rjEsc(refType) + (refDetail ? ' · ' + rjEsc(refDetail) : '') + '</small>'
                        + refPen + '</div>';
                }
            },
            { data: 'dokumen', name: 'dokumen', searchable: false, orderable: false },
        ],
        // No fixed widths: every column is as wide as its content (text stays on one line),
        // so the table slides sideways only when a row really has long information
        columnDefs: [
        ],
        createdRow: function(row, data, dataIndex) {
    // Status colour only on the patient name (rawatjalans.css); the Status column shows the stage itself
    if (data.status_kunjungan == 2) {
        $(row).addClass('rj-row-diperiksa');
    } else if (data.status_kunjungan == 1 && userRole === 'Perawat') {
        $(row).addClass('rj-row-menunggu');
    }
    // No color change for status_kunjungan == 1 and userRole === 'Dokter'
}
    });

    window.__rawatjalanTable = table;

    // Tahap Pelayanan strip + row badges (same as Billing / E-Resep)
    if (window.AlurPelayanan) {
        AlurPelayanan.init({
            filters: function () {
                return {
                    start_date: $('#filter_start_date').val(),
                    end_date: $('#filter_end_date').val(),
                    dokter_id: getRawatJalanDokterFilterValue(),
                    klinik_id: getRawatJalanKlinikFilterValue()
                };
            }
        });
        AlurPelayanan.attach(table);
    }

    // Chip counts come with every table load (they follow the date / dokter / klinik filters)
    table.on('xhr.dt', function (e, settings, json) {
        var counts = (json && json.jenis_counts) || {};
        $('#rj-jenis-chips .rj-jenis-chip').each(function () {
            var count = parseInt(counts[String($(this).data('jenis-filter'))] || 0, 10);
            $(this).find('.rj-jenis-count').text(count);
            // Empty types are hidden; Semua always stays
            $(this).toggleClass('is-empty', count === 0 && String($(this).data('jenis-filter')) !== '');
        });
        // "Klinis" repeats a single clinical chip when only one clinical type has visits (e.g. all Konsultasi)
        var klinisCount = parseInt(counts.klinis || 0, 10);
        var sameAsOne = ['1', '7', '8', '9'].some(function (key) { return klinisCount > 0 && parseInt(counts[key] || 0, 10) === klinisCount; });
        $('#rj-jenis-chips .rj-jenis-chip[data-jenis-filter="klinis"]').toggleClass('is-empty', klinisCount === 0 || sameAsOne);
    });

    $('#rj-jenis-chips').on('click', '.rj-jenis-chip', function () {
        rjJenisFilter = String($(this).data('jenis-filter'));
        $('#rj-jenis-chips .rj-jenis-chip').removeClass('active');
        $(this).addClass('active');
        try { localStorage.setItem(RJ_JENIS_FILTER_KEY, rjJenisFilter); } catch (e) {}
        table.ajax.reload();
    });

    function syncRawatJalanTableLayout() {
        if (!table) {
            return;
        }

        try {
            table.columns.adjust();

            if (typeof table.fixedColumns === 'function') {
                var fixedColumnsApi = table.fixedColumns();
                if (fixedColumnsApi && typeof fixedColumnsApi.relayout === 'function') {
                    fixedColumnsApi.relayout();
                }
            }
        } catch (error) {
            console.warn('Failed to sync Rawat Jalan table layout', error);
        }
    }

    function queueRawatJalanTableLayoutSync() {
        syncRawatJalanTableLayout();
        setTimeout(syncRawatJalanTableLayout, 150);
        setTimeout(syncRawatJalanTableLayout, 320);
    }

    table.on('draw.dt', function() {
        syncRawatJalanTableLayout();
    });

    $(window).on('resize.rawatjalanTableLayout', function() {
        queueRawatJalanTableLayoutSync();
    });

    $(document).on('click.rawatjalanTableLayout', '.button-menu-mobile', function() {
        queueRawatJalanTableLayoutSync();
    });

    queueRawatJalanTableLayoutSync();

    // Status badges arrive after the draw and change column widths: re-align the header then
    $(document).on('alur:filled', function () { if ($('#rawatjalan-table').is(':visible')) queueRawatJalanTableLayoutSync(); });

    // Header follows the body when cell content changes size after the draw (Alur badges fill in later)
    if (window.ResizeObserver) {
        var rjLayoutTimer = null;
        new ResizeObserver(function () {
            clearTimeout(rjLayoutTimer);
            rjLayoutTimer = setTimeout(function () {
                if ($('#rawatjalan-table').is(':visible')) table.columns.adjust();
            }, 120);
        }).observe(table.table().node());
    }

    // Prevent DataTables from showing blocking alert on AJAX errors; we'll handle errors gracefully
    $.fn.dataTable.ext.errMode = 'none';

    // Initial stats update (updateStats now returns the jqXHR so caller can handle errors)
    updateStats();

    // Helper: centralized AJAX error handler for table and stats
    function handleAjaxError(jqXHR, textStatus, errorThrown) {
        console.error('AJAX error:', textStatus, errorThrown, jqXHR);
        // Session expired or CSRF mismatch -> reload the page so user can re-authenticate
        if (jqXHR && (jqXHR.status === 419 || jqXHR.status === 401)) {
            console.warn('Session likely expired (status ' + jqXHR.status + '), reloading page...');
            location.reload();
            return;
        }
        // For other errors, do not show the DataTables alert; optionally show a non-blocking toast
        // We'll just log and rely on the next scheduled retry.
    }

    // Guarded auto-refresh: skip when page is hidden or when any modal is open
    var autoRefreshIntervalMs = 30000;
    function shouldAutoRefresh() {
        // Page visibility
        if (typeof document !== 'undefined' && document.visibilityState && document.visibilityState !== 'visible') {
            return false;
        }
        // Any bootstrap modal currently shown? if so, avoid refreshing to not disrupt user actions
        if ($('.modal.show').length > 0) {
            return false;
        }
        return true;
    }

    function autoRefresh() {
        if (!shouldAutoRefresh()) {
            console.debug('Auto-refresh skipped (hidden or modal open)');
            return;
        }

        // reload table, keep current page; attach fail handler
        try {
            var reloadPromise = table.ajax.reload(null, false);
            // DataTables' ajax.reload doesn't return a jqXHR in some setups; safeguard by using global ajaxStart/error
            // As a second layer, ensure updateStats is called and its failures handled
        } catch (e) {
            console.error('table.ajax.reload error:', e);
        }

        // Update stats and handle errors (updateStats returns the jqXHR)
        var statsPromise = updateStats();
        if (statsPromise && typeof statsPromise.fail === 'function') {
            statsPromise.fail(function(jqXHR, textStatus, errorThrown) {
                handleAjaxError(jqXHR, textStatus, errorThrown);
            });
        }
    }

    var autoRefreshTimer = setInterval(autoRefresh, autoRefreshIntervalMs);

    // Dokter filter follows the Klinik filter (dokter klinik mapping). Bound before the reload handler below,
    // so a dokter that is not in the chosen klinik is cleared before the table reloads.
    var $filterDokter = $('#filter_dokter');
    var filterDokterAll = $filterDokter.children().clone(); // "Semua Dokter" + one optgroup per spesialisasi
    function filterDokterByKlinik() {
        var klinikId = String($('#filter_klinik').val() || '');
        var current = String($filterDokter.val() || '');
        var inKlinik = function () {
            var kliniks = ',' + String($(this).attr('data-kliniks') || '') + ',';
            return !klinikId || kliniks.indexOf(',' + klinikId + ',') !== -1;
        };
        $filterDokter.empty();
        filterDokterAll.each(function () {
            var $node = $(this).clone();
            if ($node.is('optgroup')) {
                $node.children('option').filter(function () { return !inKlinik.call(this); }).remove();
                if (!$node.children('option').length) return; // spesialisasi without a dokter in this klinik
            }
            $filterDokter.append($node);
        });
        $filterDokter.val(current && $filterDokter.find('option[value="' + current + '"]').length ? current : '').trigger('change.select2');
    }
    $('#filter_klinik').on('change', filterDokterByKlinik);
    filterDokterByKlinik();

    $('#filter_dokter, #filter_klinik, #filter_start_date, #filter_end_date').on('change', function () {
        table.ajax.reload();
        updateStats();
    });

    // Stat card click handler
    $('.stat-card-clickable').on('click', function() {
        var status = $(this).data('status');
        let startDate = $('#filter_start_date').val();
        let endDate = $('#filter_end_date').val();
        let filterDokter = getRawatJalanDokterFilterValue();
        let filterKlinik = getRawatJalanKlinikFilterValue();

        ensureRawatJalanCommonModalsLoaded().done(function(){
            // If user clicked the 'rujuk' stat, fetch rujuk list and show rujuk modal only
            if (status === 'rujuk') {
                $('#modalRujukList').modal('show');
                $('#rujuk-list-content').html(rjModal.loading());
                $.ajax({
                    url: '{{ route("erm.rawatjalans.rujuks") }}',
                    method: 'GET',
                    data: {
                        start_date: startDate,
                        end_date: endDate,
                        dokter_id: filterDokter,
                        klinik_id: filterKlinik
                    },
                    success: function(res2) {
                        if (res2.data && res2.data.length > 0) {
                            const suratTemplate = '{{ route("erm.rujuk.surat", ["id" => "__ID__"]) }}';
                            let html = '<div class="table-responsive"><table class="table table-sm rj-modal-table mb-0"><thead><tr><th>Waktu</th><th>Pasien</th><th>Dari &rarr; Tujuan</th><th>Jenis</th><th>Keterangan</th><th></th></tr></thead><tbody>';
                            res2.data.forEach(function(item) {
                                const pasien = item.pasien ? item.pasien.nama : '-';
                                const dari = item.dokter_pengirim && item.dokter_pengirim.user ? rjModal.dokter(item.dokter_pengirim.user.name) : '-';
                                const ke = item.dokter_tujuan && item.dokter_tujuan.user ? rjModal.dokter(item.dokter_tujuan.user.name) : '-';
                                const ket = [item.penunjang, item.keterangan].filter(Boolean).map(rjModal.esc).join(' &middot; ') || '-';
                                const suratUrl = suratTemplate.replace('__ID__', item.id);
                                html += '<tr><td class="text-nowrap">' + rjModal.waktu(item.created_at) + '</td>'
                                    + '<td class="rj-strong">' + rjModal.esc(pasien) + '</td>'
                                    + '<td class="text-nowrap">' + dari + ' &rarr; ' + ke + '</td>'
                                    + '<td>' + rjModal.esc(item.jenis_permintaan || '-') + '</td>'
                                    + '<td class="rj-muted">' + ket + '</td>'
                                    + '<td class="text-right"><a href="' + suratUrl + '" target="_blank" class="btn btn-sm btn-outline-secondary js-surat-kertas" title="Cetak surat"><i class="fas fa-file-pdf mr-1"></i>Surat</a></td></tr>';
                            });
                            html += '</tbody></table></div>';
                            $('#rujuk-list-content').html(html);
                        } else {
                            $('#rujuk-list-content').html(rjModal.empty('fas fa-share-square', 'Tidak ada rujuk / konsultasi pada filter ini.'));
                        }
                    },
                    error: function() {
                        $('#rujuk-list-content').html(rjModal.error('Gagal memuat data rujuk.'));
                    }
                });
                return;
            }

            // Lab permintaan modal
            if (status === 'lab_permintaan') {
                $('#modalLabPermintaanList-sub').text('Pemeriksaan lab yang diminta dokter');
                $('#modalLabPermintaanList').modal('show');
                $('#lab-permintaan-list-content').html(rjModal.loading());
                $.ajax({
                    url: '{{ route("erm.rawatjalans.labpermintaan") }}',
                    method: 'GET',
                    data: {
                        start_date: startDate,
                        end_date: endDate,
                        dokter_id: filterDokter,
                        klinik_id: filterKlinik
                    },
                    success: function(res3) {
                        if (res3.data && res3.data.length) {
                            $('#modalLabPermintaanList-sub').text(res3.data.length + ' permintaan pada filter tanggal ini');
                            $('#lab-permintaan-list-content').html(rjRenderLabList((res3.data || []).map(function (g) {
                                return { pasien: g.pasien, diminta: g.created_at, ditunggu: g.ditunggu, tests: (g.lab_tests || []).map(function (t) {
                                    return { name: t.name, status: t.status, processed_at: t.processed_at, completed_at: t.completed_at, durasi: rjLabDurasi(t.processed_at, t.completed_at) };
                                }) };
                            })));
                        } else {
                            $('#lab-permintaan-list-content').html(rjModal.empty('fas fa-vials', 'Tidak ada permintaan lab pada filter ini.'));
                        }
                    },
                    error: function() {
                        $('#lab-permintaan-list-content').html(rjModal.error('Gagal memuat data permintaan lab.'));
                    }
                });
                return;
            }

            // otherwise show visitation list modal and fetch by status
            if (status === 'dibatalkan') {
                rjModal.identity('modalVisitationList', 'batal', 'fas fa-ban', 'Kunjungan Dibatalkan', 'Pulihkan bila terbatal tidak sengaja');
            } else {
                rjModal.identity('modalVisitationList', 'jadwal', 'fas fa-users', 'Daftar Pasien', '');
            }
            $('#modalVisitationList').modal('show');
            $('#visitation-list-content').html(rjModal.loading());
            $.ajax({
                url: '{{ url("erm/rawatjalans/list-by-status") }}',
                method: 'GET',
                data: {
                    status: status,
                    start_date: startDate,
                    end_date: endDate,
                    dokter_id: filterDokter,
                    klinik_id: filterKlinik
                },
                success: function(res) {
                    if (res.data && res.data.length > 0) {
                        let html = '<div class="table-responsive"><table class="table table-sm rj-modal-table mb-0"><thead><tr><th>Pasien</th><th>Dokter</th><th>Tanggal</th><th>Antrian</th>';
                        if (status === 'dibatalkan') {
                            html += '<th></th>';
                        }
                        html += '</tr></thead><tbody>';
                        res.data.forEach(function(item) {
                            html += '<tr><td class="rj-strong">' + rjModal.esc(item.pasien_nama) + '</td><td>' + rjModal.dokter(item.dokter_nama) + '</td>'
                                + '<td class="text-nowrap">' + rjModal.tanggal(item.tanggal_visitation) + '</td><td>' + rjModal.esc(item.no_antrian ?? '-') + '</td>';
                            if (status === 'dibatalkan') {
                                html += '<td class="text-right text-nowrap">'
                                    + '<button class="btn btn-sm btn-outline-primary restore-status-btn" data-id="' + rjModal.esc(item.id) + '"><i class="fas fa-undo mr-1"></i>Pulihkan</button>'
                                    + '<button class="btn btn-sm btn-outline-danger force-delete-btn ml-2" data-id="' + rjModal.esc(item.id) + '" title="Hapus permanen"><i class="fas fa-trash-alt"></i></button>'
                                    + '</td>';
                            }
                            html += '</tr>';
                        });
                        html += '</tbody></table></div>';
                        $('#visitation-list-content').html(html);
                    } else {
                        $('#visitation-list-content').html(rjModal.empty(status === 'dibatalkan' ? 'fas fa-ban' : 'fas fa-users', status === 'dibatalkan' ? 'Tidak ada kunjungan yang dibatalkan pada filter ini.' : 'Tidak ada data kunjungan.'));
                    }
                },
                error: function() {
                    $('#visitation-list-content').html(rjModal.error('Gagal memuat data.'));
                }
            });

            // Delegate click for restore and force-delete buttons
            $('#visitation-list-content').off('click').on('click', '.restore-status-btn', function() {
                var visitationId = $(this).data('id');
                var btn = $(this);
                btn.prop('disabled', true).text('Memproses...');
                $.ajax({
                    url: '{{ url("erm/rawatjalans/restore-status") }}',
                    method: 'POST',
                    data: {
                        _token: rjCsrf(),
                        visitation_id: visitationId
                    },
                    success: function(res) {
                        btn.text('Dipulihkan');
                        setTimeout(function(){
                            $('#modalVisitationList').modal('hide');
                            $('.stat-card-clickable[data-status="dibatalkan"]').click(); // refresh dibatalkan list
                        }, 1000);
                    },
                    error: function(xhr) {
                        btn.prop('disabled', false).html('<i class="fas fa-undo mr-1"></i>Pulihkan');
                        Swal.fire('Tidak bisa dipulihkan', (xhr.responseJSON && xhr.responseJSON.message) || 'Gagal memulihkan status.', 'error');
                    }
                });
            });

            // Delegate click for force delete (permanent delete) button
            $('#visitation-list-content').on('click', '.force-delete-btn', function() {
                var visitationId = $(this).data('id');
                var btn = $(this);
                if (!confirm('Hapus permanen kunjungan ini? Tindakan ini tidak dapat dibatalkan.')) return;
                btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span>');
                $.ajax({
                    url: '{{ route("erm.rawatjalans.forceDestroy") }}',
                    method: 'POST',
                    data: {
                        _token: rjCsrf(),
                        visitation_id: visitationId
                    },
                    success: function(res) {
                        if (res.success) {
                            btn.text('Dihapus');
                            setTimeout(function(){
                                $('#modalVisitationList').modal('hide');
                                $('.stat-card-clickable[data-status="dibatalkan"]').click();
                            }, 800);
                        } else {
                            btn.prop('disabled', false).html('<i class="fas fa-trash-alt"></i>');
                            alert(res.message || 'Gagal menghapus kunjungan');
                        }
                    },
                    error: function(xhr) {
                        btn.prop('disabled', false).html('<i class="fas fa-trash-alt"></i>');
                        alert('Gagal menghapus kunjungan');
                    }
                });
            });
        });
    });

    // ambil no antrian otomatis
    $('#reschedule-dokter-id, #reschedule-tanggal-visitation').on('change', function() {
        let dokterId = $('#reschedule-dokter-id').val();
        let tanggal = $('#reschedule-tanggal-visitation').val();

        if (dokterId && tanggal) {
            $.get('{{ route("erm.rawatjalans.cekAntrian") }}', { dokter_id: dokterId, tanggal: tanggal }, function(res) {
                $('#reschedule-no-antrian').val(res.no_antrian);
            });
        }
    });

    // submit form reschedule
    $('#form-reschedule').submit(function(e) {
        e.preventDefault();

        $.ajax({
            url: '{{ route("erm.rawatjalans.store") }}',
            method: 'POST',
            data: $(this).serialize(),
            success: function(res) {
                $('#modalReschedule').modal('hide');
                $('#rawatjalan-table').DataTable().ajax.reload();
                alert(res.message);
            },
            error: function(xhr) {
                alert('Terjadi kesalahan!');
            }
        });
    });
    $(document).on('click', '#btn-kirim-wa', function() {
    let phoneNumber = $('#konfirmasi-no-telepon').val().replace(/\D/g, '');
    
    // Convert phone number format if needed (0 â†’ 62)
    if (phoneNumber.startsWith('0')) {
        phoneNumber = '62' + phoneNumber.substring(1);
    }
    // Make sure it starts with 62 if not already
    else if (!phoneNumber.startsWith('62')) {
        phoneNumber = '62' + phoneNumber;
    }
    
    const message = encodeURIComponent($('#konfirmasi-pesan').val());
    
    if (phoneNumber) {
        // Open WhatsApp with the message in a new tab
        window.open(`https://wa.me/${phoneNumber}?text=${message}`, '_blank');
        $('#modalKonfirmasi').modal('hide');
    } else {
        alert('Nomor telepon tidak valid');
    }
});

// Click lab icon inside table row (outside of other handlers)
$(document).on('click','.lab-icon', function(e){
    e.preventDefault();
    const visitationId = $(this).data('visitation-id');
    if(!visitationId) return;
    ensureRawatJalanCommonModalsLoaded().done(function(){
        $('#modalLabPermintaanList-sub').text('Pemeriksaan lab untuk kunjungan ini');
        $('#modalLabPermintaanList').modal('show');
        $('#lab-permintaan-list-content').html(rjModal.loading());
        const labVisitationUrlTemplate = '{{ route('erm.rawatjalans.labpermintaan.visitation',['visitationId'=>'__VID__']) }}';
        const labVisitationUrl = labVisitationUrlTemplate.replace('__VID__', visitationId);
        $.get(labVisitationUrl, function(res){
            if(res.data && res.data.length){
                $('#lab-permintaan-list-content').html(rjRenderLabList([{ pasien: null, diminta: (res.data[0] || {}).requested_at, ditunggu: (res.meta || {}).ditunggu, tests: res.data.map(function (t) {
                    return { name: t.lab_test, status: t.status, processed_at: t.processed_at, completed_at: t.completed_at, durasi: t.process_time_human };
                }) }]));
            } else {
                $('#lab-permintaan-list-content').html(rjModal.empty('fas fa-vials', 'Belum ada permintaan lab untuk kunjungan ini.'));
            }
        }).fail(function(){
            $('#lab-permintaan-list-content').html(rjModal.error('Gagal memuat data permintaan lab.'));
            console.error('Failed to fetch lab permintaan visitation', visitationId);
        });
    });
});

// Function to update statistics
function updateStats() {
    // Get current filter values
    let startDate = $('#filter_start_date').val();
    let endDate = $('#filter_end_date').val();
    let filterDokter = getRawatJalanDokterFilterValue();
    let filterKlinik = getRawatJalanKlinikFilterValue();

    // Make AJAX request to get updated stats and return the jqXHR for callers
    return $.get('{{ route("erm.rawatjalans.stats") }}', {
        start_date: startDate,
        end_date: endDate,
        dokter_id: filterDokter,
        klinik_id: filterKlinik
    }, function(stats) {
        // Side counters of the Alur Pelayanan strip (the stage counts come from AlurPelayanan)
        $('#stat-dibatalkan').text(stats.dibatalkan);
        $('#stat-rujuk').text(typeof stats.rujuk !== 'undefined' ? stats.rujuk : 0);
        $('#stat-lab-permintaan').text(typeof stats.lab_permintaan !== 'undefined' ? stats.lab_permintaan : 0);
    }).fail(function(jqXHR, textStatus, errorThrown) {
        console.error('Failed to update statistics', textStatus, errorThrown, jqXHR);
    });
}


});

// Batalkan Kunjungan
function batalkanKunjungan(visitationId, btn) {
    Swal.fire({
        title: 'Batalkan Kunjungan?',
        text: 'Status kunjungan akan diubah menjadi dibatalkan.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Ya, Batalkan',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.value) {
            $.ajax({
                url: '/erm/rawatjalans/batalkan',
                method: 'POST',
                data: {
                    _token: rjCsrf(),
                    visitation_id: visitationId
                },
                success: function(res) {
                    // Remove row from datatable
                    $('#rawatjalan-table').DataTable().ajax.reload();
                    Swal.fire('Dibatalkan!', 'Kunjungan berhasil dibatalkan.', 'success');
                },
                error: function() {
                    Swal.fire('Gagal', 'Terjadi kesalahan.', 'error');
                }
            });
        }
    });
}

// Edit Kunjungan
function editAntrian(payload) {
    ensureRawatJalanCommonModalsLoaded().done(function () {
        payload = payload || {};
        initializeEditAntrianSelect2();
        $('#edit-antrian-visitation-id').val(payload.visitation_id || '');
        $('#edit-antrian-klinik-id').val(payload.klinik_id || '').trigger('change.select2');
        $('#edit-antrian-tanggal').val(payload.tanggal_visitation || '');
        $('#edit-antrian-metode-bayar').val(payload.metode_bayar_id || '').trigger('change.select2');
        $('#edit-antrian-no').val(payload.no_antrian || '');
        $('#edit-antrian-waktu').val(payload.waktu_kunjungan || '');

        loadEditAntrianDokters(payload.klinik_id, payload.dokter_id, payload.spesialisasi_id).always(function () {
            $('#modalEditAntrian').modal('show');
        });
    });
}

// dokter id => spesialisasi [{id, nama}] in the klinik picked in the edit modal
var editAntrianDokterSpesialisasis = {};

function renderEditAntrianSpesialisasi(selectedSpesialisasiId) {
    var options = editAntrianDokterSpesialisasis[$('#edit-antrian-dokter').val()] || [];
    var $select = $('#edit-antrian-spesialisasi').empty();
    // One spesialisasi = plain text under Dokter; a dropdown only when there is a real choice
    $('#edit-antrian-spesialisasi-group').toggleClass('d-none', options.length < 2);
    $('#edit-antrian-spesialisasi-text').text(options.length === 1 ? options[0].nama : '');

    if (!options.length) {
        $select.append('<option value="">' + ($('#edit-antrian-dokter').val() ? '-' : 'Pilih dokter dulu') + '</option>').prop('disabled', true);
        return;
    }

    $.each(options, function (index, s) {
        $select.append($('<option>').val(s.id).text(s.nama));
    });
    var selected = options.some(function (s) { return String(s.id) === String(selectedSpesialisasiId); })
        ? selectedSpesialisasiId
        : options[0].id;
    // Only a choice to make when the dokter holds several spesialisasi in this klinik
    $select.val(String(selected)).prop('disabled', options.length < 2);
}

$(document).on('change', '#edit-antrian-klinik-id', function () {
    // Keeps the dokter when they also practise in the new klinik
    loadEditAntrianDokters($(this).val(), $('#edit-antrian-dokter').val(), $('#edit-antrian-spesialisasi').val());
});

$(document).on('change', '#edit-antrian-dokter', function () {
    renderEditAntrianSpesialisasi($('#edit-antrian-spesialisasi').val());
});

function initializeEditAntrianSelect2() {
    var $modal = $('#modalEditAntrian');
    if (!$modal.length || typeof $.fn.select2 !== 'function') {
        return;
    }

    $modal.find('.select2-edit-antrian').each(function () {
        var $select = $(this);
        if ($select.hasClass('select2-hidden-accessible')) {
            return;
        }

        $select.select2({
            width: '100%',
            dropdownParent: $modal
        });
    });
}

function loadEditAntrianDokters(klinikId, selectedDokterId, selectedSpesialisasiId) {
    var $dokterSelect = $('#edit-antrian-dokter');

    function escapeOptionValue(value) {
        return $('<div>').text(value == null ? '' : String(value)).html();
    }

    $dokterSelect.empty().append('<option value="">Pilih Dokter</option>').trigger('change.select2');
    editAntrianDokterSpesialisasis = {};
    renderEditAntrianSpesialisasi();

    if (!klinikId) {
        return $.Deferred().resolve().promise();
    }

    return $.ajax({
        url: '/get-dokters/' + encodeURIComponent(klinikId),
        type: 'GET',
        data: selectedDokterId ? { include: selectedDokterId } : {} // keep the current dokter even when nonaktif
    }).done(function (data) {
        $dokterSelect.empty().append('<option value="">Pilih Dokter</option>');

        if (Array.isArray(data)) {
            $.each(data, function (index, dokter) {
                var dokterName = dokter && dokter.user && dokter.user.name ? dokter.user.name : 'Unknown Doctor';
                var spesialisNama = Array.isArray(dokter.spesialisasis) && dokter.spesialisasis.length
                    ? dokter.spesialisasis.map(function (s) { return s.nama; }).join(' / ')
                    : (dokter && dokter.spesialisasi && dokter.spesialisasi.nama ? dokter.spesialisasi.nama : '');
                var spesialis = spesialisNama ? ' - ' + spesialisNama : '';
                editAntrianDokterSpesialisasis[dokter.id] = Array.isArray(dokter.spesialisasis) && dokter.spesialisasis.length
                    ? dokter.spesialisasis
                    : (dokter.spesialisasi ? [dokter.spesialisasi] : []);
                $dokterSelect.append('<option value="' + escapeOptionValue(dokter.id) + '">' + escapeOptionValue(dokterName + spesialis) + '</option>');
            });
        }

        $dokterSelect.val(selectedDokterId || '').trigger('change.select2');
        renderEditAntrianSpesialisasi(selectedSpesialisasiId);
    }).fail(function () {
        $dokterSelect.empty().append('<option value="">Pilih Dokter</option>').trigger('change.select2');
        renderEditAntrianSpesialisasi();
        Swal.fire('Error', 'Gagal mengambil daftar dokter untuk klinik ini.', 'error');
    });
}

function openRescheduleModal(visitationId, namaPasien, pasienId) {
    $('#modalReschedule').modal('show');
    $('#reschedule-visitation-id').val(visitationId);
    $('#reschedule-pasien-id').val(pasienId);
    $('#reschedule-nama-pasien').val(namaPasien);
}

function openKonfirmasiModal(namaPasien, telepon, dokterNama, tanggalKunjungan, noAntrian, gender, tanggalLahir) {
    if (!$('#modalKonfirmasi').length) {
        ensureRawatJalanCommonModalsLoaded().done(function(){
            openKonfirmasiModal(namaPasien, telepon, dokterNama, tanggalKunjungan, noAntrian, gender, tanggalLahir);
        });
        return;
    }
    $('#konfirmasi-nama-pasien').val(namaPasien);
    $('#konfirmasi-no-telepon').val(telepon);
    
    // Calculate age based on tanggal_lahir
    let age = 0;
    if (tanggalLahir) {
        const birthDate = new Date(tanggalLahir);
        const today = new Date();
        age = today.getFullYear() - birthDate.getFullYear();
        const monthDiff = today.getMonth() - birthDate.getMonth();
        if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birthDate.getDate())) {
            age--;
        }
    }
    
    // Determine the appropriate honorific based on gender and age
    let honorific = '';
    if (age < 17) {
        honorific = 'Adik';
    } else if (age < 30) {
        honorific = 'Kakak';
    } else if (gender === 'Laki-laki' || gender === 'L' || gender === 'M') {
        honorific = 'Bapak';
    } else if (gender === 'Perempuan' || gender === 'P' || gender === 'F') {
        honorific = 'Ibu';
    } else {
        honorific = 'Bapak/Ibu'; // Default if gender is unknown
    }
    
    // Format template message with patient data
    const templateMessage = $('#konfirmasi-pesan').val()
        .replace('%NAMA_PASIEN%', namaPasien)
        .replace('%PANGGILAN%', honorific)
        .replace('%TANGGAL_KUNJUNGAN%', tanggalKunjungan)
        .replace('%DOKTER%', dokterNama)
        .replace('%NO_ANTRIAN%', noAntrian);
    
    $('#konfirmasi-pesan').val(templateMessage);
    $('#modalKonfirmasi').modal('show');
}

// Lazy-load: Rawat Jalan common modals (Manage Pasien, Konfirmasi, Lab/Rujuk/Visitation, Merchandise, Metode Bayar)
var __rawatjalanCommonModalsUrl = "{{ route('erm.rawatjalans.modals.common') }}";
var __rawatjalanPatientVisitHistoryUrlTemplate = "{{ route('erm.rawatjalans.patientVisitHistory', ['pasienId' => '__PID__']) }}";
var __rawatjalanCommonModalsLoading = null;

function getRawatJalanTableInstance() {
    if (window.__rawatjalanTable) {
        return window.__rawatjalanTable;
    }

    if ($.fn.dataTable.isDataTable('#rawatjalan-table')) {
        window.__rawatjalanTable = $('#rawatjalan-table').DataTable();
        return window.__rawatjalanTable;
    }

    return null;
}

function reloadRawatJalanTable(preservePaging) {
    var dataTable = getRawatJalanTableInstance();

    if (!dataTable) {
        return;
    }

    dataTable.ajax.reload(null, preservePaging === undefined ? false : preservePaging);
}

// Warm up in idle time after the page settles, so the first click on a pen opens at once
$(window).on('load', function () {
    setTimeout(function () {
        ensureRawatJalanCommonModalsLoaded();
        manageAreaItems('/get-provinces');
    }, 1500);
});

function ensureRawatJalanCommonModalsLoaded() {
    if (
        $('#modalManagePasien').length &&
        $('#modalKonfirmasi').length &&
        $('#modalLabPermintaanList').length &&
        $('#modalRujukList').length &&
        $('#modalVisitationList').length &&
        $('#modalNotificationHistory').length &&
        $('#modalPasienMerch').length &&
        $('#modalMerchandiseStockOut').length &&
        $('#modalMetodeBayar').length &&
        $('#modalReferral').length &&
        $('#modalEditAntrian').length
    ) {
        return $.Deferred().resolve().promise();
    }

    if (__rawatjalanCommonModalsLoading) {
        return __rawatjalanCommonModalsLoading;
    }

    __rawatjalanCommonModalsLoading = $.get(__rawatjalanCommonModalsUrl)
        .done(function (html) {
            $('#modalManagePasien, #modalKonfirmasi, #modalLabPermintaanList, #modalRujukList, #modalVisitationList, #modalNotificationHistory, #modalPasienMerch, #modalMerchandiseStockOut, #modalMetodeBayar, #modalReferral, #modalEditAntrian').remove();
            $('body').append(html);
        })
        .always(function () {
            __rawatjalanCommonModalsLoading = null;
        });

    return __rawatjalanCommonModalsLoading;
}

$(document).on('click', '.btn-edit-antrian', function(e) {
    e.preventDefault();

    editAntrian({
        visitation_id: $(this).attr('data-visitation-id') || '',
        no_antrian: $(this).attr('data-no-antrian') || '',
        waktu_kunjungan: $(this).attr('data-waktu-kunjungan') || '',
        tanggal_visitation: $(this).attr('data-tanggal-visitation') || '',
        klinik_id: $(this).attr('data-klinik-id') || '',
        dokter_id: $(this).attr('data-dokter-id') || '',
        spesialisasi_id: $(this).attr('data-spesialisasi-id') || '',
        metode_bayar_id: $(this).attr('data-metode-bayar-id') || ''
    });
});

$(document).on('click', '.rawatjalan-visit-history-link', function(e) {
    e.preventDefault();

    var pasienId = $(this).data('pasien-id');
    var pasienNama = $(this).data('pasien-nama') || 'Pasien';

    if (!pasienId) {
        return;
    }

    ensureRawatJalanCommonModalsLoaded().done(function () {
        rjModal.identity('modalVisitationList', 'pasien', 'fas fa-history', 'Riwayat Kunjungan', pasienNama);
        $('#modalVisitationList').modal('show');
        $('#visitation-list-content').html('<div class="text-center"><span class="spinner-border"></span> Memuat riwayat kunjungan...</div>');

        $.ajax({
            url: __rawatjalanPatientVisitHistoryUrlTemplate.replace('__PID__', pasienId),
            method: 'GET',
            success: function(res) {
                if (res.data && res.data.length > 0) {
                    var html = '<table class="table table-bordered table-sm"><thead><tr><th>Tanggal Kunjungan</th><th>Dokter</th><th>Klinik</th><th>No Antrian</th><th>Metode Bayar</th></tr></thead><tbody>';

                    res.data.forEach(function(item) {
                        html += '<tr>'
                            + '<td>' + (item.tanggal || '-') + '</td>'
                            + '<td>' + (item.dokter_nama || '-') + '</td>'
                            + '<td>' + (item.klinik_nama || '-') + '</td>'
                            + '<td>' + (item.no_antrian || '-') + '</td>'
                            + '<td>' + (item.metode_bayar || '-') + '</td>'
                            + '</tr>';
                    });

                    html += '</tbody></table>';
                    $('#visitation-list-content').html(html);
                } else {
                    $('#visitation-list-content').html('<div class="text-center">Belum ada riwayat kunjungan.</div>');
                }
            },
            error: function() {
                $('#visitation-list-content').html('<div class="text-danger text-center">Gagal memuat riwayat kunjungan.</div>');
            }
        });
    });
});

// Lazy-load: Screening Batuk modals
var __screeningBatukModalsUrl = "{{ route('erm.rawatjalans.modals.screeningBatuk') }}";
var __screeningBatukModalsLoading = null;
function ensureScreeningBatukModalsLoaded() {
    if ($('#modalScreeningBatuk').length && $('#modalViewScreeningBatuk').length) {
        return $.Deferred().resolve().promise();
    }

    if (__screeningBatukModalsLoading) {
        return __screeningBatukModalsLoading;
    }

    __screeningBatukModalsLoading = $.get(__screeningBatukModalsUrl)
        .done(function (html) {
            $('#modalScreeningBatuk, #modalViewScreeningBatuk').remove();
            $('body').append(html);
        })
        .always(function () {
            __screeningBatukModalsLoading = null;
        });

    return __screeningBatukModalsLoading;
}

// Lazy-load: Screening Vaksin modals
var __screeningVaksinModalsUrl = "{{ route('erm.rawatjalans.modals.screeningVaksin') }}";
var __screeningVaksinModalsLoading = null;
function ensureScreeningVaksinModalsLoaded() {
    if ($('#modalScreeningVaksin').length && $('#modalViewScreeningVaksin').length) {
        return $.Deferred().resolve().promise();
    }

    if (__screeningVaksinModalsLoading) {
        return __screeningVaksinModalsLoading;
    }

    __screeningVaksinModalsLoading = $.get(__screeningVaksinModalsUrl)
        .done(function (html) {
            $('#modalScreeningVaksin, #modalViewScreeningVaksin').remove();
            $('body').append(html);
        })
        .always(function () {
            __screeningVaksinModalsLoading = null;
        });

    return __screeningVaksinModalsLoading;
}

function openScreeningBatukModal(visitationId, editMode) {
    ensureScreeningBatukModalsLoaded().done(function(){
        $('#screening-visitation-id').val(visitationId);
        $('#screening-edit-mode').val(editMode ? 'true' : 'false');
        $('#form-screening-batuk tr.table-warning').removeClass('table-warning');

        if (editMode) {
            loadScreeningDataForEdit(visitationId);
            $('#screening-modal-title').text('Edit Screening Batuk');
            $('#screening-btn-text').text('Update Screening');
        } else {
            // Every question starts at "Tidak"; the perawat only changes the ones that apply
            $('#form-screening-batuk')[0].reset();
            $('#form-screening-batuk input[type="radio"]').prop('checked', false);
            $('#form-screening-batuk input[type="radio"][value="tidak"]').prop('checked', true);
            $('#form-screening-batuk tr.table-warning').removeClass('table-warning');
            $('#screening-modal-title').text('Screening Batuk');
            $('#screening-btn-text').text('Simpan & Lanjutkan');
            $('#screening-id').val('');
        }

        $('#modalScreeningBatuk').modal('show');
    });
}

function openScreeningVaksinModal(visitationId, editMode) {
    ensureScreeningVaksinModalsLoaded().done(function(){
        $('#screening-vaksin-visitation-id').val(visitationId);
        $('#screening-vaksin-edit-mode').val(editMode ? 'true' : 'false');
        $('#form-screening-vaksin tr.table-warning').removeClass('table-warning');
        $('#rencana_vaksin_screening_vaksin').removeClass('is-invalid');

        if (editMode) {
            loadScreeningVaksinDataForEdit(visitationId);
            $('#screening-vaksin-modal-title').text('Edit Screening Vaksin');
            $('#screening-vaksin-btn-text').text('Update Screening');
        } else {
            // No pre-selected answers: the perawat must answer every question
            $('#form-screening-vaksin')[0].reset();
            $('#form-screening-vaksin input[type="radio"]').prop('checked', false);
            $('#form-screening-vaksin tr.table-warning').removeClass('table-warning');
            $('#screening-vaksin-modal-title').text('Screening Vaksin');
            $('#screening-vaksin-btn-text').text('Simpan Screening');
            $('#screening-vaksin-id').val('');
        }

        $('#modalScreeningVaksin').modal('show');
    });
}

$(document).on('submit', '#form-edit-antrian', function(e){
    e.preventDefault();

    var visitationId = $('#edit-antrian-visitation-id').val();
    var tanggalKunjungan = $('#edit-antrian-tanggal').val();
    var klinikId = $('#edit-antrian-klinik-id').val();
    var dokterId = $('#edit-antrian-dokter').val();
    var spesialisasiId = $('#edit-antrian-spesialisasi').val() || '';
    var metodeBayarId = $('#edit-antrian-metode-bayar').val();
    var noAntrian = $('#edit-antrian-no').val();
    var waktuKunjungan = $('#edit-antrian-waktu').val();

    if (!tanggalKunjungan) {
        Swal.fire('Error', 'Tanggal kunjungan wajib diisi', 'warning');
        return;
    }

    if (!klinikId) {
        Swal.fire('Error', 'Klinik wajib dipilih', 'warning');
        return;
    }

    if (!dokterId) {
        Swal.fire('Error', 'Dokter wajib dipilih', 'warning');
        return;
    }

    if (!metodeBayarId) {
        Swal.fire('Error', 'Metode bayar wajib dipilih', 'warning');
        return;
    }

    if (!noAntrian || parseInt(noAntrian, 10) < 1) {
        Swal.fire('Error', 'Nomor antrian tidak valid', 'warning');
        return;
    }

    $.ajax({
        url: '/erm/rawatjalans/edit-antrian',
        method: 'POST',
        data: {
            _token: rjCsrf(),
            visitation_id: visitationId,
            tanggal_visitation: tanggalKunjungan,
            klinik_id: klinikId,
            dokter_id: dokterId,
            spesialisasi_id: spesialisasiId,
            metode_bayar_id: metodeBayarId,
            no_antrian: noAntrian,
            waktu_kunjungan: waktuKunjungan
        },
        success: function(res) {
            $('#modalEditAntrian').modal('hide');
            $('#rawatjalan-table').DataTable().ajax.reload();
            Swal.fire('Berhasil', 'Data kunjungan berhasil diubah.' + (res && res.pesan ? ' ' + res.pesan : ''), res && res.pesan ? 'info' : 'success');
        },
        error: function(xhr) {
            Swal.fire('Gagal', (xhr.responseJSON && xhr.responseJSON.message) || 'Terjadi kesalahan.', 'error');
        }
    });
});

$(document).on('click', '#btn-batalkan-kunjungan-modal', function(){
    var visitationId = $('#edit-antrian-visitation-id').val();
    $('#modalEditAntrian').modal('hide');
    batalkanKunjungan(visitationId);
});

// Load existing screening data for editing
function loadScreeningDataForEdit(visitationId) {
    $.ajax({
        url: '{{ url("erm/screening/batuk") }}/' + visitationId,
        method: 'GET',
        success: function(res) {
            if (res.success && res.data) {
                const data = res.data;
                $('#screening-id').val(data.id);
                
                // Populate form fields
                populateScreeningForm(data);
            } else {
                console.error('No screening data found');
                Swal.fire({
                    title: 'Error',
                    text: 'Data screening tidak ditemukan.',
                    icon: 'error',
                    confirmButtonText: 'OK'
                });
            }
        },
        error: function(xhr) {
            console.error('Error loading screening data:', xhr);
            Swal.fire({
                title: 'Error',
                text: 'Gagal memuat data screening.',
                icon: 'error',
                confirmButtonText: 'OK'
            });
        }
    });
}

// Populate screening form with existing data
function populateScreeningForm(data) {
    // Sesi Gejala
    $('input[name="demam_badan_panas"][value="' + data.demam_badan_panas + '"]').prop('checked', true);
    $('input[name="batuk_pilek"][value="' + data.batuk_pilek + '"]').prop('checked', true);
    $('input[name="sesak_nafas"][value="' + data.sesak_nafas + '"]').prop('checked', true);
    $('input[name="kontak_covid"][value="' + data.kontak_covid + '"]').prop('checked', true);
    $('input[name="perjalanan_luar_negeri"][value="' + data.perjalanan_luar_negeri + '"]').prop('checked', true);
    
    // Sesi Faktor Resiko
    $('input[name="riwayat_perjalanan"][value="' + data.riwayat_perjalanan + '"]').prop('checked', true);
    $('input[name="kontak_erat_covid"][value="' + data.kontak_erat_covid + '"]').prop('checked', true);
    $('input[name="faskes_covid"][value="' + data.faskes_covid + '"]').prop('checked', true);
    $('input[name="kontak_hewan"][value="' + data.kontak_hewan + '"]').prop('checked', true);
    $('input[name="riwayat_demam"][value="' + data.riwayat_demam + '"]').prop('checked', true);
    $('input[name="riwayat_kontak_luar_negeri"][value="' + data.riwayat_kontak_luar_negeri + '"]').prop('checked', true);
    
    // Sesi Tools Screening Batuk
    $('input[name="riwayat_pengobatan_tb"][value="' + data.riwayat_pengobatan_tb + '"]').prop('checked', true);
    $('input[name="sedang_pengobatan_tb"][value="' + data.sedang_pengobatan_tb + '"]').prop('checked', true);
    $('input[name="batuk_demam"][value="' + data.batuk_demam + '"]').prop('checked', true);
    $('input[name="nafsu_makan_menurun"][value="' + data.nafsu_makan_menurun + '"]').prop('checked', true);
    $('input[name="bb_turun"][value="' + data.bb_turun + '"]').prop('checked', true);
    $('input[name="keringat_malam"][value="' + data.keringat_malam + '"]').prop('checked', true);
    $('input[name="sesak_nafas_tb"][value="' + data.sesak_nafas_tb + '"]').prop('checked', true);
    $('input[name="kontak_erat_tb"][value="' + data.kontak_erat_tb + '"]').prop('checked', true);
    $('input[name="hasil_rontgen"][value="' + data.hasil_rontgen + '"]').prop('checked', true);
    
    // Catatan
    $('#catatan_screening').val(data.catatan || '');
}

function loadScreeningVaksinDataForEdit(visitationId) {
    $.ajax({
        url: '{{ url("erm/screening/vaksin") }}/' + visitationId,
        method: 'GET',
        success: function(res) {
            if (res.success && res.data) {
                const data = res.data;
                $('#screening-vaksin-id').val(data.id);
                populateScreeningVaksinForm(data);
            } else {
                Swal.fire({
                    title: 'Error',
                    text: 'Data screening vaksin tidak ditemukan.',
                    icon: 'error',
                    confirmButtonText: 'OK'
                });
            }
        },
        error: function(xhr) {
            console.error('Error loading screening vaksin data:', xhr);
            Swal.fire({
                title: 'Error',
                text: 'Gagal memuat data screening vaksin.',
                icon: 'error',
                confirmButtonText: 'OK'
            });
        }
    });
}

function populateScreeningVaksinForm(data) {
    $('input[name="sakit_hari_ini"][value="' + data.sakit_hari_ini + '"]').prop('checked', true);
    $('input[name="alergi_obat_makanan_vaksin"][value="' + data.alergi_obat_makanan_vaksin + '"]').prop('checked', true);
    $('input[name="efek_samping_vaksin_berat"][value="' + data.efek_samping_vaksin_berat + '"]').prop('checked', true);
    $('input[name="gangguan_kekebalan_tubuh"][value="' + data.gangguan_kekebalan_tubuh + '"]').prop('checked', true);
    $('input[name="obat_steroid_atau_terapi"][value="' + data.obat_steroid_atau_terapi + '"]').prop('checked', true);
    $('input[name="transfusi_darah_atau_imunoglobulin"][value="' + data.transfusi_darah_atau_imunoglobulin + '"]').prop('checked', true);
    $('input[name="hamil_atau_rencana_hamil"][value="' + data.hamil_atau_rencana_hamil + '"]').prop('checked', true);
    $('input[name="vaksinasi_4_minggu_terakhir"][value="' + data.vaksinasi_4_minggu_terakhir + '"]').prop('checked', true);
    $('#rencana_vaksin_screening_vaksin').val(data.rencana_vaksin || '');
    $('#catatan_screening_vaksin').val(data.catatan || '');
}

// Event handler for screening button using data attribute
$(document).on('click', '.screening-btn', function(e) {
    e.preventDefault();
    const visitationId = $(this).data('visitation-id');
    console.log('Opening screening modal for visitation ID from data attribute:', visitationId);
    ensureScreeningBatukModalsLoaded().done(function(){
        openScreeningBatukModal(visitationId, false);
    }).fail(function(){
        Swal.fire({ title: 'Terjadi Kesalahan', text: 'Gagal memuat form Screening Batuk.', icon: 'error', confirmButtonText: 'OK' });
    });
});

$(document).on('click', '.screening-vaksin-btn', function(e) {
    e.preventDefault();
    const visitationId = $(this).data('visitation-id');
    ensureScreeningVaksinModalsLoaded().done(function(){
        openScreeningVaksinModal(visitationId, false);
    }).fail(function(){
        Swal.fire({ title: 'Terjadi Kesalahan', text: 'Gagal memuat form Screening Vaksin.', icon: 'error', confirmButtonText: 'OK' });
    });
});

// Event handler for edit screening button
$(document).on('click', '#btn-edit-screening', function(e) {
    e.preventDefault();
    const visitationId = $('#screening-visitation-id').val();
    console.log('Editing screening for visitation ID:', visitationId);
    
    // Close view modal first
    $('#modalViewScreeningBatuk').modal('hide');
    
    // Open edit modal after a short delay to ensure smooth transition
    setTimeout(function() {
        openScreeningBatukModal(visitationId, true);
    }, 300);
});

$(document).on('click', '#btn-edit-screening-vaksin', function(e) {
    e.preventDefault();
    const visitationId = $('#screening-vaksin-visitation-id').val();
    $('#modalViewScreeningVaksin').modal('hide');

    setTimeout(function() {
        openScreeningVaksinModal(visitationId, true);
    }, 300);
});

// Handle Screening Batuk Form Submission
$(document).on('click', '#btn-simpan-screening', function() {
    // Validate that all required radio buttons are selected
    let isValid = true;
    const requiredFields = [
        // Sesi Gejala
        'demam_badan_panas', 'batuk_pilek', 'sesak_nafas', 'kontak_covid', 'perjalanan_luar_negeri',
        // Sesi Faktor Resiko
        'riwayat_perjalanan', 'kontak_erat_covid', 'faskes_covid', 'kontak_hewan', 'riwayat_demam', 'riwayat_kontak_luar_negeri',
        // Sesi Tools Screening Batuk
        'riwayat_pengobatan_tb', 'sedang_pengobatan_tb', 'batuk_demam', 'nafsu_makan_menurun', 'bb_turun', 'keringat_malam', 'sesak_nafas_tb', 'kontak_erat_tb', 'hasil_rontgen'
    ];
    
    const unanswered = findUnansweredScreening('#form-screening-batuk', requiredFields);
    if (unanswered > 0) {
        isValid = false;
        Swal.fire({
            title: 'Lengkapi Form',
            text: unanswered + ' pertanyaan screening batuk belum dijawab (ditandai kuning).',
            icon: 'warning',
            confirmButtonText: 'OK'
        });
        return;
    }
    
    const visitationId = $('#screening-visitation-id').val();
    const editMode = $('#screening-edit-mode').val() === 'true';
    const screeningId = $('#screening-id').val();
    const formData = $('#form-screening-batuk').serialize();
    
    console.log('Visitation ID:', visitationId);
    console.log('Edit Mode:', editMode);
    console.log('Screening ID:', screeningId);
    console.log('Form Data:', formData);
    
    // Determine URL and method based on edit mode
    let url = '{{ route("erm.screening.batuk.store") }}';
    let method = 'POST';
    let additionalData = '&_token=' + encodeURIComponent(rjCsrf());
    
    if (editMode && screeningId) {
        url = '{{ url("erm/screening/batuk/update") }}/' + screeningId;
        method = 'PUT';
        additionalData = '&_token=' + encodeURIComponent(rjCsrf()) + '&_method=PUT';
    }
    
    // Save or update screening data via AJAX
    $.ajax({
        url: url,
        method: method,
        data: formData + additionalData,
        success: function(res) {
            console.log('Success response:', res);
            $('#modalScreeningBatuk').modal('hide');
            
            // Show success notification
            Swal.fire({
                title: 'Berhasil!',
                text: editMode ? 'Data screening batuk berhasil diperbarui.' : 'Data screening batuk berhasil disimpan. Akan dialihkan ke halaman asesmen perawat.',
                icon: 'success',
                timer: editMode ? 2000 : 2000,
                timerProgressBar: true,
                showConfirmButton: false,
                allowOutsideClick: false,
                allowEscapeKey: false
            }).then(() => {
                if (editMode) {
                    // Refresh datatable for edit mode
                    reloadRawatJalanTable(false);
                } else {
                    // Redirect to asesmen perawat create page for new entries
                    window.location.href = '{{ url("erm/asesmenperawat") }}/' + visitationId + '/create';
                }
            });
        },
        error: function(xhr) {
            console.error('Error saving screening data:', xhr);
            console.error('Response text:', xhr.responseText);
            
            let errorMessage = editMode ? 'Gagal memperbarui data screening. Silakan coba lagi.' : 'Gagal menyimpan data screening. Silakan coba lagi.';
            if (xhr.responseJSON && xhr.responseJSON.message) {
                errorMessage = xhr.responseJSON.message;
            }
            
            Swal.fire({
                title: 'Terjadi Kesalahan',
                text: errorMessage,
                icon: 'error',
                confirmButtonText: 'OK'
            });
        }
    });
});

// Marks unanswered screening questions (table row turns yellow) and returns how many there are
function findUnansweredScreening(formSelector, fields) {
    let count = 0;
    fields.forEach(function(field) {
        const $inputs = $(formSelector + ' input[name="' + field + '"]');
        const answered = $inputs.filter(':checked').length > 0;
        $inputs.first().closest('tr').toggleClass('table-warning', !answered);
        if (!answered) count++;
    });
    return count;
}

// An answered question loses its yellow mark
$(document).on('change', '#form-screening-batuk input[type="radio"], #form-screening-vaksin input[type="radio"]', function() {
    $(this).closest('tr').removeClass('table-warning');
});
$(document).on('input', '#rencana_vaksin_screening_vaksin', function() {
    $(this).toggleClass('is-invalid', !($(this).val() || '').trim());
});

$(document).on('click', '#btn-simpan-screening-vaksin', function() {
    let isValid = true;
    const requiredFields = [
        'sakit_hari_ini',
        'alergi_obat_makanan_vaksin',
        'efek_samping_vaksin_berat',
        'gangguan_kekebalan_tubuh',
        'obat_steroid_atau_terapi',
        'transfusi_darah_atau_imunoglobulin',
        'hamil_atau_rencana_hamil',
        'vaksinasi_4_minggu_terakhir'
    ];

    const unanswered = findUnansweredScreening('#form-screening-vaksin', requiredFields);
    const $rencanaVaksin = $('#rencana_vaksin_screening_vaksin');
    const rencanaKosong = !($rencanaVaksin.val() || '').trim();
    $rencanaVaksin.toggleClass('is-invalid', rencanaKosong);

    if (unanswered > 0 || rencanaKosong) {
        isValid = false;
        const missing = [];
        if (unanswered > 0) missing.push(unanswered + ' pertanyaan belum dijawab (ditandai kuning)');
        if (rencanaKosong) missing.push('rencana vaksin belum diisi');
        Swal.fire({
            title: 'Lengkapi Form',
            text: 'Screening vaksin: ' + missing.join(', ') + '.',
            icon: 'warning',
            confirmButtonText: 'OK'
        });
        return;
    }

    const editMode = $('#screening-vaksin-edit-mode').val() === 'true';
    const screeningId = $('#screening-vaksin-id').val();
    const formData = $('#form-screening-vaksin').serialize();

    let url = '{{ route("erm.screening.vaksin.store") }}';
    let method = 'POST';
    let additionalData = '&_token=' + encodeURIComponent(rjCsrf());

    if (editMode && screeningId) {
        url = '{{ url("erm/screening/vaksin/update") }}/' + screeningId;
        method = 'PUT';
        additionalData = '&_token=' + encodeURIComponent(rjCsrf()) + '&_method=PUT';
    }

    $.ajax({
        url: url,
        method: method,
        data: formData + additionalData,
        success: function(res) {
            $('#modalScreeningVaksin').modal('hide');
            // New screening on a Vaksin visit: continue to the next step, like screening batuk -> asesmen perawat
            const nextUrl = !editMode && res && res.next_url ? res.next_url : null;
            Swal.fire({
                title: 'Berhasil!',
                text: editMode
                    ? 'Data screening vaksin berhasil diperbarui.'
                    : 'Data screening vaksin berhasil disimpan.' + (nextUrl ? ' Akan dialihkan ke ' + res.next_label + '.' : ''),
                icon: 'success',
                timer: 2000,
                timerProgressBar: true,
                showConfirmButton: false,
                allowOutsideClick: false,
                allowEscapeKey: false
            }).then(function() {
                if (nextUrl) {
                    window.location.href = nextUrl;
                } else {
                    reloadRawatJalanTable(false);
                }
            });
        },
        error: function(xhr) {
            let errorMessage = editMode ? 'Gagal memperbarui data screening vaksin. Silakan coba lagi.' : 'Gagal menyimpan data screening vaksin. Silakan coba lagi.';
            if (xhr.responseJSON && xhr.responseJSON.message) {
                errorMessage = xhr.responseJSON.message;
            }

            Swal.fire({
                title: 'Terjadi Kesalahan',
                text: errorMessage,
                icon: 'error',
                confirmButtonText: 'OK'
            });
        }
    });
});

// Event handler for view screening button
$(document).on('click', '.view-screening-btn', function(e) {
    e.preventDefault();
    const visitationId = $(this).data('visitation-id');
    console.log('Viewing screening data for visitation ID:', visitationId);

    ensureScreeningBatukModalsLoaded().done(function(){
        // Store visitation ID for edit button
        $('#screening-visitation-id').val(visitationId);

        // Fetch and display screening data
        $.ajax({
            url: '{{ url("erm/screening/batuk") }}/' + visitationId,
            method: 'GET',
            success: function(res) {
                if (res.success) {
                    displayScreeningData(res.data);
                    $('#modalViewScreeningBatuk').modal('show');
                } else {
                    Swal.fire({
                        title: 'Error',
                        text: res.message,
                        icon: 'error',
                        confirmButtonText: 'OK'
                    });
                }
            },
            error: function(xhr) {
                console.error('Error fetching screening data:', xhr);
                Swal.fire({
                    title: 'Terjadi Kesalahan',
                    text: 'Gagal mengambil data screening batuk.',
                    icon: 'error',
                    confirmButtonText: 'OK'
                });
            }
        });
    }).fail(function(){
        Swal.fire({ title: 'Terjadi Kesalahan', text: 'Gagal memuat modal Screening Batuk.', icon: 'error', confirmButtonText: 'OK' });
    });
});

$(document).on('click', '.view-screening-vaksin-btn', function(e) {
    e.preventDefault();
    const visitationId = $(this).data('visitation-id');

    ensureScreeningVaksinModalsLoaded().done(function(){
        $('#screening-vaksin-visitation-id').val(visitationId);

        $.ajax({
            url: '{{ url("erm/screening/vaksin") }}/' + visitationId,
            method: 'GET',
            success: function(res) {
                if (res.success) {
                    displayScreeningVaksinData(res.data);
                    $('#modalViewScreeningVaksin').modal('show');
                } else {
                    Swal.fire({
                        title: 'Error',
                        text: res.message,
                        icon: 'error',
                        confirmButtonText: 'OK'
                    });
                }
            },
            error: function(xhr) {
                console.error('Error fetching screening vaksin data:', xhr);
                Swal.fire({
                    title: 'Terjadi Kesalahan',
                    text: 'Gagal mengambil data screening vaksin.',
                    icon: 'error',
                    confirmButtonText: 'OK'
                });
            }
        });
    }).fail(function(){
        Swal.fire({ title: 'Terjadi Kesalahan', text: 'Gagal memuat modal Screening Vaksin.', icon: 'error', confirmButtonText: 'OK' });
    });
});

// Function to display screening data in modal
function displayScreeningData(data) {
    // Helper function to convert value to readable text with proper styling
    function getReadableValue(value) {
        if (value === 'ya') {
            return '<span class="badge badge-danger">Ya</span>';
        } else {
            return '<span class="badge badge-success">Tidak</span>';
        }
    }
    
    // Sesi Gejala
    $('#view-demam-badan-panas').html(getReadableValue(data.demam_badan_panas));
    $('#view-batuk-pilek').html(getReadableValue(data.batuk_pilek));
    $('#view-sesak-nafas').html(getReadableValue(data.sesak_nafas));
    $('#view-kontak-covid').html(getReadableValue(data.kontak_covid));
    $('#view-perjalanan-luar-negeri').html(getReadableValue(data.perjalanan_luar_negeri));
    
    // Sesi Faktor Resiko
    $('#view-riwayat-perjalanan').html(getReadableValue(data.riwayat_perjalanan));
    $('#view-kontak-erat-covid').html(getReadableValue(data.kontak_erat_covid));
    $('#view-faskes-covid').html(getReadableValue(data.faskes_covid));
    $('#view-kontak-hewan').html(getReadableValue(data.kontak_hewan));
    $('#view-riwayat-demam').html(getReadableValue(data.riwayat_demam));
    $('#view-riwayat-kontak-luar-negeri').html(getReadableValue(data.riwayat_kontak_luar_negeri));
    
    // Sesi Tools Screening Batuk
    $('#view-riwayat-pengobatan-tb').html(getReadableValue(data.riwayat_pengobatan_tb));
    $('#view-sedang-pengobatan-tb').html(getReadableValue(data.sedang_pengobatan_tb));
    $('#view-batuk-demam').html(getReadableValue(data.batuk_demam));
    $('#view-nafsu-makan-menurun').html(getReadableValue(data.nafsu_makan_menurun));
    $('#view-bb-turun').html(getReadableValue(data.bb_turun));
    $('#view-keringat-malam').html(getReadableValue(data.keringat_malam));
    $('#view-sesak-nafas-tb').html(getReadableValue(data.sesak_nafas_tb));
    $('#view-kontak-erat-tb').html(getReadableValue(data.kontak_erat_tb));
    $('#view-hasil-rontgen').html(getReadableValue(data.hasil_rontgen));
    
    // Catatan
    $('#view-catatan').text(data.catatan || '-');
    
    // Created info
    const createdAt = new Date(data.created_at);
    $('#view-created-at').text(createdAt.toLocaleString('id-ID'));
}

function displayScreeningVaksinData(data) {
    function getReadableValue(value) {
        if (value === 'ya') {
            return '<span class="badge badge-danger">Ya</span>';
        }

        return '<span class="badge badge-success">Tidak</span>';
    }

    $('#view-vaksin-sakit-hari-ini').html(getReadableValue(data.sakit_hari_ini));
    $('#view-vaksin-alergi-obat-makanan-vaksin').html(getReadableValue(data.alergi_obat_makanan_vaksin));
    $('#view-vaksin-efek-samping-vaksin-berat').html(getReadableValue(data.efek_samping_vaksin_berat));
    $('#view-vaksin-gangguan-kekebalan-tubuh').html(getReadableValue(data.gangguan_kekebalan_tubuh));
    $('#view-vaksin-obat-steroid-atau-terapi').html(getReadableValue(data.obat_steroid_atau_terapi));
    $('#view-vaksin-transfusi-darah-atau-imunoglobulin').html(getReadableValue(data.transfusi_darah_atau_imunoglobulin));
    $('#view-vaksin-hamil-atau-rencana-hamil').html(getReadableValue(data.hamil_atau_rencana_hamil));
    $('#view-vaksin-vaksinasi-4-minggu-terakhir').html(getReadableValue(data.vaksinasi_4_minggu_terakhir));
    $('#view-vaksin-rencana-vaksin').text(data.rencana_vaksin || '-');
    $('#view-vaksin-catatan').text(data.catatan || '-');

    const createdAt = new Date(data.created_at);
    $('#view-vaksin-created-at').text(createdAt.toLocaleString('id-ID'));
}

// Manage Pasien modal handlers (mirrors pasien index behavior)
@include('erm.partials.merchandise_checklist_js')

function openManageModal(pasienId){
    if (!$('#modalManagePasien').length) {
        ensureRawatJalanCommonModalsLoaded().done(function(){
            openManageModal(pasienId);
        });
        return;
    }
    if (!pasienId) return;
    var $modal = $('#modalManagePasien');
    // Open right away (feels instant); the form fills in when the data is back
    var token = String(pasienId) + ':' + Date.now();
    $modal.data('pasien-id', pasienId).data('load-token', token).data('original', null);
    initManageAreaSelect2();
    $('#managePasienForm')[0].reset();
    setManageGender('Laki-laki');
    $('#managePasienNama').text('Memuat data pasien...');
    $('#managePasienId').text(pasienId);
    $modal.addClass('rj-loading');
    $('#saveManagePasien').prop('disabled', true);
    $modal.modal('show');

    $.when(
        $.get("{{ route('erm.pasien.show', '') }}/" + pasienId),
        loadManageAreaOptions('#manage_province', '/get-provinces', 'Pilih Provinsi')
    ).done(function(showResult){
        if ($modal.data('load-token') !== token) return; // another patient was opened meanwhile
        let resp = showResult[0];
        $('#manage_identity_document').val(resp.identity_document || 'ktp');
        $('#manage_identity_number').val(resp.identity_number || '');
        $('#manage_nama').val(resp.nama || '');
        $('#manage_tanggal_lahir').val(resp.tanggal_lahir || '');
        setManageGender(resp.gender || 'Laki-laki');
        $('#manage_alamat').val(resp.alamat || '');
        $('#manage_no_hp').val(resp.no_hp || '');
        $('#manage_status_pasien').val(resp.status_pasien || 'Regular');
        $('#manage_status_akses').val(resp.status_akses || 'normal');
        $('#manage_status_review').val(resp.status_review || 'belum');
        // remember what was loaded so saving only sends the fields that were changed
        let original = collectManagePasienFields();
        original.village = resp.village_id ? String(resp.village_id) : '';
        $modal.data('original', original);
        setManagePasienArea(resp.village);
        $('#managePasienNama').text(resp.nama || '-');
        $('#managePasienId').text(resp.id || pasienId);
        $modal.removeClass('rj-loading');
        $('#saveManagePasien').prop('disabled', false);
    }).fail(function(){
        if ($modal.data('load-token') !== token) return;
        $modal.modal('hide');
        Swal.fire({ icon: 'error', title: 'Gagal', text: 'Data pasien tidak dapat dimuat. Coba lagi.' });
    });
}

// Gender: two icon buttons; #manage_gender holds the value that is saved
function setManageGender(value){
    $('#manage_gender').val(value);
    $('#modalManagePasien .rj-gender-opt').each(function(){
        var on = $(this).attr('data-gender') === value;
        $(this).toggleClass('active', on).attr('aria-checked', on ? 'true' : 'false');
    });
}
$(document).on('click', '#modalManagePasien .rj-gender-opt', function(){
    setManageGender($(this).attr('data-gender'));
});

// Turn the four area selects into searchable Select2 inputs (once per modal instance)
function initManageAreaSelect2(){
    let $modal = $('#modalManagePasien');
    if (typeof $.fn.select2 !== 'function' || $('#manage_village').hasClass('select2-hidden-accessible')) return;

    [
        ['#manage_province', 'Pilih Provinsi'],
        ['#manage_regency', 'Pilih Kabupaten'],
        ['#manage_district', 'Pilih Kecamatan']
    ].forEach(function(cfg){
        $(cfg[0]).select2({ width: '100%', placeholder: cfg[1], allowClear: true, dropdownParent: $modal });
    });

    // Village searches server-side: across all of Indonesia, or within the chosen kecamatan
    $('#manage_village').select2({
        width: '100%',
        placeholder: 'Cari desa/kelurahan...',
        allowClear: true,
        dropdownParent: $modal,
        minimumInputLength: 0,
        language: {
            inputTooShort: function(){ return 'Ketik minimal 3 huruf'; },
            noResults: function(){
                return $('#manage_district').val() ? 'Desa tidak ditemukan' : 'Ketik minimal 3 huruf nama desa';
            },
            searching: function(){ return 'Mencari...'; }
        },
        ajax: {
            url: '/search-villages',
            dataType: 'json',
            delay: 300,
            data: function(params){
                return { q: params.term || '', district_id: $('#manage_district').val() || '' };
            },
            processResults: function(data){ return { results: (data && data.results) || [] }; }
        },
        templateSelection: function(item){
            return item.village ? item.village.name : item.text;
        }
    });
}

// Fill an area <select> from one of the /get-* endpoints; resolves once the options are rendered
// Area lists never change during the day: fetch each list once per page and reuse it
var manageAreaCache = {};
function manageAreaItems(url){
    if (!manageAreaCache[url]) {
        manageAreaCache[url] = $.get(url).fail(function(){ delete manageAreaCache[url]; });
    }
    return manageAreaCache[url];
}

function loadManageAreaOptions(selector, url, placeholder, selectedId){
    let $select = $(selector);
    var request = manageAreaItems(url);
    if (request.state() !== 'resolved') {
        $select.html('<option value="">Memuat...</option>').prop('disabled', true).trigger('change.select2');
    }
    return request.done(function(items){
        let options = '<option value="">' + placeholder + '</option>';
        (items || []).forEach(function(item){
            options += '<option value="' + item.id + '">' + $('<div>').text(item.name).html() + '</option>';
        });
        $select.html(options).prop('disabled', false);
        if (selectedId) $select.val(String(selectedId));
        $select.trigger('change.select2');
    }).fail(function(){
        $select.html('<option value="">' + placeholder + '</option>').prop('disabled', false).trigger('change.select2');
    });
}

function resetManageAreaSelects(selectors){
    let placeholders = {
        '#manage_regency': 'Pilih Kabupaten',
        '#manage_district': 'Pilih Kecamatan',
        '#manage_village': 'Pilih Desa'
    };
    selectors.forEach(function(selector){
        // the village stays enabled so it can always be searched directly
        $(selector).html('<option value="">' + placeholders[selector] + '</option>')
            .prop('disabled', selector !== '#manage_village')
            .trigger('change.select2');
    });
}

// Select the province -> regency -> district chain that a village belongs to
function setManageAreaParents(village){
    let district = village && village.district;
    let regency = district && district.regency;
    let province = regency && regency.province;
    if (!province) return $.Deferred().resolve().promise();

    $('#manage_province').val(String(province.id)).trigger('change.select2');
    // Both lists are known from the village: load them side by side, not one after the other
    return $.when(
        loadManageAreaOptions('#manage_regency', '/get-regencies/' + province.id, 'Pilih Kabupaten', regency.id),
        loadManageAreaOptions('#manage_district', '/get-districts/' + regency.id, 'Pilih Kecamatan', district.id)
    );
}

// Pre-select the patient's stored province -> regency -> district -> village chain
function setManagePasienArea(village){
    resetManageAreaSelects(['#manage_regency', '#manage_district', '#manage_village']);
    if (!village || !village.district) {
        $('#manage_province').val('').trigger('change.select2');
        return;
    }

    let villageOption = new Option(village.name, village.id, true, true);
    $('#manage_village').append(villageOption).trigger('change.select2');
    setManageAreaParents(village);
}

$(document).on('change', '#manage_province', function(){
    resetManageAreaSelects(['#manage_regency', '#manage_district', '#manage_village']);
    if ($(this).val()) loadManageAreaOptions('#manage_regency', '/get-regencies/' + $(this).val(), 'Pilih Kabupaten');
});
$(document).on('change', '#manage_regency', function(){
    resetManageAreaSelects(['#manage_district', '#manage_village']);
    if ($(this).val()) loadManageAreaOptions('#manage_district', '/get-districts/' + $(this).val(), 'Pilih Kecamatan');
});
$(document).on('change', '#manage_district', function(){
    resetManageAreaSelects(['#manage_village']);
});
// Picking a village directly fills in its kecamatan, kabupaten and provinsi
$(document).on('select2:select', '#manage_village', function(e){
    let village = e.params && e.params.data && e.params.data.village;
    if (!village || !village.district) return;
    if (String($('#manage_district').val() || '') === String(village.district.id)) return;
    setManageAreaParents(village);
});

$(document).on('click', '.open-manage-modal', function(e){ e.preventDefault(); openManageModal($(this).data('id')); });
$(document).on('click', '.btn-merch-checklist', function(){ openManageModal($(this).data('id')); });

function collectManagePasienFields(){
    return {
        identity_document: $('#manage_identity_document').val(),
        identity_number: $('#manage_identity_number').val(),
        nama: $('#manage_nama').val(),
        tanggal_lahir: $('#manage_tanggal_lahir').val(),
        gender: $('#manage_gender').val(),
        alamat: $('#manage_alamat').val(),
        village: $('#manage_village').val() || '',
        no_hp: $('#manage_no_hp').val(),
        status_pasien: $('#manage_status_pasien').val(),
        status_akses: $('#manage_status_akses').val(),
        status_review: $('#manage_status_review').val()
    };
}

$(document).on('click', '#saveManagePasien', function(){
    let pasienId = $('#modalManagePasien').data('pasien-id');
    let original = $('#modalManagePasien').data('original') || {};
    let current = collectManagePasienFields();

    // An area chain that was started must be completed down to the village
    if (!current.village && $('#manage_province').val()) {
        Swal.fire({ icon: 'warning', title: 'Alamat belum lengkap', text: 'Silakan pilih Kabupaten, Kecamatan, dan Desa.' });
        return;
    }
    // Never clear a stored village just because the area selects were left empty
    if (!current.village) {
        current.village = original.village || '';
    }

    // Partial update: only the fields that were changed are sent and validated
    let payload = {
        _token: $('meta[name="csrf-token"]').attr('content'),
        partial: 1
    };
    let changed = 0;
    $.each(current, function(field, value){
        if (String(value ?? '') !== String(original[field] ?? '')) {
            payload[field] = value;
            changed++;
        }
    });

    if (!changed) {
        $('#modalManagePasien').modal('hide');
        return;
    }

    $.ajax({
        url: '/erm/pasiens/' + pasienId,
        type: 'PUT',
        data: payload
    }).done(function(){
        Swal.fire({ icon: 'success', title: 'Tersimpan', text: 'Data pasien diperbarui.', timer: 1500, showConfirmButton: false });
        $('#modalManagePasien').modal('hide');
        $('#rawatjalan-table').DataTable().ajax.reload(null, false);
    }).fail(function(xhr){
        let message = 'Tidak dapat menyimpan data pasien.';
        if (xhr.responseJSON && xhr.responseJSON.errors) {
            let errors = [];
            $.each(xhr.responseJSON.errors, function(field, fieldErrors) {
                if (fieldErrors && fieldErrors.length) {
                    errors.push(fieldErrors[0]);
                }
            });
            if (errors.length) {
                message = errors.join('\n');
            }
        } else if (xhr.responseJSON && xhr.responseJSON.message) {
            message = xhr.responseJSON.message;
        }
        Swal.fire({ icon: 'error', title: 'Gagal', text: message });
    });
});

{{-- Pasien Merchandise + Metode Bayar modals are lazy-loaded on-demand --}}

// Handler for clicking shopping bag icon next to patient name
$(document).on('click', '.pasien-merch', function(e) {
    e.preventDefault();
    var pasienId = $(this).data('pasien-id');
    if (!pasienId) return;
    ensureRawatJalanCommonModalsLoaded().done(function(){
        // clear table body
        $('#table-pasien-merch tbody').empty();
        // fetch merchandises
        $.get("{{ url('erm/pasien') }}/" + pasienId + "/merchandises", function(res) {
            if (res && res.data) {
                var rows = '';
                res.data.forEach(function(item, idx) {
                    var status = item.cancelled_at
                        ? '<span class="rj-st rj-st-off">Dibatalkan</span><div class="rj-muted mt-1">'
                            + escapeMerchandiseText(item.cancelled_at) + ' oleh ' + escapeMerchandiseText(item.cancelled_by || '-')
                            + '<br>Alasan: ' + escapeMerchandiseText(item.cancel_reason || '-') + '</div>'
                        : '<span class="rj-st rj-st-ok">Diberikan</span>';
                    rows += '<tr>' +
                        '<td>' + (idx + 1) + '</td>' +
                        '<td>' + (item.image_url ? '<img src="' + escapeMerchandiseText(item.image_url).replace(/"/g, '&quot;') + '" alt="" class="mr-2" style="width:32px;height:32px;object-fit:cover;border-radius:4px;">' : '') + escapeMerchandiseText((item.kode ? item.kode + ' - ' : '') + (item.nama || '-')) + '</td>' +
                        '<td>' + escapeMerchandiseText(item.description || '-') + '</td>' +
                        '<td>' + escapeMerchandiseText(item.quantity || '-') + '</td>' +
                        '<td>' + escapeMerchandiseText(item.notes || '-') + '</td>' +
                        '<td class="text-nowrap">' + rjModal.waktu(item.given_at) + '</td>' +
                        '<td>' + escapeMerchandiseText(item.given_by || '-') + '</td>' +
                        '<td>' + status + '</td>' +
                        '</tr>';
                });
                if (rows === '') {
                    rows = '<tr><td colspan="8">' + rjModal.empty('fas fa-shopping-bag', 'Belum ada merchandise untuk pasien ini.') + '</td></tr>';
                }
                $('#table-pasien-merch tbody').html(rows);
                $('#modalPasienMerch').modal('show');
            } else {
                Swal.fire('Info', 'Tidak dapat mengambil data merchandise.', 'info');
            }
        }).fail(function() {
            Swal.fire('Error', 'Terjadi kesalahan saat mengambil data.', 'error');
        });
    });
});

// Open metode bayar modal when badge clicked (populate select)
$(document).on('click', '.metode-bayar-btn', function(e){
    e.preventDefault();
    var metode = $(this).data('metode') || '-';
    var metodeId = $(this).data('metode-id') || '';
    var visitationId = $(this).data('visitation-id') || '';
    ensureRawatJalanCommonModalsLoaded().done(function(){
        $('#metode-visitation-id').val(visitationId);
        $('#metode-bayar-select').val(metodeId);
        $('#modalMetodeBayar').modal('show');
    });
});

// Submit metode bayar change
$(document).on('submit', '#form-metode-bayar', function(e){
    e.preventDefault();
    var visitationId = $('#metode-visitation-id').val();
    var metodeId = $('#metode-bayar-select').val();
    if (!visitationId || !metodeId) {
        Swal.fire('Error', 'Pilih metode bayar terlebih dahulu.', 'warning');
        return;
    }
    var url = '{{ route("erm.rawatjalans.updateMetodeBayar") }}';
    $.post(url, {
        _token: rjCsrf(),
        visitation_id: visitationId,
        metode_bayar_id: metodeId
    }, function(res){
            if (res.success) {
                $('#modalMetodeBayar').modal('hide');
                reloadRawatJalanTable(false);
                Swal.fire('Berhasil', 'Metode bayar diperbarui.', 'success');
            } else {
            Swal.fire('Gagal', res.message || 'Gagal memperbarui metode bayar.', 'error');
        }
    }).fail(function(xhr){
        Swal.fire('Error', 'Terjadi kesalahan saat menyimpan.', 'error');
        console.error(xhr.responseText);
    });
});

function toggleReferralDetailField() {
    var referralType = $('#referral-type-select').val() || 'walk_in';
    var detailInput = $('#referral-detail-input');
    var detailSelect = $('#referral_detail_select_modal');
    var detailSelectContainer = detailSelect.next('.select2-container');
    var referralDetailOptionMap = {
        social_media: [
            { value: 'instagram', label: 'Instagram' },
            { value: 'tiktok', label: 'TikTok' },
            { value: 'facebook', label: 'Facebook' },
            { value: 'threads', label: 'Threads' },
            { value: 'twitter', label: 'Twitter / X' },
            { value: 'whatsapp', label: 'WhatsApp' }
        ],
        marketplace: [
            { value: 'shopee', label: 'Shopee' },
            { value: 'tiktokshop', label: 'TikTok Shop' },
            { value: 'tokopedia', label: 'Tokopedia' },
            { value: 'lazada', label: 'Lazada' }
        ]
    };
    var shouldShowDetail = ['social_media', 'marketplace', 'partnership', 'google_maps'].includes(referralType);
    var selectedOptions = referralDetailOptionMap[referralType] || null;
    var currentValue = (detailInput.val() || '').trim().toLowerCase();

    $('#referral_pasien_wrapper_modal').toggleClass('d-none', referralType !== 'pasien');
    $('#referral_employee_wrapper_modal').toggleClass('d-none', referralType !== 'employee');
    $('#referral_dokter_wrapper_modal').toggleClass('d-none', referralType !== 'dokter');
    $('#referral_event_wrapper_modal').toggleClass('d-none', referralType !== 'event');
    $('#referral_detail_wrapper_modal').toggleClass('d-none', !shouldShowDetail);

    $('#referral_target_pasien_id_modal').prop('required', referralType === 'pasien').prop('disabled', referralType !== 'pasien');
    $('#referral_employee_id_modal').prop('required', referralType === 'employee').prop('disabled', referralType !== 'employee');
    $('#referral_dokter_id_modal').prop('required', referralType === 'dokter').prop('disabled', referralType !== 'dokter');
    $('#referral_event_id_modal').prop('required', referralType === 'event').prop('disabled', referralType !== 'event');
    detailInput.prop('required', shouldShowDetail).prop('disabled', !shouldShowDetail);
    detailSelect.prop('required', shouldShowDetail).prop('disabled', !shouldShowDetail);

    if (!selectedOptions) {
        detailSelect.addClass('d-none').prop('disabled', true).empty().append('<option value="">Pilih Detail Referral</option>').trigger('change.select2');
        detailSelectContainer.addClass('d-none');
        detailInput.removeClass('d-none');
    } else {
        var optionsHtml = '<option value="">Pilih Detail Referral</option>';
        selectedOptions.forEach(function(option) {
            optionsHtml += '<option value="' + option.value + '">' + option.label + '</option>';
        });
        detailSelect.html(optionsHtml).prop('disabled', false).removeClass('d-none');
        detailSelectContainer.removeClass('d-none');
        detailInput.addClass('d-none');
        if (currentValue) {
            detailSelect.val(currentValue);
        }
        detailSelect.trigger('change.select2');
    }

    if (referralType !== 'pasien') {
        $('#referral_target_pasien_id_modal').val(null).trigger('change');
    }
    if (referralType !== 'employee') {
        $('#referral_employee_id_modal').val('').trigger('change');
    }
    if (referralType !== 'dokter') {
        $('#referral_dokter_id_modal').val('').trigger('change');
    }
    if (referralType !== 'event') {
        $('#referral_event_id_modal').val('').trigger('change');
    }
    if (!shouldShowDetail) {
        $('#referral-detail-input').val('');
        $('#referral_detail_select_modal').val('').trigger('change');
    }
}

function initializeReferralModalFields() {
    if (!$('#referral-type-select').hasClass('select2-hidden-accessible')) {
        $('.select2-referral-modal').select2({ width: '100%', dropdownParent: $('#modalReferral') });
    }

    if (!$('#referral_target_pasien_id_modal').hasClass('select2-hidden-accessible')) {
        $('#referral_target_pasien_id_modal').select2({
            width: '100%',
            placeholder: 'Cari pasien referral',
            allowClear: true,
            dropdownParent: $('#modalReferral'),
            ajax: {
                url: '{{ route('erm.pasiens.select2') }}',
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return { q: params.term || '' };
                },
                processResults: function (data) {
                    return data;
                }
            }
        });
    }

    if (!$('#referral_detail_select_modal').hasClass('select2-hidden-accessible')) {
        $('#referral_detail_select_modal').select2({ width: '100%', dropdownParent: $('#modalReferral') });
    }
}

$(document).on('change', '#referral-type-select', toggleReferralDetailField);

$(document).on('change', '#referral_detail_select_modal', function () {
    $('#referral-detail-input').val($(this).val() || '');
});

$(document).on('click', '.edit-referral-link', function(e){
    e.preventDefault();
    var visitationId = $(this).data('visitation-id') || '';
    var referralType = $(this).data('referral-type') || 'walk_in';
    var referralDetail = $(this).data('referral-detail') || '';
    var referralableId = $(this).data('referralable-id') || '';
    var referralSelectedText = $(this).data('referral-selected-text') || '';
    ensureRawatJalanCommonModalsLoaded().done(function(){
        initializeReferralModalFields();
        $('#referral-visitation-id').val(visitationId);
        $('#referral-type-select').val(referralType);
        $('#referral-detail-input').val(referralDetail);
        $('#referral_employee_id_modal').val(referralType === 'employee' ? referralableId : '').trigger('change');
        $('#referral_dokter_id_modal').val(referralType === 'dokter' ? referralableId : '').trigger('change');
        $('#referral_event_id_modal').val(referralType === 'event' ? referralableId : '').trigger('change');
        // "Follow Up CRM" keeps the visit's own follow up; it cannot be picked for other visits here
        $('#referral_follow_up_id_modal').val(referralType === 'follow_up' ? referralableId : '');
        $('#referral-type-select option[value="follow_up"]').prop('disabled', referralType !== 'follow_up');
        $('#referral-type-select').trigger('change.select2');

        var referralPasienInput = $('#referral_target_pasien_id_modal');
        referralPasienInput.empty().trigger('change');
        if (referralType === 'pasien' && referralableId && referralSelectedText) {
            var option = new Option(referralSelectedText, referralableId, true, true);
            referralPasienInput.append(option).trigger('change');
        }

        toggleReferralDetailField();
        $('#modalReferral').modal('show');
    });
});

$(document).on('submit', '#form-referral', function(e){
    e.preventDefault();
    var visitationId = $('#referral-visitation-id').val();
    var referralType = $('#referral-type-select').val();
    var referralDetail = ($('#referral-detail-input').val() || '').trim();
    if (!visitationId || !referralType) {
        Swal.fire('Error', 'Data referral belum lengkap.', 'warning');
        return;
    }

    $.post('{{ route("erm.rawatjalans.updateReferral") }}', {
        _token: rjCsrf(),
        visitation_id: visitationId,
        referral_type: referralType,
        referral_detail: referralDetail,
        referral_target_pasien_id: $('#referral_target_pasien_id_modal').val() || '',
        referral_employee_id: $('#referral_employee_id_modal').val() || '',
        referral_dokter_id: $('#referral_dokter_id_modal').val() || '',
        referral_event_id: $('#referral_event_id_modal').val() || '',
        referral_follow_up_id: referralType === 'follow_up' ? ($('#referral_follow_up_id_modal').val() || '') : ''
    }, function(res){
        if (res.success) {
            $('#modalReferral').modal('hide');
            reloadRawatJalanTable(false);
            Swal.fire('Berhasil', 'Referral diperbarui.', 'success');
        } else {
            var backendMessage = [res.message || 'Gagal memperbarui referral.', res.stage ? ('Tahap: ' + res.stage) : '', res.error_detail ? ('Detail: ' + res.error_detail) : '']
                .filter(Boolean)
                .join('\n');
            Swal.fire('Gagal', backendMessage, 'error');
        }
    }).fail(function(xhr){
        var response = xhr.responseJSON || {};
        var messageParts = [response.message || 'Terjadi kesalahan saat menyimpan referral.'];

        if (response.stage) {
            messageParts.push('Tahap: ' + response.stage);
        }

        if (xhr.status === 422 && response.errors) {
            messageParts.push(Object.entries(response.errors).map(function(entry) {
                var field = entry[0];
                var errors = Array.isArray(entry[1]) ? entry[1].join(', ') : entry[1];
                return field + ': ' + errors;
            }).join('\n'));
        }

        if (response.error_detail) {
            messageParts.push('Detail: ' + response.error_detail);
        }

        if (response.exception_class) {
            messageParts.push('Exception: ' + response.exception_class);
        }

        var message = messageParts.filter(Boolean).join('\n');

        Swal.fire('Error', message, 'error');
        console.error(xhr.responseText);
    });
});
