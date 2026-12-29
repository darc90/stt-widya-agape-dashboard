<div class="swda-app">
  <aside class="swda-sidebar">
    <div class="swda-brand">
      <div class="swda-brand-icon">WA</div>
      <div class="swda-brand-text">
        <div class="swda-brand-title">STT Widya Agape</div>
        <div class="swda-brand-sub">Dashboard</div>
      </div>
    </div>

    <div class="swda-menu-label">MENU UTAMA</div>
    <nav class="swda-nav">
      <a href="#swda-artikel" class="swda-link active">
        <span class="dashicons dashicons-admin-post"></span><span>Artikel</span>
      </a>
      <a href="#swda-foto" class="swda-link">
        <span class="dashicons dashicons-format-gallery"></span><span>Foto</span>
      </a>
      <a href="#swda-biaya" class="swda-link">
        <span class="dashicons dashicons-money-alt"></span><span>Biaya Fakultas</span>
      </a>
      <a href="#swda-jadwal-dosen" class="swda-link">
        <span class="dashicons dashicons-groups"></span><span>Jadwal Dosen</span>
      </a>
      <a href="#swda-jadwal-event" class="swda-link">
        <span class="dashicons dashicons-calendar-alt"></span><span>Jadwal Event</span>
      </a>
    </nav>

    <div class="swda-menu-label">SISTEM</div>
    <nav class="swda-nav">
      <a href="#swda-pengaturan" class="swda-link">
        <span class="dashicons dashicons-admin-generic"></span><span>Pengaturan</span>
      </a>
      <?php if ( current_user_can( 'manage_options' ) ) : ?>
      <a href="<?php echo esc_url( admin_url( 'index.php?swda_wp=1' ) ); ?>" class="swda-link swda-link-muted">
        <span class="dashicons dashicons-wordpress"></span><span>WP Admin (Asli)</span>
      </a>
      <?php endif; ?>
      <a href="<?php echo esc_url( wp_logout_url( wp_login_url() ) ); ?>" class="swda-link swda-link-muted">
        <span class="dashicons dashicons-exit"></span><span>Keluar</span>
      </a>
    </nav>

    <div class="swda-sidebar-foot">
      <div class="swda-user">
        <?php $u = wp_get_current_user(); echo get_avatar( $u->ID, 32 ); ?>
        <div class="swda-user-meta">
          <div class="swda-user-name"><?php echo esc_html( $u->display_name ); ?></div>
          <div class="swda-user-role"><?php echo current_user_can('manage_options') ? 'Administrator' : 'Pengelola'; ?></div>
        </div>
      </div>
    </div>
  </aside>

  <div class="swda-main">
    <header class="swda-topbar">
      <div>
        <h1 class="swda-page-title" id="swda-page-title">Artikel</h1>
        <p class="swda-page-sub">Kelola konten website STT Widya Agape</p>
      </div>
      <div class="swda-topbar-right">
        <a class="swda-btn-ghost" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank">Lihat Website</a>
      </div>
    </header>

    <div class="swda-content">
      <section id="swda-artikel" class="swda-panel active">
        <?php SWDA_Admin::tabel( $GLOBALS['wpdb']->prefix . 'swda_artikel', 'Artikel', [ 'Judul', 'Penulis', 'Status', 'Tanggal' ] ); ?>
      </section>

      <section id="swda-foto" class="swda-panel">
        <?php SWDA_Admin::tabel( $GLOBALS['wpdb']->prefix . 'swda_foto', 'Foto', [ 'Judul', 'File', 'Keterangan', 'Uploaded_by' ] ); ?>
      </section>

      <section id="swda-biaya" class="swda-panel">
        <?php SWDA_Admin::tabel( $GLOBALS['wpdb']->prefix . 'swda_biaya_fakultas', 'Biaya Fakultas', [ 'Fakultas', 'Program_studi', 'Biaya', 'Mata_kuliah', 'Semester', 'Tahun_ajaran' ] ); ?>
      </section>

      <section id="swda-jadwal-dosen" class="swda-panel">
        <?php SWDA_Admin::tabel( $GLOBALS['wpdb']->prefix . 'swda_jadwal_dosen', 'Jadwal Dosen', [ 'Dosen', 'Mata_kuliah', 'Hari', 'Jam_mulai', 'Jam_selesai', 'Ruangan' ] ); ?>
      </section>

      <section id="swda-jadwal-event" class="swda-panel">
        <?php SWDA_Admin::tabel( $GLOBALS['wpdb']->prefix . 'swda_jadwal_event', 'Jadwal Event', [ 'Judul', 'Tanggal', 'Waktu', 'Lokasi', 'Keterangan' ] ); ?>
      </section>

      <section id="swda-pengaturan" class="swda-panel">
        <div class="swda-panel-block">
          <div class="swda-panel-head"><h3>Identitas Universitas</h3></div>
          <div class="swda-form-wrap">
            <form method="post" action="options.php">
              <?php settings_fields( 'swda' ); do_settings_sections( 'swda' ); submit_button( 'Simpan Pengaturan' ); ?>
            </form>
          </div>
        </div>
        <p class="swda-note">Mode develop: semua role diarahkan ke dashboard ini. Administrator tetap bisa buka WP Admin asli lewat menu "WP Admin (Asli)".</p>
      </section>
    </div>
  </div>
</div>