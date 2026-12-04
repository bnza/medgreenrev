<?php

namespace App\Entity\Data\Zoo;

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
use App\Entity\Data\Join\Analysis\AnalysisZooBone;
use App\Entity\Data\StratigraphicUnit;
use App\Entity\Data\View\Code\ZooBoneCodeView;
use App\Entity\Vocabulary\Analysis\Type as AnalysisType;
use App\Entity\Vocabulary\Zoo\Bone as VocabularyBone;
use App\Entity\Vocabulary\Zoo\BoneEndPreserved;
use App\Entity\Vocabulary\Zoo\BonePart;
use App\Entity\Vocabulary\Zoo\BoneSide;
use App\Entity\Vocabulary\Zoo\Taxonomy;
use App\Metadata\ExportFeatureCollection;
use App\Metadata\GetAggregatedFeatureCollection;
use App\Metadata\QueryParameter\ArrayQueryParameter;
use App\Metadata\QueryParameter\BoneEndsPreservedQueryParameter;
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

#[ORM\Entity(repositoryClass: \App\Repository\Zoo\BoneRepository::class)]
#[ORM\Table(
    name: 'zoo_bones',
)]
#[AppAssert\NotReferenced(self::class, message: 'Cannot delete the zoo bone because it is referenced by: {{ classes }}.', groups: ['validation:zoo_bone:delete'])]
#[ApiResource(
    shortName: 'ZooBone',
    operations: [
        new Get(
            uriTemplate: '/data/zoo/bones/{id}',
        ),
        new GetCollection(
            uriTemplate: '/data/zoo/bones',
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
                'element' => new IriQueryParameter(property: 'element', targetClass: VocabularyBone::class),
                'element[]' => new ArrayQueryParameter(property: 'element'),
                'endsPreserved' => new BoneEndsPreservedQueryParameter(property: 'endsPreserved'),
                'endsPreserved[]' => new ArrayQueryParameter(property: 'endsPreserved', itemsSchema: ['oneOf' => [['type' => 'string'], ['type' => 'integer']]]),
                'exists[analyses]' => new ExistsQueryParameter(property: 'analyses'),
                'exists[analyses.summary]' => new ExistsQueryParameter(property: 'analyses.summary'),
                'exists[element]' => new ExistsQueryParameter(property: 'element'),
                'exists[notes]' => new ExistsQueryParameter(property: 'notes'),
                'exists[part]' => new ExistsQueryParameter(property: 'part'),
                'exists[taxonomy.family]' => new ExistsQueryParameter(property: 'taxonomy.family'),
                'granted' => new GrantedParentStratigraphicUnitQueryParameter(resourceLabel: 'zoo bones'),
                'notes' => new PartialStringQueryParameter(property: 'notes'),
                'notes[]' => new ArrayQueryParameter(property: 'notes'),
                'part' => new IriQueryParameter(property: 'part', targetClass: BonePart::class),
                'part[]' => new ArrayQueryParameter(property: 'part'),
                'search' => new SearchSiteAndIdQueryParameter(),
                'side' => new IriQueryParameter(property: 'side', targetClass: BoneSide::class),
                'side[]' => new ArrayQueryParameter(property: 'side'),
                'taxonomy' => new IriQueryParameter(property: 'taxonomy', targetClass: Taxonomy::class),
                'taxonomy[]' => new ArrayQueryParameter(property: 'taxonomy'),
                'taxonomy.class' => new ExactStringQueryParameter(property: 'taxonomy.class'),
                'taxonomy.class[]' => new ArrayQueryParameter(property: 'taxonomy.class'),
                'taxonomy.code' => new ExactStringQueryParameter(property: 'taxonomy.code'),
                'taxonomy.code[]' => new ArrayQueryParameter(property: 'taxonomy.code'),
                'taxonomy.englishName' => new PartialStringQueryParameter(property: 'taxonomy.englishName'),
                'taxonomy.englishName[]' => new ArrayQueryParameter(property: 'taxonomy.englishName'),
                'taxonomy.family' => new ExactStringQueryParameter(property: 'taxonomy.family'),
                'taxonomy.family[]' => new ArrayQueryParameter(property: 'taxonomy.family'),
                'taxonomy.spanishName' => new UnaccentedQueryParameter(property: 'taxonomy.spanishName'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[part.value]' => new RequestedOrderQueryParameter(property: 'part.value'),
                'order[stratigraphicUnit.site.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.site.code'),
                'order[stratigraphicUnit.codeView.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.codeView.code'),
                'order[taxonomy.value]' => new RequestedOrderQueryParameter(property: 'taxonomy.value'),
                'order[taxonomy.englishName]' => new RequestedOrderQueryParameter(property: 'taxonomy.englishName'),
                'order[taxonomy.spanishName]' => new RequestedOrderQueryParameter(property: 'taxonomy.spanishName'),
                'order[taxonomy.family]' => new RequestedOrderQueryParameter(property: 'taxonomy.family'),
                'order[taxonomy.class]' => new RequestedOrderQueryParameter(property: 'taxonomy.class'),
                'order[element.value]' => new RequestedOrderQueryParameter(property: 'element.value'),
                'order[endsPreserved.code]' => new RequestedOrderQueryParameter(property: 'endsPreserved.code'),
                'order[side.code]' => new RequestedOrderQueryParameter(property: 'side.code'),
            ],
        ),
        new GetCollection(
            uriTemplate: '/data/stratigraphic_units/{parentId}/zoo/bones',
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
                'element' => new IriQueryParameter(property: 'element', targetClass: VocabularyBone::class),
                'element[]' => new ArrayQueryParameter(property: 'element'),
                'endsPreserved' => new BoneEndsPreservedQueryParameter(property: 'endsPreserved'),
                'endsPreserved[]' => new ArrayQueryParameter(property: 'endsPreserved', itemsSchema: ['oneOf' => [['type' => 'string'], ['type' => 'integer']]]),
                'exists[analyses]' => new ExistsQueryParameter(property: 'analyses'),
                'exists[analyses.summary]' => new ExistsQueryParameter(property: 'analyses.summary'),
                'exists[element]' => new ExistsQueryParameter(property: 'element'),
                'exists[notes]' => new ExistsQueryParameter(property: 'notes'),
                'exists[part]' => new ExistsQueryParameter(property: 'part'),
                'exists[taxonomy.family]' => new ExistsQueryParameter(property: 'taxonomy.family'),
                'granted' => new GrantedParentStratigraphicUnitQueryParameter(resourceLabel: 'zoo bones'),
                'notes' => new PartialStringQueryParameter(property: 'notes'),
                'notes[]' => new ArrayQueryParameter(property: 'notes'),
                'part' => new IriQueryParameter(property: 'part', targetClass: BonePart::class),
                'part[]' => new ArrayQueryParameter(property: 'part'),
                'search' => new SearchSiteAndIdQueryParameter(),
                'side' => new IriQueryParameter(property: 'side', targetClass: BoneSide::class),
                'side[]' => new ArrayQueryParameter(property: 'side'),
                'taxonomy' => new IriQueryParameter(property: 'taxonomy', targetClass: Taxonomy::class),
                'taxonomy[]' => new ArrayQueryParameter(property: 'taxonomy'),
                'taxonomy.class' => new ExactStringQueryParameter(property: 'taxonomy.class'),
                'taxonomy.class[]' => new ArrayQueryParameter(property: 'taxonomy.class'),
                'taxonomy.code' => new ExactStringQueryParameter(property: 'taxonomy.code'),
                'taxonomy.code[]' => new ArrayQueryParameter(property: 'taxonomy.code'),
                'taxonomy.englishName' => new PartialStringQueryParameter(property: 'taxonomy.englishName'),
                'taxonomy.englishName[]' => new ArrayQueryParameter(property: 'taxonomy.englishName'),
                'taxonomy.family' => new ExactStringQueryParameter(property: 'taxonomy.family'),
                'taxonomy.family[]' => new ArrayQueryParameter(property: 'taxonomy.family'),
                'taxonomy.spanishName' => new UnaccentedQueryParameter(property: 'taxonomy.spanishName'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[part.value]' => new RequestedOrderQueryParameter(property: 'part.value'),
                'order[stratigraphicUnit.site.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.site.code'),
                'order[stratigraphicUnit.codeView.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.codeView.code'),
                'order[taxonomy.value]' => new RequestedOrderQueryParameter(property: 'taxonomy.value'),
                'order[taxonomy.englishName]' => new RequestedOrderQueryParameter(property: 'taxonomy.englishName'),
                'order[taxonomy.spanishName]' => new RequestedOrderQueryParameter(property: 'taxonomy.spanishName'),
                'order[taxonomy.family]' => new RequestedOrderQueryParameter(property: 'taxonomy.family'),
                'order[taxonomy.class]' => new RequestedOrderQueryParameter(property: 'taxonomy.class'),
                'order[element.value]' => new RequestedOrderQueryParameter(property: 'element.value'),
                'order[endsPreserved.code]' => new RequestedOrderQueryParameter(property: 'endsPreserved.code'),
                'order[side.code]' => new RequestedOrderQueryParameter(property: 'side.code'),
            ],
        ),
        new GetCollection(
            uriTemplate: '/data/archaeological_sites/{parentId}/zoo/bones',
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
                'element' => new IriQueryParameter(property: 'element', targetClass: VocabularyBone::class),
                'element[]' => new ArrayQueryParameter(property: 'element'),
                'endsPreserved' => new BoneEndsPreservedQueryParameter(property: 'endsPreserved'),
                'endsPreserved[]' => new ArrayQueryParameter(property: 'endsPreserved', itemsSchema: ['oneOf' => [['type' => 'string'], ['type' => 'integer']]]),
                'exists[analyses]' => new ExistsQueryParameter(property: 'analyses'),
                'exists[analyses.summary]' => new ExistsQueryParameter(property: 'analyses.summary'),
                'exists[element]' => new ExistsQueryParameter(property: 'element'),
                'exists[notes]' => new ExistsQueryParameter(property: 'notes'),
                'exists[part]' => new ExistsQueryParameter(property: 'part'),
                'exists[taxonomy.family]' => new ExistsQueryParameter(property: 'taxonomy.family'),
                'granted' => new GrantedParentStratigraphicUnitQueryParameter(resourceLabel: 'zoo bones'),
                'notes' => new PartialStringQueryParameter(property: 'notes'),
                'notes[]' => new ArrayQueryParameter(property: 'notes'),
                'part' => new IriQueryParameter(property: 'part', targetClass: BonePart::class),
                'part[]' => new ArrayQueryParameter(property: 'part'),
                'search' => new SearchSiteAndIdQueryParameter(),
                'side' => new IriQueryParameter(property: 'side', targetClass: BoneSide::class),
                'side[]' => new ArrayQueryParameter(property: 'side'),
                'taxonomy' => new IriQueryParameter(property: 'taxonomy', targetClass: Taxonomy::class),
                'taxonomy[]' => new ArrayQueryParameter(property: 'taxonomy'),
                'taxonomy.class' => new ExactStringQueryParameter(property: 'taxonomy.class'),
                'taxonomy.class[]' => new ArrayQueryParameter(property: 'taxonomy.class'),
                'taxonomy.code' => new ExactStringQueryParameter(property: 'taxonomy.code'),
                'taxonomy.code[]' => new ArrayQueryParameter(property: 'taxonomy.code'),
                'taxonomy.englishName' => new PartialStringQueryParameter(property: 'taxonomy.englishName'),
                'taxonomy.englishName[]' => new ArrayQueryParameter(property: 'taxonomy.englishName'),
                'taxonomy.family' => new ExactStringQueryParameter(property: 'taxonomy.family'),
                'taxonomy.family[]' => new ArrayQueryParameter(property: 'taxonomy.family'),
                'taxonomy.spanishName' => new UnaccentedQueryParameter(property: 'taxonomy.spanishName'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[part.value]' => new RequestedOrderQueryParameter(property: 'part.value'),
                'order[stratigraphicUnit.site.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.site.code'),
                'order[stratigraphicUnit.codeView.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.codeView.code'),
                'order[taxonomy.value]' => new RequestedOrderQueryParameter(property: 'taxonomy.value'),
                'order[taxonomy.englishName]' => new RequestedOrderQueryParameter(property: 'taxonomy.englishName'),
                'order[taxonomy.spanishName]' => new RequestedOrderQueryParameter(property: 'taxonomy.spanishName'),
                'order[taxonomy.family]' => new RequestedOrderQueryParameter(property: 'taxonomy.family'),
                'order[taxonomy.class]' => new RequestedOrderQueryParameter(property: 'taxonomy.class'),
                'order[element.value]' => new RequestedOrderQueryParameter(property: 'element.value'),
                'order[endsPreserved.code]' => new RequestedOrderQueryParameter(property: 'endsPreserved.code'),
                'order[side.code]' => new RequestedOrderQueryParameter(property: 'side.code'),
            ],
        ),
        new Post(
            uriTemplate: '/data/zoo/bones',
            securityPostDenormalize: 'is_granted("create", object)',
            validationContext: ['groups' => ['validation:zoo_bone:create']],
        ),
        new Patch(
            uriTemplate: '/data/zoo/bones/{id}',
            security: 'is_granted("update", object)',
            validationContext: ['groups' => ['validation:zoo_bone:create']],
        ),
        new Delete(
            uriTemplate: '/data/zoo/bones/{id}',
            security: 'is_granted("delete", object)',
            validationContext: ['groups' => ['validation:zoo_bone:delete']],
            validate: true,
        ),
        new GetAggregatedFeatureCollection(
            uriTemplate: '/features/zoo/bones.{_format}',
            typeName: 'mgr:archaeological_sites',
            parentAccessor: 'stratigraphicUnit.site',
            entityTypeName: 'mgr:zoo_bones',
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
                'element' => new IriQueryParameter(property: 'element', targetClass: VocabularyBone::class),
                'element[]' => new ArrayQueryParameter(property: 'element'),
                'endsPreserved' => new BoneEndsPreservedQueryParameter(property: 'endsPreserved'),
                'endsPreserved[]' => new ArrayQueryParameter(property: 'endsPreserved', itemsSchema: ['oneOf' => [['type' => 'string'], ['type' => 'integer']]]),
                'exists[analyses]' => new ExistsQueryParameter(property: 'analyses'),
                'exists[analyses.summary]' => new ExistsQueryParameter(property: 'analyses.summary'),
                'exists[element]' => new ExistsQueryParameter(property: 'element'),
                'exists[notes]' => new ExistsQueryParameter(property: 'notes'),
                'exists[part]' => new ExistsQueryParameter(property: 'part'),
                'exists[taxonomy.family]' => new ExistsQueryParameter(property: 'taxonomy.family'),
                'granted' => new GrantedParentStratigraphicUnitQueryParameter(resourceLabel: 'zoo bones'),
                'notes' => new PartialStringQueryParameter(property: 'notes'),
                'notes[]' => new ArrayQueryParameter(property: 'notes'),
                'part' => new IriQueryParameter(property: 'part', targetClass: BonePart::class),
                'part[]' => new ArrayQueryParameter(property: 'part'),
                'search' => new SearchSiteAndIdQueryParameter(),
                'side' => new IriQueryParameter(property: 'side', targetClass: BoneSide::class),
                'side[]' => new ArrayQueryParameter(property: 'side'),
                'taxonomy' => new IriQueryParameter(property: 'taxonomy', targetClass: Taxonomy::class),
                'taxonomy[]' => new ArrayQueryParameter(property: 'taxonomy'),
                'taxonomy.class' => new ExactStringQueryParameter(property: 'taxonomy.class'),
                'taxonomy.class[]' => new ArrayQueryParameter(property: 'taxonomy.class'),
                'taxonomy.code' => new ExactStringQueryParameter(property: 'taxonomy.code'),
                'taxonomy.code[]' => new ArrayQueryParameter(property: 'taxonomy.code'),
                'taxonomy.englishName' => new PartialStringQueryParameter(property: 'taxonomy.englishName'),
                'taxonomy.englishName[]' => new ArrayQueryParameter(property: 'taxonomy.englishName'),
                'taxonomy.family' => new ExactStringQueryParameter(property: 'taxonomy.family'),
                'taxonomy.family[]' => new ArrayQueryParameter(property: 'taxonomy.family'),
                'taxonomy.spanishName' => new UnaccentedQueryParameter(property: 'taxonomy.spanishName'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[part.value]' => new RequestedOrderQueryParameter(property: 'part.value'),
                'order[stratigraphicUnit.site.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.site.code'),
                'order[stratigraphicUnit.codeView.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.codeView.code'),
                'order[taxonomy.value]' => new RequestedOrderQueryParameter(property: 'taxonomy.value'),
                'order[taxonomy.englishName]' => new RequestedOrderQueryParameter(property: 'taxonomy.englishName'),
                'order[taxonomy.spanishName]' => new RequestedOrderQueryParameter(property: 'taxonomy.spanishName'),
                'order[taxonomy.family]' => new RequestedOrderQueryParameter(property: 'taxonomy.family'),
                'order[taxonomy.class]' => new RequestedOrderQueryParameter(property: 'taxonomy.class'),
                'order[element.value]' => new RequestedOrderQueryParameter(property: 'element.value'),
                'order[endsPreserved.code]' => new RequestedOrderQueryParameter(property: 'endsPreserved.code'),
                'order[side.code]' => new RequestedOrderQueryParameter(property: 'side.code'),
            ],
        ),
        new Get(
            uriTemplate: '/features/number_matched/zoo/bones',
            defaults: ['typeName' => 'mgr:archaeological_sites', 'parentAccessor' => 'stratigraphicUnit.site'],
            normalizationContext: ['groups' => ['wfs_number_matched:read']],
            output: WfsGetFeatureCollectionNumberMatched::class,
            provider: GeoserverAggregatedNumberMatchedProvider::class,
            parameters: [
                // ------ analysis subresource (prefix: `analyses.analysis`)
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
                'element' => new IriQueryParameter(property: 'element', targetClass: VocabularyBone::class, hydra: false),
                'element[]' => new ArrayQueryParameter(property: 'element'),
                'endsPreserved' => new BoneEndsPreservedQueryParameter(property: 'endsPreserved', hydra: false),
                'endsPreserved[]' => new ArrayQueryParameter(property: 'endsPreserved', itemsSchema: ['oneOf' => [['type' => 'string'], ['type' => 'integer']]]),
                'exists[analyses]' => new ExistsQueryParameter(property: 'analyses', hydra: false),
                'exists[analyses.summary]' => new ExistsQueryParameter(property: 'analyses.summary', hydra: false),
                'exists[element]' => new ExistsQueryParameter(property: 'element', hydra: false),
                'exists[notes]' => new ExistsQueryParameter(property: 'notes', hydra: false),
                'exists[part]' => new ExistsQueryParameter(property: 'part', hydra: false),
                'exists[taxonomy.family]' => new ExistsQueryParameter(property: 'taxonomy.family', hydra: false),
                'granted' => new GrantedParentStratigraphicUnitQueryParameter(resourceLabel: 'zoo bones', hydra: false),
                'notes' => new PartialStringQueryParameter(property: 'notes', hydra: false),
                'notes[]' => new ArrayQueryParameter(property: 'notes'),
                'part' => new IriQueryParameter(property: 'part', targetClass: BonePart::class, hydra: false),
                'part[]' => new ArrayQueryParameter(property: 'part'),
                'search' => new SearchSiteAndIdQueryParameter(),
                'side' => new IriQueryParameter(property: 'side', targetClass: BoneSide::class, hydra: false),
                'side[]' => new ArrayQueryParameter(property: 'side'),
                'taxonomy' => new IriQueryParameter(property: 'taxonomy', targetClass: Taxonomy::class, hydra: false),
                'taxonomy[]' => new ArrayQueryParameter(property: 'taxonomy'),
                'taxonomy.class' => new ExactStringQueryParameter(property: 'taxonomy.class', hydra: false),
                'taxonomy.class[]' => new ArrayQueryParameter(property: 'taxonomy.class'),
                'taxonomy.code' => new ExactStringQueryParameter(property: 'taxonomy.code', hydra: false),
                'taxonomy.code[]' => new ArrayQueryParameter(property: 'taxonomy.code'),
                'taxonomy.englishName' => new PartialStringQueryParameter(property: 'taxonomy.englishName', hydra: false),
                'taxonomy.englishName[]' => new ArrayQueryParameter(property: 'taxonomy.englishName'),
                'taxonomy.family' => new ExactStringQueryParameter(property: 'taxonomy.family', hydra: false),
                'taxonomy.family[]' => new ArrayQueryParameter(property: 'taxonomy.family'),
                'taxonomy.spanishName' => new UnaccentedQueryParameter(property: 'taxonomy.spanishName', hydra: false),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[part.value]' => new RequestedOrderQueryParameter(property: 'part.value'),
                'order[stratigraphicUnit.site.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.site.code'),
                'order[stratigraphicUnit.codeView.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.codeView.code'),
                'order[taxonomy.value]' => new RequestedOrderQueryParameter(property: 'taxonomy.value'),
                'order[taxonomy.englishName]' => new RequestedOrderQueryParameter(property: 'taxonomy.englishName'),
                'order[taxonomy.spanishName]' => new RequestedOrderQueryParameter(property: 'taxonomy.spanishName'),
                'order[taxonomy.family]' => new RequestedOrderQueryParameter(property: 'taxonomy.family'),
                'order[taxonomy.class]' => new RequestedOrderQueryParameter(property: 'taxonomy.class'),
                'order[element.value]' => new RequestedOrderQueryParameter(property: 'element.value'),
                'order[endsPreserved.code]' => new RequestedOrderQueryParameter(property: 'endsPreserved.code'),
                'order[side.code]' => new RequestedOrderQueryParameter(property: 'side.code'),
            ],
        ),
        new Get(
            uriTemplate: '/features/extent_matched/zoo/bones',
            defaults: ['typeName' => 'mgr:archaeological_sites', 'parentAccessor' => 'stratigraphicUnit.site'],
            normalizationContext: ['groups' => ['wfs_extent_matched:read']],
            output: WfsGetFeatureCollectionExtentMatched::class,
            provider: GeoserverAggregatedExtentMatchedProvider::class,
            parameters: [
                // ------ analysis subresource (prefix: `analyses.analysis`)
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
                'element' => new IriQueryParameter(property: 'element', targetClass: VocabularyBone::class, hydra: false),
                'element[]' => new ArrayQueryParameter(property: 'element'),
                'endsPreserved' => new BoneEndsPreservedQueryParameter(property: 'endsPreserved', hydra: false),
                'endsPreserved[]' => new ArrayQueryParameter(property: 'endsPreserved', itemsSchema: ['oneOf' => [['type' => 'string'], ['type' => 'integer']]]),
                'exists[analyses]' => new ExistsQueryParameter(property: 'analyses', hydra: false),
                'exists[analyses.summary]' => new ExistsQueryParameter(property: 'analyses.summary', hydra: false),
                'exists[element]' => new ExistsQueryParameter(property: 'element', hydra: false),
                'exists[notes]' => new ExistsQueryParameter(property: 'notes', hydra: false),
                'exists[part]' => new ExistsQueryParameter(property: 'part', hydra: false),
                'exists[taxonomy.family]' => new ExistsQueryParameter(property: 'taxonomy.family', hydra: false),
                'granted' => new GrantedParentStratigraphicUnitQueryParameter(resourceLabel: 'zoo bones', hydra: false),
                'notes' => new PartialStringQueryParameter(property: 'notes', hydra: false),
                'notes[]' => new ArrayQueryParameter(property: 'notes'),
                'part' => new IriQueryParameter(property: 'part', targetClass: BonePart::class, hydra: false),
                'part[]' => new ArrayQueryParameter(property: 'part'),
                'search' => new SearchSiteAndIdQueryParameter(),
                'side' => new IriQueryParameter(property: 'side', targetClass: BoneSide::class, hydra: false),
                'side[]' => new ArrayQueryParameter(property: 'side'),
                'taxonomy' => new IriQueryParameter(property: 'taxonomy', targetClass: Taxonomy::class, hydra: false),
                'taxonomy[]' => new ArrayQueryParameter(property: 'taxonomy'),
                'taxonomy.class' => new ExactStringQueryParameter(property: 'taxonomy.class', hydra: false),
                'taxonomy.class[]' => new ArrayQueryParameter(property: 'taxonomy.class'),
                'taxonomy.code' => new ExactStringQueryParameter(property: 'taxonomy.code', hydra: false),
                'taxonomy.code[]' => new ArrayQueryParameter(property: 'taxonomy.code'),
                'taxonomy.englishName' => new PartialStringQueryParameter(property: 'taxonomy.englishName', hydra: false),
                'taxonomy.englishName[]' => new ArrayQueryParameter(property: 'taxonomy.englishName'),
                'taxonomy.family' => new ExactStringQueryParameter(property: 'taxonomy.family', hydra: false),
                'taxonomy.family[]' => new ArrayQueryParameter(property: 'taxonomy.family'),
                'taxonomy.spanishName' => new UnaccentedQueryParameter(property: 'taxonomy.spanishName', hydra: false),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[part.value]' => new RequestedOrderQueryParameter(property: 'part.value'),
                'order[stratigraphicUnit.site.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.site.code'),
                'order[stratigraphicUnit.codeView.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.codeView.code'),
                'order[taxonomy.value]' => new RequestedOrderQueryParameter(property: 'taxonomy.value'),
                'order[taxonomy.englishName]' => new RequestedOrderQueryParameter(property: 'taxonomy.englishName'),
                'order[taxonomy.spanishName]' => new RequestedOrderQueryParameter(property: 'taxonomy.spanishName'),
                'order[taxonomy.family]' => new RequestedOrderQueryParameter(property: 'taxonomy.family'),
                'order[taxonomy.class]' => new RequestedOrderQueryParameter(property: 'taxonomy.class'),
                'order[element.value]' => new RequestedOrderQueryParameter(property: 'element.value'),
                'order[endsPreserved.code]' => new RequestedOrderQueryParameter(property: 'endsPreserved.code'),
                'order[side.code]' => new RequestedOrderQueryParameter(property: 'side.code'),
            ],
        ),
        new ExportFeatureCollection(
            uriTemplate: '/features/export/zoo/bones',
            typeName: 'mgr:zoo_bones',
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
                'element' => new IriQueryParameter(property: 'element', targetClass: VocabularyBone::class),
                'element[]' => new ArrayQueryParameter(property: 'element'),
                'endsPreserved' => new BoneEndsPreservedQueryParameter(property: 'endsPreserved'),
                'endsPreserved[]' => new ArrayQueryParameter(property: 'endsPreserved', itemsSchema: ['oneOf' => [['type' => 'string'], ['type' => 'integer']]]),
                'exists[analyses]' => new ExistsQueryParameter(property: 'analyses'),
                'exists[analyses.summary]' => new ExistsQueryParameter(property: 'analyses.summary'),
                'exists[element]' => new ExistsQueryParameter(property: 'element'),
                'exists[notes]' => new ExistsQueryParameter(property: 'notes'),
                'exists[part]' => new ExistsQueryParameter(property: 'part'),
                'exists[taxonomy.family]' => new ExistsQueryParameter(property: 'taxonomy.family'),
                'granted' => new GrantedParentStratigraphicUnitQueryParameter(resourceLabel: 'zoo bones'),
                'notes' => new PartialStringQueryParameter(property: 'notes'),
                'notes[]' => new ArrayQueryParameter(property: 'notes'),
                'part' => new IriQueryParameter(property: 'part', targetClass: BonePart::class),
                'part[]' => new ArrayQueryParameter(property: 'part'),
                'search' => new SearchSiteAndIdQueryParameter(),
                'side' => new IriQueryParameter(property: 'side', targetClass: BoneSide::class),
                'side[]' => new ArrayQueryParameter(property: 'side'),
                'taxonomy' => new IriQueryParameter(property: 'taxonomy', targetClass: Taxonomy::class),
                'taxonomy[]' => new ArrayQueryParameter(property: 'taxonomy'),
                'taxonomy.class' => new ExactStringQueryParameter(property: 'taxonomy.class'),
                'taxonomy.class[]' => new ArrayQueryParameter(property: 'taxonomy.class'),
                'taxonomy.code' => new ExactStringQueryParameter(property: 'taxonomy.code'),
                'taxonomy.code[]' => new ArrayQueryParameter(property: 'taxonomy.code'),
                'taxonomy.englishName' => new PartialStringQueryParameter(property: 'taxonomy.englishName'),
                'taxonomy.englishName[]' => new ArrayQueryParameter(property: 'taxonomy.englishName'),
                'taxonomy.family' => new ExactStringQueryParameter(property: 'taxonomy.family'),
                'taxonomy.family[]' => new ArrayQueryParameter(property: 'taxonomy.family'),
                'taxonomy.spanishName' => new UnaccentedQueryParameter(property: 'taxonomy.spanishName'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[part.value]' => new RequestedOrderQueryParameter(property: 'part.value'),
                'order[stratigraphicUnit.site.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.site.code'),
                'order[stratigraphicUnit.codeView.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.codeView.code'),
                'order[taxonomy.value]' => new RequestedOrderQueryParameter(property: 'taxonomy.value'),
                'order[taxonomy.englishName]' => new RequestedOrderQueryParameter(property: 'taxonomy.englishName'),
                'order[taxonomy.spanishName]' => new RequestedOrderQueryParameter(property: 'taxonomy.spanishName'),
                'order[taxonomy.family]' => new RequestedOrderQueryParameter(property: 'taxonomy.family'),
                'order[taxonomy.class]' => new RequestedOrderQueryParameter(property: 'taxonomy.class'),
                'order[element.value]' => new RequestedOrderQueryParameter(property: 'element.value'),
                'order[endsPreserved.code]' => new RequestedOrderQueryParameter(property: 'endsPreserved.code'),
                'order[side.code]' => new RequestedOrderQueryParameter(property: 'side.code'),
            ],
        ),
    ],
    normalizationContext: ['groups' => ['zoo_bone:acl:read']],
    denormalizationContext: ['groups' => ['zoo_bone:create']],
)]
class Bone
{
    #[ORM\OneToOne(
        targetEntity: ZooBoneCodeView::class,
        mappedBy: 'bone',
    )]
    private ?ZooBoneCodeView $codeView = null;
    #[ORM\Id,
        ORM\GeneratedValue(strategy: 'SEQUENCE'),
        ORM\Column(type: 'bigint', unique: true)]
    #[SequenceGenerator(sequenceName: 'zoo_bone_id_seq')]
    #[Groups([
        'zoo_bone:acl:read',
    ])]
    #[ApiProperty(required: true)]
    private int $id;

    #[ORM\ManyToOne(targetEntity: StratigraphicUnit::class, inversedBy: 'zooBones')]
    #[ORM\JoinColumn(name: 'stratigraphic_unit_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    #[Groups([
        'zoo_bone:acl:read',
        'zoo_bone:create',
        'zoo_bone:export',
    ])]
    #[Assert\NotBlank(groups: [
        'validation:zoo_bone:create',
    ])]
    #[ApiProperty(required: true)]
    private StratigraphicUnit $stratigraphicUnit;

    /** @var Collection<AnalysisZooBone> */
    #[ORM\OneToMany(
        targetEntity: AnalysisZooBone::class,
        mappedBy: 'subject',
    )]
    private Collection $analyses;

    #[ORM\ManyToOne(targetEntity: Taxonomy::class)]
    #[ORM\JoinColumn(name: 'voc_taxonomy_id', referencedColumnName: 'id', nullable: true, onDelete: 'RESTRICT')]
    #[Groups([
        'zoo_bone:acl:read',
        'zoo_bone:create',
        'zoo_bone:export',
    ])]
    #[Assert\NotBlank(groups: [
        'validation:zoo_bone:create',
    ])]
    #[ApiProperty(required: true)]
    private Taxonomy $taxonomy;

    #[ORM\ManyToOne(targetEntity: VocabularyBone::class)]
    #[ORM\JoinColumn(name: 'voc_bone_id', referencedColumnName: 'id', nullable: true, onDelete: 'RESTRICT')]
    #[Groups([
        'zoo_bone:acl:read',
        'zoo_bone:create',
        'zoo_bone:export',
    ])]
    private ?VocabularyBone $element;

    #[ORM\ManyToOne(targetEntity: BonePart::class)]
    #[ORM\JoinColumn(name: 'voc_bone_part_id', referencedColumnName: 'id', nullable: true, onDelete: 'RESTRICT')]
    #[Groups([
        'zoo_bone:acl:read',
        'zoo_bone:create',
        'zoo_bone:export',
    ])]
    private ?BonePart $part = null;

    #[ORM\ManyToOne(targetEntity: BoneEndPreserved::class)]
    #[ORM\JoinColumn(name: 'voc_bone_end_preserved_id', referencedColumnName: 'id', nullable: true, onDelete: 'RESTRICT')]
    #[Groups([
        'zoo_bone:acl:read',
        'zoo_bone:create',
        'zoo_bone:export',
    ])]
    private ?BoneEndPreserved $endsPreserved = null;

    #[ORM\ManyToOne(targetEntity: BoneSide::class)]
    #[ORM\JoinColumn(name: 'voc_bone_side_id', referencedColumnName: 'id', nullable: true, onDelete: 'RESTRICT')]
    #[Groups([
        'zoo_bone:acl:read',
        'zoo_bone:create',
        'zoo_bone:export',
    ])]
    private ?BoneSide $side = null;

    #[ORM\Column(type: 'string', nullable: true)]
    #[Groups([
        'zoo_bone:acl:read',
        'zoo_bone:create',
        'zoo_bone:export',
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

    public function setStratigraphicUnit(StratigraphicUnit $stratigraphicUnit): Bone
    {
        $this->stratigraphicUnit = $stratigraphicUnit;

        return $this;
    }

    #[Groups([
        'zoo_bone:acl:read',
        'zoo_bone_analysis:acl:read',
    ])]
    public function getCode(): string
    {
        return $this->codeView->getCode();
    }

    public function getTaxonomy(): Taxonomy
    {
        return $this->taxonomy;
    }

    public function setTaxonomy(Taxonomy $taxonomy): Bone
    {
        $this->taxonomy = $taxonomy;

        return $this;
    }

    public function getElement(): ?VocabularyBone
    {
        return $this->element;
    }

    public function setElement(?VocabularyBone $element): Bone
    {
        $this->element = $element;

        return $this;
    }

    public function getPart(): ?BonePart
    {
        return $this->part;
    }

    public function setPart(?BonePart $part): Bone
    {
        $this->part = $part;

        return $this;
    }

    public function getEndsPreserved(): ?BoneEndPreserved
    {
        return $this->endsPreserved;
    }

    public function setEndsPreserved(?BoneEndPreserved $endsPreserved): Bone
    {
        $this->endsPreserved = $endsPreserved;

        return $this;
    }

    public function getSide(): ?BoneSide
    {
        return $this->side;
    }

    public function setSide(?BoneSide $side): Bone
    {
        $this->side = $side;

        return $this;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function setNotes(?string $notes): Bone
    {
        $this->notes = $notes ?? null;

        return $this;
    }

    public function getAnalyses(): Collection
    {
        return $this->analyses;
    }

    public function setAnalyses(Collection $analyses): Bone
    {
        $this->analyses = $analyses;

        return $this;
    }
}
