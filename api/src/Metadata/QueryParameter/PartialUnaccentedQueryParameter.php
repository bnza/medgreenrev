<?php

namespace App\Metadata\QueryParameter;

use ApiPlatform\Doctrine\Orm\Filter\ChainFilter;
use ApiPlatform\Doctrine\Orm\Filter\PartialSearchFilter;
use ApiPlatform\Metadata\QueryParameter;
use ApiPlatform\OpenApi\Model\Parameter as OpenApiParameter;
use App\Doctrine\Filter\Parameter\UnaccentedParameterFilter;

final class PartialUnaccentedQueryParameter extends QueryParameter
{
    public function __construct(
        string $property,
        OpenApiParameter|false|null $openApi = null,
        ?false $hydra = null,
    ) {
        parent::__construct(
            schema: ['type' => 'string'],
            openApi: $openApi,
            filter: new ChainFilter([new PartialSearchFilter(), new UnaccentedParameterFilter()]),
            property: $property,
            hydra: $hydra,
        );
    }
}
