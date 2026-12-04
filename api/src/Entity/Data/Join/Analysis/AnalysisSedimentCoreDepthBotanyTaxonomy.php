<?php

namespace App\Entity\Data\Join\Analysis;

use ApiPlatform\Metadata\ApiProperty;
use App\Entity\Data\View\AnalysisSedimentCoreDepthBotanyTaxonomyView;
use App\Entity\Vocabulary\Botany\Taxonomy;
use App\Metadata\Attribute\ApiAnalysisBotanyTaxonomyResource;
use App\Metadata\QueryParameter\ArrayQueryParameter;
use App\Metadata\QueryParameter\BooleanQueryParameter;
use App\Metadata\QueryParameter\ExistsQueryParameter;
use App\Metadata\QueryParameter\IntegerExactQueryParameter;
use App\Metadata\QueryParameter\RequestedOrderQueryParameter;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity]
#[ORM\Table(name: 'analysis_sediment_core_depth_botany_taxonomies')]
#[ORM\AssociationOverrides([
    new ORM\AssociationOverride(
        name: 'analysis',
        joinColumns: [new ORM\JoinColumn(name: 'analysis_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')],
    ),
])]
#[ApiAnalysisBotanyTaxonomyResource(
    taxonomyResourceName: 'sediment_core_depth_botany_taxonomies',
    readGroup: 'sediment_core_depth_botany_analysis:acl:read',
    createGroup: 'sediment_core_depth_botany_taxonomy:create',
    updateGroup: 'sediment_core_depth_botany_taxonomy:update',
    parentResourceName: 'sediment_core_depths/botany',
    parentClass: AnalysisSedimentCoreDepthBotany::class,
    parameters: [
        'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
        'order[cf]' => new RequestedOrderQueryParameter(property: 'cf'),
        'order[sp]' => new RequestedOrderQueryParameter(property: 'sp'),
        'order[type]' => new RequestedOrderQueryParameter(property: 'type'),
        'order[flat.value]' => new RequestedOrderQueryParameter(property: 'flat.value'),
        'order[taxonomy.flat.species]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.species'),
        'order[taxonomy.flat.genus]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.genus'),
        'order[taxonomy.flat.family]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.family'),
        'order[taxonomy.flat.class]' => new RequestedOrderQueryParameter(property: 'taxonomy.flat.class'),
        'taxonomy.flat.classId' => new IntegerExactQueryParameter(property: 'taxonomy.flat.classId'),
        'taxonomy.flat.classId[]' => new ArrayQueryParameter(property: 'taxonomy.flat.classId', itemsSchema: ['type' => 'integer']),
        'taxonomy.flat.familyId' => new IntegerExactQueryParameter(property: 'taxonomy.flat.familyId'),
        'taxonomy.flat.familyId[]' => new ArrayQueryParameter(property: 'taxonomy.flat.familyId', itemsSchema: ['type' => 'integer']),
        'taxonomy.flat.genusId' => new IntegerExactQueryParameter(property: 'taxonomy.flat.genusId'),
        'taxonomy.flat.genusId[]' => new ArrayQueryParameter(property: 'taxonomy.flat.genusId', itemsSchema: ['type' => 'integer']),
        'exists[taxonomy.flat.class]' => new ExistsQueryParameter(property: 'taxonomy.flat.class'),
        'exists[taxonomy.flat.genus]' => new ExistsQueryParameter(property: 'taxonomy.flat.genus'),
        'exists[taxonomy.flat.species]' => new ExistsQueryParameter(property: 'taxonomy.flat.species'),
        'cf' => new BooleanQueryParameter(property: 'cf'),
        'sp' => new BooleanQueryParameter(property: 'sp'),
        'type' => new BooleanQueryParameter(property: 'type'),
    ],
)]
#[ORM\UniqueConstraint(columns: ['analysis_id', 'taxonomy_id'])]
class AnalysisSedimentCoreDepthBotanyTaxonomy
{
    #[ORM\Id, ORM\GeneratedValue(strategy: 'SEQUENCE'), ORM\Column(type: 'bigint', unique: true)]
    #[ApiProperty(required: true)]
    #[Groups([
        'sediment_core_depth_botany_analysis:acl:read',
        'sediment_core_depth_botany_analysis:export',
    ])]
    private int $id;

    #[ORM\OneToOne(targetEntity: AnalysisSedimentCoreDepthBotanyTaxonomyView::class, mappedBy: 'analysisSedimentCoreDepth', fetch: 'LAZY')]
    #[Groups([
        'sediment_core_depth_botany_analysis:acl:read',
        'sediment_core_depth_botany_analysis:export',
    ])]
    #[ApiProperty(required: true)]
    private AnalysisSedimentCoreDepthBotanyTaxonomyView $flat;

    #[ORM\ManyToOne(targetEntity: AnalysisSedimentCoreDepthBotany::class, inversedBy: 'taxonomies')]
    #[ORM\JoinColumn(name: 'analysis_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    #[Groups([
        'sediment_core_depth_botany_analysis:acl:read',
        'sediment_core_depth_botany_taxonomy:create',
    ])]
    private AnalysisSedimentCoreDepthBotany $analysis;

    #[ORM\ManyToOne(targetEntity: Taxonomy::class)]
    #[ORM\JoinColumn(name: 'taxonomy_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    #[Groups([
        'sediment_core_depth_botany_analysis:acl:read',
        'sediment_core_depth_botany_taxonomy:create',
        'sediment_core_depth_botany_taxonomy:update',
    ])]
    private Taxonomy $taxonomy;

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    #[Groups([
        'sediment_core_depth_botany_analysis:acl:read',
        'sediment_core_depth_botany_taxonomy:create',
        'sediment_core_depth_botany_taxonomy:update',
    ])]
    private bool $cf = false;

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    #[Groups([
        'sediment_core_depth_botany_analysis:acl:read',
        'sediment_core_depth_botany_taxonomy:create',
        'sediment_core_depth_botany_taxonomy:update',
    ])]
    private bool $sp = false;

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    #[Groups([
        'sediment_core_depth_botany_analysis:acl:read',
        'sediment_core_depth_botany_taxonomy:create',
        'sediment_core_depth_botany_taxonomy:update',
    ])]
    private bool $type = false;

    public function getId(): int
    {
        return $this->id;
    }

    public function getAnalysis(): AnalysisSedimentCoreDepthBotany
    {
        return $this->analysis;
    }

    public function setAnalysis(AnalysisSedimentCoreDepthBotany $analysis): AnalysisSedimentCoreDepthBotanyTaxonomy
    {
        $this->analysis = $analysis;

        return $this;
    }

    public function getTaxonomy(): Taxonomy
    {
        return $this->taxonomy;
    }

    public function setTaxonomy(Taxonomy $taxonomy): AnalysisSedimentCoreDepthBotanyTaxonomy
    {
        $this->taxonomy = $taxonomy;

        return $this;
    }

    public function isCf(): bool
    {
        return $this->cf;
    }

    public function setCf(bool $cf): AnalysisSedimentCoreDepthBotanyTaxonomy
    {
        $this->cf = $cf;

        return $this;
    }

    public function isSp(): bool
    {
        return $this->sp;
    }

    public function setSp(bool $sp): AnalysisSedimentCoreDepthBotanyTaxonomy
    {
        $this->sp = $sp;

        return $this;
    }

    public function isType(): bool
    {
        return $this->type;
    }

    public function setType(bool $type): AnalysisSedimentCoreDepthBotanyTaxonomy
    {
        $this->type = $type;

        return $this;
    }

    public function getFlat(): AnalysisSedimentCoreDepthBotanyTaxonomyView
    {
        return $this->flat;
    }
}
