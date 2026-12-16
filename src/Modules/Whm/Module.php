<?php

namespace MHasnainJafri\Cpanel\Modules\Whm;

use MHasnainJafri\Cpanel\Response;
use MHasnainJafri\Cpanel\Whm;

/**
 * Base class for the WHM feature modules ($whm->accounts(), $whm->dns()...).
 */
abstract class Module
{
    /** @var Whm */
    protected $whm;

    public function __construct(Whm $whm)
    {
        $this->whm = $whm;
    }

    /**
     * @param array<string,mixed> $params
     */
    protected function call(string $function, array $params = []): Response
    {
        return $this->whm->call($function, $params);
    }
}
