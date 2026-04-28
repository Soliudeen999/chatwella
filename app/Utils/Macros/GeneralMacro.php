<?php

declare(strict_types=1);

namespace App\Utils\Macros;

use Illuminate\Database\Schema\Blueprint;

class GeneralMacro extends BaseMacro
{
    public static function AuthAppApiCall()
    {
        Blueprint::macro('belongsToBusiness', function (string $columnName = 'business_id') {
            $this->foreignId($columnName)->nullable()->constrained('businesses')->nullOnDelete();
        });
    }
}
