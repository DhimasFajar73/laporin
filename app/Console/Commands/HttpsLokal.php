<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

/**
 * Pintu HTTPS untuk mencoba kamera dan fitur lain yang butuh HTTPS dari HP di
 * jaringan yang sama. Menjalankan Apache Laragon sebagai proses tersendiri yang
 * meneruskan ke `artisan serve` dan Reverb; Apache Laragon yang biasa tidak diubah.
 */
class HttpsLokal extends Command
{
    protected $signature = 'https:lokal
        {--port=8443 : Port HTTPS}
        {--ke=8000 : Port artisan serve}
        {--apache= : Lokasi httpd.exe bila bukan di C:\laragon}';

    protected $description = 'Buka aplikasi lewat HTTPS di jaringan lokal, untuk mencoba kamera dari HP';

    public function handle(): int
    {
        if (! app()->environment('local')) {
            $this->error('Hanya untuk komputer pengembangan (APP_ENV=local).');

            return self::FAILURE;
        }

        $daftar = glob('C:/laragon/bin/apache/*/bin/httpd.exe') ?: [];
        $apache = $this->option('apache') ?: end($daftar);

        if (! $apache || ! is_file($apache)) {
            $this->error('httpd.exe tidak ditemukan. Tulis lokasinya dengan --apache=');

            return self::FAILURE;
        }

        $ip = $this->ipLokal();
        $port = (int) $this->option('port');
        $folder = storage_path('https');
        File::ensureDirectoryExists($folder);

        if (! $this->siapkanSertifikat($folder, $ip)) {
            $this->error('Sertifikat gagal dibuat: ' . openssl_error_string());

            return self::FAILURE;
        }

        File::put("{$folder}/httpd.conf", $this->konfigurasi($folder, dirname($apache, 2), $port, (int) $this->option('ke')));

        $this->info("Buka di HP: https://{$ip}:{$port}");
        $this->line('Browser memperingatkan sertifikatnya karena dibuat sendiri. Pilih Lanjutan, lalu lanjutkan.');
        $this->line('Biarkan artisan serve tetap berjalan. Tekan Ctrl+C untuk berhenti.');

        // -X: satu proses di terminal ini, jadi ikut berhenti bersama Ctrl+C.
        $proses = new Process([$apache, '-X', '-f', "{$folder}/httpd.conf"], timeout: null, cwd: dirname($apache));

        return $proses->run(fn ($jenis, $isi) => $this->output->write($isi));
    }

    /** Alamat komputer ini di jaringan. Soket UDP hanya memilih rute; tidak ada data yang dikirim. */
    private function ipLokal(): string
    {
        $soket = @stream_socket_client('udp://192.0.2.1:9');
        $nama = $soket ? (string) stream_socket_get_name($soket, false) : '';

        return $nama !== '' ? strstr($nama, ':', true) : gethostbyname(gethostname());
    }

    /** Dibuat ulang hanya bila alamat IP berganti atau sertifikat hampir habis. */
    private function siapkanSertifikat(string $folder, string $ip): bool
    {
        $lama = is_file("{$folder}/sertifikat.pem") ? openssl_x509_parse(File::get("{$folder}/sertifikat.pem")) : false;

        if ($lama && ($lama['subject']['CN'] ?? '') === $ip && $lama['validTo_time_t'] > time() + 86400) {
            return true;
        }

        File::put("{$folder}/openssl.cnf", implode("\n", [
            '[req]', 'distinguished_name = dn', '[dn]', '[ext]',
            'basicConstraints = critical, CA:FALSE',
            'keyUsage = critical, digitalSignature, keyEncipherment',
            'extendedKeyUsage = serverAuth',
            "subjectAltName = IP:{$ip}, IP:127.0.0.1, DNS:localhost", '',
        ]));

        $opsi = ['config' => "{$folder}/openssl.cnf", 'x509_extensions' => 'ext', 'digest_alg' => 'sha256', 'private_key_bits' => 2048];
        $kunci = openssl_pkey_new($opsi);
        $permintaan = $kunci ? openssl_csr_new(['commonName' => $ip], $kunci, $opsi) : false;
        $sertifikat = $permintaan ? openssl_csr_sign($permintaan, null, $kunci, 365, $opsi, random_int(1, PHP_INT_MAX)) : false;

        return $sertifikat
            && openssl_x509_export_to_file($sertifikat, "{$folder}/sertifikat.pem")
            && openssl_pkey_export_to_file($kunci, "{$folder}/kunci.pem", null, $opsi);
    }

    private function konfigurasi(string $folder, string $akar, int $port, int $ke): string
    {
        [$folder, $akar] = str_replace('\\', '/', [$folder, $akar]);
        $reverb = (int) config('reverb.servers.reverb.port', 8080);

        return <<<CONF
            ServerRoot "{$akar}"
            Listen {$port}
            ServerName localhost
            PidFile "{$folder}/httpd.pid"
            ErrorLog "{$folder}/galat.log"
            LogLevel warn

            LoadModule authz_core_module modules/mod_authz_core.so
            LoadModule headers_module modules/mod_headers.so
            LoadModule socache_shmcb_module modules/mod_socache_shmcb.so
            LoadModule ssl_module modules/mod_ssl.so
            LoadModule proxy_module modules/mod_proxy.so
            LoadModule proxy_http_module modules/mod_proxy_http.so
            LoadModule proxy_wstunnel_module modules/mod_proxy_wstunnel.so

            SSLEngine on
            SSLSessionCache "shmcb:{$folder}/sesi"
            SSLProtocol -all +TLSv1.2 +TLSv1.3
            SSLCertificateFile "{$folder}/sertifikat.pem"
            SSLCertificateKeyFile "{$folder}/kunci.pem"

            # Alamat pengunjung ditulis di sini, bukan diambil dari kiriman pengunjung.
            RequestHeader unset X-Forwarded-For early
            RequestHeader unset X-Forwarded-Host early
            RequestHeader unset X-Forwarded-Port early
            RequestHeader set X-Forwarded-Proto https

            ProxyRequests Off
            ProxyPreserveHost On
            ProxyTimeout 120
            ProxyPass /app/ ws://127.0.0.1:{$reverb}/app/
            ProxyPass / http://127.0.0.1:{$ke}/ disablereuse=On

            CONF;
    }
}
