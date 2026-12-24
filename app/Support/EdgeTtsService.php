<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

class EdgeTtsService
{
    private const TRUSTED_TOKEN = '6A5AA1D4EAFF4E9FB37E23D68491D6F4';

    private const GEC_VERSION = '2-143.0.3650.75';

    /**
     * Synthesize text to MP3 bytes via Microsoft Edge Neural TTS (id-ID-GadisNeural / id-ID-ArdiNeural / etc.).
     */
    public static function synthesize(string $text, string $voice = 'id-ID-GadisNeural', string $rate = '+0%', string $pitch = '+0Hz', ?string $fallbackVoice = null): ?string
    {
        $cleanText = trim(preg_replace('/\s+/', ' ', $text) ?? '');
        if ($cleanText === '') {
            return null;
        }
        $cleanText = mb_substr($cleanText, 0, 600);

        $cacheKey = 'ulin_edge_tts_'.md5("{$voice}|{$rate}|{$pitch}|{$cleanText}");
        $cached = Cache::get($cacheKey);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $mp3 = null;
        try {
            $mp3 = self::fetchMp3FromEdge($cleanText, $voice, $rate, $pitch);
        } catch (\Throwable) {
            $mp3 = null;
        }

        if (($mp3 === null || $mp3 === '') && $fallbackVoice && $fallbackVoice !== $voice) {
            try {
                $mp3 = self::fetchMp3FromEdge($cleanText, $fallbackVoice, $rate, $pitch);
            } catch (\Throwable) {
                $mp3 = null;
            }
        }

        if (is_string($mp3) && $mp3 !== '') {
            Cache::put($cacheKey, $mp3, now()->addHours(12));

            return $mp3;
        }

        return null;
    }

    /**
     * Map ULin speaker + variant config to Edge Neural Voice & SSML prosody.
     *
     * @param  array<string, mixed>  $cfg
     * @return array{voice: string, rate: string, pitch: string}
     */
    public static function resolveVoiceAndProsody(array $cfg): array
    {
        $lang = (string) ($cfg['lang'] ?? 'id-ID');
        $gender = (string) ($cfg['gender'] ?? 'female');
        $explicitNeural = (string) ($cfg['neural'] ?? '');

        if ($explicitNeural !== '' && preg_match('/^[a-z]{2,3}-[A-Z]{2}-[A-Za-z0-9]+Neural$/', $explicitNeural)) {
            $voice = $explicitNeural;
        } else {
            $voice = match (true) {
                str_starts_with(strtolower($lang), 'en') && $gender === 'male' => 'en-US-GuyNeural',
                str_starts_with(strtolower($lang), 'en') => 'en-US-AriaNeural',
                $gender === 'male' => 'id-ID-ArdiNeural',
                default => 'id-ID-GadisNeural',
            };
        }

        $rateFloat = (float) ($cfg['rate'] ?? 1.0);
        $ratePct = (int) round(($rateFloat - 1.0) * 100);
        $ratePct = max(-50, min(80, $ratePct));
        $rateStr = ($ratePct >= 0 ? '+' : '').$ratePct.'%';

        $pitchFloat = (float) ($cfg['pitch'] ?? 1.0);
        $pitchHz = (int) round(($pitchFloat - 1.0) * 35);
        $pitchHz = max(-35, min(35, $pitchHz));
        $pitchStr = ($pitchHz >= 0 ? '+' : '').$pitchHz.'Hz';

        return [
            'voice' => $voice,
            'rate' => $rateStr,
            'pitch' => $pitchStr,
        ];
    }

    private static function generateSecMsGec(): ?string
    {
        $cached = Cache::get('ulin_edge_tts_gec_token');
        if (is_string($cached) && preg_match('/^[0-9A-F]{16}-[0-9A-F]{64}$/i', $cached)) {
            return $cached;
        }

        $script = base_path('app/Support/edge_tts_token.py');
        if (! is_file($script)) {
            return null;
        }

        $out = @shell_exec('python3 '.escapeshellarg($script).' 2>/dev/null');
        $token = trim((string) $out);

        if (preg_match('/^[0-9A-F]{16}-[0-9A-F]{64}$/i', $token)) {
            Cache::put('ulin_edge_tts_gec_token', $token, now()->addMinutes(4));

            return $token;
        }

        return null;
    }

    private static function fetchMp3FromEdge(string $text, string $voice, string $rate, string $pitch): ?string
    {
        $gec = self::generateSecMsGec();
        if (! $gec) {
            return null;
        }

        $reqId = bin2hex(random_bytes(16));
        $muid = strtoupper(bin2hex(random_bytes(16)));
        $host = 'speech.platform.bing.com';
        $path = '/consumer/speech/synthesize/readaloud/edge/v1?TrustedClientToken='.self::TRUSTED_TOKEN
            .'&Sec-MS-GEC='.$gec
            .'&Sec-MS-GEC-Version='.self::GEC_VERSION
            .'&ConnectionId='.$reqId;

        $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]);
        $fp = @stream_socket_client("ssl://{$host}:443", $errno, $errstr, 8, STREAM_CLIENT_CONNECT, $ctx);
        if (! $fp) {
            return null;
        }

        stream_set_timeout($fp, 10);

        $wsKey = base64_encode(random_bytes(16));
        $handshake = "GET {$path} HTTP/1.1\r\n"
            ."Host: {$host}\r\n"
            ."Upgrade: websocket\r\n"
            ."Connection: Upgrade\r\n"
            ."Sec-WebSocket-Key: {$wsKey}\r\n"
            ."Sec-WebSocket-Version: 13\r\n"
            ."Cookie: muid={$muid};\r\n"
            ."Origin: chrome-extension://jdiccldimpdaibmpdkjnbmckianbfold\r\n"
            ."User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36 Edg/143.0.0.0\r\n\r\n";

        fwrite($fp, $handshake);

        $statusLine = fgets($fp);
        if (! $statusLine || ! str_contains($statusLine, '101')) {
            fclose($fp);

            return null;
        }
        while (($line = fgets($fp)) !== false) {
            if ($line === "\r\n") {
                break;
            }
        }

        $timestamp = gmdate('D M d Y H:i:s').' GMT+0000 (Coordinated Universal Time)';
        $configMsg = "X-Timestamp:{$timestamp}\r\n"
            ."Content-Type:application/json; charset=utf-8\r\n"
            ."Path:speech.config\r\n\r\n"
            .'{"context":{"synthesis":{"audio":{"metadataoptions":{"sentenceBoundaryEnabled":"false","wordBoundaryEnabled":"false"},"outputFormat":"audio-24khz-48kbitrate-mono-mp3"}}}}';

        self::sendWsTextFrame($fp, $configMsg);

        $voiceLang = preg_match('/^([a-z]{2,3}-[A-Z]{2})-/', $voice, $m) ? $m[1] : 'id-ID';
        $escapedText = htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $ssml = "<speak version='1.0' xmlns='http://www.w3.org/2001/10/synthesis' xml:lang='{$voiceLang}'>"
            ."<voice name='{$voice}'>"
            ."<prosody pitch='{$pitch}' rate='{$rate}' volume='+0%'>{$escapedText}</prosody>"
            .'</voice></speak>';

        $ssmlMsg = "X-RequestId:{$reqId}\r\n"
            ."Content-Type:application/ssml+xml\r\n"
            ."X-Timestamp:{$timestamp}Z\r\n"
            ."Path:ssml\r\n\r\n"
            .$ssml;

        self::sendWsTextFrame($fp, $ssmlMsg);

        $audioData = '';
        while (! feof($fp)) {
            $frame = self::readWsFrame($fp);
            if ($frame === null) {
                break;
            }
            if ($frame['opcode'] === 0x8) {
                break;
            }
            if ($frame['opcode'] === 0x1 && str_contains($frame['payload'], 'Path:turn.end')) {
                break;
            }
            if ($frame['opcode'] === 0x2 && strlen($frame['payload']) >= 2) {
                $headerLen = unpack('n', substr($frame['payload'], 0, 2))[1] ?? 0;
                if (2 + $headerLen < strlen($frame['payload'])) {
                    $audioData .= substr($frame['payload'], 2 + $headerLen);
                }
            }
        }

        fclose($fp);

        return $audioData !== '' ? $audioData : null;
    }

    /**
     * @param  resource  $fp
     */
    private static function sendWsTextFrame($fp, string $payload): void
    {
        $len = strlen($payload);
        $header = chr(0x81);
        if ($len <= 125) {
            $header .= chr(0x80 | $len);
        } elseif ($len <= 65535) {
            $header .= chr(0x80 | 126).pack('n', $len);
        } else {
            $header .= chr(0x80 | 127).pack('J', $len);
        }

        $mask = random_bytes(4);
        $masked = '';
        for ($i = 0; $i < $len; $i++) {
            $masked .= $payload[$i] ^ $mask[$i % 4];
        }

        fwrite($fp, $header.$mask.$masked);
    }

    /**
     * @param  resource  $fp
     * @return array{opcode: int, payload: string}|null
     */
    private static function readWsFrame($fp): ?array
    {
        $b1 = @fread($fp, 2);
        if ($b1 === false || strlen($b1) < 2) {
            return null;
        }

        $opcode = ord($b1[0]) & 0x0F;
        $masked = (ord($b1[1]) & 0x80) !== 0;
        $len = ord($b1[1]) & 0x7F;

        if ($len === 126) {
            $ext = self::readExact($fp, 2);
            if ($ext === null) {
                return null;
            }
            $len = unpack('n', $ext)[1];
        } elseif ($len === 127) {
            $ext = self::readExact($fp, 8);
            if ($ext === null) {
                return null;
            }
            $len = unpack('J', $ext)[1];
        }

        $maskKey = $masked ? self::readExact($fp, 4) : '';
        $payload = $len > 0 ? self::readExact($fp, $len) : '';
        if ($payload === null) {
            return null;
        }

        if ($masked && $maskKey !== null && $maskKey !== '') {
            $unmasked = '';
            for ($i = 0; $i < $len; $i++) {
                $unmasked .= $payload[$i] ^ $maskKey[$i % 4];
            }
            $payload = $unmasked;
        }

        return ['opcode' => $opcode, 'payload' => $payload];
    }

    /**
     * @param  resource  $fp
     */
    private static function readExact($fp, int $bytes): ?string
    {
        $buf = '';
        while (strlen($buf) < $bytes) {
            $chunk = @fread($fp, $bytes - strlen($buf));
            if ($chunk === false || $chunk === '') {
                return null;
            }
            $buf .= $chunk;
        }

        return $buf;
    }
}
