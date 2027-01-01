<?php
declare(strict_types=1);

namespace Monoverse\Services;

class SimosNapService
{
    private const API_BASE =
        'https://www.simosnap.org/rest/service.php';

    private const CHANNEL_USERS_CACHE_TTL = 20;
    private const CHANNEL_INFO_CACHE_TTL = 60;
    private const USER_ACTIVITY_CACHE_TTL = 300;

    private array $channelSnapshots = [];
    private array $presenceIndex = [];

    public function __construct(
        private SettingsService $settings,
        private Translator $translator
    ) {
    }

    public function getProfile(string $account): array
    {
        return $this->request(
            '/users/account/' . rawurlencode($account)
        );
    }

    public function getChannels(string $account): array
    {
        return $this->request(
            '/users/account/' . rawurlencode($account) . '/channels'
        );
    }

    public function getChannel(string $channel): array
    {
        $cacheDirectory = __DIR__ . '/../../storage/cache';

        $cacheFile = $cacheDirectory
            . '/simosnap-channel-info-'
            . hash('sha256', strtolower(trim($channel)))
            . '.json';

        if (
            is_file($cacheFile)
            && (time() - (int) filemtime($cacheFile))
                < self::CHANNEL_INFO_CACHE_TTL
        ) {
            $cachedJson = file_get_contents($cacheFile);

            if ($cachedJson !== false && $cachedJson !== '') {

                $cachedChannel = json_decode(
                    $cachedJson,
                    true
                );

                if (is_array($cachedChannel)) {
                    return $cachedChannel;
                }

            }
        }

        $channelInfo = $this->request(
            '/channels/' . rawurlencode($channel)
        );

        if ($channelInfo !== []) {

            $temporaryFile = $cacheFile . '.tmp';

            $encodedChannel = json_encode(
                $channelInfo,
                JSON_UNESCAPED_UNICODE
                | JSON_UNESCAPED_SLASHES
            );

            if ($encodedChannel !== false) {

                if (
                    file_put_contents(
                        $temporaryFile,
                        $encodedChannel,
                        LOCK_EX
                    ) !== false
                ) {
                    rename(
                        $temporaryFile,
                        $cacheFile
                    );
                }

            }

        }

        return $channelInfo;
    }

    public function getChannelUsers(string $channel): array
    {
        return $this->channelSnapshot($channel, false) ?? [];
    }

    private function channelSnapshot(string $channel, bool $cacheOnly): ?array
    {
        $key = strtolower(trim($channel));

        if ($key === '') {
            return null;
        }

        $cacheFile = __DIR__ . '/../../storage/cache/simosnap-channel-users-'
            . hash('sha256', $key) . '.json';

        if (!isset($this->channelSnapshots[$key])) {
            $this->channelSnapshots[$key] = [
                'users' => $this->readChannelUsers($cacheFile),
                'requested' => false,
            ];
        }

        $snapshot = &$this->channelSnapshots[$key];

        if ($snapshot['users'] === null && !$cacheOnly && !$snapshot['requested']) {
            $snapshot['requested'] = true;
            $snapshot['users'] = $this->refreshChannelUsers($channel, $cacheFile);
        }

        return $snapshot['users'];
    }

    private function readChannelUsers(string $cacheFile): ?array
    {
        $mtime = @filemtime($cacheFile);
        $now = time();

        if ($mtime === false || $mtime > $now || $now - $mtime >= self::CHANNEL_USERS_CACHE_TTL) {
            return null;
        }

        $json = @file_get_contents($cacheFile);

        if ($json === false || $json === '') {
            return null;
        }

        $users = json_decode($json, true);

        if ($users === [] && !str_starts_with(ltrim($json), '[')) {
            return null;
        }

        return $this->validChannelUsers($users) ? $users : null;
    }

    private function validChannelUsers(mixed $users): bool
    {
        if (!is_array($users)) {
            return false;
        }

        foreach ($users as $user) {
            if (
                !is_array($user)
                || !is_scalar($user['nickname'] ?? $user['nick'] ?? $user['account'] ?? null)
                || (isset($user['account']) && !is_scalar($user['account']))
            ) {
                return false;
            }
        }

        return true;
    }

    private function refreshChannelUsers(string $channel, string $cacheFile): ?array
    {
        $lock = @fopen($cacheFile . '.lock', 'c');
        $locked = $lock !== false && flock($lock, LOCK_EX);

        try {
            if ($locked) {
                clearstatcache(true, $cacheFile);
                $cached = $this->readChannelUsers($cacheFile);

                if ($cached !== null) {
                    return $cached;
                }
            }

            $users = $this->requestJson(
                '/channels/' . rawurlencode($channel) . '/users',
                requireSuccess: true
            );

            if (!$this->validChannelUsers($users)) {
                return null;
            }

            $json = json_encode($users, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            if ($locked && $json !== false) {
                $temporaryFile = $cacheFile . '.tmp';

                if (
                    @file_put_contents($temporaryFile, $json, LOCK_EX) !== strlen($json)
                    || !@rename($temporaryFile, $cacheFile)
                ) {
                    @unlink($temporaryFile);
                }
            }

            return $users;
        } finally {
            if ($lock !== false) {
                fclose($lock);
            }
        }
    }

    public function getAccountPresence(string $account): array
    {
        return $this->findAccountPresence($account) ?? [
            'status' => 'offline',
            'online' => false,
            'away' => false,
        ];
    }

    public function findAccountPresence(string $account, bool $cacheOnly = false): ?array
    {
        $channel = trim((string) $this->settings->get('chat_default_channel', '#chat'));
        $key = strtolower($channel);

        if (!isset($this->presenceIndex[$key])) {
            $users = $this->channelSnapshot($channel, $cacheOnly);

            if ($users === null) {
                return null;
            }

            $index = [];

            foreach ($users as $user) {
                if (!empty($user['service']) || !empty($user['bot'])) {
                    continue;
                }

                $name = strtolower((string) ($user['account'] ?? ''));

                if ($name === '' || $name === '*') {
                    continue;
                }

                if (empty($user['away'])) {
                    $index[$name] = 'online';
                } else {
                    $index[$name] ??= 'away';
                }
            }

            $this->presenceIndex[$key] = $index;
        }

        $status = $this->presenceIndex[$key][strtolower($account)] ?? 'offline';

        return [
            'status' => $status,
            'online' => $status !== 'offline',
            'away' => $status === 'away',
        ];
    }

    public function getActivity(
        string $account,
        ?string $channel = null
    ): array {
        return $this->findActivity($account, $channel) ?? [];
    }

    public function findActivity(
        string $account,
        ?string $channel = null,
        bool $cacheOnly = false
    ): ?array {
        $account = trim($account);
        $channel = trim((string) $channel);

        if ($account === '') {
            return [];
        }

        $cacheKey = strtolower('stats|' . $account . '|' . $channel);
        $cacheFile = __DIR__ . '/../../storage/cache/simosnap-user-activity-'
            . hash('sha256', $cacheKey) . '.json';
        $cached = $this->readActivity($cacheFile);

        if ($cached !== null || $cacheOnly) {
            return $cached;
        }

        $lock = @fopen($cacheFile . '.lock', 'c');
        try {
            if ($lock !== false) {
                if (!flock($lock, LOCK_EX | LOCK_NB)) {
                    $deadline = hrtime(true) + 5_000_000_000;

                    do {
                        usleep(100_000);

                        if (flock($lock, LOCK_EX | LOCK_NB)) {
                            clearstatcache(true, $cacheFile);
                            return $this->readActivity($cacheFile);
                        }
                    } while (hrtime(true) < $deadline);

                    return null;
                }

                clearstatcache(true, $cacheFile);
                $cached = $this->readActivity($cacheFile);

                if ($cached !== null) {
                    return $cached;
                }
            }

            $endpoint = '/users/stats/' . rawurlencode($account) . '/activity';

            if ($channel !== '') {
                $endpoint .= '/' . rawurlencode($channel);
            }

            $activity = $this->requestJson($endpoint, requireSuccess: true);

            if (!$this->validActivity($activity)) {
                return null;
            }

            $json = json_encode($activity, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            if ($lock !== false && $json !== false) {
                $temporaryFile = $cacheFile . '.tmp';

                if (
                    @file_put_contents($temporaryFile, $json, LOCK_EX) !== strlen($json)
                    || !@rename($temporaryFile, $cacheFile)
                ) {
                    @unlink($temporaryFile);
                } else {
                    clearstatcache(true, $cacheFile);
                }
            }

            return $activity;
        } finally {
            if ($lock !== false) {
                fclose($lock);
            }
        }
    }

    private function readActivity(string $cacheFile): ?array
    {
        $mtime = @filemtime($cacheFile);
        $now = time();

        if ($mtime === false || $mtime > $now || $now - $mtime >= self::USER_ACTIVITY_CACHE_TTL) {
            return null;
        }

        $json = @file_get_contents($cacheFile);

        if ($json === false || $json === '') {
            return null;
        }

        $activity = json_decode($json, true);

        if ($activity === [] && !str_starts_with(ltrim($json), '[')) {
            return null;
        }

        return $this->validActivity($activity) ? $activity : null;
    }

    private function validActivity(mixed $activity): bool
    {
        if (!is_array($activity)) {
            return false;
        }

        foreach ($activity as $period) {
            if (!is_array($period) || !is_string($period['type'] ?? null)) {
                return false;
            }
        }

        return true;
    }

    public function getMisc(string $nickname): array
    {
        return $this->request(
            '/nmisc/' . rawurlencode($nickname)
        );
    }

    public function getDogecoinAddress(string $nickname): ?string
    {
        $misc = $this->getMisc($nickname);

        $address = trim(
            (string) ($misc['DOGECOIN'] ?? '')
        );

        return $address !== ''
            ? $address
            : null;
    }

    public function getPublicProfile(string $account): array
    {
        $profile = $this->getProfile($account);

        if ($profile === []) {
            return [];
        }

        return [
            'profile'  => $profile,
            'channels' => $this->getChannels($account),
            'activity' => $this->getActivity($account),
            'misc'     => $this->getMisc($account),
        ];
    }

    private function request(string $endpoint): array
    {
        return $this->requestJson($endpoint) ?? [];
    }

    private function requestJson(
        string $endpoint,
        bool $requireSuccess = false
    ): ?array {
        $url = self::API_BASE . $endpoint;

        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => 5,
                'ignore_errors' => true,
                'header' => [
                    'Accept: application/json',
                    'User-Agent: Monoverse/1.0'
                ],
            ],
        ]);

        $json = @file_get_contents(
            $url,
            false,
            $context
        );

        if ($json === false || $json === '') {
            return null;
        }

        if ($requireSuccess) {
            $status = 0;

            foreach ($http_response_header ?? [] as $header) {
                if (preg_match('~^HTTP/\S+\s+(\d{3})\b~i', $header, $match)) {
                    $status = (int) $match[1];
                }
            }

            if ($status !== 200) {
                return null;
            }
        }

        $decoded = json_decode(
            $json,
            true
        );

        if (!is_array($decoded)) {
            return null;
        }

        if ($decoded === [] && !str_starts_with(ltrim($json), '[')) {
            return null;
        }

        return $decoded;
    }

    public function getChannelFeatures(array $channelInfo): array
    {
        $modes = (string) ($channelInfo['modes'] ?? '');

        $features = [];

        if (str_contains($modes, 'm')) {
            $features[] = [
                'icon' => 'fa-comments',
                'title' => $this->translator->translate(
                    'landing_chat.channel_features.moderated.title'
                ),
                'description' => $this->translator->translate(
                    'landing_chat.channel_features.moderated.description'
                ),
            ];
        }

        if (str_contains($modes, 'M')) {
            $features[] = [
                'icon' => 'fa-user-check',
                'title' => $this->translator->translate(
                    'landing_chat.channel_features.registered_speak.title'
                ),
                'description' => $this->translator->translate(
                    'landing_chat.channel_features.registered_speak.description'
                ),
            ];
        }

        if (str_contains($modes, 'R')) {
            $features[] = [
                'icon' => 'fa-right-to-bracket',
                'title' => $this->translator->translate(
                    'landing_chat.channel_features.registered_access.title'
                ),
                'description' => $this->translator->translate(
                    'landing_chat.channel_features.registered_access.description'
                ),
            ];
        }

        if (str_contains($modes, 'i')) {
            $features[] = [
                'icon' => 'fa-envelope-open',
                'title' => $this->translator->translate(
                    'landing_chat.channel_features.invite_only.title'
                ),
                'description' => $this->translator->translate(
                    'landing_chat.channel_features.invite_only.description'
                ),
            ];
        }

        if (str_contains($modes, 'u')) {
            $features[] = [
                'icon' => 'fa-user-group',
                'title' => $this->translator->translate(
                    'landing_chat.channel_features.auditorium.title'
                ),
                'description' => $this->translator->translate(
                    'landing_chat.channel_features.auditorium.description'
                ),
            ];
        }

        if (str_contains($modes, 'z')) {
            $features[] = [
                'icon' => 'fa-lock',
                'title' => $this->translator->translate(
                    'landing_chat.channel_features.secure.title'
                ),
                'description' => $this->translator->translate(
                    'landing_chat.channel_features.secure.description'
                ),
            ];
        }

        if (str_contains($modes, 'H')) {
            $features[] = [
                'icon' => 'fa-clock-rotate-left',
                'title' => $this->translator->translate(
                    'landing_chat.channel_features.history.title'
                ),
                'description' => $this->translator->translate(
                    'landing_chat.channel_features.history.description'
                ),
            ];
        }

        if (preg_match('/W\s+([^ ]+)/', $modes)) {
            $features[] = [
                'icon' => 'fa-hourglass-half',
                'title' => $this->translator->translate(
                    'landing_chat.channel_features.slow_mode.title'
                ),
                'description' => $this->translator->translate(
                    'landing_chat.channel_features.slow_mode.description'
                ),
            ];
        }

        return $features;
    }
}