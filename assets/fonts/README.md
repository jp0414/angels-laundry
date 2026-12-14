# Fonts

`fredoka-600-latin.woff2` and `fredoka-600-latin-ext.woff2` are the latin and latin-ext subsets of **Fredoka**, weight 600, as served by Google Fonts (https://fonts.google.com/specimen/Fredoka). Fredoka is licensed under the SIL Open Font License, Version 1.1 (https://openfontlicense.org), which allows it to be bundled with this project.

`assets/css/app.css` loads them for headings, order codes and counts. Only the latin file is preloaded; the latin-ext file downloads only when a page uses a character outside latin.

The font URLs carry no `?v=` version, so that the preload matches the stylesheet's own URL. Static files are cached for a year (see `.htaccess`), so if a font ever changes, give it a new file name.
