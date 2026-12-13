# PdfParser (vendored)

`smalot/pdfparser` v2.15.0 (https://github.com/smalot/pdfparser), only its `src/` folder, used by
`includes/search.php` to read the text of PDF files for site search. License: LGPL-3.0 (LICENSE.txt).
Loaded by a small autoloader in `includes/search.php`; no Composer needed on the server. PHP's mbstring,
iconv and zlib extensions are required.
