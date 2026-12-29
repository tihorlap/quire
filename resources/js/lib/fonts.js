import figtree from '@fontsource-variable/figtree/files/figtree-latin-wght-normal.woff2?url';
import literataItalic from '@fontsource-variable/literata/files/literata-latin-wght-italic.woff2?url';
import literata from '@fontsource-variable/literata/files/literata-latin-wght-normal.woff2?url';

for (const [family, url, style, weight] of [
    ['Figtree', figtree, 'normal', '300 900'],
    ['Literata', literata, 'normal', '200 900'],
    ['Literata', literataItalic, 'italic', '200 900'],
]) {
    document.fonts.add(new FontFace(family, `url("${url}") format("woff2")`, { style, weight, display: 'swap' }));
}
