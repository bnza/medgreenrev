<?php

declare(strict_types=1);

namespace App\Entity\Auth;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Dto\Input\UserPasswordChangeInputDto;
use App\Entity\Data\ArchaeologicalSite;
use App\Metadata\QueryParameter\PartialStringQueryParameter;
use App\Metadata\QueryParameter\RequestedOrderQueryParameter;
use App\Repository\UserRepository;
use App\State\CurrentUserProvider;
use App\State\UserPasswordChangeProcessor;
use App\State\UserPasswordHasherProcessor;
use App\Validator as AppAssert;
use App\Validator\IsStrongPassword;
use App\Validator\IsValidRole;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\Mapping\Entity;
use Doctrine\ORM\Mapping\Table;
use Symfony\Bridge\Doctrine\IdGenerator\UuidGenerator;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;

#[Entity(repositoryClass: UserRepository::class)]
#[Table(name: 'users', schema: 'auth')]
#[ApiResource(
    operations: [
        new Get(
            requirements: ['id' => '[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}']
        ),
        new Get(
            uriTemplate: '/users/me',
            routePrefix: '',
            normalizationContext: ['groups' => ['user:me:read']],
            security: 'is_granted("IS_AUTHENTICATED_FULLY")',
            provider: CurrentUserProvider::class
        ),
        new GetCollection(
            security: 'is_granted("ROLE_ADMIN") || is_granted("ROLE_EDITOR")',
            parameters: [
                'search' => new PartialStringQueryParameter(property: 'email'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[email]' => new RequestedOrderQueryParameter(property: 'email'),
                'order[enabled]' => new RequestedOrderQueryParameter(property: 'enabled'),
            ],
        ),
        new Delete(
            security: 'is_granted("delete", object)',
            validationContext: ['groups' => ['validation:user:delete']],
            validate: true
        ),
        new Post(
            denormalizationContext: ['groups' => ['user:create']],
            validationContext: ['groups' => ['validation:user:create']],
            processor: UserPasswordHasherProcessor::class,
        ),
        new Post(
            uriTemplate: '/users/me/change_password',
            security: 'is_granted("IS_AUTHENTICATED_FULLY")',
            validationContext: ['groups' => ['validation:user:change-password']],
            input: UserPasswordChangeInputDto::class,
            output: false,
            processor: UserPasswordChangeProcessor::class,
        ),
        new Patch(
            denormalizationContext: ['groups' => ['user:update']],
            validationContext: ['groups' => ['validation:user:update']],
        ),
        new Patch(
            uriTemplate: '/users/{id}/change_password',
            requirements: ['id' => '[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}'],
            denormalizationContext: ['groups' => ['user:change-password']],
            security: 'is_granted("update", object)',
            validationContext: ['groups' => ['validation:user:change-password']],
            output: false,
            processor: UserPasswordHasherProcessor::class,
        ),
    ],
    routePrefix: 'admin',
    normalizationContext: ['groups' => ['user:acl:read']],
    order: ['id' => 'DESC'],
    security: 'is_granted("ROLE_ADMIN")',
)]
#[AppAssert\NotReferenced(User::class, message: 'Cannot delete the user because it is referenced by: {{ classes }}.', groups: ['validation:user:delete'])]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id,
        ORM\GeneratedValue(strategy: 'CUSTOM'),
        ORM\CustomIdGenerator(class: UuidGenerator::class),
        ORM\Column(type: 'uuid', unique: true)]
    #[Groups([
        'analysis:acl:read',
        'archaeological_site:acl:read',
        'site_user_privilege:acl:read',
        'user:me:read',
        'user:acl:read',
    ])]
    #[ApiProperty(required: true)]
    private Uuid $id;

    #[ORM\Column(type: 'string', length: 180, unique: true)]
    #[Groups([
        'user:me:read',
        'user:acl:read',
        'user:create',
    ])]
    #[Assert\NotBlank(groups: ['validation:user:create'])]
    #[Assert\Email(groups: ['validation:user:create'])]
    private string $email;

    #[ORM\Column]
    private string $password;

    #[Groups([
        'user:create',
        'user:change-password',
    ])]
    #[Assert\NotBlank(
        groups: [
            'validation:user:create',
            'validation:user:change-password',
        ])]
    #[IsStrongPassword(
        groups: [
            'validation:user:create',
            'validation:user:change-password',
        ]
    )]
    private ?string $plainPassword = null;

    #[ORM\Column(type: 'simple_array')]
    #[Groups([
        'user:me:read',
        'user:acl:read',
        'user:create',
        'user:update',
    ])]
    #[Assert\NotBlank(groups: [
        'validation:user:create',
        'validation:user:update',
    ])]
    #[Assert\All(
        constraints: [
            new Assert\NotBlank(),
            new IsValidRole(),
        ],
        groups: [
            'validation:user:create',
            'validation:user:update',
        ]
    )]
    private array $roles = ['ROLE_USER'];

    #[ORM\Column(type: 'boolean', options: ['default' => true])]
    #[Groups([
        'user:me:read',
        'user:acl:read',
        'user:create',
        'user:update',
    ])]
    private bool $enabled = true;

    #[ORM\OneToMany(targetEntity: ArchaeologicalSite::class, mappedBy: 'createdBy')]
    private Collection $createdSites;

    #[ORM\OneToMany(targetEntity: SiteUserPrivilege::class, mappedBy: 'user')]
    private Collection $sitePrivileges;

    public function __construct()
    {
        // Pre-assign the identifier with a UUID v7 to match the version produced by
        // Symfony's UuidGenerator (see config/packages/uid.yaml -> default_uuid_version: 7,
        // time_based_uuid_version: 7), which is the generator wired via
        // #[ORM\CustomIdGenerator(class: UuidGenerator::class)] on $id.
        //
        // Rationale:
        //  - UUID v7 is time-ordered and K-sortable, which is friendlier to B-Tree indexes
        //    (sequential inserts) than v4. Keeping construction in sync with the configured
        //    generator preserves that property across every code path that creates a User
        //    (controllers, fixtures, tests) without relying on Doctrine's pre-persist hook.
        //  - Doctrine's UuidGenerator respects pre-assigned identifiers: if $this->id is
        //    already set when the entity reaches UnitOfWork::executeInserts(), the generator
        //    keeps the existing value instead of overwriting it.
        //  - On hydration from the database Doctrine uses newInstanceWithoutConstructor(),
        //    so this constructor is NOT executed for entities loaded from PostgreSQL: the
        //    persisted UUID is preserved as-is.
        //  - With $id initialized here, getId(): Uuid is provably non-null for any User
        //    instance, which keeps the OpenAPI schema (and the generated TS types) free
        //    of the spurious string|null on the id property.
        $this->id = Uuid::v7();
        $this->sitePrivileges = new ArrayCollection();
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): self
    {
        $this->email = $email;

        return $this;
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $password): self
    {
        $this->password = $password;

        return $this;
    }

    public function getPlainPassword(): ?string
    {
        return $this->plainPassword;
    }

    public function setPlainPassword(?string $plainPassword): self
    {
        $this->plainPassword = $plainPassword;

        return $this;
    }

    public function getRoles(): array
    {
        $roles = $this->roles;

        $roles[] = 'ROLE_USER';

        return array_unique($roles);
    }

    public function setRoles(array $roles): self
    {
        $this->roles = $roles;

        return $this;
    }

    public function addSitePrivilege(SiteUserPrivilege $site): User
    {
        if (!$this->sitePrivileges->contains($site)) {
            $this->sitePrivileges->add($site);
        }

        return $this;
    }

    public function getSitePrivileges(): Collection
    {
        return $this->sitePrivileges;
    }

    #[ApiProperty(openapiContext: [
        'type' => 'object',
        'additionalProperties' => [
            'type' => 'integer', // or 'number' if non-integer
            'example' => 1,      // example value
        ],
        'description' => 'A map of site IDs (keys) to privilege levels (values).',
        'example' => [
            1 => 1,  // ArchaeologicalSite ID 1 → 1 (SitePrivileges::Editor)
            2 => 0,  // ArchaeologicalSite ID 2 → 0 (SitePrivileges::User)
        ],
    ])]
    #[SerializedName('sitePrivileges')]
    #[Groups([
        'user:me:read',
    ])]
    public function getTokenSitePrivileges(): array
    {
        $sitePrivileges = [];
        foreach ($this->sitePrivileges as $sitePrivilege) {
            $sitePrivileges[$sitePrivilege->getSite()->getId()] = $sitePrivilege->getPrivilege();
        }

        return $sitePrivileges;
    }

    public function getSitePrivilege(ArchaeologicalSite $site): ?SiteUserPrivilege
    {
        $siteId = $site->getId();

        return $this->sitePrivileges->findFirst(function (int $key, SiteUserPrivilege $sitePrivilege) use ($siteId) {
            return $sitePrivilege->getSite()->getId() === $siteId;
        });
    }

    #[Groups([
        'analysis:acl:read',
        'archaeological_site:acl:read',
        'site_user_privilege:acl:read',
        'user:acl:read',
        'media_object:acl:read',
    ])]
    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    public function __serialize(): array
    {
        return [
            'id' => $this->id,
            'email' => $this->email,
            'password' => $this->password,
            'roles' => $this->roles,
            'enabled' => $this->enabled,
        ];
    }

    public function __unserialize(array $data): void
    {
        $this->id = $data['id'];
        $this->email = $data['email'];
        $this->password = $data['password'];
        $this->roles = $data['roles'];
        $this->enabled = $data['enabled'];
        $this->sitePrivileges = new ArrayCollection();
    }

    #[\Deprecated]
    public function eraseCredentials(): void
    {
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function setEnabled(bool $enabled): self
    {
        $this->enabled = $enabled;

        return $this;
    }
}
