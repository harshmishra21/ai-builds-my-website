<?php

namespace App\Support;

use Illuminate\Support\InteractsWithTime;
use Illuminate\Support\Str;
use SessionHandlerInterface;
use SessionIdInterface;
use SessionUpdateTimestampHandlerInterface;

/**
 * PHP 8.6+ compatible ArraySessionHandler implementing SessionIdInterface::create_sid() and SessionUpdateTimestampHandlerInterface.
 */
class CompatibleArraySessionHandler implements SessionHandlerInterface, SessionIdInterface, SessionUpdateTimestampHandlerInterface
{
    use InteractsWithTime;

    protected array $storage = [];

    public function __construct(protected int $minutes) {}

    public function create_sid(): string
    {
        return Str::random(40);
    }

    public function validateId(string $id): bool
    {
        return isset($this->storage[$id]);
    }

    public function updateTimestamp(string $id, string $data): bool
    {
        if (isset($this->storage[$id])) {
            $this->storage[$id]['time'] = $this->currentTime();
        }

        return true;
    }

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string|false
    {
        if (! isset($this->storage[$id])) {
            return '';
        }

        $session = $this->storage[$id];
        $expiration = $this->calculateExpiration($this->minutes * 60);

        if (isset($session['time']) && $session['time'] >= $expiration) {
            return $session['data'];
        }

        return '';
    }

    public function write(string $id, string $data): bool
    {
        $this->storage[$id] = [
            'data' => $data,
            'time' => $this->currentTime(),
        ];

        return true;
    }

    public function destroy(string $id): bool
    {
        unset($this->storage[$id]);

        return true;
    }

    public function gc(int $max_lifetime): int|false
    {
        $expiration = $this->calculateExpiration($max_lifetime);
        $deletedSessions = 0;

        foreach ($this->storage as $sessionId => $session) {
            if ($session['time'] < $expiration) {
                unset($this->storage[$sessionId]);
                $deletedSessions++;
            }
        }

        return $deletedSessions;
    }

    protected function calculateExpiration(int $seconds): int
    {
        return $this->currentTime() - $seconds;
    }
}
