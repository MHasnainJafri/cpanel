<?php

namespace MHasnainJafri\Cpanel;

use Illuminate\Support\Facades\Facade;

/**
 * @method static Response call(string $function, array $params = [])
 * @method static Response batch(array $calls, bool $stopOnError = false)
 * @method static Cpanel asUser(string $user)
 * @method static string|null loginUrl(string $user, string $service = 'cpaneld')
 * @method static Modules\Whm\Accounts accounts()
 * @method static Modules\Whm\Packages packages()
 * @method static Modules\Whm\Resellers resellers()
 * @method static Modules\Whm\Dns dns()
 * @method static Modules\Whm\Ssl ssl()
 * @method static Modules\Whm\Server server()
 * @method static Modules\Whm\Backups backups()
 * @method static Modules\Whm\Sessions sessions()
 * @method static Modules\Whm\Tokens tokens()
 *
 * @see \MHasnainJafri\Cpanel\Whm
 */
class WhmFacade extends Facade
{
    protected static function getFacadeAccessor()
    {
        return Whm::class;
    }
}
