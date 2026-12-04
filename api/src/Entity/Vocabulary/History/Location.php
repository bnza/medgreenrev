<?php

declare(strict_types=1);

namespace App\Entity\Vocabulary\History;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\QueryParameter;
use App\Doctrine\Filter\SearchPropertyAliasFilter;
use App\Dto\Output\WfsGetFeatureCollectionExtentMatched;
use App\Dto\Output\WfsGetFeatureCollectionNumberMatched;
use App\Entity\Data\History\Animal;
use App\Entity\Data\History\Plant;
use App\Entity\Data\Join\MediaObject\MediaObjectHistoryLocation;
use App\Entity\Vocabulary\Region;
use App\Metadata\ExportFeatureCollection;
use App\Metadata\GetFeatureCollection;
use App\Metadata\QueryParameter\ArrayQueryParameter;
use App\Metadata\QueryParameter\ExactStringQueryParameter;
use App\Metadata\QueryParameter\ExistsQueryParameter;
use App\Metadata\QueryParameter\IntegerExactQueryParameter;
use App\Metadata\QueryParameter\IntegerRangeQueryParameter;
use App\Metadata\QueryParameter\IriQueryParameter;
use App\Metadata\QueryParameter\PartialStringQueryParameter;
use App\Metadata\QueryParameter\RequestedOrderQueryParameter;
use App\Metadata\QueryParameter\UnaccentedQueryParameter;
use App\Repository\HistoryLocationRepository;
use App\State\GeoserverFeatureCollectionExtentMatchedProvider;
use App\State\GeoserverFeatureCollectionNumberMatchedProvider;
use App\Validator as AppAssert;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use LongitudeOne\Spatial\PHP\Types\Geography\Point;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: HistoryLocationRepository::class)]
#[ORM\Table(
    name: 'history_locations',
    schema: 'vocabulary'
)]
#[ORM\UniqueConstraint(fields: ['value'])]
#[ApiResource(
    shortName: 'VocHistoryLocation',
    operations: [
        new Get(
            uriTemplate: '/vocabulary/history/locations/{id}',
            normalizationContext: ['groups' => ['voc_history_location:read']],
        ),
        new Get(
            uriTemplate: '/features/number_matched/history/locations',
            defaults: ['typeName' => 'mgr:history_locations'],
            normalizationContext: ['groups' => ['wfs_number_matched:read']],
            output: WfsGetFeatureCollectionNumberMatched::class,
            provider: GeoserverFeatureCollectionNumberMatchedProvider::class,
            parameters: [
                'id' => new IntegerExactQueryParameter(property: 'id', hydra: false),
                'id[]' => new ArrayQueryParameter(property: 'id', itemsSchema: ['type' => 'integer']),
                'animals.animal' => new PartialStringQueryParameter(property: 'animals.animal', hydra: false),
                'animals.flat.taxonomyId' => new IntegerExactQueryParameter(property: 'animals.flat.taxonomyId', hydra: false),
                'animals.flat.taxonomyId[]' => new ArrayQueryParameter(property: 'animals.flat.taxonomyId', itemsSchema: ['type' => 'integer']),
                'animals.flat.class' => new ExactStringQueryParameter(property: 'animals.flat.class', hydra: false),
                'animals.flat.class[]' => new ArrayQueryParameter(property: 'animals.flat.class'),
                'animals.flat.family' => new ExactStringQueryParameter(property: 'animals.flat.family', hydra: false),
                'animals.flat.family[]' => new ArrayQueryParameter(property: 'animals.flat.family'),
                'animals.flat.englishName' => new PartialStringQueryParameter(property: 'animals.flat.englishName', hydra: false),
                'animals.chronologyLower' => new IntegerRangeQueryParameter(property: 'animals.chronologyLower', hydra: false),
                'animals.chronologyLower[]' => new ArrayQueryParameter(property: 'animals.chronologyLower', itemsSchema: ['type' => 'integer']),
                'animals.chronologyUpper' => new IntegerRangeQueryParameter(property: 'animals.chronologyUpper', hydra: false),
                'animals.chronologyUpper[]' => new ArrayQueryParameter(property: 'animals.chronologyUpper', itemsSchema: ['type' => 'integer']),
                'animals.createdBy.email' => new ExactStringQueryParameter(property: 'animals.createdBy.email', hydra: false),
                'animals.createdBy.email[]' => new ArrayQueryParameter(property: 'animals.createdBy.email'),
                'animals.language' => new IriQueryParameter(property: 'animals.language', targetClass: Language::class, hydra: false),
                'animals.language[]' => new ArrayQueryParameter(property: 'animals.language'),
                'plants.plant' => new PartialStringQueryParameter(property: 'plants.plant', hydra: false),
                'plants.flat.taxonomyId' => new IntegerExactQueryParameter(property: 'plants.flat.taxonomyId', hydra: false),
                'plants.flat.taxonomyId[]' => new ArrayQueryParameter(property: 'plants.flat.taxonomyId', itemsSchema: ['type' => 'integer']),
                'plants.flat.classId' => new IntegerExactQueryParameter(property: 'plants.flat.classId', hydra: false),
                'plants.flat.classId[]' => new ArrayQueryParameter(property: 'plants.flat.classId', itemsSchema: ['type' => 'integer']),
                'plants.flat.familyId' => new IntegerExactQueryParameter(property: 'plants.flat.familyId', hydra: false),
                'plants.flat.familyId[]' => new ArrayQueryParameter(property: 'plants.flat.familyId', itemsSchema: ['type' => 'integer']),
                'plants.flat.genusId' => new IntegerExactQueryParameter(property: 'plants.flat.genusId', hydra: false),
                'plants.flat.genusId[]' => new ArrayQueryParameter(property: 'plants.flat.genusId', itemsSchema: ['type' => 'integer']),
                'plants.language' => new IriQueryParameter(property: 'plants.language', targetClass: Language::class, hydra: false),
                'plants.language[]' => new ArrayQueryParameter(property: 'plants.language'),
                'plants.chronologyLower' => new IntegerRangeQueryParameter(property: 'plants.chronologyLower', hydra: false),
                'plants.chronologyLower[]' => new ArrayQueryParameter(property: 'plants.chronologyLower', itemsSchema: ['type' => 'integer']),
                'plants.chronologyUpper' => new IntegerRangeQueryParameter(property: 'plants.chronologyUpper', hydra: false),
                'plants.chronologyUpper[]' => new ArrayQueryParameter(property: 'plants.chronologyUpper', itemsSchema: ['type' => 'integer']),
                'plants.createdBy.email' => new ExactStringQueryParameter(property: 'plants.createdBy.email', hydra: false),
                'plants.createdBy.email[]' => new ArrayQueryParameter(property: 'plants.createdBy.email'),
                'region' => new IriQueryParameter(property: 'region', targetClass: Region::class, hydra: false),
                'region[]' => new ArrayQueryParameter(property: 'region'),
                'exists[animals.flat.taxonomyId]' => new ExistsQueryParameter(property: 'animals.flat.taxonomyId', hydra: false),
                'exists[animals.flat.family]' => new ExistsQueryParameter(property: 'animals.flat.family', hydra: false),
                'exists[animals.notes]' => new ExistsQueryParameter(property: 'animals.notes', hydra: false),
                'exists[plants.flat.taxonomyId]' => new ExistsQueryParameter(property: 'plants.flat.taxonomyId', hydra: false),
                'exists[plants.notes]' => new ExistsQueryParameter(property: 'plants.notes', hydra: false),
                'value' => new UnaccentedQueryParameter(property: 'value', hydra: false),
                'animals.reference' => new UnaccentedQueryParameter(property: 'animals.reference', hydra: false),
                'animals.notes' => new UnaccentedQueryParameter(property: 'animals.notes', hydra: false),
                'plants.reference' => new UnaccentedQueryParameter(property: 'plants.reference', hydra: false),
                'plants.notes' => new UnaccentedQueryParameter(property: 'plants.notes', hydra: false),
                'region.value' => new UnaccentedQueryParameter(property: 'region.value', hydra: false),
                'animals.flat.spanishName' => new UnaccentedQueryParameter(property: 'animals.flat.spanishName', hydra: false),
                'search' => new QueryParameter(
                    filter: new SearchPropertyAliasFilter(properties: ['search' => 'value']),
                    property: 'search',
                    hydra: false,
                ),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[value]' => new RequestedOrderQueryParameter(property: 'value'),
                'order[point.y]' => new RequestedOrderQueryParameter(property: 'point.y'),
                'order[point.x]' => new RequestedOrderQueryParameter(property: 'point.x'),
                'order[region.value]' => new RequestedOrderQueryParameter(property: 'region.value'),
            ],
        ),
        new Get(
            uriTemplate: '/features/extent_matched/history/locations',
            defaults: ['typeName' => 'mgr:history_locations'],
            normalizationContext: ['groups' => ['wfs_extent_matched:read']],
            output: WfsGetFeatureCollectionExtentMatched::class,
            provider: GeoserverFeatureCollectionExtentMatchedProvider::class,
            parameters: [
                'id' => new IntegerExactQueryParameter(property: 'id', hydra: false),
                'id[]' => new ArrayQueryParameter(property: 'id', itemsSchema: ['type' => 'integer']),
                'animals.animal' => new PartialStringQueryParameter(property: 'animals.animal', hydra: false),
                'animals.flat.taxonomyId' => new IntegerExactQueryParameter(property: 'animals.flat.taxonomyId', hydra: false),
                'animals.flat.taxonomyId[]' => new ArrayQueryParameter(property: 'animals.flat.taxonomyId', itemsSchema: ['type' => 'integer']),
                'animals.flat.class' => new ExactStringQueryParameter(property: 'animals.flat.class', hydra: false),
                'animals.flat.class[]' => new ArrayQueryParameter(property: 'animals.flat.class'),
                'animals.flat.family' => new ExactStringQueryParameter(property: 'animals.flat.family', hydra: false),
                'animals.flat.family[]' => new ArrayQueryParameter(property: 'animals.flat.family'),
                'animals.flat.englishName' => new PartialStringQueryParameter(property: 'animals.flat.englishName', hydra: false),
                'animals.chronologyLower' => new IntegerRangeQueryParameter(property: 'animals.chronologyLower', hydra: false),
                'animals.chronologyLower[]' => new ArrayQueryParameter(property: 'animals.chronologyLower', itemsSchema: ['type' => 'integer']),
                'animals.chronologyUpper' => new IntegerRangeQueryParameter(property: 'animals.chronologyUpper', hydra: false),
                'animals.chronologyUpper[]' => new ArrayQueryParameter(property: 'animals.chronologyUpper', itemsSchema: ['type' => 'integer']),
                'animals.createdBy.email' => new ExactStringQueryParameter(property: 'animals.createdBy.email', hydra: false),
                'animals.createdBy.email[]' => new ArrayQueryParameter(property: 'animals.createdBy.email'),
                'animals.language' => new IriQueryParameter(property: 'animals.language', targetClass: Language::class, hydra: false),
                'animals.language[]' => new ArrayQueryParameter(property: 'animals.language'),
                'plants.plant' => new PartialStringQueryParameter(property: 'plants.plant', hydra: false),
                'plants.flat.taxonomyId' => new IntegerExactQueryParameter(property: 'plants.flat.taxonomyId', hydra: false),
                'plants.flat.taxonomyId[]' => new ArrayQueryParameter(property: 'plants.flat.taxonomyId', itemsSchema: ['type' => 'integer']),
                'plants.flat.classId' => new IntegerExactQueryParameter(property: 'plants.flat.classId', hydra: false),
                'plants.flat.classId[]' => new ArrayQueryParameter(property: 'plants.flat.classId', itemsSchema: ['type' => 'integer']),
                'plants.flat.familyId' => new IntegerExactQueryParameter(property: 'plants.flat.familyId', hydra: false),
                'plants.flat.familyId[]' => new ArrayQueryParameter(property: 'plants.flat.familyId', itemsSchema: ['type' => 'integer']),
                'plants.flat.genusId' => new IntegerExactQueryParameter(property: 'plants.flat.genusId', hydra: false),
                'plants.flat.genusId[]' => new ArrayQueryParameter(property: 'plants.flat.genusId', itemsSchema: ['type' => 'integer']),
                'plants.language' => new IriQueryParameter(property: 'plants.language', targetClass: Language::class, hydra: false),
                'plants.language[]' => new ArrayQueryParameter(property: 'plants.language'),
                'plants.chronologyLower' => new IntegerRangeQueryParameter(property: 'plants.chronologyLower', hydra: false),
                'plants.chronologyLower[]' => new ArrayQueryParameter(property: 'plants.chronologyLower', itemsSchema: ['type' => 'integer']),
                'plants.chronologyUpper' => new IntegerRangeQueryParameter(property: 'plants.chronologyUpper', hydra: false),
                'plants.chronologyUpper[]' => new ArrayQueryParameter(property: 'plants.chronologyUpper', itemsSchema: ['type' => 'integer']),
                'plants.createdBy.email' => new ExactStringQueryParameter(property: 'plants.createdBy.email', hydra: false),
                'plants.createdBy.email[]' => new ArrayQueryParameter(property: 'plants.createdBy.email'),
                'region' => new IriQueryParameter(property: 'region', targetClass: Region::class, hydra: false),
                'region[]' => new ArrayQueryParameter(property: 'region'),
                'exists[animals.flat.taxonomyId]' => new ExistsQueryParameter(property: 'animals.flat.taxonomyId', hydra: false),
                'exists[animals.flat.family]' => new ExistsQueryParameter(property: 'animals.flat.family', hydra: false),
                'exists[animals.notes]' => new ExistsQueryParameter(property: 'animals.notes', hydra: false),
                'exists[plants.flat.taxonomyId]' => new ExistsQueryParameter(property: 'plants.flat.taxonomyId', hydra: false),
                'exists[plants.notes]' => new ExistsQueryParameter(property: 'plants.notes', hydra: false),
                'value' => new UnaccentedQueryParameter(property: 'value', hydra: false),
                'animals.reference' => new UnaccentedQueryParameter(property: 'animals.reference', hydra: false),
                'animals.notes' => new UnaccentedQueryParameter(property: 'animals.notes', hydra: false),
                'plants.reference' => new UnaccentedQueryParameter(property: 'plants.reference', hydra: false),
                'plants.notes' => new UnaccentedQueryParameter(property: 'plants.notes', hydra: false),
                'region.value' => new UnaccentedQueryParameter(property: 'region.value', hydra: false),
                'animals.flat.spanishName' => new UnaccentedQueryParameter(property: 'animals.flat.spanishName', hydra: false),
                'search' => new QueryParameter(
                    filter: new SearchPropertyAliasFilter(properties: ['search' => 'value']),
                    property: 'search',
                    hydra: false,
                ),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[value]' => new RequestedOrderQueryParameter(property: 'value'),
                'order[point.y]' => new RequestedOrderQueryParameter(property: 'point.y'),
                'order[point.x]' => new RequestedOrderQueryParameter(property: 'point.x'),
                'order[region.value]' => new RequestedOrderQueryParameter(property: 'region.value'),
            ],
        ),
        new GetCollection(
            uriTemplate: '/vocabulary/history/locations',
            paginationEnabled: true,
            paginationItemsPerPage: 100,
            paginationClientItemsPerPage: true,
            order: ['id' => 'ASC'],
            normalizationContext: ['groups' => ['voc_history_location:read']],
            parameters: [
                'id' => new IntegerExactQueryParameter(property: 'id'),
                'id[]' => new ArrayQueryParameter(property: 'id', itemsSchema: ['type' => 'integer']),
                'animals.animal' => new PartialStringQueryParameter(property: 'animals.animal'),
                'animals.flat.taxonomyId' => new IntegerExactQueryParameter(property: 'animals.flat.taxonomyId'),
                'animals.flat.taxonomyId[]' => new ArrayQueryParameter(property: 'animals.flat.taxonomyId', itemsSchema: ['type' => 'integer']),
                'animals.flat.class' => new ExactStringQueryParameter(property: 'animals.flat.class'),
                'animals.flat.class[]' => new ArrayQueryParameter(property: 'animals.flat.class'),
                'animals.flat.family' => new ExactStringQueryParameter(property: 'animals.flat.family'),
                'animals.flat.family[]' => new ArrayQueryParameter(property: 'animals.flat.family'),
                'animals.flat.englishName' => new PartialStringQueryParameter(property: 'animals.flat.englishName'),
                'animals.chronologyLower' => new IntegerRangeQueryParameter(property: 'animals.chronologyLower'),
                'animals.chronologyLower[]' => new ArrayQueryParameter(property: 'animals.chronologyLower', itemsSchema: ['type' => 'integer']),
                'animals.chronologyUpper' => new IntegerRangeQueryParameter(property: 'animals.chronologyUpper'),
                'animals.chronologyUpper[]' => new ArrayQueryParameter(property: 'animals.chronologyUpper', itemsSchema: ['type' => 'integer']),
                'animals.createdBy.email' => new ExactStringQueryParameter(property: 'animals.createdBy.email'),
                'animals.createdBy.email[]' => new ArrayQueryParameter(property: 'animals.createdBy.email'),
                'animals.language' => new IriQueryParameter(property: 'animals.language', targetClass: Language::class),
                'animals.language[]' => new ArrayQueryParameter(property: 'animals.language'),
                'plants.plant' => new PartialStringQueryParameter(property: 'plants.plant'),
                'plants.flat.taxonomyId' => new IntegerExactQueryParameter(property: 'plants.flat.taxonomyId'),
                'plants.flat.taxonomyId[]' => new ArrayQueryParameter(property: 'plants.flat.taxonomyId', itemsSchema: ['type' => 'integer']),
                'plants.flat.classId' => new IntegerExactQueryParameter(property: 'plants.flat.classId'),
                'plants.flat.classId[]' => new ArrayQueryParameter(property: 'plants.flat.classId', itemsSchema: ['type' => 'integer']),
                'plants.flat.familyId' => new IntegerExactQueryParameter(property: 'plants.flat.familyId'),
                'plants.flat.familyId[]' => new ArrayQueryParameter(property: 'plants.flat.familyId', itemsSchema: ['type' => 'integer']),
                'plants.flat.genusId' => new IntegerExactQueryParameter(property: 'plants.flat.genusId'),
                'plants.flat.genusId[]' => new ArrayQueryParameter(property: 'plants.flat.genusId', itemsSchema: ['type' => 'integer']),
                'plants.language' => new IriQueryParameter(property: 'plants.language', targetClass: Language::class),
                'plants.language[]' => new ArrayQueryParameter(property: 'plants.language'),
                'plants.chronologyLower' => new IntegerRangeQueryParameter(property: 'plants.chronologyLower'),
                'plants.chronologyLower[]' => new ArrayQueryParameter(property: 'plants.chronologyLower', itemsSchema: ['type' => 'integer']),
                'plants.chronologyUpper' => new IntegerRangeQueryParameter(property: 'plants.chronologyUpper'),
                'plants.chronologyUpper[]' => new ArrayQueryParameter(property: 'plants.chronologyUpper', itemsSchema: ['type' => 'integer']),
                'plants.createdBy.email' => new ExactStringQueryParameter(property: 'plants.createdBy.email'),
                'plants.createdBy.email[]' => new ArrayQueryParameter(property: 'plants.createdBy.email'),
                'region' => new IriQueryParameter(property: 'region', targetClass: Region::class),
                'region[]' => new ArrayQueryParameter(property: 'region'),
                'exists[animals.flat.taxonomyId]' => new ExistsQueryParameter(property: 'animals.flat.taxonomyId'),
                'exists[animals.flat.family]' => new ExistsQueryParameter(property: 'animals.flat.family'),
                'exists[animals.notes]' => new ExistsQueryParameter(property: 'animals.notes'),
                'exists[plants.flat.taxonomyId]' => new ExistsQueryParameter(property: 'plants.flat.taxonomyId'),
                'exists[plants.notes]' => new ExistsQueryParameter(property: 'plants.notes'),
                'value' => new UnaccentedQueryParameter(property: 'value'),
                'animals.reference' => new UnaccentedQueryParameter(property: 'animals.reference'),
                'animals.notes' => new UnaccentedQueryParameter(property: 'animals.notes'),
                'plants.reference' => new UnaccentedQueryParameter(property: 'plants.reference'),
                'plants.notes' => new UnaccentedQueryParameter(property: 'plants.notes'),
                'region.value' => new UnaccentedQueryParameter(property: 'region.value'),
                'animals.flat.spanishName' => new UnaccentedQueryParameter(property: 'animals.flat.spanishName'),
                'search' => new QueryParameter(
                    filter: new SearchPropertyAliasFilter(properties: ['search' => 'value']),
                    property: 'search',
                ),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[value]' => new RequestedOrderQueryParameter(property: 'value'),
                'order[point.y]' => new RequestedOrderQueryParameter(property: 'point.y'),
                'order[point.x]' => new RequestedOrderQueryParameter(property: 'point.x'),
                'order[region.value]' => new RequestedOrderQueryParameter(property: 'region.value'),
            ],
        ),
        new GetCollection(
            uriTemplate: '/data/vocabulary/history/locations',
            paginationEnabled: true,
            order: ['id' => 'DESC'],
            normalizationContext: ['groups' => ['voc_history_location:acl:read']],
            parameters: [
                'id' => new IntegerExactQueryParameter(property: 'id'),
                'id[]' => new ArrayQueryParameter(property: 'id', itemsSchema: ['type' => 'integer']),
                'animals.animal' => new PartialStringQueryParameter(property: 'animals.animal'),
                'animals.flat.taxonomyId' => new IntegerExactQueryParameter(property: 'animals.flat.taxonomyId'),
                'animals.flat.taxonomyId[]' => new ArrayQueryParameter(property: 'animals.flat.taxonomyId', itemsSchema: ['type' => 'integer']),
                'animals.flat.class' => new ExactStringQueryParameter(property: 'animals.flat.class'),
                'animals.flat.class[]' => new ArrayQueryParameter(property: 'animals.flat.class'),
                'animals.flat.family' => new ExactStringQueryParameter(property: 'animals.flat.family'),
                'animals.flat.family[]' => new ArrayQueryParameter(property: 'animals.flat.family'),
                'animals.flat.englishName' => new PartialStringQueryParameter(property: 'animals.flat.englishName'),
                'animals.chronologyLower' => new IntegerRangeQueryParameter(property: 'animals.chronologyLower'),
                'animals.chronologyLower[]' => new ArrayQueryParameter(property: 'animals.chronologyLower', itemsSchema: ['type' => 'integer']),
                'animals.chronologyUpper' => new IntegerRangeQueryParameter(property: 'animals.chronologyUpper'),
                'animals.chronologyUpper[]' => new ArrayQueryParameter(property: 'animals.chronologyUpper', itemsSchema: ['type' => 'integer']),
                'animals.createdBy.email' => new ExactStringQueryParameter(property: 'animals.createdBy.email'),
                'animals.createdBy.email[]' => new ArrayQueryParameter(property: 'animals.createdBy.email'),
                'animals.language' => new IriQueryParameter(property: 'animals.language', targetClass: Language::class),
                'animals.language[]' => new ArrayQueryParameter(property: 'animals.language'),
                'plants.plant' => new PartialStringQueryParameter(property: 'plants.plant'),
                'plants.flat.taxonomyId' => new IntegerExactQueryParameter(property: 'plants.flat.taxonomyId'),
                'plants.flat.taxonomyId[]' => new ArrayQueryParameter(property: 'plants.flat.taxonomyId', itemsSchema: ['type' => 'integer']),
                'plants.flat.classId' => new IntegerExactQueryParameter(property: 'plants.flat.classId'),
                'plants.flat.classId[]' => new ArrayQueryParameter(property: 'plants.flat.classId', itemsSchema: ['type' => 'integer']),
                'plants.flat.familyId' => new IntegerExactQueryParameter(property: 'plants.flat.familyId'),
                'plants.flat.familyId[]' => new ArrayQueryParameter(property: 'plants.flat.familyId', itemsSchema: ['type' => 'integer']),
                'plants.flat.genusId' => new IntegerExactQueryParameter(property: 'plants.flat.genusId'),
                'plants.flat.genusId[]' => new ArrayQueryParameter(property: 'plants.flat.genusId', itemsSchema: ['type' => 'integer']),
                'plants.language' => new IriQueryParameter(property: 'plants.language', targetClass: Language::class),
                'plants.language[]' => new ArrayQueryParameter(property: 'plants.language'),
                'plants.chronologyLower' => new IntegerRangeQueryParameter(property: 'plants.chronologyLower'),
                'plants.chronologyLower[]' => new ArrayQueryParameter(property: 'plants.chronologyLower', itemsSchema: ['type' => 'integer']),
                'plants.chronologyUpper' => new IntegerRangeQueryParameter(property: 'plants.chronologyUpper'),
                'plants.chronologyUpper[]' => new ArrayQueryParameter(property: 'plants.chronologyUpper', itemsSchema: ['type' => 'integer']),
                'plants.createdBy.email' => new ExactStringQueryParameter(property: 'plants.createdBy.email'),
                'plants.createdBy.email[]' => new ArrayQueryParameter(property: 'plants.createdBy.email'),
                'region' => new IriQueryParameter(property: 'region', targetClass: Region::class),
                'region[]' => new ArrayQueryParameter(property: 'region'),
                'exists[animals.flat.taxonomyId]' => new ExistsQueryParameter(property: 'animals.flat.taxonomyId'),
                'exists[animals.flat.family]' => new ExistsQueryParameter(property: 'animals.flat.family'),
                'exists[animals.notes]' => new ExistsQueryParameter(property: 'animals.notes'),
                'exists[plants.flat.taxonomyId]' => new ExistsQueryParameter(property: 'plants.flat.taxonomyId'),
                'exists[plants.notes]' => new ExistsQueryParameter(property: 'plants.notes'),
                'value' => new UnaccentedQueryParameter(property: 'value'),
                'animals.reference' => new UnaccentedQueryParameter(property: 'animals.reference'),
                'animals.notes' => new UnaccentedQueryParameter(property: 'animals.notes'),
                'plants.reference' => new UnaccentedQueryParameter(property: 'plants.reference'),
                'plants.notes' => new UnaccentedQueryParameter(property: 'plants.notes'),
                'region.value' => new UnaccentedQueryParameter(property: 'region.value'),
                'animals.flat.spanishName' => new UnaccentedQueryParameter(property: 'animals.flat.spanishName'),
                'search' => new QueryParameter(
                    filter: new SearchPropertyAliasFilter(properties: ['search' => 'value']),
                    property: 'search',
                ),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[value]' => new RequestedOrderQueryParameter(property: 'value'),
                'order[point.y]' => new RequestedOrderQueryParameter(property: 'point.y'),
                'order[point.x]' => new RequestedOrderQueryParameter(property: 'point.x'),
                'order[region.value]' => new RequestedOrderQueryParameter(property: 'region.value'),
            ],
        ),
        new GetFeatureCollection(
            uriTemplate: '/features/history/locations.{_format}',
            typeName: 'mgr:history_locations',
            propertyNames: ['id', 'value'],
            parameters: [
                'id' => new IntegerExactQueryParameter(property: 'id', hydra: false),
                'id[]' => new ArrayQueryParameter(property: 'id', itemsSchema: ['type' => 'integer']),
                'animals.animal' => new PartialStringQueryParameter(property: 'animals.animal', hydra: false),
                'animals.flat.taxonomyId' => new IntegerExactQueryParameter(property: 'animals.flat.taxonomyId', hydra: false),
                'animals.flat.taxonomyId[]' => new ArrayQueryParameter(property: 'animals.flat.taxonomyId', itemsSchema: ['type' => 'integer']),
                'animals.flat.class' => new ExactStringQueryParameter(property: 'animals.flat.class', hydra: false),
                'animals.flat.class[]' => new ArrayQueryParameter(property: 'animals.flat.class'),
                'animals.flat.family' => new ExactStringQueryParameter(property: 'animals.flat.family', hydra: false),
                'animals.flat.family[]' => new ArrayQueryParameter(property: 'animals.flat.family'),
                'animals.flat.englishName' => new PartialStringQueryParameter(property: 'animals.flat.englishName', hydra: false),
                'animals.chronologyLower' => new IntegerRangeQueryParameter(property: 'animals.chronologyLower', hydra: false),
                'animals.chronologyLower[]' => new ArrayQueryParameter(property: 'animals.chronologyLower', itemsSchema: ['type' => 'integer']),
                'animals.chronologyUpper' => new IntegerRangeQueryParameter(property: 'animals.chronologyUpper', hydra: false),
                'animals.chronologyUpper[]' => new ArrayQueryParameter(property: 'animals.chronologyUpper', itemsSchema: ['type' => 'integer']),
                'animals.createdBy.email' => new ExactStringQueryParameter(property: 'animals.createdBy.email', hydra: false),
                'animals.createdBy.email[]' => new ArrayQueryParameter(property: 'animals.createdBy.email'),
                'animals.language' => new IriQueryParameter(property: 'animals.language', targetClass: Language::class, hydra: false),
                'animals.language[]' => new ArrayQueryParameter(property: 'animals.language'),
                'plants.plant' => new PartialStringQueryParameter(property: 'plants.plant', hydra: false),
                'plants.flat.taxonomyId' => new IntegerExactQueryParameter(property: 'plants.flat.taxonomyId', hydra: false),
                'plants.flat.taxonomyId[]' => new ArrayQueryParameter(property: 'plants.flat.taxonomyId', itemsSchema: ['type' => 'integer']),
                'plants.flat.classId' => new IntegerExactQueryParameter(property: 'plants.flat.classId', hydra: false),
                'plants.flat.classId[]' => new ArrayQueryParameter(property: 'plants.flat.classId', itemsSchema: ['type' => 'integer']),
                'plants.flat.familyId' => new IntegerExactQueryParameter(property: 'plants.flat.familyId', hydra: false),
                'plants.flat.familyId[]' => new ArrayQueryParameter(property: 'plants.flat.familyId', itemsSchema: ['type' => 'integer']),
                'plants.flat.genusId' => new IntegerExactQueryParameter(property: 'plants.flat.genusId', hydra: false),
                'plants.flat.genusId[]' => new ArrayQueryParameter(property: 'plants.flat.genusId', itemsSchema: ['type' => 'integer']),
                'plants.language' => new IriQueryParameter(property: 'plants.language', targetClass: Language::class, hydra: false),
                'plants.language[]' => new ArrayQueryParameter(property: 'plants.language'),
                'plants.chronologyLower' => new IntegerRangeQueryParameter(property: 'plants.chronologyLower', hydra: false),
                'plants.chronologyLower[]' => new ArrayQueryParameter(property: 'plants.chronologyLower', itemsSchema: ['type' => 'integer']),
                'plants.chronologyUpper' => new IntegerRangeQueryParameter(property: 'plants.chronologyUpper', hydra: false),
                'plants.chronologyUpper[]' => new ArrayQueryParameter(property: 'plants.chronologyUpper', itemsSchema: ['type' => 'integer']),
                'plants.createdBy.email' => new ExactStringQueryParameter(property: 'plants.createdBy.email', hydra: false),
                'plants.createdBy.email[]' => new ArrayQueryParameter(property: 'plants.createdBy.email'),
                'region' => new IriQueryParameter(property: 'region', targetClass: Region::class, hydra: false),
                'region[]' => new ArrayQueryParameter(property: 'region'),
                'exists[animals.flat.taxonomyId]' => new ExistsQueryParameter(property: 'animals.flat.taxonomyId', hydra: false),
                'exists[animals.flat.family]' => new ExistsQueryParameter(property: 'animals.flat.family', hydra: false),
                'exists[animals.notes]' => new ExistsQueryParameter(property: 'animals.notes', hydra: false),
                'exists[plants.flat.taxonomyId]' => new ExistsQueryParameter(property: 'plants.flat.taxonomyId', hydra: false),
                'exists[plants.notes]' => new ExistsQueryParameter(property: 'plants.notes', hydra: false),
                'value' => new UnaccentedQueryParameter(property: 'value', hydra: false),
                'animals.reference' => new UnaccentedQueryParameter(property: 'animals.reference', hydra: false),
                'animals.notes' => new UnaccentedQueryParameter(property: 'animals.notes', hydra: false),
                'plants.reference' => new UnaccentedQueryParameter(property: 'plants.reference', hydra: false),
                'plants.notes' => new UnaccentedQueryParameter(property: 'plants.notes', hydra: false),
                'region.value' => new UnaccentedQueryParameter(property: 'region.value', hydra: false),
                'animals.flat.spanishName' => new UnaccentedQueryParameter(property: 'animals.flat.spanishName', hydra: false),
                'search' => new QueryParameter(
                    filter: new SearchPropertyAliasFilter(properties: ['search' => 'value']),
                    property: 'search',
                    hydra: false,
                ),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[value]' => new RequestedOrderQueryParameter(property: 'value'),
                'order[point.y]' => new RequestedOrderQueryParameter(property: 'point.y'),
                'order[point.x]' => new RequestedOrderQueryParameter(property: 'point.x'),
                'order[region.value]' => new RequestedOrderQueryParameter(property: 'region.value'),
            ],
        ),
        new ExportFeatureCollection(
            uriTemplate: '/features/export/history/locations',
            typeName: 'mgr:history_locations',
            parameters: [
                'id' => new IntegerExactQueryParameter(property: 'id'),
                'id[]' => new ArrayQueryParameter(property: 'id', itemsSchema: ['type' => 'integer']),
                'animals.animal' => new PartialStringQueryParameter(property: 'animals.animal'),
                'animals.flat.taxonomyId' => new IntegerExactQueryParameter(property: 'animals.flat.taxonomyId'),
                'animals.flat.taxonomyId[]' => new ArrayQueryParameter(property: 'animals.flat.taxonomyId', itemsSchema: ['type' => 'integer']),
                'animals.flat.class' => new ExactStringQueryParameter(property: 'animals.flat.class'),
                'animals.flat.class[]' => new ArrayQueryParameter(property: 'animals.flat.class'),
                'animals.flat.family' => new ExactStringQueryParameter(property: 'animals.flat.family'),
                'animals.flat.family[]' => new ArrayQueryParameter(property: 'animals.flat.family'),
                'animals.flat.englishName' => new PartialStringQueryParameter(property: 'animals.flat.englishName'),
                'animals.chronologyLower' => new IntegerRangeQueryParameter(property: 'animals.chronologyLower'),
                'animals.chronologyLower[]' => new ArrayQueryParameter(property: 'animals.chronologyLower', itemsSchema: ['type' => 'integer']),
                'animals.chronologyUpper' => new IntegerRangeQueryParameter(property: 'animals.chronologyUpper'),
                'animals.chronologyUpper[]' => new ArrayQueryParameter(property: 'animals.chronologyUpper', itemsSchema: ['type' => 'integer']),
                'animals.createdBy.email' => new ExactStringQueryParameter(property: 'animals.createdBy.email'),
                'animals.createdBy.email[]' => new ArrayQueryParameter(property: 'animals.createdBy.email'),
                'animals.language' => new IriQueryParameter(property: 'animals.language', targetClass: Language::class),
                'animals.language[]' => new ArrayQueryParameter(property: 'animals.language'),
                'plants.plant' => new PartialStringQueryParameter(property: 'plants.plant'),
                'plants.flat.taxonomyId' => new IntegerExactQueryParameter(property: 'plants.flat.taxonomyId'),
                'plants.flat.taxonomyId[]' => new ArrayQueryParameter(property: 'plants.flat.taxonomyId', itemsSchema: ['type' => 'integer']),
                'plants.flat.classId' => new IntegerExactQueryParameter(property: 'plants.flat.classId'),
                'plants.flat.classId[]' => new ArrayQueryParameter(property: 'plants.flat.classId', itemsSchema: ['type' => 'integer']),
                'plants.flat.familyId' => new IntegerExactQueryParameter(property: 'plants.flat.familyId'),
                'plants.flat.familyId[]' => new ArrayQueryParameter(property: 'plants.flat.familyId', itemsSchema: ['type' => 'integer']),
                'plants.flat.genusId' => new IntegerExactQueryParameter(property: 'plants.flat.genusId'),
                'plants.flat.genusId[]' => new ArrayQueryParameter(property: 'plants.flat.genusId', itemsSchema: ['type' => 'integer']),
                'plants.language' => new IriQueryParameter(property: 'plants.language', targetClass: Language::class),
                'plants.language[]' => new ArrayQueryParameter(property: 'plants.language'),
                'plants.chronologyLower' => new IntegerRangeQueryParameter(property: 'plants.chronologyLower'),
                'plants.chronologyLower[]' => new ArrayQueryParameter(property: 'plants.chronologyLower', itemsSchema: ['type' => 'integer']),
                'plants.chronologyUpper' => new IntegerRangeQueryParameter(property: 'plants.chronologyUpper'),
                'plants.chronologyUpper[]' => new ArrayQueryParameter(property: 'plants.chronologyUpper', itemsSchema: ['type' => 'integer']),
                'plants.createdBy.email' => new ExactStringQueryParameter(property: 'plants.createdBy.email'),
                'plants.createdBy.email[]' => new ArrayQueryParameter(property: 'plants.createdBy.email'),
                'region' => new IriQueryParameter(property: 'region', targetClass: Region::class),
                'region[]' => new ArrayQueryParameter(property: 'region'),
                'exists[animals.flat.taxonomyId]' => new ExistsQueryParameter(property: 'animals.flat.taxonomyId'),
                'exists[animals.flat.family]' => new ExistsQueryParameter(property: 'animals.flat.family'),
                'exists[animals.notes]' => new ExistsQueryParameter(property: 'animals.notes'),
                'exists[plants.flat.taxonomyId]' => new ExistsQueryParameter(property: 'plants.flat.taxonomyId'),
                'exists[plants.notes]' => new ExistsQueryParameter(property: 'plants.notes'),
                'value' => new UnaccentedQueryParameter(property: 'value'),
                'animals.reference' => new UnaccentedQueryParameter(property: 'animals.reference'),
                'animals.notes' => new UnaccentedQueryParameter(property: 'animals.notes'),
                'plants.reference' => new UnaccentedQueryParameter(property: 'plants.reference'),
                'plants.notes' => new UnaccentedQueryParameter(property: 'plants.notes'),
                'region.value' => new UnaccentedQueryParameter(property: 'region.value'),
                'animals.flat.spanishName' => new UnaccentedQueryParameter(property: 'animals.flat.spanishName'),
                'search' => new QueryParameter(
                    filter: new SearchPropertyAliasFilter(properties: ['search' => 'value']),
                    property: 'search',
                ),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[value]' => new RequestedOrderQueryParameter(property: 'value'),
                'order[point.y]' => new RequestedOrderQueryParameter(property: 'point.y'),
                'order[point.x]' => new RequestedOrderQueryParameter(property: 'point.x'),
                'order[region.value]' => new RequestedOrderQueryParameter(property: 'region.value'),
            ],
        ),
        new Post(
            uriTemplate: '/vocabulary/history/locations',
            denormalizationContext: ['groups' => ['voc_history_location:create']],
            securityPostDenormalize: 'is_granted("create", object)',
            validationContext: ['groups' => ['validation:voc_history_location:create']],
        ),
        new Delete(
            uriTemplate: '/vocabulary/history/locations/{id}',
            security: 'is_granted("delete", object)',
            validationContext: ['groups' => ['validation:voc_history_location:delete']],
            validate: true,
        ),
    ],
    paginationEnabled: false
)]
#[UniqueEntity(fields: ['value'])]
#[AppAssert\NotReferenced(self::class, message: 'Cannot delete the location because it is referenced by: {{ classes }}.', groups: ['validation:voc_history_location:delete'])]
class Location
{
    #[ORM\Id,
        ORM\GeneratedValue(strategy: 'SEQUENCE'),
        ORM\Column(type: 'bigint', unique: true)]
    #[Groups([
        'voc_history_location:read',
        'voc_history_location:acl:read',
        'feature_collection:json:read',
    ])]
    #[ApiProperty(required: true)]
    private int $id;

    #[ORM\Column(type: 'string')]
    #[Groups([
        'voc_history_location:read',
        'voc_history_location:acl:read',
        'history_plant:acl:read',
        'history_plant:export',
        'history_animal:export',
        'history_animal:acl:read',
        'voc_history_location:create',
    ])]
    #[Assert\NotBlank(groups: [
        'validation:voc_history_location:create',
    ])]
    #[ApiProperty(required: true)]
    private string $value;

    #[ORM\Column(name: 'the_geom', type: 'geography_point', options: ['srid' => 4326])]
    #[Assert\NotBlank(groups: [
        'validation:voc_history_location:create',
    ])]
    private Point $point;

    #[ORM\ManyToOne(targetEntity: Region::class)]
    #[ORM\JoinColumn(name: 'region_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    #[Groups([
        'voc_history_location:read',
        'voc_history_location:acl:read',
        'history_plant:acl:read',
        'history_plant:export',
        'history_animal:export',
        'history_animal:acl:read',
        'voc_history_location:create',
    ])]
    private Region $region;

    #[ORM\OneToMany(targetEntity: Animal::class, mappedBy: 'location')]
    private Collection $animals;

    #[ORM\OneToMany(targetEntity: Plant::class, mappedBy: 'location')]
    private Collection $plants;

    #[ORM\OneToMany(targetEntity: MediaObjectHistoryLocation::class, mappedBy: 'item', orphanRemoval: true)]
    private Collection $mediaObjects;

    public function __construct()
    {
        $this->animals = new ArrayCollection();
        $this->plants = new ArrayCollection();
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function setValue(string $value): Location
    {
        $this->value = $value;

        return $this;
    }

    public function getPoint(): Point
    {
        return $this->point;
    }

    public function setPoint(Point $point): Location
    {
        $this->point = $point;

        return $this;
    }

    #[Groups([
        'voc_history_location:acl:read',
        'history_animal:export',
        'history_plant:export',
        'voc_history_location:read',
    ])]
    public function getN(): float
    {
        return $this->point->getLatitude();
    }

    #[Groups([
        'voc_history_location:create',
    ])]
    public function setN(float $n): Location
    {
        $this->point = isset($this->point) ? clone $this->point : new Point(0, 0);
        $this->point->setLatitude($n);

        return $this;
    }

    #[Groups([
        'voc_history_location:acl:read',
        'history_animal:export',
        'history_plant:export',
        'voc_history_location:read',
    ])]
    public function getE(): float
    {
        return $this->point->getLongitude();
    }

    #[Groups([
        'voc_history_location:create',
    ])]
    public function setE(float $e): Location
    {
        $this->point = isset($this->point) ? clone $this->point : new Point(0, 0);
        $this->point->setLongitude($e);

        return $this;
    }

    public function getRegion(): Region
    {
        return $this->region;
    }

    public function setRegion(Region $region): Location
    {
        $this->region = $region;

        return $this;
    }
}
