<?php

namespace App\Metadata\QueryParameter;

use ApiPlatform\Metadata\QueryParameter;
use ApiPlatform\OpenApi\Model\Parameter as OpenApiParameter;
use App\Doctrine\Filter\Parameter\RequestedOrderParameterFilter;

/**
 * Defines an explicit order parameter while preserving the requested precedence of multiple sort fields.
 */
final class RequestedOrderQueryParameter extends QueryParameter
{
    public function __construct(
        string $property,
        OpenApiParameter|false|null $openApi = null,
        ?false $hydra = null,
    ) {
        parent::__construct(
            schema: ['type' => 'string'],
            openApi: $openApi,
            filter: new RequestedOrderParameterFilter(),
            property: $property,
            hydra: $hydra,
        );
    }
}
