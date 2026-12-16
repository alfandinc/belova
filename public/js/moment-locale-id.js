/*
 * Indonesian month / day names for moment.js ("27 Desember 2024", "Sabtu"), defined as locale "id".
 * The theme's moment.js ships without locales, so moment.locale('id') used to fall back to English.
 * Relative times ("2 hours ago") keep the English parent.
 */
(function (moment) {
    if (!moment || moment.locales().indexOf('id') !== -1) return;
    moment.defineLocale('id', {
        parentLocale: 'en',
        months: ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'],
        monthsShort: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
        weekdays: ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'],
        weekdaysShort: ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'],
        weekdaysMin: ['Mg', 'Sn', 'Sl', 'Rb', 'Km', 'Jm', 'Sb'],
        week: { dow: 1, doy: 4 }
    });
    // defineLocale switches the global locale; the page decides when to use it (moment.locale('id'))
    moment.locale('en');
})(window.moment);
