<?php

declare(strict_types=1);

namespace App\Scramble\ExceptionToResponseExtensions;

use App\Exceptions\DisplayableException;
use Aws\Exception\AwsException;
use Dedoc\Scramble\Extensions\ExceptionToResponseExtension;
use Dedoc\Scramble\Support\Generator\Reference;
use Dedoc\Scramble\Support\Generator\Response;
use Dedoc\Scramble\Support\Generator\Schema;
use Dedoc\Scramble\Support\Generator\Types as OpenApiTypes;
use Dedoc\Scramble\Support\Type\ObjectType;
use Dedoc\Scramble\Support\Type\Type;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\RecordsNotFoundException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Exception\RouteNotFoundException;

class ApiErrorExceptionToResponseExtension extends ExceptionToResponseExtension
{
    public function shouldHandle(Type $type): bool
    {
        if (! $type instanceof ObjectType) {
            return false;
        }

        return $type->isInstanceOf(AuthenticationException::class)
            || $type->isInstanceOf(AuthorizationException::class)
            || $type->isInstanceOf(AccessDeniedHttpException::class)
            || $type->isInstanceOf(ModelNotFoundException::class)
            || $type->isInstanceOf(RecordsNotFoundException::class)
            || $type->isInstanceOf(NotFoundHttpException::class)
            || $type->isInstanceOf(RouteNotFoundException::class)
            || $type->isInstanceOf(MethodNotAllowedHttpException::class)
            || $type->isInstanceOf(ThrottleRequestsException::class)
            || $type->isInstanceOf(DisplayableException::class)
            // || $type->isInstanceOf(AwsException::class)
            || $type->isInstanceOf(HttpException::class);
    }

    public function toResponse(Type $type): ?Response
    {
        if (! $type instanceof ObjectType) {
            return null;
        }

        [$statusCode, $description] = $this->resolveStatusAndDescription($type);

        $responseBodyType = (new OpenApiTypes\ObjectType)
            ->addProperty('status', new OpenApiTypes\BooleanType)
            ->addProperty(
                'message',
                (new OpenApiTypes\StringType)->setDescription('Error overview.')
            )
            ->addProperty(
                'data',
                (new OpenApiTypes\ObjectType)->additionalProperties(new OpenApiTypes\MixedType)
            )
            ->setRequired(['status', 'message']);

        return Response::make($statusCode)
            ->setDescription($description)
            ->setContent(
                'application/json',
                Schema::fromType($responseBodyType),
            );
    }

    public function reference(ObjectType $type): Reference
    {
        return new Reference('responses', Str::start($type->name, '\\'), $this->components);
    }

    /**
     * @return array{0:int,1:string}
     */
    private function resolveStatusAndDescription(ObjectType $type): array
    {
        if ($type->isInstanceOf(AuthenticationException::class)) {
            return [401, 'Unauthenticated'];
        }

        if ($type->isInstanceOf(AuthorizationException::class) || $type->isInstanceOf(AccessDeniedHttpException::class)) {
            return [403, 'Forbidden'];
        }

        if ($type->isInstanceOf(ModelNotFoundException::class)
            || $type->isInstanceOf(RecordsNotFoundException::class)
            || $type->isInstanceOf(NotFoundHttpException::class)
            || $type->isInstanceOf(RouteNotFoundException::class)) {
            return [404, 'Not Found'];
        }

        if ($type->isInstanceOf(MethodNotAllowedHttpException::class)) {
            return [405, 'Method Not Allowed'];
        }

        if ($type->isInstanceOf(ThrottleRequestsException::class)) {
            return [429, 'Too Many Requests'];
        }

        if ($type->isInstanceOf(DisplayableException::class)) {
            return [429, 'Error Message'];
        }

        // if ($type->isInstanceOf(DisplayableException::class) || $type->isInstanceOf(AwsException::class)) {
        //     return [400, 'Bad Request'];
        // }

        return [400, 'HTTP Error'];
    }
}
