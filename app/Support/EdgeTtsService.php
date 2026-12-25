<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

class EdgeTtsService
{
    private const TRUSTED_TOKEN = '6A5AA1D4EAFF4E9FB37E23D68491D6F4';

    private const GEC_VERSION = '2-143.0.3650.75';

    /**
     * Synthesize text (splitting long text safely along sentence boundaries) to MP3 bytes via Microsoft Edge Neural TTS.
     */
    public static function synthesize(string $text, string $voice = 'id-ID-GadisNeural', string $rate = '+0%', string $pitch = '+0Hz', ?string $fallbackVoice = null): ?string
    {
        $cleanText = trim(preg_replace('/\s+/', ' ', $text) ?? '');
        if ($cleanText === '') {
            return null;
        }
        $cleanText = mb_substr($cleanText, 0, 2500);

        $cacheKey = 'ulin_edge_tts_v2_'.md5("{$voice}|{$rate}|{$pitch}|{$cleanText}");
        $cached = Cache::get($cacheKey);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $chunks = self::splitTextChunks($cleanText, 420);
        $combinedAudio = '';

        foreach ($chunks as $chunk) {
            $chunkAudio = self::synthesizeChunkWithRetry($chunk, $voice, $rate, $pitch, $fallbackVoice);
            if ($chunkAudio === null || $chunkAudio === '') {
                return null;
            }
            $combinedAudio .= self::stripId3Header($chunkAudio, $combinedAudio !== '');
        }

        if ($combinedAudio !== '') {
            Cache::put($cacheKey, $combinedAudio, now()->addHours(12));

            return $combinedAudio;
        }

        return null;
    }

    /**
     * Split text into natural sentence/clause chunks up to $maxChars characters.
     *
     * @return array<int, string>
     */
    public static function splitTextChunks(string $text, int $maxChars = 420): array
    {
        $clean = trim(preg_replace('/\s+/', ' ', $text) ?? '');
        if ($clean === '') {
            return [];
        }
        if (mb_strlen($clean) <= $maxChars) {
            return [$clean];
        }

        $sentences = preg_split('/(?<=[.!?;\n])\s+/u', $clean) ?: [$clean];
        $chunks = [];
        $current = '';

        foreach ($sentences as $sentence) {
            $sentence = trim($sentence);
            if ($sentence === '') {
                continue;
            }

            if (mb_strlen($sentence) > $maxChars) {
                if ($current !== '') {
                    $chunks[] = $current;
                    $current = '';
                }
                $words = preg_split('/\s+/u', $sentence) ?: [$sentence];
                $part = '';
                foreach ($words as $word) {
                    $candidate = $part === '' ? $word : "{$part} {$word}";
                    if (mb_strlen($candidate) <= $maxChars) {
                        $part = $candidate;
                    } else {
                        if ($part !== '') {
                            $chunks[] = $part;
                        }
                        $part = mb_strlen($word) > $maxChars ? mb_substr($word, 0, $maxChars) : $word;
                    }
                }
                if ($part !== '') {
                    $current = $part;
                }

                continue;
            }

            $candidate = $current === '' ? $sentence : "{$current} {$sentence}";
            if (mb_strlen($candidate) <= $maxChars) {
                $current = $candidate;
            } else {
                if ($current !== '') {
                    $chunks[] = $current;
                }
                $current = $sentence;
            }
        }

        if ($current !== '') {
            $chunks[] = $current;
        }

        return $chunks;
    }

    private static function chunkCacheKey(string $chunk, string $voice, string $rate, string $pitch): string
    {
        return 'ulin_edge_tts_chunk_v1_'.md5("{$voice}|{$rate}|{$pitch}|{$chunk}");
    }

    private static function synthesizeChunkWithRetry(string $chunk, string $voice, string $rate, string $pitch, ?string $fallbackVoice): ?string
    {
        $cacheKey = self::chunkCacheKey($chunk, $voice, $rate, $pitch);
        $cached = Cache::get($cacheKey);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        for ($attempt = 0; $attempt < 2; $attempt++) {
            try {
                $mp3 = self::fetchMp3FromEdge($chunk, $voice, $rate, $pitch);
                if (is_string($mp3) && $mp3 !== '') {
                    Cache::put($cacheKey, $mp3, now()->addHours(12));

                    return $mp3;
                }
            } catch (\Throwable) {
                // retry or fall back cleanly
            }
        }

        if ($fallbackVoice && $fallbackVoice !== $voice) {
            try {
                $mp3 = self::fetchMp3FromEdge($chunk, $fallbackVoice, $rate, $pitch);
                if (is_string($mp3) && $mp3 !== '') {
                    Cache::put($cacheKey, $mp3, now()->addHours(12));

                    return $mp3;
                }
            } catch (\Throwable) {
                return null;
            }
        }

        return null;
    }

    private static function stripId3Header(string $mp3Bytes, bool $strip): string
    {
        if (! $strip || strlen($mp3Bytes) < 10) {
            return $mp3Bytes;
        }

        if (substr($mp3Bytes, 0, 3) === 'ID3') {
            $size = ((ord($mp3Bytes[6]) & 0x7F) << 21)
                | ((ord($mp3Bytes[7]) & 0x7F) << 14)
                | ((ord($mp3Bytes[8]) & 0x7F) << 7)
                | (ord($mp3Bytes[9]) & 0x7F);
            $offset = 10 + $size;
            if ($offset < strlen($mp3Bytes)) {
                return substr($mp3Bytes, $offset);
            }
        }

        return $mp3Bytes;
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

    public static function generateSecMsGec(?float $unixTimestamp = null): string
    {
        if ($unixTimestamp === null) {
            $cached = Cache::get('ulin_edge_tts_gec_token');
            if (is_string($cached) && preg_match('/^[0-9A-F]{16}-[0-9A-F]{64}$/i', $cached)) {
                return $cached;
            }
        }

        $ticks = $unixTimestamp ?? (float) time();
        $ticks += 11644473600.0;
        $ticks -= fmod($ticks, 300.0);
        // Multiply by 1e7 (S_TO_NS / 100) using exact integer math to avoid float drift
        $ticksInt = (int) round($ticks) * 10000000;
        $data = sprintf('%d%s', $ticksInt, self::TRUSTED_TOKEN);

        $digest = self::tokenSha256Digest($data);
        [$w1, $w2] = self::tokenCs64Digest($data, $digest);
        $cs64Hex = strtoupper(bin2hex(pack('VV', $w1, $w2)));
        $shaHex = strtoupper(bin2hex($digest));
        $token = "{$cs64Hex}-{$shaHex}";

        if ($unixTimestamp === null) {
            Cache::put('ulin_edge_tts_gec_token', $token, now()->addMinutes(4));
        }

        return $token;
    }

    private static function mul32(int $a, int $b): int
    {
        $a &= 0xFFFFFFFF;
        $b &= 0xFFFFFFFF;
        $aLo = $a & 0xFFFF;
        $aHi = $a >> 16;
        $bLo = $b & 0xFFFF;
        $bHi = $b >> 16;

        return (($aLo * $bLo) + ((($aHi * $bLo + $aLo * $bHi) & 0xFFFF) << 16)) & 0xFFFFFFFF;
    }

    private static function rotr32(int $v, int $bits): int
    {
        $v &= 0xFFFFFFFF;

        return (($v >> $bits) | ($v << (32 - $bits))) & 0xFFFFFFFF;
    }

    private static function rol16(int $v): int
    {
        $v &= 0xFFFFFFFF;

        return (($v << 16) | ($v >> 16)) & 0xFFFFFFFF;
    }

    private static function shaSigma0(int $v): int
    {
        return (self::rotr32($v, 7) ^ self::rotr32($v, 18) ^ (($v & 0xFFFFFFFF) >> 3)) & 0xFFFFFFFF;
    }

    private static function shaSigma1(int $v): int
    {
        return (self::rotr32($v, 17) ^ self::rotr32($v, 19) ^ (($v & 0xFFFFFFFF) >> 10)) & 0xFFFFFFFF;
    }

    private static function tokenSha256Digest(string $data): string
    {
        $mask = 0xFFFFFFFF;
        $k = [
            0x428A2F98, 0x71374491, 0xB5C0FBCF, 0xE9B5DBA5, 0x3956C25B, 0x59F111F1, 0x923F82A4, 0xAB1C5ED5,
            0xD807AA98, 0x12835B01, 0x243185BE, 0x550C7DC3, 0x72BE5D74, 0x80DEB1FE, 0x9BDC06A7, 0xC19BF174,
            0xE49B69C1, 0xEFBE4786, 0x0FC19DC6, 0x240CA1CC, 0x2DE92C6F, 0x4A7484AA, 0x5CB0A9DC, 0x76F988DA,
            0x983E5152, 0xA831C66D, 0xB00327C8, 0xBF597FC7, 0xC6E00BF3, 0xD5A79147, 0x06CA6351, 0x14292967,
            0x27B70A85, 0x2E1B2138, 0x4D2C6DFC, 0x53380D13, 0x650A7354, 0x766A0ABB, 0x81C2C92E, 0x92722C85,
            0xA2BFE8A1, 0xA81A664B, 0xC24B8B70, 0xC76C51A3, 0xD192E819, 0xD6990624, 0xF40E3585, 0x106AA070,
            0x19A4C116, 0x1E376C08, 0x2748774C, 0x34B0BCB5, 0x391C0CB3, 0x4ED8AA4A, 0x5B9CCA4F, 0x682E6FF3,
            0x748F82EE, 0x78A5636F, 0x84C87814, 0x8CC70208, 0x90BEFFFA, 0xA4506CEB, 0xBEF9A3F7, 0xC67178F2,
        ];
        $adj = 0xC9DC06A7;
        $kBlock = $k;
        $kBlock[14] = $adj;

        $shaInit = [0x6A09E667, 0xBB67AE85, 0x3C6EF372, 0xA54FF53A, 0x510E527F, 0x9B05688C, 0x1F83D9AB, 0x5BE0CD19];
        $shaState = [0xFD9FBEA2, 0x91243CE7, 0xBE499094, 0xCD2E1E0A, 0x6C006F49, 0x04BD35AB, 0xFEB0A7E4, 0x03EFFBD2];
        $shaSched = [
            0xEB24BF9E, 0x1558691F, 0xA0C09EE2, 0x0CFA32BA, 0xA622EE8C, 0xD1DD9491, 0xC0DD25A0,
            0xF9E70AB6, 0xF0C31573, 0x7058CE4E, 0x7188E606, 0x00E5AB33, 0xD258B060, 0x72766564,
        ];

        $runRounds = static function (array $st, array $words, int $firstRound = 0) use ($k, $kBlock, $mask): array {
            [$a, $b, $c, $d, $e, $f, $g, $h] = $st;
            $consts = $firstRound === 14 ? $kBlock : $k;
            for ($i = $firstRound; $i < 64; $i++) {
                $s1 = self::rotr32($e, 6) ^ self::rotr32($e, 11) ^ self::rotr32($e, 25);
                $ch = $g ^ ($e & ($f ^ $g));
                $t1 = ($h + $s1 + $ch + $consts[$i] + $words[$i]) & $mask;
                $s0 = self::rotr32($a, 2) ^ self::rotr32($a, 13) ^ self::rotr32($a, 22);
                $maj = ($a & $b) | ($c & ($a | $b));
                $t2 = ($s0 + $maj) & $mask;

                $h = $g;
                $g = $f;
                $f = $e;
                $e = ($d + $t1) & $mask;
                $d = $c;
                $c = $b;
                $b = $a;
                $a = ($t1 + $t2) & $mask;
            }

            return [$a, $b, $c, $d, $e, $f, $g, $h];
        };

        $expandSchedule = static function (array &$words, int $firstWord = 16) use ($mask): void {
            for ($i = $firstWord; $i < 64; $i++) {
                $words[$i] = (self::shaSigma1($words[$i - 2]) + $words[$i - 7] + self::shaSigma0($words[$i - 15]) + $words[$i - 16]) & $mask;
            }
        };

        // Initial block from first 7 bytes
        $head = substr($data, 0, 7);
        $initWords = array_fill(0, 14, 0);
        $initWords[14] = (ord($head[0]) << 16) | (ord($head[1]) << 8) | ord($head[2]);
        $initWords[15] = unpack('N', substr($head, 3, 4))[1];
        for ($i = 16; $i < 30; $i++) {
            $val = $shaSched[$i - 16];
            if ($i - 2 >= 14) {
                $val += $i === 16 ? (self::shaSigma1($initWords[$i - 2]) ^ 0x000B92C0) : self::shaSigma1($initWords[$i - 2]);
            }
            if ($i - 7 >= 14) {
                $val += $initWords[$i - 7];
            }
            if ($i - 15 >= 14) {
                $val += $i === 29 ? (self::shaSigma0($initWords[$i - 15]) ^ 0x059C0B80) : self::shaSigma0($initWords[$i - 15]);
            }
            $initWords[$i] = $val & $mask;
        }
        $initWords[30] = (self::shaSigma1($initWords[28]) + $initWords[23] + self::shaSigma0($initWords[15]) + $initWords[14] + $adj - $k[14]) & $mask;
        $expandSchedule($initWords, 31);
        $working0 = $runRounds($shaState, $initWords, 14);
        $state = [];
        for ($j = 0; $j < 8; $j++) {
            $state[$j] = ($shaInit[$j] + $working0[$j]) & $mask;
        }

        // Remaining payload blocks
        $length = 57 + strlen($data);
        $mod = (55 - $length) % 64;
        if ($mod < 0) {
            $mod += 64;
        }
        $padded = substr($data, 7)."\x80".str_repeat("\x00", $mod).pack('J', $length * 8);
        $numBlocks = (int) (strlen($padded) / 64);
        for ($bIdx = 0; $bIdx < $numBlocks; $bIdx++) {
            $block = substr($padded, $bIdx * 64, 64);
            $words = array_values(unpack('N16', $block));
            $expandSchedule($words, 16);
            $working = $runRounds($state, $words, 0);
            for ($j = 0; $j < 8; $j++) {
                $state[$j] = ($state[$j] + $working[$j]) & $mask;
            }
        }

        return pack('N8', ...$state);
    }

    /**
     * @return array{int, int}
     */
    private static function tokenCs64Digest(string $data, string $digest): array
    {
        $mask = 0xFFFFFFFF;
        $cs64Factor = 0x82893933;
        $coeffs = [
            [0xE82E91B1, 0xB32700D0],
            [0x44DE24C6, 0x88DFF51D],
            [0x3BEB65BC, 0x29514038],
            [0xC89C5933, 0xB328CBDF],
            [0x8D1EC211, 0xD405B4D5],
            [0x314EF5D5, 0x26E55F3C],
            [0xE92491B1, 0x607801C6],
            [0xF0A5B9D5, 0x82B2C1FB],
            [0x06064CF3, 0xFA51A3DA],
            [0xDA79FA60, 0x207CC464],
            [0xBED20560, 0x3C3C74F3],
            [0x89F9C9F8, 0xD2D14B61],
            [0x35FA38C6, 0xBB04A2C1],
            [0xCB49E3C6, 0xC5626167],
        ];

        $keys = unpack('V2', substr($digest, 0, 8));
        $keyA = ($keys[1] | 1) & $mask;
        $keyB = ($keys[2] | 1) & $mask;
        $factors = [
            self::mul32($keyA, $cs64Factor),
            self::mul32($keyB, $cs64Factor),
        ];

        $terms = [];
        $offsets = [];
        foreach ($coeffs as $idx => [$coef, $off]) {
            $terms[] = self::mul32($coef, $factors[$idx % 2]);
            $offsets[] = $off;
        }

        $raw = "\x00".$data;
        $padLen = (-strlen($raw)) % 4;
        if ($padLen < 0) {
            $padLen += 4;
        }
        $rawPadded = $raw.str_repeat("\x00", $padLen);
        $words = $rawPadded !== '' ? array_values(unpack('V*', $rawPadded)) : [];
        if (count($words) % 2 !== 0) {
            $words[] = 0;
        }

        foreach ($words as $idx => $word) {
            $term = self::mul32($word, $idx % 2 === 0 ? $keyA : $keyB);
            $offset = self::mul32(self::rol16($word), $idx % 2 === 0 ? 0xEF0569FB : 0xC31713DB);
            if ($idx === 0) {
                $term = ($term + self::mul32(0xF2F90B1A, $factors[0])) & $mask;
                $offset = ($offset + 0x0B1A0000) & $mask;
            }
            $terms[] = $term & $mask;
            $offsets[] = $offset & $mask;
        }

        $swapAcc = 0;
        $swapLast = 0;
        $state = 0;
        $acc = 0;
        $count = count($terms);
        for ($i = 0; $i < $count; $i += 2) {
            $x = $terms[$i];
            $y = $terms[$i + 1];

            $t = self::rol16(($offsets[$i] + $x) & $mask);
            $q = self::mul32($t, 0x76F50F34);
            $swapAcc = ($swapAcc + ((self::mul32(self::rol16($q), 0xC3EFEA97) + $q) & $mask)) & $mask;

            $t = self::rol16(($offsets[$i + 1] + $y) & $mask);
            $q = self::mul32($t, 0x1881CE3C);
            $swapLast = (self::mul32(self::rol16($q), 0x35BD1EC9) + $q) & $mask;
            $swapAcc = ($swapAcc + $swapLast) & $mask;

            $state = (self::mul32($state, $keyA) + $x) & $mask;
            $state = self::mul32(self::rol16($state), 0xCF98B111);
            $state = self::mul32(self::rol16($state), 0x87085B9F);
            $state = self::mul32(self::rol16($state), 0x12CEB96D);
            $state = self::mul32(self::rol16($state), 0x257E1D83);
            $acc = ($acc + $state) & $mask;

            $t = (self::mul32($state, $keyB) + $y) & $mask;
            $t = self::mul32(self::rol16($t), 0xA27416F5);
            $t = self::mul32(self::rol16($t), 0xD38396FF);
            $inner = self::mul32(self::rol16($t), 0x7C932B89);
            $state = self::mul32(self::rol16($inner), 0xBFA49F69);
            $acc = ($acc + $state) & $mask;
        }

        return [($swapLast ^ $state) & $mask, ($swapAcc ^ $acc) & $mask];
    }

    /**
     * @param  resource  $fp
     */
    private static function sendEdgeHandshakeAndSsml($fp, string $text, string $voice, string $rate, string $pitch, string $gec, string $reqId): bool
    {
        $muid = strtoupper(bin2hex(random_bytes(16)));
        $host = 'speech.platform.bing.com';
        $path = '/consumer/speech/synthesize/readaloud/edge/v1?TrustedClientToken='.self::TRUSTED_TOKEN
            .'&Sec-MS-GEC='.$gec
            .'&Sec-MS-GEC-Version='.self::GEC_VERSION
            .'&ConnectionId='.$reqId;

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
            return false;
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

        return true;
    }

    private static function fetchMp3FromEdge(string $text, string $voice, string $rate, string $pitch): ?string
    {
        $gec = self::generateSecMsGec();
        if (! $gec) {
            return null;
        }

        $reqId = bin2hex(random_bytes(16));
        $host = 'speech.platform.bing.com';
        $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]);
        $fp = @stream_socket_client("ssl://{$host}:443", $errno, $errstr, 5, STREAM_CLIENT_CONNECT, $ctx);
        if (! $fp) {
            return null;
        }

        stream_set_timeout($fp, 9);
        stream_set_read_buffer($fp, 0);

        if (! self::sendEdgeHandshakeAndSsml($fp, $text, $voice, $rate, $pitch, $gec, $reqId)) {
            fclose($fp);

            return null;
        }

        $audioData = '';
        $turnEnded = false;
        while (! feof($fp)) {
            $frame = self::readWsFrame($fp);
            if ($frame === null) {
                break;
            }
            if ($frame['opcode'] === 0x8) {
                break;
            }
            if ($frame['opcode'] === 0x9) {
                self::sendWsPongFrame($fp, $frame['payload']);

                continue;
            }
            if ($frame['opcode'] === 0x1 && str_contains($frame['payload'], 'Path:turn.end')) {
                $turnEnded = true;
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

        // Require explicit Path:turn.end before accepting audio so truncated mid-stream reads are never cached or played
        return $turnEnded && $audioData !== '' ? $audioData : null;
    }

    /**
     * @param  resource  $fp
     */
    private static function sendWsPongFrame($fp, string $payload = ''): void
    {
        $len = min(125, strlen($payload));
        $data = substr($payload, 0, $len);
        $mask = random_bytes(4);
        $masked = '';
        for ($i = 0; $i < $len; $i++) {
            $masked .= $data[$i] ^ $mask[$i % 4];
        }
        @fwrite($fp, chr(0x8A).chr(0x80 | $len).$mask.$masked);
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
        $deadline = microtime(true) + 9.0;

        while (strlen($buf) < $bytes) {
            if (feof($fp) || microtime(true) > $deadline) {
                return null;
            }

            $meta = stream_get_meta_data($fp);
            if (! empty($meta['timed_out'])) {
                return null;
            }

            $chunk = @fread($fp, $bytes - strlen($buf));
            if ($chunk === false) {
                return null;
            }
            if ($chunk === '') {
                $read = [$fp];
                $write = null;
                $except = null;
                $ready = @stream_select($read, $write, $except, 0, 250000);
                if ($ready === false || $ready === 0) {
                    if (feof($fp)) {
                        return null;
                    }

                    continue;
                }

                continue;
            }
            $buf .= $chunk;
        }

        return $buf;
    }
}
