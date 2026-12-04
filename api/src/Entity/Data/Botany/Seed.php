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
use App\Entity\Data\Join\Analysis\AnalysisBotanySeed;
use App\Entity\Data\StratigraphicUnit;
use App\Entity\Data\View\BotanySeedView;
use App\Entity\Data\View\Code\BotanySeedCodeView;
use App\Entity\Vocabulary\Analysis\Type as AnalysisType;
use App\Entity\Vocabulary\Botany\Element as VocabularyElement;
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

#[ORM\Entity(repositoryClass: \App\Repository\Botany\SeedRepository::class)]
#[ORM\Table(
    name: 'botany_seeds',
)]
#[AppAssert\NotReferenced(self::class, message: 'Cannot delete the seed because it is referenced by: {{ classes }}.', groups: ['validation:botany_seed:delete'])]
#[ApiResource(
    shortName: 'BotanySeed',
    operations: [
        new Get(
            uriTemplate: '/data/botany/seeds/{id}',
        ),
        new GetCollection(
            uriTemplate: '/data/botany/seeds',
            formats: ['jsonld' => 'application/ld+json', 'csv' => 'text/csv'],
            parameters: [
                // ------ analysis subresource (prefix: `analyses.analysis`)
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
                'element' => new IriQueryParameter(property: 'element', targetClass: VocabularyElement::class),
                'element[]' => new ArrayQueryParameter(property: 'element'),
                'exists[analyses]' => new ExistsQueryParameter(property: 'analyses'),
                'exists[analyses.summary]' => new ExistsQueryParameter(property: 'analyses.summary'),
                'exists[element]' => new ExistsQueryParameter(property: 'element'),
                'exists[notes]' => new ExistsQueryParameter(property: 'notes'),
                'exists[part]' => new ExistsQueryParameter(property: 'part'),
                'exists[taxonomy.flat.class]' => new ExistsQueryParameter(property: 'taxonomy.flat.class'),
                'exists[taxonomy.flat.genus]' => new ExistsQueryParameter(property: 'taxonomy.flat.genus'),
                'exists[taxonomy.flat.species]' => new ExistsQueryParameter(property: 'taxonomy.flat.species'),
                'granted' => new GrantedParentStratigraphicUnitQueryParameter(resourceLabel: 'seeds'),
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
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[stratigraphicUnit.site.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.site.code'),
                'order[stratigraphicUnit.codeView.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.codeView.code'),
                'order[taxonomy.value]' => new RequestedOrderQueryParameter(property: 'taxonomy.value'),
                'order[cf]' => new RequestedOrderQueryParameter(property: 'cf'),
                'order[sp]' => new RequestedOrderQueryParameter(property: 'sp'),
                'order[type]' => new RequestedOrderQueryParameter(property: 'type'),
                'order[flat.value]' => new RequestedOrderQueryParameter(property: 'flat.value'),
                'order[part.value]' => new RequestedOrderQueryParameter(property: 'part.value'),
                'order[taxonomy.flat.species]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.species'),
                'order[taxonomy.flat.genus]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.genus'),
                'order[taxonomy.flat.family]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.family'),
                'order[taxonomy.flat.class]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.class'),
                'order[element.value]' => new RequestedOrderQueryParameter(property: 'element.value'),
            ],
        ),
        new GetCollection(
            uriTemplate: '/data/stratigraphic_units/{parentId}/botany/seeds',
            formats: ['jsonld' => 'application/ld+json', 'csv' => 'text/csv'],
            uriVariables: [
                'parentId' => new Link(
                    toProperty: 'stratigraphicUnit',
                    fromClass: StratigraphicUnit::class,
                ),
            ],
            parameters: [
                // ------ analysis subresource (prefix: `analyses.analysis`)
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
                'element' => new IriQueryParameter(property: 'element', targetClass: VocabularyElement::class),
                'element[]' => new ArrayQueryParameter(property: 'element'),
                'exists[analyses]' => new ExistsQueryParameter(property: 'analyses'),
                'exists[analyses.summary]' => new ExistsQueryParameter(property: 'analyses.summary'),
                'exists[element]' => new ExistsQueryParameter(property: 'element'),
                'exists[notes]' => new ExistsQueryParameter(property: 'notes'),
                'exists[part]' => new ExistsQueryParameter(property: 'part'),
                'exists[taxonomy.flat.class]' => new ExistsQueryParameter(property: 'taxonomy.flat.class'),
                'exists[taxonomy.flat.genus]' => new ExistsQueryParameter(property: 'taxonomy.flat.genus'),
                'exists[taxonomy.flat.species]' => new ExistsQueryParameter(property: 'taxonomy.flat.species'),
                'granted' => new GrantedParentStratigraphicUnitQueryParameter(resourceLabel: 'seeds'),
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
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[stratigraphicUnit.site.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.site.code'),
                'order[stratigraphicUnit.codeView.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.codeView.code'),
                'order[taxonomy.value]' => new RequestedOrderQueryParameter(property: 'taxonomy.value'),
                'order[cf]' => new RequestedOrderQueryParameter(property: 'cf'),
                'order[sp]' => new RequestedOrderQueryParameter(property: 'sp'),
                'order[type]' => new RequestedOrderQueryParameter(property: 'type'),
                'order[flat.value]' => new RequestedOrderQueryParameter(property: 'flat.value'),
                'order[part.value]' => new RequestedOrderQueryParameter(property: 'part.value'),
                'order[taxonomy.flat.species]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.species'),
                'order[taxonomy.flat.genus]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.genus'),
                'order[taxonomy.flat.family]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.family'),
                'order[taxonomy.flat.class]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.class'),
                'order[element.value]' => new RequestedOrderQueryParameter(property: 'element.value'),
            ],
        ),
        new GetCollection(
            uriTemplate: '/data/archaeological_sites/{parentId}/botany/seeds',
            formats: ['jsonld' => 'application/ld+json', 'csv' => 'text/csv'],
            uriVariables: [
                'parentId' => new Link(
                    fromClass: ArchaeologicalSite::class,
                ),
            ],
            provider: SiteChildCollectionProvider::class,
            parameters: [
                // ------ analysis subresource (prefix: `analyses.analysis`)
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
                'element' => new IriQueryParameter(property: 'element', targetClass: VocabularyElement::class),
                'element[]' => new ArrayQueryParameter(property: 'element'),
                'exists[analyses]' => new ExistsQueryParameter(property: 'analyses'),
                'exists[analyses.summary]' => new ExistsQueryParameter(property: 'analyses.summary'),
                'exists[element]' => new ExistsQueryParameter(property: 'element'),
                'exists[notes]' => new ExistsQueryParameter(property: 'notes'),
                'exists[part]' => new ExistsQueryParameter(property: 'part'),
                'exists[taxonomy.flat.class]' => new ExistsQueryParameter(property: 'taxonomy.flat.class'),
                'exists[taxonomy.flat.genus]' => new ExistsQueryParameter(property: 'taxonomy.flat.genus'),
                'exists[taxonomy.flat.species]' => new ExistsQueryParameter(property: 'taxonomy.flat.species'),
                'granted' => new GrantedParentStratigraphicUnitQueryParameter(resourceLabel: 'seeds'),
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
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[stratigraphicUnit.site.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.site.code'),
                'order[stratigraphicUnit.codeView.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.codeView.code'),
                'order[taxonomy.value]' => new RequestedOrderQueryParameter(property: 'taxonomy.value'),
                'order[cf]' => new RequestedOrderQueryParameter(property: 'cf'),
                'order[sp]' => new RequestedOrderQueryParameter(property: 'sp'),
                'order[type]' => new RequestedOrderQueryParameter(property: 'type'),
                'order[flat.value]' => new RequestedOrderQueryParameter(property: 'flat.value'),
                'order[part.value]' => new RequestedOrderQueryParameter(property: 'part.value'),
                'order[taxonomy.flat.species]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.species'),
                'order[taxonomy.flat.genus]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.genus'),
                'order[taxonomy.flat.family]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.family'),
                'order[taxonomy.flat.class]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.class'),
                'order[element.value]' => new RequestedOrderQueryParameter(property: 'element.value'),
            ],
        ),
        new Post(
            uriTemplate: '/data/botany/seeds',
            securityPostDenormalize: 'is_granted("create", object)',
            validationContext: ['groups' => ['validation:botany_seed:create']],
        ),
        new Patch(
            uriTemplate: '/data/botany/seeds/{id}',
            security: 'is_granted("update", object)',
            validationContext: ['groups' => ['validation:botany_seed:create']],
        ),
        new Delete(
            uriTemplate: '/data/botany/seeds/{id}',
            security: 'is_granted("delete", object)',
            validationContext: ['groups' => ['validation:botany_seed:delete']],
            validate: true,
        ),
        new GetAggregatedFeatureCollection(
            uriTemplate: '/features/botany/seeds.{_format}',
            typeName: 'mgr:archaeological_sites',
            parentAccessor: 'stratigraphicUnit.site',
            entityTypeName: 'mgr:botany_seeds',
            propertyNames: ['id', 'code', 'name'],
            parameters: [
                // ------ analysis subresource (prefix: `analyses.analysis`)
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
                'element' => new IriQueryParameter(property: 'element', targetClass: VocabularyElement::class),
                'element[]' => new ArrayQueryParameter(property: 'element'),
                'exists[analyses]' => new ExistsQueryParameter(property: 'analyses'),
                'exists[analyses.summary]' => new ExistsQueryParameter(property: 'analyses.summary'),
                'exists[element]' => new ExistsQueryParameter(property: 'element'),
                'exists[notes]' => new ExistsQueryParameter(property: 'notes'),
                'exists[part]' => new ExistsQueryParameter(property: 'part'),
                'exists[taxonomy.flat.class]' => new ExistsQueryParameter(property: 'taxonomy.flat.class'),
                'exists[taxonomy.flat.genus]' => new ExistsQueryParameter(property: 'taxonomy.flat.genus'),
                'exists[taxonomy.flat.species]' => new ExistsQueryParameter(property: 'taxonomy.flat.species'),
                'granted' => new GrantedParentStratigraphicUnitQueryParameter(resourceLabel: 'seeds'),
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
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[stratigraphicUnit.site.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.site.code'),
                'order[stratigraphicUnit.codeView.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.codeView.code'),
                'order[taxonomy.value]' => new RequestedOrderQueryParameter(property: 'taxonomy.value'),
                'order[cf]' => new RequestedOrderQueryParameter(property: 'cf'),
                'order[sp]' => new RequestedOrderQueryParameter(property: 'sp'),
                'order[type]' => new RequestedOrderQueryParameter(property: 'type'),
                'order[flat.value]' => new RequestedOrderQueryParameter(property: 'flat.value'),
                'order[part.value]' => new RequestedOrderQueryParameter(property: 'part.value'),
                'order[taxonomy.flat.species]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.species'),
                'order[taxonomy.flat.genus]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.genus'),
                'order[taxonomy.flat.family]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.family'),
                'order[taxonomy.flat.class]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.class'),
                'order[element.value]' => new RequestedOrderQueryParameter(property: 'element.value'),
            ],
        ),
        new Get(
            uriTemplate: '/features/number_matched/botany/seeds',
            defaults: ['typeName' => 'mgr:archaeological_sites', 'parentAccessor' => 'stratigraphicUnit.site'],
            normalizationContext: ['groups' => ['wfs_number_matched:read']],
            output: WfsGetFeatureCollectionNumberMatched::class,
            provider: GeoserverAggregatedNumberMatchedProvider::class,
            parameters: [
                // ------ analysis subresource (prefix: `analyses.analysis`)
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
                'element' => new IriQueryParameter(property: 'element', targetClass: VocabularyElement::class),
                'element[]' => new ArrayQueryParameter(property: 'element'),
                'exists[analyses]' => new ExistsQueryParameter(property: 'analyses'),
                'exists[analyses.summary]' => new ExistsQueryParameter(property: 'analyses.summary'),
                'exists[element]' => new ExistsQueryParameter(property: 'element'),
                'exists[notes]' => new ExistsQueryParameter(property: 'notes'),
                'exists[part]' => new ExistsQueryParameter(property: 'part'),
                'exists[taxonomy.flat.class]' => new ExistsQueryParameter(property: 'taxonomy.flat.class'),
                'exists[taxonomy.flat.genus]' => new ExistsQueryParameter(property: 'taxonomy.flat.genus'),
                'exists[taxonomy.flat.species]' => new ExistsQueryParameter(property: 'taxonomy.flat.species'),
                'granted' => new GrantedParentStratigraphicUnitQueryParameter(resourceLabel: 'seeds'),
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
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[stratigraphicUnit.site.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.site.code'),
                'order[stratigraphicUnit.codeView.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.codeView.code'),
                'order[taxonomy.value]' => new RequestedOrderQueryParameter(property: 'taxonomy.value'),
                'order[cf]' => new RequestedOrderQueryParameter(property: 'cf'),
                'order[sp]' => new RequestedOrderQueryParameter(property: 'sp'),
                'order[type]' => new RequestedOrderQueryParameter(property: 'type'),
                'order[flat.value]' => new RequestedOrderQueryParameter(property: 'flat.value'),
                'order[part.value]' => new RequestedOrderQueryParameter(property: 'part.value'),
                'order[taxonomy.flat.species]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.species'),
                'order[taxonomy.flat.genus]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.genus'),
                'order[taxonomy.flat.family]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.family'),
                'order[taxonomy.flat.class]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.class'),
                'order[element.value]' => new RequestedOrderQueryParameter(property: 'element.value'),
            ],
        ),
        new Get(
            uriTemplate: '/features/extent_matched/botany/seeds',
            defaults: ['typeName' => 'mgr:archaeological_sites', 'parentAccessor' => 'stratigraphicUnit.site'],
            normalizationContext: ['groups' => ['wfs_extent_matched:read']],
            output: WfsGetFeatureCollectionExtentMatched::class,
            provider: GeoserverAggregatedExtentMatchedProvider::class,
            parameters: [
                // ------ analysis subresource (prefix: `analyses.analysis`)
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
                'element' => new IriQueryParameter(property: 'element', targetClass: VocabularyElement::class),
                'element[]' => new ArrayQueryParameter(property: 'element'),
                'exists[analyses]' => new ExistsQueryParameter(property: 'analyses'),
                'exists[analyses.summary]' => new ExistsQueryParameter(property: 'analyses.summary'),
                'exists[element]' => new ExistsQueryParameter(property: 'element'),
                'exists[notes]' => new ExistsQueryParameter(property: 'notes'),
                'exists[part]' => new ExistsQueryParameter(property: 'part'),
                'exists[taxonomy.flat.class]' => new ExistsQueryParameter(property: 'taxonomy.flat.class'),
                'exists[taxonomy.flat.genus]' => new ExistsQueryParameter(property: 'taxonomy.flat.genus'),
                'exists[taxonomy.flat.species]' => new ExistsQueryParameter(property: 'taxonomy.flat.species'),
                'granted' => new GrantedParentStratigraphicUnitQueryParameter(resourceLabel: 'seeds'),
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
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[stratigraphicUnit.site.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.site.code'),
                'order[stratigraphicUnit.codeView.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.codeView.code'),
                'order[taxonomy.value]' => new RequestedOrderQueryParameter(property: 'taxonomy.value'),
                'order[cf]' => new RequestedOrderQueryParameter(property: 'cf'),
                'order[sp]' => new RequestedOrderQueryParameter(property: 'sp'),
                'order[type]' => new RequestedOrderQueryParameter(property: 'type'),
                'order[flat.value]' => new RequestedOrderQueryParameter(property: 'flat.value'),
                'order[part.value]' => new RequestedOrderQueryParameter(property: 'part.value'),
                'order[taxonomy.flat.species]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.species'),
                'order[taxonomy.flat.genus]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.genus'),
                'order[taxonomy.flat.family]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.family'),
                'order[taxonomy.flat.class]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.class'),
                'order[element.value]' => new RequestedOrderQueryParameter(property: 'element.value'),
            ],
        ),
        new ExportFeatureCollection(
            uriTemplate: '/features/export/botany/seeds',
            typeName: 'mgr:botany_seeds',
            parameters: [
                // ------ analysis subresource (prefix: `analyses.analysis`)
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
                'element' => new IriQueryParameter(property: 'element', targetClass: VocabularyElement::class),
                'element[]' => new ArrayQueryParameter(property: 'element'),
                'exists[analyses]' => new ExistsQueryParameter(property: 'analyses'),
                'exists[analyses.summary]' => new ExistsQueryParameter(property: 'analyses.summary'),
                'exists[element]' => new ExistsQueryParameter(property: 'element'),
                'exists[notes]' => new ExistsQueryParameter(property: 'notes'),
                'exists[part]' => new ExistsQueryParameter(property: 'part'),
                'exists[taxonomy.flat.class]' => new ExistsQueryParameter(property: 'taxonomy.flat.class'),
                'exists[taxonomy.flat.genus]' => new ExistsQueryParameter(property: 'taxonomy.flat.genus'),
                'exists[taxonomy.flat.species]' => new ExistsQueryParameter(property: 'taxonomy.flat.species'),
                'granted' => new GrantedParentStratigraphicUnitQueryParameter(resourceLabel: 'seeds'),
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
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[stratigraphicUnit.site.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.site.code'),
                'order[stratigraphicUnit.codeView.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.codeView.code'),
                'order[taxonomy.value]' => new RequestedOrderQueryParameter(property: 'taxonomy.value'),
                'order[cf]' => new RequestedOrderQueryParameter(property: 'cf'),
                'order[sp]' => new RequestedOrderQueryParameter(property: 'sp'),
                'order[type]' => new RequestedOrderQueryParameter(property: 'type'),
                'order[flat.value]' => new RequestedOrderQueryParameter(property: 'flat.value'),
                'order[part.value]' => new RequestedOrderQueryParameter(property: 'part.value'),
                'order[taxonomy.flat.species]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.species'),
                'order[taxonomy.flat.genus]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.genus'),
                'order[taxonomy.flat.family]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.family'),
                'order[taxonomy.flat.class]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.class'),
                'order[element.value]' => new RequestedOrderQueryParameter(property: 'element.value'),
            ],
        ),
    ],
    normalizationContext: ['groups' => ['botany_seed:acl:read']],
    denormalizationContext: ['groups' => ['botany_seed:create']],
    order: ['id' => 'DESC'],
)]
class Seed
{
    #[ORM\OneToOne(
        targetEntity: BotanySeedCodeView::class,
        mappedBy: 'seed',
    )]
    private ?BotanySeedCodeView $codeView = null;

    #[ORM\OneToOne(targetEntity: BotanySeedView::class, mappedBy: 'seed', fetch: 'LAZY')]
    #[Groups([
        'botany_seed:acl:read',
        'botany_seed:export',
    ])]
    #[ApiProperty(required: true)]
    private BotanySeedView $flat;

    #[ORM\Id,
        ORM\GeneratedValue(strategy: 'SEQUENCE'),
        ORM\Column(type: 'bigint')]
    #[SequenceGenerator(sequenceName: 'botany_item_id_seq')]
    #[Groups([
        'botany_seed:acl:read',
    ])]
    #[ApiProperty(required: true)]
    private int $id;

    #[ORM\ManyToOne(targetEntity: StratigraphicUnit::class, inversedBy: 'botanySeeds')]
    #[ORM\JoinColumn(name: 'stratigraphic_unit_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    #[Groups([
        'botany_seed:acl:read',
        'botany_seed:create',
        'botany_seed:export',
    ])]
    #[Assert\NotBlank(groups: [
        'validation:botany_seed:create',
    ])]
    #[ApiProperty(required: true)]
    private StratigraphicUnit $stratigraphicUnit;

    /** @var Collection<AnalysisBotanySeed> */
    #[ORM\OneToMany(
        targetEntity: AnalysisBotanySeed::class,
        mappedBy: 'subject',
        cascade: ['persist', 'remove'],
        orphanRemoval: true,
    )]
    private Collection $analyses;

    #[ORM\ManyToOne(targetEntity: Taxonomy::class)]
    #[ORM\JoinColumn(name: 'voc_taxonomy_id', referencedColumnName: 'id', nullable: true, onDelete: 'RESTRICT')]
    #[Groups([
        'botany_seed:acl:read',
        'botany_seed:create',
        'botany_seed:export',
    ])]
    #[Assert\NotBlank(groups: [
        'validation:botany_seed:create',
    ])]
    #[ApiProperty(required: true)]
    private Taxonomy $taxonomy;

    #[ORM\ManyToOne(targetEntity: VocabularyElement::class)]
    #[ORM\JoinColumn(name: 'voc_element_id', referencedColumnName: 'id', nullable: true, onDelete: 'RESTRICT')]
    #[Groups([
        'botany_seed:acl:read',
        'botany_seed:create',
        'botany_seed:export',
    ])]
    private ?VocabularyElement $element;

    #[ORM\ManyToOne(targetEntity: ElementPart::class)]
    #[ORM\JoinColumn(name: 'voc_element_part_id', referencedColumnName: 'id', nullable: true, onDelete: 'RESTRICT')]
    #[Groups([
        'botany_seed:acl:read',
        'botany_seed:create',
        'botany_seed:export',
    ])]
    private ?ElementPart $part = null;

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    #[Groups([
        'botany_seed:acl:read',
        'botany_seed:create',
        'botany_seed:export',
    ])]
    private bool $cf = false;

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    #[Groups([
        'botany_seed:acl:read',
        'botany_seed:create',
        'botany_seed:export',
    ])]
    private bool $sp = false;

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    #[Groups([
        'botany_seed:acl:read',
        'botany_seed:create',
        'botany_seed:export',
    ])]
    private bool $type = false;

    #[ORM\Column(type: 'string', nullable: true)]
    #[Groups([
        'botany_seed:acl:read',
        'botany_seed:create',
        'botany_seed:export',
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

    public function setStratigraphicUnit(StratigraphicUnit $stratigraphicUnit): Seed
    {
        $this->stratigraphicUnit = $stratigraphicUnit;

        return $this;
    }

    #[Groups([
        'botany_seed:acl:read',
        'botany_seed_analysis:acl:read',
    ])]
    public function getCode(): string
    {
        return $this->codeView->getCode();
    }

    public function getTaxonomy(): Taxonomy
    {
        return $this->taxonomy;
    }

    public function setTaxonomy(Taxonomy $taxonomy): Seed
    {
        $this->taxonomy = $taxonomy;

        return $this;
    }

    public function getElement(): ?VocabularyElement
    {
        return $this->element;
    }

    public function setElement(?VocabularyElement $element): Seed
    {
        $this->element = $element;

        return $this;
    }

    public function getPart(): ?ElementPart
    {
        return $this->part;
    }

    public function setPart(?ElementPart $part): Seed
    {
        $this->part = $part;

        return $this;
    }

    public function isCf(): bool
    {
        return $this->cf;
    }

    public function setCf(bool $cf): Seed
    {
        $this->cf = $cf;

        return $this;
    }

    public function isSp(): bool
    {
        return $this->sp;
    }

    public function setSp(bool $sp): Seed
    {
        $this->sp = $sp;

        return $this;
    }

    public function isType(): bool
    {
        return $this->type;
    }

    public function setType(bool $type): Seed
    {
        $this->type = $type;

        return $this;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function setNotes(?string $notes): Seed
    {
        $this->notes = $notes ?? null;

        return $this;
    }

    public function getFlat(): BotanySeedView
    {
        return $this->flat;
    }

    public function getAnalyses(): Collection
    {
        return $this->analyses;
    }

    public function setAnalyses(Collection $analyses): Seed
    {
        $this->analyses = $analyses;

        return $this;
    }
}
