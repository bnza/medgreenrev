<?php

namespace App\Metadata\QueryParameter;

use ApiPlatform\Metadata\QueryParameter;
use ApiPlatform\OpenApi\Model\Parameter as OpenApiParameter;
use App\Doctrine\Filter\Parameter\GrantedAnalysisParameterFilter;

final class GrantedAnalysisQueryParameter extends QueryParameter
{
    public function __construct(
        string $resourceLabel = 'analyses',
        OpenApiParameter|false|null $openApi = null,
        ?false $hydra = null,
    ) {
        parent::__construct(
            schema: ['type' => 'string'],
            openApi: $openApi,
            filter: GrantedAnalysisParameterFilter::class,
            property: 'createdBy',
            description: sprintf(
                'When enabled, filters %s to only those created by the current user. Anonymous users receive no results; administrators are not restricted by this filter. An absent or false value leaves results unfiltered. This is a query filter, not an authorization control.',
                $resourceLabel,
            ),
            hydra: $hydra,
        );
    }
}
