/**
 * KZ-Hover Afbeelding: even hoog als de KZ-Eventblok Lijst in dezelfde rij.
 *
 * Alleen voor een hover-afbeelding met data-kz-hoogte="eventblok" (de
 * standaard, uit te zetten in het element). Staat er in dezelfde WPBakery-rij
 * een [kz_eventblok] naast, dan krijgt de afbeelding de hoogte van die lijst:
 * van de bovenkant van het eerste blok tot de onderkant van het laatste, in de
 * stand waarmee de lijst laadt (uitgeklapte onderdelen tellen niet mee). Staan
 * de kolommen onder elkaar (telefoon), dan blijft de gewone breedte gelden.
 * Bij een smalle kolom wordt de afbeelding bijgesneden (object-fit: cover),
 * nooit uitgerekt.
 */
(function () {
    'use strict';

    function lijstNaast(el) {
        var rij = el.closest('.vc_row, .wpb_row, .vc_section');
        if (!rij) {
            return null;
        }
        var lijst = rij.querySelector('.kz-eventblok-lijst');
        if (!lijst || lijst.contains(el)) {
            return null;
        }
        return lijst;
    }

    function zetHoogte(el) {
        var img = el.querySelector('img');
        var lijst = lijstNaast(el);
        if (!img || !lijst) {
            return;
        }
        // De hoogte van de lijst zoals hij bij het laden staat: uitklappen
        // (5 Dolle Dagen, Eerdere events) verandert de afbeelding niet.
        var meet = function () {
            var blokken = lijst.querySelectorAll('.KZ-EVENTHOME-BLOK');
            var eerste = blokken.length ? blokken[0] : lijst;
            var laatste = blokken.length ? blokken[blokken.length - 1] : lijst;
            return { boven: eerste.getBoundingClientRect().top, onder: laatste.getBoundingClientRect().bottom };
        };
        var m = window.kzEventblokStandaard ? window.kzEventblokStandaard(lijst, meet) : meet();
        var boven = m.boven;
        var hoogte = Math.round(m.onder - m.boven);
        var hier = el.getBoundingClientRect();
        // Naast elkaar = de lijst begint niet onder de afbeelding.
        var naastElkaar = boven < hier.bottom && lijst.getBoundingClientRect().left >= hier.right - 1;

        if (!naastElkaar || hoogte < 50) {
            el.style.width = el.getAttribute('data-kz-breedte') || '';
            img.style.height = '';
            img.style.objectFit = '';
            return;
        }
        var kolom = el.parentElement ? el.parentElement.getBoundingClientRect().width : hier.width;
        var verhouding = img.naturalWidth && img.naturalHeight ? img.naturalWidth / img.naturalHeight : hier.width / Math.max(1, hier.height);
        var breedte = Math.min(Math.round(hoogte * verhouding), Math.floor(kolom));
        el.style.width = breedte + 'px';
        img.style.height = hoogte + 'px';
        img.style.objectFit = 'cover';
    }

    function alles() {
        var lijst = document.querySelectorAll('.KZ-HOVERAFBEELDING[data-kz-hoogte="eventblok"]');
        for (var i = 0; i < lijst.length; i++) {
            zetHoogte(lijst[i]);
        }
    }

    var wacht;
    function straks() {
        window.clearTimeout(wacht);
        wacht = window.setTimeout(alles, 100);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', alles);
    } else {
        alles();
    }
    window.addEventListener('load', alles);
    window.addEventListener('resize', straks);
    document.addEventListener('load', function (e) {
        if (e.target && e.target.tagName === 'IMG' && e.target.closest('.KZ-HOVERAFBEELDING')) {
            straks();
        }
    }, true);
})();
