<?php

namespace App\Handlers;

use Illuminate\Cache\CacheManager;
use Facebook\PersistentData\PersistentDataInterface;

class CachePersistentDataHandler implements PersistentDataInterface
{
    public function __construct(protected CacheManager $cache)
    {
        $this->cache = $cache;
    }

    public function get($key)
    {
        if ($value = $this->cache->pull($key)) {
            $this->cache->forget($key);
        }

        return $value;
    }

    public function set($key, $value): void
    {
        $this->cache->put($key, $value);
    }
}
