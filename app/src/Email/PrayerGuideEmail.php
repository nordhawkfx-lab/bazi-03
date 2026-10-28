<?php

declare(strict_types=1);

namespace App\Email;

final class PrayerGuideEmail
{
    public const SUBJECT = 'Panduan Cara Berdoa — Siap Diunduh';
    public const DRIVE_URL = 'https://drive.google.com/drive/folders/1HhHNUyB4BEQ878kcNKShNFq5hqg3XIBR?usp=sharing';
    public const SITE_URL = 'https://bazilifepath.com/';
    public const WHATSAPP_URL = 'https://wa.me/628999388000?text=Halo%20Admin%20DJNordhawk%2C%20saya%20ingin%20bertanya%20tentang%20materi%20Cara%20Berdoa.';
    public const INSTAGRAM_URL = 'https://www.instagram.com/djnordhawk/';
    public const THREADS_URL = 'https://www.threads.com/@djnordhawk';
    public const YOUTUBE_URL = 'https://www.youtube.com/@DJNORDHAWK';
    public const VENUS_ARTICLE_URL = 'https://bazilifepath.com/artikel/love-path/venus-in-rashi-vedic-astrology.html';

    public function html(string $recipientName = ''): string
    {
        $greeting = $this->greeting($recipientName);

        return <<<HTML
<!doctype html>
<html lang="id" xmlns="http://www.w3.org/1999/xhtml">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="x-apple-disable-message-reformatting">
  <meta name="color-scheme" content="light only">
  <meta name="supported-color-schemes" content="light only">
  <title>Panduan Cara Berdoa — DJNordhawk</title>
  <style>
    html,body{margin:0!important;padding:0!important;width:100%!important;background:#eee9df!important}
    table,td{border-collapse:collapse!important;mso-table-lspace:0pt!important;mso-table-rspace:0pt!important}
    img{border:0;outline:none;text-decoration:none;-ms-interpolation-mode:bicubic;display:block}
    a{text-decoration:none}
    .show-mobile{display:none!important;max-height:0!important;overflow:hidden!important}
    @media only screen and (max-width:640px){
      .email-shell{width:100%!important}
      .pad-x{padding-left:24px!important;padding-right:24px!important}
      .hero-title{font-size:36px!important;line-height:42px!important}
      .body-copy{font-size:16px!important;line-height:26px!important}
      .button-link{display:block!important;text-align:center!important}
      .stack-cell{display:block!important;width:100%!important}
      .desktop-spacer{display:none!important}
      .show-mobile{display:block!important;max-height:none!important;overflow:visible!important}
    }
  </style>
</head>
<body style="margin:0;padding:0;background:#eee9df;color:#1d1b18;font-family:Arial,Helvetica,sans-serif">
  <div style="display:none;max-height:0;overflow:hidden;opacity:0;color:transparent">Materi Cara Berdoa dari DJNordhawk sudah dapat Anda unduh. &nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;</div>
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#eee9df">
    <tr>
      <td align="center" style="padding:28px 12px 40px">
        <table role="presentation" class="email-shell" width="640" cellpadding="0" cellspacing="0" border="0" style="width:640px;max-width:640px;background:#fffdf8;border:1px solid #ded7ca;border-radius:18px;overflow:hidden;box-shadow:0 14px 40px rgba(49,39,29,.08)">
          <tr>
            <td class="pad-x" style="padding:24px 42px 22px;background:#ffffff;border-bottom:1px solid #eee8dc">
              <a href="https://bazilifepath.com/" aria-label="Kunjungi Bazi Life Path">
                <img src="cid:djnordhawk-logo" width="360" alt="DJNordhawk — BaZi, Vedic, Javanese Esoteric" style="width:360px;max-width:100%;height:auto">
              </a>
            </td>
          </tr>
          <tr>
            <td class="pad-x" style="padding:16px 42px;background:#171512;border-bottom:1px solid #2f2b27">
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                <tr>
                  <td class="stack-cell" valign="middle" style="width:34%;padding-right:12px">
                    <p style="margin:0;color:#bfb5aa;font-size:11px;line-height:17px;font-weight:700;letter-spacing:1.1px;text-transform:uppercase">Ikuti @djnordhawk</p>
                  </td>
                  <td class="stack-cell" valign="middle" style="width:66%">
                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                      <tr>
                        <td width="33.33%" style="padding:0 4px">
                          <a href="https://www.instagram.com/djnordhawk/" target="_blank" style="display:block;padding:8px 4px;border:1px solid #4b4540;border-radius:7px;color:#ffffff;font-size:11px;line-height:16px;font-weight:700;text-align:center">
                            <img src="cid:social-instagram" width="20" height="20" alt="" style="display:inline-block;width:20px;height:20px;vertical-align:middle;margin-right:5px">Instagram
                          </a>
                        </td>
                        <td width="33.33%" style="padding:0 4px">
                          <a href="https://www.threads.com/@djnordhawk" target="_blank" style="display:block;padding:8px 4px;border:1px solid #4b4540;border-radius:7px;color:#ffffff;font-size:11px;line-height:16px;font-weight:700;text-align:center">
                            <img src="cid:social-threads" width="20" height="20" alt="" style="display:inline-block;width:20px;height:20px;vertical-align:middle;margin-right:5px">Threads
                          </a>
                        </td>
                        <td width="33.33%" style="padding:0 4px">
                          <a href="https://www.youtube.com/@DJNORDHAWK" target="_blank" style="display:block;padding:8px 4px;border:1px solid #4b4540;border-radius:7px;color:#ffffff;font-size:11px;line-height:16px;font-weight:700;text-align:center">
                            <img src="cid:social-youtube" width="20" height="20" alt="" style="display:inline-block;width:20px;height:20px;vertical-align:middle;margin-right:5px">YouTube
                          </a>
                        </td>
                      </tr>
                    </table>
                  </td>
                </tr>
              </table>
            </td>
          </tr>
          <tr>
            <td>
              <img src="cid:prayer-guide-hero" width="640" alt="Ilustrasi tangan terbuka menghadap fajar di pegunungan Indonesia" style="width:100%;max-width:640px;height:auto">
            </td>
          </tr>
          <tr>
            <td class="pad-x" style="padding:42px 52px 18px">
              <p style="margin:0 0 18px;color:#9d2118;font-size:12px;line-height:18px;font-weight:700;letter-spacing:2.2px;text-transform:uppercase">Materi Pilihan · DJNordhawk</p>
              <h1 class="hero-title" style="margin:0 0 22px;color:#171512;font-family:Georgia,'Times New Roman',serif;font-size:45px;line-height:51px;font-weight:400;letter-spacing:-1.2px">Sebuah panduan untuk doa yang lebih jernih.</h1>
              <p class="body-copy" style="margin:0 0 16px;color:#2f2b26;font-size:17px;line-height:29px">{$greeting}</p>
              <p class="body-copy" style="margin:0;color:#2f2b26;font-size:17px;line-height:29px">Saya menyiapkan materi <strong>Cara Berdoa</strong> untuk membantu Anda menyusun doa dengan lebih sadar—jelas dalam niat, hangat dalam penghayatan, dan nyata dalam tindakan.</p>
            </td>
          </tr>
          <tr>
            <td class="pad-x" style="padding:18px 52px 10px">
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f5efe4;border-left:4px solid #a7251c;border-radius:0 12px 12px 0">
                <tr>
                  <td style="padding:23px 24px">
                    <p style="margin:0;color:#241f1a;font-family:Georgia,'Times New Roman',serif;font-size:21px;line-height:31px;font-style:italic">“Doa perlu menjulang ke langit, tetapi tetap berakar di bumi.”</p>
                  </td>
                </tr>
              </table>
            </td>
          </tr>
          <tr>
            <td class="pad-x" style="padding:26px 52px 12px">
              <p style="margin:0 0 15px;color:#6d6256;font-size:12px;line-height:18px;font-weight:700;letter-spacing:1.8px;text-transform:uppercase">Di dalam materi</p>
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                <tr>
                  <td width="28" valign="top" style="padding:4px 12px 15px 0;color:#a7251c;font-size:18px;font-weight:700">01</td>
                  <td valign="top" style="padding:0 0 15px;color:#342f29;font-size:15px;line-height:24px"><strong style="color:#171512">Struktur doa</strong><br>Pembuka, isi, dan sarana yang menghubungkan niat dengan langkah nyata.</td>
                </tr>
                <tr>
                  <td width="28" valign="top" style="padding:4px 12px 15px 0;color:#a7251c;font-size:18px;font-weight:700">02</td>
                  <td valign="top" style="padding:0 0 15px;color:#342f29;font-size:15px;line-height:24px"><strong style="color:#171512">Cara mengucapkan dan mencatat</strong><br>Panduan sederhana untuk berdoa, menenangkan diri, dan membuat jurnal.</td>
                </tr>
                <tr>
                  <td width="28" valign="top" style="padding:4px 12px 0 0;color:#a7251c;font-size:18px;font-weight:700">03</td>
                  <td valign="top" style="padding:0;color:#342f29;font-size:15px;line-height:24px"><strong style="color:#171512">Waktu dan kebiasaan</strong><br>Cara membangun ritme doa yang dekat dengan kehidupan sehari-hari.</td>
                </tr>
              </table>
            </td>
          </tr>
          <tr>
            <td class="pad-x" style="padding:30px 52px 34px">
              <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                <tr>
                  <td bgcolor="#a7251c" style="border-radius:8px;box-shadow:0 8px 20px rgba(167,37,28,.22)">
                    <a class="button-link" href="https://drive.google.com/drive/folders/1HhHNUyB4BEQ878kcNKShNFq5hqg3XIBR?usp=sharing" target="_blank" style="display:inline-block;padding:16px 28px;color:#ffffff;font-size:16px;line-height:20px;font-weight:700;letter-spacing:.2px">Buka &amp; Unduh Materi&nbsp;&nbsp;→</a>
                  </td>
                </tr>
              </table>
              <p style="margin:17px 0 0;color:#766b5e;font-size:12px;line-height:19px">Jika tombol tidak berfungsi, buka tautan ini:<br><a href="https://drive.google.com/drive/folders/1HhHNUyB4BEQ878kcNKShNFq5hqg3XIBR?usp=sharing" style="color:#8f2018;text-decoration:underline;word-break:break-all">Google Drive — Materi Cara Berdoa</a></p>
            </td>
          </tr>
          <tr>
            <td class="pad-x" style="padding:0 52px">
              <div style="height:1px;background:#e7dfd2;font-size:1px;line-height:1px">&nbsp;</div>
            </td>
          </tr>
          <tr>
            <td class="pad-x" style="padding:34px 52px 6px">
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#171b26;border-radius:12px;overflow:hidden">
                <tr>
                  <td>
                    <a href="https://bazilifepath.com/artikel/love-path/venus-in-rashi-vedic-astrology.html" target="_blank">
                      <img src="cid:venus-love-teaser" width="536" alt="Ilustrasi Venus untuk artikel karakter cinta berdasarkan Vedic Astrology" style="width:100%;max-width:536px;height:auto">
                    </a>
                  </td>
                </tr>
                <tr>
                  <td style="padding:25px 26px 27px">
                    <p style="margin:0 0 9px;color:#d5a95f;font-size:11px;line-height:17px;font-weight:700;letter-spacing:1.5px;text-transform:uppercase">Teaser · Love Path</p>
                    <h2 style="margin:0 0 11px;color:#ffffff;font-family:Georgia,'Times New Roman',serif;font-size:27px;line-height:34px;font-weight:400">Cek cara kamu mencintai.</h2>
                    <p style="margin:0 0 18px;color:#d1d2d7;font-size:14px;line-height:23px">Posisi Venus di birth chart menunjukkan cara kamu mengekspresikan kasih, merasakan ketertarikan, dan membangun kedekatan dalam relasi.</p>
                    <a href="https://bazilifepath.com/artikel/love-path/venus-in-rashi-vedic-astrology.html" target="_blank" style="display:inline-block;padding:12px 17px;background:#f1dfc4;border-radius:7px;color:#30231a;font-size:13px;line-height:18px;font-weight:700">Cek Cara Kamu Mencintai&nbsp;&nbsp;→</a>
                  </td>
                </tr>
              </table>
            </td>
          </tr>
          <tr>
            <td class="pad-x" style="padding:34px 52px 38px">
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                <tr>
                  <td class="stack-cell" valign="top" style="width:55%;padding-right:18px">
                    <p style="margin:0 0 8px;color:#171512;font-family:Georgia,'Times New Roman',serif;font-size:21px;line-height:27px">Ingin memahami Life Path Anda?</p>
                    <p style="margin:0;color:#62594f;font-size:14px;line-height:22px">Temukan pendekatan BaZi, Vedic, dan Javanese Esoteric dari DJNordhawk.</p>
                  </td>
                  <td class="desktop-spacer" width="18">&nbsp;</td>
                  <td class="stack-cell" valign="middle" align="right" style="width:45%">
                    <div class="show-mobile" style="height:18px">&nbsp;</div>
                    <a href="https://bazilifepath.com/" style="display:inline-block;border:1px solid #b8ab9a;border-radius:7px;padding:12px 18px;color:#312b25;font-size:14px;line-height:18px;font-weight:700">Kunjungi Bazi Life Path →</a>
                  </td>
                </tr>
              </table>
            </td>
          </tr>
          <tr>
            <td class="pad-x" style="padding:28px 52px;background:#191714">
              <p style="margin:0 0 8px;color:#ffffff;font-size:15px;line-height:23px;font-weight:700">Butuh bantuan, reservasi, atau ingin bertanya?</p>
              <p style="margin:0 0 18px;color:#cfc5b9;font-size:14px;line-height:22px">Admin DJNordhawk siap membantu melalui WhatsApp di 08 999 388 000.</p>
              <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">
                <tr>
                  <td bgcolor="#0b6b38" style="border-radius:8px;box-shadow:0 8px 20px rgba(11,107,56,.26)">
                    <a class="button-link" href="https://wa.me/628999388000?text=Halo%20Admin%20DJNordhawk%2C%20saya%20ingin%20bertanya%20tentang%20materi%20Cara%20Berdoa." target="_blank" style="display:block;padding:15px 22px;color:#ffffff;font-size:15px;line-height:20px;font-weight:700;text-align:center">Chat Admin di WhatsApp&nbsp;&nbsp;→</a>
                  </td>
                </tr>
              </table>
            </td>
          </tr>
          <tr>
            <td class="pad-x" style="padding:22px 52px 28px;background:#0f0e0d;border-top:1px solid #24211f;text-align:center">
              <p style="margin:0 0 8px;color:#a89e92;font-size:11px;line-height:18px;letter-spacing:1.2px;text-transform:uppercase">DJNordhawk · Bazi Life Path</p>
              <p style="margin:0;color:#756d64;font-size:11px;line-height:18px">BaZi × Vedic × Javanese Esoteric<br><a href="https://bazilifepath.com/" style="color:#b9aa99;text-decoration:underline">bazilifepath.com</a></p>
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
HTML;
    }

    public function text(string $recipientName = ''): string
    {
        $greeting = trim($recipientName) === '' ? 'Halo,' : 'Halo ' . trim($recipientName) . ',';

        return <<<TEXT
PANDUAN CARA BERDOA — DJNORDHAWK

{$greeting}

Saya menyiapkan materi Cara Berdoa untuk membantu Anda menyusun doa dengan lebih sadar—jelas dalam niat, hangat dalam penghayatan, dan nyata dalam tindakan.

Di dalam materi:
1. Struktur pembuka, isi, dan sarana.
2. Cara mengucapkan doa dan membuat jurnal.
3. Waktu dan kebiasaan berdoa.

Buka dan unduh materi:
https://drive.google.com/drive/folders/1HhHNUyB4BEQ878kcNKShNFq5hqg3XIBR?usp=sharing

Kunjungi Bazi Life Path:
https://bazilifepath.com/

Reservasi dan pertanyaan — Admin DJNordhawk:
WhatsApp 08 999 388 000
https://wa.me/628999388000?text=Halo%20Admin%20DJNordhawk%2C%20saya%20ingin%20bertanya%20tentang%20materi%20Cara%20Berdoa.

Ikuti @djnordhawk:
Instagram: https://www.instagram.com/djnordhawk/
Threads: https://www.threads.com/@djnordhawk
YouTube: https://www.youtube.com/@DJNORDHAWK

Cek cara kamu mencintai melalui posisi Venus di birth chart:
https://bazilifepath.com/artikel/love-path/venus-in-rashi-vedic-astrology.html

DJNordhawk
BaZi × Vedic × Javanese Esoteric
TEXT;
    }

    private function greeting(string $recipientName): string
    {
        $name = trim($recipientName);
        if ($name === '') {
            return 'Halo,';
        }

        return 'Halo ' . htmlspecialchars($name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . ',';
    }
}
