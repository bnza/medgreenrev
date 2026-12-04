<?php

namespace App\Metadata\QueryParameter;

use ApiPlatform\Metadata\QueryParameter;
use ApiPlatform\OpenApi\Model\Parameter as OpenApiParameter;
use App\Doctrine\Filter\Parameter\GrantedParentAnalysisSubjectParameterFilter;

final class GrantedParentAnalysisSubjectQueryParameter extends QueryParameter
{
    public function __construct(
        OpenApiParameter|false|null $openApi = null,
        ?false $hydra = null,
    ) {
        parent::__construct(
            schema: ['type' => 'string'],
            openApi: $openApi,
            filter: GrantedParentAnalysisSubjectParameterFilter::class,
            property: 'granted',
            description: 'When enabled, filters botany charcoal and seed analyses to sites where the current user has privileges. Anonymous users receive no results; administrators are not restricted by this filter. An absent or false value leaves results unfiltered. This is a query filter, not an authorization control.',
            hydra: $hydra,
        );
    }
}
