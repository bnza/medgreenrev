<?php

declare(strict_types=1);

namespace App\Entity\Data;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\QueryParameter;
use App\Doctrine\Filter\SearchSiteFilter;
use App\Dto\Output\WfsGetFeatureCollectionExtentMatched;
use App\Dto\Output\WfsGetFeatureCollectionNumberMatched;
use App\Entity\Auth\SiteUserPrivilege;
use App\Entity\Auth\User;
use App\Entity\Data\Join\Analysis\AnalysisSiteAnthropology;
use App\Entity\Data\Join\SiteCulturalContext;
use App\Entity\Vocabulary\CulturalContext;
use App\Entity\Vocabulary\Region;
use App\Metadata\ExportFeatureCollection;
use App\Metadata\GetFeatureCollection;
use App\Metadata\QueryParameter\ArrayQueryParameter;
use App\Metadata\QueryParameter\ExactStringQueryParameter;
use App\Metadata\QueryParameter\ExistsQueryParameter;
use App\Metadata\QueryParameter\GrantedSiteQueryParameter;
use App\Metadata\QueryParameter\IntegerRangeQueryParameter;
use App\Metadata\QueryParameter\IriQueryParameter;
use App\Metadata\QueryParameter\RequestedOrderQueryParameter;
use App\Metadata\QueryParameter\UnaccentedQueryParameter;
use App\Repository\ArchaeologicalSiteRepository;
use App\State\GeoserverFeatureCollectionExtentMatchedProvider;
use App\State\GeoserverFeatureCollectionNumberMatchedProvider;
use App\State\SitePostProcessor;
use App\Util\EntityOneToManyRelationshipSynchronizer;
use App\Validator as AppAssert;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Event\PostPersistEventArgs;
use Doctrine\ORM\Event\PostUpdateEventArgs;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\Mapping\Entity;
use Doctrine\ORM\Mapping\SequenceGenerator;
use Doctrine\ORM\Mapping\Table;
use LongitudeOne\Spatial\PHP\Types\Geography\Point;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\TypeInfo\Type;
use Symfony\Component\Validator\Constraints as Assert;

#[Entity(repositoryClass: ArchaeologicalSiteRepository::class)]
#[Table(name: 'archaeological_sites')]
#[ORM\HasLifecycleCallbacks]
#[ApiResource(
    operations: [
        new Get(
            uriTemplate: '/data/archaeological_sites/{id}',
        ),
        new Get(
            uriTemplate: '/features/number_matched/archaeological_sites',
            defaults: ['typeName' => 'mgr:archaeological_sites'],
            normalizationContext: ['groups' => ['wfs_number_matched:read']],
            output: WfsGetFeatureCollectionNumberMatched::class,
            provider: GeoserverFeatureCollectionNumberMatchedProvider::class,
            parameters: [
                'code' => new ExactStringQueryParameter(property: 'code', hydra: false),
                'code[]' => new ArrayQueryParameter(property: 'code'),
                'culturalContexts.culturalContext' => new IriQueryParameter(property: 'culturalContexts.culturalContext', targetClass: CulturalContext::class, hydra: false),
                'culturalContexts.culturalContext[]' => new ArrayQueryParameter(property: 'culturalContexts.culturalContext'),
                'region' => new IriQueryParameter(property: 'region', targetClass: Region::class, hydra: false),
                'region[]' => new ArrayQueryParameter(property: 'region'),
                'chronologyLower' => new IntegerRangeQueryParameter(property: 'chronologyLower', hydra: false),
                'chronologyLower[]' => new ArrayQueryParameter(property: 'chronologyLower', itemsSchema: ['type' => 'integer']),
                'chronologyUpper' => new IntegerRangeQueryParameter(property: 'chronologyUpper', hydra: false),
                'chronologyUpper[]' => new ArrayQueryParameter(property: 'chronologyUpper', itemsSchema: ['type' => 'integer']),
                'name' => new UnaccentedQueryParameter(property: 'name', hydra: false),
                'description' => new UnaccentedQueryParameter(property: 'description', hydra: false),
                'fieldDirector' => new UnaccentedQueryParameter(property: 'fieldDirector', hydra: false),
                'region.value' => new UnaccentedQueryParameter(property: 'region.value', hydra: false),
                'exists[chronologyLower]' => new ExistsQueryParameter(property: 'chronologyLower', hydra: false),
                'exists[chronologyUpper]' => new ExistsQueryParameter(property: 'chronologyUpper', hydra: false),
                'exists[description]' => new ExistsQueryParameter(property: 'description', hydra: false),
                'exists[fieldDirector]' => new ExistsQueryParameter(property: 'fieldDirector', hydra: false),
                'exists[culturalContexts]' => new ExistsQueryParameter(property: 'culturalContexts', hydra: false),
                'search' => new QueryParameter(
                    filter: SearchSiteFilter::class,
                    property: 'search',
                    hydra: false,
                ),
                'granted' => new GrantedSiteQueryParameter(hydra: false),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[code]' => new RequestedOrderQueryParameter(property: 'code'),
                'order[name]' => new RequestedOrderQueryParameter(property: 'name'),
                'order[chronologyLower]' => new RequestedOrderQueryParameter(property: 'chronologyLower'),
                'order[chronologyUpper]' => new RequestedOrderQueryParameter(property: 'chronologyUpper'),
                'order[region.value]' => new RequestedOrderQueryParameter(property: 'region.value'),
            ],
        ),
        new Get(
            uriTemplate: '/features/extent_matched/archaeological_sites',
            defaults: ['typeName' => 'mgr:archaeological_sites'],
            normalizationContext: ['groups' => ['wfs_extent_matched:read']],
            output: WfsGetFeatureCollectionExtentMatched::class,
            provider: GeoserverFeatureCollectionExtentMatchedProvider::class,
            parameters: [
                'code' => new ExactStringQueryParameter(property: 'code', hydra: false),
                'code[]' => new ArrayQueryParameter(property: 'code'),
                'culturalContexts.culturalContext' => new IriQueryParameter(property: 'culturalContexts.culturalContext', targetClass: CulturalContext::class, hydra: false),
                'culturalContexts.culturalContext[]' => new ArrayQueryParameter(property: 'culturalContexts.culturalContext'),
                'region' => new IriQueryParameter(property: 'region', targetClass: Region::class, hydra: false),
                'region[]' => new ArrayQueryParameter(property: 'region'),
                'chronologyLower' => new IntegerRangeQueryParameter(property: 'chronologyLower', hydra: false),
                'chronologyLower[]' => new ArrayQueryParameter(property: 'chronologyLower', itemsSchema: ['type' => 'integer']),
                'chronologyUpper' => new IntegerRangeQueryParameter(property: 'chronologyUpper', hydra: false),
                'chronologyUpper[]' => new ArrayQueryParameter(property: 'chronologyUpper', itemsSchema: ['type' => 'integer']),
                'name' => new UnaccentedQueryParameter(property: 'name', hydra: false),
                'description' => new UnaccentedQueryParameter(property: 'description', hydra: false),
                'fieldDirector' => new UnaccentedQueryParameter(property: 'fieldDirector', hydra: false),
                'region.value' => new UnaccentedQueryParameter(property: 'region.value', hydra: false),
                'exists[chronologyLower]' => new ExistsQueryParameter(property: 'chronologyLower', hydra: false),
                'exists[chronologyUpper]' => new ExistsQueryParameter(property: 'chronologyUpper', hydra: false),
                'exists[description]' => new ExistsQueryParameter(property: 'description', hydra: false),
                'exists[fieldDirector]' => new ExistsQueryParameter(property: 'fieldDirector', hydra: false),
                'exists[culturalContexts]' => new ExistsQueryParameter(property: 'culturalContexts', hydra: false),
                'search' => new QueryParameter(
                    filter: SearchSiteFilter::class,
                    property: 'search',
                    hydra: false,
                ),
                'granted' => new GrantedSiteQueryParameter(hydra: false),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[code]' => new RequestedOrderQueryParameter(property: 'code'),
                'order[name]' => new RequestedOrderQueryParameter(property: 'name'),
                'order[chronologyLower]' => new RequestedOrderQueryParameter(property: 'chronologyLower'),
                'order[chronologyUpper]' => new RequestedOrderQueryParameter(property: 'chronologyUpper'),
                'order[region.value]' => new RequestedOrderQueryParameter(property: 'region.value'),
            ],
        ),
        new GetCollection(
            uriTemplate: '/data/archaeological_sites',
            formats: ['jsonld' => 'application/ld+json', 'csv' => 'text/csv'],
            parameters: [
                'code' => new ExactStringQueryParameter(property: 'code'),
                'code[]' => new ArrayQueryParameter(property: 'code'),
                'culturalContexts.culturalContext' => new IriQueryParameter(property: 'culturalContexts.culturalContext', targetClass: CulturalContext::class),
                'culturalContexts.culturalContext[]' => new ArrayQueryParameter(property: 'culturalContexts.culturalContext'),
                'region' => new IriQueryParameter(property: 'region', targetClass: Region::class),
                'region[]' => new ArrayQueryParameter(property: 'region'),
                'chronologyLower' => new IntegerRangeQueryParameter(property: 'chronologyLower'),
                'chronologyLower[]' => new ArrayQueryParameter(property: 'chronologyLower', itemsSchema: ['type' => 'integer']),
                'chronologyUpper' => new IntegerRangeQueryParameter(property: 'chronologyUpper'),
                'chronologyUpper[]' => new ArrayQueryParameter(property: 'chronologyUpper', itemsSchema: ['type' => 'integer']),
                'name' => new UnaccentedQueryParameter(property: 'name'),
                'description' => new UnaccentedQueryParameter(property: 'description'),
                'fieldDirector' => new UnaccentedQueryParameter(property: 'fieldDirector'),
                'region.value' => new UnaccentedQueryParameter(property: 'region.value'),
                'exists[chronologyLower]' => new ExistsQueryParameter(property: 'chronologyLower'),
                'exists[chronologyUpper]' => new ExistsQueryParameter(property: 'chronologyUpper'),
                'exists[description]' => new ExistsQueryParameter(property: 'description'),
                'exists[fieldDirector]' => new ExistsQueryParameter(property: 'fieldDirector'),
                'exists[culturalContexts]' => new ExistsQueryParameter(property: 'culturalContexts'),
                'search' => new QueryParameter(
                    filter: SearchSiteFilter::class,
                    property: 'search',
                ),
                'granted' => new GrantedSiteQueryParameter(),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[code]' => new RequestedOrderQueryParameter(property: 'code'),
                'order[name]' => new RequestedOrderQueryParameter(property: 'name'),
                'order[chronologyLower]' => new RequestedOrderQueryParameter(property: 'chronologyLower'),
                'order[chronologyUpper]' => new RequestedOrderQueryParameter(property: 'chronologyUpper'),
                'order[region.value]' => new RequestedOrderQueryParameter(property: 'region.value'),
            ],
        ),
        new GetFeatureCollection(
            uriTemplate: '/features/archaeological_sites.{_format}',
            typeName: 'mgr:archaeological_sites',
            propertyNames: ['id', 'code', 'name'],
            parameters: [
                'code' => new ExactStringQueryParameter(property: 'code', hydra: false),
                'code[]' => new ArrayQueryParameter(property: 'code'),
                'culturalContexts.culturalContext' => new IriQueryParameter(property: 'culturalContexts.culturalContext', targetClass: CulturalContext::class, hydra: false),
                'culturalContexts.culturalContext[]' => new ArrayQueryParameter(property: 'culturalContexts.culturalContext'),
                'region' => new IriQueryParameter(property: 'region', targetClass: Region::class, hydra: false),
                'region[]' => new ArrayQueryParameter(property: 'region'),
                'chronologyLower' => new IntegerRangeQueryParameter(property: 'chronologyLower', hydra: false),
                'chronologyLower[]' => new ArrayQueryParameter(property: 'chronologyLower', itemsSchema: ['type' => 'integer']),
                'chronologyUpper' => new IntegerRangeQueryParameter(property: 'chronologyUpper', hydra: false),
                'chronologyUpper[]' => new ArrayQueryParameter(property: 'chronologyUpper', itemsSchema: ['type' => 'integer']),
                'name' => new UnaccentedQueryParameter(property: 'name', hydra: false),
                'description' => new UnaccentedQueryParameter(property: 'description', hydra: false),
                'fieldDirector' => new UnaccentedQueryParameter(property: 'fieldDirector', hydra: false),
                'region.value' => new UnaccentedQueryParameter(property: 'region.value', hydra: false),
                'exists[chronologyLower]' => new ExistsQueryParameter(property: 'chronologyLower', hydra: false),
                'exists[chronologyUpper]' => new ExistsQueryParameter(property: 'chronologyUpper', hydra: false),
                'exists[description]' => new ExistsQueryParameter(property: 'description', hydra: false),
                'exists[fieldDirector]' => new ExistsQueryParameter(property: 'fieldDirector', hydra: false),
                'exists[culturalContexts]' => new ExistsQueryParameter(property: 'culturalContexts', hydra: false),
                'search' => new QueryParameter(
                    filter: SearchSiteFilter::class,
                    property: 'search',
                    hydra: false,
                ),
                'granted' => new GrantedSiteQueryParameter(hydra: false),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[code]' => new RequestedOrderQueryParameter(property: 'code'),
                'order[name]' => new RequestedOrderQueryParameter(property: 'name'),
                'order[chronologyLower]' => new RequestedOrderQueryParameter(property: 'chronologyLower'),
                'order[chronologyUpper]' => new RequestedOrderQueryParameter(property: 'chronologyUpper'),
                'order[region.value]' => new RequestedOrderQueryParameter(property: 'region.value'),
            ],
        ),
        new ExportFeatureCollection(
            uriTemplate: '/features/export/archaeological_sites',
            typeName: 'mgr:archaeological_sites',
            parameters: [
                'code' => new ExactStringQueryParameter(property: 'code', hydra: false),
                'code[]' => new ArrayQueryParameter(property: 'code'),
                'culturalContexts.culturalContext' => new IriQueryParameter(property: 'culturalContexts.culturalContext', targetClass: CulturalContext::class, hydra: false),
                'culturalContexts.culturalContext[]' => new ArrayQueryParameter(property: 'culturalContexts.culturalContext'),
                'region' => new IriQueryParameter(property: 'region', targetClass: Region::class, hydra: false),
                'region[]' => new ArrayQueryParameter(property: 'region'),
                'chronologyLower' => new IntegerRangeQueryParameter(property: 'chronologyLower', hydra: false),
                'chronologyLower[]' => new ArrayQueryParameter(property: 'chronologyLower', itemsSchema: ['type' => 'integer']),
                'chronologyUpper' => new IntegerRangeQueryParameter(property: 'chronologyUpper', hydra: false),
                'chronologyUpper[]' => new ArrayQueryParameter(property: 'chronologyUpper', itemsSchema: ['type' => 'integer']),
                'name' => new UnaccentedQueryParameter(property: 'name', hydra: false),
                'description' => new UnaccentedQueryParameter(property: 'description', hydra: false),
                'fieldDirector' => new UnaccentedQueryParameter(property: 'fieldDirector', hydra: false),
                'region.value' => new UnaccentedQueryParameter(property: 'region.value', hydra: false),
                'exists[chronologyLower]' => new ExistsQueryParameter(property: 'chronologyLower', hydra: false),
                'exists[chronologyUpper]' => new ExistsQueryParameter(property: 'chronologyUpper', hydra: false),
                'exists[description]' => new ExistsQueryParameter(property: 'description', hydra: false),
                'exists[fieldDirector]' => new ExistsQueryParameter(property: 'fieldDirector', hydra: false),
                'exists[culturalContexts]' => new ExistsQueryParameter(property: 'culturalContexts', hydra: false),
                'search' => new QueryParameter(
                    filter: SearchSiteFilter::class,
                    property: 'search',
                    hydra: false,
                ),
                'granted' => new GrantedSiteQueryParameter(hydra: false),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[code]' => new RequestedOrderQueryParameter(property: 'code'),
                'order[name]' => new RequestedOrderQueryParameter(property: 'name'),
                'order[chronologyLower]' => new RequestedOrderQueryParameter(property: 'chronologyLower'),
                'order[chronologyUpper]' => new RequestedOrderQueryParameter(property: 'chronologyUpper'),
                'order[region.value]' => new RequestedOrderQueryParameter(property: 'region.value'),
            ],
        ),
        new Delete(
            uriTemplate: '/data/archaeological_sites/{id}',
            security: 'is_granted("delete", object)',
            validationContext: ['groups' => ['validation:archaeological_site:delete']],
            validate: true
        ),
        new Patch(
            uriTemplate: '/data/archaeological_sites/{id}',
            security: 'is_granted("update", object)',
            validationContext: ['groups' => ['validation:archaeological_site:create']],
        ),
        new Post(
            uriTemplate: '/data/archaeological_sites',
            securityPostDenormalize: 'is_granted("create", object)',
            validationContext: ['groups' => ['validation:archaeological_site:create']],
            processor: SitePostProcessor::class,
        ),
    ],
    normalizationContext: ['groups' => ['archaeological_site:acl:read']], // <-- ['groups' => ['archaeological_site:export']] when format is csv @see CsvFormatContextBuilder,
    denormalizationContext: ['groups' => ['archaeological_site:create']],
    order: ['id' => 'DESC'],
)]
#[UniqueEntity(
    fields: ['code'],
    message: 'Duplicate site code.',
    groups: ['validation:archaeological_site:create']
)]
#[UniqueEntity(
    fields: ['name'],
    message: 'Duplicate site name.',
    groups: ['validation:archaeological_site:create']
)]
#[AppAssert\NotReferenced(self::class, message: 'Cannot delete the site because it is referenced by: {{ classes }}.', groups: ['validation:archaeological_site:delete'])]
class ArchaeologicalSite
{
    #[ORM\Id,
        ORM\GeneratedValue(strategy: 'SEQUENCE'),
        ORM\Column(type: 'bigint', unique: true)]
    #[SequenceGenerator(sequenceName: 'context_id_seq')]
    #[Groups([
        'archaeological_site:acl:read',
        'archaeological_site:export',
        'site_user_privilege:acl:read',
        'feature_collection:json:read',
        'sample:acl:read',
        'sus:acl:read',
        'sus:export',
        'microstratigraphic_unit:acl:read',
    ])]
    #[ApiProperty(required: true)]
    private int $id;

    #[ORM\Column(type: 'string', unique: true)]
    #[Groups([
        'abs_dating_analysis:read',
        'botany_charcoal:acl:read',
        'botany_charcoal:export',
        'botany_seed:acl:read',
        'botany_seed:export',
        'context:acl:read',
        'context:export',
        'pottery:acl:read',
        'pottery:export',
        'individual:acl:read',
        'individual:export',
        'microstratigraphic_unit:acl:read',
        'microstratigraphic_unit:export',
        'sample:acl:read',
        'sample:export',
        'sediment_core:acl:read',
        'sediment_core:export',
        'archaeological_site:acl:read',
        'archaeological_site:export',
        'site_user_privilege:acl:read',
        'archaeological_site:create',
        'sus:acl:read',
        'sus:export',
        'context_stratigraphic_unit:acl:read',
        'zoo_bone:acl:read',
        'zoo_bone:export',
        'zoo_tooth:acl:read',
        'zoo_tooth:export',
    ])]
    #[Assert\NotBlank(groups: [
        'validation:archaeological_site:create',
    ])]
    #[Assert\Regex(
        pattern: '/^[A-Z]{2}[A-Z\d]{0,8}$/',
        message: 'ArchaeologicalSite code must have up to 10 characters: 2 mandatory uppercase letters followed by up to 8 optional uppercase letters or digits.',
        groups: ['validation:archaeological_site:create']
    )]
    #[Assert\Length(
        min: 2,
        max: 10,
        minMessage: 'ArchaeologicalSite code must have at least 2 characters.',
        maxMessage: 'ArchaeologicalSite code must have up to 10 characters.',
        groups: ['validation:archaeological_site:create'],
    )]
    private string $code;

    #[ORM\Column(type: 'string', unique: true)]
    #[Groups([
        'abs_dating_analysis:read',
        'botany_charcoal:acl:read',
        'botany_charcoal:export',
        'botany_seed:acl:read',
        'botany_seed:export',
        'context:acl:read',
        'context:export',
        'individual:acl:read',
        'individual:export',
        'microstratigraphic_unit:acl:read',
        'microstratigraphic_unit:export',
        'pottery:acl:read',
        'pottery:export',
        'sample:acl:read',
        'sample:export',
        'sediment_core:acl:read',
        'sediment_core:export',
        'archaeological_site:acl:read',
        'archaeological_site:export',
        'site_user_privilege:acl:read',
        'archaeological_site:create',
        'sus:acl:read',
        'sus:export',
        'context_stratigraphic_unit:acl:read',
        'zoo_bone:acl:read',
        'zoo_bone:export',
        'zoo_tooth:acl:read',
        'zoo_tooth:export',
    ])]
    #[Assert\NotBlank(groups: [
        'validation:archaeological_site:create',
    ])]
    private string $name;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Groups([
        'archaeological_site:acl:read',
        'archaeological_site:create',
        'archaeological_site:export',
    ])]
    private ?string $description;

    #[ORM\Column(type: 'datetime_immutable')]
    private ?\DateTimeInterface $createdAt = null;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'createdSites')]
    #[ORM\JoinColumn(referencedColumnName: 'id', onDelete: 'RESTRICT')]
    #[Groups([
        'archaeological_site:acl:read',
        'site_user_privilege:acl:read',
    ])]
    private ?User $createdBy = null;

    #[ORM\Column(type: 'smallint', nullable: true)]
    #[Groups([
        'archaeological_site:acl:read',
        'archaeological_site:create',
        'archaeological_site:export',
    ])]
    #[Assert\GreaterThanOrEqual(value: -32768, groups: ['validation:archaeological_site:create'])]
    #[AppAssert\IsLessThanOrEqualToCurrentYear(groups: ['validation:archaeological_site:create'])]
    #[Assert\LessThanOrEqual(propertyPath: 'chronologyUpper', groups: ['validation:archaeological_site:create'])]
    private ?int $chronologyLower = null;

    #[ORM\Column(type: 'smallint', nullable: true)]
    #[Groups([
        'archaeological_site:acl:read',
        'archaeological_site:create',
        'archaeological_site:export',
    ])]
    #[Assert\GreaterThanOrEqual(value: -32768, groups: ['validation:archaeological_site:create'])]
    #[AppAssert\IsLessThanOrEqualToCurrentYear(groups: ['validation:archaeological_site:create'])]
    #[Assert\GreaterThanOrEqual(propertyPath: 'chronologyLower', groups: ['validation:archaeological_site:create'])]
    private ?int $chronologyUpper = null;
    #[ORM\Column(type: 'string', nullable: true)]
    #[Groups([
        'archaeological_site:acl:read',
        'archaeological_site:create',
        'archaeological_site:export',
    ])]
    private ?string $fieldDirector = null;

    #[ORM\OneToMany(
        targetEntity: SiteUserPrivilege::class,
        mappedBy: 'site',
        orphanRemoval: true
    )]
    private Collection $userPrivileges;

    /** @var Collection<SiteCulturalContext> */
    #[ORM\OneToMany(
        targetEntity: SiteCulturalContext::class,
        mappedBy: 'site',
        cascade: ['persist', 'remove'],
        orphanRemoval: true,
    )]
    /*
     * IMPORTANT: this #[ApiProperty] override is required because of a behavioural change
     * introduced by api-platform/* >= v4.3.13 (we upgraded from v4.3.5).
     *
     * The Doctrine relation above targets the JOIN entity `SiteCulturalContext`, so API Platform
     * infers the relation's resource class as `SiteCulturalContext`. However, on the API surface we
     * intentionally accept and expose plain VOCABULARY IRIs:
     *     /api/vocabulary/cultural_contexts/{id}  ->  App\Entity\Vocabulary\CulturalContext
     * (see getCulturalContexts(), which maps each join row to its CulturalContext, and
     *  setCulturalContexts(), which expands CulturalContext IRIs back into SiteCulturalContext join rows).
     *
     * Since v4.3.13, AbstractItemNormalizer::getResourceFromIri() adds a type-confusion guard
     * (`is_a($item, $resourceClass)`). When denormalizing an incoming IRI it now checks that the
     * resolved object's class matches the relation's declared resource class. With the inferred
     * `SiteCulturalContext` class, a `CulturalContext` IRI fails this check and the request aborts
     * with: 400 `Invalid IRI "/api/vocabulary/cultural_contexts/700"`.
     *
     * Declaring `nativeType` as Collection<CulturalContext> makes the property metadata honest:
     * the declared resource class becomes `CulturalContext`, which is exactly what the submitted
     * IRIs resolve to, so the new guard passes.
     *
     * - readableLink: true  -> on read, embed the related CulturalContext object (with its @id).
     * - writableLink: false -> on write, accept a plain IRI (not an inline/embedded object).
     *
     * Note: static factory helpers (e.g. Type::collection(...)) cannot be used inside attribute
     * arguments, hence the explicit `new` constructors below.
     */
    #[ApiProperty(
        readableLink: true,
        writableLink: false,
        nativeType: new Type\CollectionType(
            new Type\GenericType(
                new Type\ObjectType(Collection::class),
                new Type\ObjectType(CulturalContext::class),
            ),
        ),
    )]
    private Collection $culturalContexts;

    #[ORM\OneToMany(targetEntity: AnalysisSiteAnthropology::class, mappedBy: 'subject')]
    private Collection $analysesAnthropology;

    #[ORM\Column(name: 'the_geom', type: 'geography_point', nullable: true, options: ['srid' => 4326])]
    #[Assert\NotBlank(groups: [
        'validation:voc_history_location:create',
    ])]
    private Point $point;

    #[ORM\ManyToOne(targetEntity: Region::class)]
    #[ORM\JoinColumn(name: 'region_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    #[Groups([
        'archaeological_site:acl:read',
        'archaeological_site:create',
        'archaeological_site:export',
    ])]
    private Region $region;

    private EntityOneToManyRelationshipSynchronizer $culturalContextsSynchronizer;

    public function __construct()
    {
        $this->userPrivileges = new ArrayCollection();
        $this->culturalContexts = new ArrayCollection();
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function setId(int $id): ArchaeologicalSite
    {
        $this->id = $id;

        return $this;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function setCode(string $code): ArchaeologicalSite
    {
        $this->code = strtoupper($code);

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeInterface
    {
        return $this->createdAt;
    }

    public function setCreatedAt(?\DateTimeInterface $createdAt): ArchaeologicalSite
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getCreatedBy(): ?User
    {
        return $this->createdBy;
    }

    public function setCreatedBy(User $createdBy): ArchaeologicalSite
    {
        $this->createdBy = $createdBy;

        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): ArchaeologicalSite
    {
        $this->name = $name;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): ArchaeologicalSite
    {
        $this->description = $description ?? null;

        return $this;
    }

    public function getUserPrivileges(): Collection
    {
        return $this->userPrivileges;
    }

    public function addUserPrivilege(SiteUserPrivilege $userPrivilege): ArchaeologicalSite
    {
        if (!$this->userPrivileges->contains($userPrivilege)) {
            $this->userPrivileges->add($userPrivilege);
        }

        return $this;
    }

    public function removeUserPrivilege(SiteUserPrivilege $userPrivilege): ArchaeologicalSite
    {
        $this->userPrivileges->removeElement($userPrivilege);

        return $this;
    }

    #[Groups([
        'archaeological_site:acl:read',
    ])]
    public function getCulturalContexts(): Collection
    {
        return $this->culturalContexts->map(function ($siteCulturalContext) {
            return $siteCulturalContext->getCulturalContext();
        });
    }

    public function getAnalysesAnthropology(): Collection
    {
        return $this->analysesAnthropology;
    }

    public function setAnalysesAnthropology(Collection $analysesAnthropology): ArchaeologicalSite
    {
        $this->analysesAnthropology = $analysesAnthropology;

        return $this;
    }

    private function getCulturalContextsSynchronizer(): EntityOneToManyRelationshipSynchronizer
    {
        if (!isset($this->culturalContextsSynchronizer)) {
            $this->culturalContextsSynchronizer = new EntityOneToManyRelationshipSynchronizer(
                $this->culturalContexts,
                SiteCulturalContext::class,
                'site',
                'culturalContext'
            );
        }

        return $this->culturalContextsSynchronizer;
    }

    #[Groups([
        'archaeological_site:create',
    ])]
    public function setCulturalContexts(array|Collection $culturalContexts): ArchaeologicalSite
    {
        if ($culturalContexts instanceof Collection) {
            $this->culturalContexts = $culturalContexts;

            return $this;
        }

        $this->getCulturalContextsSynchronizer()->synchronize($culturalContexts, $this);

        return $this;
    }

    public function getChronologyLower(): ?int
    {
        return $this->chronologyLower;
    }

    public function setChronologyLower(?int $chronologyLower): ArchaeologicalSite
    {
        $this->chronologyLower = $chronologyLower;

        return $this;
    }

    public function getChronologyUpper(): ?int
    {
        return $this->chronologyUpper;
    }

    public function setChronologyUpper(?int $chronologyUpper): ArchaeologicalSite
    {
        $this->chronologyUpper = $chronologyUpper;

        return $this;
    }

    public function getFieldDirector(): ?string
    {
        return $this->fieldDirector;
    }

    public function setFieldDirector(?string $fieldDirector): ArchaeologicalSite
    {
        $this->fieldDirector = $fieldDirector;

        return $this;
    }

    #[ORM\PrePersist]
    public function setCreatedAtValue(): void
    {
        if (null === $this->createdAt) {
            $this->createdAt = new \DateTimeImmutable();
        }
    }

    #[ORM\PostPersist]
    #[ORM\PostUpdate]
    public function refresh(PostPersistEventArgs|PostUpdateEventArgs $args): void
    {
        $entityManager = $args->getObjectManager();
        $entityManager->refresh($this);
    }

    public function getPoint(): Point
    {
        return $this->point;
    }

    public function setPoint(Point $point): ArchaeologicalSite
    {
        $this->point = $point;

        return $this;
    }

    #[Groups([
        'archaeological_site:acl:read',
        'archaeological_site:export',
    ])]
    public function getN(): float
    {
        return $this->point->getLatitude();
    }

    #[Groups([
        'archaeological_site:create',
    ])]
    public function setN(float $n): ArchaeologicalSite
    {
        $this->point = isset($this->point) ? clone $this->point : new Point(0, 0);
        $this->point->setLatitude($n);

        return $this;
    }

    #[Groups([
        'archaeological_site:acl:read',
        'archaeological_site:export',
    ])]
    public function getE(): float
    {
        return $this->point->getLongitude();
    }

    #[Groups([
        'archaeological_site:create',
    ])]
    public function setE(float $e): ArchaeologicalSite
    {
        $this->point = isset($this->point) ? clone $this->point : new Point(0, 0);
        $this->point->setLongitude($e);

        return $this;
    }

    public function getRegion(): Region
    {
        return $this->region;
    }

    public function setRegion(Region $region): ArchaeologicalSite
    {
        $this->region = $region;

        return $this;
    }
}
