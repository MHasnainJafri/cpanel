<?php

namespace MHasnainJafri\Cpanel\Exceptions;

use MHasnainJafri\Cpanel\Response;

/**
 * cPanel or WHM answered, but reported that the call failed.
 */
class ApiException extends CpanelException
{
    /** @var Response */
    private $response;

    public function __construct(Response $response)
    {
        $this->response = $response;

        $errors = $response->errors();
        $message = $errors === [] ? 'The cPanel API call failed.' : implode(' ', $errors);

        parent::__construct(sprintf('[%s] %s', $response->endpoint(), $message), $response->httpStatus());
    }

    public function response(): Response
    {
        return $this->response;
    }

    /**
     * @return string[]
     */
    public function errors(): array
    {
        return $this->response->errors();
    }
}
