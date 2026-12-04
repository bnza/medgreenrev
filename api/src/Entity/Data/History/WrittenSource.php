<?php

namespace App\Entity\Data\History;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Entity\Data\Join\WrittenSourceCentury;
use App\Entity\Data\Join\WrittenSourceRegion;
use App\Entity\Vocabulary\Century;
use App\Entity\Vocabulary\History\Author;
use App\Entity\Vocabulary\History\CitedWork;
use App\Entity\Vocabulary\History\WrittenSourceType;
use App\Entity\Vocabulary\Region;
use App\Metadata\QueryParameter\ArrayQueryParameter;
use App\Metadata\QueryParameter\DynamicCollectionOrderQueryParameter;
use App\Metadata\QueryParameter\ExistsQueryParameter;
use App\Metadata\QueryParameter\IriQueryParameter;
use App\Metadata\QueryParameter\MultiPropertyUnaccentedQueryParameter;
use App\Metadata\QueryParameter\RequestedOrderQueryParameter;
use App\Metadata\QueryParameter\UnaccentedQueryParameter;
use App\Repository\HistoryWrittenSourceRepository;
use App\Util\EntityOneToManyRelationshipSynchronizer;
use App\Validator as AppAssert;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\Mapping\SequenceGenerator;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\TypeInfo\Type;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: HistoryWrittenSourceRepository::class)]
#[ORM\Table(
    name: 'history_written_sources'
)]
#[ApiResource(
    shortName: 'HistoryWrittenSource',
    operations: [
        new Get(
            uriTemplate: '/data/history/written_sources/{id}',
        ),
        new GetCollection(
            uriTemplate: '/data/history/written_sources',
            formats: ['jsonld' => 'application/ld+json', 'csv' => 'text/csv'],
            parameters: [
                'author' => new IriQueryParameter(property: 'author', targetClass: Author::class),
                'author[]' => new ArrayQueryParameter(property: 'author'),
                'author.value' => new UnaccentedQueryParameter(property: 'author.value'),
                'centuries.century' => new IriQueryParameter(property: 'centuries.century', targetClass: Century::class),
                'centuries.century[]' => new ArrayQueryParameter(property: 'centuries.century'),
                'citedWorks.citedWork' => new IriQueryParameter(property: 'citedWorks.citedWork', targetClass: CitedWork::class),
                'citedWorks.citedWork[]' => new ArrayQueryParameter(property: 'citedWorks.citedWork'),
                'exists[notes]' => new ExistsQueryParameter(property: 'notes'),
                'exists[subtitle]' => new ExistsQueryParameter(property: 'subtitle'),
                'notes' => new UnaccentedQueryParameter(property: 'notes'),
                'order[author.value]' => new RequestedOrderQueryParameter(property: 'author.value'),
                'order[centuries.century.chronologyLower]' => new DynamicCollectionOrderQueryParameter(
                    property: 'centuries.century.chronologyLower',
                    lowerProperty: 'centuries.century.chronologyLower',
                    upperProperty: 'centuries.century.chronologyUpper',
                ),
                'order[centuries.century.chronologyUpper]' => new DynamicCollectionOrderQueryParameter(
                    property: 'centuries.century.chronologyUpper',
                    lowerProperty: 'centuries.century.chronologyLower',
                    upperProperty: 'centuries.century.chronologyUpper',
                ),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[publicationDetails]' => new RequestedOrderQueryParameter(property: 'publicationDetails'),
                'order[subtitle]' => new RequestedOrderQueryParameter(property: 'subtitle'),
                'order[title]' => new RequestedOrderQueryParameter(property: 'title'),
                'order[writtenSourceType.value]' => new RequestedOrderQueryParameter(property: 'writtenSourceType.value'),
                'publicationDetails' => new UnaccentedQueryParameter(property: 'publicationDetails'),
                'regions.region' => new IriQueryParameter(property: 'regions.region', targetClass: Region::class),
                'regions.region[]' => new ArrayQueryParameter(property: 'regions.region'),
                'search' => new MultiPropertyUnaccentedQueryParameter(
                    property: 'search',
                    properties: ['title', 'author.value', 'author.variant'],
                ),
                'subtitle' => new UnaccentedQueryParameter(property: 'subtitle'),
                'title' => new UnaccentedQueryParameter(property: 'title'),
                'writtenSourceType' => new IriQueryParameter(property: 'writtenSourceType', targetClass: WrittenSourceType::class),
                'writtenSourceType[]' => new ArrayQueryParameter(property: 'writtenSourceType'),
            ],
        ),
        new Post(
            uriTemplate: '/data/history/written_sources',
            securityPostDenormalize: 'is_granted("create", object)',
            validationContext: ['groups' => ['validation:history_written_source:create']],
        ),
        new Patch(
            uriTemplate: '/data/history/written_sources/{id}',
            security: 'is_granted("update", object)',
        ),
        new Delete(
            uriTemplate: '/data/history/written_sources/{id}',
            security: 'is_granted("delete", object)',
            validationContext: ['groups' => ['validation:written_sources:delete']],
            validate: true
        ),
    ],
    normalizationContext: ['groups' => ['history_written_source:acl:read']],
    denormalizationContext: ['groups' => ['history_written_source:create']],
    order: ['id' => 'DESC'],
)]
#[AppAssert\NotReferenced(self::class, message: 'Cannot delete the written source because it is referenced by: {{ classes }}.', groups: ['validation:written_sources:delete'])]
class WrittenSource
{
    #[ORM\Id,
        ORM\GeneratedValue(strategy: 'SEQUENCE'),
        ORM\Column(type: 'bigint', unique: true)]
    #[SequenceGenerator(sequenceName: 'history_cit_item_id_seq')]
    #[Groups([
        'history_written_source:acl:read',
        'history_written_source:export',
    ])]
    #[ApiProperty(required: true)]
    private int $id;

    //    #[ORM\ManyToOne(targetEntity: Language::class)]
    //    #[ORM\JoinColumn(name: 'age_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    //    #[Groups([
    //        'history_written_source:acl:read',
    //        'history_written_source:export',
    //        'history_written_source:create',
    //    ])]
    //    #[ApiProperty(required: true)]
    //    private Language $language;

    #[ORM\ManyToOne(targetEntity: WrittenSourceType::class)]
    #[ORM\JoinColumn(name: 'written_source_type_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    #[Groups([
        'history_written_source:acl:read',
        'history_written_source:export',
        'history_written_source:create',
        'history_written_sources_cited_works:acl:read',
        'history_written_sources_cited_works:export',
    ])]
    #[Assert\NotBlank(groups: [
        'validation:history_written_source:create',
    ])]
    #[ApiProperty(required: true)]
    private WrittenSourceType $writtenSourceType;

    #[ORM\ManyToOne(targetEntity: Author::class)]
    #[ORM\JoinColumn(name: 'author_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    #[Groups([
        'history_written_source:acl:read',
        'history_written_source:export',
        'history_written_source:create',
        'history_written_sources_cited_works:acl:read',
        'history_written_sources_cited_works:export',
    ])]
    #[Assert\NotBlank(groups: [
        'validation:history_written_source:create',
    ])]
    #[ApiProperty(required: true)]
    private Author $author;

    #[ORM\Column(type: 'string')]
    #[Groups([
        'history_written_source:acl:read',
        'history_written_source:export',
        'history_written_source:create',
        'history_written_sources_cited_works:acl:read',
        'history_written_sources_cited_works:export',
    ])]
    #[Assert\NotBlank(groups: [
        'validation:history_written_source:create',
    ])]
    #[ApiProperty(required: true)]
    private string $title;

    #[ORM\Column(type: 'string', nullable: true)]
    #[Groups([
        'history_written_source:acl:read',
        'history_written_source:export',
        'history_written_source:create',
        'history_written_sources_cited_works:export',
    ])]
    private ?string $subtitle;

    #[ORM\Column(type: 'string')]
    #[Groups([
        'history_written_source:acl:read',
        'history_written_source:export',
        'history_written_source:create',
        'history_written_sources_cited_works:export',
    ])]
    #[Assert\NotBlank(groups: [
        'validation:history_written_source:create',
    ])]
    #[ApiProperty(required: true)]
    private string $publicationDetails;

    #[ORM\Column(type: 'string', nullable: true)]
    #[Groups([
        'history_written_source:acl:read',
        'history_written_source:export',
        'history_written_source:create',
        'history_written_sources_cited_works:export',
    ])]
    private ?string $notes;

    /** @var Collection<WrittenSourceCentury> */
    #[ORM\OneToMany(
        targetEntity: WrittenSourceCentury::class,
        mappedBy: 'writtenSource',
        cascade: ['persist', 'remove'],
        orphanRemoval: true,
    )]
    // see ArchaologicalSite::culturalContexts for explanation
    #[ApiProperty(
        readableLink: true,
        writableLink: false,
        nativeType: new Type\CollectionType(
            new Type\GenericType(
                new Type\ObjectType(Collection::class),
                new Type\ObjectType(Century::class),
            ),
        ),
    )]
    private Collection $centuries;

    /** @var Collection<WrittenSourceCitedWork> */
    #[ORM\OneToMany(
        targetEntity: WrittenSourceCitedWork::class,
        mappedBy: 'writtenSource',
    )]
    private Collection $citedWorks;

    /** @var Collection<WrittenSourceRegion> */
    #[ORM\OneToMany(
        targetEntity: WrittenSourceRegion::class,
        mappedBy: 'writtenSource',
        cascade: ['persist', 'remove'],
        orphanRemoval: true,
    )]
    // see ArchaologicalSite::culturalContexts for explanation
    #[ApiProperty(
        readableLink: true,
        writableLink: false,
        nativeType: new Type\CollectionType(
            new Type\GenericType(
                new Type\ObjectType(Collection::class),
                new Type\ObjectType(Region::class),
            ),
        ),
    )]
    private Collection $regions;

    private EntityOneToManyRelationshipSynchronizer $centuriesSynchronizer;

    private EntityOneToManyRelationshipSynchronizer $regionsSynchronizer;

    //    #[ORM\ManyToOne(targetEntity: User::class)]
    //    #[ORM\JoinColumn(name: 'created_by_id', referencedColumnName: 'id', onDelete: 'RESTRICT')]
    //    #[Groups([
    //        'history_written_source:acl:read',
    //    ])]
    //    private User $createdBy;

    public function __construct()
    {
        $this->centuries = new ArrayCollection();
        $this->regions = new ArrayCollection();
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getWrittenSourceType(): WrittenSourceType
    {
        return $this->writtenSourceType;
    }

    public function setWrittenSourceType(WrittenSourceType $writtenSourceType): WrittenSource
    {
        $this->writtenSourceType = $writtenSourceType;

        return $this;
    }

    public function getAuthor(): Author
    {
        return $this->author;
    }

    public function setAuthor(Author $author): WrittenSource
    {
        $this->author = $author;

        return $this;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): WrittenSource
    {
        $this->title = $title;

        return $this;
    }

    public function getSubtitle(): ?string
    {
        return $this->subtitle;
    }

    public function setSubtitle(?string $subtitle): WrittenSource
    {
        $this->subtitle = $subtitle;

        return $this;
    }

    public function getPublicationDetails(): string
    {
        return $this->publicationDetails;
    }

    public function setPublicationDetails(string $publicationDetails): WrittenSource
    {
        $this->publicationDetails = $publicationDetails;

        return $this;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function setNotes(?string $notes): WrittenSource
    {
        $this->notes = $notes;

        return $this;
    }

    private function getCenturiesSynchronizer(): EntityOneToManyRelationshipSynchronizer
    {
        if (!isset($this->centuriesSynchronizer)) {
            $this->centuriesSynchronizer = new EntityOneToManyRelationshipSynchronizer(
                $this->centuries,
                WrittenSourceCentury::class,
                'writtenSource',
                'century'
            );
        }

        return $this->centuriesSynchronizer;
    }

    #[Groups([
        'history_written_source:acl:read',
    ])]
    public function getCenturies(): Collection
    {
        return $this->centuries->map(function ($century) {
            return $century->getCentury();
        });
    }

    #[Groups([
        'history_written_source:create',
    ])]
    public function setCenturies(array|Collection $centuries): WrittenSource
    {
        if ($centuries instanceof Collection) {
            $this->centuries = $centuries;

            return $this;
        }

        $this->getCenturiesSynchronizer()->synchronize($centuries, $this);

        return $this;
    }

    #[Groups([
        'history_written_source:export',
        'history_written_sources_cited_works:export',
    ])]
    public function getCentury(): string
    {
        return implode('-', $this->centuries->map(function ($century) {
            return $century->getCentury()->value;
        })->toArray());
    }

    private function getRegionsSynchronizer(): EntityOneToManyRelationshipSynchronizer
    {
        if (!isset($this->regionsSynchronizer)) {
            $this->regionsSynchronizer = new EntityOneToManyRelationshipSynchronizer(
                $this->regions,
                WrittenSourceRegion::class,
                'writtenSource',
                'region'
            );
        }

        return $this->regionsSynchronizer;
    }

    #[Groups([
        'history_written_source:acl:read',
    ])]
    public function getRegions(): Collection
    {
        return $this->regions->map(function ($writtenSourceRegion) {
            return $writtenSourceRegion->getRegion();
        });
    }

    #[Groups([
        'history_written_source:create',
    ])]
    public function setRegions(array|Collection $regions): WrittenSource
    {
        if ($regions instanceof Collection) {
            $this->regions = $regions;

            return $this;
        }

        $this->getRegionsSynchronizer()->synchronize($regions, $this);

        return $this;
    }

    #[Groups([
        'history_written_source:export',
        'history_written_sources_cited_works:export',
    ])]
    public function getRegion(): string
    {
        return implode('-', $this->regions->map(function ($writtenSourceRegion) {
            return $writtenSourceRegion->getRegion()->getValue();
        })->toArray());
    }
}
