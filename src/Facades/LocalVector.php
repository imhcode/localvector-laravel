<?php

declare(strict_types=1);

namespace LocalVector\Laravel\Facades;

use Illuminate\Support\Facades\Facade;
use LocalVector\Client;
use LocalVector\Index;
use LocalVector\IndexInfo;

/**
 * @method static array ping()
 * @method static array version()
 * @method static IndexInfo createIndex(string $name, ?int $dimensions = null)
 * @method static array<int, IndexInfo> listIndexes()
 * @method static IndexInfo getIndex(string $name)
 * @method static void deleteIndex(string $name)
 * @method static Index index(string $name)
 * @method static Client client()
 *
 * @see \LocalVector\Client
 */
class LocalVector extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'localvector';
    }
}
