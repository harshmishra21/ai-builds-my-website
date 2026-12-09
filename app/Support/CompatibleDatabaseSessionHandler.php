<?php

namespace App\Support;

use Illuminate\Contracts\Auth\Guard;
use Illuminate\Contracts\Container\Container;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\QueryException;
use Illuminate\Session\ExistenceAwareInterface;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\InteractsWithTime;
use Illuminate\Support\Str;
use SessionHandlerInterface;
use SessionIdInterface;
use SessionUpdateTimestampHandlerInterface;

/**
 * PHP 8.6+ compatible DatabaseSessionHandler implementing SessionIdInterface and SessionUpdateTimestampHandlerInterface.
 */
class CompatibleDatabaseSessionHandler implements ExistenceAwareInterface, SessionHandlerInterface, SessionIdInterface, SessionUpdateTimestampHandlerInterface
{
    use InteractsWithTime;

    protected ?bool $exists = null;

    public function __construct(
        protected ConnectionInterface $connection,
        protected string $table,
        protected int $minutes,
        protected ?Container $container = null
    ) {}

    public function create_sid(): string
    {
        return Str::random(40);
    }

    public function validateId(string $id): bool
    {
        $session = $this->getQuery()->find($id);

        return $session !== null && ! $this->expired((object) $session);
    }

    public function updateTimestamp(string $id, string $data): bool
    {
        $this->getQuery()->where('id', $id)->update([
            'last_activity' => $this->currentTime(),
        ]);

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
        $session = (object) $this->getQuery()->find($id);

        if ($this->expired($session)) {
            $this->exists = true;

            return '';
        }

        if (isset($session->payload)) {
            $this->exists = true;

            return base64_decode($session->payload);
        }

        return '';
    }

    protected function expired(object $session): bool
    {
        return isset($session->last_activity) &&
            $session->last_activity < Carbon::now()->subMinutes($this->minutes)->getTimestamp();
    }

    public function write(string $id, string $data): bool
    {
        $payload = $this->getDefaultPayload($data);

        if (! $this->exists) {
            $this->read($id);
        }

        if ($this->exists) {
            $this->performUpdate($id, $payload);
        } else {
            $this->performInsert($id, $payload);
        }

        return $this->exists = true;
    }

    protected function performInsert(string $sessionId, array $payload): ?bool
    {
        try {
            return $this->getQuery()->insert(Arr::set($payload, 'id', $sessionId));
        } catch (QueryException) {
            $this->performUpdate($sessionId, $payload);

            return null;
        }
    }

    protected function performUpdate(string $sessionId, array $payload): int
    {
        return $this->getQuery()->where('id', $sessionId)->update($payload);
    }

    protected function getDefaultPayload(string $data): array
    {
        $payload = [
            'payload' => base64_encode($data),
            'last_activity' => $this->currentTime(),
        ];

        if (! $this->container) {
            return $payload;
        }

        return tap($payload, function (&$payload) {
            $this->addUserInformation($payload)
                ->addRequestInformation($payload);
        });
    }

    protected function addUserInformation(array &$payload): static
    {
        if ($this->container->bound(Guard::class)) {
            $payload['user_id'] = $this->container->make(Guard::class)->id();
        }

        return $this;
    }

    protected function addRequestInformation(array &$payload): static
    {
        if ($this->container->bound('request')) {
            $req = $this->container->make('request');
            $payload = array_merge($payload, [
                'ip_address' => $req->ip(),
                'user_agent' => substr((string) $req->header('User-Agent'), 0, 500),
            ]);
        }

        return $this;
    }

    public function destroy(string $id): bool
    {
        $this->getQuery()->where('id', $id)->delete();

        return true;
    }

    public function gc(int $max_lifetime): int|false
    {
        return $this->getQuery()->where('last_activity', '<=', $this->currentTime() - $max_lifetime)->delete();
    }

    protected function getQuery()
    {
        return $this->connection->table($this->table)->useWritePdo();
    }

    public function setContainer($container): static
    {
        $this->container = $container;

        return $this;
    }

    public function setExists($value): static
    {
        $this->exists = $value;

        return $this;
    }
}
