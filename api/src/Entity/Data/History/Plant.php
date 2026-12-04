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
use App\Entity\Data\View\HistoryPlantView;
use App\Entity\Vocabulary\History\Language;
use App\Entity\Vocabulary\History\Location;
use App\Metadata\ExportFeatureCollection;
use App\Metadata\GetAggregatedFeatureCollection;
use App\Metadata\QueryParameter\ArrayQueryParameter;
use App\Metadata\QueryParameter\ExactStringQueryParameter;
use App\Metadata\QueryParameter\ExistsQueryParameter;
use App\Metadata\QueryParameter\IntegerExactQueryParameter;
use App\Metadata\QueryParameter\IntegerRangeQueryParameter;
use App\Metadata\QueryParameter\IriQueryParameter;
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
    name: 'history_plants'
)]
#[ApiResource(
    shortName: 'HistoryPlant',
    operations: [
        new Get(
            uriTemplate: '/data/history/plants/{id}',
        ),
        new GetCollection(
            uriTemplate: '/data/history/plants',
            formats: ['jsonld' => 'application/ld+json', 'csv' => 'text/csv'],
            parameters: [
                'chronologyLower' => new IntegerRangeQueryParameter(property: 'chronologyLower'),
                'chronologyLower[]' => new ArrayQueryParameter(property: 'chronologyLower', itemsSchema: ['type' => 'integer']),
                'chronologyUpper' => new IntegerRangeQueryParameter(property: 'chronologyUpper'),
                'chronologyUpper[]' => new ArrayQueryParameter(property: 'chronologyUpper', itemsSchema: ['type' => 'integer']),
                'createdBy.email' => new ExactStringQueryParameter(property: 'createdBy.email'),
                'createdBy.email[]' => new ArrayQueryParameter(property: 'createdBy.email'),
                'englishName' => new UnaccentedQueryParameter(property: 'englishName'),
                'exists[flat.taxonomyId]' => new ExistsQueryParameter(property: 'flat.taxonomyId'),
                'exists[notes]' => new ExistsQueryParameter(property: 'notes'),
                'flat.classId' => new IntegerExactQueryParameter(property: 'flat.classId'),
                'flat.classId[]' => new ArrayQueryParameter(property: 'flat.classId', itemsSchema: ['type' => 'integer']),
                'flat.familyId' => new IntegerExactQueryParameter(property: 'flat.familyId'),
                'flat.familyId[]' => new ArrayQueryParameter(property: 'flat.familyId', itemsSchema: ['type' => 'integer']),
                'flat.genusId' => new IntegerExactQueryParameter(property: 'flat.genusId'),
                'flat.genusId[]' => new ArrayQueryParameter(property: 'flat.genusId', itemsSchema: ['type' => 'integer']),
                'flat.taxonomyId' => new IntegerExactQueryParameter(property: 'flat.taxonomyId'),
                'flat.taxonomyId[]' => new ArrayQueryParameter(property: 'flat.taxonomyId', itemsSchema: ['type' => 'integer']),
                'language' => new IriQueryParameter(property: 'language', targetClass: Language::class),
                'language[]' => new ArrayQueryParameter(property: 'language'),
                'location' => new IriQueryParameter(property: 'location', targetClass: Location::class),
                'location[]' => new ArrayQueryParameter(property: 'location'),
                'location.region.value' => new UnaccentedQueryParameter(property: 'location.region.value'),
                'notes' => new UnaccentedQueryParameter(property: 'notes'),
                'order[chronologyLower]' => new RequestedOrderQueryParameter(property: 'chronologyLower'),
                'order[chronologyUpper]' => new RequestedOrderQueryParameter(property: 'chronologyUpper'),
                'order[createdBy.email]' => new RequestedOrderQueryParameter(property: 'createdBy.email'),
                'order[englishName]' => new RequestedOrderQueryParameter(property: 'englishName'),
                'order[flat.englishName]' => new RequestedOrderQueryParameter(property: 'flat.englishName'),
                'order[flat.value]' => new RequestedOrderQueryParameter(property: 'flat.value'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[language.value]' => new RequestedOrderQueryParameter(property: 'language.value'),
                'order[location.region.value]' => new RequestedOrderQueryParameter(property: 'location.region.value'),
                'order[location.value]' => new RequestedOrderQueryParameter(property: 'location.value'),
                'order[plant]' => new RequestedOrderQueryParameter(property: 'plant'),
                'order[reference]' => new RequestedOrderQueryParameter(property: 'reference'),
                'plant' => new UnaccentedQueryParameter(property: 'plant'),
                'reference' => new UnaccentedQueryParameter(property: 'reference'),
            ],
        ),
        new GetCollection(
            uriTemplate: '/data/history/locations/{parentId}/plants',
            formats: ['jsonld' => 'application/ld+json', 'csv' => 'text/csv'],
            uriVariables: [
                'parentId' => new Link(
                    toProperty: 'location',
                    fromClass: Location::class,
                ),
            ],
            parameters: [
                'chronologyLower' => new IntegerRangeQueryParameter(property: 'chronologyLower'),
                'chronologyLower[]' => new ArrayQueryParameter(property: 'chronologyLower', itemsSchema: ['type' => 'integer']),
                'chronologyUpper' => new IntegerRangeQueryParameter(property: 'chronologyUpper'),
                'chronologyUpper[]' => new ArrayQueryParameter(property: 'chronologyUpper', itemsSchema: ['type' => 'integer']),
                'createdBy.email' => new ExactStringQueryParameter(property: 'createdBy.email'),
                'createdBy.email[]' => new ArrayQueryParameter(property: 'createdBy.email'),
                'englishName' => new UnaccentedQueryParameter(property: 'englishName'),
                'exists[flat.taxonomyId]' => new ExistsQueryParameter(property: 'flat.taxonomyId'),
                'exists[notes]' => new ExistsQueryParameter(property: 'notes'),
                'flat.classId' => new IntegerExactQueryParameter(property: 'flat.classId'),
                'flat.classId[]' => new ArrayQueryParameter(property: 'flat.classId', itemsSchema: ['type' => 'integer']),
                'flat.familyId' => new IntegerExactQueryParameter(property: 'flat.familyId'),
                'flat.familyId[]' => new ArrayQueryParameter(property: 'flat.familyId', itemsSchema: ['type' => 'integer']),
                'flat.genusId' => new IntegerExactQueryParameter(property: 'flat.genusId'),
                'flat.genusId[]' => new ArrayQueryParameter(property: 'flat.genusId', itemsSchema: ['type' => 'integer']),
                'flat.taxonomyId' => new IntegerExactQueryParameter(property: 'flat.taxonomyId'),
                'flat.taxonomyId[]' => new ArrayQueryParameter(property: 'flat.taxonomyId', itemsSchema: ['type' => 'integer']),
                'language' => new IriQueryParameter(property: 'language', targetClass: Language::class),
                'language[]' => new ArrayQueryParameter(property: 'language'),
                'location' => new IriQueryParameter(property: 'location', targetClass: Location::class),
                'location[]' => new ArrayQueryParameter(property: 'location'),
                'location.region.value' => new UnaccentedQueryParameter(property: 'location.region.value'),
                'notes' => new UnaccentedQueryParameter(property: 'notes'),
                'order[chronologyLower]' => new RequestedOrderQueryParameter(property: 'chronologyLower'),
                'order[chronologyUpper]' => new RequestedOrderQueryParameter(property: 'chronologyUpper'),
                'order[createdBy.email]' => new RequestedOrderQueryParameter(property: 'createdBy.email'),
                'order[englishName]' => new RequestedOrderQueryParameter(property: 'englishName'),
                'order[flat.englishName]' => new RequestedOrderQueryParameter(property: 'flat.englishName'),
                'order[flat.value]' => new RequestedOrderQueryParameter(property: 'flat.value'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[language.value]' => new RequestedOrderQueryParameter(property: 'language.value'),
                'order[location.region.value]' => new RequestedOrderQueryParameter(property: 'location.region.value'),
                'order[location.value]' => new RequestedOrderQueryParameter(property: 'location.value'),
                'order[plant]' => new RequestedOrderQueryParameter(property: 'plant'),
                'order[reference]' => new RequestedOrderQueryParameter(property: 'reference'),
                'plant' => new UnaccentedQueryParameter(property: 'plant'),
                'reference' => new UnaccentedQueryParameter(property: 'reference'),
            ],
        ),
        new Post(
            uriTemplate: '/data/history/plants',
            formats: ['jsonld' => 'application/ld+json', 'csv' => 'text/csv'],
            securityPostDenormalize: 'is_granted("create", object)',
            validationContext: ['groups' => ['validation:history_plant:create']],
        ),
        new Patch(
            uriTemplate: '/data/history/plants/{id}',
            security: 'is_granted("update", object)',
        ),
        new Delete(
            uriTemplate: '/data/history/plants/{id}',
            security: 'is_granted("delete", object)',
        ),
        new GetAggregatedFeatureCollection(
            uriTemplate: '/features/history/plants.{_format}',
            typeName: 'mgr:history_locations',
            parentAccessor: 'location',
            entityTypeName: 'mgr:history_plants',
            propertyNames: ['id', 'value'],
            parameters: [
                'chronologyLower' => new IntegerRangeQueryParameter(property: 'chronologyLower', hydra: false),
                'chronologyLower[]' => new ArrayQueryParameter(property: 'chronologyLower', itemsSchema: ['type' => 'integer']),
                'chronologyUpper' => new IntegerRangeQueryParameter(property: 'chronologyUpper', hydra: false),
                'chronologyUpper[]' => new ArrayQueryParameter(property: 'chronologyUpper', itemsSchema: ['type' => 'integer']),
                'createdBy.email' => new ExactStringQueryParameter(property: 'createdBy.email', hydra: false),
                'createdBy.email[]' => new ArrayQueryParameter(property: 'createdBy.email'),
                'englishName' => new UnaccentedQueryParameter(property: 'englishName', hydra: false),
                'exists[flat.taxonomyId]' => new ExistsQueryParameter(property: 'flat.taxonomyId', hydra: false),
                'exists[notes]' => new ExistsQueryParameter(property: 'notes', hydra: false),
                'flat.classId' => new IntegerExactQueryParameter(property: 'flat.classId', hydra: false),
                'flat.classId[]' => new ArrayQueryParameter(property: 'flat.classId', itemsSchema: ['type' => 'integer']),
                'flat.familyId' => new IntegerExactQueryParameter(property: 'flat.familyId', hydra: false),
                'flat.familyId[]' => new ArrayQueryParameter(property: 'flat.familyId', itemsSchema: ['type' => 'integer']),
                'flat.genusId' => new IntegerExactQueryParameter(property: 'flat.genusId', hydra: false),
                'flat.genusId[]' => new ArrayQueryParameter(property: 'flat.genusId', itemsSchema: ['type' => 'integer']),
                'flat.taxonomyId' => new IntegerExactQueryParameter(property: 'flat.taxonomyId', hydra: false),
                'flat.taxonomyId[]' => new ArrayQueryParameter(property: 'flat.taxonomyId', itemsSchema: ['type' => 'integer']),
                'language' => new IriQueryParameter(property: 'language', targetClass: Language::class, hydra: false),
                'language[]' => new ArrayQueryParameter(property: 'language'),
                'location' => new IriQueryParameter(property: 'location', targetClass: Location::class, hydra: false),
                'location[]' => new ArrayQueryParameter(property: 'location'),
                'location.region.value' => new UnaccentedQueryParameter(property: 'location.region.value', hydra: false),
                'notes' => new UnaccentedQueryParameter(property: 'notes', hydra: false),
                'order[chronologyLower]' => new RequestedOrderQueryParameter(property: 'chronologyLower'),
                'order[chronologyUpper]' => new RequestedOrderQueryParameter(property: 'chronologyUpper'),
                'order[createdBy.email]' => new RequestedOrderQueryParameter(property: 'createdBy.email'),
                'order[englishName]' => new RequestedOrderQueryParameter(property: 'englishName'),
                'order[flat.englishName]' => new RequestedOrderQueryParameter(property: 'flat.englishName'),
                'order[flat.value]' => new RequestedOrderQueryParameter(property: 'flat.value'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[language.value]' => new RequestedOrderQueryParameter(property: 'language.value'),
                'order[location.region.value]' => new RequestedOrderQueryParameter(property: 'location.region.value'),
                'order[location.value]' => new RequestedOrderQueryParameter(property: 'location.value'),
                'order[plant]' => new RequestedOrderQueryParameter(property: 'plant'),
                'order[reference]' => new RequestedOrderQueryParameter(property: 'reference'),
                'plant' => new UnaccentedQueryParameter(property: 'plant', hydra: false),
                'reference' => new UnaccentedQueryParameter(property: 'reference', hydra: false),
            ],
        ),
        new Get(
            uriTemplate: '/features/number_matched/history/plants',
            defaults: ['typeName' => 'mgr:history_locations', 'parentAccessor' => 'location'],
            normalizationContext: ['groups' => ['wfs_number_matched:read']],
            output: WfsGetFeatureCollectionNumberMatched::class,
            provider: GeoserverAggregatedNumberMatchedProvider::class,
            parameters: [
                'chronologyLower' => new IntegerRangeQueryParameter(property: 'chronologyLower', hydra: false),
                'chronologyLower[]' => new ArrayQueryParameter(property: 'chronologyLower', itemsSchema: ['type' => 'integer']),
                'chronologyUpper' => new IntegerRangeQueryParameter(property: 'chronologyUpper', hydra: false),
                'chronologyUpper[]' => new ArrayQueryParameter(property: 'chronologyUpper', itemsSchema: ['type' => 'integer']),
                'createdBy.email' => new ExactStringQueryParameter(property: 'createdBy.email', hydra: false),
                'createdBy.email[]' => new ArrayQueryParameter(property: 'createdBy.email'),
                'englishName' => new UnaccentedQueryParameter(property: 'englishName', hydra: false),
                'exists[flat.taxonomyId]' => new ExistsQueryParameter(property: 'flat.taxonomyId', hydra: false),
                'exists[notes]' => new ExistsQueryParameter(property: 'notes', hydra: false),
                'flat.classId' => new IntegerExactQueryParameter(property: 'flat.classId', hydra: false),
                'flat.classId[]' => new ArrayQueryParameter(property: 'flat.classId', itemsSchema: ['type' => 'integer']),
                'flat.familyId' => new IntegerExactQueryParameter(property: 'flat.familyId', hydra: false),
                'flat.familyId[]' => new ArrayQueryParameter(property: 'flat.familyId', itemsSchema: ['type' => 'integer']),
                'flat.genusId' => new IntegerExactQueryParameter(property: 'flat.genusId', hydra: false),
                'flat.genusId[]' => new ArrayQueryParameter(property: 'flat.genusId', itemsSchema: ['type' => 'integer']),
                'flat.taxonomyId' => new IntegerExactQueryParameter(property: 'flat.taxonomyId', hydra: false),
                'flat.taxonomyId[]' => new ArrayQueryParameter(property: 'flat.taxonomyId', itemsSchema: ['type' => 'integer']),
                'language' => new IriQueryParameter(property: 'language', targetClass: Language::class, hydra: false),
                'language[]' => new ArrayQueryParameter(property: 'language'),
                'location' => new IriQueryParameter(property: 'location', targetClass: Location::class, hydra: false),
                'location[]' => new ArrayQueryParameter(property: 'location'),
                'location.region.value' => new UnaccentedQueryParameter(property: 'location.region.value', hydra: false),
                'notes' => new UnaccentedQueryParameter(property: 'notes', hydra: false),
                'order[chronologyLower]' => new RequestedOrderQueryParameter(property: 'chronologyLower'),
                'order[chronologyUpper]' => new RequestedOrderQueryParameter(property: 'chronologyUpper'),
                'order[createdBy.email]' => new RequestedOrderQueryParameter(property: 'createdBy.email'),
                'order[englishName]' => new RequestedOrderQueryParameter(property: 'englishName'),
                'order[flat.englishName]' => new RequestedOrderQueryParameter(property: 'flat.englishName'),
                'order[flat.value]' => new RequestedOrderQueryParameter(property: 'flat.value'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[language.value]' => new RequestedOrderQueryParameter(property: 'language.value'),
                'order[location.region.value]' => new RequestedOrderQueryParameter(property: 'location.region.value'),
                'order[location.value]' => new RequestedOrderQueryParameter(property: 'location.value'),
                'order[plant]' => new RequestedOrderQueryParameter(property: 'plant'),
                'order[reference]' => new RequestedOrderQueryParameter(property: 'reference'),
                'plant' => new UnaccentedQueryParameter(property: 'plant', hydra: false),
                'reference' => new UnaccentedQueryParameter(property: 'reference', hydra: false),
            ],
        ),
        new Get(
            uriTemplate: '/features/extent_matched/history/plants',
            defaults: ['typeName' => 'mgr:history_locations', 'parentAccessor' => 'location'],
            normalizationContext: ['groups' => ['wfs_extent_matched:read']],
            output: WfsGetFeatureCollectionExtentMatched::class,
            provider: GeoserverAggregatedExtentMatchedProvider::class,
            parameters: [
                'chronologyLower' => new IntegerRangeQueryParameter(property: 'chronologyLower', hydra: false),
                'chronologyLower[]' => new ArrayQueryParameter(property: 'chronologyLower', itemsSchema: ['type' => 'integer']),
                'chronologyUpper' => new IntegerRangeQueryParameter(property: 'chronologyUpper', hydra: false),
                'chronologyUpper[]' => new ArrayQueryParameter(property: 'chronologyUpper', itemsSchema: ['type' => 'integer']),
                'createdBy.email' => new ExactStringQueryParameter(property: 'createdBy.email', hydra: false),
                'createdBy.email[]' => new ArrayQueryParameter(property: 'createdBy.email'),
                'englishName' => new UnaccentedQueryParameter(property: 'englishName', hydra: false),
                'exists[flat.taxonomyId]' => new ExistsQueryParameter(property: 'flat.taxonomyId', hydra: false),
                'exists[notes]' => new ExistsQueryParameter(property: 'notes', hydra: false),
                'flat.classId' => new IntegerExactQueryParameter(property: 'flat.classId', hydra: false),
                'flat.classId[]' => new ArrayQueryParameter(property: 'flat.classId', itemsSchema: ['type' => 'integer']),
                'flat.familyId' => new IntegerExactQueryParameter(property: 'flat.familyId', hydra: false),
                'flat.familyId[]' => new ArrayQueryParameter(property: 'flat.familyId', itemsSchema: ['type' => 'integer']),
                'flat.genusId' => new IntegerExactQueryParameter(property: 'flat.genusId', hydra: false),
                'flat.genusId[]' => new ArrayQueryParameter(property: 'flat.genusId', itemsSchema: ['type' => 'integer']),
                'flat.taxonomyId' => new IntegerExactQueryParameter(property: 'flat.taxonomyId', hydra: false),
                'flat.taxonomyId[]' => new ArrayQueryParameter(property: 'flat.taxonomyId', itemsSchema: ['type' => 'integer']),
                'language' => new IriQueryParameter(property: 'language', targetClass: Language::class, hydra: false),
                'language[]' => new ArrayQueryParameter(property: 'language'),
                'location' => new IriQueryParameter(property: 'location', targetClass: Location::class, hydra: false),
                'location[]' => new ArrayQueryParameter(property: 'location'),
                'location.region.value' => new UnaccentedQueryParameter(property: 'location.region.value', hydra: false),
                'notes' => new UnaccentedQueryParameter(property: 'notes', hydra: false),
                'order[chronologyLower]' => new RequestedOrderQueryParameter(property: 'chronologyLower'),
                'order[chronologyUpper]' => new RequestedOrderQueryParameter(property: 'chronologyUpper'),
                'order[createdBy.email]' => new RequestedOrderQueryParameter(property: 'createdBy.email'),
                'order[englishName]' => new RequestedOrderQueryParameter(property: 'englishName'),
                'order[flat.englishName]' => new RequestedOrderQueryParameter(property: 'flat.englishName'),
                'order[flat.value]' => new RequestedOrderQueryParameter(property: 'flat.value'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[language.value]' => new RequestedOrderQueryParameter(property: 'language.value'),
                'order[location.region.value]' => new RequestedOrderQueryParameter(property: 'location.region.value'),
                'order[location.value]' => new RequestedOrderQueryParameter(property: 'location.value'),
                'order[plant]' => new RequestedOrderQueryParameter(property: 'plant'),
                'order[reference]' => new RequestedOrderQueryParameter(property: 'reference'),
                'plant' => new UnaccentedQueryParameter(property: 'plant', hydra: false),
                'reference' => new UnaccentedQueryParameter(property: 'reference', hydra: false),
            ],
        ),
        new ExportFeatureCollection(
            uriTemplate: '/features/export/history/plants',
            typeName: 'mgr:history_plants',
            parameters: [
                'chronologyLower' => new IntegerRangeQueryParameter(property: 'chronologyLower', hydra: false),
                'chronologyLower[]' => new ArrayQueryParameter(property: 'chronologyLower', itemsSchema: ['type' => 'integer']),
                'chronologyUpper' => new IntegerRangeQueryParameter(property: 'chronologyUpper', hydra: false),
                'chronologyUpper[]' => new ArrayQueryParameter(property: 'chronologyUpper', itemsSchema: ['type' => 'integer']),
                'createdBy.email' => new ExactStringQueryParameter(property: 'createdBy.email', hydra: false),
                'createdBy.email[]' => new ArrayQueryParameter(property: 'createdBy.email'),
                'englishName' => new UnaccentedQueryParameter(property: 'englishName', hydra: false),
                'exists[flat.taxonomyId]' => new ExistsQueryParameter(property: 'flat.taxonomyId', hydra: false),
                'exists[notes]' => new ExistsQueryParameter(property: 'notes', hydra: false),
                'flat.classId' => new IntegerExactQueryParameter(property: 'flat.classId', hydra: false),
                'flat.classId[]' => new ArrayQueryParameter(property: 'flat.classId', itemsSchema: ['type' => 'integer']),
                'flat.familyId' => new IntegerExactQueryParameter(property: 'flat.familyId', hydra: false),
                'flat.familyId[]' => new ArrayQueryParameter(property: 'flat.familyId', itemsSchema: ['type' => 'integer']),
                'flat.genusId' => new IntegerExactQueryParameter(property: 'flat.genusId', hydra: false),
                'flat.genusId[]' => new ArrayQueryParameter(property: 'flat.genusId', itemsSchema: ['type' => 'integer']),
                'flat.taxonomyId' => new IntegerExactQueryParameter(property: 'flat.taxonomyId', hydra: false),
                'flat.taxonomyId[]' => new ArrayQueryParameter(property: 'flat.taxonomyId', itemsSchema: ['type' => 'integer']),
                'language' => new IriQueryParameter(property: 'language', targetClass: Language::class, hydra: false),
                'language[]' => new ArrayQueryParameter(property: 'language'),
                'location' => new IriQueryParameter(property: 'location', targetClass: Location::class, hydra: false),
                'location[]' => new ArrayQueryParameter(property: 'location'),
                'location.region.value' => new UnaccentedQueryParameter(property: 'location.region.value', hydra: false),
                'notes' => new UnaccentedQueryParameter(property: 'notes', hydra: false),
                'order[chronologyLower]' => new RequestedOrderQueryParameter(property: 'chronologyLower'),
                'order[chronologyUpper]' => new RequestedOrderQueryParameter(property: 'chronologyUpper'),
                'order[createdBy.email]' => new RequestedOrderQueryParameter(property: 'createdBy.email'),
                'order[englishName]' => new RequestedOrderQueryParameter(property: 'englishName'),
                'order[flat.englishName]' => new RequestedOrderQueryParameter(property: 'flat.englishName'),
                'order[flat.value]' => new RequestedOrderQueryParameter(property: 'flat.value'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[language.value]' => new RequestedOrderQueryParameter(property: 'language.value'),
                'order[location.region.value]' => new RequestedOrderQueryParameter(property: 'location.region.value'),
                'order[location.value]' => new RequestedOrderQueryParameter(property: 'location.value'),
                'order[plant]' => new RequestedOrderQueryParameter(property: 'plant'),
                'order[reference]' => new RequestedOrderQueryParameter(property: 'reference'),
                'plant' => new UnaccentedQueryParameter(property: 'plant', hydra: false),
                'reference' => new UnaccentedQueryParameter(property: 'reference', hydra: false),
            ],
        ),
    ],
    normalizationContext: ['groups' => ['history_plant:acl:read']],
    denormalizationContext: ['groups' => ['history_plant:create']],
    order: ['id' => 'DESC'],
)]
class Plant
{
    #[ORM\Id,
        ORM\GeneratedValue(strategy: 'SEQUENCE'),
        ORM\Column(type: 'bigint', unique: true)]
    #[SequenceGenerator(sequenceName: 'history_cit_item_id_seq')]
    #[Groups([
        'history_plant:acl:read',
        'history_plant:export',
    ])]
    #[ApiProperty(required: true)]
    private int $id;

    #[ORM\ManyToOne(targetEntity: Language::class)]
    #[ORM\JoinColumn(name: 'age_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    #[Groups([
        'history_plant:acl:read',
        'history_plant:export',
        'history_plant:create',
    ])]
    #[ApiProperty(required: true)]
    private Language $language;

    #[ORM\Column(type: 'string')]
    #[Groups([
        'history_plant:acl:read',
        'history_plant:export',
        'history_plant:create',
    ])]
    #[Assert\NotBlank(groups: [
        'validation:history_plant:create',
    ])]
    private string $plant;

    #[ORM\Column(name: 'english_name', type: 'string')]
    #[Groups([
        'history_plant:acl:read',
        'history_plant:export',
        'history_plant:create',
    ])]
    #[Assert\NotBlank(groups: [
        'validation:history_plant:create',
    ])]
    private string $englishName;

    #[ORM\OneToOne(targetEntity: HistoryPlantView::class, mappedBy: 'plant', fetch: 'LAZY')]
    #[Groups([
        'history_plant:acl:read',
        'history_plant:export',
    ])]
    private ?HistoryPlantView $flat = null;

    #[ORM\ManyToOne(targetEntity: Location::class, inversedBy: 'plants')]
    #[ORM\JoinColumn(name: 'location_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    #[Groups([
        'history_plant:acl:read',
        'history_plant:export',
        'history_plant:create',
    ])]
    #[Assert\NotBlank(groups: [
        'validation:history_plant:create',
    ])]
    private Location $location;

    #[ORM\Column(type: 'smallint')]
    #[Groups([
        'history_plant:acl:read',
        'history_plant:export',
        'history_plant:create',
    ])]
    #[Assert\NotBlank(groups: [
        'validation:history_plant:create',
    ])]
    #[Assert\GreaterThanOrEqual(value: -32768, groups: ['validation:history_plant:create'])]
    #[AppAssert\IsLessThanOrEqualToCurrentYear(groups: ['validation:history_plant:create'])]
    #[Assert\LessThanOrEqual(propertyPath: 'chronologyUpper', groups: ['validation:history_plant:create'])]
    private int $chronologyLower;

    #[ORM\Column(type: 'smallint')]
    #[Groups([
        'history_plant:acl:read',
        'history_plant:export',
        'history_plant:create',
    ])]
    #[Assert\NotBlank(groups: [
        'validation:history_plant:create',
    ])]
    #[Assert\GreaterThanOrEqual(value: -32768, groups: ['validation:history_plant:create'])]
    #[AppAssert\IsLessThanOrEqualToCurrentYear(groups: ['validation:history_plant:create'])]
    #[Assert\GreaterThanOrEqual(propertyPath: 'chronologyLower', groups: ['validation:history_plant:create'])]
    private int $chronologyUpper;

    #[ORM\Column(type: 'string')]
    #[Groups([
        'history_plant:acl:read',
        'history_plant:export',
        'history_plant:create',
    ])]
    #[Assert\NotBlank(groups: [
        'validation:history_plant:create',
    ])]
    private string $reference;

    #[ORM\Column(type: 'string', nullable: true)]
    #[Groups([
        'history_plant:acl:read',
        'history_plant:export',
        'history_plant:create',
    ])]
    private ?string $notes;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'created_by_id', referencedColumnName: 'id', onDelete: 'RESTRICT')]
    #[Groups([
        'history_plant:acl:read',
    ])]
    private User $createdBy;

    #[ORM\ManyToOne(targetEntity: MediaObject::class)]
    #[ORM\JoinColumn(name: 'media_object_id', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
    #[Groups([
        'history_plant:acl:read',
        'history_plant:export',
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

    public function setLanguage(?Language $language): Plant
    {
        $this->language = $language;

        return $this;
    }

    public function getPlant(): string
    {
        return $this->plant;
    }

    public function setPlant(string $plant): Plant
    {
        $this->plant = mb_strtolower($plant);

        return $this;
    }

    public function getEnglishName(): string
    {
        return $this->englishName;
    }

    public function setEnglishName(string $englishName): Plant
    {
        $this->englishName = mb_strtolower($englishName);

        return $this;
    }

    public function getFlat(): ?HistoryPlantView
    {
        return $this->flat;
    }

    public function getLocation(): Location
    {
        return $this->location;
    }

    public function setLocation(Location $location): Plant
    {
        $this->location = $location;

        return $this;
    }

    public function getChronologyLower(): int
    {
        return $this->chronologyLower;
    }

    public function setChronologyLower(int $chronologyLower): Plant
    {
        $this->chronologyLower = $chronologyLower;

        return $this;
    }

    public function getChronologyUpper(): int
    {
        return $this->chronologyUpper;
    }

    public function setChronologyUpper(int $chronologyUpper): Plant
    {
        $this->chronologyUpper = $chronologyUpper;

        return $this;
    }

    public function getReference(): string
    {
        return $this->reference;
    }

    public function setReference(string $reference): Plant
    {
        $this->reference = $reference;

        return $this;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function setNotes(?string $notes): Plant
    {
        $this->notes = $notes ?? null;

        return $this;
    }

    public function getCreatedBy(): User
    {
        return $this->createdBy;
    }

    public function setCreatedBy(User $createdBy): Plant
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
