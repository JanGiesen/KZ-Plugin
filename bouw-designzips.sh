#!/usr/bin/env bash
#
# Maakt de downloads van de designgids (kraonigezwaone.nl/design) opnieuw.
# De plugin bouwt zelf geen zips op de server: ze staan kant-en-klaar in
# kz-plugin/assets/design/zips/ en worden alleen doorgegeven.
#
# Draai dit na elke wijziging aan kz-plugin/assets/design/ (de tekst voor de AI,
# kzh-basis.css, de lettertypen) of aan de logo's, en commit de zips mee.
# Gebruik: ./bouw-designzips.sh
#
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
D="$ROOT/kz-plugin/assets/design"
F="$D/fonts"
I="$ROOT/kz-plugin/assets/img"
UIT="$D/zips"
mkdir -p "$UIT"
rm -f "$UIT"/*.zip

maak() { # naam-van-zip, daarna paren: bron=naam-in-zip
    local zip="$1"; shift
    local tmp; tmp="$(mktemp -d)"
    local p
    for p in "$@"; do
        mkdir -p "$tmp/$(dirname "${p#*=}")"
        cp "${p%%=*}" "$tmp/${p#*=}"
    done
    (cd "$tmp" && find . -type f | sed 's#^\./##' | LC_ALL=C sort | zip -X -q "$UIT/$zip" -@)
    rm -rf "$tmp"
    echo "  -> $zip"
}

maak kzh-robotocondensed-h80.zip \
    "$F/KZH_RobotoCondensed_H80_Bold.ttf=KZH_RobotoCondensed_H80_Bold.ttf" \
    "$F/LICENSE-KZH-RobotoCondensed-H80.txt=LEES-MIJ-KZH-lettertype.txt" \
    "$F/LICENSE-Apache-2.0.txt=LICENSE-Apache-2.0.txt"

maak roboto-condensed.zip \
    "$F/RobotoCondensed-Bold.ttf=RobotoCondensed-Bold.ttf" \
    "$F/LICENSE-Apache-2.0.txt=LICENSE-Apache-2.0.txt"

maak work-sans.zip \
    "$F/WorkSans-Regular.ttf=WorkSans-Regular.ttf" \
    "$F/WorkSans-Medium.ttf=WorkSans-Medium.ttf" \
    "$F/WorkSans-SemiBold.ttf=WorkSans-SemiBold.ttf" \
    "$F/LICENSE-WorkSans-OFL.txt=LICENSE-WorkSans-OFL.txt"

maak kzh-designgids.zip \
    "$D/kraonige-zwaone-designgids.md=kraonige-zwaone-designgids.md" \
    "$D/kzh-basis.css=kzh-basis.css" \
    "$I/kz-logo-rood.svg=logo/KZH_LOGO_ROOD.svg" \
    "$I/kz-logo-wit.svg=logo/KZH_LOGO_WIT.svg" \
    "$I/kz-logo-filled-rood.svg=logo/KZH_LOGO_FILLED.svg" \
    "$I/kz-logo-filled-wit.svg=logo/KZH_LOGO_WHITE.svg" \
    "$F/KZH_RobotoCondensed_H80_Bold.ttf=lettertypen/KZH_RobotoCondensed_H80_Bold.ttf" \
    "$F/LICENSE-KZH-RobotoCondensed-H80.txt=lettertypen/LEES-MIJ-KZH-lettertype.txt" \
    "$F/LICENSE-Apache-2.0.txt=lettertypen/LICENSE-Apache-2.0.txt" \
    "$F/RobotoCondensed-Bold.ttf=lettertypen/RobotoCondensed-Bold.ttf" \
    "$F/WorkSans-Regular.ttf=lettertypen/WorkSans-Regular.ttf" \
    "$F/WorkSans-Medium.ttf=lettertypen/WorkSans-Medium.ttf" \
    "$F/WorkSans-SemiBold.ttf=lettertypen/WorkSans-SemiBold.ttf" \
    "$F/LICENSE-WorkSans-OFL.txt=lettertypen/LICENSE-WorkSans-OFL.txt"

echo "Klaar: $UIT"
