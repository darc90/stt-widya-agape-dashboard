<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

global $wpdb;
$u = wp_get_current_user();

$isFormMode = isset( $_GET['swda_form'] ) && $_GET['swda_form'] === 'artikel';
$canManage  = current_user_can( 'manage_options' );
$brandName  = get_option( 'swda_nama_universitas', 'STT Widya Agape' );
$brandName  = ( is_string( $brandName ) && trim( $brandName ) !== '' ) ? $brandName : 'STT Widya Agape';
$activeHash = '#swda-artikel';
if ( ! $isFormMode && $canManage && isset( $_GET['swda_msg'] ) && $_GET['swda_msg'] === 'pengaturan_tersimpan' ) {
    $activeHash = '#swda-pengaturan';
}

$countArtikel = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}swda_artikel" );
$countFoto    = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}swda_foto" );
$countBiaya   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}swda_biaya_fakultas" );
$countDosen   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}swda_jadwal_dosen" );
$countEvent   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}swda_jadwal_event" );

$menuUtama = [
    [ '#swda-artikel', 'dashicons-admin-post', 'Artikel', $countArtikel ],
    [ '#swda-foto', 'dashicons-format-gallery', 'Foto', $countFoto ],
    [ '#swda-biaya', 'dashicons-money-alt', 'Biaya Fakultas', $countBiaya ],
    [ '#swda-jadwal-dosen', 'dashicons-groups', 'Jadwal Dosen', $countDosen ],
    [ '#swda-jadwal-event', 'dashicons-calendar-alt', 'Jadwal Event', $countEvent ],
];
?>
<div class="swda-app<?php echo $isFormMode ? ' swda-mode-form' : ''; ?>">
  <aside class="swda-sidebar">
    <div class="swda-brand">
      <img src="<?php echo esc_url( SWDA_URL . 'assets/img/logo.png' ); ?>" alt="Logo STT Widya Agape" class="swda-brand-logo" width="46" height="46" />
      <div class="swda-brand-text">
        <div class="swda-brand-title"><?php echo esc_html( $brandName ); ?></div>
        <div class="swda-brand-sub">Portal Admin</div>
      </div>
    </div>

    <div class="swda-menu-label">MENU UTAMA</div>
    <nav class="swda-nav">
      <?php foreach ( $menuUtama as $m ) :
        $cls = 'swda-link' . ( $m[0] === $activeHash ? ' active' : '' );
      ?>
      <a href="<?php echo esc_attr( $m[0] ); ?>" class="<?php echo esc_attr( $cls ); ?>">
        <span class="dashicons <?php echo esc_attr( $m[1] ); ?>"></span>
        <span class="swda-link-text"><?php echo esc_html( $m[2] ); ?></span>
        <span class="swda-menu-count"><?php echo esc_html( (string) $m[3] ); ?></span>
      </a>
      <?php endforeach; ?>
    </nav>

    <div class="swda-menu-label">SISTEM</div>
    <nav class="swda-nav">
      <?php if ( $canManage ) : ?>
      <a href="#swda-pengaturan" class="swda-link<?php echo $activeHash === '#swda-pengaturan' ? ' active' : ''; ?>">
        <span class="dashicons dashicons-admin-generic"></span><span class="swda-link-text">Pengaturan</span>
      </a>
      <?php endif; ?>
      <?php if ( current_user_can( 'manage_options' ) ) : ?>
      <a href="<?php echo esc_url( admin_url( 'index.php' ) ); ?>" class="swda-link swda-link-muted swda-external">
        <span class="dashicons dashicons-wordpress"></span><span class="swda-link-text">WP Admin (Asli)</span>
      </a>
      <?php endif; ?>
      <a href="<?php echo esc_url( wp_logout_url( wp_login_url() ) ); ?>" class="swda-link swda-link-muted swda-external">
        <span class="dashicons dashicons-exit"></span><span class="swda-link-text">Keluar</span>
      </a>
    </nav>

    <div class="swda-sidebar-foot">
      <div class="swda-user-card">
        <div class="swda-user-avatar">
          <?php echo esc_html( SWDA_Artikel::inisial( $u->display_name ) ); ?>
          <span class="swda-online-dot"></span>
        </div>
        <div class="swda-user-meta">
          <div class="swda-user-name"><?php echo esc_html( $u->display_name ); ?></div>
          <div class="swda-user-role"><?php echo current_user_can( 'manage_options' ) ? 'Administrator' : 'Pengelola'; ?></div>
        </div>
      </div>
    </div>
  </aside>

  <div class="swda-main">
    <header class="swda-topbar">
      <div class="swda-topbar-left">
        <h1 class="swda-page-title" id="swda-page-title">Artikel</h1>
        <p class="swda-page-sub" id="swda-page-sub">Kelola berita, kuliah umum, dan publikasi website STT Widya Agape</p>
      </div>
      <div class="swda-topbar-right">
        <a class="swda-btn-outline" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener">
          Lihat Website <span class="dashicons dashicons-external"></span>
        </a>
        <a id="swda-primary-btn" class="swda-btn-primary" href="<?php echo esc_url( SWDA_Artikel::form_url() ); ?>"<?php echo $isFormMode ? ' style="display:none;"' : ''; ?>>+ Tulis Artikel</a>
      </div>
    </header>

    <div class="swda-content">
      <?php if ( get_option( 'swda_db_version' ) !== SWDA_VERSION ) : ?>
        <div class="swda-notice error swda-db-warning">Pembaruan struktur database belum selesai. Muat ulang halaman ini beberapa saat lagi; bila peringatan tetap muncul, hubungi Administrator untuk memeriksa izin ALTER TABLE pada database.</div>
      <?php endif; ?>
      <section id="swda-artikel" class="swda-panel<?php echo $activeHash === '#swda-artikel' ? ' active' : ''; ?>">
        <?php
        if ( $isFormMode ) {
            $swda_id = isset( $_GET['id'] ) ? intval( $_GET['id'] ) : 0;
            $swda_item = $swda_id > 0 ? SWDA_Artikel::get_item( $swda_id ) : null;
            SWDA_Artikel::render_form( $swda_item );
        } else {
            SWDA_Artikel::render_list();
        }
        ?>
        <?php if ( $canManage ) : ?>
        <div class="swda-shortcode-box">
          <div class="swda-shortcode-info"><strong>Shortcode tampilan publik:</strong> <code>[swda_artikel]</code><span>Tempel shortcode ini di halaman atau postingan WordPress untuk menampilkan artikel berstatus Terbit.</span></div>
          <button type="button" class="swda-btn-outline swda-btn-sm swda-copy-shortcode" data-shortcode="[swda_artikel]">Salin</button>
        </div>
        <?php endif; ?>
      </section>

      <section id="swda-foto" class="swda-panel">
        <?php if ( $canManage ) : ?>
        <div class="swda-shortcode-box">
          <div class="swda-shortcode-info"><strong>Shortcode tampilan publik:</strong> <code>[swda_foto]</code><span>Tempel shortcode ini di halaman atau postingan WordPress untuk menampilkan daftar foto.</span></div>
          <button type="button" class="swda-btn-outline swda-btn-sm swda-copy-shortcode" data-shortcode="[swda_foto]">Salin</button>
        </div>
        <?php endif; ?>
        <?php SWDA_Admin::tabel( $wpdb->prefix . 'swda_foto', 'Foto', [
            'judul'      => 'Judul',
            'file'       => 'URL File',
            'keterangan' => 'Keterangan',
            'created_at' => 'Tanggal Unggah',
        ], 'foto' ); ?>
      </section>

      <section id="swda-biaya" class="swda-panel">
        <?php if ( $canManage ) : ?>
        <div class="swda-shortcode-box">
          <div class="swda-shortcode-info"><strong>Shortcode tampilan publik:</strong> <code>[swda_biaya_fakultas]</code><span>Tempel shortcode ini di halaman atau postingan WordPress untuk menampilkan tabel biaya.</span></div>
          <button type="button" class="swda-btn-outline swda-btn-sm swda-copy-shortcode" data-shortcode="[swda_biaya_fakultas]">Salin</button>
        </div>
        <?php endif; ?>
        <p class="swda-inline-note">Daftar di bawah menampilkan data tersimpan. Form input &amp; struktur tabel Biaya Fakultas (sesuai tabel biaya PMB) akan diaktifkan pada tahap berikutnya.</p>
        <?php SWDA_Admin::tabel( $wpdb->prefix . 'swda_biaya_fakultas', 'Biaya Fakultas', [
            'fakultas'      => 'Fakultas',
            'program_studi' => 'Program Studi',
            'biaya'         => 'Biaya',
            'mata_kuliah'   => 'Mata Kuliah',
            'semester'      => 'Semester',
            'tahun_ajaran'  => 'Tahun Ajaran',
        ], 'biaya' ); ?>
      </section>

      <section id="swda-jadwal-dosen" class="swda-panel">
        <?php if ( $canManage ) : ?>
        <div class="swda-shortcode-box">
          <div class="swda-shortcode-info"><strong>Shortcode tampilan publik:</strong> <code>[swda_jadwal_dosen]</code><span>Tempel shortcode ini di halaman atau postingan WordPress untuk menampilkan jadwal dosen.</span></div>
          <button type="button" class="swda-btn-outline swda-btn-sm swda-copy-shortcode" data-shortcode="[swda_jadwal_dosen]">Salin</button>
        </div>
        <?php endif; ?>
        <?php SWDA_Admin::tabel( $wpdb->prefix . 'swda_jadwal_dosen', 'Jadwal Dosen', [
            'dosen'       => 'Dosen',
            'mata_kuliah' => 'Mata Kuliah',
            'hari'        => 'Hari',
            'jam_mulai'   => 'Jam Mulai',
            'jam_selesai' => 'Jam Selesai',
            'ruangan'     => 'Ruangan',
        ], 'jadwal_dosen' ); ?>
      </section>

      <section id="swda-jadwal-event" class="swda-panel">
        <?php if ( $canManage ) : ?>
        <div class="swda-shortcode-box">
          <div class="swda-shortcode-info"><strong>Shortcode tampilan publik:</strong> <code>[swda_jadwal_event]</code><span>Tempel shortcode ini di halaman atau postingan WordPress untuk menampilkan agenda kampus.</span></div>
          <button type="button" class="swda-btn-outline swda-btn-sm swda-copy-shortcode" data-shortcode="[swda_jadwal_event]">Salin</button>
        </div>
        <?php endif; ?>
        <?php SWDA_Admin::tabel( $wpdb->prefix . 'swda_jadwal_event', 'Jadwal Event', [
            'judul'      => 'Judul',
            'tanggal'    => 'Tanggal',
            'waktu'      => 'Waktu',
            'lokasi'     => 'Lokasi',
            'keterangan' => 'Keterangan',
        ], 'jadwal_event' ); ?>
      </section>

      <?php if ( $canManage ) : ?>
      <section id="swda-pengaturan" class="swda-panel<?php echo $activeHash === '#swda-pengaturan' ? ' active' : ''; ?>">
        <div class="swda-card swda-settings-card">
          <div class="swda-card-head">
            <h3>Identitas Universitas</h3>
            <p>Nama universitas yang ditampilkan sebagai judul brand di sidebar dashboard ini.</p>
          </div>
          <div class="swda-form-wrap">
            <?php if ( isset( $_GET['swda_msg'] ) && $_GET['swda_msg'] === 'pengaturan_tersimpan' ) : ?>
              <div class="swda-notice success">Pengaturan berhasil disimpan.</div>
            <?php endif; ?>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin.php?page=swda-dashboard' ) ); ?>">
              <?php wp_nonce_field( 'swda_simpan_pengaturan' ); ?>
              <input type="hidden" name="swda_action" value="simpan_pengaturan" />
              <div class="swda-field">
                <label for="swda-nama-universitas">Nama Universitas</label>
                <input type="text" id="swda-nama-universitas" name="swda_nama_universitas" class="swda-input" maxlength="255" value="<?php echo esc_attr( $brandName ); ?>" />
              </div>
              <p><button type="submit" class="swda-btn-primary">Simpan Pengaturan</button></p>
            </form>
          </div>
        </div>
      </section>
      <?php endif; ?>
    </div>
  </div>
</div>