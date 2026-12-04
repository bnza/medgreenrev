<?php

namespace App\Entity\Data\Join\Analysis;

use ApiPlatform\Metadata\ApiProperty;
use App\Entity\Data\View\AnalysisContextBotanyTaxonomyView;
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
#[ORM\Table(
    name: 'analysis_context_botany_taxonomies',
)]
#[ORM\AssociationOverrides([
    new ORM\AssociationOverride(
        name: 'analysis',
        joinColumns: [new ORM\JoinColumn(name: 'analysis_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')],
    ),
])]
#[ApiAnalysisBotanyTaxonomyResource(
    taxonomyResourceName: 'context_botany_taxonomies',
    readGroup: 'context_botany_analysis:acl:read',
    createGroup: 'context_botany_taxonomy:create',
    updateGroup: 'context_botany_taxonomy:update',
    parentResourceName: 'contexts/botany',
    parentClass: AnalysisContextBotany::class,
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
class AnalysisContextBotanyTaxonomy
{
    #[ORM\Id,
        ORM\GeneratedValue(strategy: 'SEQUENCE'),
        ORM\Column(type: 'bigint', unique: true)]
    #[Groups([
        'context_botany_analysis:acl:read',
        'context_botany_analysis:export',
    ])]
    #[ApiProperty(required: true)]
    private int $id;

    #[ORM\OneToOne(targetEntity: AnalysisContextBotanyTaxonomyView::class, mappedBy: 'analysisContext', fetch: 'LAZY')]
    #[Groups([
        'context_botany_analysis:acl:read',
        'context_botany_analysis:export',
    ])]
    #[ApiProperty(required: true)]
    private AnalysisContextBotanyTaxonomyView $flat;

    #[ORM\ManyToOne(targetEntity: AnalysisContextBotany::class, inversedBy: 'taxonomies')]
    #[ORM\JoinColumn(name: 'analysis_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    #[Groups([
        'context_botany_analysis:acl:read',
        'context_botany_taxonomy:create',
    ])]
    private AnalysisContextBotany $analysis;

    #[ORM\ManyToOne(targetEntity: Taxonomy::class)]
    #[ORM\JoinColumn(name: 'taxonomy_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    #[Groups([
        'context_botany_analysis:acl:read',
        'context_botany_taxonomy:create',
        'context_botany_taxonomy:update',
    ])]
    private Taxonomy $taxonomy;

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    #[Groups([
        'context_botany_analysis:acl:read',
        'context_botany_taxonomy:create',
        'context_botany_taxonomy:update',
    ])]
    private bool $cf = false;

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    #[Groups([
        'context_botany_analysis:acl:read',
        'context_botany_taxonomy:create',
        'context_botany_taxonomy:update',
    ])]
    private bool $sp = false;

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    #[Groups([
        'context_botany_analysis:acl:read',
        'context_botany_taxonomy:create',
        'context_botany_taxonomy:update',
    ])]
    private bool $type = false;

    public function getId(): int
    {
        return $this->id;
    }

    public function getAnalysis(): AnalysisContextBotany
    {
        return $this->analysis;
    }

    public function setAnalysis(AnalysisContextBotany $analysis): AnalysisContextBotanyTaxonomy
    {
        $this->analysis = $analysis;

        return $this;
    }

    public function getTaxonomy(): Taxonomy
    {
        return $this->taxonomy;
    }

    public function setTaxonomy(Taxonomy $taxonomy): AnalysisContextBotanyTaxonomy
    {
        $this->taxonomy = $taxonomy;

        return $this;
    }

    public function isCf(): bool
    {
        return $this->cf;
    }

    public function setCf(bool $cf): AnalysisContextBotanyTaxonomy
    {
        $this->cf = $cf;

        return $this;
    }

    public function isSp(): bool
    {
        return $this->sp;
    }

    public function setSp(bool $sp): AnalysisContextBotanyTaxonomy
    {
        $this->sp = $sp;

        return $this;
    }

    public function isType(): bool
    {
        return $this->type;
    }

    public function setType(bool $type): AnalysisContextBotanyTaxonomy
    {
        $this->type = $type;

        return $this;
    }

    public function getFlat(): AnalysisContextBotanyTaxonomyView
    {
        return $this->flat;
    }
}
