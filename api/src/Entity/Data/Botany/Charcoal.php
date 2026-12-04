<?php

namespace App\Entity\Data\Botany;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Link;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Dto\Output\WfsGetFeatureCollectionExtentMatched;
use App\Dto\Output\WfsGetFeatureCollectionNumberMatched;
use App\Entity\Data\ArchaeologicalSite;
use App\Entity\Data\Join\Analysis\AnalysisBotanyCharcoal;
use App\Entity\Data\StratigraphicUnit;
use App\Entity\Data\View\BotanyCharcoalView;
use App\Entity\Data\View\Code\BotanyCharcoalCodeView;
use App\Entity\Vocabulary\Analysis\Type as AnalysisType;
use App\Entity\Vocabulary\Botany\ElementPart;
use App\Entity\Vocabulary\Botany\Taxonomy;
use App\Metadata\ExportFeatureCollection;
use App\Metadata\GetAggregatedFeatureCollection;
use App\Metadata\QueryParameter\ArrayQueryParameter;
use App\Metadata\QueryParameter\BooleanQueryParameter;
use App\Metadata\QueryParameter\ExactStringQueryParameter;
use App\Metadata\QueryParameter\ExistsQueryParameter;
use App\Metadata\QueryParameter\GrantedParentStratigraphicUnitQueryParameter;
use App\Metadata\QueryParameter\IntegerExactQueryParameter;
use App\Metadata\QueryParameter\IntegerRangeQueryParameter;
use App\Metadata\QueryParameter\IriQueryParameter;
use App\Metadata\QueryParameter\PartialStringQueryParameter;
use App\Metadata\QueryParameter\RequestedOrderQueryParameter;
use App\Metadata\QueryParameter\SearchSiteAndIdQueryParameter;
use App\Metadata\QueryParameter\UnaccentedQueryParameter;
use App\State\GeoserverAggregatedExtentMatchedProvider;
use App\State\GeoserverAggregatedNumberMatchedProvider;
use App\State\SiteChildCollectionProvider;
use App\Validator as AppAssert;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\Mapping\SequenceGenerator;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: \App\Repository\Botany\CharcoalRepository::class)]
#[ORM\Table(
    name: 'botany_charcoals',
)]
#[AppAssert\NotReferenced(self::class, message: 'Cannot delete the charcoal because it is referenced by: {{ classes }}.', groups: ['validation:botany_charcoal:delete'])]
#[ApiResource(
    shortName: 'BotanyCharcoal',
    operations: [
        new Get(
            uriTemplate: '/data/botany/charcoals/{id}',
        ),
        new GetCollection(
            uriTemplate: '/data/botany/charcoals',
            formats: ['jsonld' => 'application/ld+json', 'csv' => 'text/csv'],
            parameters: [
                // ------ analyses subresource (prefix: `analyses.analysis`)
                'analyses.analysis.createdBy.email' => new ExactStringQueryParameter(property: 'analyses.analysis.createdBy.email'),
                'analyses.analysis.createdBy.email[]' => new ArrayQueryParameter(property: 'analyses.analysis.createdBy.email'),
                'analyses.analysis.identifier' => new PartialStringQueryParameter(property: 'analyses.analysis.identifier'),
                'analyses.analysis.identifier[]' => new ArrayQueryParameter(property: 'analyses.analysis.identifier'),
                'analyses.analysis.laboratory' => new PartialStringQueryParameter(property: 'analyses.analysis.laboratory'),
                'analyses.analysis.laboratory[]' => new ArrayQueryParameter(property: 'analyses.analysis.laboratory'),
                'analyses.analysis.responsible' => new PartialStringQueryParameter(property: 'analyses.analysis.responsible'),
                'analyses.analysis.responsible[]' => new ArrayQueryParameter(property: 'analyses.analysis.responsible'),
                'analyses.analysis.status' => new IntegerExactQueryParameter(property: 'analyses.analysis.status', smallInteger: true),
                'analyses.analysis.status[]' => new ArrayQueryParameter(property: 'analyses.analysis.status', itemsSchema: ['type' => 'integer']),
                'analyses.analysis.summary' => new UnaccentedQueryParameter(property: 'analyses.analysis.summary'),
                'analyses.analysis.type' => new IriQueryParameter(property: 'analyses.analysis.type', targetClass: AnalysisType::class),
                'analyses.analysis.type[]' => new ArrayQueryParameter(property: 'analyses.analysis.type'),
                'analyses.analysis.type.code' => new ExactStringQueryParameter(property: 'analyses.analysis.type.code'),
                'analyses.analysis.type.code[]' => new ArrayQueryParameter(property: 'analyses.analysis.type.code'),
                'analyses.analysis.type.group' => new ExactStringQueryParameter(property: 'analyses.analysis.type.group'),
                'analyses.analysis.type.group[]' => new ArrayQueryParameter(property: 'analyses.analysis.type.group'),
                'analyses.analysis.year' => new IntegerRangeQueryParameter(property: 'analyses.analysis.year', smallInteger: true),
                'analyses.analysis.year[]' => new ArrayQueryParameter(property: 'analyses.analysis.year', itemsSchema: ['type' => 'integer']),
                'exists[analyses.analysis.laboratory]' => new ExistsQueryParameter(property: 'analyses.analysis.laboratory'),
                'exists[analyses.analysis.responsible]' => new ExistsQueryParameter(property: 'analyses.analysis.responsible'),
                'exists[analyses.analysis.summary]' => new ExistsQueryParameter(property: 'analyses.analysis.summary'),
                // ------
                // ------ stratigraphicUnit subresource (prefix: `stratigraphicUnit`)
                'exists[stratigraphicUnit.chronologyLower]' => new ExistsQueryParameter(property: 'stratigraphicUnit.chronologyLower'),
                'exists[stratigraphicUnit.chronologyUpper]' => new ExistsQueryParameter(property: 'stratigraphicUnit.chronologyUpper'),
                'exists[stratigraphicUnit.description]' => new ExistsQueryParameter(property: 'stratigraphicUnit.description'),
                'exists[stratigraphicUnit.interpretation]' => new ExistsQueryParameter(property: 'stratigraphicUnit.interpretation'),
                'stratigraphicUnit.area' => new ExactStringQueryParameter(property: 'stratigraphicUnit.area'),
                'stratigraphicUnit.area[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.area'),
                'stratigraphicUnit.building' => new ExactStringQueryParameter(property: 'stratigraphicUnit.building'),
                'stratigraphicUnit.building[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.building'),
                'stratigraphicUnit.chronologyLower' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyLower', smallInteger: true),
                'stratigraphicUnit.chronologyLower[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.chronologyLower', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.chronologyUpper' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyUpper', smallInteger: true),
                'stratigraphicUnit.chronologyUpper[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.chronologyUpper', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.description' => new UnaccentedQueryParameter(property: 'stratigraphicUnit.description'),
                'stratigraphicUnit.interpretation' => new UnaccentedQueryParameter(property: 'stratigraphicUnit.interpretation'),
                'stratigraphicUnit.number' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.number'),
                'stratigraphicUnit.number[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.number', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.site' => new IriQueryParameter(property: 'stratigraphicUnit.site', targetClass: ArchaeologicalSite::class),
                'stratigraphicUnit.site[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.site'),
                'stratigraphicUnit.year' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.year'),
                'stratigraphicUnit.year[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.year', itemsSchema: ['type' => 'integer']),
                // ------
                'analyses.summary' => new PartialStringQueryParameter(property: 'analyses.summary'),
                'analyses.summary[]' => new ArrayQueryParameter(property: 'analyses.summary'),
                'cf' => new BooleanQueryParameter(property: 'cf'),
                'exists[analyses]' => new ExistsQueryParameter(property: 'analyses'),
                'exists[analyses.summary]' => new ExistsQueryParameter(property: 'analyses.summary'),
                'exists[notes]' => new ExistsQueryParameter(property: 'notes'),
                'exists[part]' => new ExistsQueryParameter(property: 'part'),
                'exists[taxonomy.flat.class]' => new ExistsQueryParameter(property: 'taxonomy.flat.class'),
                'exists[taxonomy.flat.genus]' => new ExistsQueryParameter(property: 'taxonomy.flat.genus'),
                'exists[taxonomy.flat.species]' => new ExistsQueryParameter(property: 'taxonomy.flat.species'),
                'granted' => new GrantedParentStratigraphicUnitQueryParameter(resourceLabel: 'charcoals'),
                'notes' => new PartialStringQueryParameter(property: 'notes'),
                'notes[]' => new ArrayQueryParameter(property: 'notes'),
                'part' => new IriQueryParameter(property: 'part', targetClass: ElementPart::class),
                'part[]' => new ArrayQueryParameter(property: 'part'),
                'search' => new SearchSiteAndIdQueryParameter(),
                'sp' => new BooleanQueryParameter(property: 'sp'),
                'taxonomy' => new IriQueryParameter(property: 'taxonomy', targetClass: Taxonomy::class),
                'taxonomy[]' => new ArrayQueryParameter(property: 'taxonomy'),
                'taxonomy.flat.classId' => new IntegerExactQueryParameter(property: 'taxonomy.flat.classId'),
                'taxonomy.flat.classId[]' => new ArrayQueryParameter(property: 'taxonomy.flat.classId', itemsSchema: ['type' => 'integer']),
                'taxonomy.flat.familyId' => new IntegerExactQueryParameter(property: 'taxonomy.flat.familyId'),
                'taxonomy.flat.familyId[]' => new ArrayQueryParameter(property: 'taxonomy.flat.familyId', itemsSchema: ['type' => 'integer']),
                'taxonomy.flat.genusId' => new IntegerExactQueryParameter(property: 'taxonomy.flat.genusId'),
                'taxonomy.flat.genusId[]' => new ArrayQueryParameter(property: 'taxonomy.flat.genusId', itemsSchema: ['type' => 'integer']),
                'type' => new BooleanQueryParameter(property: 'type'),
                'order[cf]' => new RequestedOrderQueryParameter(property: 'cf'),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[flat.value]' => new RequestedOrderQueryParameter(property: 'flat.value'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[part.value]' => new RequestedOrderQueryParameter(property: 'part.value'),
                'order[sp]' => new RequestedOrderQueryParameter(property: 'sp'),
                'order[stratigraphicUnit.codeView.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.codeView.code'),
                'order[stratigraphicUnit.site.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.site.code'),
                'order[taxonomy.flat.class]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.class'),
                'order[taxonomy.flat.family]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.family'),
                'order[taxonomy.flat.genus]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.genus'),
                'order[taxonomy.flat.species]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.species'),
                'order[type]' => new RequestedOrderQueryParameter(property: 'type'),
            ],
        ),
        new GetCollection(
            uriTemplate: '/data/stratigraphic_units/{parentId}/botany/charcoals',
            formats: ['jsonld' => 'application/ld+json', 'csv' => 'text/csv'],
            uriVariables: [
                'parentId' => new Link(
                    toProperty: 'stratigraphicUnit',
                    fromClass: StratigraphicUnit::class,
                ),
            ],
            parameters: [
                // ------ analyses subresource (prefix: `analyses.analysis`)
                'analyses.analysis.createdBy.email' => new ExactStringQueryParameter(property: 'analyses.analysis.createdBy.email'),
                'analyses.analysis.createdBy.email[]' => new ArrayQueryParameter(property: 'analyses.analysis.createdBy.email'),
                'analyses.analysis.identifier' => new PartialStringQueryParameter(property: 'analyses.analysis.identifier'),
                'analyses.analysis.identifier[]' => new ArrayQueryParameter(property: 'analyses.analysis.identifier'),
                'analyses.analysis.laboratory' => new PartialStringQueryParameter(property: 'analyses.analysis.laboratory'),
                'analyses.analysis.laboratory[]' => new ArrayQueryParameter(property: 'analyses.analysis.laboratory'),
                'analyses.analysis.responsible' => new PartialStringQueryParameter(property: 'analyses.analysis.responsible'),
                'analyses.analysis.responsible[]' => new ArrayQueryParameter(property: 'analyses.analysis.responsible'),
                'analyses.analysis.status' => new IntegerExactQueryParameter(property: 'analyses.analysis.status', smallInteger: true),
                'analyses.analysis.status[]' => new ArrayQueryParameter(property: 'analyses.analysis.status', itemsSchema: ['type' => 'integer']),
                'analyses.analysis.summary' => new UnaccentedQueryParameter(property: 'analyses.analysis.summary'),
                'analyses.analysis.type' => new IriQueryParameter(property: 'analyses.analysis.type', targetClass: AnalysisType::class),
                'analyses.analysis.type[]' => new ArrayQueryParameter(property: 'analyses.analysis.type'),
                'analyses.analysis.type.code' => new ExactStringQueryParameter(property: 'analyses.analysis.type.code'),
                'analyses.analysis.type.code[]' => new ArrayQueryParameter(property: 'analyses.analysis.type.code'),
                'analyses.analysis.type.group' => new ExactStringQueryParameter(property: 'analyses.analysis.type.group'),
                'analyses.analysis.type.group[]' => new ArrayQueryParameter(property: 'analyses.analysis.type.group'),
                'analyses.analysis.year' => new IntegerRangeQueryParameter(property: 'analyses.analysis.year', smallInteger: true),
                'analyses.analysis.year[]' => new ArrayQueryParameter(property: 'analyses.analysis.year', itemsSchema: ['type' => 'integer']),
                'exists[analyses.analysis.laboratory]' => new ExistsQueryParameter(property: 'analyses.analysis.laboratory'),
                'exists[analyses.analysis.responsible]' => new ExistsQueryParameter(property: 'analyses.analysis.responsible'),
                'exists[analyses.analysis.summary]' => new ExistsQueryParameter(property: 'analyses.analysis.summary'),
                // ------
                // ------ stratigraphicUnit subresource (prefix: `stratigraphicUnit`)
                'exists[stratigraphicUnit.chronologyLower]' => new ExistsQueryParameter(property: 'stratigraphicUnit.chronologyLower'),
                'exists[stratigraphicUnit.chronologyUpper]' => new ExistsQueryParameter(property: 'stratigraphicUnit.chronologyUpper'),
                'exists[stratigraphicUnit.description]' => new ExistsQueryParameter(property: 'stratigraphicUnit.description'),
                'exists[stratigraphicUnit.interpretation]' => new ExistsQueryParameter(property: 'stratigraphicUnit.interpretation'),
                'stratigraphicUnit.area' => new ExactStringQueryParameter(property: 'stratigraphicUnit.area'),
                'stratigraphicUnit.area[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.area'),
                'stratigraphicUnit.building' => new ExactStringQueryParameter(property: 'stratigraphicUnit.building'),
                'stratigraphicUnit.building[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.building'),
                'stratigraphicUnit.chronologyLower' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyLower', smallInteger: true),
                'stratigraphicUnit.chronologyLower[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.chronologyLower', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.chronologyUpper' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyUpper', smallInteger: true),
                'stratigraphicUnit.chronologyUpper[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.chronologyUpper', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.description' => new UnaccentedQueryParameter(property: 'stratigraphicUnit.description'),
                'stratigraphicUnit.interpretation' => new UnaccentedQueryParameter(property: 'stratigraphicUnit.interpretation'),
                'stratigraphicUnit.number' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.number'),
                'stratigraphicUnit.number[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.number', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.site' => new IriQueryParameter(property: 'stratigraphicUnit.site', targetClass: ArchaeologicalSite::class),
                'stratigraphicUnit.site[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.site'),
                'stratigraphicUnit.year' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.year'),
                'stratigraphicUnit.year[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.year', itemsSchema: ['type' => 'integer']),
                // ------
                'analyses.summary' => new PartialStringQueryParameter(property: 'analyses.summary'),
                'analyses.summary[]' => new ArrayQueryParameter(property: 'analyses.summary'),
                'cf' => new BooleanQueryParameter(property: 'cf'),
                'exists[analyses]' => new ExistsQueryParameter(property: 'analyses'),
                'exists[analyses.summary]' => new ExistsQueryParameter(property: 'analyses.summary'),
                'exists[notes]' => new ExistsQueryParameter(property: 'notes'),
                'exists[part]' => new ExistsQueryParameter(property: 'part'),
                'exists[taxonomy.flat.class]' => new ExistsQueryParameter(property: 'taxonomy.flat.class'),
                'exists[taxonomy.flat.genus]' => new ExistsQueryParameter(property: 'taxonomy.flat.genus'),
                'exists[taxonomy.flat.species]' => new ExistsQueryParameter(property: 'taxonomy.flat.species'),
                'granted' => new GrantedParentStratigraphicUnitQueryParameter(resourceLabel: 'charcoals'),
                'notes' => new PartialStringQueryParameter(property: 'notes'),
                'notes[]' => new ArrayQueryParameter(property: 'notes'),
                'part' => new IriQueryParameter(property: 'part', targetClass: ElementPart::class),
                'part[]' => new ArrayQueryParameter(property: 'part'),
                'search' => new SearchSiteAndIdQueryParameter(),
                'sp' => new BooleanQueryParameter(property: 'sp'),
                'taxonomy' => new IriQueryParameter(property: 'taxonomy', targetClass: Taxonomy::class),
                'taxonomy[]' => new ArrayQueryParameter(property: 'taxonomy'),
                'taxonomy.flat.classId' => new IntegerExactQueryParameter(property: 'taxonomy.flat.classId'),
                'taxonomy.flat.classId[]' => new ArrayQueryParameter(property: 'taxonomy.flat.classId', itemsSchema: ['type' => 'integer']),
                'taxonomy.flat.familyId' => new IntegerExactQueryParameter(property: 'taxonomy.flat.familyId'),
                'taxonomy.flat.familyId[]' => new ArrayQueryParameter(property: 'taxonomy.flat.familyId', itemsSchema: ['type' => 'integer']),
                'taxonomy.flat.genusId' => new IntegerExactQueryParameter(property: 'taxonomy.flat.genusId'),
                'taxonomy.flat.genusId[]' => new ArrayQueryParameter(property: 'taxonomy.flat.genusId', itemsSchema: ['type' => 'integer']),
                'type' => new BooleanQueryParameter(property: 'type'),
                'order[cf]' => new RequestedOrderQueryParameter(property: 'cf'),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[flat.value]' => new RequestedOrderQueryParameter(property: 'flat.value'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[part.value]' => new RequestedOrderQueryParameter(property: 'part.value'),
                'order[sp]' => new RequestedOrderQueryParameter(property: 'sp'),
                'order[stratigraphicUnit.codeView.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.codeView.code'),
                'order[stratigraphicUnit.site.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.site.code'),
                'order[taxonomy.flat.class]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.class'),
                'order[taxonomy.flat.family]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.family'),
                'order[taxonomy.flat.genus]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.genus'),
                'order[taxonomy.flat.species]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.species'),
                'order[type]' => new RequestedOrderQueryParameter(property: 'type'),
            ],
        ),
        new GetCollection(
            uriTemplate: '/data/archaeological_sites/{parentId}/botany/charcoals',
            formats: ['jsonld' => 'application/ld+json', 'csv' => 'text/csv'],
            uriVariables: [
                'parentId' => new Link(
                    fromClass: ArchaeologicalSite::class,
                ),
            ],
            provider: SiteChildCollectionProvider::class,
            parameters: [
                // ------ analyses subresource (prefix: `analyses.analysis`)
                'analyses.analysis.createdBy.email' => new ExactStringQueryParameter(property: 'analyses.analysis.createdBy.email'),
                'analyses.analysis.createdBy.email[]' => new ArrayQueryParameter(property: 'analyses.analysis.createdBy.email'),
                'analyses.analysis.identifier' => new PartialStringQueryParameter(property: 'analyses.analysis.identifier'),
                'analyses.analysis.identifier[]' => new ArrayQueryParameter(property: 'analyses.analysis.identifier'),
                'analyses.analysis.laboratory' => new PartialStringQueryParameter(property: 'analyses.analysis.laboratory'),
                'analyses.analysis.laboratory[]' => new ArrayQueryParameter(property: 'analyses.analysis.laboratory'),
                'analyses.analysis.responsible' => new PartialStringQueryParameter(property: 'analyses.analysis.responsible'),
                'analyses.analysis.responsible[]' => new ArrayQueryParameter(property: 'analyses.analysis.responsible'),
                'analyses.analysis.status' => new IntegerExactQueryParameter(property: 'analyses.analysis.status', smallInteger: true),
                'analyses.analysis.status[]' => new ArrayQueryParameter(property: 'analyses.analysis.status', itemsSchema: ['type' => 'integer']),
                'analyses.analysis.summary' => new UnaccentedQueryParameter(property: 'analyses.analysis.summary'),
                'analyses.analysis.type' => new IriQueryParameter(property: 'analyses.analysis.type', targetClass: AnalysisType::class),
                'analyses.analysis.type[]' => new ArrayQueryParameter(property: 'analyses.analysis.type'),
                'analyses.analysis.type.code' => new ExactStringQueryParameter(property: 'analyses.analysis.type.code'),
                'analyses.analysis.type.code[]' => new ArrayQueryParameter(property: 'analyses.analysis.type.code'),
                'analyses.analysis.type.group' => new ExactStringQueryParameter(property: 'analyses.analysis.type.group'),
                'analyses.analysis.type.group[]' => new ArrayQueryParameter(property: 'analyses.analysis.type.group'),
                'analyses.analysis.year' => new IntegerRangeQueryParameter(property: 'analyses.analysis.year', smallInteger: true),
                'analyses.analysis.year[]' => new ArrayQueryParameter(property: 'analyses.analysis.year', itemsSchema: ['type' => 'integer']),
                'exists[analyses.analysis.laboratory]' => new ExistsQueryParameter(property: 'analyses.analysis.laboratory'),
                'exists[analyses.analysis.responsible]' => new ExistsQueryParameter(property: 'analyses.analysis.responsible'),
                'exists[analyses.analysis.summary]' => new ExistsQueryParameter(property: 'analyses.analysis.summary'),
                // ------
                // ------ stratigraphicUnit subresource (prefix: `stratigraphicUnit`)
                'exists[stratigraphicUnit.chronologyLower]' => new ExistsQueryParameter(property: 'stratigraphicUnit.chronologyLower'),
                'exists[stratigraphicUnit.chronologyUpper]' => new ExistsQueryParameter(property: 'stratigraphicUnit.chronologyUpper'),
                'exists[stratigraphicUnit.description]' => new ExistsQueryParameter(property: 'stratigraphicUnit.description'),
                'exists[stratigraphicUnit.interpretation]' => new ExistsQueryParameter(property: 'stratigraphicUnit.interpretation'),
                'stratigraphicUnit.area' => new ExactStringQueryParameter(property: 'stratigraphicUnit.area'),
                'stratigraphicUnit.area[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.area'),
                'stratigraphicUnit.building' => new ExactStringQueryParameter(property: 'stratigraphicUnit.building'),
                'stratigraphicUnit.building[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.building'),
                'stratigraphicUnit.chronologyLower' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyLower', smallInteger: true),
                'stratigraphicUnit.chronologyLower[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.chronologyLower', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.chronologyUpper' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyUpper', smallInteger: true),
                'stratigraphicUnit.chronologyUpper[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.chronologyUpper', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.description' => new UnaccentedQueryParameter(property: 'stratigraphicUnit.description'),
                'stratigraphicUnit.interpretation' => new UnaccentedQueryParameter(property: 'stratigraphicUnit.interpretation'),
                'stratigraphicUnit.number' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.number'),
                'stratigraphicUnit.number[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.number', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.site' => new IriQueryParameter(property: 'stratigraphicUnit.site', targetClass: ArchaeologicalSite::class),
                'stratigraphicUnit.site[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.site'),
                'stratigraphicUnit.year' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.year'),
                'stratigraphicUnit.year[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.year', itemsSchema: ['type' => 'integer']),
                // ------
                'analyses.summary' => new PartialStringQueryParameter(property: 'analyses.summary'),
                'analyses.summary[]' => new ArrayQueryParameter(property: 'analyses.summary'),
                'cf' => new BooleanQueryParameter(property: 'cf'),
                'exists[analyses]' => new ExistsQueryParameter(property: 'analyses'),
                'exists[analyses.summary]' => new ExistsQueryParameter(property: 'analyses.summary'),
                'exists[notes]' => new ExistsQueryParameter(property: 'notes'),
                'exists[part]' => new ExistsQueryParameter(property: 'part'),
                'exists[taxonomy.flat.class]' => new ExistsQueryParameter(property: 'taxonomy.flat.class'),
                'exists[taxonomy.flat.genus]' => new ExistsQueryParameter(property: 'taxonomy.flat.genus'),
                'exists[taxonomy.flat.species]' => new ExistsQueryParameter(property: 'taxonomy.flat.species'),
                'granted' => new GrantedParentStratigraphicUnitQueryParameter(resourceLabel: 'charcoals'),
                'notes' => new PartialStringQueryParameter(property: 'notes'),
                'notes[]' => new ArrayQueryParameter(property: 'notes'),
                'part' => new IriQueryParameter(property: 'part', targetClass: ElementPart::class),
                'part[]' => new ArrayQueryParameter(property: 'part'),
                'search' => new SearchSiteAndIdQueryParameter(),
                'sp' => new BooleanQueryParameter(property: 'sp'),
                'taxonomy' => new IriQueryParameter(property: 'taxonomy', targetClass: Taxonomy::class),
                'taxonomy[]' => new ArrayQueryParameter(property: 'taxonomy'),
                'taxonomy.flat.classId' => new IntegerExactQueryParameter(property: 'taxonomy.flat.classId'),
                'taxonomy.flat.classId[]' => new ArrayQueryParameter(property: 'taxonomy.flat.classId', itemsSchema: ['type' => 'integer']),
                'taxonomy.flat.familyId' => new IntegerExactQueryParameter(property: 'taxonomy.flat.familyId'),
                'taxonomy.flat.familyId[]' => new ArrayQueryParameter(property: 'taxonomy.flat.familyId', itemsSchema: ['type' => 'integer']),
                'taxonomy.flat.genusId' => new IntegerExactQueryParameter(property: 'taxonomy.flat.genusId'),
                'taxonomy.flat.genusId[]' => new ArrayQueryParameter(property: 'taxonomy.flat.genusId', itemsSchema: ['type' => 'integer']),
                'type' => new BooleanQueryParameter(property: 'type'),
                'order[cf]' => new RequestedOrderQueryParameter(property: 'cf'),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[flat.value]' => new RequestedOrderQueryParameter(property: 'flat.value'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[part.value]' => new RequestedOrderQueryParameter(property: 'part.value'),
                'order[sp]' => new RequestedOrderQueryParameter(property: 'sp'),
                'order[stratigraphicUnit.codeView.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.codeView.code'),
                'order[stratigraphicUnit.site.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.site.code'),
                'order[taxonomy.flat.class]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.class'),
                'order[taxonomy.flat.family]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.family'),
                'order[taxonomy.flat.genus]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.genus'),
                'order[taxonomy.flat.species]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.species'),
                'order[type]' => new RequestedOrderQueryParameter(property: 'type'),
            ],
        ),
        new Post(
            uriTemplate: '/data/botany/charcoals',
            securityPostDenormalize: 'is_granted("create", object)',
            validationContext: ['groups' => ['validation:botany_charcoal:create']],
        ),
        new Patch(
            uriTemplate: '/data/botany/charcoals/{id}',
            security: 'is_granted("update", object)',
            validationContext: ['groups' => ['validation:botany_charcoal:create']],
        ),
        new Delete(
            uriTemplate: '/data/botany/charcoals/{id}',
            security: 'is_granted("delete", object)',
            validationContext: ['groups' => ['validation:botany_charcoal:delete']],
            validate: true,
        ),
        new GetAggregatedFeatureCollection(
            uriTemplate: '/features/botany/charcoals.{_format}',
            typeName: 'mgr:archaeological_sites',
            parentAccessor: 'stratigraphicUnit.site',
            entityTypeName: 'mgr:botany_charcoals',
            propertyNames: ['id', 'code', 'name'],
            parameters: [
                // ------ analyses subresource (prefix: `analyses.analysis`)
                'analyses.analysis.createdBy.email' => new ExactStringQueryParameter(property: 'analyses.analysis.createdBy.email'),
                'analyses.analysis.createdBy.email[]' => new ArrayQueryParameter(property: 'analyses.analysis.createdBy.email'),
                'analyses.analysis.identifier' => new PartialStringQueryParameter(property: 'analyses.analysis.identifier'),
                'analyses.analysis.identifier[]' => new ArrayQueryParameter(property: 'analyses.analysis.identifier'),
                'analyses.analysis.laboratory' => new PartialStringQueryParameter(property: 'analyses.analysis.laboratory'),
                'analyses.analysis.laboratory[]' => new ArrayQueryParameter(property: 'analyses.analysis.laboratory'),
                'analyses.analysis.responsible' => new PartialStringQueryParameter(property: 'analyses.analysis.responsible'),
                'analyses.analysis.responsible[]' => new ArrayQueryParameter(property: 'analyses.analysis.responsible'),
                'analyses.analysis.status' => new IntegerExactQueryParameter(property: 'analyses.analysis.status', smallInteger: true),
                'analyses.analysis.status[]' => new ArrayQueryParameter(property: 'analyses.analysis.status', itemsSchema: ['type' => 'integer']),
                'analyses.analysis.summary' => new UnaccentedQueryParameter(property: 'analyses.analysis.summary'),
                'analyses.analysis.type' => new IriQueryParameter(property: 'analyses.analysis.type', targetClass: AnalysisType::class),
                'analyses.analysis.type[]' => new ArrayQueryParameter(property: 'analyses.analysis.type'),
                'analyses.analysis.type.code' => new ExactStringQueryParameter(property: 'analyses.analysis.type.code'),
                'analyses.analysis.type.code[]' => new ArrayQueryParameter(property: 'analyses.analysis.type.code'),
                'analyses.analysis.type.group' => new ExactStringQueryParameter(property: 'analyses.analysis.type.group'),
                'analyses.analysis.type.group[]' => new ArrayQueryParameter(property: 'analyses.analysis.type.group'),
                'analyses.analysis.year' => new IntegerRangeQueryParameter(property: 'analyses.analysis.year', smallInteger: true),
                'analyses.analysis.year[]' => new ArrayQueryParameter(property: 'analyses.analysis.year', itemsSchema: ['type' => 'integer']),
                'exists[analyses.analysis.laboratory]' => new ExistsQueryParameter(property: 'analyses.analysis.laboratory'),
                'exists[analyses.analysis.responsible]' => new ExistsQueryParameter(property: 'analyses.analysis.responsible'),
                'exists[analyses.analysis.summary]' => new ExistsQueryParameter(property: 'analyses.analysis.summary'),
                // ------
                // ------ stratigraphicUnit subresource (prefix: `stratigraphicUnit`)
                'exists[stratigraphicUnit.chronologyLower]' => new ExistsQueryParameter(property: 'stratigraphicUnit.chronologyLower'),
                'exists[stratigraphicUnit.chronologyUpper]' => new ExistsQueryParameter(property: 'stratigraphicUnit.chronologyUpper'),
                'exists[stratigraphicUnit.description]' => new ExistsQueryParameter(property: 'stratigraphicUnit.description'),
                'exists[stratigraphicUnit.interpretation]' => new ExistsQueryParameter(property: 'stratigraphicUnit.interpretation'),
                'stratigraphicUnit.area' => new ExactStringQueryParameter(property: 'stratigraphicUnit.area'),
                'stratigraphicUnit.area[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.area'),
                'stratigraphicUnit.building' => new ExactStringQueryParameter(property: 'stratigraphicUnit.building'),
                'stratigraphicUnit.building[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.building'),
                'stratigraphicUnit.chronologyLower' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyLower', smallInteger: true),
                'stratigraphicUnit.chronologyLower[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.chronologyLower', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.chronologyUpper' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyUpper', smallInteger: true),
                'stratigraphicUnit.chronologyUpper[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.chronologyUpper', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.description' => new UnaccentedQueryParameter(property: 'stratigraphicUnit.description'),
                'stratigraphicUnit.interpretation' => new UnaccentedQueryParameter(property: 'stratigraphicUnit.interpretation'),
                'stratigraphicUnit.number' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.number'),
                'stratigraphicUnit.number[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.number', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.site' => new IriQueryParameter(property: 'stratigraphicUnit.site', targetClass: ArchaeologicalSite::class),
                'stratigraphicUnit.site[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.site'),
                'stratigraphicUnit.year' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.year'),
                'stratigraphicUnit.year[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.year', itemsSchema: ['type' => 'integer']),
                // ------
                'analyses.summary' => new PartialStringQueryParameter(property: 'analyses.summary'),
                'analyses.summary[]' => new ArrayQueryParameter(property: 'analyses.summary'),
                'cf' => new BooleanQueryParameter(property: 'cf'),
                'exists[analyses]' => new ExistsQueryParameter(property: 'analyses'),
                'exists[analyses.summary]' => new ExistsQueryParameter(property: 'analyses.summary'),
                'exists[notes]' => new ExistsQueryParameter(property: 'notes'),
                'exists[part]' => new ExistsQueryParameter(property: 'part'),
                'exists[taxonomy.flat.class]' => new ExistsQueryParameter(property: 'taxonomy.flat.class'),
                'exists[taxonomy.flat.genus]' => new ExistsQueryParameter(property: 'taxonomy.flat.genus'),
                'exists[taxonomy.flat.species]' => new ExistsQueryParameter(property: 'taxonomy.flat.species'),
                'granted' => new GrantedParentStratigraphicUnitQueryParameter(resourceLabel: 'charcoals'),
                'notes' => new PartialStringQueryParameter(property: 'notes'),
                'notes[]' => new ArrayQueryParameter(property: 'notes'),
                'part' => new IriQueryParameter(property: 'part', targetClass: ElementPart::class),
                'part[]' => new ArrayQueryParameter(property: 'part'),
                'search' => new SearchSiteAndIdQueryParameter(),
                'sp' => new BooleanQueryParameter(property: 'sp'),
                'taxonomy' => new IriQueryParameter(property: 'taxonomy', targetClass: Taxonomy::class),
                'taxonomy[]' => new ArrayQueryParameter(property: 'taxonomy'),
                'taxonomy.flat.classId' => new IntegerExactQueryParameter(property: 'taxonomy.flat.classId'),
                'taxonomy.flat.classId[]' => new ArrayQueryParameter(property: 'taxonomy.flat.classId', itemsSchema: ['type' => 'integer']),
                'taxonomy.flat.familyId' => new IntegerExactQueryParameter(property: 'taxonomy.flat.familyId'),
                'taxonomy.flat.familyId[]' => new ArrayQueryParameter(property: 'taxonomy.flat.familyId', itemsSchema: ['type' => 'integer']),
                'taxonomy.flat.genusId' => new IntegerExactQueryParameter(property: 'taxonomy.flat.genusId'),
                'taxonomy.flat.genusId[]' => new ArrayQueryParameter(property: 'taxonomy.flat.genusId', itemsSchema: ['type' => 'integer']),
                'type' => new BooleanQueryParameter(property: 'type'),
                'order[cf]' => new RequestedOrderQueryParameter(property: 'cf'),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[flat.value]' => new RequestedOrderQueryParameter(property: 'flat.value'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[part.value]' => new RequestedOrderQueryParameter(property: 'part.value'),
                'order[sp]' => new RequestedOrderQueryParameter(property: 'sp'),
                'order[stratigraphicUnit.codeView.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.codeView.code'),
                'order[stratigraphicUnit.site.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.site.code'),
                'order[taxonomy.flat.class]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.class'),
                'order[taxonomy.flat.family]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.family'),
                'order[taxonomy.flat.genus]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.genus'),
                'order[taxonomy.flat.species]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.species'),
                'order[type]' => new RequestedOrderQueryParameter(property: 'type'),
            ],
        ),
        new Get(
            uriTemplate: '/features/number_matched/botany/charcoals',
            defaults: ['typeName' => 'mgr:archaeological_sites', 'parentAccessor' => 'stratigraphicUnit.site'],
            normalizationContext: ['groups' => ['wfs_number_matched:read']],
            output: WfsGetFeatureCollectionNumberMatched::class,
            provider: GeoserverAggregatedNumberMatchedProvider::class,
            parameters: [
                // ------ analyses subresource (prefix: `analyses.analysis`)
                'analyses.analysis.createdBy.email' => new ExactStringQueryParameter(property: 'analyses.analysis.createdBy.email', hydra: false),
                'analyses.analysis.createdBy.email[]' => new ArrayQueryParameter(property: 'analyses.analysis.createdBy.email'),
                'analyses.analysis.identifier' => new PartialStringQueryParameter(property: 'analyses.analysis.identifier', hydra: false),
                'analyses.analysis.identifier[]' => new ArrayQueryParameter(property: 'analyses.analysis.identifier'),
                'analyses.analysis.laboratory' => new PartialStringQueryParameter(property: 'analyses.analysis.laboratory', hydra: false),
                'analyses.analysis.laboratory[]' => new ArrayQueryParameter(property: 'analyses.analysis.laboratory'),
                'analyses.analysis.responsible' => new PartialStringQueryParameter(property: 'analyses.analysis.responsible', hydra: false),
                'analyses.analysis.responsible[]' => new ArrayQueryParameter(property: 'analyses.analysis.responsible'),
                'analyses.analysis.status' => new IntegerExactQueryParameter(property: 'analyses.analysis.status', hydra: false, smallInteger: true),
                'analyses.analysis.status[]' => new ArrayQueryParameter(property: 'analyses.analysis.status', itemsSchema: ['type' => 'integer']),
                'analyses.analysis.summary' => new UnaccentedQueryParameter(property: 'analyses.analysis.summary', hydra: false),
                'analyses.analysis.type' => new IriQueryParameter(property: 'analyses.analysis.type', targetClass: AnalysisType::class, hydra: false),
                'analyses.analysis.type[]' => new ArrayQueryParameter(property: 'analyses.analysis.type'),
                'analyses.analysis.type.code' => new ExactStringQueryParameter(property: 'analyses.analysis.type.code', hydra: false),
                'analyses.analysis.type.code[]' => new ArrayQueryParameter(property: 'analyses.analysis.type.code'),
                'analyses.analysis.type.group' => new ExactStringQueryParameter(property: 'analyses.analysis.type.group', hydra: false),
                'analyses.analysis.type.group[]' => new ArrayQueryParameter(property: 'analyses.analysis.type.group'),
                'analyses.analysis.year' => new IntegerRangeQueryParameter(property: 'analyses.analysis.year', hydra: false, smallInteger: true),
                'analyses.analysis.year[]' => new ArrayQueryParameter(property: 'analyses.analysis.year', itemsSchema: ['type' => 'integer']),
                'exists[analyses.analysis.laboratory]' => new ExistsQueryParameter(property: 'analyses.analysis.laboratory', hydra: false),
                'exists[analyses.analysis.responsible]' => new ExistsQueryParameter(property: 'analyses.analysis.responsible', hydra: false),
                'exists[analyses.analysis.summary]' => new ExistsQueryParameter(property: 'analyses.analysis.summary', hydra: false),
                // ------
                // ------ stratigraphicUnit subresource (prefix: `stratigraphicUnit`)
                'exists[stratigraphicUnit.chronologyLower]' => new ExistsQueryParameter(property: 'stratigraphicUnit.chronologyLower', hydra: false),
                'exists[stratigraphicUnit.chronologyUpper]' => new ExistsQueryParameter(property: 'stratigraphicUnit.chronologyUpper', hydra: false),
                'exists[stratigraphicUnit.description]' => new ExistsQueryParameter(property: 'stratigraphicUnit.description', hydra: false),
                'exists[stratigraphicUnit.interpretation]' => new ExistsQueryParameter(property: 'stratigraphicUnit.interpretation', hydra: false),
                'stratigraphicUnit.area' => new ExactStringQueryParameter(property: 'stratigraphicUnit.area', hydra: false),
                'stratigraphicUnit.area[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.area'),
                'stratigraphicUnit.building' => new ExactStringQueryParameter(property: 'stratigraphicUnit.building', hydra: false),
                'stratigraphicUnit.building[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.building'),
                'stratigraphicUnit.chronologyLower' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyLower', hydra: false, smallInteger: true),
                'stratigraphicUnit.chronologyLower[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.chronologyLower', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.chronologyUpper' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyUpper', hydra: false, smallInteger: true),
                'stratigraphicUnit.chronologyUpper[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.chronologyUpper', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.description' => new UnaccentedQueryParameter(property: 'stratigraphicUnit.description', hydra: false),
                'stratigraphicUnit.interpretation' => new UnaccentedQueryParameter(property: 'stratigraphicUnit.interpretation', hydra: false),
                'stratigraphicUnit.number' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.number', hydra: false),
                'stratigraphicUnit.number[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.number', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.site' => new IriQueryParameter(property: 'stratigraphicUnit.site', targetClass: ArchaeologicalSite::class, hydra: false),
                'stratigraphicUnit.site[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.site'),
                'stratigraphicUnit.year' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.year', hydra: false),
                'stratigraphicUnit.year[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.year', itemsSchema: ['type' => 'integer']),
                // ------
                'analyses.summary' => new PartialStringQueryParameter(property: 'analyses.summary', hydra: false),
                'analyses.summary[]' => new ArrayQueryParameter(property: 'analyses.summary'),
                'cf' => new BooleanQueryParameter(property: 'cf', hydra: false),
                'exists[analyses]' => new ExistsQueryParameter(property: 'analyses', hydra: false),
                'exists[analyses.summary]' => new ExistsQueryParameter(property: 'analyses.summary', hydra: false),
                'exists[notes]' => new ExistsQueryParameter(property: 'notes', hydra: false),
                'exists[part]' => new ExistsQueryParameter(property: 'part', hydra: false),
                'exists[taxonomy.flat.class]' => new ExistsQueryParameter(property: 'taxonomy.flat.class', hydra: false),
                'exists[taxonomy.flat.genus]' => new ExistsQueryParameter(property: 'taxonomy.flat.genus', hydra: false),
                'exists[taxonomy.flat.species]' => new ExistsQueryParameter(property: 'taxonomy.flat.species', hydra: false),
                'granted' => new GrantedParentStratigraphicUnitQueryParameter(resourceLabel: 'charcoals', hydra: false),
                'notes' => new PartialStringQueryParameter(property: 'notes', hydra: false),
                'notes[]' => new ArrayQueryParameter(property: 'notes'),
                'part' => new IriQueryParameter(property: 'part', targetClass: ElementPart::class, hydra: false),
                'part[]' => new ArrayQueryParameter(property: 'part'),
                'search' => new SearchSiteAndIdQueryParameter(),
                'sp' => new BooleanQueryParameter(property: 'sp', hydra: false),
                'taxonomy' => new IriQueryParameter(property: 'taxonomy', targetClass: Taxonomy::class, hydra: false),
                'taxonomy[]' => new ArrayQueryParameter(property: 'taxonomy'),
                'taxonomy.flat.classId' => new IntegerExactQueryParameter(property: 'taxonomy.flat.classId', hydra: false),
                'taxonomy.flat.classId[]' => new ArrayQueryParameter(property: 'taxonomy.flat.classId', itemsSchema: ['type' => 'integer']),
                'taxonomy.flat.familyId' => new IntegerExactQueryParameter(property: 'taxonomy.flat.familyId', hydra: false),
                'taxonomy.flat.familyId[]' => new ArrayQueryParameter(property: 'taxonomy.flat.familyId', itemsSchema: ['type' => 'integer']),
                'taxonomy.flat.genusId' => new IntegerExactQueryParameter(property: 'taxonomy.flat.genusId', hydra: false),
                'taxonomy.flat.genusId[]' => new ArrayQueryParameter(property: 'taxonomy.flat.genusId', itemsSchema: ['type' => 'integer']),
                'type' => new BooleanQueryParameter(property: 'type', hydra: false),
                'order[cf]' => new RequestedOrderQueryParameter(property: 'cf'),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[flat.value]' => new RequestedOrderQueryParameter(property: 'flat.value'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[part.value]' => new RequestedOrderQueryParameter(property: 'part.value'),
                'order[sp]' => new RequestedOrderQueryParameter(property: 'sp'),
                'order[stratigraphicUnit.codeView.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.codeView.code'),
                'order[stratigraphicUnit.site.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.site.code'),
                'order[taxonomy.flat.class]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.class'),
                'order[taxonomy.flat.family]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.family'),
                'order[taxonomy.flat.genus]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.genus'),
                'order[taxonomy.flat.species]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.species'),
                'order[type]' => new RequestedOrderQueryParameter(property: 'type'),
            ],
        ),
        new Get(
            uriTemplate: '/features/extent_matched/botany/charcoals',
            defaults: ['typeName' => 'mgr:archaeological_sites', 'parentAccessor' => 'stratigraphicUnit.site'],
            normalizationContext: ['groups' => ['wfs_extent_matched:read']],
            output: WfsGetFeatureCollectionExtentMatched::class,
            provider: GeoserverAggregatedExtentMatchedProvider::class,
            parameters: [
                // ------ analyses subresource (prefix: `analyses.analysis`)
                'analyses.analysis.createdBy.email' => new ExactStringQueryParameter(property: 'analyses.analysis.createdBy.email', hydra: false),
                'analyses.analysis.createdBy.email[]' => new ArrayQueryParameter(property: 'analyses.analysis.createdBy.email'),
                'analyses.analysis.identifier' => new PartialStringQueryParameter(property: 'analyses.analysis.identifier', hydra: false),
                'analyses.analysis.identifier[]' => new ArrayQueryParameter(property: 'analyses.analysis.identifier'),
                'analyses.analysis.laboratory' => new PartialStringQueryParameter(property: 'analyses.analysis.laboratory', hydra: false),
                'analyses.analysis.laboratory[]' => new ArrayQueryParameter(property: 'analyses.analysis.laboratory'),
                'analyses.analysis.responsible' => new PartialStringQueryParameter(property: 'analyses.analysis.responsible', hydra: false),
                'analyses.analysis.responsible[]' => new ArrayQueryParameter(property: 'analyses.analysis.responsible'),
                'analyses.analysis.status' => new IntegerExactQueryParameter(property: 'analyses.analysis.status', hydra: false, smallInteger: true),
                'analyses.analysis.status[]' => new ArrayQueryParameter(property: 'analyses.analysis.status', itemsSchema: ['type' => 'integer']),
                'analyses.analysis.summary' => new UnaccentedQueryParameter(property: 'analyses.analysis.summary', hydra: false),
                'analyses.analysis.type' => new IriQueryParameter(property: 'analyses.analysis.type', targetClass: AnalysisType::class, hydra: false),
                'analyses.analysis.type[]' => new ArrayQueryParameter(property: 'analyses.analysis.type'),
                'analyses.analysis.type.code' => new ExactStringQueryParameter(property: 'analyses.analysis.type.code', hydra: false),
                'analyses.analysis.type.code[]' => new ArrayQueryParameter(property: 'analyses.analysis.type.code'),
                'analyses.analysis.type.group' => new ExactStringQueryParameter(property: 'analyses.analysis.type.group', hydra: false),
                'analyses.analysis.type.group[]' => new ArrayQueryParameter(property: 'analyses.analysis.type.group'),
                'analyses.analysis.year' => new IntegerRangeQueryParameter(property: 'analyses.analysis.year', hydra: false, smallInteger: true),
                'analyses.analysis.year[]' => new ArrayQueryParameter(property: 'analyses.analysis.year', itemsSchema: ['type' => 'integer']),
                'exists[analyses.analysis.laboratory]' => new ExistsQueryParameter(property: 'analyses.analysis.laboratory', hydra: false),
                'exists[analyses.analysis.responsible]' => new ExistsQueryParameter(property: 'analyses.analysis.responsible', hydra: false),
                'exists[analyses.analysis.summary]' => new ExistsQueryParameter(property: 'analyses.analysis.summary', hydra: false),
                // ------
                // ------ stratigraphicUnit subresource (prefix: `stratigraphicUnit`)
                'exists[stratigraphicUnit.chronologyLower]' => new ExistsQueryParameter(property: 'stratigraphicUnit.chronologyLower', hydra: false),
                'exists[stratigraphicUnit.chronologyUpper]' => new ExistsQueryParameter(property: 'stratigraphicUnit.chronologyUpper', hydra: false),
                'exists[stratigraphicUnit.description]' => new ExistsQueryParameter(property: 'stratigraphicUnit.description', hydra: false),
                'exists[stratigraphicUnit.interpretation]' => new ExistsQueryParameter(property: 'stratigraphicUnit.interpretation', hydra: false),
                'stratigraphicUnit.area' => new ExactStringQueryParameter(property: 'stratigraphicUnit.area', hydra: false),
                'stratigraphicUnit.area[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.area'),
                'stratigraphicUnit.building' => new ExactStringQueryParameter(property: 'stratigraphicUnit.building', hydra: false),
                'stratigraphicUnit.building[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.building'),
                'stratigraphicUnit.chronologyLower' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyLower', hydra: false, smallInteger: true),
                'stratigraphicUnit.chronologyLower[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.chronologyLower', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.chronologyUpper' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyUpper', hydra: false, smallInteger: true),
                'stratigraphicUnit.chronologyUpper[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.chronologyUpper', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.description' => new UnaccentedQueryParameter(property: 'stratigraphicUnit.description', hydra: false),
                'stratigraphicUnit.interpretation' => new UnaccentedQueryParameter(property: 'stratigraphicUnit.interpretation', hydra: false),
                'stratigraphicUnit.number' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.number', hydra: false),
                'stratigraphicUnit.number[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.number', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.site' => new IriQueryParameter(property: 'stratigraphicUnit.site', targetClass: ArchaeologicalSite::class, hydra: false),
                'stratigraphicUnit.site[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.site'),
                'stratigraphicUnit.year' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.year', hydra: false),
                'stratigraphicUnit.year[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.year', itemsSchema: ['type' => 'integer']),
                // ------
                'analyses.summary' => new PartialStringQueryParameter(property: 'analyses.summary', hydra: false),
                'analyses.summary[]' => new ArrayQueryParameter(property: 'analyses.summary'),
                'cf' => new BooleanQueryParameter(property: 'cf', hydra: false),
                'exists[analyses]' => new ExistsQueryParameter(property: 'analyses', hydra: false),
                'exists[analyses.summary]' => new ExistsQueryParameter(property: 'analyses.summary', hydra: false),
                'exists[notes]' => new ExistsQueryParameter(property: 'notes', hydra: false),
                'exists[part]' => new ExistsQueryParameter(property: 'part', hydra: false),
                'exists[taxonomy.flat.class]' => new ExistsQueryParameter(property: 'taxonomy.flat.class', hydra: false),
                'exists[taxonomy.flat.genus]' => new ExistsQueryParameter(property: 'taxonomy.flat.genus', hydra: false),
                'exists[taxonomy.flat.species]' => new ExistsQueryParameter(property: 'taxonomy.flat.species', hydra: false),
                'granted' => new GrantedParentStratigraphicUnitQueryParameter(resourceLabel: 'charcoals', hydra: false),
                'notes' => new PartialStringQueryParameter(property: 'notes', hydra: false),
                'notes[]' => new ArrayQueryParameter(property: 'notes'),
                'part' => new IriQueryParameter(property: 'part', targetClass: ElementPart::class, hydra: false),
                'part[]' => new ArrayQueryParameter(property: 'part'),
                'search' => new SearchSiteAndIdQueryParameter(),
                'sp' => new BooleanQueryParameter(property: 'sp', hydra: false),
                'taxonomy' => new IriQueryParameter(property: 'taxonomy', targetClass: Taxonomy::class, hydra: false),
                'taxonomy[]' => new ArrayQueryParameter(property: 'taxonomy'),
                'taxonomy.flat.classId' => new IntegerExactQueryParameter(property: 'taxonomy.flat.classId', hydra: false),
                'taxonomy.flat.classId[]' => new ArrayQueryParameter(property: 'taxonomy.flat.classId', itemsSchema: ['type' => 'integer']),
                'taxonomy.flat.familyId' => new IntegerExactQueryParameter(property: 'taxonomy.flat.familyId', hydra: false),
                'taxonomy.flat.familyId[]' => new ArrayQueryParameter(property: 'taxonomy.flat.familyId', itemsSchema: ['type' => 'integer']),
                'taxonomy.flat.genusId' => new IntegerExactQueryParameter(property: 'taxonomy.flat.genusId', hydra: false),
                'taxonomy.flat.genusId[]' => new ArrayQueryParameter(property: 'taxonomy.flat.genusId', itemsSchema: ['type' => 'integer']),
                'type' => new BooleanQueryParameter(property: 'type', hydra: false),
                'order[cf]' => new RequestedOrderQueryParameter(property: 'cf'),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[flat.value]' => new RequestedOrderQueryParameter(property: 'flat.value'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[part.value]' => new RequestedOrderQueryParameter(property: 'part.value'),
                'order[sp]' => new RequestedOrderQueryParameter(property: 'sp'),
                'order[stratigraphicUnit.codeView.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.codeView.code'),
                'order[stratigraphicUnit.site.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.site.code'),
                'order[taxonomy.flat.class]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.class'),
                'order[taxonomy.flat.family]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.family'),
                'order[taxonomy.flat.genus]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.genus'),
                'order[taxonomy.flat.species]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.species'),
                'order[type]' => new RequestedOrderQueryParameter(property: 'type'),
            ],
        ),
        new ExportFeatureCollection(
            uriTemplate: '/features/export/botany/charcoals',
            typeName: 'mgr:botany_charcoals',
            parameters: [
                // ------ analyses subresource (prefix: `analyses.analysis`)
                'analyses.analysis.createdBy.email' => new ExactStringQueryParameter(property: 'analyses.analysis.createdBy.email'),
                'analyses.analysis.createdBy.email[]' => new ArrayQueryParameter(property: 'analyses.analysis.createdBy.email'),
                'analyses.analysis.identifier' => new PartialStringQueryParameter(property: 'analyses.analysis.identifier'),
                'analyses.analysis.identifier[]' => new ArrayQueryParameter(property: 'analyses.analysis.identifier'),
                'analyses.analysis.laboratory' => new PartialStringQueryParameter(property: 'analyses.analysis.laboratory'),
                'analyses.analysis.laboratory[]' => new ArrayQueryParameter(property: 'analyses.analysis.laboratory'),
                'analyses.analysis.responsible' => new PartialStringQueryParameter(property: 'analyses.analysis.responsible'),
                'analyses.analysis.responsible[]' => new ArrayQueryParameter(property: 'analyses.analysis.responsible'),
                'analyses.analysis.status' => new IntegerExactQueryParameter(property: 'analyses.analysis.status', smallInteger: true),
                'analyses.analysis.status[]' => new ArrayQueryParameter(property: 'analyses.analysis.status', itemsSchema: ['type' => 'integer']),
                'analyses.analysis.summary' => new UnaccentedQueryParameter(property: 'analyses.analysis.summary'),
                'analyses.analysis.type' => new IriQueryParameter(property: 'analyses.analysis.type', targetClass: AnalysisType::class),
                'analyses.analysis.type[]' => new ArrayQueryParameter(property: 'analyses.analysis.type'),
                'analyses.analysis.type.code' => new ExactStringQueryParameter(property: 'analyses.analysis.type.code'),
                'analyses.analysis.type.code[]' => new ArrayQueryParameter(property: 'analyses.analysis.type.code'),
                'analyses.analysis.type.group' => new ExactStringQueryParameter(property: 'analyses.analysis.type.group'),
                'analyses.analysis.type.group[]' => new ArrayQueryParameter(property: 'analyses.analysis.type.group'),
                'analyses.analysis.year' => new IntegerRangeQueryParameter(property: 'analyses.analysis.year', smallInteger: true),
                'analyses.analysis.year[]' => new ArrayQueryParameter(property: 'analyses.analysis.year', itemsSchema: ['type' => 'integer']),
                'exists[analyses.analysis.laboratory]' => new ExistsQueryParameter(property: 'analyses.analysis.laboratory'),
                'exists[analyses.analysis.responsible]' => new ExistsQueryParameter(property: 'analyses.analysis.responsible'),
                'exists[analyses.analysis.summary]' => new ExistsQueryParameter(property: 'analyses.analysis.summary'),
                // ------
                // ------ stratigraphicUnit subresource (prefix: `stratigraphicUnit`)
                'exists[stratigraphicUnit.chronologyLower]' => new ExistsQueryParameter(property: 'stratigraphicUnit.chronologyLower'),
                'exists[stratigraphicUnit.chronologyUpper]' => new ExistsQueryParameter(property: 'stratigraphicUnit.chronologyUpper'),
                'exists[stratigraphicUnit.description]' => new ExistsQueryParameter(property: 'stratigraphicUnit.description'),
                'exists[stratigraphicUnit.interpretation]' => new ExistsQueryParameter(property: 'stratigraphicUnit.interpretation'),
                'stratigraphicUnit.area' => new ExactStringQueryParameter(property: 'stratigraphicUnit.area'),
                'stratigraphicUnit.area[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.area'),
                'stratigraphicUnit.building' => new ExactStringQueryParameter(property: 'stratigraphicUnit.building'),
                'stratigraphicUnit.building[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.building'),
                'stratigraphicUnit.chronologyLower' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyLower', smallInteger: true),
                'stratigraphicUnit.chronologyLower[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.chronologyLower', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.chronologyUpper' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyUpper', smallInteger: true),
                'stratigraphicUnit.chronologyUpper[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.chronologyUpper', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.description' => new UnaccentedQueryParameter(property: 'stratigraphicUnit.description'),
                'stratigraphicUnit.interpretation' => new UnaccentedQueryParameter(property: 'stratigraphicUnit.interpretation'),
                'stratigraphicUnit.number' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.number'),
                'stratigraphicUnit.number[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.number', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.site' => new IriQueryParameter(property: 'stratigraphicUnit.site', targetClass: ArchaeologicalSite::class),
                'stratigraphicUnit.site[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.site'),
                'stratigraphicUnit.year' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.year'),
                'stratigraphicUnit.year[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.year', itemsSchema: ['type' => 'integer']),
                // ------
                'analyses.summary' => new PartialStringQueryParameter(property: 'analyses.summary'),
                'analyses.summary[]' => new ArrayQueryParameter(property: 'analyses.summary'),
                'cf' => new BooleanQueryParameter(property: 'cf'),
                'exists[analyses]' => new ExistsQueryParameter(property: 'analyses'),
                'exists[analyses.summary]' => new ExistsQueryParameter(property: 'analyses.summary'),
                'exists[notes]' => new ExistsQueryParameter(property: 'notes'),
                'exists[part]' => new ExistsQueryParameter(property: 'part'),
                'exists[taxonomy.flat.class]' => new ExistsQueryParameter(property: 'taxonomy.flat.class'),
                'exists[taxonomy.flat.genus]' => new ExistsQueryParameter(property: 'taxonomy.flat.genus'),
                'exists[taxonomy.flat.species]' => new ExistsQueryParameter(property: 'taxonomy.flat.species'),
                'granted' => new GrantedParentStratigraphicUnitQueryParameter(resourceLabel: 'charcoals'),
                'notes' => new PartialStringQueryParameter(property: 'notes'),
                'notes[]' => new ArrayQueryParameter(property: 'notes'),
                'part' => new IriQueryParameter(property: 'part', targetClass: ElementPart::class),
                'part[]' => new ArrayQueryParameter(property: 'part'),
                'search' => new SearchSiteAndIdQueryParameter(),
                'sp' => new BooleanQueryParameter(property: 'sp'),
                'taxonomy' => new IriQueryParameter(property: 'taxonomy', targetClass: Taxonomy::class),
                'taxonomy[]' => new ArrayQueryParameter(property: 'taxonomy'),
                'taxonomy.flat.classId' => new IntegerExactQueryParameter(property: 'taxonomy.flat.classId'),
                'taxonomy.flat.classId[]' => new ArrayQueryParameter(property: 'taxonomy.flat.classId', itemsSchema: ['type' => 'integer']),
                'taxonomy.flat.familyId' => new IntegerExactQueryParameter(property: 'taxonomy.flat.familyId'),
                'taxonomy.flat.familyId[]' => new ArrayQueryParameter(property: 'taxonomy.flat.familyId', itemsSchema: ['type' => 'integer']),
                'taxonomy.flat.genusId' => new IntegerExactQueryParameter(property: 'taxonomy.flat.genusId'),
                'taxonomy.flat.genusId[]' => new ArrayQueryParameter(property: 'taxonomy.flat.genusId', itemsSchema: ['type' => 'integer']),
                'type' => new BooleanQueryParameter(property: 'type'),
                'order[cf]' => new RequestedOrderQueryParameter(property: 'cf'),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[flat.value]' => new RequestedOrderQueryParameter(property: 'flat.value'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[part.value]' => new RequestedOrderQueryParameter(property: 'part.value'),
                'order[sp]' => new RequestedOrderQueryParameter(property: 'sp'),
                'order[stratigraphicUnit.codeView.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.codeView.code'),
                'order[stratigraphicUnit.site.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.site.code'),
                'order[taxonomy.flat.class]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.class'),
                'order[taxonomy.flat.family]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.family'),
                'order[taxonomy.flat.genus]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.genus'),
                'order[taxonomy.flat.species]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.species'),
                'order[type]' => new RequestedOrderQueryParameter(property: 'type'),
            ],
        ),
    ],
    normalizationContext: ['groups' => ['botany_charcoal:acl:read']],
    denormalizationContext: ['groups' => ['botany_charcoal:create']],
    order: ['id' => 'DESC'],
)]
class Charcoal
{
    #[ORM\OneToOne(
        targetEntity: BotanyCharcoalCodeView::class,
        mappedBy: 'charcoal',
    )]
    private ?BotanyCharcoalCodeView $codeView = null;

    #[ORM\OneToOne(targetEntity: BotanyCharcoalView::class, mappedBy: 'charcoal', fetch: 'LAZY')]
    #[Groups([
        'botany_charcoal:acl:read',
        'botany_charcoal:export',
    ])]
    #[ApiProperty(required: true)]
    private BotanyCharcoalView $flat;

    #[ORM\Id,
        ORM\GeneratedValue(strategy: 'SEQUENCE'),
        ORM\Column(type: 'bigint')]
    #[SequenceGenerator(sequenceName: 'botany_item_id_seq')]
    #[Groups([
        'botany_charcoal:acl:read',
    ])]
    #[ApiProperty(required: true)]
    private int $id;

    #[ORM\ManyToOne(targetEntity: StratigraphicUnit::class, inversedBy: 'botanyCharcoals')]
    #[ORM\JoinColumn(name: 'stratigraphic_unit_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    #[Groups([
        'botany_charcoal:acl:read',
        'botany_charcoal:create',
        'botany_charcoal:export',
    ])]
    #[Assert\NotBlank(groups: [
        'validation:botany_charcoal:create',
    ])]
    #[ApiProperty(required: true)]
    private StratigraphicUnit $stratigraphicUnit;

    /** @var Collection<AnalysisBotanyCharcoal> */
    #[ORM\OneToMany(
        targetEntity: AnalysisBotanyCharcoal::class,
        mappedBy: 'subject',
        cascade: ['persist', 'remove'],
        orphanRemoval: true,
    )]
    private Collection $analyses;

    #[ORM\ManyToOne(targetEntity: Taxonomy::class)]
    #[ORM\JoinColumn(name: 'voc_taxonomy_id', referencedColumnName: 'id', nullable: true, onDelete: 'RESTRICT')]
    #[Groups([
        'botany_charcoal:acl:read',
        'botany_charcoal:create',
        'botany_charcoal:export',
    ])]
    #[Assert\NotBlank(groups: [
        'validation:botany_charcoal:create',
    ])]
    #[ApiProperty(required: true)]
    private Taxonomy $taxonomy;

    #[ORM\ManyToOne(targetEntity: ElementPart::class)]
    #[ORM\JoinColumn(name: 'voc_element_part_id', referencedColumnName: 'id', nullable: true, onDelete: 'RESTRICT')]
    #[Groups([
        'botany_charcoal:acl:read',
        'botany_charcoal:create',
        'botany_charcoal:export',
    ])]
    private ?ElementPart $part = null;

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    #[Groups([
        'botany_charcoal:acl:read',
        'botany_charcoal:create',
        'botany_charcoal:export',
    ])]
    private bool $cf = false;

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    #[Groups([
        'botany_charcoal:acl:read',
        'botany_charcoal:create',
        'botany_charcoal:export',
    ])]
    private bool $sp = false;

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    #[Groups([
        'botany_charcoal:acl:read',
        'botany_charcoal:create',
        'botany_charcoal:export',
    ])]
    private bool $type = false;

    #[ORM\Column(type: 'string', nullable: true)]
    #[Groups([
        'botany_charcoal:acl:read',
        'botany_charcoal:create',
        'botany_charcoal:export',
    ])]
    private ?string $notes = null;

    public function __construct()
    {
        $this->analyses = new ArrayCollection();
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getStratigraphicUnit(): StratigraphicUnit
    {
        return $this->stratigraphicUnit;
    }

    public function setStratigraphicUnit(StratigraphicUnit $stratigraphicUnit): Charcoal
    {
        $this->stratigraphicUnit = $stratigraphicUnit;

        return $this;
    }

    #[Groups([
        'botany_charcoal:acl:read',
        'botany_charcoal_analysis:acl:read',
    ])]
    public function getCode(): string
    {
        return $this->codeView->getCode();
    }

    public function getTaxonomy(): Taxonomy
    {
        return $this->taxonomy;
    }

    public function setTaxonomy(Taxonomy $taxonomy): Charcoal
    {
        $this->taxonomy = $taxonomy;

        return $this;
    }

    public function getPart(): ?ElementPart
    {
        return $this->part;
    }

    public function setPart(?ElementPart $part): Charcoal
    {
        $this->part = $part;

        return $this;
    }

    public function isCf(): bool
    {
        return $this->cf;
    }

    public function setCf(bool $cf): Charcoal
    {
        $this->cf = $cf;

        return $this;
    }

    public function isSp(): bool
    {
        return $this->sp;
    }

    public function setSp(bool $sp): Charcoal
    {
        $this->sp = $sp;

        return $this;
    }

    public function isType(): bool
    {
        return $this->type;
    }

    public function setType(bool $type): Charcoal
    {
        $this->type = $type;

        return $this;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function setNotes(?string $notes): Charcoal
    {
        $this->notes = $notes ?? null;

        return $this;
    }

    public function getFlat(): BotanyCharcoalView
    {
        return $this->flat;
    }

    public function getAnalyses(): Collection
    {
        return $this->analyses;
    }

    public function setAnalyses(Collection $analyses): Charcoal
    {
        $this->analyses = $analyses;

        return $this;
    }
}
