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
use App\Entity\Data\Join\Analysis\AnalysisIndividual;
use App\Entity\Data\View\Code\IndividualCodeView;
use App\Entity\Vocabulary\Analysis\Type;
use App\Entity\Vocabulary\Individual\Age;
use App\Entity\Vocabulary\Individual\Sex;
use App\Metadata\ExportFeatureCollection;
use App\Metadata\GetAggregatedFeatureCollection;
use App\Metadata\QueryParameter\ArrayQueryParameter;
use App\Metadata\QueryParameter\ExactStringQueryParameter;
use App\Metadata\QueryParameter\ExistsQueryParameter;
use App\Metadata\QueryParameter\GrantedParentStratigraphicUnitQueryParameter;
use App\Metadata\QueryParameter\IntegerExactQueryParameter;
use App\Metadata\QueryParameter\IntegerRangeQueryParameter;
use App\Metadata\QueryParameter\IriQueryParameter;
use App\Metadata\QueryParameter\PartialStringQueryParameter;
use App\Metadata\QueryParameter\RequestedOrderQueryParameter;
use App\Metadata\QueryParameter\UnaccentedQueryParameter;
use App\State\GeoserverAggregatedExtentMatchedProvider;
use App\State\GeoserverAggregatedNumberMatchedProvider;
use App\State\SiteChildCollectionProvider;
use App\Validator as AppAssert;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: \App\Repository\IndividualRepository::class)]
#[ORM\Table(
    name: 'individuals',
)]
#[AppAssert\NotReferenced(self::class, message: 'Cannot delete the individual because it is referenced by: {{ classes }}.', groups: ['validation:individual:delete'])]
#[ApiResource(
    operations: [
        new Get(
            uriTemplate: '/data/individuals/{id}',
        ),
        new GetCollection(
            uriTemplate: '/data/individuals',
            formats: ['jsonld' => 'application/ld+json', 'csv' => 'text/csv'],
            parameters: [
                // ------ analyses subresource (prefix: `analyses.analysis`)
                'analyses.analysis.createdBy.email' => new ExactStringQueryParameter(property: 'analyses.analysis.createdBy.email'),
                'analyses.analysis.createdBy.email[]' => new ArrayQueryParameter(property: 'analyses.analysis.createdBy.email'),
                'analyses.analysis.identifier' => new PartialStringQueryParameter(property: 'analyses.analysis.identifier'),
                'analyses.analysis.laboratory' => new PartialStringQueryParameter(property: 'analyses.analysis.laboratory'),
                'analyses.analysis.responsible' => new PartialStringQueryParameter(property: 'analyses.analysis.responsible'),
                'analyses.analysis.status' => new IntegerExactQueryParameter(property: 'analyses.analysis.status'),
                'analyses.analysis.status[]' => new ArrayQueryParameter(property: 'analyses.analysis.status', itemsSchema: ['type' => 'integer']),
                'analyses.analysis.summary' => new UnaccentedQueryParameter(property: 'analyses.analysis.summary'),
                'analyses.analysis.type' => new IriQueryParameter(property: 'analyses.analysis.type', targetClass: Type::class),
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
                // ------ stratigraphicUnit subresource (prefix: `stratigraphicUnit`)
                'exists[stratigraphicUnit.chronologyLower]' => new ExistsQueryParameter(property: 'stratigraphicUnit.chronologyLower'),
                'exists[stratigraphicUnit.chronologyUpper]' => new ExistsQueryParameter(property: 'stratigraphicUnit.chronologyUpper'),
                'exists[stratigraphicUnit.description]' => new ExistsQueryParameter(property: 'stratigraphicUnit.description'),
                'exists[stratigraphicUnit.interpretation]' => new ExistsQueryParameter(property: 'stratigraphicUnit.interpretation'),
                'stratigraphicUnit.area' => new ExactStringQueryParameter(property: 'stratigraphicUnit.area'),
                'stratigraphicUnit.area[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.area'),
                'stratigraphicUnit.building' => new ExactStringQueryParameter(property: 'stratigraphicUnit.building'),
                'stratigraphicUnit.building[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.building'),
                'stratigraphicUnit.chronologyLower' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyLower'),
                'stratigraphicUnit.chronologyLower[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.chronologyLower', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.chronologyUpper' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyUpper'),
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
                'age' => new IriQueryParameter(property: 'age', targetClass: Age::class),
                'age[]' => new ArrayQueryParameter(property: 'age'),
                'analyses.summary' => new PartialStringQueryParameter(property: 'analyses.summary'),
                'exists[age]' => new ExistsQueryParameter(property: 'age'),
                'exists[analyses]' => new ExistsQueryParameter(property: 'analyses'),
                'exists[analyses.summary]' => new ExistsQueryParameter(property: 'analyses.summary'),
                'exists[notes]' => new ExistsQueryParameter(property: 'notes'),
                'exists[sex]' => new ExistsQueryParameter(property: 'sex'),
                'granted' => new GrantedParentStratigraphicUnitQueryParameter(),
                'identifier' => new PartialStringQueryParameter(property: 'identifier'),
                'notes' => new UnaccentedQueryParameter(property: 'notes'),
                'search' => new QueryParameter(
                    filter: 'app.filter.individual_code_search',
                    property: 'codeView.code',
                ),
                'sex' => new IriQueryParameter(property: 'sex', targetClass: Sex::class),
                'sex[]' => new ArrayQueryParameter(property: 'sex'),
                'stratigraphicUnit' => new IriQueryParameter(property: 'stratigraphicUnit', targetClass: StratigraphicUnit::class),
                'stratigraphicUnit[]' => new ArrayQueryParameter(property: 'stratigraphicUnit'),
                'order[age.id]' => new RequestedOrderQueryParameter(property: 'age.id'),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[identifier]' => new RequestedOrderQueryParameter(property: 'identifier'),
                'order[sex.id]' => new RequestedOrderQueryParameter(property: 'sex.id'),
                'order[stratigraphicUnit.codeView.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.codeView.code'),
                'order[stratigraphicUnit.site.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.site.code'),
            ],
        ),
        new GetCollection(
            uriTemplate: '/data/stratigraphic_units/{parentId}/individuals',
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
                'analyses.analysis.laboratory' => new PartialStringQueryParameter(property: 'analyses.analysis.laboratory'),
                'analyses.analysis.responsible' => new PartialStringQueryParameter(property: 'analyses.analysis.responsible'),
                'analyses.analysis.status' => new IntegerExactQueryParameter(property: 'analyses.analysis.status'),
                'analyses.analysis.status[]' => new ArrayQueryParameter(property: 'analyses.analysis.status', itemsSchema: ['type' => 'integer']),
                'analyses.analysis.summary' => new UnaccentedQueryParameter(property: 'analyses.analysis.summary'),
                'analyses.analysis.type' => new IriQueryParameter(property: 'analyses.analysis.type', targetClass: Type::class),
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
                // ------ stratigraphicUnit subresource (prefix: `stratigraphicUnit`)
                'exists[stratigraphicUnit.chronologyLower]' => new ExistsQueryParameter(property: 'stratigraphicUnit.chronologyLower'),
                'exists[stratigraphicUnit.chronologyUpper]' => new ExistsQueryParameter(property: 'stratigraphicUnit.chronologyUpper'),
                'exists[stratigraphicUnit.description]' => new ExistsQueryParameter(property: 'stratigraphicUnit.description'),
                'exists[stratigraphicUnit.interpretation]' => new ExistsQueryParameter(property: 'stratigraphicUnit.interpretation'),
                'stratigraphicUnit.area' => new ExactStringQueryParameter(property: 'stratigraphicUnit.area'),
                'stratigraphicUnit.area[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.area'),
                'stratigraphicUnit.building' => new ExactStringQueryParameter(property: 'stratigraphicUnit.building'),
                'stratigraphicUnit.building[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.building'),
                'stratigraphicUnit.chronologyLower' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyLower'),
                'stratigraphicUnit.chronologyLower[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.chronologyLower', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.chronologyUpper' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyUpper'),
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
                'age' => new IriQueryParameter(property: 'age', targetClass: Age::class),
                'age[]' => new ArrayQueryParameter(property: 'age'),
                'analyses.summary' => new PartialStringQueryParameter(property: 'analyses.summary'),
                'exists[age]' => new ExistsQueryParameter(property: 'age'),
                'exists[analyses]' => new ExistsQueryParameter(property: 'analyses'),
                'exists[analyses.summary]' => new ExistsQueryParameter(property: 'analyses.summary'),
                'exists[notes]' => new ExistsQueryParameter(property: 'notes'),
                'exists[sex]' => new ExistsQueryParameter(property: 'sex'),
                'granted' => new GrantedParentStratigraphicUnitQueryParameter(),
                'identifier' => new PartialStringQueryParameter(property: 'identifier'),
                'notes' => new UnaccentedQueryParameter(property: 'notes'),
                'search' => new QueryParameter(
                    filter: 'app.filter.individual_code_search',
                    property: 'codeView.code',
                ),
                'sex' => new IriQueryParameter(property: 'sex', targetClass: Sex::class),
                'sex[]' => new ArrayQueryParameter(property: 'sex'),
                'stratigraphicUnit' => new IriQueryParameter(property: 'stratigraphicUnit', targetClass: StratigraphicUnit::class),
                'stratigraphicUnit[]' => new ArrayQueryParameter(property: 'stratigraphicUnit'),
                'order[age.id]' => new RequestedOrderQueryParameter(property: 'age.id'),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[identifier]' => new RequestedOrderQueryParameter(property: 'identifier'),
                'order[sex.id]' => new RequestedOrderQueryParameter(property: 'sex.id'),
                'order[stratigraphicUnit.codeView.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.codeView.code'),
                'order[stratigraphicUnit.site.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.site.code'),
            ],
        ),
        new GetCollection(
            uriTemplate: '/data/archaeological_sites/{parentId}/individuals',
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
                'analyses.analysis.laboratory' => new PartialStringQueryParameter(property: 'analyses.analysis.laboratory'),
                'analyses.analysis.responsible' => new PartialStringQueryParameter(property: 'analyses.analysis.responsible'),
                'analyses.analysis.status' => new IntegerExactQueryParameter(property: 'analyses.analysis.status'),
                'analyses.analysis.status[]' => new ArrayQueryParameter(property: 'analyses.analysis.status', itemsSchema: ['type' => 'integer']),
                'analyses.analysis.summary' => new UnaccentedQueryParameter(property: 'analyses.analysis.summary'),
                'analyses.analysis.type' => new IriQueryParameter(property: 'analyses.analysis.type', targetClass: Type::class),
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
                // ------ stratigraphicUnit subresource (prefix: `stratigraphicUnit`)
                'exists[stratigraphicUnit.chronologyLower]' => new ExistsQueryParameter(property: 'stratigraphicUnit.chronologyLower'),
                'exists[stratigraphicUnit.chronologyUpper]' => new ExistsQueryParameter(property: 'stratigraphicUnit.chronologyUpper'),
                'exists[stratigraphicUnit.description]' => new ExistsQueryParameter(property: 'stratigraphicUnit.description'),
                'exists[stratigraphicUnit.interpretation]' => new ExistsQueryParameter(property: 'stratigraphicUnit.interpretation'),
                'stratigraphicUnit.area' => new ExactStringQueryParameter(property: 'stratigraphicUnit.area'),
                'stratigraphicUnit.area[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.area'),
                'stratigraphicUnit.building' => new ExactStringQueryParameter(property: 'stratigraphicUnit.building'),
                'stratigraphicUnit.building[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.building'),
                'stratigraphicUnit.chronologyLower' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyLower'),
                'stratigraphicUnit.chronologyLower[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.chronologyLower', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.chronologyUpper' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyUpper'),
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
                'age' => new IriQueryParameter(property: 'age', targetClass: Age::class),
                'age[]' => new ArrayQueryParameter(property: 'age'),
                'analyses.summary' => new PartialStringQueryParameter(property: 'analyses.summary'),
                'exists[age]' => new ExistsQueryParameter(property: 'age'),
                'exists[analyses]' => new ExistsQueryParameter(property: 'analyses'),
                'exists[analyses.summary]' => new ExistsQueryParameter(property: 'analyses.summary'),
                'exists[notes]' => new ExistsQueryParameter(property: 'notes'),
                'exists[sex]' => new ExistsQueryParameter(property: 'sex'),
                'granted' => new GrantedParentStratigraphicUnitQueryParameter(),
                'identifier' => new PartialStringQueryParameter(property: 'identifier'),
                'notes' => new UnaccentedQueryParameter(property: 'notes'),
                'search' => new QueryParameter(
                    filter: 'app.filter.individual_code_search',
                    property: 'codeView.code',
                ),
                'sex' => new IriQueryParameter(property: 'sex', targetClass: Sex::class),
                'sex[]' => new ArrayQueryParameter(property: 'sex'),
                'stratigraphicUnit' => new IriQueryParameter(property: 'stratigraphicUnit', targetClass: StratigraphicUnit::class),
                'stratigraphicUnit[]' => new ArrayQueryParameter(property: 'stratigraphicUnit'),
                'order[age.id]' => new RequestedOrderQueryParameter(property: 'age.id'),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[identifier]' => new RequestedOrderQueryParameter(property: 'identifier'),
                'order[sex.id]' => new RequestedOrderQueryParameter(property: 'sex.id'),
                'order[stratigraphicUnit.codeView.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.codeView.code'),
                'order[stratigraphicUnit.site.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.site.code'),
            ],
        ),
        new Delete(
            uriTemplate: '/data/individuals/{id}',
            security: 'is_granted("delete", object)',
            validationContext: ['groups' => ['validation:individual:delete']],
            validate: true,
        ),
        new Patch(
            uriTemplate: '/data/individuals/{id}',
            security: 'is_granted("update", object)',
        ),
        new Post(
            uriTemplate: '/data/individuals',
            securityPostDenormalize: 'is_granted("create", object)',
            validationContext: ['groups' => ['validation:individual:create']],
        ),
        new GetAggregatedFeatureCollection(
            uriTemplate: '/features/individuals.{_format}',
            typeName: 'mgr:archaeological_sites',
            parentAccessor: 'stratigraphicUnit.site',
            entityTypeName: 'mgr:individuals',
            propertyNames: ['id', 'code', 'name'],
            parameters: [
                // ------ analyses subresource (prefix: `analyses.analysis`)
                'analyses.analysis.createdBy.email' => new ExactStringQueryParameter(property: 'analyses.analysis.createdBy.email'),
                'analyses.analysis.createdBy.email[]' => new ArrayQueryParameter(property: 'analyses.analysis.createdBy.email'),
                'analyses.analysis.identifier' => new PartialStringQueryParameter(property: 'analyses.analysis.identifier'),
                'analyses.analysis.laboratory' => new PartialStringQueryParameter(property: 'analyses.analysis.laboratory'),
                'analyses.analysis.responsible' => new PartialStringQueryParameter(property: 'analyses.analysis.responsible'),
                'analyses.analysis.status' => new IntegerExactQueryParameter(property: 'analyses.analysis.status'),
                'analyses.analysis.status[]' => new ArrayQueryParameter(property: 'analyses.analysis.status', itemsSchema: ['type' => 'integer']),
                'analyses.analysis.summary' => new UnaccentedQueryParameter(property: 'analyses.analysis.summary'),
                'analyses.analysis.type' => new IriQueryParameter(property: 'analyses.analysis.type', targetClass: Type::class),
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
                // ------ stratigraphicUnit subresource (prefix: `stratigraphicUnit`)
                'exists[stratigraphicUnit.chronologyLower]' => new ExistsQueryParameter(property: 'stratigraphicUnit.chronologyLower'),
                'exists[stratigraphicUnit.chronologyUpper]' => new ExistsQueryParameter(property: 'stratigraphicUnit.chronologyUpper'),
                'exists[stratigraphicUnit.description]' => new ExistsQueryParameter(property: 'stratigraphicUnit.description'),
                'exists[stratigraphicUnit.interpretation]' => new ExistsQueryParameter(property: 'stratigraphicUnit.interpretation'),
                'stratigraphicUnit.area' => new ExactStringQueryParameter(property: 'stratigraphicUnit.area'),
                'stratigraphicUnit.area[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.area'),
                'stratigraphicUnit.building' => new ExactStringQueryParameter(property: 'stratigraphicUnit.building'),
                'stratigraphicUnit.building[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.building'),
                'stratigraphicUnit.chronologyLower' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyLower'),
                'stratigraphicUnit.chronologyLower[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.chronologyLower', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.chronologyUpper' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyUpper'),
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
                'age' => new IriQueryParameter(property: 'age', targetClass: Age::class),
                'age[]' => new ArrayQueryParameter(property: 'age'),
                'analyses.summary' => new PartialStringQueryParameter(property: 'analyses.summary'),
                'exists[age]' => new ExistsQueryParameter(property: 'age'),
                'exists[analyses]' => new ExistsQueryParameter(property: 'analyses'),
                'exists[analyses.summary]' => new ExistsQueryParameter(property: 'analyses.summary'),
                'exists[notes]' => new ExistsQueryParameter(property: 'notes'),
                'exists[sex]' => new ExistsQueryParameter(property: 'sex'),
                'granted' => new GrantedParentStratigraphicUnitQueryParameter(),
                'identifier' => new PartialStringQueryParameter(property: 'identifier'),
                'notes' => new UnaccentedQueryParameter(property: 'notes'),
                'search' => new QueryParameter(
                    filter: 'app.filter.individual_code_search',
                    property: 'codeView.code',
                ),
                'sex' => new IriQueryParameter(property: 'sex', targetClass: Sex::class),
                'sex[]' => new ArrayQueryParameter(property: 'sex'),
                'stratigraphicUnit' => new IriQueryParameter(property: 'stratigraphicUnit', targetClass: StratigraphicUnit::class),
                'stratigraphicUnit[]' => new ArrayQueryParameter(property: 'stratigraphicUnit'),
                'order[age.id]' => new RequestedOrderQueryParameter(property: 'age.id'),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[identifier]' => new RequestedOrderQueryParameter(property: 'identifier'),
                'order[sex.id]' => new RequestedOrderQueryParameter(property: 'sex.id'),
                'order[stratigraphicUnit.codeView.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.codeView.code'),
                'order[stratigraphicUnit.site.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.site.code'),
            ],
        ),
        new Get(
            uriTemplate: '/features/number_matched/individuals',
            defaults: ['typeName' => 'mgr:archaeological_sites', 'parentAccessor' => 'stratigraphicUnit.site'],
            normalizationContext: ['groups' => ['wfs_number_matched:read']],
            output: WfsGetFeatureCollectionNumberMatched::class,
            provider: GeoserverAggregatedNumberMatchedProvider::class,
            parameters: [
                // ------ analyses subresource (prefix: `analyses.analysis`)
                'analyses.analysis.createdBy.email' => new ExactStringQueryParameter(property: 'analyses.analysis.createdBy.email', hydra: false),
                'analyses.analysis.createdBy.email[]' => new ArrayQueryParameter(property: 'analyses.analysis.createdBy.email'),
                'analyses.analysis.identifier' => new PartialStringQueryParameter(property: 'analyses.analysis.identifier', hydra: false),
                'analyses.analysis.laboratory' => new PartialStringQueryParameter(property: 'analyses.analysis.laboratory', hydra: false),
                'analyses.analysis.responsible' => new PartialStringQueryParameter(property: 'analyses.analysis.responsible', hydra: false),
                'analyses.analysis.status' => new IntegerExactQueryParameter(property: 'analyses.analysis.status', hydra: false),
                'analyses.analysis.status[]' => new ArrayQueryParameter(property: 'analyses.analysis.status', itemsSchema: ['type' => 'integer']),
                'analyses.analysis.summary' => new UnaccentedQueryParameter(property: 'analyses.analysis.summary', hydra: false),
                'analyses.analysis.type' => new IriQueryParameter(property: 'analyses.analysis.type', targetClass: Type::class, hydra: false),
                'analyses.analysis.type[]' => new ArrayQueryParameter(property: 'analyses.analysis.type'),
                'analyses.analysis.type.code' => new ExactStringQueryParameter(property: 'analyses.analysis.type.code', hydra: false),
                'analyses.analysis.type.code[]' => new ArrayQueryParameter(property: 'analyses.analysis.type.code'),
                'analyses.analysis.type.group' => new ExactStringQueryParameter(property: 'analyses.analysis.type.group', hydra: false),
                'analyses.analysis.type.group[]' => new ArrayQueryParameter(property: 'analyses.analysis.type.group'),
                'analyses.analysis.year' => new IntegerRangeQueryParameter(property: 'analyses.analysis.year', hydra: false),
                'analyses.analysis.year[]' => new ArrayQueryParameter(property: 'analyses.analysis.year', itemsSchema: ['type' => 'integer']),
                'exists[analyses.analysis.laboratory]' => new ExistsQueryParameter(property: 'analyses.analysis.laboratory', hydra: false),
                'exists[analyses.analysis.responsible]' => new ExistsQueryParameter(property: 'analyses.analysis.responsible', hydra: false),
                'exists[analyses.analysis.summary]' => new ExistsQueryParameter(property: 'analyses.analysis.summary', hydra: false),
                // ------ stratigraphicUnit subresource (prefix: `stratigraphicUnit`)
                'exists[stratigraphicUnit.chronologyLower]' => new ExistsQueryParameter(property: 'stratigraphicUnit.chronologyLower', hydra: false),
                'exists[stratigraphicUnit.chronologyUpper]' => new ExistsQueryParameter(property: 'stratigraphicUnit.chronologyUpper', hydra: false),
                'exists[stratigraphicUnit.description]' => new ExistsQueryParameter(property: 'stratigraphicUnit.description', hydra: false),
                'exists[stratigraphicUnit.interpretation]' => new ExistsQueryParameter(property: 'stratigraphicUnit.interpretation', hydra: false),
                'stratigraphicUnit.area' => new ExactStringQueryParameter(property: 'stratigraphicUnit.area', hydra: false),
                'stratigraphicUnit.area[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.area'),
                'stratigraphicUnit.building' => new ExactStringQueryParameter(property: 'stratigraphicUnit.building', hydra: false),
                'stratigraphicUnit.building[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.building'),
                'stratigraphicUnit.chronologyLower' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyLower', hydra: false),
                'stratigraphicUnit.chronologyLower[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.chronologyLower', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.chronologyUpper' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyUpper', hydra: false),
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
                'age' => new IriQueryParameter(property: 'age', targetClass: Age::class, hydra: false),
                'age[]' => new ArrayQueryParameter(property: 'age'),
                'analyses.summary' => new PartialStringQueryParameter(property: 'analyses.summary', hydra: false),
                'exists[age]' => new ExistsQueryParameter(property: 'age', hydra: false),
                'exists[analyses]' => new ExistsQueryParameter(property: 'analyses', hydra: false),
                'exists[analyses.summary]' => new ExistsQueryParameter(property: 'analyses.summary', hydra: false),
                'exists[notes]' => new ExistsQueryParameter(property: 'notes', hydra: false),
                'exists[sex]' => new ExistsQueryParameter(property: 'sex', hydra: false),
                'granted' => new GrantedParentStratigraphicUnitQueryParameter(hydra: false),
                'identifier' => new PartialStringQueryParameter(property: 'identifier', hydra: false),
                'notes' => new UnaccentedQueryParameter(property: 'notes', hydra: false),
                'search' => new QueryParameter(
                    filter: 'app.filter.individual_code_search',
                    property: 'codeView.code',
                    hydra: false,
                ),
                'sex' => new IriQueryParameter(property: 'sex', targetClass: Sex::class, hydra: false),
                'sex[]' => new ArrayQueryParameter(property: 'sex'),
                'stratigraphicUnit' => new IriQueryParameter(property: 'stratigraphicUnit', targetClass: StratigraphicUnit::class, hydra: false),
                'stratigraphicUnit[]' => new ArrayQueryParameter(property: 'stratigraphicUnit'),
                'order[age.id]' => new RequestedOrderQueryParameter(property: 'age.id'),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[identifier]' => new RequestedOrderQueryParameter(property: 'identifier'),
                'order[sex.id]' => new RequestedOrderQueryParameter(property: 'sex.id'),
                'order[stratigraphicUnit.codeView.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.codeView.code'),
                'order[stratigraphicUnit.site.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.site.code'),
            ],
        ),
        new Get(
            uriTemplate: '/features/extent_matched/individuals',
            defaults: ['typeName' => 'mgr:archaeological_sites', 'parentAccessor' => 'stratigraphicUnit.site'],
            normalizationContext: ['groups' => ['wfs_extent_matched:read']],
            output: WfsGetFeatureCollectionExtentMatched::class,
            provider: GeoserverAggregatedExtentMatchedProvider::class,
            parameters: [
                // ------ analyses subresource (prefix: `analyses.analysis`)
                'analyses.analysis.createdBy.email' => new ExactStringQueryParameter(property: 'analyses.analysis.createdBy.email', hydra: false),
                'analyses.analysis.createdBy.email[]' => new ArrayQueryParameter(property: 'analyses.analysis.createdBy.email'),
                'analyses.analysis.identifier' => new PartialStringQueryParameter(property: 'analyses.analysis.identifier', hydra: false),
                'analyses.analysis.laboratory' => new PartialStringQueryParameter(property: 'analyses.analysis.laboratory', hydra: false),
                'analyses.analysis.responsible' => new PartialStringQueryParameter(property: 'analyses.analysis.responsible', hydra: false),
                'analyses.analysis.status' => new IntegerExactQueryParameter(property: 'analyses.analysis.status', hydra: false),
                'analyses.analysis.status[]' => new ArrayQueryParameter(property: 'analyses.analysis.status', itemsSchema: ['type' => 'integer']),
                'analyses.analysis.summary' => new UnaccentedQueryParameter(property: 'analyses.analysis.summary', hydra: false),
                'analyses.analysis.type' => new IriQueryParameter(property: 'analyses.analysis.type', targetClass: Type::class, hydra: false),
                'analyses.analysis.type[]' => new ArrayQueryParameter(property: 'analyses.analysis.type'),
                'analyses.analysis.type.code' => new ExactStringQueryParameter(property: 'analyses.analysis.type.code', hydra: false),
                'analyses.analysis.type.code[]' => new ArrayQueryParameter(property: 'analyses.analysis.type.code'),
                'analyses.analysis.type.group' => new ExactStringQueryParameter(property: 'analyses.analysis.type.group', hydra: false),
                'analyses.analysis.type.group[]' => new ArrayQueryParameter(property: 'analyses.analysis.type.group'),
                'analyses.analysis.year' => new IntegerRangeQueryParameter(property: 'analyses.analysis.year', hydra: false),
                'analyses.analysis.year[]' => new ArrayQueryParameter(property: 'analyses.analysis.year', itemsSchema: ['type' => 'integer']),
                'exists[analyses.analysis.laboratory]' => new ExistsQueryParameter(property: 'analyses.analysis.laboratory', hydra: false),
                'exists[analyses.analysis.responsible]' => new ExistsQueryParameter(property: 'analyses.analysis.responsible', hydra: false),
                'exists[analyses.analysis.summary]' => new ExistsQueryParameter(property: 'analyses.analysis.summary', hydra: false),
                // ------ stratigraphicUnit subresource (prefix: `stratigraphicUnit`)
                'exists[stratigraphicUnit.chronologyLower]' => new ExistsQueryParameter(property: 'stratigraphicUnit.chronologyLower', hydra: false),
                'exists[stratigraphicUnit.chronologyUpper]' => new ExistsQueryParameter(property: 'stratigraphicUnit.chronologyUpper', hydra: false),
                'exists[stratigraphicUnit.description]' => new ExistsQueryParameter(property: 'stratigraphicUnit.description', hydra: false),
                'exists[stratigraphicUnit.interpretation]' => new ExistsQueryParameter(property: 'stratigraphicUnit.interpretation', hydra: false),
                'stratigraphicUnit.area' => new ExactStringQueryParameter(property: 'stratigraphicUnit.area', hydra: false),
                'stratigraphicUnit.area[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.area'),
                'stratigraphicUnit.building' => new ExactStringQueryParameter(property: 'stratigraphicUnit.building', hydra: false),
                'stratigraphicUnit.building[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.building'),
                'stratigraphicUnit.chronologyLower' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyLower', hydra: false),
                'stratigraphicUnit.chronologyLower[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.chronologyLower', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.chronologyUpper' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyUpper', hydra: false),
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
                'age' => new IriQueryParameter(property: 'age', targetClass: Age::class, hydra: false),
                'age[]' => new ArrayQueryParameter(property: 'age'),
                'analyses.summary' => new PartialStringQueryParameter(property: 'analyses.summary', hydra: false),
                'exists[age]' => new ExistsQueryParameter(property: 'age', hydra: false),
                'exists[analyses]' => new ExistsQueryParameter(property: 'analyses', hydra: false),
                'exists[analyses.summary]' => new ExistsQueryParameter(property: 'analyses.summary', hydra: false),
                'exists[notes]' => new ExistsQueryParameter(property: 'notes', hydra: false),
                'exists[sex]' => new ExistsQueryParameter(property: 'sex', hydra: false),
                'granted' => new GrantedParentStratigraphicUnitQueryParameter(hydra: false),
                'identifier' => new PartialStringQueryParameter(property: 'identifier', hydra: false),
                'notes' => new UnaccentedQueryParameter(property: 'notes', hydra: false),
                'search' => new QueryParameter(
                    filter: 'app.filter.individual_code_search',
                    property: 'codeView.code',
                    hydra: false,
                ),
                'sex' => new IriQueryParameter(property: 'sex', targetClass: Sex::class, hydra: false),
                'sex[]' => new ArrayQueryParameter(property: 'sex'),
                'stratigraphicUnit' => new IriQueryParameter(property: 'stratigraphicUnit', targetClass: StratigraphicUnit::class, hydra: false),
                'stratigraphicUnit[]' => new ArrayQueryParameter(property: 'stratigraphicUnit'),
                'order[age.id]' => new RequestedOrderQueryParameter(property: 'age.id'),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[identifier]' => new RequestedOrderQueryParameter(property: 'identifier'),
                'order[sex.id]' => new RequestedOrderQueryParameter(property: 'sex.id'),
                'order[stratigraphicUnit.codeView.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.codeView.code'),
                'order[stratigraphicUnit.site.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.site.code'),
            ],
        ),
        new ExportFeatureCollection(
            uriTemplate: '/features/export/individuals',
            typeName: 'mgr:individuals',
            parameters: [
                // ------ analyses subresource (prefix: `analyses.analysis`)
                'analyses.analysis.createdBy.email' => new ExactStringQueryParameter(property: 'analyses.analysis.createdBy.email'),
                'analyses.analysis.createdBy.email[]' => new ArrayQueryParameter(property: 'analyses.analysis.createdBy.email'),
                'analyses.analysis.identifier' => new PartialStringQueryParameter(property: 'analyses.analysis.identifier'),
                'analyses.analysis.laboratory' => new PartialStringQueryParameter(property: 'analyses.analysis.laboratory'),
                'analyses.analysis.responsible' => new PartialStringQueryParameter(property: 'analyses.analysis.responsible'),
                'analyses.analysis.status' => new IntegerExactQueryParameter(property: 'analyses.analysis.status'),
                'analyses.analysis.status[]' => new ArrayQueryParameter(property: 'analyses.analysis.status', itemsSchema: ['type' => 'integer']),
                'analyses.analysis.summary' => new UnaccentedQueryParameter(property: 'analyses.analysis.summary'),
                'analyses.analysis.type' => new IriQueryParameter(property: 'analyses.analysis.type', targetClass: Type::class),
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
                // ------ stratigraphicUnit subresource (prefix: `stratigraphicUnit`)
                'exists[stratigraphicUnit.chronologyLower]' => new ExistsQueryParameter(property: 'stratigraphicUnit.chronologyLower'),
                'exists[stratigraphicUnit.chronologyUpper]' => new ExistsQueryParameter(property: 'stratigraphicUnit.chronologyUpper'),
                'exists[stratigraphicUnit.description]' => new ExistsQueryParameter(property: 'stratigraphicUnit.description'),
                'exists[stratigraphicUnit.interpretation]' => new ExistsQueryParameter(property: 'stratigraphicUnit.interpretation'),
                'stratigraphicUnit.area' => new ExactStringQueryParameter(property: 'stratigraphicUnit.area'),
                'stratigraphicUnit.area[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.area'),
                'stratigraphicUnit.building' => new ExactStringQueryParameter(property: 'stratigraphicUnit.building'),
                'stratigraphicUnit.building[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.building'),
                'stratigraphicUnit.chronologyLower' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyLower'),
                'stratigraphicUnit.chronologyLower[]' => new ArrayQueryParameter(property: 'stratigraphicUnit.chronologyLower', itemsSchema: ['type' => 'integer']),
                'stratigraphicUnit.chronologyUpper' => new IntegerRangeQueryParameter(property: 'stratigraphicUnit.chronologyUpper'),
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
                'age' => new IriQueryParameter(property: 'age', targetClass: Age::class),
                'age[]' => new ArrayQueryParameter(property: 'age'),
                'analyses.summary' => new PartialStringQueryParameter(property: 'analyses.summary'),
                'exists[age]' => new ExistsQueryParameter(property: 'age'),
                'exists[analyses]' => new ExistsQueryParameter(property: 'analyses'),
                'exists[analyses.summary]' => new ExistsQueryParameter(property: 'analyses.summary'),
                'exists[notes]' => new ExistsQueryParameter(property: 'notes'),
                'exists[sex]' => new ExistsQueryParameter(property: 'sex'),
                'granted' => new GrantedParentStratigraphicUnitQueryParameter(),
                'identifier' => new PartialStringQueryParameter(property: 'identifier'),
                'notes' => new UnaccentedQueryParameter(property: 'notes'),
                'search' => new QueryParameter(
                    filter: 'app.filter.individual_code_search',
                    property: 'codeView.code',
                ),
                'sex' => new IriQueryParameter(property: 'sex', targetClass: Sex::class),
                'sex[]' => new ArrayQueryParameter(property: 'sex'),
                'stratigraphicUnit' => new IriQueryParameter(property: 'stratigraphicUnit', targetClass: StratigraphicUnit::class),
                'stratigraphicUnit[]' => new ArrayQueryParameter(property: 'stratigraphicUnit'),
                'order[age.id]' => new RequestedOrderQueryParameter(property: 'age.id'),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[identifier]' => new RequestedOrderQueryParameter(property: 'identifier'),
                'order[sex.id]' => new RequestedOrderQueryParameter(property: 'sex.id'),
                'order[stratigraphicUnit.codeView.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.codeView.code'),
                'order[stratigraphicUnit.site.code]' => new RequestedOrderQueryParameter(property: 'stratigraphicUnit.site.code'),
            ],
        ),
    ],
    normalizationContext: ['groups' => ['individual:acl:read']],
    denormalizationContext: ['groups' => ['individual:create']],
    order: ['id' => 'DESC'],
)]
#[AppAssert\IsUniqueInSite(groups: ['validation:individual:create'])]
class Individual
{
    #[ORM\OneToOne(
        targetEntity: IndividualCodeView::class,
        mappedBy: 'individual',
    )]
    private ?IndividualCodeView $codeView = null;
    #[ORM\Id,
        ORM\GeneratedValue(strategy: 'SEQUENCE'),
        ORM\Column(type: 'bigint', unique: true)]
    #[Groups([
        'individual:acl:read',
        'individual:export',
    ])]
    #[ApiProperty(required: true)]
    private int $id;

    #[ORM\ManyToOne(targetEntity: StratigraphicUnit::class, inversedBy: 'individuals')]
    #[ORM\JoinColumn(name: 'stratigraphic_unit_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    #[Groups([
        'individual:acl:read',
        'individual:create',
        'individual:export',
    ])]
    #[Assert\NotBlank(groups: [
        'validation:individual:create',
    ])]
    private StratigraphicUnit $stratigraphicUnit;

    #[ORM\Column(type: 'string')]
    #[Assert\NotBlank(groups: [
        'validation:individual:create',
    ])]
    #[Groups([
        'individual:acl:read',
        'individual:create',
        'individual:export',
    ])]
    private string $identifier;

    #[ORM\ManyToOne(targetEntity: Age::class)]
    #[ORM\JoinColumn(name: 'age_id', referencedColumnName: 'id', nullable: true, onDelete: 'RESTRICT')]
    #[Groups([
        'individual:acl:read',
        'individual:create',
        'individual:export',
    ])]
    private ?Age $age = null;

    #[ORM\ManyToOne(targetEntity: Sex::class)]
    #[ORM\JoinColumn(name: 'sex_id', referencedColumnName: 'id', nullable: true, onDelete: 'RESTRICT')]
    #[Groups([
        'individual:acl:read',
        'individual:create',
        'individual:export',
    ])]
    private ?Sex $sex = null;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Groups([
        'individual:acl:read',
        'individual:create',
        'individual:export',
    ])]
    private ?string $notes;

    /** @var Collection<AnalysisIndividual> */
    #[ORM\OneToMany(
        targetEntity: AnalysisIndividual::class,
        mappedBy: 'subject',
        cascade: ['persist', 'remove'],
        orphanRemoval: true,
    )]
    private Collection $analyses;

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

    public function setStratigraphicUnit(StratigraphicUnit $stratigraphicUnit): Individual
    {
        $this->stratigraphicUnit = $stratigraphicUnit;

        return $this;
    }

    public function getIdentifier(): string
    {
        return $this->identifier;
    }

    public function setIdentifier(string $identifier): Individual
    {
        $this->identifier = $identifier;

        return $this;
    }

    public function getAge(): ?Age
    {
        return $this->age;
    }

    public function setAge(?Age $age): Individual
    {
        $this->age = $age;

        return $this;
    }

    public function getSex(): ?Sex
    {
        return $this->sex;
    }

    public function setSex(?Sex $sex): Individual
    {
        $this->sex = $sex ?? null;

        return $this;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function setNotes(?string $notes): Individual
    {
        $this->notes = $notes ?? null;

        return $this;
    }

    public function getAnalyses(): Collection
    {
        return $this->analyses;
    }

    public function setAnalyses(Collection $analyses): Individual
    {
        $this->analyses = $analyses;

        return $this;
    }

    #[Groups([
        'individual:acl:read',
        'individual:export',
    ])]
    #[ApiProperty(required: true)]
    public function getCode(): string
    {
        return $this->codeView->getCode();
    }
}
