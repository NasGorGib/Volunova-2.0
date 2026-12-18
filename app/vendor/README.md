# PDF dependency

The certificate renderer uses the unmodified tFPDF 1.34 sources from
https://github.com/Setasign/tFPDF at commit
`69b06444b929e0d54ffbb5efcadfe97ecbad831b` (LGPL-2.1).
The upstream release archive had SHA-256
`ba1568d0ce1ed95bfaf7f93efe96a9e43bff06a198e496ff2457b0ebb6967250`.

Only the library, core font definitions, and the two DejaVu Sans Condensed
faces needed by certificates are retained. The upstream README, composer
metadata, LGPL text, and DejaVu font license are included. Font metric caches
are generated ahead of time and use relative font paths for portability.
The application loads tFPDF/TTFontFile explicitly; Composer is not required
on the server. PHP needs mbstring, zlib, and the existing mysqli extension.
