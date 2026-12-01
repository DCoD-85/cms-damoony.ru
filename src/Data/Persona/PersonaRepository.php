<?php

declare(strict_types=1);

namespace Damoony\Data\Persona;

use Damoony\Data\Db\Connection;

/**
 * Persona: фасад репозитория. Логика разложена по агрегатам:
 * PersonaAccounts, PersonaMembers, PersonaInvites, PersonaRequests,
 * PersonaInstallations, PersonaBuilds.
 */
final class PersonaRepository
{
    private readonly PersonaAccounts $accounts;
    private readonly PersonaMembers $members;
    private readonly PersonaInvites $invites;
    private readonly PersonaRequests $requests;
    private readonly PersonaInstallations $installations;
    private readonly PersonaBuilds $builds;

    public function __construct(Connection $conn)
    {
        $this->accounts = new PersonaAccounts($conn);
        $this->members = new PersonaMembers($conn);
        $this->invites = new PersonaInvites($conn);
        $this->requests = new PersonaRequests($conn);
        $this->installations = new PersonaInstallations($conn);
        $this->builds = new PersonaBuilds($conn);
    }

    public function createAccount(string $email, ?string $passwordHash = null, string $status = 'pending'): int
    {
        return $this->accounts->createAccount($email, $passwordHash, $status);
    }

    /** @return array<string, mixed>|array{} */
    public function accountByEmail(string $email): array
    {
        return $this->accounts->accountByEmail($email);
    }

    /** @return array<string, mixed>|array{} */
    public function accountById(int $id): array
    {
        return $this->accounts->accountById($id);
    }

    public function setAccountPassword(int $accountId, string $passwordHash): void
    {
        $this->accounts->setAccountPassword($accountId, $passwordHash);
    }

    public function accountsCount(): int
    {
        return $this->accounts->accountsCount();
    }

    public function createMember(
        int $accountId,
        string $project,
        string $alias = '',
        string $role = 'user',
        string $status = 'active',
    ): int {
        return $this->members->createMember($accountId, $project, $alias, $role, $status);
    }

    /** @return array<string, mixed>|array{} */
    public function member(int $accountId, string $project, string $alias = ''): array
    {
        return $this->members->member($accountId, $project, $alias);
    }

    /** @return list<array<string, mixed>> */
    public function membersFor(int $accountId): array
    {
        return $this->members->membersFor($accountId);
    }

    public function setMemberStatus(int $memberId, string $status): void
    {
        $this->members->setMemberStatus($memberId, $status);
    }

    public function createInvite(int $accountId, string $tokenHash, string $expiresAt): int
    {
        return $this->invites->createInvite($accountId, $tokenHash, $expiresAt);
    }

    /** @return array<string, mixed>|array{} */
    public function inviteByToken(string $tokenHash): array
    {
        return $this->invites->inviteByToken($tokenHash);
    }

    public function consumeInvite(int $inviteId): void
    {
        $this->invites->consumeInvite($inviteId);
    }

    /**
     * @param list<string> $projects
     */
    public function createRequest(string $name, string $email, string $comment, array $projects = []): int
    {
        return $this->requests->createRequest($name, $email, $comment, $projects);
    }

    /** @return list<array<string, mixed>> */
    public function pendingRequests(): array
    {
        return $this->requests->pendingRequests();
    }

    /** @return array<string, mixed>|array{} */
    public function requestById(int $id): array
    {
        return $this->requests->requestById($id);
    }

    public function decideRequest(int $id, string $status, string $decidedBy): void
    {
        $this->requests->decideRequest($id, $status, $decidedBy);
    }

    /** @return list<array<string, mixed>> */
    public function pendingInstallations(): array
    {
        return $this->installations->pendingInstallations();
    }

    /** @return list<array<string, mixed>> */
    public function installationsFor(int $accountId): array
    {
        return $this->installations->installationsFor($accountId);
    }

    /**
     * @param list<string> $langs
     * @param list<string> $aliases пусто = все алиасы сценария
     */
    public function createInstallation(
        int $accountId,
        string $domain,
        string $assembly,
        array $langs,
        string $tokenHash,
        string $status = 'pending',
        array $aliases = [],
    ): int {
        return $this->installations->createInstallation($accountId, $domain, $assembly, $langs, $tokenHash, $status, $aliases);
    }

    /** @return array<string, mixed>|array{} */
    public function installationByToken(string $tokenHash): array
    {
        return $this->installations->installationByToken($tokenHash);
    }

    /** @return array<string, mixed>|array{} */
    public function installationById(int $id): array
    {
        return $this->installations->installationById($id);
    }

    public function setInstallationToken(int $installationId, string $tokenHash): void
    {
        $this->installations->setInstallationToken($installationId, $tokenHash);
    }

    public function markClaimed(int $installationId): void
    {
        $this->installations->markClaimed($installationId);
    }

    public function setInstallationStatus(int $installationId, string $status): void
    {
        $this->installations->setInstallationStatus($installationId, $status);
    }

    public function createBuild(
        int $installationId,
        string $version,
        string $file,
        string $sha256,
        int $size,
        string $expiresAt,
    ): int {
        return $this->builds->createBuild($installationId, $version, $file, $sha256, $size, $expiresAt);
    }

    /** @return list<array<string, mixed>> */
    public function expiredBuilds(): array
    {
        return $this->builds->expiredBuilds();
    }

    public function deleteBuild(int $buildId): void
    {
        $this->builds->deleteBuild($buildId);
    }

    /** @return array<string, mixed>|array{} */
    public function activeBuild(int $installationId): array
    {
        return $this->builds->activeBuild($installationId);
    }

    public function incrementDownload(int $buildId): void
    {
        $this->builds->incrementDownload($buildId);
    }
}
