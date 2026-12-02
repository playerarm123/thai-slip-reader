<?php

namespace Playerarm123\SlipReader\Facades;

use Illuminate\Support\Facades\Facade;
use Playerarm123\SlipReader\SlipReaderManager;

/**
 * @method static \Playerarm123\SlipReader\Slip\SlipReadingResult readBankQr(string $qrString)
 * @method static \Playerarm123\SlipReader\Contracts\SlipDriver driver(?string $name = null)
 * @method static \Playerarm123\SlipReader\Contracts\SlipDriver using(string $name, array $config)
 * @method static \Playerarm123\SlipReader\SlipReaderManager extend(string $name, \Closure $factory)
 *
 * @see SlipReaderManager
 */
final class SlipReader extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return SlipReaderManager::class;
    }
}
