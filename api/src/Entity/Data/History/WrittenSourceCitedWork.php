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
use App\Entity\Vocabulary\Century;
use App\Entity\Vocabulary\History\Author;
use App\Entity\Vocabulary\History\CitedWork;
use App\Entity\Vocabulary\Region;
use App\Metadata\QueryParameter\ArrayQueryParameter;
use App\Metadata\QueryParameter\ExistsQueryParameter;
use App\Metadata\QueryParameter\IntegerExactQueryParameter;
use App\Metadata\QueryParameter\IriQueryParameter;
use App\Metadata\QueryParameter\MultiPropertyUnaccentedQueryParameter;
use App\Metadata\QueryParameter\OptionalUpperLimitRangeOverlapQueryParameter;
use App\Metadata\QueryParameter\RequestedOrderQueryParameter;
use App\Metadata\QueryParameter\UnaccentedQueryParameter;
use App\Validator as AppAssert;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\Mapping\SequenceGenerator;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(
    name: 'history_written_sources_cited_works',
)]
#[ApiResource(
    shortName: 'HistoryWrittenSourceCitedWork',
    operations: [
        new Get(
            uriTemplate: '/data/history/written_sources_cited_works/{id}',
        ),
        new GetCollection(
            uriTemplate: '/data/history/written_sources_cited_works',
            formats: ['jsonld' => 'application/ld+json', 'csv' => 'text/csv'],
            parameters: [
                'citedWork' => new IriQueryParameter(property: 'citedWork', targetClass: CitedWork::class),
                'citedWork[]' => new ArrayQueryParameter(property: 'citedWork'),
                'exists[writtenSource.publicationDetails]' => new ExistsQueryParameter(property: 'writtenSource.publicationDetails'),
                'exists[writtenSource.subtitle]' => new ExistsQueryParameter(property: 'writtenSource.subtitle'),
                'exists[writtenSource.title]' => new ExistsQueryParameter(property: 'writtenSource.title'),
                'exists[yearCompletedUpper]' => new ExistsQueryParameter(property: 'yearCompletedUpper'),
                'order[citedWork.value]' => new RequestedOrderQueryParameter(property: 'citedWork.value'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[writtenSource.author.value]' => new RequestedOrderQueryParameter(property: 'writtenSource.author.value'),
                'order[writtenSource.title]' => new RequestedOrderQueryParameter(property: 'writtenSource.title'),
                'order[yearCompleted]' => new RequestedOrderQueryParameter(property: 'yearCompleted'),
                'order[yearCompletedUpper]' => new RequestedOrderQueryParameter(property: 'yearCompletedUpper'),
                'search' => new MultiPropertyUnaccentedQueryParameter(
                    property: 'search',
                    properties: ['writtenSource.title', 'writtenSource.author.value', 'writtenSource.author.variant'],
                ),
                'writtenSource' => new IriQueryParameter(property: 'writtenSource', targetClass: WrittenSource::class),
                'writtenSource[]' => new ArrayQueryParameter(property: 'writtenSource'),
                'writtenSource.author' => new IriQueryParameter(property: 'writtenSource.author', targetClass: Author::class),
                'writtenSource.author[]' => new ArrayQueryParameter(property: 'writtenSource.author'),
                'writtenSource.centuries.century' => new IriQueryParameter(property: 'writtenSource.centuries.century', targetClass: Century::class),
                'writtenSource.centuries.century[]' => new ArrayQueryParameter(property: 'writtenSource.centuries.century'),
                'writtenSource.publicationDetails' => new UnaccentedQueryParameter(property: 'writtenSource.publicationDetails'),
                'writtenSource.regions.region' => new IriQueryParameter(property: 'writtenSource.regions.region', targetClass: Region::class),
                'writtenSource.regions.region[]' => new ArrayQueryParameter(property: 'writtenSource.regions.region'),
                'writtenSource.subtitle' => new UnaccentedQueryParameter(property: 'writtenSource.subtitle'),
                'writtenSource.title' => new UnaccentedQueryParameter(property: 'writtenSource.title'),
                'yearCompleted' => new OptionalUpperLimitRangeOverlapQueryParameter(
                    property: 'yearCompleted',
                    upperProperty: 'yearCompletedUpper',
                ),
                'yearCompleted[]' => new ArrayQueryParameter(property: 'yearCompleted', itemsSchema: ['type' => 'integer']),
                'yearCompletedUpper' => new IntegerExactQueryParameter(property: 'yearCompletedUpper'),
                'yearCompletedUpper[]' => new ArrayQueryParameter(property: 'yearCompletedUpper', itemsSchema: ['type' => 'integer']),
            ],
        ),
        new GetCollection(
            uriTemplate: '/data/history/written_sources/{parentId}/cited_works',
            formats: ['jsonld' => 'application/ld+json', 'csv' => 'text/csv'],
            uriVariables: [
                'parentId' => new Link(
                    toProperty: 'writtenSource',
                    fromClass: WrittenSource::class,
                ),
            ],
            parameters: [
                'citedWork' => new IriQueryParameter(property: 'citedWork', targetClass: CitedWork::class),
                'citedWork[]' => new ArrayQueryParameter(property: 'citedWork'),
                'exists[writtenSource.publicationDetails]' => new ExistsQueryParameter(property: 'writtenSource.publicationDetails'),
                'exists[writtenSource.subtitle]' => new ExistsQueryParameter(property: 'writtenSource.subtitle'),
                'exists[writtenSource.title]' => new ExistsQueryParameter(property: 'writtenSource.title'),
                'exists[yearCompletedUpper]' => new ExistsQueryParameter(property: 'yearCompletedUpper'),
                'order[citedWork.value]' => new RequestedOrderQueryParameter(property: 'citedWork.value'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[writtenSource.author.value]' => new RequestedOrderQueryParameter(property: 'writtenSource.author.value'),
                'order[writtenSource.title]' => new RequestedOrderQueryParameter(property: 'writtenSource.title'),
                'order[yearCompleted]' => new RequestedOrderQueryParameter(property: 'yearCompleted'),
                'order[yearCompletedUpper]' => new RequestedOrderQueryParameter(property: 'yearCompletedUpper'),
                'search' => new MultiPropertyUnaccentedQueryParameter(
                    property: 'search',
                    properties: ['writtenSource.title', 'writtenSource.author.value', 'writtenSource.author.variant'],
                ),
                'writtenSource' => new IriQueryParameter(property: 'writtenSource', targetClass: WrittenSource::class),
                'writtenSource[]' => new ArrayQueryParameter(property: 'writtenSource'),
                'writtenSource.author' => new IriQueryParameter(property: 'writtenSource.author', targetClass: Author::class),
                'writtenSource.author[]' => new ArrayQueryParameter(property: 'writtenSource.author'),
                'writtenSource.centuries.century' => new IriQueryParameter(property: 'writtenSource.centuries.century', targetClass: Century::class),
                'writtenSource.centuries.century[]' => new ArrayQueryParameter(property: 'writtenSource.centuries.century'),
                'writtenSource.publicationDetails' => new UnaccentedQueryParameter(property: 'writtenSource.publicationDetails'),
                'writtenSource.regions.region' => new IriQueryParameter(property: 'writtenSource.regions.region', targetClass: Region::class),
                'writtenSource.regions.region[]' => new ArrayQueryParameter(property: 'writtenSource.regions.region'),
                'writtenSource.subtitle' => new UnaccentedQueryParameter(property: 'writtenSource.subtitle'),
                'writtenSource.title' => new UnaccentedQueryParameter(property: 'writtenSource.title'),
                'yearCompleted' => new OptionalUpperLimitRangeOverlapQueryParameter(
                    property: 'yearCompleted',
                    upperProperty: 'yearCompletedUpper',
                ),
                'yearCompleted[]' => new ArrayQueryParameter(property: 'yearCompleted', itemsSchema: ['type' => 'integer']),
                'yearCompletedUpper' => new IntegerExactQueryParameter(property: 'yearCompletedUpper'),
                'yearCompletedUpper[]' => new ArrayQueryParameter(property: 'yearCompletedUpper', itemsSchema: ['type' => 'integer']),
            ],
        ),
        new Post(
            uriTemplate: '/data/history/written_sources_cited_works',
            securityPostDenormalize: 'is_granted("create", object)',
            validationContext: ['groups' => ['validation:history_written_sources_cited_works:create']],
        ),
        new Patch(
            uriTemplate: '/data/history/written_sources_cited_works/{id}',
            security: 'is_granted("update", object)',
        ),
        new Delete(
            uriTemplate: '/data/history/written_sources_cited_works/{id}',
            security: 'is_granted("delete", object)',
        ),
    ],
    normalizationContext: ['groups' => ['history_written_sources_cited_works:acl:read']],
    denormalizationContext: ['groups' => ['history_written_sources_cited_works:create']],
    order: ['id' => 'DESC'],
)]
class WrittenSourceCitedWork
{
    #[ORM\Id,
        ORM\GeneratedValue(strategy: 'SEQUENCE'),
        ORM\Column(type: 'bigint', unique: true)]
    #[SequenceGenerator(sequenceName: 'history_cit_item_id_seq')]
    #[Groups([
        'history_written_sources_cited_works:acl:read',
        'history_written_sources_cited_works:export',
    ])]
    #[ApiProperty(required: true)]
    private int $id;

    #[ORM\ManyToOne(targetEntity: WrittenSource::class, inversedBy: 'citedWorks')]
    #[ORM\JoinColumn(name: 'written_source_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    #[Groups([
        'history_written_sources_cited_works:acl:read',
        'history_written_sources_cited_works:export',
        'history_written_sources_cited_works:create',
    ])]
    #[Assert\NotBlank(groups: [
        'validation:history_written_sources_cited_works:create',
    ])]
    #[ApiProperty(required: true)]
    private WrittenSource $writtenSource;

    #[ORM\ManyToOne(targetEntity: CitedWork::class)]
    #[ORM\JoinColumn(name: 'cited_work_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    #[Groups([
        'history_written_sources_cited_works:acl:read',
        'history_written_sources_cited_works:export',
        'history_written_sources_cited_works:create',
    ])]
    #[Assert\NotBlank(groups: [
        'validation:history_written_sources_cited_works:create',
    ])]
    #[ApiProperty(required: true)]
    private CitedWork $citedWork;

    #[ORM\Column(type: 'smallint')]
    #[Groups([
        'history_written_sources_cited_works:create',
        'history_written_sources_cited_works:acl:read',
    ])]
    #[Assert\AtLeastOneOf([
        new Assert\Sequentially([
            new Assert\GreaterThanOrEqual(value: -32768),
            new AppAssert\IsLessThanOrEqualToCurrentYear(),
        ],
            groups: ['validation:history_written_sources_cited_works:create']),
    ],
        groups: ['validation:history_written_sources_cited_works:create']
    )]
    #[Assert\LessThanOrEqual(propertyPath: 'yearCompletedUpper', groups: ['validation:history_written_sources_cited_works:create'])]
    #[ApiProperty(required: true)]
    private int $yearCompleted;

    #[ORM\Column(type: 'smallint', nullable: true)]
    #[Groups([
        'history_written_sources_cited_works:create',
        'history_written_sources_cited_works:acl:read',
    ])]
    #[Assert\AtLeastOneOf([
        new Assert\Sequentially([
            new Assert\GreaterThanOrEqual(value: -32768),
            new AppAssert\IsLessThanOrEqualToCurrentYear(),
        ],
            groups: ['validation:history_written_sources_cited_works:create']),
    ],
        groups: ['validation:history_written_sources_cited_works:create']
    )]
    #[Assert\GreaterThanOrEqual(propertyPath: 'yearCompleted', groups: ['validation:history_written_sources_cited_works:create'])]
    #[ApiProperty(required: true)]
    private ?int $yearCompletedUpper;

    public function getId(): int
    {
        return $this->id;
    }

    public function getWrittenSource(): WrittenSource
    {
        return $this->writtenSource;
    }

    public function setWrittenSource(WrittenSource $writtenSource): WrittenSourceCitedWork
    {
        $this->writtenSource = $writtenSource;

        return $this;
    }

    public function getCitedWork(): CitedWork
    {
        return $this->citedWork;
    }

    public function setCitedWork(CitedWork $citedWork): WrittenSourceCitedWork
    {
        $this->citedWork = $citedWork;

        return $this;
    }

    public function getYearCompleted(): int
    {
        return $this->yearCompleted;
    }

    public function setYearCompleted(int $yearCompleted): WrittenSourceCitedWork
    {
        $this->yearCompleted = $yearCompleted;

        return $this;
    }

    public function getYearCompletedUpper(): ?int
    {
        return $this->yearCompletedUpper;
    }

    public function setYearCompletedUpper(?int $yearCompletedUpper): WrittenSourceCitedWork
    {
        $this->yearCompletedUpper = $yearCompletedUpper;

        return $this;
    }

    #[Groups([
        'history_written_sources_cited_works:export',
    ])]
    public function getYearCompletedRange(): string
    {
        return implode('-', array_filter([$this->yearCompleted, $this->yearCompletedUpper]));
    }
}
