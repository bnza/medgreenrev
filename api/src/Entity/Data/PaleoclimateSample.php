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
use App\Dto\Output\WfsGetFeatureCollectionExtentMatched;
use App\Dto\Output\WfsGetFeatureCollectionNumberMatched;
use App\Entity\Data\Join\MediaObject\MediaObjectPaleoclimateSample;
use App\Entity\Data\View\Code\PaleoclimateSampleCodeView;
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
use App\State\GeoserverFeatureCollectionExtentMatchedProvider;
use App\State\GeoserverFeatureCollectionNumberMatchedProvider;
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
#[Table(name: 'paleoclimate_sample')]
#[ORM\UniqueConstraint(columns: ['site_id', 'number'])]
#[ApiResource(
    operations: [
        new Get(
            uriTemplate: '/data/paleoclimate_samples/{id}',
            normalizationContext: ['groups' => ['paleoclimate_sample:acl:read', 'paleoclimate_sampling_sites:acl:read']],
        ),
        new GetCollection(
            uriTemplate: '/data/paleoclimate_samples',
            normalizationContext: ['groups' => ['paleoclimate_sample:acl:read', 'paleoclimate_sampling_sites:acl:read']],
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
                'chronologyLower' => new IntegerRangeQueryParameter(property: 'chronologyLower'),
                'chronologyLower[]' => new ArrayQueryParameter(property: 'chronologyLower', itemsSchema: ['type' => 'integer']),
                'chronologyUpper' => new IntegerRangeQueryParameter(property: 'chronologyUpper'),
                'chronologyUpper[]' => new ArrayQueryParameter(property: 'chronologyUpper', itemsSchema: ['type' => 'integer']),
                'description' => new UnaccentedQueryParameter(property: 'description'),
                'exists[chronologyLower]' => new ExistsQueryParameter(property: 'chronologyLower'),
                'exists[chronologyUpper]' => new ExistsQueryParameter(property: 'chronologyUpper'),
                'exists[description]' => new ExistsQueryParameter(property: 'description'),
                'exists[mediaObjects]' => new ExistsQueryParameter(property: 'mediaObjects'),
                'fluidInclusions' => new BooleanQueryParameter(property: 'fluidInclusions'),
                'length' => new IntegerRangeQueryParameter(property: 'length'),
                'length[]' => new ArrayQueryParameter(property: 'length', itemsSchema: ['type' => 'integer']),
                'number' => new IntegerRangeQueryParameter(property: 'number'),
                'number[]' => new ArrayQueryParameter(property: 'number', itemsSchema: ['type' => 'integer']),
                'order[chronologyLower]' => new RequestedOrderQueryParameter(property: 'chronologyLower'),
                'order[chronologyUpper]' => new RequestedOrderQueryParameter(property: 'chronologyUpper'),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[fluidInclusions]' => new RequestedOrderQueryParameter(property: 'fluidInclusions'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[length]' => new RequestedOrderQueryParameter(property: 'length'),
                'order[number]' => new RequestedOrderQueryParameter(property: 'number'),
                'order[petrographicDescriptions]' => new RequestedOrderQueryParameter(property: 'petrographicDescriptions'),
                'order[precipitationRecord]' => new RequestedOrderQueryParameter(property: 'precipitationRecord'),
                'order[site.code]' => new RequestedOrderQueryParameter(property: 'site.code'),
                'order[stableIsotopes]' => new RequestedOrderQueryParameter(property: 'stableIsotopes'),
                'order[temperatureRecord]' => new RequestedOrderQueryParameter(property: 'temperatureRecord'),
                'order[traceElements]' => new RequestedOrderQueryParameter(property: 'traceElements'),
                'petrographicDescriptions' => new BooleanQueryParameter(property: 'petrographicDescriptions'),
                'precipitationRecord' => new BooleanQueryParameter(property: 'precipitationRecord'),
                'site' => new IriQueryParameter(property: 'site', targetClass: PaleoclimateSamplingSite::class),
                'site[]' => new ArrayQueryParameter(property: 'site'),
                'stableIsotopes' => new BooleanQueryParameter(property: 'stableIsotopes'),
                'temperatureRecord' => new BooleanQueryParameter(property: 'temperatureRecord'),
                'traceElements' => new BooleanQueryParameter(property: 'traceElements'),
            ],
        ),
        new GetCollection(
            uriTemplate: '/data/paleoclimate_sampling_sites/{parentId}/samples',
            formats: ['jsonld' => 'application/ld+json', 'csv' => 'text/csv'],
            uriVariables: [
                'parentId' => new Link(
                    toProperty: 'site',
                    fromClass: PaleoclimateSamplingSite::class,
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
                'chronologyLower' => new IntegerRangeQueryParameter(property: 'chronologyLower'),
                'chronologyLower[]' => new ArrayQueryParameter(property: 'chronologyLower', itemsSchema: ['type' => 'integer']),
                'chronologyUpper' => new IntegerRangeQueryParameter(property: 'chronologyUpper'),
                'chronologyUpper[]' => new ArrayQueryParameter(property: 'chronologyUpper', itemsSchema: ['type' => 'integer']),
                'description' => new UnaccentedQueryParameter(property: 'description'),
                'exists[chronologyLower]' => new ExistsQueryParameter(property: 'chronologyLower'),
                'exists[chronologyUpper]' => new ExistsQueryParameter(property: 'chronologyUpper'),
                'exists[description]' => new ExistsQueryParameter(property: 'description'),
                'exists[mediaObjects]' => new ExistsQueryParameter(property: 'mediaObjects'),
                'fluidInclusions' => new BooleanQueryParameter(property: 'fluidInclusions'),
                'length' => new IntegerRangeQueryParameter(property: 'length'),
                'length[]' => new ArrayQueryParameter(property: 'length', itemsSchema: ['type' => 'integer']),
                'number' => new IntegerRangeQueryParameter(property: 'number'),
                'number[]' => new ArrayQueryParameter(property: 'number', itemsSchema: ['type' => 'integer']),
                'order[chronologyLower]' => new RequestedOrderQueryParameter(property: 'chronologyLower'),
                'order[chronologyUpper]' => new RequestedOrderQueryParameter(property: 'chronologyUpper'),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[fluidInclusions]' => new RequestedOrderQueryParameter(property: 'fluidInclusions'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[length]' => new RequestedOrderQueryParameter(property: 'length'),
                'order[number]' => new RequestedOrderQueryParameter(property: 'number'),
                'order[petrographicDescriptions]' => new RequestedOrderQueryParameter(property: 'petrographicDescriptions'),
                'order[precipitationRecord]' => new RequestedOrderQueryParameter(property: 'precipitationRecord'),
                'order[site.code]' => new RequestedOrderQueryParameter(property: 'site.code'),
                'order[stableIsotopes]' => new RequestedOrderQueryParameter(property: 'stableIsotopes'),
                'order[temperatureRecord]' => new RequestedOrderQueryParameter(property: 'temperatureRecord'),
                'order[traceElements]' => new RequestedOrderQueryParameter(property: 'traceElements'),
                'petrographicDescriptions' => new BooleanQueryParameter(property: 'petrographicDescriptions'),
                'precipitationRecord' => new BooleanQueryParameter(property: 'precipitationRecord'),
                'site' => new IriQueryParameter(property: 'site', targetClass: PaleoclimateSamplingSite::class),
                'site[]' => new ArrayQueryParameter(property: 'site'),
                'stableIsotopes' => new BooleanQueryParameter(property: 'stableIsotopes'),
                'temperatureRecord' => new BooleanQueryParameter(property: 'temperatureRecord'),
                'traceElements' => new BooleanQueryParameter(property: 'traceElements'),
            ],
        ),
        new Get(
            uriTemplate: '/features/number_matched/paleoclimate_samples',
            defaults: ['typeName' => 'mgr:paleoclimate_samples'],
            normalizationContext: ['groups' => ['wfs_number_matched:read']],
            output: WfsGetFeatureCollectionNumberMatched::class,
            provider: GeoserverFeatureCollectionNumberMatchedProvider::class,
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
                'chronologyLower' => new IntegerRangeQueryParameter(property: 'chronologyLower', hydra: false),
                'chronologyLower[]' => new ArrayQueryParameter(property: 'chronologyLower', itemsSchema: ['type' => 'integer']),
                'chronologyUpper' => new IntegerRangeQueryParameter(property: 'chronologyUpper', hydra: false),
                'chronologyUpper[]' => new ArrayQueryParameter(property: 'chronologyUpper', itemsSchema: ['type' => 'integer']),
                'description' => new UnaccentedQueryParameter(property: 'description', hydra: false),
                'exists[chronologyLower]' => new ExistsQueryParameter(property: 'chronologyLower', hydra: false),
                'exists[chronologyUpper]' => new ExistsQueryParameter(property: 'chronologyUpper', hydra: false),
                'exists[description]' => new ExistsQueryParameter(property: 'description', hydra: false),
                'exists[mediaObjects]' => new ExistsQueryParameter(property: 'mediaObjects', hydra: false),
                'fluidInclusions' => new BooleanQueryParameter(property: 'fluidInclusions', hydra: false),
                'length' => new IntegerRangeQueryParameter(property: 'length', hydra: false),
                'length[]' => new ArrayQueryParameter(property: 'length', itemsSchema: ['type' => 'integer']),
                'number' => new IntegerRangeQueryParameter(property: 'number', hydra: false),
                'number[]' => new ArrayQueryParameter(property: 'number', itemsSchema: ['type' => 'integer']),
                'order[chronologyLower]' => new RequestedOrderQueryParameter(property: 'chronologyLower'),
                'order[chronologyUpper]' => new RequestedOrderQueryParameter(property: 'chronologyUpper'),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[fluidInclusions]' => new RequestedOrderQueryParameter(property: 'fluidInclusions'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[length]' => new RequestedOrderQueryParameter(property: 'length'),
                'order[number]' => new RequestedOrderQueryParameter(property: 'number'),
                'order[petrographicDescriptions]' => new RequestedOrderQueryParameter(property: 'petrographicDescriptions'),
                'order[precipitationRecord]' => new RequestedOrderQueryParameter(property: 'precipitationRecord'),
                'order[site.code]' => new RequestedOrderQueryParameter(property: 'site.code'),
                'order[stableIsotopes]' => new RequestedOrderQueryParameter(property: 'stableIsotopes'),
                'order[temperatureRecord]' => new RequestedOrderQueryParameter(property: 'temperatureRecord'),
                'order[traceElements]' => new RequestedOrderQueryParameter(property: 'traceElements'),
                'petrographicDescriptions' => new BooleanQueryParameter(property: 'petrographicDescriptions', hydra: false),
                'precipitationRecord' => new BooleanQueryParameter(property: 'precipitationRecord', hydra: false),
                'site' => new IriQueryParameter(property: 'site', targetClass: PaleoclimateSamplingSite::class, hydra: false),
                'site[]' => new ArrayQueryParameter(property: 'site'),
                'stableIsotopes' => new BooleanQueryParameter(property: 'stableIsotopes', hydra: false),
                'temperatureRecord' => new BooleanQueryParameter(property: 'temperatureRecord', hydra: false),
                'traceElements' => new BooleanQueryParameter(property: 'traceElements', hydra: false),
            ],
        ),
        new Get(
            uriTemplate: '/features/extent_matched/paleoclimate_samples',
            defaults: ['typeName' => 'mgr:paleoclimate_samples'],
            normalizationContext: ['groups' => ['wfs_extent_matched:read']],
            output: WfsGetFeatureCollectionExtentMatched::class,
            provider: GeoserverFeatureCollectionExtentMatchedProvider::class,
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
                'chronologyLower' => new IntegerRangeQueryParameter(property: 'chronologyLower', hydra: false),
                'chronologyLower[]' => new ArrayQueryParameter(property: 'chronologyLower', itemsSchema: ['type' => 'integer']),
                'chronologyUpper' => new IntegerRangeQueryParameter(property: 'chronologyUpper', hydra: false),
                'chronologyUpper[]' => new ArrayQueryParameter(property: 'chronologyUpper', itemsSchema: ['type' => 'integer']),
                'description' => new UnaccentedQueryParameter(property: 'description', hydra: false),
                'exists[chronologyLower]' => new ExistsQueryParameter(property: 'chronologyLower', hydra: false),
                'exists[chronologyUpper]' => new ExistsQueryParameter(property: 'chronologyUpper', hydra: false),
                'exists[description]' => new ExistsQueryParameter(property: 'description', hydra: false),
                'exists[mediaObjects]' => new ExistsQueryParameter(property: 'mediaObjects', hydra: false),
                'fluidInclusions' => new BooleanQueryParameter(property: 'fluidInclusions', hydra: false),
                'length' => new IntegerRangeQueryParameter(property: 'length', hydra: false),
                'length[]' => new ArrayQueryParameter(property: 'length', itemsSchema: ['type' => 'integer']),
                'number' => new IntegerRangeQueryParameter(property: 'number', hydra: false),
                'number[]' => new ArrayQueryParameter(property: 'number', itemsSchema: ['type' => 'integer']),
                'order[chronologyLower]' => new RequestedOrderQueryParameter(property: 'chronologyLower'),
                'order[chronologyUpper]' => new RequestedOrderQueryParameter(property: 'chronologyUpper'),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[fluidInclusions]' => new RequestedOrderQueryParameter(property: 'fluidInclusions'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[length]' => new RequestedOrderQueryParameter(property: 'length'),
                'order[number]' => new RequestedOrderQueryParameter(property: 'number'),
                'order[petrographicDescriptions]' => new RequestedOrderQueryParameter(property: 'petrographicDescriptions'),
                'order[precipitationRecord]' => new RequestedOrderQueryParameter(property: 'precipitationRecord'),
                'order[site.code]' => new RequestedOrderQueryParameter(property: 'site.code'),
                'order[stableIsotopes]' => new RequestedOrderQueryParameter(property: 'stableIsotopes'),
                'order[temperatureRecord]' => new RequestedOrderQueryParameter(property: 'temperatureRecord'),
                'order[traceElements]' => new RequestedOrderQueryParameter(property: 'traceElements'),
                'petrographicDescriptions' => new BooleanQueryParameter(property: 'petrographicDescriptions', hydra: false),
                'precipitationRecord' => new BooleanQueryParameter(property: 'precipitationRecord', hydra: false),
                'site' => new IriQueryParameter(property: 'site', targetClass: PaleoclimateSamplingSite::class, hydra: false),
                'site[]' => new ArrayQueryParameter(property: 'site'),
                'stableIsotopes' => new BooleanQueryParameter(property: 'stableIsotopes', hydra: false),
                'temperatureRecord' => new BooleanQueryParameter(property: 'temperatureRecord', hydra: false),
                'traceElements' => new BooleanQueryParameter(property: 'traceElements', hydra: false),
            ],
        ),
        new GetAggregatedFeatureCollection(
            uriTemplate: '/features/paleoclimate_samples.{_format}',
            typeName: 'mgr:paleoclimate_sampling_sites',
            parentAccessor: 'site',
            entityTypeName: 'mgr:paleoclimate_samples',
            propertyNames: ['id', 'code', 'name'],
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
                'chronologyLower' => new IntegerRangeQueryParameter(property: 'chronologyLower'),
                'chronologyLower[]' => new ArrayQueryParameter(property: 'chronologyLower', itemsSchema: ['type' => 'integer']),
                'chronologyUpper' => new IntegerRangeQueryParameter(property: 'chronologyUpper'),
                'chronologyUpper[]' => new ArrayQueryParameter(property: 'chronologyUpper', itemsSchema: ['type' => 'integer']),
                'description' => new UnaccentedQueryParameter(property: 'description'),
                'exists[chronologyLower]' => new ExistsQueryParameter(property: 'chronologyLower'),
                'exists[chronologyUpper]' => new ExistsQueryParameter(property: 'chronologyUpper'),
                'exists[description]' => new ExistsQueryParameter(property: 'description'),
                'exists[mediaObjects]' => new ExistsQueryParameter(property: 'mediaObjects'),
                'fluidInclusions' => new BooleanQueryParameter(property: 'fluidInclusions'),
                'length' => new IntegerRangeQueryParameter(property: 'length'),
                'length[]' => new ArrayQueryParameter(property: 'length', itemsSchema: ['type' => 'integer']),
                'number' => new IntegerRangeQueryParameter(property: 'number'),
                'number[]' => new ArrayQueryParameter(property: 'number', itemsSchema: ['type' => 'integer']),
                'order[chronologyLower]' => new RequestedOrderQueryParameter(property: 'chronologyLower'),
                'order[chronologyUpper]' => new RequestedOrderQueryParameter(property: 'chronologyUpper'),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[fluidInclusions]' => new RequestedOrderQueryParameter(property: 'fluidInclusions'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[length]' => new RequestedOrderQueryParameter(property: 'length'),
                'order[number]' => new RequestedOrderQueryParameter(property: 'number'),
                'order[petrographicDescriptions]' => new RequestedOrderQueryParameter(property: 'petrographicDescriptions'),
                'order[precipitationRecord]' => new RequestedOrderQueryParameter(property: 'precipitationRecord'),
                'order[site.code]' => new RequestedOrderQueryParameter(property: 'site.code'),
                'order[stableIsotopes]' => new RequestedOrderQueryParameter(property: 'stableIsotopes'),
                'order[temperatureRecord]' => new RequestedOrderQueryParameter(property: 'temperatureRecord'),
                'order[traceElements]' => new RequestedOrderQueryParameter(property: 'traceElements'),
                'petrographicDescriptions' => new BooleanQueryParameter(property: 'petrographicDescriptions'),
                'precipitationRecord' => new BooleanQueryParameter(property: 'precipitationRecord'),
                'site' => new IriQueryParameter(property: 'site', targetClass: PaleoclimateSamplingSite::class),
                'site[]' => new ArrayQueryParameter(property: 'site'),
                'stableIsotopes' => new BooleanQueryParameter(property: 'stableIsotopes'),
                'temperatureRecord' => new BooleanQueryParameter(property: 'temperatureRecord'),
                'traceElements' => new BooleanQueryParameter(property: 'traceElements'),
            ],
        ),
        new ExportFeatureCollection(
            uriTemplate: '/features/export/paleoclimate_samples',
            typeName: 'mgr:sampling_sites',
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
                'chronologyLower' => new IntegerRangeQueryParameter(property: 'chronologyLower'),
                'chronologyLower[]' => new ArrayQueryParameter(property: 'chronologyLower', itemsSchema: ['type' => 'integer']),
                'chronologyUpper' => new IntegerRangeQueryParameter(property: 'chronologyUpper'),
                'chronologyUpper[]' => new ArrayQueryParameter(property: 'chronologyUpper', itemsSchema: ['type' => 'integer']),
                'description' => new UnaccentedQueryParameter(property: 'description'),
                'exists[chronologyLower]' => new ExistsQueryParameter(property: 'chronologyLower'),
                'exists[chronologyUpper]' => new ExistsQueryParameter(property: 'chronologyUpper'),
                'exists[description]' => new ExistsQueryParameter(property: 'description'),
                'exists[mediaObjects]' => new ExistsQueryParameter(property: 'mediaObjects'),
                'fluidInclusions' => new BooleanQueryParameter(property: 'fluidInclusions'),
                'length' => new IntegerRangeQueryParameter(property: 'length'),
                'length[]' => new ArrayQueryParameter(property: 'length', itemsSchema: ['type' => 'integer']),
                'number' => new IntegerRangeQueryParameter(property: 'number'),
                'number[]' => new ArrayQueryParameter(property: 'number', itemsSchema: ['type' => 'integer']),
                'order[chronologyLower]' => new RequestedOrderQueryParameter(property: 'chronologyLower'),
                'order[chronologyUpper]' => new RequestedOrderQueryParameter(property: 'chronologyUpper'),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[fluidInclusions]' => new RequestedOrderQueryParameter(property: 'fluidInclusions'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[length]' => new RequestedOrderQueryParameter(property: 'length'),
                'order[number]' => new RequestedOrderQueryParameter(property: 'number'),
                'order[petrographicDescriptions]' => new RequestedOrderQueryParameter(property: 'petrographicDescriptions'),
                'order[precipitationRecord]' => new RequestedOrderQueryParameter(property: 'precipitationRecord'),
                'order[site.code]' => new RequestedOrderQueryParameter(property: 'site.code'),
                'order[stableIsotopes]' => new RequestedOrderQueryParameter(property: 'stableIsotopes'),
                'order[temperatureRecord]' => new RequestedOrderQueryParameter(property: 'temperatureRecord'),
                'order[traceElements]' => new RequestedOrderQueryParameter(property: 'traceElements'),
                'petrographicDescriptions' => new BooleanQueryParameter(property: 'petrographicDescriptions'),
                'precipitationRecord' => new BooleanQueryParameter(property: 'precipitationRecord'),
                'site' => new IriQueryParameter(property: 'site', targetClass: PaleoclimateSamplingSite::class),
                'site[]' => new ArrayQueryParameter(property: 'site'),
                'stableIsotopes' => new BooleanQueryParameter(property: 'stableIsotopes'),
                'temperatureRecord' => new BooleanQueryParameter(property: 'temperatureRecord'),
                'traceElements' => new BooleanQueryParameter(property: 'traceElements'),
            ],
        ),
        new Delete(
            uriTemplate: '/data/paleoclimate_samples/{id}',
        ),
        new Patch(
            uriTemplate: '/data/paleoclimate_samples/{id}',
        ),
        new Post(
            uriTemplate: '/data/paleoclimate_samples',
        ),
    ],
    normalizationContext: ['groups' => ['paleoclimate_sample:acl:read']],
    denormalizationContext: ['groups' => ['paleoclimate_sample:create']],
    order: ['id' => 'DESC'],
)]
#[UniqueEntity(
    fields: ['site', 'number'],
    message: 'Duplicate [site, number] combination.',
)]
class PaleoclimateSample
{
    #[ORM\OneToOne(
        targetEntity: PaleoclimateSampleCodeView::class,
        mappedBy: 'paleoclimateSample',
    )]
    private ?PaleoclimateSampleCodeView $codeView = null;
    #[ORM\Id,
        ORM\GeneratedValue(strategy: 'SEQUENCE'),
        ORM\Column(type: 'bigint', unique: true)]
    #[SequenceGenerator(sequenceName: 'context_id_seq')]
    #[Groups([
        'paleoclimate_sample:acl:read',
        'paleoclimate_sample:export',
    ])]
    #[ApiProperty(required: true)]
    private int $id;

    #[ORM\ManyToOne(targetEntity: PaleoclimateSamplingSite::class, inversedBy: 'samples')]
    #[ORM\JoinColumn(name: 'site_id', nullable: false, onDelete: 'RESTRICT')]
    #[Groups([
        'paleoclimate_sample:acl:read',
        'paleoclimate_sample:create',
        'paleoclimate_sample:export',
        'paleoclimate_sampling_sites:acl:read',
    ])]
    #[Assert\NotBlank]
    #[ApiProperty(required: true)]
    private PaleoclimateSamplingSite $site;

    #[ORM\Column(type: 'integer')]
    #[Groups([
        'paleoclimate_sample:acl:read',
        'paleoclimate_sample:create',
        'paleoclimate_sample:export',
    ])]
    #[Assert\NotBlank]
    #[Assert\Positive]
    #[ApiProperty(required: true)]
    private int $number;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Groups([
        'paleoclimate_sample:acl:read',
        'paleoclimate_sample:create',
        'paleoclimate_sample:export',
    ])]
    private ?string $description = null;

    #[ORM\Column(type: 'smallint', nullable: true)]
    #[Groups([
        'paleoclimate_sample:acl:read',
        'paleoclimate_sample:create',
        'paleoclimate_sample:export',
    ])]
    #[Assert\GreaterThanOrEqual(value: -32768)]
    #[Assert\LessThanOrEqual(value: 32767)]
    #[Assert\LessThanOrEqual(propertyPath: 'chronologyUpper')]
    private ?int $chronologyLower = null;

    #[ORM\Column(type: 'smallint', nullable: true)]
    #[Groups([
        'paleoclimate_sample:acl:read',
        'paleoclimate_sample:create',
        'paleoclimate_sample:export',
    ])]
    #[Assert\GreaterThanOrEqual(value: -32768)]
    #[Assert\LessThanOrEqual(value: 32767)]
    #[Assert\GreaterThanOrEqual(propertyPath: 'chronologyLower')]
    private ?int $chronologyUpper = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    #[Groups([
        'paleoclimate_sample:acl:read',
        'paleoclimate_sample:create',
        'paleoclimate_sample:export',
    ])]
    private ?int $length = null;

    #[ORM\Column(type: 'boolean')]
    #[Groups([
        'paleoclimate_sample:acl:read',
        'paleoclimate_sample:create',
        'paleoclimate_sample:export',
    ])]
    private bool $temperatureRecord = false;

    #[ORM\Column(type: 'boolean')]
    #[Groups([
        'paleoclimate_sample:acl:read',
        'paleoclimate_sample:create',
        'paleoclimate_sample:export',
    ])]
    private bool $precipitationRecord = false;

    #[ORM\Column(type: 'boolean')]
    #[Groups([
        'paleoclimate_sample:acl:read',
        'paleoclimate_sample:create',
        'paleoclimate_sample:export',
    ])]
    private bool $stableIsotopes = false;

    #[ORM\Column(type: 'boolean')]
    #[Groups([
        'paleoclimate_sample:acl:read',
        'paleoclimate_sample:create',
        'paleoclimate_sample:export',
    ])]
    private bool $traceElements = false;

    #[ORM\Column(type: 'boolean')]
    #[Groups([
        'paleoclimate_sample:acl:read',
        'paleoclimate_sample:create',
        'paleoclimate_sample:export',
    ])]
    private bool $petrographicDescriptions = false;

    #[ORM\Column(type: 'boolean')]
    #[Groups([
        'paleoclimate_sample:acl:read',
        'paleoclimate_sample:create',
        'paleoclimate_sample:export',
    ])]
    private bool $fluidInclusions = false;

    #[ORM\OneToMany(
        targetEntity: MediaObjectPaleoclimateSample::class,
        mappedBy: 'item',
        orphanRemoval: true
    )]
    private Collection $mediaObjects;

    public function __construct()
    {
        $this->mediaObjects = new ArrayCollection();
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getSite(): PaleoclimateSamplingSite
    {
        return $this->site;
    }

    public function setSite(PaleoclimateSamplingSite $site): self
    {
        $this->site = $site;

        return $this;
    }

    public function getNumber(): int
    {
        return $this->number;
    }

    public function setNumber(int $number): self
    {
        $this->number = $number;

        return $this;
    }

    public function getChronologyLower(): ?int
    {
        return $this->chronologyLower;
    }

    public function setChronologyLower(?int $chronologyLower): self
    {
        $this->chronologyLower = $chronologyLower;

        return $this;
    }

    public function getChronologyUpper(): ?int
    {
        return $this->chronologyUpper;
    }

    public function setChronologyUpper(?int $chronologyUpper): self
    {
        $this->chronologyUpper = $chronologyUpper;

        return $this;
    }

    public function getLength(): ?int
    {
        return $this->length;
    }

    public function setLength(?int $length): self
    {
        $this->length = $length;

        return $this;
    }

    public function isTemperatureRecord(): bool
    {
        return $this->temperatureRecord;
    }

    public function setTemperatureRecord(bool $temperatureRecord): self
    {
        $this->temperatureRecord = $temperatureRecord;

        return $this;
    }

    public function isPrecipitationRecord(): bool
    {
        return $this->precipitationRecord;
    }

    public function setPrecipitationRecord(bool $precipitationRecord): self
    {
        $this->precipitationRecord = $precipitationRecord;

        return $this;
    }

    public function isStableIsotopes(): bool
    {
        return $this->stableIsotopes;
    }

    public function setStableIsotopes(bool $stableIsotopes): self
    {
        $this->stableIsotopes = $stableIsotopes;

        return $this;
    }

    public function isTraceElements(): bool
    {
        return $this->traceElements;
    }

    public function setTraceElements(bool $traceElements): self
    {
        $this->traceElements = $traceElements;

        return $this;
    }

    public function isPetrographicDescriptions(): bool
    {
        return $this->petrographicDescriptions;
    }

    public function setPetrographicDescriptions(bool $petrographicDescriptions): self
    {
        $this->petrographicDescriptions = $petrographicDescriptions;

        return $this;
    }

    public function isFluidInclusions(): bool
    {
        return $this->fluidInclusions;
    }

    public function setFluidInclusions(bool $fluidInclusions): self
    {
        $this->fluidInclusions = $fluidInclusions;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): self
    {
        $this->description = $description;

        return $this;
    }

    #[Groups([
        'paleoclimate_sample:acl:read',
        'paleoclimate_sample:export',
        'sediment_core_depth:acl:read',
        'sediment_core_depth:export',
        'sediment_core_depth:stratigraphic_units:acl:read',
    ])]
    #[ApiProperty(required: true)]
    public function getCode(): string
    {
        return $this->codeView->getCode();
    }
}
