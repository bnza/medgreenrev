<?php

namespace App\Entity\Data\History;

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
use App\Entity\Auth\User;
use App\Entity\Data\MediaObject;
use App\Entity\Data\View\HistoryAnimalView;
use App\Entity\Vocabulary\History\Language;
use App\Entity\Vocabulary\History\Location;
use App\Entity\Vocabulary\Region;
use App\Metadata\ExportFeatureCollection;
use App\Metadata\GetAggregatedFeatureCollection;
use App\Metadata\QueryParameter\ArrayQueryParameter;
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
use App\Validator as AppAssert;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\Mapping\SequenceGenerator;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(
    name: 'history_animals'
)]
#[ApiResource(
    shortName: 'HistoryAnimal',
    operations: [
        new Get(
            uriTemplate: '/data/history/animals/{id}',
        ),
        new GetCollection(
            uriTemplate: '/data/history/animals',
            formats: ['jsonld' => 'application/ld+json', 'csv' => 'text/csv'],
            parameters: [
                'animal' => new UnaccentedQueryParameter(property: 'animal'),
                'chronologyLower' => new IntegerRangeQueryParameter(property: 'chronologyLower'),
                'chronologyLower[]' => new ArrayQueryParameter(property: 'chronologyLower', itemsSchema: ['type' => 'integer']),
                'chronologyUpper' => new IntegerRangeQueryParameter(property: 'chronologyUpper'),
                'chronologyUpper[]' => new ArrayQueryParameter(property: 'chronologyUpper', itemsSchema: ['type' => 'integer']),
                'createdBy.email' => new ExactStringQueryParameter(property: 'createdBy.email'),
                'createdBy.email[]' => new ArrayQueryParameter(property: 'createdBy.email'),
                'englishName' => new UnaccentedQueryParameter(property: 'englishName'),
                'exists[flat.family]' => new ExistsQueryParameter(property: 'flat.family'),
                'exists[flat.taxonomyId]' => new ExistsQueryParameter(property: 'flat.taxonomyId'),
                'exists[notes]' => new ExistsQueryParameter(property: 'notes'),
                'flat.class' => new ExactStringQueryParameter(property: 'flat.class'),
                'flat.class[]' => new ArrayQueryParameter(property: 'flat.class'),
                'flat.englishName' => new PartialStringQueryParameter(property: 'flat.englishName'),
                'flat.family' => new ExactStringQueryParameter(property: 'flat.family'),
                'flat.family[]' => new ArrayQueryParameter(property: 'flat.family'),
                'flat.spanishName' => new UnaccentedQueryParameter(property: 'flat.spanishName'),
                'flat.taxonomyId' => new IntegerExactQueryParameter(property: 'flat.taxonomyId'),
                'flat.taxonomyId[]' => new ArrayQueryParameter(property: 'flat.taxonomyId', itemsSchema: ['type' => 'integer']),
                'language' => new IriQueryParameter(property: 'language', targetClass: Language::class),
                'language[]' => new ArrayQueryParameter(property: 'language'),
                'location' => new IriQueryParameter(property: 'location', targetClass: Location::class),
                'location[]' => new ArrayQueryParameter(property: 'location'),
                'location.region' => new IriQueryParameter(property: 'location.region', targetClass: Region::class),
                'location.region[]' => new ArrayQueryParameter(property: 'location.region'),
                'location.region.value' => new UnaccentedQueryParameter(property: 'location.region.value'),
                'notes' => new UnaccentedQueryParameter(property: 'notes'),
                'order[animal]' => new RequestedOrderQueryParameter(property: 'animal'),
                'order[chronologyLower]' => new RequestedOrderQueryParameter(property: 'chronologyLower'),
                'order[chronologyUpper]' => new RequestedOrderQueryParameter(property: 'chronologyUpper'),
                'order[createdBy.email]' => new RequestedOrderQueryParameter(property: 'createdBy.email'),
                'order[englishName]' => new RequestedOrderQueryParameter(property: 'englishName'),
                'order[flat.class]' => new RequestedOrderQueryParameter(property: 'flat.class'),
                'order[flat.englishName]' => new RequestedOrderQueryParameter(property: 'flat.englishName'),
                'order[flat.family]' => new RequestedOrderQueryParameter(property: 'flat.family'),
                'order[flat.spanishName]' => new RequestedOrderQueryParameter(property: 'flat.spanishName'),
                'order[flat.value]' => new RequestedOrderQueryParameter(property: 'flat.value'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[language.value]' => new RequestedOrderQueryParameter(property: 'language.value'),
                'order[location.region.value]' => new RequestedOrderQueryParameter(property: 'location.region.value'),
                'order[location.value]' => new RequestedOrderQueryParameter(property: 'location.value'),
                'order[reference]' => new RequestedOrderQueryParameter(property: 'reference'),
                'reference' => new UnaccentedQueryParameter(property: 'reference'),
            ],
        ),
        new GetCollection(
            uriTemplate: '/data/history/locations/{parentId}/animals',
            formats: ['jsonld' => 'application/ld+json', 'csv' => 'text/csv'],
            uriVariables: [
                'parentId' => new Link(
                    toProperty: 'location',
                    fromClass: Location::class,
                ),
            ],
            parameters: [
                'animal' => new UnaccentedQueryParameter(property: 'animal'),
                'chronologyLower' => new IntegerRangeQueryParameter(property: 'chronologyLower'),
                'chronologyLower[]' => new ArrayQueryParameter(property: 'chronologyLower', itemsSchema: ['type' => 'integer']),
                'chronologyUpper' => new IntegerRangeQueryParameter(property: 'chronologyUpper'),
                'chronologyUpper[]' => new ArrayQueryParameter(property: 'chronologyUpper', itemsSchema: ['type' => 'integer']),
                'createdBy.email' => new ExactStringQueryParameter(property: 'createdBy.email'),
                'createdBy.email[]' => new ArrayQueryParameter(property: 'createdBy.email'),
                'englishName' => new UnaccentedQueryParameter(property: 'englishName'),
                'exists[flat.family]' => new ExistsQueryParameter(property: 'flat.family'),
                'exists[flat.taxonomyId]' => new ExistsQueryParameter(property: 'flat.taxonomyId'),
                'exists[notes]' => new ExistsQueryParameter(property: 'notes'),
                'flat.class' => new ExactStringQueryParameter(property: 'flat.class'),
                'flat.class[]' => new ArrayQueryParameter(property: 'flat.class'),
                'flat.englishName' => new PartialStringQueryParameter(property: 'flat.englishName'),
                'flat.family' => new ExactStringQueryParameter(property: 'flat.family'),
                'flat.family[]' => new ArrayQueryParameter(property: 'flat.family'),
                'flat.spanishName' => new UnaccentedQueryParameter(property: 'flat.spanishName'),
                'flat.taxonomyId' => new IntegerExactQueryParameter(property: 'flat.taxonomyId'),
                'flat.taxonomyId[]' => new ArrayQueryParameter(property: 'flat.taxonomyId', itemsSchema: ['type' => 'integer']),
                'language' => new IriQueryParameter(property: 'language', targetClass: Language::class),
                'language[]' => new ArrayQueryParameter(property: 'language'),
                'location' => new IriQueryParameter(property: 'location', targetClass: Location::class),
                'location[]' => new ArrayQueryParameter(property: 'location'),
                'location.region' => new IriQueryParameter(property: 'location.region', targetClass: Region::class),
                'location.region[]' => new ArrayQueryParameter(property: 'location.region'),
                'location.region.value' => new UnaccentedQueryParameter(property: 'location.region.value'),
                'notes' => new UnaccentedQueryParameter(property: 'notes'),
                'order[animal]' => new RequestedOrderQueryParameter(property: 'animal'),
                'order[chronologyLower]' => new RequestedOrderQueryParameter(property: 'chronologyLower'),
                'order[chronologyUpper]' => new RequestedOrderQueryParameter(property: 'chronologyUpper'),
                'order[createdBy.email]' => new RequestedOrderQueryParameter(property: 'createdBy.email'),
                'order[englishName]' => new RequestedOrderQueryParameter(property: 'englishName'),
                'order[flat.class]' => new RequestedOrderQueryParameter(property: 'flat.class'),
                'order[flat.englishName]' => new RequestedOrderQueryParameter(property: 'flat.englishName'),
                'order[flat.family]' => new RequestedOrderQueryParameter(property: 'flat.family'),
                'order[flat.spanishName]' => new RequestedOrderQueryParameter(property: 'flat.spanishName'),
                'order[flat.value]' => new RequestedOrderQueryParameter(property: 'flat.value'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[language.value]' => new RequestedOrderQueryParameter(property: 'language.value'),
                'order[location.region.value]' => new RequestedOrderQueryParameter(property: 'location.region.value'),
                'order[location.value]' => new RequestedOrderQueryParameter(property: 'location.value'),
                'order[reference]' => new RequestedOrderQueryParameter(property: 'reference'),
                'reference' => new UnaccentedQueryParameter(property: 'reference'),
            ],
        ),
        new Post(
            uriTemplate: '/data/history/animals',
            securityPostDenormalize: 'is_granted("create", object)',
            validationContext: ['groups' => ['validation:history_animal:create']],
        ),
        new Patch(
            uriTemplate: '/data/history/animals/{id}',
            security: 'is_granted("update", object)',
        ),
        new Delete(
            uriTemplate: '/data/history/animals/{id}',
            security: 'is_granted("delete", object)',
        ),
        new GetAggregatedFeatureCollection(
            uriTemplate: '/features/history/animals.{_format}',
            typeName: 'mgr:history_locations',
            parentAccessor: 'location',
            entityTypeName: 'mgr:history_animals',
            propertyNames: ['id', 'value'],
            parameters: [
                'animal' => new UnaccentedQueryParameter(property: 'animal', hydra: false),
                'chronologyLower' => new IntegerRangeQueryParameter(property: 'chronologyLower', hydra: false),
                'chronologyLower[]' => new ArrayQueryParameter(property: 'chronologyLower', itemsSchema: ['type' => 'integer']),
                'chronologyUpper' => new IntegerRangeQueryParameter(property: 'chronologyUpper', hydra: false),
                'chronologyUpper[]' => new ArrayQueryParameter(property: 'chronologyUpper', itemsSchema: ['type' => 'integer']),
                'createdBy.email' => new ExactStringQueryParameter(property: 'createdBy.email', hydra: false),
                'createdBy.email[]' => new ArrayQueryParameter(property: 'createdBy.email'),
                'englishName' => new UnaccentedQueryParameter(property: 'englishName', hydra: false),
                'exists[flat.family]' => new ExistsQueryParameter(property: 'flat.family', hydra: false),
                'exists[flat.taxonomyId]' => new ExistsQueryParameter(property: 'flat.taxonomyId', hydra: false),
                'exists[notes]' => new ExistsQueryParameter(property: 'notes', hydra: false),
                'flat.class' => new ExactStringQueryParameter(property: 'flat.class', hydra: false),
                'flat.class[]' => new ArrayQueryParameter(property: 'flat.class'),
                'flat.englishName' => new PartialStringQueryParameter(property: 'flat.englishName', hydra: false),
                'flat.family' => new ExactStringQueryParameter(property: 'flat.family', hydra: false),
                'flat.family[]' => new ArrayQueryParameter(property: 'flat.family'),
                'flat.spanishName' => new UnaccentedQueryParameter(property: 'flat.spanishName', hydra: false),
                'flat.taxonomyId' => new IntegerExactQueryParameter(property: 'flat.taxonomyId', hydra: false),
                'flat.taxonomyId[]' => new ArrayQueryParameter(property: 'flat.taxonomyId', itemsSchema: ['type' => 'integer']),
                'language' => new IriQueryParameter(property: 'language', targetClass: Language::class, hydra: false),
                'language[]' => new ArrayQueryParameter(property: 'language'),
                'location' => new IriQueryParameter(property: 'location', targetClass: Location::class, hydra: false),
                'location[]' => new ArrayQueryParameter(property: 'location'),
                'location.region' => new IriQueryParameter(property: 'location.region', targetClass: Region::class, hydra: false),
                'location.region[]' => new ArrayQueryParameter(property: 'location.region'),
                'location.region.value' => new UnaccentedQueryParameter(property: 'location.region.value', hydra: false),
                'notes' => new UnaccentedQueryParameter(property: 'notes', hydra: false),
                'order[animal]' => new RequestedOrderQueryParameter(property: 'animal'),
                'order[chronologyLower]' => new RequestedOrderQueryParameter(property: 'chronologyLower'),
                'order[chronologyUpper]' => new RequestedOrderQueryParameter(property: 'chronologyUpper'),
                'order[createdBy.email]' => new RequestedOrderQueryParameter(property: 'createdBy.email'),
                'order[englishName]' => new RequestedOrderQueryParameter(property: 'englishName'),
                'order[flat.class]' => new RequestedOrderQueryParameter(property: 'flat.class'),
                'order[flat.englishName]' => new RequestedOrderQueryParameter(property: 'flat.englishName'),
                'order[flat.family]' => new RequestedOrderQueryParameter(property: 'flat.family'),
                'order[flat.spanishName]' => new RequestedOrderQueryParameter(property: 'flat.spanishName'),
                'order[flat.value]' => new RequestedOrderQueryParameter(property: 'flat.value'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[language.value]' => new RequestedOrderQueryParameter(property: 'language.value'),
                'order[location.region.value]' => new RequestedOrderQueryParameter(property: 'location.region.value'),
                'order[location.value]' => new RequestedOrderQueryParameter(property: 'location.value'),
                'order[reference]' => new RequestedOrderQueryParameter(property: 'reference'),
                'reference' => new UnaccentedQueryParameter(property: 'reference', hydra: false),
            ],
        ),
        new Get(
            uriTemplate: '/features/number_matched/history/animals',
            defaults: ['typeName' => 'mgr:history_locations', 'parentAccessor' => 'location'],
            normalizationContext: ['groups' => ['wfs_number_matched:read']],
            output: WfsGetFeatureCollectionNumberMatched::class,
            provider: GeoserverAggregatedNumberMatchedProvider::class,
            parameters: [
                'animal' => new UnaccentedQueryParameter(property: 'animal', hydra: false),
                'chronologyLower' => new IntegerRangeQueryParameter(property: 'chronologyLower', hydra: false),
                'chronologyLower[]' => new ArrayQueryParameter(property: 'chronologyLower', itemsSchema: ['type' => 'integer']),
                'chronologyUpper' => new IntegerRangeQueryParameter(property: 'chronologyUpper', hydra: false),
                'chronologyUpper[]' => new ArrayQueryParameter(property: 'chronologyUpper', itemsSchema: ['type' => 'integer']),
                'createdBy.email' => new ExactStringQueryParameter(property: 'createdBy.email', hydra: false),
                'createdBy.email[]' => new ArrayQueryParameter(property: 'createdBy.email'),
                'englishName' => new UnaccentedQueryParameter(property: 'englishName', hydra: false),
                'exists[flat.family]' => new ExistsQueryParameter(property: 'flat.family', hydra: false),
                'exists[flat.taxonomyId]' => new ExistsQueryParameter(property: 'flat.taxonomyId', hydra: false),
                'exists[notes]' => new ExistsQueryParameter(property: 'notes', hydra: false),
                'flat.class' => new ExactStringQueryParameter(property: 'flat.class', hydra: false),
                'flat.class[]' => new ArrayQueryParameter(property: 'flat.class'),
                'flat.englishName' => new PartialStringQueryParameter(property: 'flat.englishName', hydra: false),
                'flat.family' => new ExactStringQueryParameter(property: 'flat.family', hydra: false),
                'flat.family[]' => new ArrayQueryParameter(property: 'flat.family'),
                'flat.spanishName' => new UnaccentedQueryParameter(property: 'flat.spanishName', hydra: false),
                'flat.taxonomyId' => new IntegerExactQueryParameter(property: 'flat.taxonomyId', hydra: false),
                'flat.taxonomyId[]' => new ArrayQueryParameter(property: 'flat.taxonomyId', itemsSchema: ['type' => 'integer']),
                'language' => new IriQueryParameter(property: 'language', targetClass: Language::class, hydra: false),
                'language[]' => new ArrayQueryParameter(property: 'language'),
                'location' => new IriQueryParameter(property: 'location', targetClass: Location::class, hydra: false),
                'location[]' => new ArrayQueryParameter(property: 'location'),
                'location.region' => new IriQueryParameter(property: 'location.region', targetClass: Region::class, hydra: false),
                'location.region[]' => new ArrayQueryParameter(property: 'location.region'),
                'location.region.value' => new UnaccentedQueryParameter(property: 'location.region.value', hydra: false),
                'notes' => new UnaccentedQueryParameter(property: 'notes', hydra: false),
                'order[animal]' => new RequestedOrderQueryParameter(property: 'animal'),
                'order[chronologyLower]' => new RequestedOrderQueryParameter(property: 'chronologyLower'),
                'order[chronologyUpper]' => new RequestedOrderQueryParameter(property: 'chronologyUpper'),
                'order[createdBy.email]' => new RequestedOrderQueryParameter(property: 'createdBy.email'),
                'order[englishName]' => new RequestedOrderQueryParameter(property: 'englishName'),
                'order[flat.class]' => new RequestedOrderQueryParameter(property: 'flat.class'),
                'order[flat.englishName]' => new RequestedOrderQueryParameter(property: 'flat.englishName'),
                'order[flat.family]' => new RequestedOrderQueryParameter(property: 'flat.family'),
                'order[flat.spanishName]' => new RequestedOrderQueryParameter(property: 'flat.spanishName'),
                'order[flat.value]' => new RequestedOrderQueryParameter(property: 'flat.value'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[language.value]' => new RequestedOrderQueryParameter(property: 'language.value'),
                'order[location.region.value]' => new RequestedOrderQueryParameter(property: 'location.region.value'),
                'order[location.value]' => new RequestedOrderQueryParameter(property: 'location.value'),
                'order[reference]' => new RequestedOrderQueryParameter(property: 'reference'),
                'reference' => new UnaccentedQueryParameter(property: 'reference', hydra: false),
            ],
        ),
        new Get(
            uriTemplate: '/features/extent_matched/history/animals',
            defaults: ['typeName' => 'mgr:history_locations', 'parentAccessor' => 'location'],
            normalizationContext: ['groups' => ['wfs_extent_matched:read']],
            output: WfsGetFeatureCollectionExtentMatched::class,
            provider: GeoserverAggregatedExtentMatchedProvider::class,
            parameters: [
                'animal' => new UnaccentedQueryParameter(property: 'animal', hydra: false),
                'chronologyLower' => new IntegerRangeQueryParameter(property: 'chronologyLower', hydra: false),
                'chronologyLower[]' => new ArrayQueryParameter(property: 'chronologyLower', itemsSchema: ['type' => 'integer']),
                'chronologyUpper' => new IntegerRangeQueryParameter(property: 'chronologyUpper', hydra: false),
                'chronologyUpper[]' => new ArrayQueryParameter(property: 'chronologyUpper', itemsSchema: ['type' => 'integer']),
                'createdBy.email' => new ExactStringQueryParameter(property: 'createdBy.email', hydra: false),
                'createdBy.email[]' => new ArrayQueryParameter(property: 'createdBy.email'),
                'englishName' => new UnaccentedQueryParameter(property: 'englishName', hydra: false),
                'exists[flat.family]' => new ExistsQueryParameter(property: 'flat.family', hydra: false),
                'exists[flat.taxonomyId]' => new ExistsQueryParameter(property: 'flat.taxonomyId', hydra: false),
                'exists[notes]' => new ExistsQueryParameter(property: 'notes', hydra: false),
                'flat.class' => new ExactStringQueryParameter(property: 'flat.class', hydra: false),
                'flat.class[]' => new ArrayQueryParameter(property: 'flat.class'),
                'flat.englishName' => new PartialStringQueryParameter(property: 'flat.englishName', hydra: false),
                'flat.family' => new ExactStringQueryParameter(property: 'flat.family', hydra: false),
                'flat.family[]' => new ArrayQueryParameter(property: 'flat.family'),
                'flat.spanishName' => new UnaccentedQueryParameter(property: 'flat.spanishName', hydra: false),
                'flat.taxonomyId' => new IntegerExactQueryParameter(property: 'flat.taxonomyId', hydra: false),
                'flat.taxonomyId[]' => new ArrayQueryParameter(property: 'flat.taxonomyId', itemsSchema: ['type' => 'integer']),
                'language' => new IriQueryParameter(property: 'language', targetClass: Language::class, hydra: false),
                'language[]' => new ArrayQueryParameter(property: 'language'),
                'location' => new IriQueryParameter(property: 'location', targetClass: Location::class, hydra: false),
                'location[]' => new ArrayQueryParameter(property: 'location'),
                'location.region' => new IriQueryParameter(property: 'location.region', targetClass: Region::class, hydra: false),
                'location.region[]' => new ArrayQueryParameter(property: 'location.region'),
                'location.region.value' => new UnaccentedQueryParameter(property: 'location.region.value', hydra: false),
                'notes' => new UnaccentedQueryParameter(property: 'notes', hydra: false),
                'order[animal]' => new RequestedOrderQueryParameter(property: 'animal'),
                'order[chronologyLower]' => new RequestedOrderQueryParameter(property: 'chronologyLower'),
                'order[chronologyUpper]' => new RequestedOrderQueryParameter(property: 'chronologyUpper'),
                'order[createdBy.email]' => new RequestedOrderQueryParameter(property: 'createdBy.email'),
                'order[englishName]' => new RequestedOrderQueryParameter(property: 'englishName'),
                'order[flat.class]' => new RequestedOrderQueryParameter(property: 'flat.class'),
                'order[flat.englishName]' => new RequestedOrderQueryParameter(property: 'flat.englishName'),
                'order[flat.family]' => new RequestedOrderQueryParameter(property: 'flat.family'),
                'order[flat.spanishName]' => new RequestedOrderQueryParameter(property: 'flat.spanishName'),
                'order[flat.value]' => new RequestedOrderQueryParameter(property: 'flat.value'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[language.value]' => new RequestedOrderQueryParameter(property: 'language.value'),
                'order[location.region.value]' => new RequestedOrderQueryParameter(property: 'location.region.value'),
                'order[location.value]' => new RequestedOrderQueryParameter(property: 'location.value'),
                'order[reference]' => new RequestedOrderQueryParameter(property: 'reference'),
                'reference' => new UnaccentedQueryParameter(property: 'reference', hydra: false),
            ],
        ),
        new ExportFeatureCollection(
            uriTemplate: '/features/export/history/animals',
            typeName: 'mgr:history_animals',
            parameters: [
                'animal' => new UnaccentedQueryParameter(property: 'animal', hydra: false),
                'chronologyLower' => new IntegerRangeQueryParameter(property: 'chronologyLower', hydra: false),
                'chronologyLower[]' => new ArrayQueryParameter(property: 'chronologyLower', itemsSchema: ['type' => 'integer']),
                'chronologyUpper' => new IntegerRangeQueryParameter(property: 'chronologyUpper', hydra: false),
                'chronologyUpper[]' => new ArrayQueryParameter(property: 'chronologyUpper', itemsSchema: ['type' => 'integer']),
                'createdBy.email' => new ExactStringQueryParameter(property: 'createdBy.email', hydra: false),
                'createdBy.email[]' => new ArrayQueryParameter(property: 'createdBy.email'),
                'englishName' => new UnaccentedQueryParameter(property: 'englishName', hydra: false),
                'exists[flat.family]' => new ExistsQueryParameter(property: 'flat.family', hydra: false),
                'exists[flat.taxonomyId]' => new ExistsQueryParameter(property: 'flat.taxonomyId', hydra: false),
                'exists[notes]' => new ExistsQueryParameter(property: 'notes', hydra: false),
                'flat.class' => new ExactStringQueryParameter(property: 'flat.class', hydra: false),
                'flat.class[]' => new ArrayQueryParameter(property: 'flat.class'),
                'flat.englishName' => new PartialStringQueryParameter(property: 'flat.englishName', hydra: false),
                'flat.family' => new ExactStringQueryParameter(property: 'flat.family', hydra: false),
                'flat.family[]' => new ArrayQueryParameter(property: 'flat.family'),
                'flat.spanishName' => new UnaccentedQueryParameter(property: 'flat.spanishName', hydra: false),
                'flat.taxonomyId' => new IntegerExactQueryParameter(property: 'flat.taxonomyId', hydra: false),
                'flat.taxonomyId[]' => new ArrayQueryParameter(property: 'flat.taxonomyId', itemsSchema: ['type' => 'integer']),
                'language' => new IriQueryParameter(property: 'language', targetClass: Language::class, hydra: false),
                'language[]' => new ArrayQueryParameter(property: 'language'),
                'location' => new IriQueryParameter(property: 'location', targetClass: Location::class, hydra: false),
                'location[]' => new ArrayQueryParameter(property: 'location'),
                'location.region' => new IriQueryParameter(property: 'location.region', targetClass: Region::class, hydra: false),
                'location.region[]' => new ArrayQueryParameter(property: 'location.region'),
                'location.region.value' => new UnaccentedQueryParameter(property: 'location.region.value', hydra: false),
                'notes' => new UnaccentedQueryParameter(property: 'notes', hydra: false),
                'order[animal]' => new RequestedOrderQueryParameter(property: 'animal'),
                'order[chronologyLower]' => new RequestedOrderQueryParameter(property: 'chronologyLower'),
                'order[chronologyUpper]' => new RequestedOrderQueryParameter(property: 'chronologyUpper'),
                'order[createdBy.email]' => new RequestedOrderQueryParameter(property: 'createdBy.email'),
                'order[englishName]' => new RequestedOrderQueryParameter(property: 'englishName'),
                'order[flat.class]' => new RequestedOrderQueryParameter(property: 'flat.class'),
                'order[flat.englishName]' => new RequestedOrderQueryParameter(property: 'flat.englishName'),
                'order[flat.family]' => new RequestedOrderQueryParameter(property: 'flat.family'),
                'order[flat.spanishName]' => new RequestedOrderQueryParameter(property: 'flat.spanishName'),
                'order[flat.value]' => new RequestedOrderQueryParameter(property: 'flat.value'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[language.value]' => new RequestedOrderQueryParameter(property: 'language.value'),
                'order[location.region.value]' => new RequestedOrderQueryParameter(property: 'location.region.value'),
                'order[location.value]' => new RequestedOrderQueryParameter(property: 'location.value'),
                'order[reference]' => new RequestedOrderQueryParameter(property: 'reference'),
                'reference' => new UnaccentedQueryParameter(property: 'reference', hydra: false),
            ],
        ),
    ],
    normalizationContext: ['groups' => ['history_animal:acl:read']],
    denormalizationContext: ['groups' => ['history_animal:create']],
    order: ['id' => 'DESC'],
)]
class Animal
{
    #[ORM\Id,
        ORM\GeneratedValue(strategy: 'SEQUENCE'),
        ORM\Column(type: 'bigint', unique: true)]
    #[SequenceGenerator(sequenceName: 'history_cit_item_id_seq')]
    #[Groups([
        'history_animal:acl:read',
        'history_animal:export',
    ])]
    #[ApiProperty(required: true)]
    private int $id;

    #[ORM\ManyToOne(targetEntity: Language::class)]
    #[ORM\JoinColumn(name: 'age_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    #[Groups([
        'history_animal:acl:read',
        'history_animal:export',
        'history_animal:create',
    ])]
    #[ApiProperty(required: true)]
    private Language $language;

    #[ORM\Column(type: 'string')]
    #[Groups([
        'history_animal:acl:read',
        'history_animal:export',
        'history_animal:create',
    ])]
    #[Assert\NotBlank(groups: [
        'validation:history_animal:create',
    ])]
    private string $animal;

    #[ORM\Column(name: 'english_name', type: 'string')]
    #[Groups([
        'history_animal:acl:read',
        'history_animal:export',
        'history_animal:create',
    ])]
    #[Assert\NotBlank(groups: [
        'validation:history_animal:create',
    ])]
    private string $englishName;

    #[ORM\OneToOne(targetEntity: HistoryAnimalView::class, mappedBy: 'animal', fetch: 'LAZY')]
    #[Groups([
        'history_animal:acl:read',
        'history_animal:export',
    ])]
    private ?HistoryAnimalView $flat = null;

    #[ORM\ManyToOne(targetEntity: Location::class, inversedBy: 'animals')]
    #[ORM\JoinColumn(name: 'location_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    #[Groups([
        'history_animal:acl:read',
        'history_animal:export',
        'history_animal:create',
    ])]
    #[Assert\NotBlank(groups: [
        'validation:history_animal:create',
    ])]
    private Location $location;

    #[ORM\Column(type: 'smallint')]
    #[Groups([
        'history_animal:acl:read',
        'history_animal:export',
        'history_animal:create',
    ])]
    #[Assert\NotBlank(groups: [
        'validation:history_animal:create',
    ])]
    #[Assert\GreaterThanOrEqual(value: -32768, groups: ['validation:history_animal:create'])]
    #[AppAssert\IsLessThanOrEqualToCurrentYear(groups: ['validation:history_animal:create'])]
    #[Assert\LessThanOrEqual(propertyPath: 'chronologyUpper', groups: ['validation:history_animal:create'])]
    private int $chronologyLower;

    #[ORM\Column(type: 'smallint')]
    #[Groups([
        'history_animal:acl:read',
        'history_animal:export',
        'history_animal:create',
    ])]
    #[Assert\NotBlank(groups: [
        'validation:history_animal:create',
    ])]
    #[Assert\GreaterThanOrEqual(value: -32768, groups: ['validation:history_animal:create'])]
    #[AppAssert\IsLessThanOrEqualToCurrentYear(groups: ['validation:history_animal:create'])]
    #[Assert\GreaterThanOrEqual(propertyPath: 'chronologyLower', groups: ['validation:history_animal:create'])]
    private int $chronologyUpper;

    #[ORM\Column(type: 'string')]
    #[Groups([
        'history_animal:acl:read',
        'history_animal:export',
        'history_animal:create',
    ])]
    #[Assert\NotBlank(groups: [
        'validation:history_animal:create',
    ])]
    private string $reference;

    #[ORM\Column(type: 'string', nullable: true)]
    #[Groups([
        'history_animal:acl:read',
        'history_animal:export',
        'history_animal:create',
    ])]
    private ?string $notes;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'created_by_id', referencedColumnName: 'id', onDelete: 'RESTRICT')]
    #[Groups([
        'history_animal:acl:read',
    ])]
    private User $createdBy;

    #[ORM\ManyToOne(targetEntity: MediaObject::class)]
    #[ORM\JoinColumn(name: 'media_object_id', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
    #[Groups([
        'history_animal:acl:read',
        'history_animal:export',
    ])]
    private ?MediaObject $mediaObject = null;

    public function getId(): int
    {
        return $this->id;
    }

    public function getLanguage(): ?Language
    {
        return $this->language;
    }

    public function setLanguage(?Language $language): Animal
    {
        $this->language = $language;

        return $this;
    }

    public function getAnimal(): string
    {
        return $this->animal;
    }

    public function setAnimal(string $animal): Animal
    {
        $this->animal = mb_strtolower($animal);

        return $this;
    }

    public function getEnglishName(): string
    {
        return $this->englishName;
    }

    public function setEnglishName(string $englishName): Animal
    {
        $this->englishName = mb_strtolower($englishName);

        return $this;
    }

    public function getFlat(): ?HistoryAnimalView
    {
        return $this->flat;
    }

    public function getLocation(): Location
    {
        return $this->location;
    }

    public function setLocation(Location $location): Animal
    {
        $this->location = $location;

        return $this;
    }

    public function getChronologyLower(): int
    {
        return $this->chronologyLower;
    }

    public function setChronologyLower(int $chronologyLower): Animal
    {
        $this->chronologyLower = $chronologyLower;

        return $this;
    }

    public function getChronologyUpper(): int
    {
        return $this->chronologyUpper;
    }

    public function setChronologyUpper(int $chronologyUpper): Animal
    {
        $this->chronologyUpper = $chronologyUpper;

        return $this;
    }

    public function getReference(): string
    {
        return $this->reference;
    }

    public function setReference(string $reference): Animal
    {
        $this->reference = $reference;

        return $this;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function setNotes(?string $notes): Animal
    {
        $this->notes = $notes ?? null;

        return $this;
    }

    public function getCreatedBy(): User
    {
        return $this->createdBy;
    }

    public function setCreatedBy(User $createdBy): Animal
    {
        $this->createdBy = $createdBy;

        return $this;
    }

    public function getMediaObject(): ?MediaObject
    {
        return $this->mediaObject;
    }

    public function setMediaObject(?MediaObject $mediaObject): self
    {
        $this->mediaObject = $mediaObject;

        return $this;
    }
}
