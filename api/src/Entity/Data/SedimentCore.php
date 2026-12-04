<?php

namespace App\Entity\Data;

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
use App\Entity\Data\Join\MediaObject\MediaObjectSedimentCore;
use App\Entity\Data\Join\SedimentCoreDepth;
use App\Entity\Data\View\Code\SedimentCoreCodeView;
use App\Entity\Vocabulary\MediaObject\Type as MediaObjectType;
use App\Metadata\ExportFeatureCollection;
use App\Metadata\GetAggregatedFeatureCollection;
use App\Metadata\QueryParameter\ArrayQueryParameter;
use App\Metadata\QueryParameter\BooleanQueryParameter;
use App\Metadata\QueryParameter\DateTimeRangeQueryParameter;
use App\Metadata\QueryParameter\ExactStringQueryParameter;
use App\Metadata\QueryParameter\ExistsQueryParameter;
use App\Metadata\QueryParameter\IntegerRangeQueryParameter;
use App\Metadata\QueryParameter\IriQueryParameter;
use App\Metadata\QueryParameter\PartialStringQueryParameter;
use App\Metadata\QueryParameter\RequestedOrderQueryParameter;
use App\Metadata\QueryParameter\UnaccentedQueryParameter;
use App\State\GeoserverAggregatedExtentMatchedProvider;
use App\State\GeoserverAggregatedNumberMatchedProvider;
use App\Validator as AppAssert;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\Mapping\Entity;
use Doctrine\ORM\Mapping\SequenceGenerator;
use Doctrine\ORM\Mapping\Table;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[Entity]
#[Table(
    name: 'sediment_cores',
)]
#[ORM\UniqueConstraint(columns: ['site_id', 'year', 'number'])]
#[ORM\HasLifecycleCallbacks]
#[ApiResource(
    operations: [
        new Get(
            uriTemplate: '/data/sediment_cores/{id}',
        ),
        new GetCollection(
            uriTemplate: '/data/sediment_cores',
            formats: ['jsonld' => 'application/ld+json', 'csv' => 'text/csv'],
            parameters: [
                // ------ mediaObject subresource (prefix: `mediaObjects.mediaObject`)
                'exists[mediaObjects.mediaObject.description]' => new ExistsQueryParameter(property: 'mediaObjects.mediaObject.description'),
                'mediaObjects.mediaObject.description' => new UnaccentedQueryParameter(property: 'mediaObjects.mediaObject.description'),
                'mediaObjects.mediaObject.mimeType' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.mimeType'),
                'mediaObjects.mediaObject.originalFilename' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.originalFilename'),
                'mediaObjects.mediaObject.public' => new BooleanQueryParameter(property: 'mediaObjects.mediaObject.public'),
                'mediaObjects.mediaObject.sha256' => new ExactStringQueryParameter(property: 'mediaObjects.mediaObject.sha256'),
                'mediaObjects.mediaObject.sha256[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.sha256'),
                'mediaObjects.mediaObject.size' => new IntegerRangeQueryParameter(property: 'mediaObjects.mediaObject.size', hydra: false),
                'mediaObjects.mediaObject.size[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.size', itemsSchema: ['type' => 'integer']),
                'mediaObjects.mediaObject.type' => new IriQueryParameter(property: 'mediaObjects.mediaObject.type', targetClass: MediaObjectType::class),
                'mediaObjects.mediaObject.type.group' => new ExactStringQueryParameter(property: 'mediaObjects.mediaObject.type.group'),
                'mediaObjects.mediaObject.type.group[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.type.group'),
                'mediaObjects.mediaObject.type[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.type'),
                'mediaObjects.mediaObject.uploadDate' => new DateTimeRangeQueryParameter(property: 'mediaObjects.mediaObject.uploadDate'),
                'mediaObjects.mediaObject.uploadDate[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.uploadDate'),
                'mediaObjects.mediaObject.uploadedBy.email' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.uploadedBy.email'),
                // ------
                'description' => new UnaccentedQueryParameter(property: 'description'),
                'exists[mediaObjects]' => new ExistsQueryParameter(property: 'mediaObjects'),
                'number' => new IntegerRangeQueryParameter(property: 'number'),
                'number[]' => new ArrayQueryParameter(property: 'number', itemsSchema: ['type' => 'integer']),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[number]' => new RequestedOrderQueryParameter(property: 'number'),
                'order[site.code]' => new RequestedOrderQueryParameter(property: 'site.code'),
                'order[year]' => new RequestedOrderQueryParameter(property: 'year'),
                'search' => new QueryParameter(
                    filter: 'app.filter.sediment_core_code_search',
                    property: 'codeView.code',
                ),
                'sedimentCoreDepths.stratigraphicUnit' => new IriQueryParameter(property: 'sedimentCoreDepths.stratigraphicUnit', targetClass: SamplingStratigraphicUnit::class),
                'sedimentCoreDepths.stratigraphicUnit[]' => new ArrayQueryParameter(property: 'sedimentCoreDepths.stratigraphicUnit'),
                'site' => new IriQueryParameter(property: 'site', targetClass: SamplingSite::class),
                'site[]' => new ArrayQueryParameter(property: 'site'),
                'year' => new IntegerRangeQueryParameter(property: 'year'),
                'year[]' => new ArrayQueryParameter(property: 'year', itemsSchema: ['type' => 'integer']),
            ],
        ),
        new GetCollection(
            uriTemplate: '/data/sampling_sites/{parentId}/sediment_cores',
            formats: ['jsonld' => 'application/ld+json', 'csv' => 'text/csv'],
            uriVariables: [
                'parentId' => new Link(
                    toProperty: 'site',
                    fromClass: SamplingSite::class,
                ),
            ],
            parameters: [
                // ------ mediaObject subresource (prefix: `mediaObjects.mediaObject`)
                'exists[mediaObjects.mediaObject.description]' => new ExistsQueryParameter(property: 'mediaObjects.mediaObject.description'),
                'mediaObjects.mediaObject.description' => new UnaccentedQueryParameter(property: 'mediaObjects.mediaObject.description'),
                'mediaObjects.mediaObject.mimeType' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.mimeType'),
                'mediaObjects.mediaObject.originalFilename' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.originalFilename'),
                'mediaObjects.mediaObject.public' => new BooleanQueryParameter(property: 'mediaObjects.mediaObject.public'),
                'mediaObjects.mediaObject.sha256' => new ExactStringQueryParameter(property: 'mediaObjects.mediaObject.sha256'),
                'mediaObjects.mediaObject.sha256[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.sha256'),
                'mediaObjects.mediaObject.size' => new IntegerRangeQueryParameter(property: 'mediaObjects.mediaObject.size', hydra: false),
                'mediaObjects.mediaObject.size[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.size', itemsSchema: ['type' => 'integer']),
                'mediaObjects.mediaObject.type' => new IriQueryParameter(property: 'mediaObjects.mediaObject.type', targetClass: MediaObjectType::class),
                'mediaObjects.mediaObject.type.group' => new ExactStringQueryParameter(property: 'mediaObjects.mediaObject.type.group'),
                'mediaObjects.mediaObject.type.group[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.type.group'),
                'mediaObjects.mediaObject.type[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.type'),
                'mediaObjects.mediaObject.uploadDate' => new DateTimeRangeQueryParameter(property: 'mediaObjects.mediaObject.uploadDate'),
                'mediaObjects.mediaObject.uploadDate[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.uploadDate'),
                'mediaObjects.mediaObject.uploadedBy.email' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.uploadedBy.email'),
                // ------
                'description' => new UnaccentedQueryParameter(property: 'description'),
                'exists[mediaObjects]' => new ExistsQueryParameter(property: 'mediaObjects'),
                'number' => new IntegerRangeQueryParameter(property: 'number'),
                'number[]' => new ArrayQueryParameter(property: 'number', itemsSchema: ['type' => 'integer']),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[number]' => new RequestedOrderQueryParameter(property: 'number'),
                'order[site.code]' => new RequestedOrderQueryParameter(property: 'site.code'),
                'order[year]' => new RequestedOrderQueryParameter(property: 'year'),
                'search' => new QueryParameter(
                    filter: 'app.filter.sediment_core_code_search',
                    property: 'codeView.code',
                ),
                'sedimentCoreDepths.stratigraphicUnit' => new IriQueryParameter(property: 'sedimentCoreDepths.stratigraphicUnit', targetClass: SamplingStratigraphicUnit::class),
                'sedimentCoreDepths.stratigraphicUnit[]' => new ArrayQueryParameter(property: 'sedimentCoreDepths.stratigraphicUnit'),
                'site' => new IriQueryParameter(property: 'site', targetClass: SamplingSite::class),
                'site[]' => new ArrayQueryParameter(property: 'site'),
                'year' => new IntegerRangeQueryParameter(property: 'year'),
                'year[]' => new ArrayQueryParameter(property: 'year', itemsSchema: ['type' => 'integer']),
            ],
        ),
        new Post(
            uriTemplate: '/data/sediment_cores',
            securityPostDenormalize: 'is_granted("create", object)',
            validationContext: ['groups' => ['validation:sediment_core:create']],
        ),
        new Patch(
            uriTemplate: '/data/sediment_cores/{id}',
            security: 'is_granted("update", object)',
        ),
        new Delete(
            uriTemplate: '/data/sediment_cores/{id}',
            security: 'is_granted("delete", object)',
        ),

        // Aggregated WFS Feature Collection (grouped by parent site)
        new GetAggregatedFeatureCollection(
            uriTemplate: '/features/sediment_cores.{_format}',
            typeName: 'mgr:sampling_sites',
            parentAccessor: 'site',
            entityTypeName: 'mgr:sediment_cores',
            propertyNames: ['id', 'code', 'name'],
            parameters: [
                // ------ mediaObject subresource (prefix: `mediaObjects.mediaObject`)
                'exists[mediaObjects.mediaObject.description]' => new ExistsQueryParameter(property: 'mediaObjects.mediaObject.description', hydra: false),
                'mediaObjects.mediaObject.description' => new UnaccentedQueryParameter(property: 'mediaObjects.mediaObject.description', hydra: false),
                'mediaObjects.mediaObject.mimeType' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.mimeType', hydra: false),
                'mediaObjects.mediaObject.originalFilename' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.originalFilename', hydra: false),
                'mediaObjects.mediaObject.public' => new BooleanQueryParameter(property: 'mediaObjects.mediaObject.public', hydra: false),
                'mediaObjects.mediaObject.sha256' => new ExactStringQueryParameter(property: 'mediaObjects.mediaObject.sha256', hydra: false),
                'mediaObjects.mediaObject.sha256[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.sha256'),
                'mediaObjects.mediaObject.size' => new IntegerRangeQueryParameter(property: 'mediaObjects.mediaObject.size', hydra: false),
                'mediaObjects.mediaObject.size[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.size', itemsSchema: ['type' => 'integer']),
                'mediaObjects.mediaObject.type' => new IriQueryParameter(property: 'mediaObjects.mediaObject.type', targetClass: MediaObjectType::class, hydra: false),
                'mediaObjects.mediaObject.type.group' => new ExactStringQueryParameter(property: 'mediaObjects.mediaObject.type.group', hydra: false),
                'mediaObjects.mediaObject.type.group[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.type.group'),
                'mediaObjects.mediaObject.type[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.type'),
                'mediaObjects.mediaObject.uploadDate' => new DateTimeRangeQueryParameter(property: 'mediaObjects.mediaObject.uploadDate', hydra: false),
                'mediaObjects.mediaObject.uploadDate[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.uploadDate'),
                'mediaObjects.mediaObject.uploadedBy.email' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.uploadedBy.email', hydra: false),
                // ------
                'description' => new UnaccentedQueryParameter(property: 'description', hydra: false),
                'exists[mediaObjects]' => new ExistsQueryParameter(property: 'mediaObjects', hydra: false),
                'number' => new IntegerRangeQueryParameter(property: 'number', hydra: false),
                'number[]' => new ArrayQueryParameter(property: 'number', itemsSchema: ['type' => 'integer']),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[number]' => new RequestedOrderQueryParameter(property: 'number'),
                'order[site.code]' => new RequestedOrderQueryParameter(property: 'site.code'),
                'order[year]' => new RequestedOrderQueryParameter(property: 'year'),
                'search' => new QueryParameter(
                    filter: 'app.filter.sediment_core_code_search',
                    property: 'codeView.code',
                    hydra: false,
                ),
                'sedimentCoreDepths.stratigraphicUnit' => new IriQueryParameter(property: 'sedimentCoreDepths.stratigraphicUnit', targetClass: SamplingStratigraphicUnit::class, hydra: false),
                'sedimentCoreDepths.stratigraphicUnit[]' => new ArrayQueryParameter(property: 'sedimentCoreDepths.stratigraphicUnit'),
                'site' => new IriQueryParameter(property: 'site', targetClass: SamplingSite::class, hydra: false),
                'site[]' => new ArrayQueryParameter(property: 'site'),
                'year' => new IntegerRangeQueryParameter(property: 'year', hydra: false),
                'year[]' => new ArrayQueryParameter(property: 'year', itemsSchema: ['type' => 'integer']),
            ],
        ),

        // Number of matched features (aggregated)
        new Get(
            uriTemplate: '/features/number_matched/sediment_cores',
            defaults: ['typeName' => 'mgr:sampling_sites', 'parentAccessor' => 'site'],
            normalizationContext: ['groups' => ['wfs_number_matched:read']],
            output: WfsGetFeatureCollectionNumberMatched::class,
            provider: GeoserverAggregatedNumberMatchedProvider::class,
            parameters: [
                // ------ mediaObject subresource (prefix: `mediaObjects.mediaObject`)
                'exists[mediaObjects.mediaObject.description]' => new ExistsQueryParameter(property: 'mediaObjects.mediaObject.description', hydra: false),
                'mediaObjects.mediaObject.description' => new UnaccentedQueryParameter(property: 'mediaObjects.mediaObject.description', hydra: false),
                'mediaObjects.mediaObject.mimeType' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.mimeType', hydra: false),
                'mediaObjects.mediaObject.originalFilename' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.originalFilename', hydra: false),
                'mediaObjects.mediaObject.public' => new BooleanQueryParameter(property: 'mediaObjects.mediaObject.public', hydra: false),
                'mediaObjects.mediaObject.sha256' => new ExactStringQueryParameter(property: 'mediaObjects.mediaObject.sha256', hydra: false),
                'mediaObjects.mediaObject.sha256[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.sha256'),
                'mediaObjects.mediaObject.size' => new IntegerRangeQueryParameter(property: 'mediaObjects.mediaObject.size', hydra: false),
                'mediaObjects.mediaObject.size[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.size', itemsSchema: ['type' => 'integer']),
                'mediaObjects.mediaObject.type' => new IriQueryParameter(property: 'mediaObjects.mediaObject.type', targetClass: MediaObjectType::class, hydra: false),
                'mediaObjects.mediaObject.type.group' => new ExactStringQueryParameter(property: 'mediaObjects.mediaObject.type.group', hydra: false),
                'mediaObjects.mediaObject.type.group[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.type.group'),
                'mediaObjects.mediaObject.type[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.type'),
                'mediaObjects.mediaObject.uploadDate' => new DateTimeRangeQueryParameter(property: 'mediaObjects.mediaObject.uploadDate', hydra: false),
                'mediaObjects.mediaObject.uploadDate[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.uploadDate'),
                'mediaObjects.mediaObject.uploadedBy.email' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.uploadedBy.email', hydra: false),
                // ------
                'description' => new UnaccentedQueryParameter(property: 'description', hydra: false),
                'exists[mediaObjects]' => new ExistsQueryParameter(property: 'mediaObjects', hydra: false),
                'number' => new IntegerRangeQueryParameter(property: 'number', hydra: false),
                'number[]' => new ArrayQueryParameter(property: 'number', itemsSchema: ['type' => 'integer']),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[number]' => new RequestedOrderQueryParameter(property: 'number'),
                'order[site.code]' => new RequestedOrderQueryParameter(property: 'site.code'),
                'order[year]' => new RequestedOrderQueryParameter(property: 'year'),
                'search' => new QueryParameter(
                    filter: 'app.filter.sediment_core_code_search',
                    property: 'codeView.code',
                    hydra: false,
                ),
                'sedimentCoreDepths.stratigraphicUnit' => new IriQueryParameter(property: 'sedimentCoreDepths.stratigraphicUnit', targetClass: SamplingStratigraphicUnit::class, hydra: false),
                'sedimentCoreDepths.stratigraphicUnit[]' => new ArrayQueryParameter(property: 'sedimentCoreDepths.stratigraphicUnit'),
                'site' => new IriQueryParameter(property: 'site', targetClass: SamplingSite::class, hydra: false),
                'site[]' => new ArrayQueryParameter(property: 'site'),
                'year' => new IntegerRangeQueryParameter(property: 'year', hydra: false),
                'year[]' => new ArrayQueryParameter(property: 'year', itemsSchema: ['type' => 'integer']),
            ],
        ),

        // Bounding box extent of matched features (aggregated)
        new Get(
            uriTemplate: '/features/extent_matched/sediment_cores',
            defaults: ['typeName' => 'mgr:sampling_sites', 'parentAccessor' => 'site'],
            normalizationContext: ['groups' => ['wfs_extent_matched:read']],
            output: WfsGetFeatureCollectionExtentMatched::class,
            provider: GeoserverAggregatedExtentMatchedProvider::class,
            parameters: [
                // ------ mediaObject subresource (prefix: `mediaObjects.mediaObject`)
                'exists[mediaObjects.mediaObject.description]' => new ExistsQueryParameter(property: 'mediaObjects.mediaObject.description', hydra: false),
                'mediaObjects.mediaObject.description' => new UnaccentedQueryParameter(property: 'mediaObjects.mediaObject.description', hydra: false),
                'mediaObjects.mediaObject.mimeType' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.mimeType', hydra: false),
                'mediaObjects.mediaObject.originalFilename' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.originalFilename', hydra: false),
                'mediaObjects.mediaObject.public' => new BooleanQueryParameter(property: 'mediaObjects.mediaObject.public', hydra: false),
                'mediaObjects.mediaObject.sha256' => new ExactStringQueryParameter(property: 'mediaObjects.mediaObject.sha256', hydra: false),
                'mediaObjects.mediaObject.sha256[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.sha256'),
                'mediaObjects.mediaObject.size' => new IntegerRangeQueryParameter(property: 'mediaObjects.mediaObject.size', hydra: false),
                'mediaObjects.mediaObject.size[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.size', itemsSchema: ['type' => 'integer']),
                'mediaObjects.mediaObject.type' => new IriQueryParameter(property: 'mediaObjects.mediaObject.type', targetClass: MediaObjectType::class, hydra: false),
                'mediaObjects.mediaObject.type.group' => new ExactStringQueryParameter(property: 'mediaObjects.mediaObject.type.group', hydra: false),
                'mediaObjects.mediaObject.type.group[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.type.group'),
                'mediaObjects.mediaObject.type[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.type'),
                'mediaObjects.mediaObject.uploadDate' => new DateTimeRangeQueryParameter(property: 'mediaObjects.mediaObject.uploadDate', hydra: false),
                'mediaObjects.mediaObject.uploadDate[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.uploadDate'),
                'mediaObjects.mediaObject.uploadedBy.email' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.uploadedBy.email', hydra: false),
                // ------
                'description' => new UnaccentedQueryParameter(property: 'description', hydra: false),
                'exists[mediaObjects]' => new ExistsQueryParameter(property: 'mediaObjects', hydra: false),
                'number' => new IntegerRangeQueryParameter(property: 'number', hydra: false),
                'number[]' => new ArrayQueryParameter(property: 'number', itemsSchema: ['type' => 'integer']),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[number]' => new RequestedOrderQueryParameter(property: 'number'),
                'order[site.code]' => new RequestedOrderQueryParameter(property: 'site.code'),
                'order[year]' => new RequestedOrderQueryParameter(property: 'year'),
                'search' => new QueryParameter(
                    filter: 'app.filter.sediment_core_code_search',
                    property: 'codeView.code',
                    hydra: false,
                ),
                'sedimentCoreDepths.stratigraphicUnit' => new IriQueryParameter(property: 'sedimentCoreDepths.stratigraphicUnit', targetClass: SamplingStratigraphicUnit::class, hydra: false),
                'sedimentCoreDepths.stratigraphicUnit[]' => new ArrayQueryParameter(property: 'sedimentCoreDepths.stratigraphicUnit'),
                'site' => new IriQueryParameter(property: 'site', targetClass: SamplingSite::class, hydra: false),
                'site[]' => new ArrayQueryParameter(property: 'site'),
                'year' => new IntegerRangeQueryParameter(property: 'year', hydra: false),
                'year[]' => new ArrayQueryParameter(property: 'year', itemsSchema: ['type' => 'integer']),
            ],
        ),

        // Export feature collection
        new ExportFeatureCollection(
            uriTemplate: '/features/export/sediment_cores',
            typeName: 'mgr:sediment_cores',
            parameters: [
                // ------ mediaObject subresource (prefix: `mediaObjects.mediaObject`)
                'exists[mediaObjects.mediaObject.description]' => new ExistsQueryParameter(property: 'mediaObjects.mediaObject.description', hydra: false),
                'mediaObjects.mediaObject.description' => new UnaccentedQueryParameter(property: 'mediaObjects.mediaObject.description', hydra: false),
                'mediaObjects.mediaObject.mimeType' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.mimeType', hydra: false),
                'mediaObjects.mediaObject.originalFilename' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.originalFilename', hydra: false),
                'mediaObjects.mediaObject.public' => new BooleanQueryParameter(property: 'mediaObjects.mediaObject.public', hydra: false),
                'mediaObjects.mediaObject.sha256' => new ExactStringQueryParameter(property: 'mediaObjects.mediaObject.sha256', hydra: false),
                'mediaObjects.mediaObject.sha256[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.sha256'),
                'mediaObjects.mediaObject.size' => new IntegerRangeQueryParameter(property: 'mediaObjects.mediaObject.size', hydra: false),
                'mediaObjects.mediaObject.size[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.size', itemsSchema: ['type' => 'integer']),
                'mediaObjects.mediaObject.type' => new IriQueryParameter(property: 'mediaObjects.mediaObject.type', targetClass: MediaObjectType::class, hydra: false),
                'mediaObjects.mediaObject.type.group' => new ExactStringQueryParameter(property: 'mediaObjects.mediaObject.type.group', hydra: false),
                'mediaObjects.mediaObject.type.group[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.type.group'),
                'mediaObjects.mediaObject.type[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.type'),
                'mediaObjects.mediaObject.uploadDate' => new DateTimeRangeQueryParameter(property: 'mediaObjects.mediaObject.uploadDate', hydra: false),
                'mediaObjects.mediaObject.uploadDate[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.uploadDate'),
                'mediaObjects.mediaObject.uploadedBy.email' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.uploadedBy.email', hydra: false),
                // ------
                'description' => new UnaccentedQueryParameter(property: 'description', hydra: false),
                'exists[mediaObjects]' => new ExistsQueryParameter(property: 'mediaObjects', hydra: false),
                'number' => new IntegerRangeQueryParameter(property: 'number', hydra: false),
                'number[]' => new ArrayQueryParameter(property: 'number', itemsSchema: ['type' => 'integer']),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[number]' => new RequestedOrderQueryParameter(property: 'number'),
                'order[site.code]' => new RequestedOrderQueryParameter(property: 'site.code'),
                'order[year]' => new RequestedOrderQueryParameter(property: 'year'),
                'search' => new QueryParameter(
                    filter: 'app.filter.sediment_core_code_search',
                    property: 'codeView.code',
                    hydra: false,
                ),
                'sedimentCoreDepths.stratigraphicUnit' => new IriQueryParameter(property: 'sedimentCoreDepths.stratigraphicUnit', targetClass: SamplingStratigraphicUnit::class, hydra: false),
                'sedimentCoreDepths.stratigraphicUnit[]' => new ArrayQueryParameter(property: 'sedimentCoreDepths.stratigraphicUnit'),
                'site' => new IriQueryParameter(property: 'site', targetClass: SamplingSite::class, hydra: false),
                'site[]' => new ArrayQueryParameter(property: 'site'),
                'year' => new IntegerRangeQueryParameter(property: 'year', hydra: false),
                'year[]' => new ArrayQueryParameter(property: 'year', itemsSchema: ['type' => 'integer']),
            ],
        ),
    ],
    normalizationContext: ['groups' => ['sediment_core:acl:read']],
    order: ['id' => 'DESC'],
)]
#[UniqueEntity(
    fields: ['site', 'year', 'number'],
    message: 'Duplicate [site, year, number] combination.',
    groups: ['validation:sediment_core:create']
)]
class SedimentCore
{
    #[ORM\OneToOne(
        targetEntity: SedimentCoreCodeView::class,
        mappedBy: 'sedimentCore',
    )]
    private ?SedimentCoreCodeView $codeView = null;
    #[ORM\Id,
        ORM\GeneratedValue(strategy: 'SEQUENCE'),
        ORM\Column(type: 'bigint', unique: true)]
    #[SequenceGenerator(sequenceName: 'context_id_seq')]
    #[Groups([
        'sediment_core:acl:read',
        'sediment_core:export',
    ])]
    #[ApiProperty(required: true)]
    private int $id;

    #[ORM\ManyToOne(targetEntity: SamplingSite::class)]
    #[ORM\JoinColumn(name: 'site_id', nullable: false, onDelete: 'RESTRICT')]
    #[Groups([
        'sediment_core:acl:read',
        'sediment_core:export',
    ])]
    #[Assert\NotBlank(groups: [
        'validation:sediment_core:create',
    ])]
    #[ApiProperty(required: true)]
    private SamplingSite $site;

    #[ORM\Column(type: 'smallint')]
    #[Groups([
        'sediment_core:acl:read',
        'sediment_core:export',
    ])]
    #[Assert\NotBlank(groups: [
        'validation:sediment_core:create',
    ])]
    #[Assert\Sequentially(
        [
            new Assert\GreaterThanOrEqual(value: 2000),
            new AppAssert\IsLessThanOrEqualToCurrentYear(),
        ],
        groups: ['validation:sediment_core:create']
    )]
    #[ApiProperty(required: true)]
    private int $year;

    #[ORM\Column(type: 'smallint')]
    #[Groups([
        'sediment_core:acl:read',
        'sediment_core:export',
    ])]
    #[Assert\NotBlank(groups: [
        'validation:sediment_core:create',
    ])]
    #[ApiProperty(required: true)]
    private int $number;

    #[ORM\OneToMany(targetEntity: SedimentCoreDepth::class, mappedBy: 'sedimentCore')]
    private Collection $sedimentCoreDepths;

    #[ORM\OneToMany(
        targetEntity: MediaObjectSedimentCore::class,
        mappedBy: 'item',
        orphanRemoval: true
    )]
    private Collection $mediaObjects;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Groups([
        'sediment_core:acl:read',
        'sediment_core:export',
    ])]
    private ?string $description;

    public function __construct()
    {
        $this->sedimentCoreDepths = new ArrayCollection();
        $this->mediaObjects = new ArrayCollection();
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getSite(): SamplingSite
    {
        return $this->site;
    }

    public function setSite(SamplingSite $site): SedimentCore
    {
        $this->site = $site;

        return $this;
    }

    public function getYear(): int
    {
        return $this->year;
    }

    public function setYear(?int $year): SedimentCore
    {
        $this->year = $year ?? 0;

        return $this;
    }

    public function getNumber(): int
    {
        return $this->number;
    }

    public function setNumber(int $number): SedimentCore
    {
        $this->number = $number;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): SedimentCore
    {
        $this->description = $description ?? null;

        return $this;
    }

    public function getSedimentCoreDepths(): Collection
    {
        return $this->sedimentCoreDepths;
    }

    public function setSedimentCoreDepths(Collection $sedimentCoreDepths): SedimentCore
    {
        $this->sedimentCoreDepths = $sedimentCoreDepths;

        return $this;
    }

    public function getMediaObjects(): Collection
    {
        return $this->mediaObjects;
    }

    public function setMediaObjects(Collection $mediaObjects): SedimentCore
    {
        $this->mediaObjects = $mediaObjects;

        return $this;
    }

    #[Groups([
        'sediment_core:acl:read',
        'sample_stratigraphic_unit:sediment_cores:acl:read',
    ])]
    public function getCode(): string
    {
        return $this->codeView->getCode();
    }
}
