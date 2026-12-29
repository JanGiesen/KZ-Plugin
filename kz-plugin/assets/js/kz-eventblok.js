/**
 * KZ-Eventblok Lijst: het driehoekje bij een evenement met onderdelen klapt
 * die ingesprongen uit. Een onderdeel dat ook zelf in de lijst staat, gaat
 * dan van zijn eigen regel naar de uitgeklapte lijst (nooit dubbel).
 * Zonder JavaScript blijft de lijst zoals hij dicht is.
 */
( function () {
    function zet( groep, open ) {
        var knop = groep.querySelector( '.kz-eventblok-pijl' );
        var sub = groep.querySelector( '.kz-eventblok-sub' );
        var lijst = groep.parentNode;
        var id = groep.getAttribute( 'data-kz-id' );
        if ( ! knop || ! sub ) {
            return;
        }
        knop.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
        groep.classList.toggle( 'kz-eventblok-open', open );
        sub.hidden = ! open;
        Array.prototype.forEach.call( lijst.querySelectorAll( '.kz-eventblok-los' ), function ( los ) {
            if ( los.getAttribute( 'data-kz-ouder' ) === id ) {
                los.hidden = open;
            }
        } );
    }

    document.addEventListener( 'click', function ( e ) {
        var knop = e.target.closest ? e.target.closest( '.kz-eventblok-pijl' ) : null;
        var tekst = e.target.closest ? e.target.closest( 'div.kz-eventblok-tekst' ) : null;
        var bron = knop || tekst;
        if ( ! bron ) {
            return;
        }
        var groep = bron.closest( '.kz-eventblok-groep' );
        if ( groep ) {
            zet( groep, ! groep.classList.contains( 'kz-eventblok-open' ) );
        }
    } );
} )();
