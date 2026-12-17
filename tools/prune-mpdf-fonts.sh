#!/bin/sh
# Drop the font faces this app never renders.
#
# mPDF ships 83 font files, 88 MB of them, covering scripts this site does not
# have: Chinese, Japanese, Korean, Tibetan, cuneiform and the historic Aegean
# faces. The academy prints Arabic and English only, and mPDF loads a face when
# a document asks for it, so the ones below are never opened.
#
# Worth running after every deploy, because `composer install` puts the whole
# set back: 58 MB per install, on a hosting account with a fixed quota. Both
# apps that render PDFs (this one for certificates, Graduation-Project for
# report exports) run it.
#
# Checked after the first run: a document with Latin and Arabic text still
# renders on both installs.
set -e

dir="${1:-vendor/mpdf/mpdf/ttfonts}"

if [ ! -d "$dir" ]; then
    echo "prune-mpdf-fonts: no $dir, nothing to do"
    exit 0
fi

before=$(du -sm "$dir" | cut -f1)

for font in Sun-ExtA.ttf Sun-ExtB.ttf UnBatang_0613.ttf Aegyptus.otf \
            Jomolhari.ttf Aegean.otf Akkadian.otf Quivira.otf; do
    rm -f "$dir/$font"
done

after=$(du -sm "$dir" | cut -f1)
echo "prune-mpdf-fonts: $dir ${before}MB -> ${after}MB"
