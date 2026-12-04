<?php

namespace App\Entity\Data\Join;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Link;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\QueryParameter;
use App\Dto\Output\WfsGetFeatureCollectionExtentMatched;
use App\Dto\Output\WfsGetFeatureCollectionNumberMatched;
use App\Entity\Data\Join\Analysis\AnalysisSedimentCoreDepth;
use App\Entity\Data\Join\Analysis\AnalysisSedimentCoreDepthBotany;
use App\Entity\Data\SamplingSite;
use App\Entity\Data\SamplingStratigraphicUnit;
use App\Entity\Data\SedimentCore;
use App\Entity\Data\View\Code\SedimentCoreDepthCodeView;
use App\Entity\Vocabulary\Analysis\Type as AnalysisType;
use App\Metadata\ExportFeatureCollection;
use App\Metadata\GetAggregatedFeatureCollection;
use App\Metadata\QueryParameter\ArrayQueryParameter;
use App\Metadata\QueryParameter\BooleanQueryParameter;
use App\Metadata\QueryParameter\DecimalRangeQueryParameter;
use App\Metadata\QueryParameter\ExactStringQueryParameter;
use App\Metadata\QueryParameter\ExistsQueryParameter;
use App\Metadata\QueryParameter\IntegerExactQueryParameter;
use App\Metadata\QueryParameter\IntegerRangeQueryParameter;
use App\Metadata\QueryParameter\IriQueryParameter;
use App\Metadata\QueryParameter\PartialStringQueryParameter;
use App\Metadata\QueryParameter\RequestedOrderQueryParameter;
use App\Metadata\QueryParameter\UnaccentedQueryParameter;
use App\State\GeoserverAggregatedExtentMatchedProvider;
use App\State\GeoserverAggregatedNumberMatchedProvider;
use App\State\SedimentCoreDepthFromSamplingSiteProvider;
use App\Validator as AppAssert;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: \App\Repository\Join\SedimentCoreDepthRepository::class)]
#[ORM\Table(
    name: 'sediment_core_depths',
)]
#[AppAssert\NotReferenced(self::class, message: 'Cannot delete the sediment core depth because it is referenced by: {{ classes }}.', groups: ['validation:sediment_core_depth:delete'])]
#[ORM\UniqueConstraint(columns: ['sediment_core_id', 'depth_min'])]
#[ApiResource(
    operations: [
        new Get(
            uriTemplate: '/data/sediment_core_depths/{id}',
        ),
        new GetCollection(
            uriTemplate: '/data/sediment_core_depths',
            formats: ['csv' => 'text/csv', 'jsonld' => 'application/ld+json'],
            parameters: [
                'analyses.summary' => new PartialStringQueryParameter(property: 'analyses.summary', caseSensitive: true),
                'exists[analyses.summary]' => new ExistsQueryParameter(property: 'analyses.summary'),
                // ------ analysis subresource (prefix: `analyses.analysis`)
                'analyses.analysis.createdBy.email' => new ExactStringQueryParameter(property: 'analyses.analysis.createdBy.email'),
                'analyses.analysis.createdBy.email[]' => new ArrayQueryParameter(property: 'analyses.analysis.createdBy.email'),
                'analyses.analysis.identifier' => new PartialStringQueryParameter(property: 'analyses.analysis.identifier'),
                'analyses.analysis.laboratory' => new PartialStringQueryParameter(property: 'analyses.analysis.laboratory'),
                'analyses.analysis.responsible' => new PartialStringQueryParameter(property: 'analyses.analysis.responsible'),
                'analyses.analysis.status' => new IntegerExactQueryParameter(property: 'analyses.analysis.status'),
                'analyses.analysis.status[]' => new ArrayQueryParameter(property: 'analyses.analysis.status', itemsSchema: ['type' => 'integer']),
                'analyses.analysis.summary' => new UnaccentedQueryParameter(property: 'analyses.analysis.summary'),
                'analyses.analysis.type' => new IriQueryParameter(property: 'analyses.analysis.type', targetClass: AnalysisType::class),
                'analyses.analysis.type[]' => new ArrayQueryParameter(property: 'analyses.analysis.type'),
                'analyses.analysis.type.code' => new ExactStringQueryParameter(property: 'analyses.analysis.type.code'),
                'analyses.analysis.type.code[]' => new ArrayQueryParameter(property: 'analyses.analysis.type.code'),
                'analyses.analysis.type.group' => new ExactStringQueryParameter(property: 'analyses.analysis.type.group'),
                'analyses.analysis.type.group[]' => new ArrayQueryParameter(property: 'analyses.analysis.type.group'),
                'analyses.analysis.year' => new IntegerRangeQueryParameter(property: 'analyses.analysis.year'),
                'analyses.analysis.year[]' => new ArrayQueryParameter(property: 'analyses.analysis.year', itemsSchema: ['type' => 'integer']),
                'exists[analyses.analysis.laboratory]' => new ExistsQueryParameter(property: 'analyses.analysis.laboratory'),
                'exists[analyses.analysis.responsible]' => new ExistsQueryParameter(property: 'analyses.analysis.responsible'),
                'exists[analyses.analysis.summary]' => new ExistsQueryParameter(property: 'analyses.analysis.summary'),
                // ------
                'depthMax' => new DecimalRangeQueryParameter(property: 'depthMax'),
                'depthMax[]' => new ArrayQueryParameter(property: 'depthMax'),
                'depthMin' => new DecimalRangeQueryParameter(property: 'depthMin'),
                'depthMin[]' => new ArrayQueryParameter(property: 'depthMin'),
                'exists[notes]' => new ExistsQueryParameter(property: 'notes'),
                'geochemistry' => new BooleanQueryParameter(property: 'geochemistry'),
                'microCharcoal' => new BooleanQueryParameter(property: 'microCharcoal'),
                'organicChemistry' => new BooleanQueryParameter(property: 'organicChemistry'),
                'oslDating' => new BooleanQueryParameter(property: 'oslDating'),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[depthMax]' => new RequestedOrderQueryParameter(property: 'depthMax'),
                'order[depthMin]' => new RequestedOrderQueryParameter(property: 'depthMin'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[sedimentCore.number]' => new RequestedOrderQueryParameter(property: 'sedimentCore.number'),
                'order[sedimentCore.site.code]' => new RequestedOrderQueryParameter(property: 'sedimentCore.site.code'),
                'order[sedimentCore.year]' => new RequestedOrderQueryParameter(property: 'sedimentCore.year'),
                'order[stratigraphicUnit.number]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.number'),
                'order[stratigraphicUnit.site.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.site.code'),
                'phytoliths' => new BooleanQueryParameter(property: 'phytoliths'),
                'plantMacroRemains' => new BooleanQueryParameter(property: 'plantMacroRemains'),
                'pollen' => new BooleanQueryParameter(property: 'pollen'),
                'sedimentaryDna' => new BooleanQueryParameter(property: 'sedimentaryDna'),
                'sedimentCore' => new IriQueryParameter(property: 'sedimentCore', targetClass: SedimentCore::class),
                'sedimentCore[]' => new ArrayQueryParameter(property: 'sedimentCore'),
                'sedimentCore.number' => new IntegerRangeQueryParameter(property: 'sedimentCore.number'),
                'sedimentCore.number[]' => new ArrayQueryParameter(property: 'sedimentCore.number', itemsSchema: ['type' => 'integer']),
                'sedimentCore.site' => new IriQueryParameter(property: 'sedimentCore.site', targetClass: SamplingSite::class),
                'sedimentCore.site[]' => new ArrayQueryParameter(property: 'sedimentCore.site'),
                'sedimentCore.site.code' => new ExactStringQueryParameter(property: 'sedimentCore.site.code'),
                'sedimentCore.site.code[]' => new ArrayQueryParameter(property: 'sedimentCore.site.code'),
                'sedimentCore.year' => new IntegerRangeQueryParameter(property: 'sedimentCore.year'),
                'sedimentCore.year[]' => new ArrayQueryParameter(property: 'sedimentCore.year', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit' => new IriQueryParameter(property: 'stratigraphicUnit', targetClass: SamplingStratigraphicUnit::class),
                'stratigraphicUnit[]' => new ArrayQueryParameter(property: 'stratigraphicUnit'),
                'stratigraphicUnit.chronologyLower' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyLower'),
                'stratigraphicUnit.chronologyLower[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.chronologyLower', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.chronologyUpper' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyUpper'),
                'stratigraphicUnit.chronologyUpper[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.chronologyUpper', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.number' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.number'),
                'stratigraphicUnit.number[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.number', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.site' => new IriQueryParameter(property: 'stratigraphicUnit.site', targetClass: SamplingSite::class),
                'stratigraphicUnit.site[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.site'),
                'search' => new QueryParameter(
                    filter: 'app.filter.sediment_core_depth_code_search',
                    property: 'codeView.code',
                ),
            ]
        ),
        new GetCollection(
            uriTemplate: '/data/stratigraphic_units/{parentId}/sediment_cores/depths',
            formats: ['csv' => 'text/csv', 'jsonld' => 'application/ld+json'],
            uriVariables: [
                'parentId' => new Link(
                    toProperty: 'stratigraphicUnit',
                    fromClass: SamplingStratigraphicUnit::class,
                ),
            ],
            normalizationContext: [
                'groups' => ['sediment_core_depth:sediment_cores:acl:read', 'sediment_core:acl:read'],
            ],
            parameters: [
                'analyses.summary' => new PartialStringQueryParameter(property: 'analyses.summary', caseSensitive: true),
                'exists[analyses.summary]' => new ExistsQueryParameter(property: 'analyses.summary'),
                // ------ analysis subresource (prefix: `analyses.analysis`)
                'analyses.analysis.createdBy.email' => new ExactStringQueryParameter(property: 'analyses.analysis.createdBy.email'),
                'analyses.analysis.createdBy.email[]' => new ArrayQueryParameter(property: 'analyses.analysis.createdBy.email'),
                'analyses.analysis.identifier' => new PartialStringQueryParameter(property: 'analyses.analysis.identifier'),
                'analyses.analysis.laboratory' => new PartialStringQueryParameter(property: 'analyses.analysis.laboratory'),
                'analyses.analysis.responsible' => new PartialStringQueryParameter(property: 'analyses.analysis.responsible'),
                'analyses.analysis.status' => new IntegerExactQueryParameter(property: 'analyses.analysis.status'),
                'analyses.analysis.status[]' => new ArrayQueryParameter(property: 'analyses.analysis.status', itemsSchema: ['type' => 'integer']),
                'analyses.analysis.summary' => new UnaccentedQueryParameter(property: 'analyses.analysis.summary'),
                'analyses.analysis.type' => new IriQueryParameter(property: 'analyses.analysis.type', targetClass: AnalysisType::class),
                'analyses.analysis.type[]' => new ArrayQueryParameter(property: 'analyses.analysis.type'),
                'analyses.analysis.type.code' => new ExactStringQueryParameter(property: 'analyses.analysis.type.code'),
                'analyses.analysis.type.code[]' => new ArrayQueryParameter(property: 'analyses.analysis.type.code'),
                'analyses.analysis.type.group' => new ExactStringQueryParameter(property: 'analyses.analysis.type.group'),
                'analyses.analysis.type.group[]' => new ArrayQueryParameter(property: 'analyses.analysis.type.group'),
                'analyses.analysis.year' => new IntegerRangeQueryParameter(property: 'analyses.analysis.year'),
                'analyses.analysis.year[]' => new ArrayQueryParameter(property: 'analyses.analysis.year', itemsSchema: ['type' => 'integer']),
                'exists[analyses.analysis.laboratory]' => new ExistsQueryParameter(property: 'analyses.analysis.laboratory'),
                'exists[analyses.analysis.responsible]' => new ExistsQueryParameter(property: 'analyses.analysis.responsible'),
                'exists[analyses.analysis.summary]' => new ExistsQueryParameter(property: 'analyses.analysis.summary'),
                // ------
                'depthMax' => new DecimalRangeQueryParameter(property: 'depthMax'),
                'depthMax[]' => new ArrayQueryParameter(property: 'depthMax'),
                'depthMin' => new DecimalRangeQueryParameter(property: 'depthMin'),
                'depthMin[]' => new ArrayQueryParameter(property: 'depthMin'),
                'exists[notes]' => new ExistsQueryParameter(property: 'notes'),
                'geochemistry' => new BooleanQueryParameter(property: 'geochemistry'),
                'microCharcoal' => new BooleanQueryParameter(property: 'microCharcoal'),
                'organicChemistry' => new BooleanQueryParameter(property: 'organicChemistry'),
                'oslDating' => new BooleanQueryParameter(property: 'oslDating'),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[depthMax]' => new RequestedOrderQueryParameter(property: 'depthMax'),
                'order[depthMin]' => new RequestedOrderQueryParameter(property: 'depthMin'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[sedimentCore.number]' => new RequestedOrderQueryParameter(property: 'sedimentCore.number'),
                'order[sedimentCore.site.code]' => new RequestedOrderQueryParameter(property: 'sedimentCore.site.code'),
                'order[sedimentCore.year]' => new RequestedOrderQueryParameter(property: 'sedimentCore.year'),
                'order[stratigraphicUnit.number]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.number'),
                'order[stratigraphicUnit.site.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.site.code'),
                'phytoliths' => new BooleanQueryParameter(property: 'phytoliths'),
                'plantMacroRemains' => new BooleanQueryParameter(property: 'plantMacroRemains'),
                'pollen' => new BooleanQueryParameter(property: 'pollen'),
                'sedimentaryDna' => new BooleanQueryParameter(property: 'sedimentaryDna'),
                'sedimentCore' => new IriQueryParameter(property: 'sedimentCore', targetClass: SedimentCore::class),
                'sedimentCore[]' => new ArrayQueryParameter(property: 'sedimentCore'),
                'sedimentCore.number' => new IntegerRangeQueryParameter(property: 'sedimentCore.number'),
                'sedimentCore.number[]' => new ArrayQueryParameter(property: 'sedimentCore.number', itemsSchema: ['type' => 'integer']),
                'sedimentCore.site' => new IriQueryParameter(property: 'sedimentCore.site', targetClass: SamplingSite::class),
                'sedimentCore.site[]' => new ArrayQueryParameter(property: 'sedimentCore.site'),
                'sedimentCore.site.code' => new ExactStringQueryParameter(property: 'sedimentCore.site.code'),
                'sedimentCore.site.code[]' => new ArrayQueryParameter(property: 'sedimentCore.site.code'),
                'sedimentCore.year' => new IntegerRangeQueryParameter(property: 'sedimentCore.year'),
                'sedimentCore.year[]' => new ArrayQueryParameter(property: 'sedimentCore.year', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit' => new IriQueryParameter(property: 'stratigraphicUnit', targetClass: SamplingStratigraphicUnit::class),
                'stratigraphicUnit[]' => new ArrayQueryParameter(property: 'stratigraphicUnit'),
                'stratigraphicUnit.chronologyLower' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyLower'),
                'stratigraphicUnit.chronologyLower[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.chronologyLower', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.chronologyUpper' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyUpper'),
                'stratigraphicUnit.chronologyUpper[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.chronologyUpper', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.number' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.number'),
                'stratigraphicUnit.number[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.number', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.site' => new IriQueryParameter(property: 'stratigraphicUnit.site', targetClass: SamplingSite::class),
                'stratigraphicUnit.site[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.site'),
                'search' => new QueryParameter(
                    filter: 'app.filter.sediment_core_depth_code_search',
                    property: 'codeView.code',
                ),
            ],
        ),
        new GetCollection(
            uriTemplate: '/data/sampling_sites/{parentId}/sediment_cores/depths',
            formats: ['csv' => 'text/csv', 'jsonld' => 'application/ld+json'],
            uriVariables: [
                'parentId' => new Link(
                    fromClass: SamplingSite::class,
                ),
            ],
            normalizationContext: [
                'groups' => ['sediment_core_depth:sediment_cores:acl:read', 'sediment_core:acl:read'],
            ],
            provider: SedimentCoreDepthFromSamplingSiteProvider::class,
            parameters: [
                'analyses.summary' => new PartialStringQueryParameter(property: 'analyses.summary', caseSensitive: true),
                'exists[analyses.summary]' => new ExistsQueryParameter(property: 'analyses.summary'),
                // ------ analysis subresource (prefix: `analyses.analysis`)
                'analyses.analysis.createdBy.email' => new ExactStringQueryParameter(property: 'analyses.analysis.createdBy.email'),
                'analyses.analysis.createdBy.email[]' => new ArrayQueryParameter(property: 'analyses.analysis.createdBy.email'),
                'analyses.analysis.identifier' => new PartialStringQueryParameter(property: 'analyses.analysis.identifier'),
                'analyses.analysis.laboratory' => new PartialStringQueryParameter(property: 'analyses.analysis.laboratory'),
                'analyses.analysis.responsible' => new PartialStringQueryParameter(property: 'analyses.analysis.responsible'),
                'analyses.analysis.status' => new IntegerExactQueryParameter(property: 'analyses.analysis.status'),
                'analyses.analysis.status[]' => new ArrayQueryParameter(property: 'analyses.analysis.status', itemsSchema: ['type' => 'integer']),
                'analyses.analysis.summary' => new UnaccentedQueryParameter(property: 'analyses.analysis.summary'),
                'analyses.analysis.type' => new IriQueryParameter(property: 'analyses.analysis.type', targetClass: AnalysisType::class),
                'analyses.analysis.type[]' => new ArrayQueryParameter(property: 'analyses.analysis.type'),
                'analyses.analysis.type.code' => new ExactStringQueryParameter(property: 'analyses.analysis.type.code'),
                'analyses.analysis.type.code[]' => new ArrayQueryParameter(property: 'analyses.analysis.type.code'),
                'analyses.analysis.type.group' => new ExactStringQueryParameter(property: 'analyses.analysis.type.group'),
                'analyses.analysis.type.group[]' => new ArrayQueryParameter(property: 'analyses.analysis.type.group'),
                'analyses.analysis.year' => new IntegerRangeQueryParameter(property: 'analyses.analysis.year'),
                'analyses.analysis.year[]' => new ArrayQueryParameter(property: 'analyses.analysis.year', itemsSchema: ['type' => 'integer']),
                'exists[analyses.analysis.laboratory]' => new ExistsQueryParameter(property: 'analyses.analysis.laboratory'),
                'exists[analyses.analysis.responsible]' => new ExistsQueryParameter(property: 'analyses.analysis.responsible'),
                'exists[analyses.analysis.summary]' => new ExistsQueryParameter(property: 'analyses.analysis.summary'),
                // ------
                'depthMax' => new DecimalRangeQueryParameter(property: 'depthMax'),
                'depthMax[]' => new ArrayQueryParameter(property: 'depthMax'),
                'depthMin' => new DecimalRangeQueryParameter(property: 'depthMin'),
                'depthMin[]' => new ArrayQueryParameter(property: 'depthMin'),
                'exists[notes]' => new ExistsQueryParameter(property: 'notes'),
                'geochemistry' => new BooleanQueryParameter(property: 'geochemistry'),
                'microCharcoal' => new BooleanQueryParameter(property: 'microCharcoal'),
                'organicChemistry' => new BooleanQueryParameter(property: 'organicChemistry'),
                'oslDating' => new BooleanQueryParameter(property: 'oslDating'),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[depthMax]' => new RequestedOrderQueryParameter(property: 'depthMax'),
                'order[depthMin]' => new RequestedOrderQueryParameter(property: 'depthMin'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[sedimentCore.number]' => new RequestedOrderQueryParameter(property: 'sedimentCore.number'),
                'order[sedimentCore.site.code]' => new RequestedOrderQueryParameter(property: 'sedimentCore.site.code'),
                'order[sedimentCore.year]' => new RequestedOrderQueryParameter(property: 'sedimentCore.year'),
                'order[stratigraphicUnit.number]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.number'),
                'order[stratigraphicUnit.site.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.site.code'),
                'phytoliths' => new BooleanQueryParameter(property: 'phytoliths'),
                'plantMacroRemains' => new BooleanQueryParameter(property: 'plantMacroRemains'),
                'pollen' => new BooleanQueryParameter(property: 'pollen'),
                'sedimentaryDna' => new BooleanQueryParameter(property: 'sedimentaryDna'),
                'sedimentCore' => new IriQueryParameter(property: 'sedimentCore', targetClass: SedimentCore::class),
                'sedimentCore[]' => new ArrayQueryParameter(property: 'sedimentCore'),
                'sedimentCore.number' => new IntegerRangeQueryParameter(property: 'sedimentCore.number'),
                'sedimentCore.number[]' => new ArrayQueryParameter(property: 'sedimentCore.number', itemsSchema: ['type' => 'integer']),
                'sedimentCore.site' => new IriQueryParameter(property: 'sedimentCore.site', targetClass: SamplingSite::class),
                'sedimentCore.site[]' => new ArrayQueryParameter(property: 'sedimentCore.site'),
                'sedimentCore.site.code' => new ExactStringQueryParameter(property: 'sedimentCore.site.code'),
                'sedimentCore.site.code[]' => new ArrayQueryParameter(property: 'sedimentCore.site.code'),
                'sedimentCore.year' => new IntegerRangeQueryParameter(property: 'sedimentCore.year'),
                'sedimentCore.year[]' => new ArrayQueryParameter(property: 'sedimentCore.year', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit' => new IriQueryParameter(property: 'stratigraphicUnit', targetClass: SamplingStratigraphicUnit::class),
                'stratigraphicUnit[]' => new ArrayQueryParameter(property: 'stratigraphicUnit'),
                'stratigraphicUnit.chronologyLower' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyLower'),
                'stratigraphicUnit.chronologyLower[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.chronologyLower', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.chronologyUpper' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyUpper'),
                'stratigraphicUnit.chronologyUpper[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.chronologyUpper', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.number' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.number'),
                'stratigraphicUnit.number[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.number', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.site' => new IriQueryParameter(property: 'stratigraphicUnit.site', targetClass: SamplingSite::class),
                'stratigraphicUnit.site[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.site'),
                'search' => new QueryParameter(
                    filter: 'app.filter.sediment_core_depth_code_search',
                    property: 'codeView.code',
                ),
            ],
        ),
        new GetCollection(
            uriTemplate: '/data/sediment_cores/{parentId}/stratigraphic_units/depths',
            formats: ['csv' => 'text/csv', 'jsonld' => 'application/ld+json'],
            uriVariables: [
                'parentId' => new Link(
                    toProperty: 'sedimentCore',
                    fromClass: SedimentCore::class,
                ),
            ],
            normalizationContext: [
                'groups' => ['sediment_core_depth:stratigraphic_units:acl:read', 'sampling_su:read'],
            ],
            parameters: [
                'analyses.summary' => new PartialStringQueryParameter(property: 'analyses.summary', caseSensitive: true),
                'exists[analyses.summary]' => new ExistsQueryParameter(property: 'analyses.summary'),
                // ------ analysis subresource (prefix: `analyses.analysis`)
                'analyses.analysis.createdBy.email' => new ExactStringQueryParameter(property: 'analyses.analysis.createdBy.email'),
                'analyses.analysis.createdBy.email[]' => new ArrayQueryParameter(property: 'analyses.analysis.createdBy.email'),
                'analyses.analysis.identifier' => new PartialStringQueryParameter(property: 'analyses.analysis.identifier'),
                'analyses.analysis.laboratory' => new PartialStringQueryParameter(property: 'analyses.analysis.laboratory'),
                'analyses.analysis.responsible' => new PartialStringQueryParameter(property: 'analyses.analysis.responsible'),
                'analyses.analysis.status' => new IntegerExactQueryParameter(property: 'analyses.analysis.status'),
                'analyses.analysis.status[]' => new ArrayQueryParameter(property: 'analyses.analysis.status', itemsSchema: ['type' => 'integer']),
                'analyses.analysis.summary' => new UnaccentedQueryParameter(property: 'analyses.analysis.summary'),
                'analyses.analysis.type' => new IriQueryParameter(property: 'analyses.analysis.type', targetClass: AnalysisType::class),
                'analyses.analysis.type[]' => new ArrayQueryParameter(property: 'analyses.analysis.type'),
                'analyses.analysis.type.code' => new ExactStringQueryParameter(property: 'analyses.analysis.type.code'),
                'analyses.analysis.type.code[]' => new ArrayQueryParameter(property: 'analyses.analysis.type.code'),
                'analyses.analysis.type.group' => new ExactStringQueryParameter(property: 'analyses.analysis.type.group'),
                'analyses.analysis.type.group[]' => new ArrayQueryParameter(property: 'analyses.analysis.type.group'),
                'analyses.analysis.year' => new IntegerRangeQueryParameter(property: 'analyses.analysis.year'),
                'analyses.analysis.year[]' => new ArrayQueryParameter(property: 'analyses.analysis.year', itemsSchema: ['type' => 'integer']),
                'exists[analyses.analysis.laboratory]' => new ExistsQueryParameter(property: 'analyses.analysis.laboratory'),
                'exists[analyses.analysis.responsible]' => new ExistsQueryParameter(property: 'analyses.analysis.responsible'),
                'exists[analyses.analysis.summary]' => new ExistsQueryParameter(property: 'analyses.analysis.summary'),
                // ------
                'depthMax' => new DecimalRangeQueryParameter(property: 'depthMax'),
                'depthMax[]' => new ArrayQueryParameter(property: 'depthMax'),
                'depthMin' => new DecimalRangeQueryParameter(property: 'depthMin'),
                'depthMin[]' => new ArrayQueryParameter(property: 'depthMin'),
                'exists[notes]' => new ExistsQueryParameter(property: 'notes'),
                'geochemistry' => new BooleanQueryParameter(property: 'geochemistry'),
                'microCharcoal' => new BooleanQueryParameter(property: 'microCharcoal'),
                'organicChemistry' => new BooleanQueryParameter(property: 'organicChemistry'),
                'oslDating' => new BooleanQueryParameter(property: 'oslDating'),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[depthMax]' => new RequestedOrderQueryParameter(property: 'depthMax'),
                'order[depthMin]' => new RequestedOrderQueryParameter(property: 'depthMin'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[sedimentCore.number]' => new RequestedOrderQueryParameter(property: 'sedimentCore.number'),
                'order[sedimentCore.site.code]' => new RequestedOrderQueryParameter(property: 'sedimentCore.site.code'),
                'order[sedimentCore.year]' => new RequestedOrderQueryParameter(property: 'sedimentCore.year'),
                'order[stratigraphicUnit.number]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.number'),
                'order[stratigraphicUnit.site.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.site.code'),
                'phytoliths' => new BooleanQueryParameter(property: 'phytoliths'),
                'plantMacroRemains' => new BooleanQueryParameter(property: 'plantMacroRemains'),
                'pollen' => new BooleanQueryParameter(property: 'pollen'),
                'sedimentaryDna' => new BooleanQueryParameter(property: 'sedimentaryDna'),
                'sedimentCore' => new IriQueryParameter(property: 'sedimentCore', targetClass: SedimentCore::class),
                'sedimentCore[]' => new ArrayQueryParameter(property: 'sedimentCore'),
                'sedimentCore.number' => new IntegerRangeQueryParameter(property: 'sedimentCore.number'),
                'sedimentCore.number[]' => new ArrayQueryParameter(property: 'sedimentCore.number', itemsSchema: ['type' => 'integer']),
                'sedimentCore.site' => new IriQueryParameter(property: 'sedimentCore.site', targetClass: SamplingSite::class),
                'sedimentCore.site[]' => new ArrayQueryParameter(property: 'sedimentCore.site'),
                'sedimentCore.site.code' => new ExactStringQueryParameter(property: 'sedimentCore.site.code'),
                'sedimentCore.site.code[]' => new ArrayQueryParameter(property: 'sedimentCore.site.code'),
                'sedimentCore.year' => new IntegerRangeQueryParameter(property: 'sedimentCore.year'),
                'sedimentCore.year[]' => new ArrayQueryParameter(property: 'sedimentCore.year', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit' => new IriQueryParameter(property: 'stratigraphicUnit', targetClass: SamplingStratigraphicUnit::class),
                'stratigraphicUnit[]' => new ArrayQueryParameter(property: 'stratigraphicUnit'),
                'stratigraphicUnit.chronologyLower' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyLower'),
                'stratigraphicUnit.chronologyLower[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.chronologyLower', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.chronologyUpper' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyUpper'),
                'stratigraphicUnit.chronologyUpper[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.chronologyUpper', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.number' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.number'),
                'stratigraphicUnit.number[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.number', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.site' => new IriQueryParameter(property: 'stratigraphicUnit.site', targetClass: SamplingSite::class),
                'stratigraphicUnit.site[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.site'),
            ],
        ),
        new Post(
            uriTemplate: '/data/sediment_core_depths',
            securityPostDenormalize: 'is_granted("create", object)',
            validationContext: ['groups' => ['validation:sediment_core_depth:create']],
        ),
        new Patch(
            uriTemplate: '/data/sediment_core_depths/{id}',
            security: 'is_granted("update", object)',
        ),
        new Delete(
            uriTemplate: '/data/sediment_core_depths/{id}',
            security: 'is_granted("delete", object)',
            validationContext: ['groups' => ['validation:sediment_core_depth:delete']],
            validate: true,
        ),

        // Aggregated WFS Feature Collection (grouped by parent site)
        new GetAggregatedFeatureCollection(
            uriTemplate: '/features/sediment_core_depths.{_format}',
            typeName: 'mgr:sampling_sites',
            parentAccessor: 'sedimentCore.site',
            entityTypeName: 'mgr:sediment_core_depths',
            propertyNames: ['id', 'code', 'name'],
            parameters: [
                'analyses.summary' => new PartialStringQueryParameter(property: 'analyses.summary', caseSensitive: true),
                'exists[analyses.summary]' => new ExistsQueryParameter(property: 'analyses.summary'),
                // ------ analysis subresource (prefix: `analyses.analysis`)
                'analyses.analysis.createdBy.email' => new ExactStringQueryParameter(property: 'analyses.analysis.createdBy.email'),
                'analyses.analysis.createdBy.email[]' => new ArrayQueryParameter(property: 'analyses.analysis.createdBy.email'),
                'analyses.analysis.identifier' => new PartialStringQueryParameter(property: 'analyses.analysis.identifier'),
                'analyses.analysis.laboratory' => new PartialStringQueryParameter(property: 'analyses.analysis.laboratory'),
                'analyses.analysis.responsible' => new PartialStringQueryParameter(property: 'analyses.analysis.responsible'),
                'analyses.analysis.status' => new IntegerExactQueryParameter(property: 'analyses.analysis.status'),
                'analyses.analysis.status[]' => new ArrayQueryParameter(property: 'analyses.analysis.status', itemsSchema: ['type' => 'integer']),
                'analyses.analysis.summary' => new UnaccentedQueryParameter(property: 'analyses.analysis.summary'),
                'analyses.analysis.type' => new IriQueryParameter(property: 'analyses.analysis.type', targetClass: AnalysisType::class),
                'analyses.analysis.type[]' => new ArrayQueryParameter(property: 'analyses.analysis.type'),
                'analyses.analysis.type.code' => new ExactStringQueryParameter(property: 'analyses.analysis.type.code'),
                'analyses.analysis.type.code[]' => new ArrayQueryParameter(property: 'analyses.analysis.type.code'),
                'analyses.analysis.type.group' => new ExactStringQueryParameter(property: 'analyses.analysis.type.group'),
                'analyses.analysis.type.group[]' => new ArrayQueryParameter(property: 'analyses.analysis.type.group'),
                'analyses.analysis.year' => new IntegerRangeQueryParameter(property: 'analyses.analysis.year'),
                'analyses.analysis.year[]' => new ArrayQueryParameter(property: 'analyses.analysis.year', itemsSchema: ['type' => 'integer']),
                'exists[analyses.analysis.laboratory]' => new ExistsQueryParameter(property: 'analyses.analysis.laboratory'),
                'exists[analyses.analysis.responsible]' => new ExistsQueryParameter(property: 'analyses.analysis.responsible'),
                'exists[analyses.analysis.summary]' => new ExistsQueryParameter(property: 'analyses.analysis.summary'),
                // ------
                'depthMax' => new DecimalRangeQueryParameter(property: 'depthMax'),
                'depthMax[]' => new ArrayQueryParameter(property: 'depthMax'),
                'depthMin' => new DecimalRangeQueryParameter(property: 'depthMin'),
                'depthMin[]' => new ArrayQueryParameter(property: 'depthMin'),
                'exists[notes]' => new ExistsQueryParameter(property: 'notes'),
                'geochemistry' => new BooleanQueryParameter(property: 'geochemistry'),
                'microCharcoal' => new BooleanQueryParameter(property: 'microCharcoal'),
                'organicChemistry' => new BooleanQueryParameter(property: 'organicChemistry'),
                'oslDating' => new BooleanQueryParameter(property: 'oslDating'),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[depthMax]' => new RequestedOrderQueryParameter(property: 'depthMax'),
                'order[depthMin]' => new RequestedOrderQueryParameter(property: 'depthMin'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[sedimentCore.number]' => new RequestedOrderQueryParameter(property: 'sedimentCore.number'),
                'order[sedimentCore.site.code]' => new RequestedOrderQueryParameter(property: 'sedimentCore.site.code'),
                'order[sedimentCore.year]' => new RequestedOrderQueryParameter(property: 'sedimentCore.year'),
                'order[stratigraphicUnit.number]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.number'),
                'order[stratigraphicUnit.site.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.site.code'),
                'phytoliths' => new BooleanQueryParameter(property: 'phytoliths'),
                'plantMacroRemains' => new BooleanQueryParameter(property: 'plantMacroRemains'),
                'pollen' => new BooleanQueryParameter(property: 'pollen'),
                'sedimentaryDna' => new BooleanQueryParameter(property: 'sedimentaryDna'),
                'sedimentCore' => new IriQueryParameter(property: 'sedimentCore', targetClass: SedimentCore::class),
                'sedimentCore[]' => new ArrayQueryParameter(property: 'sedimentCore'),
                'sedimentCore.number' => new IntegerRangeQueryParameter(property: 'sedimentCore.number'),
                'sedimentCore.number[]' => new ArrayQueryParameter(property: 'sedimentCore.number', itemsSchema: ['type' => 'integer']),
                'sedimentCore.site' => new IriQueryParameter(property: 'sedimentCore.site', targetClass: SamplingSite::class),
                'sedimentCore.site[]' => new ArrayQueryParameter(property: 'sedimentCore.site'),
                'sedimentCore.site.code' => new ExactStringQueryParameter(property: 'sedimentCore.site.code'),
                'sedimentCore.site.code[]' => new ArrayQueryParameter(property: 'sedimentCore.site.code'),
                'sedimentCore.year' => new IntegerRangeQueryParameter(property: 'sedimentCore.year'),
                'sedimentCore.year[]' => new ArrayQueryParameter(property: 'sedimentCore.year', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit' => new IriQueryParameter(property: 'stratigraphicUnit', targetClass: SamplingStratigraphicUnit::class),
                'stratigraphicUnit[]' => new ArrayQueryParameter(property: 'stratigraphicUnit'),
                'stratigraphicUnit.chronologyLower' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyLower'),
                'stratigraphicUnit.chronologyLower[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.chronologyLower', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.chronologyUpper' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyUpper'),
                'stratigraphicUnit.chronologyUpper[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.chronologyUpper', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.number' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.number'),
                'stratigraphicUnit.number[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.number', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.site' => new IriQueryParameter(property: 'stratigraphicUnit.site', targetClass: SamplingSite::class),
                'stratigraphicUnit.site[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.site'),
            ],
        ),

        // Number of matched features (aggregated)
        new Get(
            uriTemplate: '/features/number_matched/sediment_core_depths',
            defaults: ['typeName' => 'mgr:sampling_sites', 'parentAccessor' => 'sedimentCore.site'],
            normalizationContext: ['groups' => ['wfs_number_matched:read']],
            output: WfsGetFeatureCollectionNumberMatched::class,
            provider: GeoserverAggregatedNumberMatchedProvider::class,
            parameters: [
                'analyses.summary' => new PartialStringQueryParameter(property: 'analyses.summary', caseSensitive: true),
                'exists[analyses.summary]' => new ExistsQueryParameter(property: 'analyses.summary'),
                // ------ analysis subresource (prefix: `analyses.analysis`)
                'analyses.analysis.createdBy.email' => new ExactStringQueryParameter(property: 'analyses.analysis.createdBy.email'),
                'analyses.analysis.createdBy.email[]' => new ArrayQueryParameter(property: 'analyses.analysis.createdBy.email'),
                'analyses.analysis.identifier' => new PartialStringQueryParameter(property: 'analyses.analysis.identifier'),
                'analyses.analysis.laboratory' => new PartialStringQueryParameter(property: 'analyses.analysis.laboratory'),
                'analyses.analysis.responsible' => new PartialStringQueryParameter(property: 'analyses.analysis.responsible'),
                'analyses.analysis.status' => new IntegerExactQueryParameter(property: 'analyses.analysis.status'),
                'analyses.analysis.status[]' => new ArrayQueryParameter(property: 'analyses.analysis.status', itemsSchema: ['type' => 'integer']),
                'analyses.analysis.summary' => new UnaccentedQueryParameter(property: 'analyses.analysis.summary'),
                'analyses.analysis.type' => new IriQueryParameter(property: 'analyses.analysis.type', targetClass: AnalysisType::class),
                'analyses.analysis.type[]' => new ArrayQueryParameter(property: 'analyses.analysis.type'),
                'analyses.analysis.type.code' => new ExactStringQueryParameter(property: 'analyses.analysis.type.code'),
                'analyses.analysis.type.code[]' => new ArrayQueryParameter(property: 'analyses.analysis.type.code'),
                'analyses.analysis.type.group' => new ExactStringQueryParameter(property: 'analyses.analysis.type.group'),
                'analyses.analysis.type.group[]' => new ArrayQueryParameter(property: 'analyses.analysis.type.group'),
                'analyses.analysis.year' => new IntegerRangeQueryParameter(property: 'analyses.analysis.year'),
                'analyses.analysis.year[]' => new ArrayQueryParameter(property: 'analyses.analysis.year', itemsSchema: ['type' => 'integer']),
                'exists[analyses.analysis.laboratory]' => new ExistsQueryParameter(property: 'analyses.analysis.laboratory'),
                'exists[analyses.analysis.responsible]' => new ExistsQueryParameter(property: 'analyses.analysis.responsible'),
                'exists[analyses.analysis.summary]' => new ExistsQueryParameter(property: 'analyses.analysis.summary'),
                // ------
                'depthMax' => new DecimalRangeQueryParameter(property: 'depthMax'),
                'depthMax[]' => new ArrayQueryParameter(property: 'depthMax'),
                'depthMin' => new DecimalRangeQueryParameter(property: 'depthMin'),
                'depthMin[]' => new ArrayQueryParameter(property: 'depthMin'),
                'exists[notes]' => new ExistsQueryParameter(property: 'notes'),
                'geochemistry' => new BooleanQueryParameter(property: 'geochemistry'),
                'microCharcoal' => new BooleanQueryParameter(property: 'microCharcoal'),
                'organicChemistry' => new BooleanQueryParameter(property: 'organicChemistry'),
                'oslDating' => new BooleanQueryParameter(property: 'oslDating'),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[depthMax]' => new RequestedOrderQueryParameter(property: 'depthMax'),
                'order[depthMin]' => new RequestedOrderQueryParameter(property: 'depthMin'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[sedimentCore.number]' => new RequestedOrderQueryParameter(property: 'sedimentCore.number'),
                'order[sedimentCore.site.code]' => new RequestedOrderQueryParameter(property: 'sedimentCore.site.code'),
                'order[sedimentCore.year]' => new RequestedOrderQueryParameter(property: 'sedimentCore.year'),
                'order[stratigraphicUnit.number]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.number'),
                'order[stratigraphicUnit.site.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.site.code'),
                'phytoliths' => new BooleanQueryParameter(property: 'phytoliths'),
                'plantMacroRemains' => new BooleanQueryParameter(property: 'plantMacroRemains'),
                'pollen' => new BooleanQueryParameter(property: 'pollen'),
                'sedimentaryDna' => new BooleanQueryParameter(property: 'sedimentaryDna'),
                'sedimentCore' => new IriQueryParameter(property: 'sedimentCore', targetClass: SedimentCore::class),
                'sedimentCore[]' => new ArrayQueryParameter(property: 'sedimentCore'),
                'sedimentCore.number' => new IntegerRangeQueryParameter(property: 'sedimentCore.number'),
                'sedimentCore.number[]' => new ArrayQueryParameter(property: 'sedimentCore.number', itemsSchema: ['type' => 'integer']),
                'sedimentCore.site' => new IriQueryParameter(property: 'sedimentCore.site', targetClass: SamplingSite::class),
                'sedimentCore.site[]' => new ArrayQueryParameter(property: 'sedimentCore.site'),
                'sedimentCore.site.code' => new ExactStringQueryParameter(property: 'sedimentCore.site.code'),
                'sedimentCore.site.code[]' => new ArrayQueryParameter(property: 'sedimentCore.site.code'),
                'sedimentCore.year' => new IntegerRangeQueryParameter(property: 'sedimentCore.year'),
                'sedimentCore.year[]' => new ArrayQueryParameter(property: 'sedimentCore.year', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit' => new IriQueryParameter(property: 'stratigraphicUnit', targetClass: SamplingStratigraphicUnit::class),
                'stratigraphicUnit[]' => new ArrayQueryParameter(property: 'stratigraphicUnit'),
                'stratigraphicUnit.chronologyLower' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyLower'),
                'stratigraphicUnit.chronologyLower[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.chronologyLower', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.chronologyUpper' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyUpper'),
                'stratigraphicUnit.chronologyUpper[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.chronologyUpper', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.number' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.number'),
                'stratigraphicUnit.number[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.number', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.site' => new IriQueryParameter(property: 'stratigraphicUnit.site', targetClass: SamplingSite::class),
                'stratigraphicUnit.site[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.site'),
            ],
        ),

        // Bounding box extent of matched features (aggregated)
        new Get(
            uriTemplate: '/features/extent_matched/sediment_core_depths',
            defaults: ['typeName' => 'mgr:sampling_sites', 'parentAccessor' => 'sedimentCore.site'],
            normalizationContext: ['groups' => ['wfs_extent_matched:read']],
            output: WfsGetFeatureCollectionExtentMatched::class,
            provider: GeoserverAggregatedExtentMatchedProvider::class,
            parameters: [
                'analyses.summary' => new PartialStringQueryParameter(property: 'analyses.summary', caseSensitive: true),
                'exists[analyses.summary]' => new ExistsQueryParameter(property: 'analyses.summary'),
                // ------ analysis subresource (prefix: `analyses.analysis`)
                'analyses.analysis.createdBy.email' => new ExactStringQueryParameter(property: 'analyses.analysis.createdBy.email'),
                'analyses.analysis.createdBy.email[]' => new ArrayQueryParameter(property: 'analyses.analysis.createdBy.email'),
                'analyses.analysis.identifier' => new PartialStringQueryParameter(property: 'analyses.analysis.identifier'),
                'analyses.analysis.laboratory' => new PartialStringQueryParameter(property: 'analyses.analysis.laboratory'),
                'analyses.analysis.responsible' => new PartialStringQueryParameter(property: 'analyses.analysis.responsible'),
                'analyses.analysis.status' => new IntegerExactQueryParameter(property: 'analyses.analysis.status'),
                'analyses.analysis.status[]' => new ArrayQueryParameter(property: 'analyses.analysis.status', itemsSchema: ['type' => 'integer']),
                'analyses.analysis.summary' => new UnaccentedQueryParameter(property: 'analyses.analysis.summary'),
                'analyses.analysis.type' => new IriQueryParameter(property: 'analyses.analysis.type', targetClass: AnalysisType::class),
                'analyses.analysis.type[]' => new ArrayQueryParameter(property: 'analyses.analysis.type'),
                'analyses.analysis.type.code' => new ExactStringQueryParameter(property: 'analyses.analysis.type.code'),
                'analyses.analysis.type.code[]' => new ArrayQueryParameter(property: 'analyses.analysis.type.code'),
                'analyses.analysis.type.group' => new ExactStringQueryParameter(property: 'analyses.analysis.type.group'),
                'analyses.analysis.type.group[]' => new ArrayQueryParameter(property: 'analyses.analysis.type.group'),
                'analyses.analysis.year' => new IntegerRangeQueryParameter(property: 'analyses.analysis.year'),
                'analyses.analysis.year[]' => new ArrayQueryParameter(property: 'analyses.analysis.year', itemsSchema: ['type' => 'integer']),
                'exists[analyses.analysis.laboratory]' => new ExistsQueryParameter(property: 'analyses.analysis.laboratory'),
                'exists[analyses.analysis.responsible]' => new ExistsQueryParameter(property: 'analyses.analysis.responsible'),
                'exists[analyses.analysis.summary]' => new ExistsQueryParameter(property: 'analyses.analysis.summary'),
                // ------
                'depthMax' => new DecimalRangeQueryParameter(property: 'depthMax'),
                'depthMax[]' => new ArrayQueryParameter(property: 'depthMax'),
                'depthMin' => new DecimalRangeQueryParameter(property: 'depthMin'),
                'depthMin[]' => new ArrayQueryParameter(property: 'depthMin'),
                'exists[notes]' => new ExistsQueryParameter(property: 'notes'),
                'geochemistry' => new BooleanQueryParameter(property: 'geochemistry'),
                'microCharcoal' => new BooleanQueryParameter(property: 'microCharcoal'),
                'organicChemistry' => new BooleanQueryParameter(property: 'organicChemistry'),
                'oslDating' => new BooleanQueryParameter(property: 'oslDating'),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[depthMax]' => new RequestedOrderQueryParameter(property: 'depthMax'),
                'order[depthMin]' => new RequestedOrderQueryParameter(property: 'depthMin'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[sedimentCore.number]' => new RequestedOrderQueryParameter(property: 'sedimentCore.number'),
                'order[sedimentCore.site.code]' => new RequestedOrderQueryParameter(property: 'sedimentCore.site.code'),
                'order[sedimentCore.year]' => new RequestedOrderQueryParameter(property: 'sedimentCore.year'),
                'order[stratigraphicUnit.number]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.number'),
                'order[stratigraphicUnit.site.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.site.code'),
                'phytoliths' => new BooleanQueryParameter(property: 'phytoliths'),
                'plantMacroRemains' => new BooleanQueryParameter(property: 'plantMacroRemains'),
                'pollen' => new BooleanQueryParameter(property: 'pollen'),
                'sedimentaryDna' => new BooleanQueryParameter(property: 'sedimentaryDna'),
                'sedimentCore' => new IriQueryParameter(property: 'sedimentCore', targetClass: SedimentCore::class),
                'sedimentCore[]' => new ArrayQueryParameter(property: 'sedimentCore'),
                'sedimentCore.number' => new IntegerRangeQueryParameter(property: 'sedimentCore.number'),
                'sedimentCore.number[]' => new ArrayQueryParameter(property: 'sedimentCore.number', itemsSchema: ['type' => 'integer']),
                'sedimentCore.site' => new IriQueryParameter(property: 'sedimentCore.site', targetClass: SamplingSite::class),
                'sedimentCore.site[]' => new ArrayQueryParameter(property: 'sedimentCore.site'),
                'sedimentCore.site.code' => new ExactStringQueryParameter(property: 'sedimentCore.site.code'),
                'sedimentCore.site.code[]' => new ArrayQueryParameter(property: 'sedimentCore.site.code'),
                'sedimentCore.year' => new IntegerRangeQueryParameter(property: 'sedimentCore.year'),
                'sedimentCore.year[]' => new ArrayQueryParameter(property: 'sedimentCore.year', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit' => new IriQueryParameter(property: 'stratigraphicUnit', targetClass: SamplingStratigraphicUnit::class),
                'stratigraphicUnit[]' => new ArrayQueryParameter(property: 'stratigraphicUnit'),
                'stratigraphicUnit.chronologyLower' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyLower'),
                'stratigraphicUnit.chronologyLower[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.chronologyLower', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.chronologyUpper' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyUpper'),
                'stratigraphicUnit.chronologyUpper[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.chronologyUpper', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.number' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.number'),
                'stratigraphicUnit.number[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.number', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.site' => new IriQueryParameter(property: 'stratigraphicUnit.site', targetClass: SamplingSite::class),
                'stratigraphicUnit.site[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.site'),
            ],
        ),

        // Export feature collection
        new ExportFeatureCollection(
            uriTemplate: '/features/export/sediment_core_depths',
            typeName: 'mgr:sediment_core_depths',
            parameters: [
                'analyses.summary' => new PartialStringQueryParameter(property: 'analyses.summary', caseSensitive: true),
                'exists[analyses.summary]' => new ExistsQueryParameter(property: 'analyses.summary'),
                // ------ analysis subresource (prefix: `analyses.analysis`)
                'analyses.analysis.createdBy.email' => new ExactStringQueryParameter(property: 'analyses.analysis.createdBy.email'),
                'analyses.analysis.createdBy.email[]' => new ArrayQueryParameter(property: 'analyses.analysis.createdBy.email'),
                'analyses.analysis.identifier' => new PartialStringQueryParameter(property: 'analyses.analysis.identifier'),
                'analyses.analysis.laboratory' => new PartialStringQueryParameter(property: 'analyses.analysis.laboratory'),
                'analyses.analysis.responsible' => new PartialStringQueryParameter(property: 'analyses.analysis.responsible'),
                'analyses.analysis.status' => new IntegerExactQueryParameter(property: 'analyses.analysis.status'),
                'analyses.analysis.status[]' => new ArrayQueryParameter(property: 'analyses.analysis.status', itemsSchema: ['type' => 'integer']),
                'analyses.analysis.summary' => new UnaccentedQueryParameter(property: 'analyses.analysis.summary'),
                'analyses.analysis.type' => new IriQueryParameter(property: 'analyses.analysis.type', targetClass: AnalysisType::class),
                'analyses.analysis.type[]' => new ArrayQueryParameter(property: 'analyses.analysis.type'),
                'analyses.analysis.type.code' => new ExactStringQueryParameter(property: 'analyses.analysis.type.code'),
                'analyses.analysis.type.code[]' => new ArrayQueryParameter(property: 'analyses.analysis.type.code'),
                'analyses.analysis.type.group' => new ExactStringQueryParameter(property: 'analyses.analysis.type.group'),
                'analyses.analysis.type.group[]' => new ArrayQueryParameter(property: 'analyses.analysis.type.group'),
                'analyses.analysis.year' => new IntegerRangeQueryParameter(property: 'analyses.analysis.year'),
                'analyses.analysis.year[]' => new ArrayQueryParameter(property: 'analyses.analysis.year', itemsSchema: ['type' => 'integer']),
                'exists[analyses.analysis.laboratory]' => new ExistsQueryParameter(property: 'analyses.analysis.laboratory'),
                'exists[analyses.analysis.responsible]' => new ExistsQueryParameter(property: 'analyses.analysis.responsible'),
                'exists[analyses.analysis.summary]' => new ExistsQueryParameter(property: 'analyses.analysis.summary'),
                // ------
                'depthMax' => new DecimalRangeQueryParameter(property: 'depthMax'),
                'depthMax[]' => new ArrayQueryParameter(property: 'depthMax'),
                'depthMin' => new DecimalRangeQueryParameter(property: 'depthMin'),
                'depthMin[]' => new ArrayQueryParameter(property: 'depthMin'),
                'exists[notes]' => new ExistsQueryParameter(property: 'notes'),
                'geochemistry' => new BooleanQueryParameter(property: 'geochemistry'),
                'microCharcoal' => new BooleanQueryParameter(property: 'microCharcoal'),
                'organicChemistry' => new BooleanQueryParameter(property: 'organicChemistry'),
                'oslDating' => new BooleanQueryParameter(property: 'oslDating'),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[depthMax]' => new RequestedOrderQueryParameter(property: 'depthMax'),
                'order[depthMin]' => new RequestedOrderQueryParameter(property: 'depthMin'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[sedimentCore.number]' => new RequestedOrderQueryParameter(property: 'sedimentCore.number'),
                'order[sedimentCore.site.code]' => new RequestedOrderQueryParameter(property: 'sedimentCore.site.code'),
                'order[sedimentCore.year]' => new RequestedOrderQueryParameter(property: 'sedimentCore.year'),
                'order[stratigraphicUnit.number]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.number'),
                'order[stratigraphicUnit.site.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.site.code'),
                'phytoliths' => new BooleanQueryParameter(property: 'phytoliths'),
                'plantMacroRemains' => new BooleanQueryParameter(property: 'plantMacroRemains'),
                'pollen' => new BooleanQueryParameter(property: 'pollen'),
                'sedimentaryDna' => new BooleanQueryParameter(property: 'sedimentaryDna'),
                'sedimentCore' => new IriQueryParameter(property: 'sedimentCore', targetClass: SedimentCore::class),
                'sedimentCore[]' => new ArrayQueryParameter(property: 'sedimentCore'),
                'sedimentCore.number' => new IntegerRangeQueryParameter(property: 'sedimentCore.number'),
                'sedimentCore.number[]' => new ArrayQueryParameter(property: 'sedimentCore.number', itemsSchema: ['type' => 'integer']),
                'sedimentCore.site' => new IriQueryParameter(property: 'sedimentCore.site', targetClass: SamplingSite::class),
                'sedimentCore.site[]' => new ArrayQueryParameter(property: 'sedimentCore.site'),
                'sedimentCore.site.code' => new ExactStringQueryParameter(property: 'sedimentCore.site.code'),
                'sedimentCore.site.code[]' => new ArrayQueryParameter(property: 'sedimentCore.site.code'),
                'sedimentCore.year' => new IntegerRangeQueryParameter(property: 'sedimentCore.year'),
                'sedimentCore.year[]' => new ArrayQueryParameter(property: 'sedimentCore.year', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit' => new IriQueryParameter(property: 'stratigraphicUnit', targetClass: SamplingStratigraphicUnit::class),
                'stratigraphicUnit[]' => new ArrayQueryParameter(property: 'stratigraphicUnit'),
                'stratigraphicUnit.chronologyLower' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyLower'),
                'stratigraphicUnit.chronologyLower[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.chronologyLower', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.chronologyUpper' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyUpper'),
                'stratigraphicUnit.chronologyUpper[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.chronologyUpper', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.number' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.number'),
                'stratigraphicUnit.number[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.number', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.site' => new IriQueryParameter(property: 'stratigraphicUnit.site', targetClass: SamplingSite::class),
                'stratigraphicUnit.site[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.site'),
            ],
        ),
    ],
    normalizationContext: [
        'groups' => ['sediment_core_depth:acl:read', 'sediment_core:acl:read', 'sampling_su:read'],
    ],
    order: ['id' => 'DESC'],
)]
#[UniqueEntity(
    fields: ['sedimentCore', 'depthMin'],
    message: 'Duplicate [sediment core, min depth] combination.',
    groups: ['validation:sediment_core_depth:create']
)]
#[AppAssert\BelongToTheSameSite(groups: ['validation:sediment_core_depth:create'])]
class SedimentCoreDepth
{
    #[ORM\OneToOne(
        targetEntity: SedimentCoreDepthCodeView::class,
        mappedBy: 'sedimentCoreDepth',
    )]
    private ?SedimentCoreDepthCodeView $codeView = null;
    #[ORM\Id,
        ORM\GeneratedValue(strategy: 'SEQUENCE'),
        ORM\Column(type: 'bigint', unique: true)]
    #[Groups([
        'sediment_core_depth:acl:read',
        'sediment_core_depth:stratigraphic_units:acl:read',
        'sediment_core_depth:sediment_cores:acl:read',
    ])]
    #[ApiProperty(required: true)]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: SedimentCore::class, inversedBy: 'sedimentCoreDepths')]
    #[ORM\JoinColumn(name: 'sediment_core_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    #[Groups([
        'sediment_core_depth:acl:read',
        'sediment_core_depth:sediment_cores:acl:read',
        'sediment_core_depth:sediment_cores:export',
    ])]
    #[Assert\NotBlank(groups: ['validation:sediment_core_depth:create'])]
    #[ApiProperty(required: true)]
    private ?SedimentCore $sedimentCore = null;

    #[ORM\ManyToOne(targetEntity: SamplingStratigraphicUnit::class, inversedBy: 'stratigraphicUnitSedimentCores')]
    #[ORM\JoinColumn(name: 'su_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    #[Groups([
        'sediment_core_depth:acl:read',
        'sediment_core_depth:stratigraphic_units:acl:read',
        'sediment_core_depth:stratigraphic_units:export',
    ])]
    #[Assert\NotBlank(groups: ['validation:sediment_core_depth:create'])]
    #[ApiProperty(required: true)]
    private ?SamplingStratigraphicUnit $stratigraphicUnit = null;

    #[ORM\Column(type: 'decimal', precision: 5, scale: 1)]
    #[Groups([
        'sediment_core_depth:acl:read',
        'sediment_core_depth:sediment_cores:acl:read',
        'sediment_core_depth:stratigraphic_units:acl:read',
    ])]
    #[Assert\NotBlank(groups: ['validation:sediment_core_depth:create'])]
    #[Assert\LessThan(propertyPath: 'depthMax', groups: ['validation:sediment_core_depth:create'])]
    #[Assert\LessThan(value: 10000, groups: ['validation:sediment_core_depth:create'])]
    #[ApiProperty(
        required: true,
        schema: [
            'type' => 'string',
            'pattern' => '^[0-9]{1,4}(\.[0-9]+)?$',
            'example' => '8.5',
        ]
    )]
    private ?string $depthMin = null;

    #[ORM\Column(type: 'decimal', precision: 5, scale: 1)]
    #[Groups([
        'sediment_core_depth:acl:read',
        'sediment_core_depth:sediment_cores:acl:read',
        'sediment_core_depth:stratigraphic_units:acl:read',
    ])]
    #[Assert\NotBlank(groups: ['validation:sediment_core_depth:create'])]
    #[Assert\GreaterThan(propertyPath: 'depthMin', groups: ['validation:sediment_core_depth:create'])]
    #[Assert\LessThan(value: 10000, groups: ['validation:sediment_core_depth:create'])]
    #[ApiProperty(
        required: true,
        schema: [
            'type' => 'string',
            'pattern' => '^[0-9]{1,4}(\.[0-9]+)?$',
            'example' => '9.0',
        ]
    )]
    private ?string $depthMax = null;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Groups([
        'sediment_core_depth:acl:read',
        'sediment_core_depth:sediment_cores:acl:read',
        'sediment_core_depth:stratigraphic_units:acl:read',
    ])]
    private ?string $notes = null;

    #[ORM\Column(type: 'boolean')]
    #[Groups([
        'sediment_core_depth:create',
        'sediment_core_depth:acl:read',
        'sediment_core_depth:export',
        'sampling_su:read',
    ])]
    private bool $geochemistry = false;

    #[ORM\Column(type: 'boolean')]
    #[Groups([
        'sediment_core_depth:create',
        'sediment_core_depth:acl:read',
        'sediment_core_depth:export',
        'sampling_su:read',
    ])]
    private bool $microCharcoal = false;

    #[ORM\Column(type: 'boolean')]
    #[Groups([
        'sediment_core_depth:create',
        'sediment_core_depth:acl:read',
        'sediment_core_depth:export',
        'sampling_su:read',
    ])]
    private bool $organicChemistry = false;

    #[ORM\Column(type: 'boolean')]
    #[Groups([
        'sediment_core_depth:create',
        'sediment_core_depth:acl:read',
        'sediment_core_depth:export',
        'sampling_su:read',
    ])]
    private bool $oslDating = false;

    #[ORM\Column(type: 'boolean')]
    #[Groups([
        'sediment_core_depth:create',
        'sediment_core_depth:acl:read',
        'sediment_core_depth:export',
        'sampling_su:read',
    ])]
    private bool $phytoliths = false;

    #[ORM\Column(type: 'boolean')]
    #[Groups([
        'sediment_core_depth:create',
        'sediment_core_depth:acl:read',
        'sediment_core_depth:export',
        'sampling_su:read',
    ])]
    private bool $plantMacroRemains = false;

    #[ORM\Column(type: 'boolean')]
    #[Groups([
        'sediment_core_depth:create',
        'sediment_core_depth:acl:read',
        'sediment_core_depth:export',
        'sampling_su:read',
    ])]
    private bool $pollen = false;

    #[ORM\Column(type: 'boolean')]
    #[Groups([
        'sediment_core_depth:create',
        'sediment_core_depth:acl:read',
        'sediment_core_depth:export',
        'sampling_su:read',
    ])]
    private bool $sedimentaryDna = false;

    #[ORM\OneToMany(targetEntity: AnalysisSedimentCoreDepth::class, mappedBy: 'subject')]
    private Collection $analyses;

    /**
     * @var Collection<int, AnalysisSedimentCoreDepthBotany>
     */
    #[ORM\OneToMany(targetEntity: AnalysisSedimentCoreDepthBotany::class, mappedBy: 'subject', cascade: ['remove'])]
    private Collection $botanyAnalyses;

    public function __construct()
    {
        $this->analyses = new ArrayCollection();
        $this->botanyAnalyses = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSedimentCore(): ?SedimentCore
    {
        return $this->sedimentCore;
    }

    public function setSedimentCore(?SedimentCore $sedimentCore): SedimentCoreDepth
    {
        $this->sedimentCore = $sedimentCore;

        return $this;
    }

    public function getStratigraphicUnit(): ?SamplingStratigraphicUnit
    {
        return $this->stratigraphicUnit;
    }

    public function setStratigraphicUnit(?SamplingStratigraphicUnit $stratigraphicUnit): SedimentCoreDepth
    {
        $this->stratigraphicUnit = $stratigraphicUnit;

        return $this;
    }

    public function getDepthMin(): ?string
    {
        return $this->depthMin;
    }

    public function setDepthMin(string $depthMin): SedimentCoreDepth
    {
        $this->depthMin = $depthMin;

        return $this;
    }

    public function getDepthMax(): ?string
    {
        return $this->depthMax;
    }

    public function setDepthMax(string $depthMax): SedimentCoreDepth
    {
        $this->depthMax = $depthMax;

        return $this;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function setNotes(?string $notes): SedimentCoreDepth
    {
        $this->notes = $notes ?? null;

        return $this;
    }

    public function isPollen(): bool
    {
        return $this->pollen;
    }

    public function setPollen(bool $pollen): SedimentCoreDepth
    {
        $this->pollen = $pollen;

        return $this;
    }

    /**
     * @return Collection<int, AnalysisSedimentCoreDepthBotany>
     */
    public function getBotanyAnalyses(): Collection
    {
        return $this->botanyAnalyses;
    }

    public function isSedimentaryDna(): bool
    {
        return $this->sedimentaryDna;
    }

    public function setSedimentaryDna(bool $sedimentaryDna): SedimentCoreDepth
    {
        $this->sedimentaryDna = $sedimentaryDna;

        return $this;
    }

    public function isPhytoliths(): bool
    {
        return $this->phytoliths;
    }

    public function setPhytoliths(bool $phytoliths): SedimentCoreDepth
    {
        $this->phytoliths = $phytoliths;

        return $this;
    }

    public function isGeochemistry(): bool
    {
        return $this->geochemistry;
    }

    public function setGeochemistry(bool $geochemistry): SedimentCoreDepth
    {
        $this->geochemistry = $geochemistry;

        return $this;
    }

    public function isOrganicChemistry(): bool
    {
        return $this->organicChemistry;
    }

    public function setOrganicChemistry(bool $organicChemistry): SedimentCoreDepth
    {
        $this->organicChemistry = $organicChemistry;

        return $this;
    }

    public function isPlantMacroRemains(): bool
    {
        return $this->plantMacroRemains;
    }

    public function setPlantMacroRemains(bool $plantMacroRemains): SedimentCoreDepth
    {
        $this->plantMacroRemains = $plantMacroRemains;

        return $this;
    }

    public function isOslDating(): bool
    {
        return $this->oslDating;
    }

    public function setOslDating(bool $oslDating): SedimentCoreDepth
    {
        $this->oslDating = $oslDating;

        return $this;
    }

    public function isMicroCharcoal(): bool
    {
        return $this->microCharcoal;
    }

    public function setMicroCharcoal(bool $microCharcoal): SedimentCoreDepth
    {
        $this->microCharcoal = $microCharcoal;

        return $this;
    }

    public function getAnalyses(): Collection
    {
        return $this->analyses;
    }

    public function setAnalyses(Collection $analyses): SedimentCoreDepth
    {
        $this->analyses = $analyses;

        return $this;
    }

    #[Groups([
        'sediment_core_depth:acl:read',
    ])]
    public function getCode(): string
    {
        return $this->codeView->getCode();
    }
}
