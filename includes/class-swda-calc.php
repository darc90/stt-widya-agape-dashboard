<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Kelas murni kalkulator biaya (tanpa output HTML, tanpa $_POST).
 * Dipakai di shortcode publik, form dashboard, dan unit test.
 */
class SWDA_Calc {

    /** Format angka ke format Rupiah (RP 1.000.000) */
    public static function format_rp( $n ) {
        if ( $n === '' || $n === 0 ) {
            return 'RP 0';
        }
        $n = (int) $n;
        $neg = $n < 0;
        $n = abs( $n );
        $rib = number_format( $n, 0, ',', '.' );
        return $neg ? 'RP -' . $rib : 'RP ' . $rib;
    }

    /** Normalisasi nama paket: lowercase, strip, ganti spasi dengan _ */
    public static function normalize_package( $pkg ) {
        if ( $pkg === '' ) {
            return '';
        }
        $pkg = trim( $pkg );
        $pkg = mb_strtolower( $pkg, 'UTF-8' );
        $pkg = preg_replace( '/\s+/', '_', $pkg );
        return $pkg;
    }

    /** Kalkulasi total biaya berdasarkan paket, SKS, dan opsi komponen */
    public static function calculate( $pkg, $sks = 0, $opts = [] ) {
        // Data paket per-modul (dari draft website). 4 paket biaya.
        $packages = [
            's1_pagi'   => [ 'tarif_sks' => 75000, 'tarif_flat' => null, 'komponen' => [
                'pendaftaran'   => 200000,
                'daftar_ulang'  => 150000,
                'perpustakaan'  => 50000,
                'ujian'         => 100000,
                'wisuda'        => 800000,
                'cuti'          => 100000,
                'jas_almamater' => 500000,
            ] ],
            's1_malam'  => [ 'tarif_sks' => 200000, 'tarif_flat' => null, 'komponen' => [
                'pendaftaran'   => 300000,
                'daftar_ulang'  => 200000,
                'perpustakaan'  => 75000,
                'ujian'         => 150000,
                'wisuda'        => 1000000,
                'cuti'          => 150000,
                'jas_almamater' => 800000,
            ] ],
            's2_malam'  => [ 'tarif_sks' => 450000, 'tarif_flat' => null, 'komponen' => [
                'pendaftaran'   => 500000,
                'daftar_ulang'  => 300000,
                'perpustakaan'  => 100000,
                'ujian'         => 200000,
                'wisuda'        => 1500000,
                'cuti'          => 200000,
                'jas_almamater' => 1000000,
            ] ],
            's3_pagi'   => [ 'tarif_sks' => null, 'tarif_flat' => 8000000, 'komponen' => [] ],
        ];

        $key = self::normalize_package( $pkg );
        $pkgData = $packages[ $key ] ?? [];

        $total = 0;

        // Jika paket biaya flat (S3)
        if ( $pkgData['tarif_flat'] !== null ) {
            $total = (int) $pkgData['tarif_flat'];
            // Tambah komponen opsional jika dipilih
            foreach ( $pkgData['komponen'] as $key => $harga ) {
                if ( ! empty( $opts[ $key ] ) ) {
                    $total += (int) $harga;
                }
            }
            return [
                'total'       => $total,
                'tarif_sks'   => 0,
                'tarif_flat'  => $pkgData['tarif_flat'],
                'komponen'    => $pkgData['komponen'],
                'breakdown'   => self::build_breakdown( $total, $pkgData['komponen'], $opts ),
            ];
        }

        // Jika tarif per SKS
        $tarif_sks = $pkgData['tarif_sks'] ?? 0;
        $hitung_sks = (int) $sks * $tarif_sks;
        $total = $hitung_sks;

        // Tambah komponen opsional jika dipilih
        foreach ( $pkgData['komponen'] as $key => $harga ) {
            if ( ! empty( $opts[ $key ] ) ) {
                $total += (int) $harga;
            }
        }

        $breakdown = self::build_breakdown( $total, $pkgData['komponen'], $opts );

        return [
            'total'       => $total,
            'tarif_sks'   => $tarif_sks,
            'tarif_flat'  => null,
            'komponen'    => $pkgData['komponen'],
            'breakdown'   => $breakdown,
        ];
    }

    /** Membangun array breakdown (detail per komponen) */
    private static function build_breakdown( $total, $komponen, $opts ) {
        $breakdown = [];
        $running = $total;

        foreach ( $komponen as $key => $harga ) {
            $val = ! empty( $opts[ $key ] ) ? (int) $harga : 0;
            if ( $val > 0 || $running > 0 ) {
                $breakdown[ $key ] = [
                    'label'       => ucfirst( str_replace( '_', ' ', $key ) ),
                    'harga'       => $harga,
                    'terpilih'    => $val,
                    'sisa_total' => $running - $val,
                ];
                $running -= $val;
            }
        }
        // Sisa (jika total tidak habis dibagi komponen)
        $breakdown['sisa'] = [
            'label'       => 'Sisa Total',
            'harga'       => $total,
            'terpilih'    => $total,
            'sisa_total'  => 0,
        ];

        return $breakdown;
    }

    /** Build pesan WhatsApp dengan total biaya */
    public static function build_wa_message( $pkg, $sks, $opts, $calc ) {
        $pkgName = ucfirst( self::normalize_package( $pkg ) );
        $lines = [];

        $lines[] = "🎓 " . $pkgName . " - Estimasi Biaya";

        // Tambah SKS info
        if ( $calc['tarif_sks'] > 0 ) {
            $lines[] = "SKS: " . number_format( $sks, 0, ',', '.' ) . " × RP " . number_format( $calc['tarif_sks'], 0, ',', '.' );
            $lines[] = "Biaya per SKS: RP " . number_format( $calc['tarif_sks'], 0, ',', '.' );
        } elseif ( $calc['tarif_flat'] ) {
            $lines[] = "Biaya per Semester: " . SWDA_Calc::format_rp( $calc['tarif_flat'] );
        }

        // Detail komponen
        foreach ( $calc['breakdown'] as $key => $detail ) {
            if ( isset( $detail['sisa'] ) ) {
                // Baris total
                $lines[] = SWDA_Calc::format_rp( $detail['sisa']['harga'] ) . " - " . $detail['label'];
            } elseif ( $detail['terpilih'] > 0 ) {
                $lines[] = "+ " . SWDA_Calc::format_rp( $detail['terpilih'] ) . " - " . $detail['label'];
            }
        }

        // Total akhir
        $lines[] = "Total: " . SWDA_Calc::format_rp( $calc['total'] );

        // Tombol WhatsApp
        $wa_number = self::normalize_wa_number( get_option( 'swda_no_wa' ) ?? '6281220393836' );
        $message = urlencode( implode( "\n", $lines ) );
        return "https://wa.me/{$wa_number}?text={$message}";
    }

    /** Normalisasi nomor WhatsApp: hanya angka, awali 62 */
    public static function normalize_wa_number( $raw ) {
        $n = preg_replace( '/\D/', '', $raw );
        if ( substr( $n, 0, 2 ) !== '62' ) {
            $n = '62' . $n;
        }
        return $n;
    }

    /** Bangun URL WhatsApp */
    public static function build_wa_url( $no_wa, $message ) {
        return 'https://wa.me/' . $no_wa . '?text=' . urlencode( $message );
    }
}