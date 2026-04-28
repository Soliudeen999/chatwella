<?php

declare(strict_types=1);

namespace App\Exceptions;

use Illuminate\Http\Response;

class InactiveBusinessException extends DisplayableException
{
    public function __construct()
    {
        parent::__construct(
            message: 'The selected business is not active.',
            statusCode: Response::HTTP_FORBIDDEN,
        );
    }
}
