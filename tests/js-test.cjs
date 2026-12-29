const assert = require('assert');
const path = require('path');

const core = require(path.join(__dirname, '..', 'assets', 'swda-core.js'));

const rows = [
  { status: 'publish', search: 'kuliah umum teologi tim redaksi' },
  { status: 'draft', search: 'kuliah malam orientasi budi' },
  { status: 'publish', search: 'mutu akademik akreditasi admin' },
  { status: 'draft', search: 'orientasi maba redaksi' }
];

assert.deepStrictEqual(core.filterArtikelRows(rows, '', 'all'), [0, 1, 2, 3]);
assert.deepStrictEqual(core.filterArtikelRows(rows, '', 'publish'), [0, 2]);
assert.deepStrictEqual(core.filterArtikelRows(rows, '', 'draft'), [1, 3]);
assert.deepStrictEqual(core.filterArtikelRows(rows, 'orientasi', 'draft'), [1, 3]);
assert.deepStrictEqual(core.filterArtikelRows(rows, 'mutu', 'draft'), []);
assert.deepStrictEqual(core.filterArtikelRows(rows, '  Mutu  ', 'all'), [2]);
assert.deepStrictEqual(core.filterArtikelRows(rows, 'kuliah', 'publish'), [0]);

assert.strictEqual(core.buildTabHref('/wp-admin/admin.php', '#swda-foto'), '/wp-admin/admin.php?page=swda-dashboard#swda-foto');
assert.strictEqual(core.buildTabHref('/admin.php', '#swda-artikel'), '/admin.php?page=swda-dashboard#swda-artikel');

const mArt = core.panelMeta('#swda-artikel');
assert.strictEqual(mArt.title, 'Artikel');
assert.strictEqual(mArt.primaryLabel, '+ Tulis Artikel');
assert.ok(mArt.sub.indexOf('Kelola berita') !== -1);

assert.strictEqual(core.panelMeta('#swda-foto').title, 'Foto');
assert.strictEqual(core.panelMeta('#swda-foto').primaryLabel, '');
assert.strictEqual(core.panelMeta('#swda-biaya').title, 'Biaya Fakultas');
assert.strictEqual(core.panelMeta('#swda-jadwal-dosen').title, 'Jadwal Dosen');
assert.strictEqual(core.panelMeta('#swda-jadwal-event').title, 'Jadwal Event');
assert.strictEqual(core.panelMeta('#swda-pengaturan').title, 'Pengaturan');
assert.strictEqual(core.panelMeta('#tidak-ada'), null);

console.log('JS TESTS PASS: semua assertion SWDA_CORE lulus');